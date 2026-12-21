<?php

namespace App\Console\Commands;

use App\Models\CompanySetting;
use App\Services\CompanySavingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DisburseCompanySavings extends Command
{
    protected $signature = 'company-savings:disburse {--owner= : Account owner user ID} {--date= : Override evaluation date (Y-m-d)}';

    protected $description = 'Execute periodic company saving disbursement above minimum retained balance.';

    public function handle(CompanySavingService $savings): int
    {
        $ownerOption = $this->option('owner');
        $asOf = $this->option('date') ? Carbon::parse((string) $this->option('date')) : now();

        $settings = CompanySetting::query()
            ->withoutGlobalScopes()
            ->where('company_saving_enabled', true)
            ->when($ownerOption, fn ($query) => $query->where('user_id', (int) $ownerOption))
            ->get(['user_id', 'company_saving_disbursement_period']);

        $totalEmployees = 0;
        $totalAmount = 0.0;

        foreach ($settings as $setting) {
            $result = $savings->disbursePeriodic((int) $setting->user_id, $asOf);
            $totalEmployees += $result['disbursed_count'];
            $totalAmount += $result['total_amount'];

            if ($result['disbursed_count'] > 0) {
                $this->line(sprintf(
                    'Owner #%d: %d karyawan dicairkan, total Rp %s.',
                    $setting->user_id,
                    $result['disbursed_count'],
                    number_format($result['total_amount'], 0, ',', '.'),
                ));
            }
        }

        $this->info(sprintf(
            'Pencairan periodik selesai (%s): %d karyawan, total Rp %s.',
            $asOf->toDateString(),
            $totalEmployees,
            number_format($totalAmount, 0, ',', '.'),
        ));

        return self::SUCCESS;
    }
}
