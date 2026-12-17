<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\EmployeeReprimand;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfInstance;
use Carbon\Carbon;

class ReprimandLetterService
{
    /**
     * Determine whether this reprimand level generates an official warning letter PDF.
     */
    public function supportsPdf(EmployeeReprimand $reprimand): bool
    {
        return in_array($reprimand->level, ['sp1', 'sp2', 'sp3'], true);
    }

    /**
     * Build the DomPDF document and suggested filename for SP 1 / SP 2 / SP 3.
     *
     * @return array{pdf: DomPdfInstance, filename: string}
     */
    public function make(EmployeeReprimand $reprimand): array
    {
        abort_unless($this->supportsPdf($reprimand), 404);

        $reprimand->loadMissing([
            'employee.division',
            'employee.position',
            'employee.subCompany',
        ]);

        $employee = $reprimand->employee;
        $companySetting = CompanySetting::query()
            ->withoutGlobalScopes()
            ->where('user_id', $reprimand->user_id)
            ->first();

        $meta = $this->levelMetadata($reprimand->level);
        $issuedDate = $reprimand->issued_date ? Carbon::parse($reprimand->issued_date) : null;
        $incidentDate = $reprimand->incident_date ? Carbon::parse($reprimand->incident_date) : null;
        $expiresAt = $reprimand->validity_months && $issuedDate
            ? $issuedDate->copy()->addMonths((int) $reprimand->validity_months)
            : null;

        $logoFullPath = ! empty($companySetting?->logo_path)
            ? public_path('storage/'.$companySetting->logo_path)
            : null;
        if ($logoFullPath && ! is_file($logoFullPath)) {
            $logoFullPath = null;
        }

        $filename = sprintf(
            '%s_%s_%s.pdf',
            strtoupper($reprimand->level),
            preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $reprimand->reprimand_number),
            $employee?->employee_code ?: 'karyawan'
        );

        $pdf = Pdf::loadView('hris.reprimands.letter_pdf', [
            'reprimand' => $reprimand,
            'employee' => $employee,
            'companySetting' => $companySetting,
            'documentSigner' => app(DocumentSignerService::class)->forCompany($companySetting),
            'logoFullPath' => $logoFullPath,
            'documentTitle' => $meta['title'],
            'levelBadge' => $meta['badge'],
            'consequenceClause' => $meta['consequence'],
            'issuedDateLabel' => $this->formatIndonesianDate($issuedDate),
            'incidentDateLabel' => $this->formatIndonesianDate($incidentDate),
            'expiresAtLabel' => $this->formatIndonesianDate($expiresAt),
        ])->setPaper('a4', 'portrait');

        return [
            'pdf' => $pdf,
            'filename' => $filename,
        ];
    }

    /**
     * @return array{title: string, badge: string, consequence: string}
     */
    private function levelMetadata(string $level): array
    {
        return match ($level) {
            'sp1' => [
                'title' => 'SURAT PERINGATAN PERTAMA (SP 1)',
                'badge' => 'SP 1',
                'consequence' => 'Surat Peringatan Pertama ini diberikan sebagai bentuk pembinaan dan teguran tertulis atas pelanggaran disiplin kerja yang terjadi. Apabila di kemudian hari selama masa berlaku surat peringatan ini Saudara/i masih melakukan pelanggaran serupa atau pelanggaran tata tertib perusahaan lainnya, maka manajemen akan memberikan sanksi lanjutan berupa Surat Peringatan Kedua (SP 2).',
            ],
            'sp2' => [
                'title' => 'SURAT PERINGATAN KEDUA (SP 2)',
                'badge' => 'SP 2',
                'consequence' => 'Surat Peringatan Kedua ini diterbitkan mengingat pelanggaran yang dilakukan atau tidak tercapainya perbaikan atas peringatan sebelumnya. Apabila selama masa berlaku surat ini Saudara/i kembali melakukan pelanggaran disiplin kerja, maka perusahaan akan meningkatkan sanksi menjadi Surat Peringatan Ketiga / Terakhir (SP 3).',
            ],
            default => [
                'title' => 'SURAT PERINGATAN KETIGA / TERAKHIR (SP 3)',
                'badge' => 'SP 3',
                'consequence' => 'Surat Peringatan Ketiga ini merupakan peringatan terakhir dari perusahaan. Apabila selama masa berlaku surat ini Saudara/i kembali melakukan pelanggaran kedisiplinan atau tidak menunjukkan perbaikan kinerja/perilaku sesuai ketentuan, maka perusahaan dapat menjatuhkan sanksi tegas hingga Pemutusan Hubungan Kerja (PHK) sesuai peraturan perusahaan dan perundang-undangan ketenagakerjaan yang berlaku.',
            ],
        };
    }

    private function formatIndonesianDate(?Carbon $date): ?string
    {
        if (! $date) {
            return null;
        }

        return $date->copy()->locale('id')->translatedFormat('d F Y');
    }
}
