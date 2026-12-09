<?php

namespace Tests\Feature\Platform;

use App\Models\Server;
use App\Models\User;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Modules\ModuleState;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * End-to-end lifecycle of the first extracted module, gaming.sourcebans.
 *
 * Module migrations are DDL (implicit commit in MySQL), so this class uses
 * DatabaseMigrations instead of transactional RefreshDatabase.
 */
class SourceBansModuleTest extends TestCase
{
    use DatabaseMigrations;

    private const ID = 'gaming.sourcebans';

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleRegistry::class)->forget();
    }

    protected function tearDown(): void
    {
        app(ModuleRegistry::class)->forget();
        parent::tearDown();
    }

    public function test_full_lifecycle_preserves_data_until_purge(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $server = Server::firstOrFail();

        // 1. Fresh install: module discovered only, no schema, no UI.
        $this->assertSame(ModuleState::Discovered, app(ModuleManager::class)->state(self::ID));
        $this->assertFalse(Schema::hasColumn('servers', 'sb_db_host'));
        $this->actingAs($admin)->get(route('servers.edit', $server))->assertOk()->assertDontSee('SourceBans++ Database');

        // Saving the server ignores SourceBans fields while the module is off.
        $this->put(route('servers.update', $server), $this->serverPayload($server, ['sb_db_host' => 'sb.example.test']))
            ->assertSessionHasNoErrors();

        // 2. Enable: migrations add the columns; the next request loads the module.
        app(ModuleManager::class)->enable(self::ID);
        $this->assertTrue(Schema::hasColumn('servers', 'sb_db_host'));
        $this->nextRequest();

        $this->actingAs($admin)->get(route('servers.edit', $server))->assertOk()->assertSee('SourceBans++ Database');
        $this->put(route('servers.update', $server), $this->serverPayload($server, [
            'sb_db_host' => 'sb.example.test', 'sb_db_database' => 'sourcebans', 'sb_db_prefix' => 'sb_', 'sb_sid' => 3,
        ]))->assertSessionHasNoErrors();
        $this->assertSame('sb.example.test', DB::table('servers')->where('id', $server->id)->value('sb_db_host'));

        // The module's own validation applies (prefix is interpolated into SQL).
        $this->put(route('servers.update', $server), $this->serverPayload($server, ['sb_db_prefix' => 'sb_; DROP TABLE x']))
            ->assertSessionHasErrors('sb_db_prefix');

        // 3. Disable: UI gone, data kept.
        app(ModuleManager::class)->disable(self::ID);
        $this->nextRequest();
        $this->actingAs($admin)->get(route('servers.edit', $server))->assertOk()->assertDontSee('SourceBans++ Database');
        $this->assertSame('sb.example.test', DB::table('servers')->where('id', $server->id)->value('sb_db_host'));

        // 4. Uninstall without purge: data still kept.
        app(ModuleManager::class)->uninstall(self::ID);
        $this->assertSame(ModuleState::Uninstalled, app(ModuleManager::class)->state(self::ID));
        $this->assertSame('sb.example.test', DB::table('servers')->where('id', $server->id)->value('sb_db_host'));

        // 5. Re-enable: same data comes back, nothing re-migrated twice.
        app(ModuleManager::class)->enable(self::ID);
        $this->assertSame(3, (int) DB::table('servers')->where('id', $server->id)->value('sb_sid'));

        // 6. Purge removes exactly the declared columns and the migration records.
        app(ModuleManager::class)->disable(self::ID);
        app(ModuleManager::class)->uninstall(self::ID, purge: true);
        $this->assertFalse(Schema::hasColumn('servers', 'sb_db_host'));
        $this->assertTrue(Schema::hasColumn('servers', 'name'));
        $this->assertSame(0, DB::table('migrations')->where('migration', 'like', '2025_09_21_132000%')->count());

        // 7. And it can be installed again from scratch.
        app(ModuleManager::class)->enable(self::ID);
        $this->assertTrue(Schema::hasColumn('servers', 'sb_db_host'));
    }

    public function test_module_routes_guard_returns_404_when_disabled(): void
    {
        Route::middleware(['web', 'module:'.self::ID])
            ->get('/__probe/module-guard', fn () => 'ok');

        $this->get('/__probe/module-guard')->assertNotFound();

        app(ModuleManager::class)->enable(self::ID);
        $this->get('/__probe/module-guard')->assertOk();
    }

    /** Simulate the next HTTP request: providers are chosen from the module cache. */
    private function nextRequest(): void
    {
        // New container + providers; the database (no transaction here) is kept.
        $this->refreshApplication();
    }

    private function serverPayload(Server $server, array $extra): array
    {
        return array_merge([
            'name' => $server->name,
            'ip' => '127.0.0.1',
            'port' => $server->port,
            'game_type' => $server->game_type,
            'description' => $server->description,
        ], $extra);
    }
}
