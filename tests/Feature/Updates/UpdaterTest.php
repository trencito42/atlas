<?php

namespace Tests\Feature\Updates;

use App\Models\PlatformUpdate;
use App\Models\User;
use App\Platform\Licensing\LicenceManager;
use App\Platform\Licensing\SignatureVerifier;
use App\Platform\Updates\Release;
use App\Platform\Updates\ReleaseFeed;
use App\Platform\Updates\UpdateEnvironment;
use App\Platform\Updates\UpdateException;
use App\Platform\Updates\UpdatePolicy;
use App\Platform\Updates\Updater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class UpdaterTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private string $secret;

    private FakeUpdateEnvironment $env;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/updater');
        File::deleteDirectory($this->dir);
        File::ensureDirectoryExists($this->dir.'/site/app');
        File::put($this->dir.'/site/app/Old.php', 'old');
        File::put($this->dir.'/site/app/Removed.php', 'remove me');
        File::put($this->dir.'/site/.env', 'APP_KEY=keep');

        $pair = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($pair);
        config([
            'licensing.public_keys' => ['test-key' => base64_encode(sodium_crypto_sign_publickey($pair))],
            'licensing.enforce' => false,
            'product.platform.version' => '1.0.0',
            'updates.work_path' => $this->dir.'/work',
            'updates.feed_url' => $this->dir.'/feed.json',
        ]);
        foreach ([SignatureVerifier::class, LicenceManager::class, ReleaseFeed::class, UpdatePolicy::class, Updater::class] as $class) {
            $this->app->forgetInstance($class);
        }
        $this->env = new FakeUpdateEnvironment($this->dir.'/site');
        $this->app->instance(UpdateEnvironment::class, $this->env);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function sign(array $payload): string
    {
        $json = json_encode($payload);

        return json_encode(['key_id' => 'test-key', 'payload' => base64_encode($json), 'signature' => base64_encode(sodium_crypto_sign_detached($json, $this->secret))]);
    }

    /** Builds a package and a signed feed that lists it. */
    private function publish(string $version, array $files, array $manifest = [], array $release = []): string
    {
        $zipPath = $this->dir."/atlas-{$version}.zip";
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString(Updater::MANIFEST, json_encode(['version' => $version] + $manifest));
        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        File::put($this->dir.'/feed.json', $this->sign(['format' => 1, 'releases' => [array_replace_recursive([
            'version' => $version,
            'released_at' => now()->toDateString(),
            'security' => false,
            'requires' => ['php' => '8.3', 'from' => '1.0.0'],
            'package' => ['url' => $zipPath, 'sha256' => hash_file('sha256', $zipPath), 'size' => filesize($zipPath)],
            'notes' => 'Test release',
        ], $release)]]));

        return $zipPath;
    }

    private function release(): Release
    {
        return app(ReleaseFeed::class)->releases()[0];
    }

    public function test_a_verified_package_is_backed_up_installed_migrated_and_checked(): void
    {
        $this->publish('1.0.1', ['app/Old.php' => 'new', 'app/Added.php' => 'added'], ['delete' => ['app/Removed.php']]);

        $record = app(Updater::class)->apply($this->release(), ['approved' => true, 'database_backup_confirmed' => true]);

        $this->assertSame('completed', $record->status);
        $this->assertSame('new', File::get($this->dir.'/site/app/Old.php'));
        $this->assertSame('added', File::get($this->dir.'/site/app/Added.php'));
        $this->assertFileDoesNotExist($this->dir.'/site/app/Removed.php');
        $this->assertSame(['down', 'caches', 'migrate', 'health', 'up'], $this->env->calls);
        $this->assertSame('old', File::get($record->backup_path.'/files/app/Old.php'));
    }

    public function test_a_package_that_does_not_match_the_signed_checksum_is_never_installed(): void
    {
        $zip = $this->publish('1.0.1', ['app/Old.php' => 'new']);
        File::append($zip, 'tampered');

        try {
            app(Updater::class)->apply($this->release(), ['approved' => true, 'database_backup_confirmed' => true]);
            $this->fail('A tampered package was installed.');
        } catch (UpdateException $e) {
            $this->assertMatchesRegularExpression('/size|checksum/', $e->getMessage());
        }
        $this->assertSame('old', File::get($this->dir.'/site/app/Old.php'));
        $this->assertSame([], $this->env->calls, 'the site never went into maintenance');
        $this->assertSame('failed', PlatformUpdate::latest('id')->first()->status);
    }

    public function test_an_unsigned_or_foreign_feed_is_rejected(): void
    {
        $this->publish('1.0.1', ['app/Old.php' => 'new']);
        $feed = json_decode(File::get($this->dir.'/feed.json'), true);
        $feed['signature'] = base64_encode(sodium_crypto_sign_detached('other', sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())));
        File::put($this->dir.'/feed.json', json_encode($feed));

        $this->expectExceptionMessage('signature is not valid');
        app(ReleaseFeed::class)->releases();
    }

    public function test_packages_cannot_escape_the_site_or_touch_protected_paths(): void
    {
        foreach ([['../outside.php' => 'x'], ['.env' => 'APP_KEY=stolen'], ['storage/app/x.php' => 'x']] as $files) {
            $this->publish('1.0.1', $files);
            try {
                app(Updater::class)->apply($this->release(), ['approved' => true, 'database_backup_confirmed' => true]);
                $this->fail('An unsafe package was installed: '.array_key_first($files));
            } catch (UpdateException $e) {
                $this->assertMatchesRegularExpression('/unsafe|protected/', $e->getMessage());
            }
        }
        $this->assertSame('APP_KEY=keep', File::get($this->dir.'/site/.env'));
        $this->assertFileDoesNotExist($this->dir.'/outside.php');
    }

    public function test_a_failed_health_check_keeps_maintenance_on_and_files_can_be_restored(): void
    {
        $this->publish('1.0.1', ['app/Old.php' => 'broken']);
        $this->env->healthProblems = ['Database: down'];

        try {
            app(Updater::class)->apply($this->release(), ['approved' => true, 'database_backup_confirmed' => true]);
            $this->fail('A failed health check was ignored.');
        } catch (UpdateException $e) {
            $this->assertStringContainsString('Health check failed', $e->getMessage());
        }
        $record = PlatformUpdate::latest('id')->first();
        $this->assertSame('failed', $record->status);
        $this->assertTrue($this->env->down, 'the site stays in maintenance mode for a person to decide');
        $this->assertStringContainsString('Recovery', (string) $record->error);

        app(Updater::class)->restore($record);
        $this->assertSame('old', File::get($this->dir.'/site/app/Old.php'));
        $this->assertFalse($this->env->down);
        $this->assertSame('restored', $record->fresh()->status);
    }

    public function test_without_a_database_backup_nothing_happens_until_the_admin_confirms_one(): void
    {
        $this->publish('1.0.1', ['app/Old.php' => 'new']);
        $this->env->canDumpDatabase = false;

        $this->expectExceptionMessage('mysqldump');
        try {
            app(Updater::class)->apply($this->release(), ['approved' => true]);
        } finally {
            $this->assertSame('old', File::get($this->dir.'/site/app/Old.php'));
        }
    }

    public function test_major_releases_need_typed_confirmation_and_are_never_automatic(): void
    {
        $this->publish('2.0.0', ['app/Old.php' => 'v2'], [], ['requires' => ['from' => '1.0.0']]);
        app(UpdatePolicy::class)->setAutoApplyMode('patch');

        $decision = app(UpdatePolicy::class)->evaluate($this->release(), '1.0.0');
        $this->assertSame('major', $decision['type']);
        $this->assertFalse($decision['automatic']);

        try {
            app(Updater::class)->apply($this->release(), ['approved' => true, 'database_backup_confirmed' => true]);
            $this->fail('A major release was installed without typed confirmation.');
        } catch (UpdateException $e) {
            $this->assertStringContainsString('major release', $e->getMessage());
        }

        $record = app(Updater::class)->apply($this->release(), ['approved' => true, 'confirm_major' => '2.0.0', 'database_backup_confirmed' => true]);
        $this->assertSame('completed', $record->status);
    }

    public function test_automatic_policy_applies_only_security_or_patch_releases(): void
    {
        $this->publish('1.0.1', ['app/Old.php' => 'patched'], [], ['security' => true]);
        $policy = app(UpdatePolicy::class);

        $policy->setAutoApplyMode('none');
        $this->assertFalse($policy->evaluate($this->release(), '1.0.0')['automatic']);
        $policy->setAutoApplyMode('security');
        $this->assertTrue($policy->evaluate($this->release(), '1.0.0')['automatic']);

        $this->publish('1.1.0', ['app/Old.php' => 'minor']);
        $policy->setAutoApplyMode('patch');
        $this->assertFalse($policy->evaluate($this->release(), '1.0.0')['automatic'], 'minor releases are never automatic');
    }

    public function test_licence_entitlement_windows_decide_eligibility(): void
    {
        config(['licensing.enforce' => true]);
        $this->app->forgetInstance(LicenceManager::class);
        $this->app->forgetInstance(UpdatePolicy::class);
        $this->publish('1.0.1', ['app/Old.php' => 'new'], [], ['released_at' => '2027-06-01']);

        $decision = app(UpdatePolicy::class)->evaluate($this->release(), '1.0.0');
        $this->assertFalse($decision['installable']);
        $this->assertStringContainsString('licence', $decision['reasons'][0]);
    }

    public function test_admin_page_lists_releases_and_members_are_forbidden(): void
    {
        $this->publish('1.0.1', ['app/Old.php' => 'new']);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $member = User::where('email', 'member@example.com')->firstOrFail();

        $this->actingAs($member)->get('/admin/system/updates')->assertForbidden();
        $this->actingAs($member)->post('/admin/system/updates/1.0.1/apply')->assertForbidden();
        $this->actingAs($admin)->get('/admin/system/updates')->assertOk()->assertSee('1.0.1')->assertSee('Test release');
    }
}

class FakeUpdateEnvironment implements UpdateEnvironment
{
    public array $calls = [];

    public bool $down = false;

    public bool $canDumpDatabase = true;

    public array $healthProblems = [];

    public function __construct(private readonly string $root) {}

    public function root(): string
    {
        return $this->root;
    }

    public function enterMaintenance(): void
    {
        $this->calls[] = 'down';
        $this->down = true;
    }

    public function leaveMaintenance(): void
    {
        $this->calls[] = 'up';
        $this->down = false;
    }

    public function backupDatabase(string $path): bool
    {
        if ($this->canDumpDatabase) {
            File::put($path, '-- dump');
        }

        return $this->canDumpDatabase;
    }

    public function migrate(): void
    {
        $this->calls[] = 'migrate';
    }

    public function clearCaches(): void
    {
        $this->calls[] = 'caches';
    }

    public function healthProblems(): array
    {
        $this->calls[] = 'health';

        return $this->healthProblems;
    }
}
