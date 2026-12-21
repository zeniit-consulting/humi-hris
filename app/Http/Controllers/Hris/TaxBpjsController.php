<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\TaxAndBpjsReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaxBpjsController extends Controller
{
    public function __construct(
        private readonly TaxAndBpjsReportService $service,
    ) {}

    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $availableYears = $this->service->availableYears($ownerId);
        $availablePeriods = $this->service->availablePeriods($ownerId);

        $year = (int) $request->query('year', $availableYears[0] ?? now()->year);
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->year;
        }

        $period = (string) $request->query('period', $availablePeriods[0] ?? now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = now()->format('Y-m');
        }

        $annual = $this->service->annualTaxSummary($ownerId, $year);
        $ebupot = $this->service->monthlyEbupotRows($ownerId, $period);
        $bpjsKesRows = $this->service->monthlyBpjsKesehatanRows($ownerId, $period);
        $bpjsTkRows = $this->service->monthlyBpjsTkRows($ownerId, $period);

        return Inertia::render('hris/tax-bpjs/index', [
            'year' => $year,
            'period' => $period,
            'availableYears' => $availableYears,
            'availablePeriods' => $availablePeriods,
            'annualRows' => $annual['rows'],
            'ebupotRows' => $ebupot['rows'],
            'bpjsKesRows' => $bpjsKesRows,
            'bpjsTkRows' => $bpjsTkRows,
            'warnings' => array_values(array_merge($annual['warnings'], $ebupot['warnings'])),
        ]);
    }

    public function download1721A1(Request $request, Employee $employee): HttpResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $employee->user_id === $ownerId, 404);

        $year = (int) $request->query('year', now()->year);
        $certificate = $this->service->certificateData($ownerId, $employee, $year);
        abort_if($certificate === null, 404, 'Tidak ada data payroll released untuk karyawan ini pada tahun tersebut.');

        $pdf = Pdf::loadView('hris.tax_bpjs.1721_a1_pdf', $certificate)->setPaper('a4');
        $filename = "1721-A1_{$employee->employee_code}_{$year}.pdf";

        return $pdf->download($filename);
    }

    public function exportEbupot(Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $period = $this->resolvePeriod($request);
        $rows = $this->service->monthlyEbupotRows($ownerId, $period)['rows'];

        $headers = [
            'Masa Pajak',
            'Tahun Pajak',
            'Kode Karyawan',
            'Nama Karyawan',
            'NPWP',
            'NIK',
            'ID TKU / Identitas',
            'Status PTKP',
            'Kode Objek Pajak',
            'Penghasilan Bruto',
            'Tarif (%)',
            'PPh 21 Dipotong',
            'Run Payroll',
            'Tipe',
        ];

        $data = array_map(fn (array $row): array => [
            $row['tax_period_month'],
            $row['tax_period_year'],
            $row['employee_code'],
            $row['full_name'],
            $row['npwp'],
            $row['nik'],
            $row['id_tku'],
            $row['ptkp_category'],
            $row['tax_object_code'],
            $row['gross_income'],
            $row['tax_rate_percent'],
            $row['pph21_amount'],
            $row['run_code'],
            $row['run_type'],
        ], $rows);

        return $this->streamXlsx("ebupot_coretax_pph21_{$period}.xlsx", 'e-Bupot PPh 21', $headers, $data);
    }

    public function exportBpjsKesehatan(Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $period = $this->resolvePeriod($request);
        $rows = $this->service->monthlyBpjsKesehatanRows($ownerId, $period);

        $headers = [
            'No Kartu BPJS',
            'NIK',
            'Kode Karyawan',
            'Nama Peserta',
            'Tanggal Lahir',
            'Hubungan Keluarga',
            'Kelas Rawat',
            'Upah Dilaporkan',
            'Iuran Perusahaan (4%)',
            'Iuran Karyawan (1%)',
            'Total Iuran',
            'Status',
        ];

        $data = array_map(fn (array $row): array => [
            $row['bpjs_number'],
            $row['nik'],
            $row['employee_code'],
            $row['full_name'],
            $row['birth_date'],
            $row['family_relation'],
            $row['class'],
            $row['reported_wage'],
            $row['company_amount'],
            $row['employee_amount'],
            $row['total_amount'],
            $row['status'],
        ], $rows);

        return $this->streamXlsx("bpjs_kesehatan_edabu_{$period}.xlsx", 'e-Dabu BPJS Kes', $headers, $data);
    }

    public function exportBpjsTk(Request $request): StreamedResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $period = $this->resolvePeriod($request);
        $rows = $this->service->monthlyBpjsTkRows($ownerId, $period);

        $headers = [
            'No KPJ / BPJS TK',
            'NIK',
            'Kode Karyawan',
            'Nama Tenaga Kerja',
            'Tanggal Lahir',
            'Upah Dilaporkan',
            'JKK (Perusahaan)',
            'JKM (Perusahaan)',
            'JHT (Perusahaan)',
            'JHT (Karyawan)',
            'JP (Perusahaan)',
            'JP (Karyawan)',
            'Total Iuran',
            'Status',
        ];

        $data = array_map(fn (array $row): array => [
            $row['kpj_number'],
            $row['nik'],
            $row['employee_code'],
            $row['full_name'],
            $row['birth_date'],
            $row['reported_wage'],
            $row['jkk_company'],
            $row['jkm_company'],
            $row['jht_company'],
            $row['jht_employee'],
            $row['jp_company'],
            $row['jp_employee'],
            $row['total_amount'],
            $row['status'],
        ], $rows);

        return $this->streamXlsx("bpjs_tk_sipp_{$period}.xlsx", 'SIPP BPJS TK', $headers, $data);
    }

    private function resolvePeriod(Request $request): string
    {
        $period = (string) $request->query('period', now()->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $period) ? $period : now()->format('Y-m');
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function streamXlsx(string $filename, string $title, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($title, $headers, $rows): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle(substr($title, 0, 31));

            foreach ($headers as $idx => $heading) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue($col.'1', $heading);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $lastCol = Coordinate::stringFromColumnIndex(max(1, count($headers)));
            $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);

            if (! empty($rows)) {
                $sheet->fromArray($rows, null, 'A2');
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
