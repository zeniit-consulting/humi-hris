<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\EmployeeInAppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeNotificationController extends Controller
{
    use InteractsWithSelfService;

    public function index(Request $request): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());

        return response()->json(['success' => true, 'data' => app(\App\Services\EmployeeInAppNotificationService::class)->inbox($request->user()->accountOwnerId(), $employee->id)]);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $row = EmployeeInAppNotification::query()->where('user_id', $request->user()->accountOwnerId())->where('employee_id', $employee->id)->findOrFail($notification);
        if ($row->read_at === null) {
            $row->update(['read_at' => now()]);
        }

        return response()->json(['success' => true, 'data' => ['id' => $row->id, 'read_at' => $row->read_at->toIso8601String()]]);
    }
}
