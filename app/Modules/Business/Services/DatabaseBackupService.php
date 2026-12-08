<?php

namespace App\Modules\Business\Services;

use App\Modules\Business\Models\PharmacySetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class DatabaseBackupService
{
    public const DESTINATIONS = ['local', 'email', 'google_drive', 'custom_path'];

    /**
     * @return array<string, mixed>
     */
    public function getConfig(int $tenantId): array
    {
        $rawDestinations = PharmacySetting::getValue($tenantId, 'backup_destinations', null, '["local"]');
        $destinations = json_decode((string) $rawDestinations, true);
        if (! is_array($destinations) || $destinations === []) {
            $destinations = ['local'];
        }
        $destinations = array_values(array_intersect($destinations, self::DESTINATIONS));
        if ($destinations === []) {
            $destinations = ['local'];
        }

        $serviceAccountRaw = PharmacySetting::getDecryptedValue($tenantId, 'backup_gdrive_service_account_json', null, '');

        return [
            'backup_enabled' => PharmacySetting::getValue($tenantId, 'backup_enabled', null, '0') === '1',
            'backup_frequency' => PharmacySetting::getValue($tenantId, 'backup_frequency', null, 'daily') ?: 'daily',
            'backup_day_of_week' => (int) PharmacySetting::getValue($tenantId, 'backup_day_of_week', null, '0'),
            'backup_time' => PharmacySetting::getValue($tenantId, 'backup_time', null, '02:00') ?: '02:00',
            'backup_retention' => max(1, (int) PharmacySetting::getValue($tenantId, 'backup_retention', null, '7')),
            'backup_destinations' => $destinations,
            'backup_email' => (string) PharmacySetting::getValue($tenantId, 'backup_email', null, ''),
            'backup_gdrive_mode' => PharmacySetting::getValue($tenantId, 'backup_gdrive_mode', null, 'webhook') ?: 'webhook',
            'backup_gdrive_webhook_url' => (string) PharmacySetting::getValue($tenantId, 'backup_gdrive_webhook_url', null, ''),
            'backup_gdrive_folder_id' => (string) PharmacySetting::getValue($tenantId, 'backup_gdrive_folder_id', null, ''),
            'backup_gdrive_service_account_configured' => trim((string) $serviceAccountRaw) !== '',
            'backup_custom_path' => (string) PharmacySetting::getValue($tenantId, 'backup_custom_path', null, ''),
            'backup_last_run_at' => PharmacySetting::getValue($tenantId, 'backup_last_run_at', null, ''),
            'backup_last_status' => PharmacySetting::getValue($tenantId, 'backup_last_status', null, ''),
            'backup_last_message' => PharmacySetting::getValue($tenantId, 'backup_last_message', null, ''),
            'backup_last_file' => PharmacySetting::getValue($tenantId, 'backup_last_file', null, ''),
        ];
    }

    public function shouldRunScheduledBackup(int $tenantId, ?CarbonInterface $now = null): bool
    {
        $now = $now ?? now();
        $config = $this->getConfig($tenantId);

        if (! $config['backup_enabled']) {
            return false;
        }

        $lastRunAt = ! empty($config['backup_last_run_at'])
            ? Carbon::parse((string) $config['backup_last_run_at'])
            : null;

        $frequency = $config['backup_frequency'];

        if ($frequency === 'hourly') {
            return ! $lastRunAt || $lastRunAt->format('Y-m-d H') !== $now->format('Y-m-d H');
        }

        $targetTime = preg_match('/^\d{2}:\d{2}$/', (string) $config['backup_time'])
            ? (string) $config['backup_time']
            : '02:00';

        if ($now->format('H:i') < $targetTime) {
            return false;
        }

        if ($lastRunAt && $lastRunAt->isSameDay($now)) {
            return false;
        }

        if ($frequency === 'weekly') {
            return (int) $now->dayOfWeek === (int) $config['backup_day_of_week'];
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listLocalBackups(int $tenantId): array
    {
        $dir = $this->getLocalBackupDirectory($tenantId);
        if (! is_dir($dir)) {
            return [];
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . 'backup-*') ?: [];
        $items = [];

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }
            $size = (int) filesize($file);
            $mtime = (int) filemtime($file);
            $items[] = [
                'name' => basename($file),
                'size' => $size,
                'size_human' => $this->formatBytes($size),
                'modified_at' => Carbon::createFromTimestamp($mtime)->format('Y-m-d H:i:s'),
                'timestamp' => $mtime,
            ];
        }

        usort($items, static fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);

        return $items;
    }

    public function getLocalBackupPath(int $tenantId, string $filename): ?string
    {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename || str_contains($safeName, '..')) {
            return null;
        }

        $path = $this->getLocalBackupDirectory($tenantId) . DIRECTORY_SEPARATOR . $safeName;

        return is_file($path) ? $path : null;
    }

    public function deleteLocalBackup(int $tenantId, string $filename): bool
    {
        $path = $this->getLocalBackupPath($tenantId, $filename);
        if (! $path) {
            return false;
        }

        return @unlink($path);
    }

    /**
     * @return array{status: string, message: string, file: string, results: array<string, array{ok: bool, message: string}>}
     */
    public function createBackup(int $tenantId, bool $isScheduled = false): array
    {
        $config = $this->getConfig($tenantId);
        $destinations = $config['backup_destinations'];
        $retention = $config['backup_retention'];
        $tempPath = null;
        $results = [];
        $filename = '';

        try {
            [$tempPath, $filename, $mimeType] = $this->generateDumpFile($tenantId);

            foreach ($destinations as $dest) {
                try {
                    if ($dest === 'local') {
                        $localDir = $this->getLocalBackupDirectory($tenantId);
                        $this->ensureDirectory($localDir);
                        $targetPath = $localDir . DIRECTORY_SEPARATOR . $filename;
                        if (! @copy($tempPath, $targetPath)) {
                            throw new RuntimeException('Gagal menyalin file backup ke folder lokal server.');
                        }
                        $this->pruneOldFiles($localDir, $retention);
                        $results['local'] = ['ok' => true, 'message' => 'Tersimpan di server lokal (' . $filename . ')'];
                    } elseif ($dest === 'custom_path') {
                        $customDir = rtrim(trim((string) $config['backup_custom_path']), "/\\");
                        if ($customDir === '') {
                            throw new RuntimeException('Path folder custom belum diisi.');
                        }
                        $this->ensureDirectory($customDir);
                        $targetPath = $customDir . DIRECTORY_SEPARATOR . $filename;
                        if (! @copy($tempPath, $targetPath)) {
                            throw new RuntimeException('Gagal menyalin file backup ke folder custom: ' . $customDir);
                        }
                        $this->pruneOldFiles($customDir, $retention);
                        $results['custom_path'] = ['ok' => true, 'message' => 'Tersimpan di ' . $customDir];
                    } elseif ($dest === 'email') {
                        $this->sendToEmail($config['backup_email'], $tempPath, $filename, $isScheduled);
                        $results['email'] = ['ok' => true, 'message' => 'Terkirim ke email: ' . $config['backup_email']];
                    } elseif ($dest === 'google_drive') {
                        $this->uploadToGoogleDrive($tenantId, $config, $tempPath, $filename, $mimeType);
                        $results['google_drive'] = ['ok' => true, 'message' => 'Terunggah ke Google Drive'];
                    }
                } catch (Throwable $e) {
                    Log::error('Database backup destination failed', [
                        'tenant_id' => $tenantId,
                        'destination' => $dest,
                        'error' => $e->getMessage(),
                    ]);
                    $results[$dest] = ['ok' => false, 'message' => $e->getMessage()];
                }
            }
        } catch (Throwable $e) {
            Log::error('Database backup generation failed', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);
            $results['dump'] = ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            if ($tempPath && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        $successCount = collect($results)->where('ok', true)->count();
        $failCount = collect($results)->where('ok', false)->count();

        $status = $failCount === 0 && $successCount > 0
            ? 'success'
            : ($successCount > 0 ? 'partial' : 'failed');

        $summaryParts = [];
        foreach ($results as $dest => $res) {
            $label = match ($dest) {
                'local' => 'Lokal',
                'email' => 'Email',
                'google_drive' => 'Google Drive',
                'custom_path' => 'Folder Custom',
                default => 'Database',
            };
            $summaryParts[] = $label . ': ' . ($res['ok'] ? 'OK' : 'Gagal (' . $res['message'] . ')');
        }
        $summaryMessage = implode(' | ', $summaryParts);

        PharmacySetting::setValue($tenantId, 'backup_last_run_at', now()->toDateTimeString());
        PharmacySetting::setValue($tenantId, 'backup_last_status', $status);
        PharmacySetting::setValue($tenantId, 'backup_last_message', $summaryMessage);
        if ($filename !== '') {
            PharmacySetting::setValue($tenantId, 'backup_last_file', $filename);
        }

        return [
            'status' => $status,
            'message' => $summaryMessage,
            'file' => $filename,
            'results' => $results,
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    protected function generateDumpFile(int $tenantId): array
    {
        $tempDir = storage_path('app/backups/tmp');
        $this->ensureDirectory($tempDir);

        $connectionName = config('database.default');
        $connConfig = config("database.connections.{$connectionName}", []);
        $driver = $connConfig['driver'] ?? 'mysql';
        $timestamp = now()->format('Ymd-His');
        $useGzip = function_exists('gzencode');

        if ($driver === 'sqlite') {
            $dbPath = (string) ($connConfig['database'] ?? '');
            if ($dbPath !== '' && $dbPath !== ':memory:' && is_file($dbPath)) {
                $rawContent = (string) file_get_contents($dbPath);
                $baseName = "backup-tenant{$tenantId}-{$timestamp}.sqlite";
                $mimeType = 'application/x-sqlite3';
            } else {
                $rawContent = $this->buildSqliteSqlDump($connectionName);
                $baseName = "backup-tenant{$tenantId}-{$timestamp}.sql";
                $mimeType = 'application/sql';
            }
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $sqlDump = $this->tryMysqldumpCli($connConfig) ?? $this->buildMysqlPdoDump($connectionName, (string) ($connConfig['database'] ?? 'database'));
            $rawContent = $sqlDump;
            $baseName = "backup-tenant{$tenantId}-{$timestamp}.sql";
            $mimeType = 'application/sql';
        } else {
            throw new RuntimeException("Driver database '{$driver}' belum didukung untuk backup otomatis.");
        }

        if ($useGzip) {
            $content = (string) gzencode($rawContent, 6);
            $filename = $baseName . '.gz';
            $mimeType = 'application/gzip';
        } else {
            $content = $rawContent;
            $filename = $baseName;
        }

        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('tmp_', true) . '_' . $filename;
        if (file_put_contents($tempPath, $content) === false) {
            throw new RuntimeException('Gagal menulis file backup sementara.');
        }

        return [$tempPath, $filename, $mimeType];
    }

    /**
     * @param  array<string, mixed>  $connConfig
     */
    protected function tryMysqldumpCli(array $connConfig): ?string
    {
        if (! function_exists('proc_open')) {
            return null;
        }

        $host = (string) ($connConfig['host'] ?? '127.0.0.1');
        $port = (string) ($connConfig['port'] ?? '3306');
        $database = (string) ($connConfig['database'] ?? '');
        $username = (string) ($connConfig['username'] ?? '');
        $password = (string) ($connConfig['password'] ?? '');

        if ($database === '' || $username === '') {
            return null;
        }

        $cmd = sprintf(
            'mysqldump --single-transaction --quick --lock-tables=false -h %s -P %s -u %s %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database)
        );

        $env = $_ENV;
        if ($password !== '') {
            $env['MYSQL_PWD'] = $password;
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($cmd, $descriptors, $pipes, null, $env);
        if (! is_resource($process)) {
            return null;
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0 || ! is_string($stdout) || trim($stdout) === '') {
            Log::info('mysqldump CLI unavailable or failed, using pure-PHP PDO fallback', ['stderr' => $stderr]);

            return null;
        }

        return $stdout;
    }

    protected function buildMysqlPdoDump(string $connectionName, string $databaseName): string
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $lines = [
            '-- Apotek Hutama Database Backup (Pure PHP PDO)',
            '-- Database: ' . $databaseName,
            '-- Generated at: ' . now()->toDateTimeString(),
            '',
            'SET FOREIGN_KEY_CHECKS=0;',
            'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";',
            '',
        ];

        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);

        foreach ($tables as $tableRow) {
            $table = (string) $tableRow[0];
            $escapedTable = '`' . str_replace('`', '``', $table) . '`';

            $createRow = $pdo->query("SHOW CREATE TABLE {$escapedTable}")->fetch(\PDO::FETCH_NUM);
            if (! empty($createRow[1])) {
                $lines[] = "-- --------------------------------------------------------";
                $lines[] = "-- Structure for table {$escapedTable}";
                $lines[] = "DROP TABLE IF EXISTS {$escapedTable};";
                $lines[] = $createRow[1] . ';';
                $lines[] = '';
            }

            $stmt = $pdo->query("SELECT * FROM {$escapedTable}");
            $batch = [];
            $columnsSql = null;

            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                if ($columnsSql === null) {
                    $cols = array_map(static fn (string $c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
                    $columnsSql = implode(', ', $cols);
                }

                $values = [];
                foreach ($row as $val) {
                    if ($val === null) {
                        $values[] = 'NULL';
                    } elseif (is_int($val) || is_float($val)) {
                        $values[] = (string) $val;
                    } else {
                        $values[] = $pdo->quote((string) $val);
                    }
                }
                $batch[] = '(' . implode(', ', $values) . ')';

                if (count($batch) >= 100) {
                    $lines[] = "INSERT INTO {$escapedTable} ({$columnsSql}) VALUES " . implode(",\n", $batch) . ';';
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $lines[] = "INSERT INTO {$escapedTable} ({$columnsSql}) VALUES " . implode(",\n", $batch) . ';';
            }

            $lines[] = '';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $lines);
    }

    protected function buildSqliteSqlDump(string $connectionName): string
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $lines = [
            '-- Apotek Hutama SQLite Backup',
            '-- Generated at: ' . now()->toDateTimeString(),
            'PRAGMA foreign_keys=OFF;',
            'BEGIN TRANSACTION;',
        ];

        $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($tables as $t) {
            $name = (string) $t['name'];
            $escaped = '"' . str_replace('"', '""', $name) . '"';
            if (! empty($t['sql'])) {
                $lines[] = "DROP TABLE IF EXISTS {$escaped};";
                $lines[] = $t['sql'] . ';';
            }
            $rows = $pdo->query("SELECT * FROM {$escaped}")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $cols = implode(', ', array_map(static fn (string $c) => '"' . str_replace('"', '""', $c) . '"', array_keys($row)));
                $vals = implode(', ', array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row)));
                $lines[] = "INSERT INTO {$escaped} ({$cols}) VALUES ({$vals});";
            }
        }

        $lines[] = 'COMMIT;';

        return implode("\n", $lines);
    }

    protected function sendToEmail(string $rawEmails, string $filePath, string $filename, bool $isScheduled): void
    {
        $emails = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $rawEmails) ?: []), static function (string $email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        }));

        if ($emails === []) {
            throw new RuntimeException('Alamat email tujuan backup tidak valid atau belum diisi.');
        }

        $modeLabel = $isScheduled ? 'Otomatis (Terjadwal)' : 'Manual';
        $subject = '[Apotek Hutama] Backup Database ' . $modeLabel . ' - ' . now()->format('d M Y H:i');
        $body = "Halo,\n\nTerlampir file backup database Apotek Hutama ({$filename}) yang dibuat secara {$modeLabel} pada " . now()->format('d/m/Y H:i:s') . ".\n\nSimpan file ini di tempat yang aman.\n\nSalam,\nSistem ERP Apotek Hutama";

        Mail::raw($body, function ($message) use ($emails, $subject, $filePath, $filename) {
            $message->to($emails)
                ->subject($subject)
                ->attach($filePath, ['as' => $filename]);
        });
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function uploadToGoogleDrive(int $tenantId, array $config, string $filePath, string $filename, string $mimeType): void
    {
        $mode = (string) ($config['backup_gdrive_mode'] ?? 'webhook');
        $folderId = trim((string) ($config['backup_gdrive_folder_id'] ?? ''));

        if ($mode === 'service_account') {
            $jsonRaw = PharmacySetting::getDecryptedValue($tenantId, 'backup_gdrive_service_account_json', null, '');
            $creds = json_decode((string) $jsonRaw, true);
            if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
                throw new RuntimeException('JSON Service Account Google Drive belum diisi atau formatnya tidak valid.');
            }

            $accessToken = $this->fetchGoogleAccessToken((string) $creds['client_email'], (string) $creds['private_key']);
            $metadata = ['name' => $filename];
            if ($folderId !== '') {
                $metadata['parents'] = [$folderId];
            }

            $boundary = '-------ApotekHutamaBackup' . uniqid();
            $fileBytes = (string) file_get_contents($filePath);
            $multipartBody = "--{$boundary}\r\n"
                . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                . json_encode($metadata, JSON_UNESCAPED_SLASHES) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: {$mimeType}\r\n\r\n"
                . $fileBytes . "\r\n"
                . "--{$boundary}--";

            $response = Http::withToken($accessToken)
                ->timeout(60)
                ->withBody($multipartBody, "multipart/related; boundary={$boundary}")
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');

            if (! $response->successful()) {
                throw new RuntimeException('Upload Google Drive gagal (HTTP ' . $response->status() . '): ' . $response->body());
            }

            return;
        }

        // Default: Google Apps Script / Webhook URL
        $webhookUrl = trim((string) ($config['backup_gdrive_webhook_url'] ?? ''));
        if ($webhookUrl === '' || ! filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('URL Webhook / Google Apps Script Google Drive belum diisi atau tidak valid.');
        }

        $response = Http::timeout(60)->post($webhookUrl, [
            'app' => 'Apotek Hutama',
            'tenant_id' => $tenantId,
            'filename' => $filename,
            'mime_type' => $mimeType,
            'folder_id' => $folderId,
            'generated_at' => now()->toIso8601String(),
            'content_base64' => base64_encode((string) file_get_contents($filePath)),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Webhook Google Drive gagal merespons (HTTP ' . $response->status() . ').');
        }
    }

    protected function fetchGoogleAccessToken(string $clientEmail, string $privateKey): string
    {
        if (! function_exists('openssl_sign')) {
            throw new RuntimeException('Ekstensi OpenSSL PHP tidak tersedia untuk autentikasi Service Account Google.');
        }

        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signature = '';
        $unsigned = "{$header}.{$claims}";
        if (! @openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani JWT Service Account Google (periksa private_key JSON).');
        }

        $jwt = $unsigned . '.' . $this->base64UrlEncode($signature);

        $tokenResponse = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if (! $tokenResponse->successful() || empty($tokenResponse->json('access_token'))) {
            throw new RuntimeException('Gagal mendapatkan access token Google OAuth2: ' . $tokenResponse->body());
        }

        return (string) $tokenResponse->json('access_token');
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function getLocalBackupDirectory(int $tenantId): string
    {
        return storage_path('app/backups/tenant-' . $tenantId);
    }

    protected function ensureDirectory(string $dir): void
    {
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException('Tidak dapat membuat direktori backup: ' . $dir);
        }
    }

    protected function pruneOldFiles(string $dir, int $retention): void
    {
        $files = glob($dir . DIRECTORY_SEPARATOR . 'backup-*') ?: [];
        if (count($files) <= $retention) {
            return;
        }

        usort($files, static fn (string $a, string $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($files, $retention) as $oldFile) {
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return number_format($bytes / 1048576, 2) . ' MB';
    }
}
