<?php

namespace App\Http\Controllers\Api\Mobile\V1\Concerns;

use App\Models\Employee;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

trait InteractsWithSelfService
{
    private function isSelfServiceUser(User $user): bool
    {
        return $user->role === 'user';
    }

    private function resolveSelfServiceEmployee(User $user): ?Employee
    {
        if ($user->employee_id) {
            $employee = Employee::query()->where('user_id', $user->accountOwnerId())
                ->with(['division:id,name', 'position:id,name,level'])
                ->find($user->employee_id);
            if ($employee) {
                return $employee;
            }
        }

        $hasRealEmail = $user->email && ! str_ends_with($user->email, '@local.portal');
        if (! $hasRealEmail && ! $user->phone) {
            return null;
        }

        return Employee::query()->where('user_id', $user->accountOwnerId())
            ->with(['division:id,name', 'position:id,name,level'])
            ->where(function ($query) use ($user): void {
                if ($user->email && ! str_ends_with($user->email, '@local.portal')) {
                    $query->where('email', $user->email);
                }

                if ($user->phone) {
                    $user->email && ! str_ends_with($user->email, '@local.portal')
                        ? $query->orWhere('phone', $user->phone)
                        : $query->where('phone', $user->phone);
                }
            })
            ->first();
    }

    private function resolveRequiredSelfServiceEmployee(User $user): Employee
    {
        $employee = $this->resolveSelfServiceEmployee($user);

        if (! $employee) {
            throw new HttpException(422, 'Akun ini belum terhubung ke data karyawan.');
        }

        return $employee;
    }

    private function guardSelfServiceRecordOwnership(User $user, int $employeeId): void
    {
        if (! $this->isSelfServiceUser($user)) {
            return;
        }

        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        abort_unless($employee->id === $employeeId, 404);
    }
}
