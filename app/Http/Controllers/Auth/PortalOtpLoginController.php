<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\UserPortalAccountService;
use App\Support\RoleRedirect;
use App\Support\WhatsAppPhone;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PortalOtpLoginController extends Controller
{
    public function __construct(
        private readonly UserPortalAccountService $portalAccounts,
    ) {}

    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to(RoleRedirect::for($request->user()));
        }

        return Inertia::render('auth/portal-login');
    }

    public function loginWithWhatsApp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $employeeCode = strtoupper(trim((string) $validated['employee_code']));
        $phone = WhatsAppPhone::normalize((string) $validated['phone']);

        $employee = Employee::query()
            ->where('employee_code', $employeeCode)
            ->first();

        if (! $employee instanceof Employee || ! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
            throw ValidationException::withMessages([
                'employee_code' => 'Akun HSS (Humi Self-service) tidak aktif.',
            ]);
        }

        $employeePhone = WhatsAppPhone::normalize((string) $employee->phone);

        if ($phone === '' || $employeePhone === '' || ! hash_equals($employeePhone, $phone)) {
            throw ValidationException::withMessages([
                'phone' => 'ID karyawan atau nomor WhatsApp tidak cocok.',
            ]);
        }

        try {
            $user = $this->portalAccounts->createOrSyncFromEmployee($employee);
        } catch (QueryException $e) {
            report($e);

            throw ValidationException::withMessages([
                'phone' => 'Kredensial tidak sesuai. Silakan hubungi admin/HRD untuk pemeriksaan data akun Anda.',
            ]);
        }

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => 'Akun HSS (Humi Self-service) belum dapat digunakan.',
            ]);
        }

        if ($user->isSuspended()) {
            throw ValidationException::withMessages([
                'employee_code' => 'Akun HSS (Humi Self-service) tidak aktif.',
            ]);
        }

        $this->portalAccounts->markPortalIdentityVerified($user);

        $request->session()->forget([
            'portal_login_user_id',
            'portal_login_email',
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('portal.index');
    }
}
