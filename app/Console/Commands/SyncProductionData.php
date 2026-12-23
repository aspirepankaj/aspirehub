<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Process\Process;

class SyncProductionData extends Command
{
    protected $signature = 'prod:sync
        {--db-only : Only sync the MySQL database from production}
        {--files-only : Only sync storage/app files (adscljson, public) from production}
        {--dry-run : Show what would be executed without modifying local data}';

    protected $description = 'Pull production MySQL database and storage/app files into the local environment over SSH';

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('Safety guard: prod:sync can only run when APP_ENV=local.');
            return self::FAILURE;
        }

        $host = (string) env('PROD_SSH_HOST', '');
        $port = (string) env('PROD_SSH_PORT', '22');
        $user = (string) env('PROD_SSH_USER', '');
        $key = (string) env('PROD_SSH_KEY', '');
        $remotePath = rtrim((string) env('PROD_APP_PATH', '/home/aspirehubcp/public_html'), '/');

        if ($host === '' || $user === '' || $key === '') {
            $this->error('Missing PROD_SSH_HOST, PROD_SSH_USER, or PROD_SSH_KEY in .env.');
            return self::FAILURE;
        }

        if (!file_exists($key)) {
            $this->error("SSH private key not found at: {$key}");
            return self::FAILURE;
        }

        $syncDb = !$this->option('files-only');
        $syncFiles = !$this->option('db-only');
        $dryRun = (bool) $this->option('dry-run');

        $this->info("Production target: {$user}@{$host}:{$port} ({$remotePath})");

        if ($dryRun) {
            $this->line('Dry-run mode enabled. No local database or files will be modified.');
            if ($syncDb) {
                $this->line(' - Would dump remote MySQL DB via SSH, download via SCP, and import into local DB `' . config('database.connections.mysql.database') . '`.');
            }
            if ($syncFiles) {
                $this->line(' - Would archive remote `storage/app/adscljson` and `storage/app/public`, download via SCP, and extract into local `storage/app/`.');
            }
            return self::SUCCESS;
        }

        $startTime = microtime(true);

        if ($syncDb && !$this->syncDatabase($host, $port, $user, $key, $remotePath)) {
            return self::FAILURE;
        }

        if ($syncFiles && !$this->syncStorageFiles($host, $port, $user, $key, $remotePath)) {
            return self::FAILURE;
        }

        Artisan::call('optimize:clear');
        $this->info('Local caches cleared.');

        $durationSec = round(microtime(true) - $startTime, 1);
        $this->sendCompletionEmail($syncDb, $syncFiles, $durationSec);

        $this->info('Production sync completed successfully!');

        return self::SUCCESS;
    }

    private function sendCompletionEmail(bool $syncDb, bool $syncFiles, float $durationSec): void
    {
        $recipient = (string) env('PROD_SYNC_NOTIFY_EMAIL', 'webdevopst7@gmail.com');
        $localDb = (string) config('database.connections.mysql.database');
        $syncedParts = array_values(array_filter([
            $syncDb ? "MySQL Database ({$localDb})" : null,
            $syncFiles ? 'Storage Files (adscljson & public)' : null,
        ]));
        $summary = implode(' + ', $syncedParts);
        $timestamp = now()->format('d M Y, h:i A');

        $html = "
            <div style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; max-width: 560px; margin: 24px auto; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; background: #ffffff;\">
                <div style=\"background: linear-gradient(135deg, #0c4a60 0%, #135266 100%); padding: 22px 26px; color: #ffffff;\">
                    <div style=\"font-size: 11px; font-weight: 700; letter-spacing: 0.8px; text-transform: uppercase; color: #bae6fd;\">AspireHub Local Sync</div>
                    <h2 style=\"margin: 6px 0 0; font-size: 20px; font-weight: 800;\">Production Sync Completed</h2>
                </div>
                <div style=\"padding: 24px 26px; color: #334155; font-size: 14px; line-height: 1.6;\">
                    <p style=\"margin: 0 0 14px;\">Production data has been successfully synced to your local environment.</p>
                    <table style=\"width: 100%; border-collapse: collapse; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;\">
                        <tr><td style=\"padding: 8px 12px; color: #64748b; font-weight: 700; width: 130px;\">Synced:</td><td style=\"padding: 8px 12px; color: #0f172a; font-weight: 700;\">{$summary}</td></tr>
                        <tr><td style=\"padding: 8px 12px; color: #64748b; font-weight: 700;\">Duration:</td><td style=\"padding: 8px 12px; color: #0f172a;\">{$durationSec}s</td></tr>
                        <tr><td style=\"padding: 8px 12px; color: #64748b; font-weight: 700;\">Completed At:</td><td style=\"padding: 8px 12px; color: #0f172a;\">{$timestamp}</td></tr>
                    </table>
                </div>
            </div>
        ";

        try {
            Mail::html($html, function ($message) use ($recipient) {
                $message->to($recipient)
                    ->subject('AspireHub: Production Sync Completed Successfully');
            });
            $this->info("Notification email sent to {$recipient}.");
        } catch (\Throwable $e) {
            $this->warn("Sync succeeded, but notification email failed: " . $e->getMessage());
        }
    }

    private function syncDatabase(string $host, string $port, string $user, string $key, string $remotePath): bool
    {
        $mysqlBin = $this->findMysqlBinary();
        if (!$mysqlBin) {
            $this->error('Could not find mysql.exe locally (checked PATH, C:\MAMP\bin\mysql\bin\mysql.exe, C:\xampp\mysql\bin\mysql.exe).');
            return false;
        }

        $remoteDump = '/tmp/aspirehub_db_sync_' . time() . '.sql.gz';
        $localGz = storage_path('app/tmp_prod_db.sql.gz');
        $localSql = storage_path('app/tmp_prod_db.sql');

        $this->info('1/3 Creating compressed MySQL dump on production server...');

        // Parse DB_* safely on remote server and run mysqldump without exposing password locally
        $remoteScript = <<<BASH
set -e
ENV_FILE="{$remotePath}/.env"
DB_HOST=\$(grep -E '^DB_HOST=' "\$ENV_FILE" | head -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" | tr -d '\r')
DB_PORT=\$(grep -E '^DB_PORT=' "\$ENV_FILE" | head -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" | tr -d '\r')
DB_NAME=\$(grep -E '^DB_DATABASE=' "\$ENV_FILE" | head -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" | tr -d '\r')
DB_USER=\$(grep -E '^DB_USERNAME=' "\$ENV_FILE" | head -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" | tr -d '\r')
DB_PASS=\$(grep -E '^DB_PASSWORD=' "\$ENV_FILE" | head -n1 | cut -d= -f2- | tr -d '"' | tr -d "'" | tr -d '\r')
DB_HOST=\${DB_HOST:-127.0.0.1}
DB_PORT=\${DB_PORT:-3306}
MYSQL_PWD="\$DB_PASS" mysqldump -h "\$DB_HOST" -P "\$DB_PORT" -u "\$DB_USER" --single-transaction --quick --no-tablespaces "\$DB_NAME" | gzip -c > "{$remoteDump}"
echo "DUMP_READY"
BASH;

        $sshRes = $this->runSsh($host, $port, $user, $key, $remoteScript);
        if (!$sshRes->isSuccessful()) {
            $this->error('Remote mysqldump failed: ' . $sshRes->getErrorOutput());
            return false;
        }

        $this->info('2/3 Downloading database dump...');
        $scpRes = $this->runScpDownload($host, $port, $user, $key, $remoteDump, $localGz);
        $this->runSsh($host, $port, $user, $key, "rm -f \"{$remoteDump}\"");

        if (!$scpRes->isSuccessful() || !file_exists($localGz)) {
            $this->error('Failed to download database dump: ' . $scpRes->getErrorOutput());
            @unlink($localGz);
            return false;
        }

        $this->info('3/3 Decompressing and importing into local MySQL (`' . config('database.connections.mysql.database') . '`)...');
        if (!$this->gunzipFile($localGz, $localSql)) {
            $this->error('Failed to decompress SQL dump.');
            @unlink($localGz);
            @unlink($localSql);
            return false;
        }
        @unlink($localGz);

        $localDb = config('database.connections.mysql');
        $dbHost = (string) ($localDb['host'] ?? '127.0.0.1');
        $dbPort = (string) ($localDb['port'] ?? '3306');
        $dbName = (string) ($localDb['database'] ?? '');
        $dbUser = (string) ($localDb['username'] ?? 'root');
        $dbPass = (string) ($localDb['password'] ?? '');

        $cmd = sprintf(
            '"%s" --host=%s --port=%s --user=%s %s < "%s"',
            $mysqlBin,
            escapeshellarg($dbHost),
            escapeshellarg($dbPort),
            escapeshellarg($dbUser),
            escapeshellarg($dbName),
            $localSql
        );

        $env = $dbPass !== '' ? ['MYSQL_PWD' => $dbPass] : [];
        $import = Process::fromShellCommandline($cmd, base_path(), $env, null, 600);
        $import->run();
        @unlink($localSql);

        if (!$import->isSuccessful()) {
            $this->error('Local MySQL import failed: ' . $import->getErrorOutput());
            return false;
        }

        $this->info('Database synced successfully.');
        return true;
    }

    private function syncStorageFiles(string $host, string $port, string $user, string $key, string $remotePath): bool
    {
        $remoteTar = '/tmp/aspirehub_files_sync_' . time() . '.tar.gz';
        $localTar = storage_path('app/tmp_prod_files.tar.gz');

        $this->info('1/3 Archiving production storage/app folders (adscljson, public)...');

        $remoteScript = <<<BASH
set -e
APP_STORAGE="{$remotePath}/storage/app"
TARGETS=""
[ -d "\$APP_STORAGE/adscljson" ] && TARGETS="\$TARGETS adscljson"
[ -d "\$APP_STORAGE/public" ] && TARGETS="\$TARGETS public"
if [ -z "\$TARGETS" ]; then
    echo "NO_STORAGE_FOLDERS"
    exit 0
fi
tar -czf "{$remoteTar}" -C "\$APP_STORAGE" \$TARGETS
echo "ARCHIVE_READY"
BASH;

        $sshRes = $this->runSsh($host, $port, $user, $key, $remoteScript);
        if (!$sshRes->isSuccessful()) {
            $this->error('Remote archive failed: ' . $sshRes->getErrorOutput());
            return false;
        }

        if (str_contains($sshRes->getOutput(), 'NO_STORAGE_FOLDERS')) {
            $this->warn('No adscljson or public folders found in remote storage/app.');
            return true;
        }

        $this->info('2/3 Downloading storage archive...');
        $scpRes = $this->runScpDownload($host, $port, $user, $key, $remoteTar, $localTar);
        $this->runSsh($host, $port, $user, $key, "rm -f \"{$remoteTar}\"");

        if (!$scpRes->isSuccessful() || !file_exists($localTar)) {
            $this->error('Failed to download storage archive: ' . $scpRes->getErrorOutput());
            @unlink($localTar);
            return false;
        }

        $this->info('3/3 Extracting files into local storage/app...');
        $extract = new Process(['tar', '-xzf', $localTar, '-C', storage_path('app')], base_path(), null, null, 600);
        $extract->run();
        @unlink($localTar);

        if (!$extract->isSuccessful()) {
            $this->error('Failed to extract storage archive: ' . $extract->getErrorOutput());
            return false;
        }

        $this->info('Storage files synced successfully.');
        return true;
    }

    private function runSsh(string $host, string $port, string $user, string $key, string $script): Process
    {
        $singleLine = str_replace(["\r\n", "\r"], "\n", $script);
        $process = new Process([
            'ssh',
            '-i', $key,
            '-p', $port,
            '-o', 'StrictHostKeyChecking=accept-new',
            '-o', 'BatchMode=yes',
            "{$user}@{$host}",
            $singleLine,
        ], base_path(), null, null, 600);

        $process->run();
        return $process;
    }

    private function runScpDownload(string $host, string $port, string $user, string $key, string $remoteFile, string $localFile): Process
    {
        $process = new Process([
            'scp',
            '-i', $key,
            '-P', $port,
            '-o', 'StrictHostKeyChecking=accept-new',
            '-o', 'BatchMode=yes',
            "{$user}@{$host}:{$remoteFile}",
            $localFile,
        ], base_path(), null, null, 600);

        $process->run();
        return $process;
    }

    private function gunzipFile(string $gzPath, string $destPath): bool
    {
        $src = @gzopen($gzPath, 'rb');
        $dst = @fopen($destPath, 'wb');
        if (!$src || !$dst) {
            if ($src) gzclose($src);
            if ($dst) fclose($dst);
            return false;
        }

        while (!gzeof($src)) {
            $chunk = gzread($src, 1024 * 512);
            if ($chunk === false) {
                gzclose($src);
                fclose($dst);
                return false;
            }
            fwrite($dst, $chunk);
        }

        gzclose($src);
        fclose($dst);
        return true;
    }

    private function findMysqlBinary(): ?string
    {
        $candidates = [
            'C:\\MAMP\\bin\\mysql\\bin\\mysql.exe',
            'C:\\xampp\\mysql\\bin\\mysql.exe',
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        $which = new Process(['where', 'mysql']);
        $which->run();
        if ($which->isSuccessful()) {
            $first = trim(explode("\n", $which->getOutput())[0] ?? '');
            if ($first !== '' && file_exists($first)) {
                return $first;
            }
        }

        return null;
    }
}
