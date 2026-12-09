<?php

namespace App\Platform\Updates;

use App\Models\PlatformUpdate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;
use ZipArchive;

/**
 * Applies a signed release package.
 *
 *   verify → stage → back up → maintenance → copy → caches → migrate → health → live
 *
 * Failure before files are touched changes nothing. Failure while copying restores
 * the previous files. Failure after migrations leaves the site in maintenance mode
 * with the backup and recovery steps recorded: database changes are NOT rolled back
 * automatically, because that is not reliably safe.
 */
class Updater
{
    public const MANIFEST = 'atlas-release.json';

    public function __construct(
        private readonly ReleaseFeed $feed,
        private readonly UpdatePolicy $policy,
        private readonly UpdateEnvironment $env,
    ) {}

    /**
     * @param  array{approved?: bool, confirm_major?: ?string, database_backup_confirmed?: bool, actor_id?: ?int, automatic?: bool}  $options
     */
    public function apply(Release $release, array $options = []): PlatformUpdate
    {
        $installed = (string) config('product.platform.version');
        $decision = $this->policy->evaluate($release, $installed);
        $automatic = (bool) ($options['automatic'] ?? false);

        if (! $decision['installable']) {
            throw new UpdateException(implode(' ', $decision['reasons']));
        }
        if ($automatic && ! $decision['automatic']) {
            throw new UpdateException("{$release->version} is a {$decision['type']} release; the update policy does not allow installing it automatically.");
        }
        if (! $automatic && ! ($options['approved'] ?? false)) {
            throw new UpdateException('An administrator must approve this update.');
        }
        if ($decision['type'] === Release::MAJOR && ($options['confirm_major'] ?? null) !== $release->version) {
            throw new UpdateException("{$release->version} is a major release. Read the upgrade guide, then confirm by typing the version number.");
        }

        $lock = Cache::lock('platform:update', 3600);
        if (! $lock->get()) {
            throw new UpdateException('Another update is already running.');
        }

        $record = PlatformUpdate::create([
            'from_version' => $installed,
            'to_version' => $release->version,
            'type' => $decision['type'],
            'security' => $release->security,
            'automatic' => $automatic,
            'status' => 'running',
            'started_by' => $options['actor_id'] ?? null,
            'started_at' => now(),
        ]);

        try {
            $this->run($release, $record, (bool) ($options['database_backup_confirmed'] ?? false));
        } finally {
            $lock->release();
        }

        return $record->refresh();
    }

    private function run(Release $release, PlatformUpdate $record, bool $dbBackupConfirmed): void
    {
        $work = rtrim((string) config('updates.work_path'), '/\\').'/'.$release->version;
        File::deleteDirectory($work);
        File::ensureDirectoryExists($work);
        $package = $work.'/package.zip';
        $staging = $work.'/staging';
        $siteDown = false;
        $filesTouched = false;
        $backup = null;

        try {
            // 1. Download and verify against the signed feed.
            $record->note('Downloading package');
            $this->feed->download($release, $package);
            if ($release->size > 0 && filesize($package) !== $release->size) {
                throw new UpdateException('The package size does not match the signed release information.');
            }
            if (! hash_equals($release->sha256, (string) hash_file('sha256', $package))) {
                throw new UpdateException('The package checksum does not match the signed release information. It was not installed.');
            }
            $record->note('Package verified (SHA-256 matches the signed feed)');

            // 2. Stage.
            [$files, $deletions] = $this->stage($package, $staging, $release->version);
            $record->note('Staged '.count($files).' files, '.count($deletions).' removals');
            $this->assertWritable($files, $deletions);

            // 3. Back up.
            $backup = rtrim((string) config('updates.work_path'), '/\\').'/backups/'.now()->format('Ymd-His').'-'.$record->from_version;
            $this->backupFiles($backup, $files, $deletions);
            $dbBackup = $this->env->backupDatabase($backup.'/database.sql');
            if (! $dbBackup && ! $dbBackupConfirmed) {
                throw new UpdateException('No database backup tool (mysqldump) is available. Back up the database yourself, then confirm that you did.');
            }
            $record->update(['backup_path' => $backup, 'database_backup' => $dbBackup]);
            $record->note($dbBackup ? 'Backed up files and database' : 'Backed up files; database backup confirmed by the administrator');

            // 4. Apply.
            $this->env->enterMaintenance();
            $siteDown = true;
            $record->note('Maintenance mode on');

            $filesTouched = true;
            $this->copyFiles($staging, $files);
            foreach ($deletions as $relative) {
                File::delete($this->env->root().'/'.$relative);
            }
            $record->note('Files replaced');
        } catch (Throwable $e) {
            if ($filesTouched && $backup) {
                $this->restoreFiles($backup);
                $record->note('Restored the previous files after an error');
            }
            if ($siteDown) {
                $this->env->leaveMaintenance();
            }
            $this->fail($record, $e->getMessage());
            File::deleteDirectory($work);

            throw $e instanceof UpdateException ? $e : new UpdateException($e->getMessage(), 0, $e);
        }

        // 5. Caches, migrations and health. Past this point the database may have changed,
        //    so failures leave the site in maintenance mode for a person to decide.
        try {
            $this->env->clearCaches();
            $this->env->migrate();
            $record->note('Database migrations completed');
            $problems = $this->env->healthProblems();
            if ($problems !== []) {
                throw new UpdateException('Health check failed after the update: '.implode('; ', $problems));
            }
        } catch (Throwable $e) {
            $this->fail($record, $e->getMessage().' The site is still in maintenance mode. Recovery: restore the previous files from Admin → Updates (or `php artisan platform:update --restore='.$record->id.'`), and restore the database from '
                .($record->database_backup ? $backup.'/database.sql' : 'your own backup').' if the migrations changed data.');
            File::deleteDirectory($work);

            throw $e instanceof UpdateException ? $e : new UpdateException($e->getMessage(), 0, $e);
        }

        $this->env->leaveMaintenance();
        $record->note('Health check passed; site is live');
        $record->update(['status' => 'completed', 'finished_at' => now()]);
        Log::info('platform.update.completed', ['from' => $record->from_version, 'to' => $record->to_version, 'automatic' => $record->automatic]);
        File::deleteDirectory($work);
        $this->pruneBackups(3);
    }

    /** Puts the files from before an update back. Never touches the database. */
    public function restore(PlatformUpdate $record, bool $leaveMaintenance = true): void
    {
        if (! $record->backup_path || ! is_dir($record->backup_path)) {
            throw new UpdateException('The backup for this update is no longer available.');
        }
        $this->restoreFiles($record->backup_path);
        $this->env->clearCaches();
        $record->note('Previous files restored by an administrator. The database was not changed.');
        $record->update(['status' => 'restored', 'finished_at' => now()]);
        if ($leaveMaintenance) {
            $this->env->leaveMaintenance();
        }
    }

    /** @return array{0: list<string>, 1: list<string>} files to write, files to delete (relative paths) */
    private function stage(string $package, string $staging, string $version): array
    {
        $zip = new ZipArchive;
        if ($zip->open($package) !== true) {
            throw new UpdateException('The update package is not a valid ZIP file.');
        }
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_ends_with($name, '/')) {
                continue;
            }
            $this->assertSafePath($name);
            $files[] = $name;
        }
        File::ensureDirectoryExists($staging);
        if (! $zip->extractTo($staging)) {
            $zip->close();
            throw new UpdateException('The update package could not be extracted.');
        }
        $zip->close();
        foreach ($files as $name) {
            if (is_link($staging.'/'.$name)) {
                throw new UpdateException("The package contains a symbolic link ($name).");
            }
        }

        $manifest = json_decode((string) @file_get_contents($staging.'/'.self::MANIFEST), true);
        if (! is_array($manifest) || ($manifest['version'] ?? null) !== $version) {
            throw new UpdateException('The package does not contain a matching '.self::MANIFEST.'.');
        }
        $deletions = [];
        foreach ((array) ($manifest['delete'] ?? []) as $path) {
            $this->assertSafePath((string) $path);
            $deletions[] = (string) $path;
        }

        return [array_values(array_filter($files, fn ($f) => $f !== self::MANIFEST)), $deletions];
    }

    private function assertSafePath(string $path): void
    {
        $normal = str_replace('\\', '/', $path);
        if ($normal === '' || str_starts_with($normal, '/') || preg_match('#(^|/)\.\.(/|$)#', $normal) || preg_match('#^[a-zA-Z]:#', $normal) || str_contains($normal, "\0")) {
            throw new UpdateException("The package contains an unsafe path ({$path}).");
        }
        foreach ((array) config('updates.protected_paths', []) as $protected) {
            if ($normal === rtrim($protected, '/') || str_starts_with($normal, $protected)) {
                throw new UpdateException("The package tries to change a protected path ({$path}).");
            }
        }
    }

    private function assertWritable(array $files, array $deletions): void
    {
        foreach (array_merge($files, $deletions) as $relative) {
            $target = $this->env->root().'/'.$relative;
            $dir = dirname($target);
            while (! is_dir($dir) && dirname($dir) !== $dir) {
                $dir = dirname($dir);
            }
            if ((file_exists($target) && ! is_writable($target)) || ! is_writable($dir)) {
                throw new UpdateException("Cannot write {$relative}. Fix file permissions and try again.");
            }
        }
    }

    private function backupFiles(string $backup, array $files, array $deletions): void
    {
        File::ensureDirectoryExists($backup.'/files');
        $created = [];
        foreach (array_merge($files, $deletions) as $relative) {
            $source = $this->env->root().'/'.$relative;
            if (is_file($source)) {
                File::ensureDirectoryExists(dirname($backup.'/files/'.$relative));
                File::copy($source, $backup.'/files/'.$relative);
            } elseif (in_array($relative, $files, true)) {
                $created[] = $relative;
            }
        }
        File::put($backup.'/created.json', json_encode($created));
    }

    private function copyFiles(string $staging, array $files): void
    {
        foreach ($files as $relative) {
            $target = $this->env->root().'/'.$relative;
            File::ensureDirectoryExists(dirname($target));
            if (! File::copy($staging.'/'.$relative, $target)) {
                throw new UpdateException("Could not write {$relative}.");
            }
        }
    }

    private function restoreFiles(string $backup): void
    {
        $root = $this->env->root();
        foreach (json_decode((string) @file_get_contents($backup.'/created.json'), true) ?: [] as $relative) {
            File::delete($root.'/'.$relative);
        }
        if (is_dir($backup.'/files')) {
            foreach (File::allFiles($backup.'/files', true) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                File::ensureDirectoryExists(dirname($root.'/'.$relative));
                File::copy($file->getPathname(), $root.'/'.$relative);
            }
        }
    }

    private function fail(PlatformUpdate $record, string $message): void
    {
        $record->update(['status' => 'failed', 'error' => $message, 'finished_at' => now()]);
        Log::error('platform.update.failed', ['from' => $record->from_version, 'to' => $record->to_version, 'error' => $message]);
    }

    private function pruneBackups(int $keep): void
    {
        $dirs = glob(rtrim((string) config('updates.work_path'), '/\\').'/backups/*', GLOB_ONLYDIR) ?: [];
        rsort($dirs);
        $inUse = PlatformUpdate::whereIn('status', ['failed'])->pluck('backup_path')->filter()->all();
        foreach (array_slice($dirs, $keep) as $dir) {
            if (! in_array($dir, $inUse, true)) {
                File::deleteDirectory($dir);
            }
        }
    }
}
