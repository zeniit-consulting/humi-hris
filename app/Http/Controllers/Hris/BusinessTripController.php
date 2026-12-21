<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\BusinessTrip;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\TravelAllowanceRate;
use App\Services\BusinessTripService;
use App\Services\DocumentSignerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BusinessTripController extends Controller
{
    use InteractsWithSelfService;

    private function access(Request $request, ?BusinessTrip $trip = null): ?Employee
    {
        $owner = $request->user()->accountOwnerId();
        app(BusinessTripService::class)->ensureEnabled($owner);
        if ($trip) {
            abort_unless((int) $trip->user_id === $owner, 404);
        }
        if ($request->user()->role === 'user') {
            $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
            if ($trip) {
                abort_unless((int) $trip->employee_id === (int) $employee->id, 404);
            }

            return $employee;
        }
        abort_unless($request->user()->role !== 'client_supervisor' && $request->user()->hasModulePermission('payrolls'), 403);
        if ($trip) {
            abort_unless(Employee::query()->where('user_id', $owner)->whereKey($trip->employee_id)->exists(), 404);
        }

        return null;
    }

    public function index(Request $request)
    {
        $employee = $this->access($request);
        $owner = $request->user()->accountOwnerId();
        $employee?->loadMissing('position');
        $rates = TravelAllowanceRate::query()->where('user_id', $owner)->where('is_active', true)
            ->when($employee, fn ($query) => $query->whereIn('position_level', ['*', (string) $employee->position?->level]))
            ->orderBy('city')->get(['city', 'position_level', 'daily_amount', 'pocket_amount']);
        $trips = BusinessTrip::query()->where('user_id', $owner)->whereHas('employee')->when($employee, fn ($query) => $query->where('employee_id', $employee->id))
            ->with('employee:id,employee_code,first_name,last_name')->latest('id')->paginate(20)->withQueryString();

        return Inertia::render($employee ? 'portal/business-trips' : 'hris/business-trips/index', [
            'trips' => $trips, 'employees' => $employee ? [] : Employee::query()->where('user_id', $owner)->where('is_active', true)->with('position:id,level')->orderBy('first_name')->get(['id', 'employee_code', 'first_name', 'last_name', 'position_id']),
            'destinations' => $rates->pluck('city')->unique()->values(),
            'rates' => $rates,
            'employeeLevel' => $employee?->position?->level, 'portal' => $employee !== null,
        ]);
    }

    public function store(Request $request)
    {
        $employee = $this->access($request);
        $owner = $request->user()->accountOwnerId();
        $data = $request->validate([
            'employee_id' => [$employee ? 'nullable' : 'required', 'integer', Rule::exists('employees', 'id')->where('user_id', $owner)],
            'destination' => ['required', 'string', 'max:100'], 'purpose' => ['required', 'string', 'max:3000'],
            'start_date' => ['required', 'date_format:Y-m-d'], 'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'estimated_expenses' => ['required', 'numeric', 'min:0', 'max:999999999999'], 'advance_requested' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ]);
        $employee ??= Employee::query()->where('user_id', $owner)->findOrFail($data['employee_id']);
        app(BusinessTripService::class)->create($employee, $data);

        return back()->with('success', 'Pengajuan perjalanan dinas dikirim untuk approval.');
    }

    public function decide(Request $request, BusinessTrip $trip)
    {
        $employee = $this->access($request, $trip);
        abort_if($employee !== null, 403);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000']]);
        app(BusinessTripService::class)->decide($trip, $request->user(), $data['decision'] === 'approve', $data['reason'] ?? null);

        return back()->with('success', 'Keputusan perjalanan dinas disimpan.');
    }

    public function advance(Request $request, BusinessTrip $trip)
    {
        abort_if($this->access($request, $trip) !== null, 403);
        $data = $request->validate(['reference' => ['required', 'string', 'max:255']]);
        app(BusinessTripService::class)->payAdvance($trip, $request->user(), $data['reference']);

        return back()->with('success', 'Pencairan cash advance dicatat.');
    }

    public function settle(Request $request, BusinessTrip $trip)
    {
        $this->access($request, $trip);
        $data = $request->validate([
            'actual_days' => ['required', 'integer', 'min:0'], 'notes' => ['nullable', 'string', 'max:2000'],
            'expenses' => ['nullable', 'array', 'max:25'], 'expenses.*.description' => ['required', 'string', 'max:255'],
            'expenses.*.date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now($trip->employee?->timezone ?: config('app.timezone'))->toDateString()],
            'expenses.*.amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'expenses.*.receipts' => ['required', 'array', 'min:1', 'max:10'],
            'expenses.*.receipts.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);
        app(BusinessTripService::class)->submitSettlement($trip, $data);

        return back()->with('success', 'Realisasi dikirim untuk review Finance.');
    }

    public function review(Request $request, BusinessTrip $trip)
    {
        abort_if($this->access($request, $trip) !== null, 403);
        $data = $request->validate(['decision' => ['required', 'in:approve,revision'], 'notes' => ['required_if:decision,revision', 'nullable', 'string', 'max:2000']]);
        app(BusinessTripService::class)->reviewSettlement($trip, $request->user(), $data['decision'] === 'approve', $data['notes'] ?? null);

        return back()->with('success', 'Review realisasi disimpan.');
    }

    public function close(Request $request, BusinessTrip $trip)
    {
        abort_if($this->access($request, $trip) !== null, 403);
        $data = $request->validate(['refund_received' => ['required', 'numeric', 'min:0'], 'additional_paid' => ['required', 'numeric', 'min:0'], 'reference' => ['required', 'string', 'max:255']]);
        app(BusinessTripService::class)->close($trip, $request->user(), $data);

        return back()->with('success', 'Rekonsiliasi selesai.');
    }

    public function letter(Request $request, BusinessTrip $trip)
    {
        $this->access($request, $trip);
        abort_unless($trip->status === 'approved', 403, 'Surat tugas tersedia setelah approval selesai.');
        $setting = CompanySetting::forAccount((int) $trip->user_id)->first();

        return Pdf::loadView('hris.business_trips.letter', ['trip' => $trip->load('employee.position', 'employee.division'), 'company' => $setting, 'documentSigner' => app(DocumentSignerService::class)->forCompany($setting)])
            ->setPaper('a4')->download($trip->number.'.pdf');
    }

    public function receipt(Request $request, BusinessTrip $trip, int $line, int $file)
    {
        $this->access($request, $trip);
        $attachment = $trip->expenses[$line]['files'][$file] ?? null;
        abort_unless($attachment && str_starts_with($attachment['path'], 'business-trip-receipts/') && Storage::disk('local')->exists($attachment['path']), 404);

        return Storage::disk('local')->download($attachment['path'], $attachment['name']);
    }
}
