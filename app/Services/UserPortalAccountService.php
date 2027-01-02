<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use App\Support\UserPassword;
use App\Support\WhatsAppPhone;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserPortalAccountService
{
    public function __construct(private readonly WahaClient $wahaClient) {}

    public function createOrSyncFromPhone(string $phone): ?User
    {
        $normalizedPhone = WhatsAppPhone::normalize($phone);

        if ($normalizedPhone === '') {
            return null;
        }

        $employee = Employee::query()
            ->where('phone', $normalizedPhone)
            ->orWhere('phone', $phone)
            ->first();

        if (! $employee) {
            return null;
        }

        return $this->createOrSyncFromEmployee($employee);
    }

    public function createOrSyncFromEmail(string $email): ?User
    {
        $normalizedEmail = strtolower(trim($email));

        if ($normalizedEmail === '') {
            return null;
        }

        $employee = Employee::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if (! $employee) {
            return null;
        }

        return $this->createOrSyncFromEmployee($employee);
    }

    public function createOrSyncFromEmployee(Employee $employee): ?User
    {
        return $this->upsertFromEmployee($employee, resetPasswordToDefault: false, sendCredentialMessage: false);
    }

    public function activateFromEmployee(Employee $employee): ?User
    {
        return $this->upsertFromEmployee($employee, resetPasswordToDefault: true, sendCredentialMessage: false);
    }

    /**
     * Create or reset a portal account and return the temporary password for invitation delivery.
     *
     * @return array{user: User, password: string}|null
     */
    public function inviteFromEmployee(Employee $employee): ?array
    {
        if (! $employee->email) {
            return null;
        }

        $normalizedPhone = $employee->phone
            ? WhatsAppPhone::normalize($employee->phone)
            : '';
        $password = $normalizedPhone !== ''
            ? UserPassword::defaultFromPhone($normalizedPhone)
            : str()->random(16);
        $user = $this->upsertFromEmployee(
            $employee,
            resetPasswordToDefault: true,
            sendCredentialMessage: false,
            invitationPassword: $password,
        );

        return $user ? ['user' => $user, 'password' => $password] : null;
    }

    public function createOrSyncForPasswordLogin(Employee $employee): ?User
    {
        return $this->upsertFromEmployee($employee, resetPasswordToDefault: true, sendCredentialMessage: false);
    }

    /**
     * Reset an employee's portal account password back to their normalized WhatsApp number.
     *
     * @return array{user: User, default_password: string}|null
     */
    public function resetPasswordToDefaultWhatsApp(Employee $employee): ?array
    {
        $normalizedPhone = WhatsAppPhone::normalize((string) $employee->phone);

        if ($normalizedPhone === '') {
            return null;
        }

        if (! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
            return null;
        }

        $defaultPassword = UserPassword::defaultFromPhone($normalizedPhone);
        $user = $this->findPortalUserForEmployee($employee);

        if (! $user) {
            $user = $this->upsertFromEmployee(
                $employee,
                resetPasswordToDefault: false,
                sendCredentialMessage: false,
            );
        }

        if (! $user) {
            return null;
        }

        $user->forceFill([
            'password' => $defaultPassword,
            'password_changed_at' => null,
            'requires_password_change' => false,
            'remember_token' => null,
        ])->save();

        try {
            $user->tokens()->delete();
        } catch (\Throwable $exception) {
            report($exception);
        }

        return [
            'user' => $user,
            'default_password' => $defaultPassword,
        ];
    }

    private function upsertFromEmployee(
        Employee $employee,
        bool $resetPasswordToDefault,
        bool $sendCredentialMessage,
        ?string $invitationPassword = null,
    ): ?User {
        if (! $employee->is_active || $employee->employment_status === 'resigned' || ($employee->offboarded_at !== null && $employee->offboarded_at->lte(today()))) {
            return null;
        }

        if (! $employee->email && ! $employee->phone) {
            return null;
        }

        $normalizedPhone = $employee->phone
            ? WhatsAppPhone::normalize($employee->phone)
            : null;

        if (! $employee->email && ($normalizedPhone === null || $normalizedPhone === '')) {
            return null;
        }

        $ownerId = (int) $employee->user_id;

        $user = User::query()
            ->where('parent_user_id', $ownerId)
            ->where('employee_id', $employee->id)
            ->first();

        $user ??= User::query()
            ->where('parent_user_id', $ownerId)
            ->where(function ($query) use ($employee, $normalizedPhone): void {
                if ($employee->email) {
                    $query->where('email', $employee->email);
                }

                if ($normalizedPhone) {
                    $employee->email
                        ? $query->orWhere('phone', $normalizedPhone)
                        : $query->where('phone', $normalizedPhone);
                }
            })
            ->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => $employee->full_name,
                'email' => $employee->email ?: $this->portalPlaceholderEmail($employee, (string) $normalizedPhone),
                'phone' => $normalizedPhone,
                'password' => $invitationPassword
                    ?: ($normalizedPhone
                        ? UserPassword::defaultFromPhone($normalizedPhone)
                        : str()->random(32)),
                'role' => 'user',
                'parent_user_id' => $ownerId,
                'employee_id' => $employee->id,
                'email_verified_at' => null,
                'phone_verified_at' => null,
                'requires_password_change' => $resetPasswordToDefault,
                'password_changed_at' => null,
            ]);

            if ($sendCredentialMessage) {
                $this->sendCredentialMessage($user);
            }

            return $user;
        }

        $user->fill([
            'name' => $employee->full_name,
            'email' => $employee->email ?: $user->email ?: $this->portalPlaceholderEmail($employee, (string) $normalizedPhone),
            'phone' => $normalizedPhone,
            'role' => 'user',
            'parent_user_id' => $ownerId,
            'employee_id' => $employee->id,
        ]);

        if ($user->isDirty('email')) {
            $user->forceFill([
                'email_verified_at' => null,
            ]);
        }

        if ($user->isDirty('phone')) {
            $user->forceFill(['phone_verified_at' => null]);
        }

        if ($resetPasswordToDefault) {
            $user->forceFill([
                'password' => $invitationPassword
                    ?? ($normalizedPhone ? UserPassword::defaultFromPhone($normalizedPhone) : str()->random(32)),
                'email_verified_at' => null,
                'requires_password_change' => true,
                'password_changed_at' => null,
            ]);
        }

        if ($user->isDirty()) {
            $user->save();
        }

        if ($sendCredentialMessage) {
            $this->sendCredentialMessage($user);
        }

        return $user;
    }

    public function findPortalUserForEmployee(Employee $employee): ?User
    {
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

        return $existingUser;
    }

    public function verifyPortalCredentials(Employee $employee, string $rawSecret): bool
    {
        if ($rawSecret === '') {
            return false;
        }

        $existingUser = $this->findPortalUserForEmployee($employee);
        $employeePhone = WhatsAppPhone::normalize((string) $employee->phone);
        $isPhoneLike = preg_match('/^[\d\s+\-().]+$/', $rawSecret) === 1;
        $normalizedInputPhone = $isPhoneLike ? WhatsAppPhone::normalize($rawSecret) : '';

        if ($existingUser !== null) {
            $storedPhone = WhatsAppPhone::normalize((string) ($existingUser->phone ?? ''));
            $isStaleDefaultPhone = $existingUser->password_changed_at === null
                && $storedPhone !== ''
                && $employeePhone !== ''
                && $storedPhone !== $employeePhone
                && $normalizedInputPhone !== ''
                && hash_equals($storedPhone, $normalizedInputPhone);

            if (! $isStaleDefaultPhone && Hash::check($rawSecret, (string) $existingUser->password)) {
                return true;
            }

            if ($existingUser->password_changed_at !== null) {
                return false;
            }

            if ($storedPhone !== '' && ! Hash::check($storedPhone, (string) $existingUser->password)) {
                return false;
            }
        }

        return $isPhoneLike
            && $normalizedInputPhone !== ''
            && $employeePhone !== ''
            && hash_equals($employeePhone, $normalizedInputPhone);
    }

    public function matchesCurrentPassword(User $user, string $rawCurrentPassword): bool
    {
        if ($rawCurrentPassword === '') {
            return false;
        }

        if (Hash::check($rawCurrentPassword, (string) $user->password)) {
            return true;
        }

        if ($user->password_changed_at !== null) {
            return false;
        }

        if (preg_match('/^[\d\s+\-().]+$/', $rawCurrentPassword) !== 1) {
            return false;
        }

        $normalizedInput = WhatsAppPhone::normalize($rawCurrentPassword);
        if ($normalizedInput === '') {
            return false;
        }

        $employeePhone = '';
        if ($user->employee_id) {
            $employeePhone = WhatsAppPhone::normalize((string) Employee::query()->whereKey($user->employee_id)->value('phone'));
        }

        $userPhone = WhatsAppPhone::normalize((string) ($user->phone ?? ''));
        $defaultPhone = $userPhone !== '' ? $userPhone : $employeePhone;

        if ($defaultPhone === '' || ! Hash::check($defaultPhone, (string) $user->password)) {
            return false;
        }

        return ($userPhone !== '' && hash_equals($userPhone, $normalizedInput))
            || ($employeePhone !== '' && hash_equals($employeePhone, $normalizedInput));
    }

    public function markPortalIdentityVerified(User $user): void
    {
        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ?? now(),
            'phone_verified_at' => $user->phone_verified_at ?? now(),
            'requires_password_change' => false,
        ]);
        if ($user->isDirty()) {
            $user->save();
        }
    }

    private function sendCredentialMessage(User $user): void
    {
        if (! config('services.waha.enabled')) {
            return;
        }

        $message = implode("\n", [
            'Akun HSS (Humi Self-service) Anda sudah dibuat.',
            'Masuk menggunakan ID karyawan dan nomor WhatsApp yang terdaftar pada data karyawan Anda.',
            'Halaman login HSS: '.route('portal.login'),
        ]);

        try {
            $this->wahaClient->sendTextToPhone((string) $user->phone, $message);
        } catch (\Throwable $exception) {
            report($exception);

            Log::warning('user.portal_account.whatsapp_failed', [
                'user_id' => $user->id,
                'phone' => $user->phone,
            ]);
        }
    }

    private function portalPlaceholderEmail(Employee $employee, string $normalizedPhone): string
    {
        $employeeCode = $employee->employee_code !== ''
            ? strtolower($employee->employee_code)
            : 'employee-'.$employee->id;

        return sprintf(
            'portal+%s-%s@local.portal',
            $employeeCode,
            $normalizedPhone,
        );
    }
}
