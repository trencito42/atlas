<?php

namespace Modules\SourceBans\Providers;

use App\Events\AppealApproved;
use App\Models\Server;
use App\Models\User;
use App\Platform\Extensions\ExtensionRegistry;
use App\Platform\Modules\ModuleServiceProvider;
use App\Support\SteamIdConverter;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Modules\SourceBans\Listeners\CheckSourcebansOnLogin;
use Modules\SourceBans\Listeners\LiftBanOnAppealApproved;
use Modules\SourceBans\Services\SourcebansRepository;

/**
 * gaming.sourcebans — SourceBans++ integration. Registered only while the
 * module is enabled; core pages ask the ExtensionRegistry for its data.
 */
class SourceBansServiceProvider extends ModuleServiceProvider
{
    protected string $moduleId = 'gaming.sourcebans';

    protected string $viewNamespace = 'sourcebans';

    public function register(): void
    {
        $this->mergeConfigFrom($this->modulePath() . '/config/sourcebans.php', 'sourcebans');
        $this->app->singleton(SourcebansRepository::class);

        // Optional global SourceBans++ connection (per-server connections are
        // created at runtime by the repository).
        $cfg = config('sourcebans');
        if (! ($cfg['enabled'] ?? false)) {
            return;
        }
        $db = $cfg['database'] ?? [];
        Config::set('database.connections.sourcebans', [
            'driver' => 'mysql',
            'host' => $db['host'] ?? '127.0.0.1',
            'port' => $db['port'] ?? 3306,
            'database' => $db['database'] ?? '',
            'username' => $db['username'] ?? '',
            'password' => $db['password'] ?? '',
            'charset' => $db['charset'] ?? 'utf8mb4',
            'collation' => $db['collation'] ?? 'utf8mb4_unicode_ci',
            'prefix' => (string) ($db['prefix'] ?? ''),
            'strict' => $db['strict'] ?? true,
        ]);
    }

    protected function bootExtensions(ExtensionRegistry $extensions): void
    {
        Event::listen(Login::class, CheckSourcebansOnLogin::class);
        Event::listen(AppealApproved::class, LiftBanOnAppealApproved::class);

        // Server create/edit form: connection fields + their validation.
        $extensions->slot('server.form.fields', 'sourcebans::server-fields');
        $extensions->contribute('server.form.rules', fn () => [
            'sb_db_host' => 'nullable|string|max:255',
            'sb_db_port' => 'nullable|integer|min:1|max:65535',
            'sb_db_database' => 'nullable|string|max:255',
            'sb_db_username' => 'nullable|string|max:255',
            'sb_db_password' => 'nullable|string|max:1024',
            'sb_db_prefix' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]*$/'],
            'sb_sid' => 'nullable|integer',
        ]);

        // Ban banner shown under the navigation.
        $extensions->slot('layout.notices', 'sourcebans::ban-notice');

        // Server page: bans and staff for this server.
        $extensions->contribute('server.show', fn (Server $server) => $this->serverData($server));

        // Public profile: ban history across SourceBans databases.
        $extensions->contribute('profile.public', function (User $user) {
            $repo = $this->app->make(SourcebansRepository::class);
            if (empty($user->steam_id) || ! $repo->isConfigured()) {
                return ['banHistory' => []];
            }

            return ['banHistory' => $repo->banHistoryForSteam64((string) $user->steam_id, 25)];
        });
    }

    /**
     * Moved from ServerController::show().
     *
     * @return array{cs2Bans:array,cs2Staff:array}
     */
    private function serverData(Server $server): array
    {
        $repo = $this->app->make(SourcebansRepository::class);
        $bans = $staff = [];

        if (! $repo->isConfiguredForServer($server) || ! $server->sb_sid) {
            return ['cs2Bans' => $bans, 'cs2Staff' => $staff];
        }

        foreach ($repo->bansForServerSidOnServer($server, (int) $server->sb_sid, 50) as $b) {
            $bans[] = [
                'steam_id' => $b['authid'] ?? null,
                'reason' => $b['reason'] ?? null,
                'created_at' => isset($b['created']) ? date('c', (int) $b['created']) : null,
                'expires_at' => (isset($b['ends']) && (int) $b['ends'] > 0) ? date('c', (int) $b['ends']) : null,
                'admin_name' => $b['admin_name'] ?? ($b['adminIp'] ?? null),
                'user' => null,
            ];
        }

        $admins = $repo->adminsOnServer($server);
        if ($admins !== []) {
            $steam64s = array_values(array_filter(array_map(
                fn ($a) => SteamIdConverter::toSteam64($a['authid'] ?? ''),
                $admins
            )));
            $usersBySteam = User::whereIn('steam_id', $steam64s)->get()->keyBy('steam_id');

            foreach ($admins as $a) {
                $s64 = SteamIdConverter::toSteam64($a['authid'] ?? '');
                $staff[] = [
                    'steam_id' => $a['authid'] ?? null,
                    'steam_id64' => $s64,
                    'name' => $a['user'] ?? 'Admin',
                    'role' => $a['srv_group'] ?? ($a['srv_flags'] ?? 'Admin'),
                    'user' => $s64 ? ($usersBySteam[$s64] ?? null) : null,
                ];
            }
        }

        return ['cs2Bans' => $bans, 'cs2Staff' => $staff];
    }
}
