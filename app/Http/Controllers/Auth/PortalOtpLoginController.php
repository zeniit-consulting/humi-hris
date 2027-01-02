<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use App\Services\UserPortalAccountService;
use App\Support\RoleRedirect;
use App\Support\WhatsAppPhone;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        $errorField = $request->has('password') ? 'password' : 'phone';

        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30'],
            'password' => ['required_without:phone', 'nullable', 'string', 'max:255'],
            'phone' => ['required_without:password', 'nullable', 'string', 'max:30'],
        ], [
            'employee_code.required' => 'ID karyawan wajib diisi.',
            'password.required_without' => 'Kata sandi wajib diisi.',
            'phone.required_without' => 'Kata sandi wajib diisi.',
        ]);

        $employeeCode = strtoupper(trim((string) $validated['employee_code']));
        $rawSecret = (string) ($request->has('password')
            ? ($validated['password'] ?? '')
            : ($validated['phone'] ?? ''));
        $normalizedInputPhone = WhatsAppPhone::normalize($rawSecret);

        $employee = Employee::query()
            ->where('employee_code', $employeeCode)
            ->first();

        if (! $employee instanceof Employee || ! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
            throw ValidationException::withMessages([
                'employee_code' => 'Akun HSS (Humi Self-service) tidak aktif.',
            ]);
        }

        $ownerId = (int) $employee->user_id;
        $employeePhone = WhatsAppPhone::normalize((string) $employee->phone);

        $existingUser = User::query()
            ->where('parent_user_id', $ownerId)
            ->where('employee_id', $employee->id)
            ->first();

        if ($existingUser === null && ($employee->email || $employeePhone !== '')) {
            $existingUser = User::query()
                ->where('parent_user_id', $ownerId)
                ->where(function ($query) use ($employee, $employeePhone): void {
                    if ($employee->email) {
                        $query->where('email', $employee->email);
                    }

                    if ($employeePhone !== '') {
                        $employee->email
                            ? $query->orWhere('phone', $employeePhone)
                            : $query->where('phone', $employeePhone);
                    }
                })
                ->first();
        }

        $matchesPassword = false;
        if ($existingUser !== null && $rawSecret !== '') {
            $storedPhone = (string) ($existingUser->phone ?? '');
            $isStaleDefaultPhone = $existingUser->password_changed_at === null
                && $storedPhone !== ''
                && $employeePhone !== ''
                && $storedPhone !== $employeePhone
                && $normalizedInputPhone !== ''
                && hash_equals($storedPhone, $normalizedInputPhone);

            if (! $isStaleDefaultPhone) {
                $matchesPassword = Hash::check($rawSecret, (string) $existingUser->password);
            }
        }

        $matchesPhone = ($existingUser === null || $existingUser->password_changed_at === null)
            && $normalizedInputPhone !== ''
            && $employeePhone !== ''
            && hash_equals($employeePhone, $normalizedInputPhone);

        if (! $matchesPassword && ! $matchesPhone) {
            throw ValidationException::withMessages([
                $errorField => 'ID karyawan atau kata sandi tidak cocok.',
            ]);
        }

        try {
            $user = $this->portalAccounts->createOrSyncFromEmployee($employee);
        } catch (QueryException $e) {
            report($e);

            throw ValidationException::withMessages([
                $errorField => 'Kredensial tidak sesuai. Silakan hubungi admin/HRD untuk pemeriksaan data akun Anda.',
            ]);
        }

        if (! $user) {
            throw ValidationException::withMessages([
                $errorField => 'Akun HSS (Humi Self-service) belum dapat digunakan.',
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
