<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\BusinessTrip;
use App\Models\CompanySetting;
use App\Models\TravelAllowanceRate;
use App\Services\BusinessTripService;
use App\Services\DocumentSignerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessTripController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function index(Request $request, BusinessTripService $service): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $ownerId = (int) $employee->user_id;
        $service->ensureEnabled($ownerId);
        $employee->loadMissing('position:id,level');

        $rates = TravelAllowanceRate::forAccount($ownerId)
            ->where('is_active', true)
            ->whereIn('position_level', ['*', (string) $employee->position?->level])
            ->orderBy('city')
            ->get(['city', 'position_level', 'daily_amount', 'pocket_amount']);

        $paginator = BusinessTrip::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->paginate(20);

        return $this->success([
            'items' => collect($paginator->items())->map(fn (BusinessTrip $trip): array => $this->payload($trip))->values(),
            'destinations' => $rates->pluck('city')->unique()->values(),
            'rates' => $rates,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 'Data perjalanan dinas berhasil dimuat.');
    }

    public function store(Request $request, BusinessTripService $service): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $service->ensureEnabled((int) $employee->user_id);

        $data = $request->validate([
            'destination' => ['required', 'string', 'max:100'],
            'purpose' => ['required', 'string', 'max:3000'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'estimated_expenses' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'advance_requested' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ]);

        $trip = $service->create($employee, $data);

        return $this->success(
            $trip instanceof BusinessTrip ? $this->payload($trip) : $trip,
            'Pengajuan perjalanan dinas dikirim untuk approval.',
            201,
        );
    }

    public function settle(Request $request, BusinessTrip $trip, BusinessTripService $service): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $service->ensureEnabled((int) $employee->user_id);
        abort_unless((int) $trip->user_id === (int) $employee->user_id && (int) $trip->employee_id === (int) $employee->id, 404);

        $data = $request->validate([
            'actual_days' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'expenses' => ['nullable', 'array', 'max:25'],
            'expenses.*.description' => ['required', 'string', 'max:255'],
            'expenses.*.date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now($employee->timezone ?: config('app.timezone'))->toDateString()],
            'expenses.*.amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'expenses.*.receipts' => ['required', 'array', 'min:1', 'max:10'],
            'expenses.*.receipts.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);

        $service->submitSettlement($trip, $data);

        return $this->success($this->payload($trip->fresh()), 'Realisasi dikirim untuk review Finance.');
    }

    public function letter(Request $request, BusinessTrip $trip, BusinessTripService $service): Response
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $service->ensureEnabled((int) $employee->user_id);
        abort_unless((int) $trip->user_id === (int) $employee->user_id && (int) $trip->employee_id === (int) $employee->id, 404);
        abort_unless($trip->status === 'approved', 403, 'Surat tugas tersedia setelah approval selesai.');

        $setting = CompanySetting::forAccount((int) $trip->user_id)->first();

        return Pdf::loadView('hris.business_trips.letter', [
            'trip' => $trip->load('employee.position', 'employee.division'),
            'company' => $setting,
            'documentSigner' => app(DocumentSignerService::class)->forCompany($setting),
        ])->setPaper('a4')->download($trip->number.'.pdf');
    }

    public function receipt(Request $request, BusinessTrip $trip, int $line, int $file, BusinessTripService $service): StreamedResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $service->ensureEnabled((int) $employee->user_id);
        abort_unless((int) $trip->user_id === (int) $employee->user_id && (int) $trip->employee_id === (int) $employee->id, 404);

        $attachment = $trip->expenses[$line]['files'][$file] ?? null;
        abort_unless($attachment && str_starts_with($attachment['path'], 'business-trip-receipts/') && Storage::disk('local')->exists($attachment['path']), 404);

        return Storage::disk('local')->download($attachment['path'], $attachment['name']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(BusinessTrip $trip): array
    {
        return array_merge($trip->toArray(), [
            'letter_url' => $trip->status === 'approved' ? url("/api/mobile/v1/portal/business-trips/{$trip->id}/letter") : null,
        ]);
    }
}
