<?php

use App\Http\Controllers\Settings\ApiKeySettingController;
use App\Http\Controllers\Settings\CompanySettingController;
use App\Http\Controllers\Settings\ComplianceSettingController;
use App\Http\Controllers\Settings\AttendanceSettingController;
use App\Http\Controllers\Settings\LeaveSettingController;
use App\Http\Controllers\Settings\PushNotificationTestController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\PayrollSettingController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SubUserController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use App\Http\Controllers\Settings\WhatsappTestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'account.not_suspended', 'admin.access'])->group(function () {
    Route::redirect('settings', '/settings/profile');
    Route::get('settings/travel-benefits', [\App\Http\Controllers\Settings\TravelBenefitSettingController::class, 'edit'])->name('settings.travel-benefits.edit');
    Route::patch('settings/travel-benefits', [\App\Http\Controllers\Settings\TravelBenefitSettingController::class, 'update'])->name('settings.travel-benefits.update');
    Route::get('settings/compliance', [ComplianceSettingController::class, 'edit'])->name('settings.compliance.edit');
    Route::patch('settings/compliance', [ComplianceSettingController::class, 'update'])->name('settings.compliance.update');
    Route::get('settings/api-keys', [ApiKeySettingController::class, 'index'])->name('settings.api-keys.index');
    Route::post('settings/api-keys', [ApiKeySettingController::class, 'store'])->name('settings.api-keys.store');
    Route::delete('settings/api-keys/{token}', [ApiKeySettingController::class, 'destroy'])->name('settings.api-keys.destroy');
    Route::post('settings/travel-benefits/rates', [\App\Http\Controllers\Settings\TravelBenefitSettingController::class, 'rate'])->name('settings.travel-benefits.rates');
    Route::post('settings/travel-benefits/policies', [\App\Http\Controllers\Settings\TravelBenefitSettingController::class, 'policy'])->name('settings.travel-benefits.policies');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('settings/company', [CompanySettingController::class, 'update'])->name('company.update');
    Route::get('settings/attendance', [AttendanceSettingController::class, 'edit'])->name('settings.attendance.edit');
    Route::patch('settings/attendance', [AttendanceSettingController::class, 'update'])->name('settings.attendance.update');
    Route::post('settings/attendance/sync-lateness', [AttendanceSettingController::class, 'syncLateness'])->name('settings.attendance.sync-lateness');
    Route::get('settings/leave', [LeaveSettingController::class, 'edit'])->name('settings.leave.edit');
    Route::patch('settings/leave', [LeaveSettingController::class, 'update'])->name('settings.leave.update');
    Route::get('settings/overtime', [PayrollSettingController::class, 'editOvertime'])->name('settings.overtime.edit');
    Route::patch('settings/overtime', [PayrollSettingController::class, 'updateOvertime'])->name('settings.overtime.update');
    Route::get('settings/payroll', [PayrollSettingController::class, 'edit'])->name('settings.payroll.edit');
    Route::patch('settings/payroll', [PayrollSettingController::class, 'update'])->name('settings.payroll.update');
    Route::get('settings/users', [SubUserController::class, 'index'])->name('settings.users.index');
    Route::post('settings/users', [SubUserController::class, 'store'])->name('settings.users.store');
    Route::put('settings/users/{subUser}', [SubUserController::class, 'update'])->name('settings.users.update');
    Route::delete('settings/users/{subUser}', [SubUserController::class, 'destroy'])->name('settings.users.destroy');
    Route::get('settings/whatsapp', [WhatsappTestController::class, 'show'])->name('settings.whatsapp.show');
    Route::post('settings/whatsapp/send', [WhatsappTestController::class, 'send'])->name('settings.whatsapp.send');
    Route::post('settings/push-notification/test', [PushNotificationTestController::class, 'send'])->name('settings.push-notification.test');
});

Route::middleware(['auth', 'account.activated', 'account.not_suspended'])->group(function () {
    Route::get('settings/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::post('settings/password/skip', [PasswordController::class, 'skipPrompt'])
        ->name('user-password.skip');
});

Route::middleware(['auth', 'account.activated', 'account.not_suspended', 'admin.access'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');
});
