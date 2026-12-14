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
    public const DESTINATIONS = ['google_drive', 'email'];

    /**
     * @return array<string, mixed>
     */
    public function getConfig(int $tenantId): array
    {
        $rawDestinations = PharmacySetting::getValue($tenantId, 'backup_destinations', null, '[]');
        $destinations = json_decode((string) $rawDestinations, true);
        if (! is_array($destinations)) {
            $destinations = [];
        }
        $destinations = array_values(array_intersect($destinations, self::DESTINATIONS));

        $serviceAccountRaw = PharmacySetting::getDecryptedValue($tenantId, 'backup_gdrive_service_account_json', null, '');

        return [
            'backup_enabled' => PharmacySetting::getValue($tenantId, 'backup_enabled', null, '0') === '1',
            'backup_frequency' => PharmacySetting::getValue($tenantId, 'backup_frequency', null, 'daily') ?: 'daily',
            'backup_day_of_week' => (int) PharmacySetting::getValue($tenantId, 'backup_day_of_week', null, '0'),
            'backup_time' => PharmacySetting::getValue($tenantId, 'backup_time', null, '02:00') ?: '02:00',
            'backup_destinations' => $destinations,
            'backup_email' => (string) PharmacySetting::getValue($tenantId, 'backup_email', null, ''),
            'backup_gdrive_mode' => PharmacySetting::getValue($tenantId, 'backup_gdrive_mode', null, 'webhook') ?: 'webhook',
            'backup_gdrive_webhook_url' => (string) PharmacySetting::getValue($tenantId, 'backup_gdrive_webhook_url', null, ''),
            'backup_gdrive_folder_id' => (string) PharmacySetting::getValue($tenantId, 'backup_gdrive_folder_id', null, ''),
            'backup_gdrive_service_account_configured' => trim((string) $serviceAccountRaw) !== '',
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
     * Generates a temporary dump file meant to be streamed directly to the user's device
     * and deleted immediately after download (nothing is persisted on the server).
     *
     * @return array{path: string, filename: string, mime_type: string}
     */
    public function generateDownloadableBackup(int $tenantId): array
    {
        [$tempPath, $filename, $mimeType] = $this->generateDumpFile($tenantId);

        PharmacySetting::setValue($tenantId, 'backup_last_run_at', now()->toDateTimeString());
        PharmacySetting::setValue($tenantId, 'backup_last_status', 'success');
        PharmacySetting::setValue($tenantId, 'backup_last_message', 'Diunduh ke penyimpanan lokal perangkat (' . $filename . ')');
        PharmacySetting::setValue($tenantId, 'backup_last_file', $filename);

        return [
            'path' => $tempPath,
            'filename' => $filename,
            'mime_type' => $mimeType,
        ];
    }

    /**
     * @return array{status: string, message: string, file: string, results: array<string, array{ok: bool, message: string}>}
     */
    public function createBackup(int $tenantId, bool $isScheduled = false): array
    {
        $config = $this->getConfig($tenantId);
        $destinations = $config['backup_destinations'];
        $tempPath = null;
        $results = [];
        $filename = '';

        if ($destinations === []) {
            return [
                'status' => 'skipped',
                'message' => 'Tidak ada tujuan backup cloud yang aktif (Google Drive / Email). Fitur ini opsional; Anda tetap bisa mengunduh backup langsung ke perangkat.',
                'file' => '',
                'results' => [],
            ];
        }

        try {
            [$tempPath, $filename, $mimeType] = $this->generateDumpFile($tenantId);

            foreach ($destinations as $dest) {
                try {
                    if ($dest === 'email') {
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
                'email' => 'Email',
                'google_drive' => 'Google Drive',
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
        $tempDir = sys_get_temp_dir();

        $connectionName = config('database.default');
        $connConfig = config("database.connections.{$connectionName}", []);
        $driver = $connConfig['driver'] ?? 'mysql';
        $timestamp = now()->format('Ymd-His');
        $useGzip = function_exists('gzopen');

        if ($driver === 'sqlite') {
            $dbPath = (string) ($connConfig['database'] ?? '');
            $isFileDb = $dbPath !== '' && $dbPath !== ':memory:' && is_file($dbPath);
            $baseName = $isFileDb ? "backup-apotek-hutama-{$timestamp}.sqlite" : "backup-apotek-hutama-{$timestamp}.sql";
            $mimeType = $isFileDb ? 'application/x-sqlite3' : 'application/sql';
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $isFileDb = false;
            $baseName = "backup-apotek-hutama-{$timestamp}.sql";
            $mimeType = 'application/sql';
        } else {
            throw new RuntimeException("Driver database '{$driver}' belum didukung untuk backup otomatis.");
        }

        $filename = $useGzip ? $baseName . '.gz' : $baseName;
        if ($useGzip) {
            $mimeType = 'application/gzip';
        }
        $tempPath = $tempDir . DIRECTORY_SEPARATOR . uniqid("apotek_t{$tenantId}_", true) . '_' . $filename;

        // The dump is streamed straight into the (gzip) file chunk by chunk, so memory use stays
        // flat no matter how large the database grows (previously the whole dump was built as one
        // string in memory and then compressed again in memory, ~2-3x the database size).
        try {
            if ($driver === 'sqlite') {
                $out = $this->openDumpWriter($tempPath, $useGzip);
                if ($isFileDb) {
                    $in = fopen($dbPath, 'rb');
                    if ($in === false) {
                        throw new RuntimeException('Gagal membaca file database SQLite.');
                    }
                    while (! feof($in)) {
                        $this->writeDump($out, $useGzip, (string) fread($in, 1048576));
                    }
                    fclose($in);
                } else {
                    $this->writeDump($out, $useGzip, $this->buildSqliteSqlDump($connectionName));
                }
                $this->closeDumpWriter($out, $useGzip);
            } else {
                $out = $this->openDumpWriter($tempPath, $useGzip);
                $cliOk = $this->tryMysqldumpCli($connConfig, $out, $useGzip);
                $this->closeDumpWriter($out, $useGzip);

                if (! $cliOk) {
                    // Re-open (truncate) and fall back to the pure-PHP dump.
                    $out = $this->openDumpWriter($tempPath, $useGzip);
                    $this->writeMysqlPdoDump($connectionName, (string) ($connConfig['database'] ?? 'database'), $out, $useGzip);
                    $this->closeDumpWriter($out, $useGzip);
                }
            }
        } catch (Throwable $e) {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }

            throw $e;
        }

        return [$tempPath, $filename, $mimeType];
    }

    /**
     * @return resource
     */
    protected function openDumpWriter(string $path, bool $useGzip)
    {
        $handle = $useGzip ? gzopen($path, 'wb6') : fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Gagal menulis file backup sementara.');
        }

        return $handle;
    }

    /**
     * @param  resource  $handle
     */
    protected function writeDump($handle, bool $useGzip, string $data): void
    {
        if ($data === '') {
            return;
        }

        $written = $useGzip ? gzwrite($handle, $data) : fwrite($handle, $data);
        if ($written === false) {
            throw new RuntimeException('Gagal menulis file backup sementara (disk penuh?).');
        }
    }

    /**
     * @param  resource  $handle
     */
    protected function closeDumpWriter($handle, bool $useGzip): void
    {
        if (is_resource($handle)) {
            $useGzip ? gzclose($handle) : fclose($handle);
        }
    }

    /**
     * Streams mysqldump output into the open writer. Returns false when mysqldump is
     * unavailable or fails (the caller then discards the partial file and uses PDO).
     *
     * @param  array<string, mixed>  $connConfig
     * @param  resource  $out
     */
    protected function tryMysqldumpCli(array $connConfig, $out, bool $useGzip): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }

        $host = (string) ($connConfig['host'] ?? '127.0.0.1');
        $port = (string) ($connConfig['port'] ?? '3306');
        $database = (string) ($connConfig['database'] ?? '');
        $username = (string) ($connConfig['username'] ?? '');
        $password = (string) ($connConfig['password'] ?? '');

        if ($database === '' || $username === '') {
            return false;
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

        $stderrFile = tempnam(sys_get_temp_dir(), 'apotek_dump_err_');
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            // stderr goes to a file so a chatty mysqldump can never block on a full pipe
            2 => $stderrFile !== false ? ['file', $stderrFile, 'w'] : ['pipe', 'w'],
        ];

        $process = @proc_open($cmd, $descriptors, $pipes, null, $env);
        if (! is_resource($process)) {
            if ($stderrFile !== false) {
                @unlink($stderrFile);
            }

            return false;
        }

        fclose($pipes[0]);
        $bytes = 0;
        while (! feof($pipes[1])) {
            $chunk = (string) fread($pipes[1], 1048576);
            $bytes += strlen($chunk);
            $this->writeDump($out, $useGzip, $chunk);
        }
        fclose($pipes[1]);
        if (isset($pipes[2]) && is_resource($pipes[2])) {
            fclose($pipes[2]);
        }
        $exitCode = proc_close($process);

        $stderr = $stderrFile !== false ? (string) @file_get_contents($stderrFile, false, null, 0, 4096) : '';
        if ($stderrFile !== false) {
            @unlink($stderrFile);
        }

        if ($exitCode !== 0 || $bytes === 0) {
            Log::info('mysqldump CLI unavailable or failed, using pure-PHP PDO fallback', ['stderr' => $stderr]);

            return false;
        }

        return true;
    }

    /**
     * Pure-PHP MySQL dump, written row batch by row batch with an unbuffered query so
     * large tables are never held in memory at once.
     *
     * @param  resource  $out
     */
    protected function writeMysqlPdoDump(string $connectionName, string $databaseName, $out, bool $useGzip): void
    {
        $pdo = DB::connection($connectionName)->getPdo();
        $this->writeDump($out, $useGzip, implode("\n", [
            '-- Apotek Hutama Database Backup (Pure PHP PDO)',
            '-- Database: ' . $databaseName,
            '-- Generated at: ' . now()->toDateTimeString(),
            '',
            'SET FOREIGN_KEY_CHECKS=0;',
            'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";',
            '',
        ]) . "\n");

        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM);

        $canUnbuffer = defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY');
        $previousBuffered = $canUnbuffer ? $pdo->getAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY) : null;

        try {
            foreach ($tables as $tableRow) {
                $table = (string) $tableRow[0];
                $escapedTable = '`' . str_replace('`', '``', $table) . '`';

                $createRow = $pdo->query("SHOW CREATE TABLE {$escapedTable}")->fetch(\PDO::FETCH_NUM);
                if (! empty($createRow[1])) {
                    $this->writeDump($out, $useGzip, implode("\n", [
                        '-- --------------------------------------------------------',
                        "-- Structure for table {$escapedTable}",
                        "DROP TABLE IF EXISTS {$escapedTable};",
                        $createRow[1] . ';',
                        '',
                    ]) . "\n");
                }

                if ($canUnbuffer) {
                    $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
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
                        $this->writeDump($out, $useGzip, "INSERT INTO {$escapedTable} ({$columnsSql}) VALUES " . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                $stmt->closeCursor();

                if ($canUnbuffer) {
                    $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $previousBuffered);
                }

                if ($batch !== []) {
                    $this->writeDump($out, $useGzip, "INSERT INTO {$escapedTable} ({$columnsSql}) VALUES " . implode(",\n", $batch) . ";\n");
                }

                $this->writeDump($out, $useGzip, "\n");
            }
        } finally {
            if ($canUnbuffer) {
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $previousBuffered);
            }
        }

        $this->writeDump($out, $useGzip, "SET FOREIGN_KEY_CHECKS=1;\n");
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
}
