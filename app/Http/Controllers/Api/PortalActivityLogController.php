<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\EmployeeActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PortalActivityLogController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date'],
            'category' => ['nullable', Rule::in(EmployeeActivityLog::CATEGORIES)],
        ]);

        $query = EmployeeActivityLog::query()
            ->where('user_id', $user->accountOwnerId())
            ->where('employee_id', $employee->id);

        if (! empty($validated['date'])) {
            $query->whereDate('activity_date', $validated['date']);
        } elseif (! empty($validated['month'])) {
            [$year, $month] = array_map('intval', explode('-', $validated['month']));
            $query->whereYear('activity_date', $year)->whereMonth('activity_date', $month);
        }

        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        $items = $query
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (EmployeeActivityLog $log): array => $this->transform($log))
            ->values();

        $today = Carbon::today($employee->timezone ?: config('app.timezone'));
        $todayCount = EmployeeActivityLog::query()
            ->where('user_id', $user->accountOwnerId())
            ->where('employee_id', $employee->id)
            ->whereDate('activity_date', $today->toDateString())
            ->count();
        $monthCount = EmployeeActivityLog::query()
            ->where('user_id', $user->accountOwnerId())
            ->where('employee_id', $employee->id)
            ->whereYear('activity_date', $today->year)
            ->whereMonth('activity_date', $today->month)
            ->count();

        return $this->success([
            'summary' => [
                'today_count' => $todayCount,
                'month_count' => $monthCount,
                'today_date' => $today->toDateString(),
            ],
            'items' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        $validated = $this->validatePayload($request);

        $log = EmployeeActivityLog::query()->create([
            'user_id' => $user->accountOwnerId(),
            'employee_id' => $employee->id,
            'activity_date' => $validated['activity_date'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'category' => $validated['category'] ?? 'pekerjaan',
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
        ]);

        return $this->success($this->transform($log), 'Catatan aktivitas berhasil disimpan.', 201);
    }

    public function update(Request $request, EmployeeActivityLog $activityLog): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        if ((int) $activityLog->user_id !== $user->accountOwnerId() || (int) $activityLog->employee_id !== (int) $employee->id) {
            return $this->error('Catatan aktivitas tidak ditemukan.', 404);
        }

        $validated = $this->validatePayload($request);

        $activityLog->update([
            'activity_date' => $validated['activity_date'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'category' => $validated['category'] ?? 'pekerjaan',
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
        ]);

        return $this->success($this->transform($activityLog->fresh()), 'Catatan aktivitas berhasil diperbarui.');
    }

    public function destroy(Request $request, EmployeeActivityLog $activityLog): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->resolveRequiredSelfServiceEmployee($user);

        if ((int) $activityLog->user_id !== $user->accountOwnerId() || (int) $activityLog->employee_id !== (int) $employee->id) {
            return $this->error('Catatan aktivitas tidak ditemukan.', 404);
        }

        $activityLog->delete();

        return $this->success(null, 'Catatan aktivitas berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'activity_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', Rule::in(EmployeeActivityLog::CATEGORIES)],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
        ], [
            'activity_date.required' => 'Tanggal aktivitas wajib diisi.',
            'title.required' => 'Judul aktivitas wajib diisi.',
            'end_time.after_or_equal' => 'Jam selesai tidak boleh lebih awal dari jam mulai.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function transform(EmployeeActivityLog $log): array
    {
        return [
            'id' => $log->id,
            'activity_date' => $log->activity_date?->format('Y-m-d'),
            'title' => $log->title,
            'description' => $log->description,
            'category' => $log->category ?: 'pekerjaan',
            'start_time' => $log->start_time ? substr((string) $log->start_time, 0, 5) : null,
            'end_time' => $log->end_time ? substr((string) $log->end_time, 0, 5) : null,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }
}
