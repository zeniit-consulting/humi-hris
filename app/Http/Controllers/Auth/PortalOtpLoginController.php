<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PortalPasswordResetMail;
use App\Models\Employee;
use App\Models\User;
use App\Services\UserPortalAccountService;
use App\Support\RoleRedirect;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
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

        return Inertia::render('auth/portal-login', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function showForgotPassword(Request $request): Response|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to(RoleRedirect::for($request->user()));
        }

        return Inertia::render('auth/portal-forgot-password', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ], [
            'identifier.required' => 'Masukkan ID karyawan atau email terdaftar.',
        ]);

        $rawIdentifier = trim((string) $validated['identifier']);
        $isEmail = filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL) !== false;
        $genericSuccess = 'Jika akun dengan email aktif terdaftar, tautan reset kata sandi telah dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.';

        $employee = Employee::query()
            ->when(
                $isEmail,
                fn ($query) => $query->whereRaw('LOWER(email) = ?', [strtolower($rawIdentifier)]),
                fn ($query) => $query->where('employee_code', strtoupper($rawIdentifier)),
            )
            ->first();

        $user = null;

        if ($employee instanceof Employee) {
            if (! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
                return back()->with('status', $genericSuccess);
            }

            if (blank($employee->email)) {
                throw ValidationException::withMessages([
                    'identifier' => 'Email karyawan belum terdaftar. Silakan hubungi admin/HRD untuk menambahkan alamat email.',
                ]);
            }

            try {
                $user = $this->portalAccounts->createOrSyncFromEmployee($employee);
            } catch (QueryException $e) {
                report($e);

                throw ValidationException::withMessages([
                    'identifier' => 'Akun belum dapat diproses. Silakan hubungi admin/HRD.',
                ]);
            }
        } elseif ($isEmail) {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [strtolower($rawIdentifier)])
                ->orderByRaw("CASE WHEN role = 'user' THEN 0 ELSE 1 END")
                ->first();

            if ($user && $user->employee_id) {
                $employee = Employee::query()->find($user->employee_id);
                if (! $employee || ! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
                    return back()->with('status', $genericSuccess);
                }
            }
        }

        if (! $user || $user->isSuspended()) {
            return back()->with('status', $genericSuccess);
        }

        if (str_ends_with(strtolower((string) $user->email), '@local.portal') || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'identifier' => 'Email karyawan belum terdaftar. Silakan hubungi admin/HRD untuk menambahkan alamat email.',
            ]);
        }

        $token = Password::broker()->createToken($user);
        $resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ], false));
        $expiresInMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords', 'users').'.expire', 60);

        try {
            Mail::to($user->email)->send(new PortalPasswordResetMail(
                recipientName: $employee?->full_name ?: $user->name,
                resetUrl: $resetUrl,
                employeeCode: $employee?->employee_code,
                expiresInMinutes: $expiresInMinutes,
            ));
        } catch (\Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'identifier' => 'Gagal mengirim email reset kata sandi. Silakan coba lagi atau hubungi admin/HRD.',
            ]);
        }

        return back()->with('status', $genericSuccess);
    }

    public function loginWithWhatsApp(Request $request): RedirectResponse
    {
        $errorField = $request->has('password') ? 'password' : 'phone';

        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30'],
            'password' => ['required_without:phone', 'nullable', 'string', 'max:255'],
            'phone' => ['required_without:password', 'nullable', 'string', 'max:255'],
        ], [
            'employee_code.required' => 'ID karyawan wajib diisi.',
            'password.required_without' => 'Kata sandi wajib diisi.',
            'phone.required_without' => 'Kata sandi wajib diisi.',
        ]);

        $employeeCode = strtoupper(trim((string) $validated['employee_code']));
        $rawSecret = (string) ($request->has('password')
            ? ($validated['password'] ?? '')
            : ($validated['phone'] ?? ''));

        $employee = Employee::query()
            ->where('employee_code', $employeeCode)
            ->first()
            ?? Employee::query()
                ->whereRaw('LOWER(employee_code) = ?', [strtolower($employeeCode)])
                ->first();

        if (! $employee instanceof Employee || ! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
            throw ValidationException::withMessages([
                'employee_code' => 'Akun HSS (Humi Self-service) tidak aktif.',
            ]);
        }

        if (! $this->portalAccounts->verifyPortalCredentials($employee, $rawSecret)) {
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
