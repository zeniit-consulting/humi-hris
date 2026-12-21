<?php

namespace App\Console\Commands;

use App\Services\ApprovalEscalationService;
use Illuminate\Console\Command;

class EscalateOverdueApprovals extends Command
{
    protected $signature = 'approvals:escalate {--owner= : Limit escalation to a specific owner user ID}';

    protected $description = 'Eskalasi otomatis pengajuan approval yang melewati batas SLA jam.';

    public function handle(ApprovalEscalationService $service): int
    {
        $owner = $this->option('owner');
        $ownerId = $owner !== null && $owner !== '' ? (int) $owner : null;

        $result = $service->escalateOverdue($ownerId);

        $this->info("Auto-eskalasi selesai: {$result['checked']} diperiksa, {$result['escalated']} dieskalasi, {$result['skipped']} dilewati.");

        return self::SUCCESS;
    }
}
