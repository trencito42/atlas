<?php

namespace Tests\Feature\Platform;

use App\Platform\Modules\AllowAllEntitlements;
use App\Platform\Modules\Entitlements;
use App\Platform\Modules\ModuleException;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleManifest;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Modules\ModuleRepository;
use App\Platform\Modules\ModuleState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Lifecycle rules of the module kernel, using throw-away fixture modules
 * (no migrations, so everything runs inside the test transaction).
 */
class ModuleManagerTest extends TestCase
{
    use RefreshDatabase;

    private string $fixtures;

    private string $cache;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtures = storage_path('framework/testing/module-fixtures-' . bin2hex(random_bytes(4)));
        $this->cache = $this->fixtures . '/modules-cache.php';

        $this->fixture('Alpha', ['id' => 'test.alpha', 'version' => '1.2.0']);
        $this->fixture('Beta', ['id' => 'test.beta', 'version' => '1.0.0', 'dependencies' => ['test.alpha' => '^1.0']]);
        $this->fixture('Gamma', ['id' => 'test.gamma', 'version' => '1.0.0', 'dependencies' => ['test.alpha' => '^2.0']]);
        $this->fixture('Future', ['id' => 'test.future', 'version' => '1.0.0', 'requires' => ['platform' => '^9.0']]);
        File::put($this->fixtures . '/Broken/module.json', '{ not json');

        $repo = new ModuleRepository($this->fixtures);
        $this->app->instance(ModuleRepository::class, $repo);
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry($this->cache, $repo));
        $this->app->forgetInstance(ModuleManager::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->fixtures);
        parent::tearDown();
    }

    public function test_discovery_reports_invalid_manifests_without_failing(): void
    {
        $repo = $this->app->make(ModuleRepository::class);

        $this->assertSame(['test.alpha', 'test.beta', 'test.future', 'test.gamma'], array_keys($repo->all()));
        $this->assertCount(1, $repo->errors());
        $this->assertSame(ModuleState::Discovered, $this->manager()->state('test.alpha'));
    }

    public function test_dependencies_must_be_enabled_first(): void
    {
        $manager = $this->manager();

        $this->expectExceptionObject(new ModuleException('test.beta requires test.alpha to be enabled first.'));
        $manager->enable('test.beta');
    }

    public function test_enable_in_dependency_order_and_registry_follows(): void
    {
        $manager = $this->manager();
        $manager->enable('test.alpha');
        $manager->enable('test.beta');

        $registry = $this->app->make(ModuleRegistry::class);
        $this->assertTrue($registry->isEnabled('test.alpha'));
        $this->assertTrue($registry->isEnabled('test.beta'));
        $this->assertFileExists($this->cache);

        // A fresh registry reads the compiled cache, not the database.
        $fresh = new ModuleRegistry($this->cache, $this->app->make(ModuleRepository::class));
        $this->assertSame(['test.alpha', 'test.beta'], array_keys($fresh->enabled()));
    }

    public function test_version_constraints_are_enforced(): void
    {
        $manager = $this->manager();
        $manager->enable('test.alpha');

        $this->expectException(ModuleException::class);
        $this->expectExceptionMessage('requires test.alpha ^2.0');
        $manager->enable('test.gamma');
    }

    public function test_platform_constraint_is_enforced(): void
    {
        $this->expectException(ModuleException::class);
        $this->expectExceptionMessage('requires platform ^9.0');
        $this->manager()->enable('test.future');
    }

    public function test_cannot_disable_or_uninstall_a_module_others_need(): void
    {
        $manager = $this->manager();
        $manager->enable('test.alpha');
        $manager->enable('test.beta');

        try {
            $manager->disable('test.alpha');
            $this->fail('Disabling a required module must fail.');
        } catch (ModuleException $e) {
            $this->assertStringContainsString('test.beta', $e->getMessage());
        }

        $manager->disable('test.beta');
        $manager->disable('test.alpha');
        $this->assertSame(ModuleState::Disabled, $manager->state('test.alpha'));

        $this->expectException(ModuleException::class);
        $manager->uninstall('test.alpha'); // beta is still installed (disabled)
    }

    public function test_enabled_module_must_be_disabled_before_uninstall(): void
    {
        $manager = $this->manager();
        $manager->enable('test.alpha');

        $this->expectExceptionMessage('Disable test.alpha before uninstalling it.');
        $manager->uninstall('test.alpha');
    }

    public function test_entitlements_can_block_enabling(): void
    {
        $this->app->instance(Entitlements::class, new class implements Entitlements {
            public function denialReason(ModuleManifest $manifest): ?string
            {
                return $manifest->id === 'test.alpha' ? 'no licence for this module' : null;
            }
        });
        $this->app->forgetInstance(ModuleManager::class);

        $this->expectExceptionMessage('no licence for this module');
        $this->manager()->enable('test.alpha');
    }

    public function test_manifest_validation(): void
    {
        foreach ([
            ['id' => 'Bad Id', 'version' => '1.0.0'],
            ['id' => 'ok.id', 'version' => 'one'],
            ['id' => 'ok.id', 'version' => '1.0.0', 'edition' => 'gold'],
            ['id' => 'ok.id', 'version' => '1.0.0', 'dependencies' => ['../evil' => '*']],
        ] as $raw) {
            try {
                ModuleManifest::fromArray($raw, '/tmp');
                $this->fail('Invalid manifest accepted: ' . json_encode($raw));
            } catch (ModuleException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function manager(): ModuleManager
    {
        return new ModuleManager(
            $this->app->make(ModuleRepository::class),
            $this->app->make(ModuleRegistry::class),
            $this->app->make(Entitlements::class) ?? new AllowAllEntitlements(),
        );
    }

    private function fixture(string $folder, array $manifest): void
    {
        File::ensureDirectoryExists($this->fixtures . '/' . $folder);
        File::ensureDirectoryExists($this->fixtures . '/Broken');
        File::put($this->fixtures . '/' . $folder . '/module.json', json_encode($manifest + ['name' => $folder]));
    }
}
