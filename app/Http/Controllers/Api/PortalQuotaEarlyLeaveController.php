<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Services\QuotaEarlyLeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PortalQuotaEarlyLeaveController extends Controller
{
    use InteractsWithSelfService;

    public function store(Request $request, QuotaEarlyLeaveService $service): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $data = $request->validate(['departure_at' => ['required', 'date'], 'reason' => ['required', 'string', 'max:800']]);
        $row = $service->submit($employee, Carbon::parse($data['departure_at']), $data['reason']);

        return response()->json(['success' => true, 'message' => 'Pengajuan pulang mendahului dikirim untuk approval atasan. Tetap lakukan absensi pulang saat meninggalkan tempat kerja.', 'data' => ['id' => $row->id]]);
    }
}
