<?php

namespace App\Observers;

use App\Services\EmployeeInAppNotificationService;
use Illuminate\Database\Eloquent\Model;

class ApprovalInAppNotificationObserver
{
    public function created(Model $request): void
    {
        if (in_array($request->status, ['approved', 'rejected'], true)) {
            app(EmployeeInAppNotificationService::class)->requestDecided($request);
        }
    }

    public function updated(Model $request): void
    {
        if (! $request->wasChanged('status')) {
            return;
        }
        $notifications = app(EmployeeInAppNotificationService::class);
        $notifications->archivePreviousDecision($request, (string) $request->getOriginal('status'));
        if (in_array($request->status, ['approved', 'rejected'], true)) {
            $notifications->requestDecided($request);
        }
    }
}
