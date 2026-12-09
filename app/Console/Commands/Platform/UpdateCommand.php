<?php

namespace App\Console\Commands\Platform;

use App\Models\PlatformUpdate;
use App\Platform\Updates\Release;
use App\Platform\Updates\ReleaseFeed;
use App\Platform\Updates\UpdateException;
use App\Platform\Updates\UpdatePolicy;
use App\Platform\Updates\Updater;
use Illuminate\Console\Command;

/**
 * php artisan platform:update --check          list releases and whether they can be installed
 * php artisan platform:update 1.2.3            install a release (asks for confirmation)
 * php artisan platform:update --auto           install what the auto-update policy allows (scheduler)
 * php artisan platform:update --restore=ID     put back the files from before update ID
 */
class UpdateCommand extends Command
{
    protected $signature = 'platform:update
        {version? : Release to install}
        {--check : Only list available releases}
        {--auto : Apply only what the automatic update policy allows (used by the scheduler)}
        {--restore= : Restore the files from before the given update id}
        {--db-backup-confirmed : I have backed up the database myself (when mysqldump is unavailable)}';

    protected $description = 'Check for and install signed platform updates';

    public function handle(ReleaseFeed $feed, UpdatePolicy $policy, Updater $updater): int
    {
        if ($id = $this->option('restore')) {
            $record = PlatformUpdate::findOrFail($id);
            if (! $this->confirm("Restore the files from before {$record->from_version} → {$record->to_version}? The database is not changed.", false)) {
                return self::FAILURE;
            }
            $updater->restore($record);
            $this->components->info('Previous files restored.');

            return self::SUCCESS;
        }

        if (! $feed->configured()) {
            $this->components->warn('No update feed configured (UPDATES_FEED_URL).');

            return self::SUCCESS;
        }

        try {
            $releases = $feed->releases();
        } catch (UpdateException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $installed = (string) config('product.platform.version');
        $newer = array_values(array_filter($releases, fn (Release $r) => $r->isNewerThan($installed)));

        if ($this->option('check') || (! $this->argument('version') && ! $this->option('auto'))) {
            $this->components->info("Installed: {$installed}");
            if ($newer === []) {
                $this->line('  You are up to date.');
            }
            foreach ($newer as $release) {
                $d = $policy->evaluate($release, $installed);
                $this->components->twoColumnDetail(
                    "{$release->version} ({$d['type']}".($release->security ? ', security' : '').')',
                    $d['installable'] ? '<fg=green>installable</>'.($d['automatic'] ? ' · automatic' : '') : '<fg=yellow>'.implode(' ', $d['reasons']).'</>',
                );
            }

            return self::SUCCESS;
        }

        if ($this->option('auto')) {
            // Smallest step first: the oldest eligible automatic release.
            foreach (array_reverse($newer) as $release) {
                if ($policy->evaluate($release, $installed)['automatic']) {
                    return $this->install($updater, $release, ['automatic' => true]);
                }
            }
            $this->line('Nothing to apply automatically.');

            return self::SUCCESS;
        }

        $release = collect($releases)->first(fn (Release $r) => $r->version === $this->argument('version'));
        if (! $release) {
            $this->components->error('That release is not in the update feed.');

            return self::FAILURE;
        }
        $d = $policy->evaluate($release, $installed);
        $this->line($release->notes ? "  {$release->notes}" : '');
        $this->warn('  A backup is taken first. Files can be restored, but database changes are not rolled back automatically.');
        $confirmMajor = null;
        if ($d['type'] === Release::MAJOR) {
            $confirmMajor = $this->ask("This is a MAJOR release. Type {$release->version} to confirm you have read the upgrade guide");
        } elseif (! $this->confirm("Install {$release->version} now?", false)) {
            return self::FAILURE;
        }

        return $this->install($updater, $release, ['approved' => true, 'confirm_major' => $confirmMajor]);
    }

    private function install(Updater $updater, Release $release, array $options): int
    {
        try {
            $record = $updater->apply($release, $options + ['database_backup_confirmed' => (bool) $this->option('db-backup-confirmed')]);
        } catch (UpdateException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }
        $this->components->info("Updated {$record->from_version} → {$record->to_version}.");

        return self::SUCCESS;
    }
}
