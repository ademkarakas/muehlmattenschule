<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class SchoolBackupCommandTest extends TestCase
{
    private string $backupRoot;

    private string $tempSqlitePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupRoot = storage_path('framework/testing/school-backups-'.uniqid('', true));
        File::ensureDirectoryExists($this->backupRoot);

        $this->tempSqlitePath = $this->backupRoot.DIRECTORY_SEPARATOR.'source-test.sqlite';
        File::put($this->tempSqlitePath, 'SQLite format 3 test database payload');

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $this->tempSqlitePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupRoot);

        parent::tearDown();
    }

    /**
     * Prüft, dass school:backup Datenbank, Medien-ZIP und manifest.json korrekt anlegt.
     */
    public function test_school_backup_creates_database_storage_zip_and_manifest(): void
    {
        $publicDir = storage_path('app/public');
        File::ensureDirectoryExists($publicDir);

        $probeFileName = 'backup-test-probe-'.uniqid('', true).'.txt';
        $probeFilePath = $publicDir.DIRECTORY_SEPARATOR.$probeFileName;
        File::put($probeFilePath, 'Muehlmattenschule Backup Probe');

        try {
            $this->artisan('school:backup', [
                '--path' => $this->backupRoot,
                '--keep-days' => 14,
            ])->assertSuccessful();

            $directories = File::directories($this->backupRoot);
            $this->assertCount(1, $directories);

            $backupDir = $directories[0];
            $dbFile = $backupDir.DIRECTORY_SEPARATOR.'database.sqlite';
            $zipFile = $backupDir.DIRECTORY_SEPARATOR.'storage-public.zip';
            $manifestFile = $backupDir.DIRECTORY_SEPARATOR.'manifest.json';

            $this->assertFileExists($dbFile);
            $this->assertGreaterThan(0, filesize($dbFile));
            $this->assertFileExists($zipFile);
            $this->assertFileExists($manifestFile);

            /** @var array<string, mixed> $manifest */
            $manifest = json_decode((string) File::get($manifestFile), true, 512, JSON_THROW_ON_ERROR);

            $this->assertArrayHasKey('created_at', $manifest);
            $this->assertSame('sqlite', $manifest['database']['driver'] ?? null);
            $this->assertSame('database.sqlite', $manifest['database']['file'] ?? null);
            $this->assertSame('storage-public.zip', $manifest['storage']['file'] ?? null);
            $this->assertGreaterThanOrEqual(1, $manifest['storage']['file_count'] ?? 0);
            $this->assertCount(2, $manifest['files'] ?? []);
            $this->assertGreaterThan(0, $manifest['total_size_bytes'] ?? 0);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($zipFile) === true);
            $this->assertSame('Muehlmattenschule Backup Probe', $zip->getFromName($probeFileName));
            $zip->close();
        } finally {
            File::delete($probeFilePath);
        }
    }

    /**
     * Prüft, dass abgelaufene Backup-Ordner bereinigt werden, während aktuelle und fremde Ordner erhalten bleiben.
     */
    public function test_school_backup_prunes_expired_backup_directories_and_keeps_recent_ones(): void
    {
        $expiredDir = $this->backupRoot.DIRECTORY_SEPARATOR.now()->subDays(20)->format('Y-m-d_H-i-s');
        $recentDir = $this->backupRoot.DIRECTORY_SEPARATOR.now()->subDays(3)->format('Y-m-d_H-i-s');
        $unrelatedDir = $this->backupRoot.DIRECTORY_SEPARATOR.'manual-archive';

        File::ensureDirectoryExists($expiredDir);
        File::ensureDirectoryExists($recentDir);
        File::ensureDirectoryExists($unrelatedDir);
        File::put($expiredDir.DIRECTORY_SEPARATOR.'manifest.json', '{}');
        File::put($recentDir.DIRECTORY_SEPARATOR.'manifest.json', '{}');

        $this->artisan('school:backup', [
            '--path' => $this->backupRoot,
            '--keep-days' => 14,
        ])->assertSuccessful();

        $this->assertDirectoryDoesNotExist($expiredDir);
        $this->assertDirectoryExists($recentDir);
        $this->assertDirectoryExists($unrelatedDir);
        $this->assertCount(3, File::directories($this->backupRoot));
    }

    /**
     * Prüft, dass ungültige Werte für --keep-days sauber abgelehnt werden.
     */
    public function test_school_backup_fails_when_keep_days_is_invalid(): void
    {
        $this->artisan('school:backup', [
            '--path' => $this->backupRoot,
            '--keep-days' => 0,
        ])->assertFailed();
    }

    /**
     * Prüft, dass der Scheduler die automatischen Wartungs- und Backup-Befehle enthält.
     */
    public function test_schedule_list_contains_school_backup_and_media_library_clean(): void
    {
        $exitCode = Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('school:backup --keep-days=14', $output);
        $this->assertStringContainsString('media-library:clean', $output);
    }
}
