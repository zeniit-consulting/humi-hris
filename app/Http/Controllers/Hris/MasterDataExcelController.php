<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Services\MasterDataExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataExcelController extends Controller
{
    public function __construct(
        private readonly MasterDataExcelService $service,
    ) {}

    public function compensationTemplate(): StreamedResponse
    {
        return $this->service->compensationTemplate();
    }

    public function exportCompensation(Request $request): StreamedResponse
    {
        return $this->service->exportCompensation($request->user()->accountOwnerId());
    }

    public function importCompensation(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $result = $this->service->importCompensation($request->user()->accountOwnerId(), $request->file('file'));

        return back()->with(
            'success',
            "Berhasil mengimpor {$result['imported']} data ({$result['allowances']} tunjangan, {$result['deductions']} potongan).",
        );
    }

    public function savingInitialTemplate(Request $request): StreamedResponse
    {
        return $this->service->savingInitialTemplate($request->user()->accountOwnerId());
    }

    public function exportSavingInitial(Request $request): StreamedResponse
    {
        return $this->service->exportSavingInitial($request->user()->accountOwnerId());
    }

    public function importSavingInitial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
            'overwrite' => ['boolean'],
        ]);

        $result = $this->service->importSavingInitial(
            $request->user()->accountOwnerId(),
            $request->file('file'),
            (bool) ($data['overwrite'] ?? false),
        );

        return back()->with(
            'success',
            "Berhasil memperbarui {$result['updated']} saldo awal tabungan ({$result['skipped']} dilewati).",
        );
    }

    public function leaveBalanceTemplate(Request $request): StreamedResponse
    {
        $year = (int) $request->query('year', now()->year);

        return $this->service->leaveBalanceTemplate($request->user()->accountOwnerId(), $year);
    }

    public function exportLeaveBalance(Request $request): StreamedResponse
    {
        $year = (int) $request->query('year', now()->year);

        return $this->service->exportLeaveBalance($request->user()->accountOwnerId(), $year);
    }

    public function importLeaveBalance(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $result = $this->service->importLeaveBalance($request->user()->accountOwnerId(), $request->file('file'));

        return back()->with(
            'success',
            "Berhasil mengimpor {$result['adjusted']} penyesuaian saldo cuti ke ledger.",
        );
    }
}
