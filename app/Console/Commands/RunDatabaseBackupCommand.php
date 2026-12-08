<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Business\Models\PharmacySetting;
use App\Modules\Business\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class RunDatabaseBackupCommand extends Command
{
    protected $signature = 'db:backup {--scheduled : Hanya jalankan untuk tenant yang jadwal backup otomatisnya jatuh tempo} {--tenant= : Jalankan hanya untuk tenant_id tertentu}';

    protected $description = 'Membuat backup database ke tujuan yang dikonfigurasi (Lokal / Email / Google Drive / Folder Custom)';

    public function handle(DatabaseBackupService $backupService): int
    {
        $isScheduled = (bool) $this->option('scheduled');
        $tenantOption = $this->option('tenant');

        if ($tenantOption !== null && $tenantOption !== '') {
            $tenantIds = [(int) $tenantOption];
        } elseif ($isScheduled) {
            $tenantIds = PharmacySetting::query()
                ->where('setting_key', 'backup_enabled')
                ->where('setting_value', '1')
                ->distinct()
                ->pluck('tenant_id')
                ->map(static fn ($id) => (int) $id)
                ->all();
        } else {
            $tenantIds = User::query()
                ->whereNotNull('tenant_id')
                ->distinct()
                ->pluck('tenant_id')
                ->map(static fn ($id) => (int) $id)
                ->all();
        }

        if ($tenantIds === []) {
            $this->info('Tidak ada tenant yang memerlukan backup saat ini.');

            return self::SUCCESS;
        }

        $hasFailure = false;
        foreach ($tenantIds as $tenantId) {
            if ($isScheduled && ! $backupService->shouldRunScheduledBackup($tenantId)) {
                continue;
            }

            $result = $backupService->createBackup($tenantId, $isScheduled);
            $this->line("[Tenant #{$tenantId}] {$result['status']}: {$result['message']}");

            if ($result['status'] === 'failed') {
                $hasFailure = true;
            }
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
