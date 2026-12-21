<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;
use ZipArchive;

class BackupSchoolData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'school:backup
        {--keep-days=14 : Anzahl der Tage, die Backups aufbewahrt werden}
        {--path= : Zielverzeichnis für Backups (Standard: storage/app/backups)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Erstellt ein Backup der Datenbank und von storage/app/public und bereinigt abgelaufene Sicherungen.';

    /**
     * Führt die Datensicherung von Datenbank und öffentlichen Medien durch.
     */
    public function handle(): int
    {
        $keepDaysOption = $this->option('keep-days');

        if (! is_numeric($keepDaysOption) || (int) $keepDaysOption < 1) {
            $this->error('Die Option --keep-days muss eine positive Ganzzahl (>= 1) sein.');

            return self::FAILURE;
        }

        $keepDays = (int) $keepDaysOption;
        $customPath = $this->option('path');
        $basePath = is_string($customPath) && trim($customPath) !== ''
            ? rtrim(trim($customPath), '/\\')
            : storage_path('app/backups');

        File::ensureDirectoryExists($basePath);

        $timestamp = now()->format('Y-m-d_H-i-s');
        $targetDir = $basePath.DIRECTORY_SEPARATOR.$timestamp;

        if (File::isDirectory($targetDir)) {
            $targetDir .= '-'.substr(uniqid('', true), -4);
        }

        File::ensureDirectoryExists($targetDir);

        try {
            $databaseInfo = $this->backupDatabase($targetDir);
            $storageInfo = $this->backupPublicStorage($targetDir);
            $manifestPath = $this->writeManifest($targetDir, $databaseInfo, $storageInfo);
            $prunedCount = $this->pruneExpiredBackups($basePath, $keepDays, $targetDir);
        } catch (Throwable $exception) {
            File::deleteDirectory($targetDir);

            Log::error('Schul-Backup fehlgeschlagen.', [
                'error' => $exception->getMessage(),
            ]);

            $this->error('Backup fehlgeschlagen: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Backup erfolgreich erstellt: %s (Datenbank: %s, Medien-Dateien: %d, Bereinigt: %d).',
            $targetDir,
            $databaseInfo['driver'],
            $storageInfo['file_count'],
            $prunedCount
        ));

        $this->line('Manifest: '.$manifestPath);

        return self::SUCCESS;
    }

    /**
     * Sichert die konfigurierte Standard-Datenbank in das Zielverzeichnis.
     *
     * @return array{connection: string, driver: string, file: string, size_bytes: int}
     */
    protected function backupDatabase(string $targetDir): array
    {
        $connection = (string) config('database.default');
        /** @var array<string, mixed>|null $config */
        $config = config("database.connections.{$connection}");

        if (! is_array($config)) {
            throw new RuntimeException("Datenbankverbindung '{$connection}' ist nicht konfiguriert.");
        }

        $driver = (string) ($config['driver'] ?? '');

        if ($driver === 'sqlite') {
            return $this->backupSqliteDatabase($connection, $config, $targetDir);
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return $this->backupMysqlDatabase($connection, $driver, $config, $targetDir);
        }

        throw new RuntimeException("Nicht unterstützter Datenbanktreiber für Backups: {$driver}");
    }

    /**
     * Erstellt eine konsistente Kopie einer SQLite-Datenbank (Datei oder :memory:).
     *
     * @param  array<string, mixed>  $config
     * @return array{connection: string, driver: string, file: string, size_bytes: int}
     */
    protected function backupSqliteDatabase(string $connection, array $config, string $targetDir): array
    {
        $fileName = 'database.sqlite';
        $destination = $targetDir.DIRECTORY_SEPARATOR.$fileName;
        $databasePath = (string) ($config['database'] ?? '');

        if ($databasePath === ':memory:') {
            $dbConnection = DB::connection($connection);

            if ($dbConnection->transactionLevel() === 0) {
                $escapedPath = str_replace("'", "''", $destination);
                $dbConnection->statement("VACUUM INTO '{$escapedPath}'");
            } else {
                $fileName = 'database.sql';
                $destination = $targetDir.DIRECTORY_SEPARATOR.$fileName;
                $schemaRows = $dbConnection->select("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%'");
                $statements = array_map(
                    static fn (object $row): string => rtrim((string) $row->sql, ';').';',
                    $schemaRows
                );
                File::put($destination, implode(PHP_EOL, $statements).PHP_EOL);
            }
        } elseif ($databasePath !== '' && File::exists($databasePath)) {
            if (! File::copy($databasePath, $destination)) {
                throw new RuntimeException("SQLite-Datenbankdatei konnte nicht kopiert werden: {$databasePath}");
            }
        } else {
            throw new RuntimeException("SQLite-Datenbankdatei nicht gefunden: {$databasePath}");
        }

        return [
            'connection' => $connection,
            'driver' => 'sqlite',
            'file' => $fileName,
            'size_bytes' => (int) filesize($destination),
        ];
    }

    /**
     * Sichert eine MySQL- oder MariaDB-Datenbank über mysqldump mit temporärer Zugangsdatendatei.
     *
     * @param  array<string, mixed>  $config
     * @return array{connection: string, driver: string, file: string, size_bytes: int}
     */
    protected function backupMysqlDatabase(string $connection, string $driver, array $config, string $targetDir): array
    {
        $fileName = 'database.sql';
        $destination = $targetDir.DIRECTORY_SEPARATOR.$fileName;

        $database = (string) ($config['database'] ?? '');

        if ($database === '') {
            throw new RuntimeException('Datenbankname für MySQL/MariaDB-Backup fehlt.');
        }

        $defaultsFile = tempnam(sys_get_temp_dir(), 'mms-mysqldump-');

        if ($defaultsFile === false) {
            throw new RuntimeException('Temporäre Konfigurationsdatei für mysqldump konnte nicht erstellt werden.');
        }

        try {
            $lines = ['[client]'];
            $host = (string) ($config['host'] ?? '127.0.0.1');
            $port = (string) ($config['port'] ?? '3306');
            $username = (string) ($config['username'] ?? '');
            $password = (string) ($config['password'] ?? '');
            $socket = (string) ($config['unix_socket'] ?? '');

            if ($socket !== '') {
                $lines[] = 'socket='.$this->escapeDefaultsValue($socket);
            } else {
                $lines[] = 'host='.$this->escapeDefaultsValue($host);
                $lines[] = 'port='.$this->escapeDefaultsValue($port);
            }

            if ($username !== '') {
                $lines[] = 'user='.$this->escapeDefaultsValue($username);
            }

            if ($password !== '') {
                $lines[] = 'password='.$this->escapeDefaultsValue($password);
            }

            file_put_contents($defaultsFile, implode(PHP_EOL, $lines).PHP_EOL);
            @chmod($defaultsFile, 0600);

            $result = Process::timeout(300)->run([
                'mysqldump',
                "--defaults-extra-file={$defaultsFile}",
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                "--result-file={$destination}",
                $database,
            ]);

            if (! $result->successful()) {
                throw new RuntimeException('mysqldump ist fehlgeschlagen (Exit-Code: '.$result->exitCode().').');
            }
        } finally {
            if (File::exists($defaultsFile)) {
                File::delete($defaultsFile);
            }
        }

        if (! File::exists($destination)) {
            throw new RuntimeException('mysqldump hat keine Ausgabedatei erzeugt.');
        }

        return [
            'connection' => $connection,
            'driver' => $driver,
            'file' => $fileName,
            'size_bytes' => (int) filesize($destination),
        ];
    }

    /**
     * Archiviert alle Dateien aus storage/app/public als ZIP-Archiv.
     *
     * @return array{source: string, file: string, file_count: int, size_bytes: int}
     */
    protected function backupPublicStorage(string $targetDir): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Die PHP-Erweiterung "zip" (ZipArchive) ist nicht verfügbar.');
        }

        $sourceDir = storage_path('app/public');
        $fileName = 'storage-public.zip';
        $zipPath = $targetDir.DIRECTORY_SEPARATOR.$fileName;

        $zip = new ZipArchive;
        $openResult = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($openResult !== true) {
            throw new RuntimeException("ZIP-Archiv konnte nicht erstellt werden (Code: {$openResult}).");
        }

        $fileCount = 0;

        if (File::isDirectory($sourceDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            $sourcePrefix = rtrim(str_replace('\\', '/', $sourceDir), '/').'/';

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $fullPath = $file->getRealPath();

                if ($fullPath === false) {
                    continue;
                }

                $normalizedPath = str_replace('\\', '/', $fullPath);
                $relativePath = ltrim(str_replace($sourcePrefix, '', $normalizedPath), '/');

                if ($zip->addFile($fullPath, $relativePath)) {
                    $fileCount++;
                }
            }
        }

        if ($fileCount === 0) {
            $zip->addEmptyDir('public');
        }

        if (! $zip->close()) {
            throw new RuntimeException('ZIP-Archiv konnte nicht abgeschlossen werden.');
        }

        return [
            'source' => 'storage/app/public',
            'file' => $fileName,
            'file_count' => $fileCount,
            'size_bytes' => (int) filesize($zipPath),
        ];
    }

    /**
     * Schreibt die manifest.json mit Metadaten zur erstellten Sicherung.
     *
     * @param  array{connection: string, driver: string, file: string, size_bytes: int}  $databaseInfo
     * @param  array{source: string, file: string, file_count: int, size_bytes: int}  $storageInfo
     */
    protected function writeManifest(string $targetDir, array $databaseInfo, array $storageInfo): string
    {
        $manifestPath = $targetDir.DIRECTORY_SEPARATOR.'manifest.json';

        $files = [
            [
                'name' => $databaseInfo['file'],
                'size_bytes' => $databaseInfo['size_bytes'],
            ],
            [
                'name' => $storageInfo['file'],
                'size_bytes' => $storageInfo['size_bytes'],
            ],
        ];

        $payload = [
            'created_at' => now()->toIso8601String(),
            'app_env' => (string) config('app.env'),
            'database' => $databaseInfo,
            'storage' => $storageInfo,
            'files' => $files,
            'total_size_bytes' => $databaseInfo['size_bytes'] + $storageInfo['size_bytes'],
        ];

        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        File::put($manifestPath, $encoded.PHP_EOL);

        return $manifestPath;
    }

    /**
     * Entfernt abgelaufene Backup-Verzeichnisse, die älter als $keepDays Tage sind.
     */
    protected function pruneExpiredBackups(string $basePath, int $keepDays, string $currentBackupDir): int
    {
        $cutoff = now()->subDays($keepDays);
        $currentRealPath = realpath($currentBackupDir) ?: $currentBackupDir;
        $prunedCount = 0;

        foreach (File::directories($basePath) as $directory) {
            $dirRealPath = realpath($directory) ?: $directory;

            if ($dirRealPath === $currentRealPath) {
                continue;
            }

            $folderName = basename($directory);

            if (! preg_match('/^(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})(?:-[a-zA-Z0-9]+)?$/', $folderName, $matches)) {
                continue;
            }

            $folderDate = Carbon::createFromFormat('Y-m-d_H-i-s', $matches[1]);
            $modifiedAt = Carbon::createFromTimestamp((int) filemtime($directory));

            $isExpired = ($folderDate !== false && $folderDate->lt($cutoff)) || $modifiedAt->lt($cutoff);

            if ($isExpired && File::deleteDirectory($directory)) {
                $prunedCount++;
            }
        }

        return $prunedCount;
    }

    /**
     * Maskiert Werte für eine MySQL-Optionsdatei (--defaults-extra-file).
     */
    protected function escapeDefaultsValue(string $value): string
    {
        $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);

        return '"'.$escaped.'"';
    }
}
