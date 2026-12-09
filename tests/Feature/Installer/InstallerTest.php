<?php

namespace Tests\Feature\Installer;

use App\Models\User;
use App\Platform\Installer\Installer;
use App\Platform\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        @unlink(app(Installer::class)->lockPath());
        $this->app->forgetInstance(Installer::class);
    }

    protected function tearDown(): void
    {
        @unlink(app(Installer::class)->lockPath());
        putenv('ATLAS_ADMIN_PASSWORD');
        parent::tearDown();
    }

    /** Empties the test database. The next test that needs it migrates and seeds again. */
    private function emptyDatabase(): void
    {
        Schema::dropAllTables();
        RefreshDatabaseState::$migrated = false;
        app(SettingsRepository::class)->flush();
        $this->app->forgetInstance(Installer::class);
    }

    public function test_an_existing_installation_without_lock_file_is_detected_and_the_wizard_is_hidden(): void
    {
        $this->get('/install')->assertNotFound();
        $this->assertFileExists(app(Installer::class)->lockPath());
        $this->get('/login')->assertOk();
    }

    public function test_cli_installer_does_nothing_on_an_installed_site(): void
    {
        $this->artisan('platform:install', ['--no-interaction' => true])
            ->expectsOutputToContain('already installed')
            ->assertSuccessful();
    }

    public function test_fresh_site_redirects_to_the_wizard_and_installs_without_demo_accounts(): void
    {
        $this->emptyDatabase();
        config(['platform.install_token' => 'tok-123']);

        $this->get('/')->assertRedirect('/install');
        $this->get('/install')->assertOk()->assertSee('Set up your community')->assertSee('Install token');

        $form = [
            'community_name' => 'Frag Hall',
            'admin_name' => 'Owner',
            'admin_email' => 'owner@fraghall.test',
            'admin_password' => 'correct-horse-42',
            'admin_password_confirmation' => 'correct-horse-42',
        ];

        $this->post('/install', $form + ['token' => 'wrong'])->assertSessionHasErrors('token');
        $this->assertFalse(Schema::hasTable('users'), 'nothing is created with a wrong token');

        $this->post('/install', $form + ['token' => 'tok-123'])->assertRedirect('/login');

        $owner = User::where('email', 'owner@fraghall.test')->firstOrFail();
        $this->assertTrue($owner->hasRole('Admin'));
        $this->assertNotNull($owner->email_verified_at);
        $this->assertFalse(User::where('email', 'admin@example.com')->exists(), 'no demo accounts on a real install');
        $this->assertSame('Frag Hall', app(SettingsRepository::class)->get('community.name'));
        $this->assertFileExists(app(Installer::class)->lockPath());

        // The wizard is gone for good.
        $this->get('/install')->assertNotFound();
        $this->post('/install', $form + ['token' => 'tok-123'])->assertNotFound();
    }

    public function test_installer_refuses_a_database_that_already_has_users(): void
    {
        // Lock removed, but this database has members and no Admin role assignment.
        DB::table('model_has_roles')->delete();
        $this->app->forgetInstance(Installer::class);

        $this->expectExceptionMessage('already contains users');
        app(Installer::class)->install(['name' => 'X'], ['name' => 'Owner', 'email' => 'o@x.test', 'password' => 'abcdef12345']);
    }

    public function test_create_admin_command_reads_the_password_from_the_environment_and_never_prints_it(): void
    {
        putenv('ATLAS_ADMIN_PASSWORD=very-secret-77');

        $this->artisan('platform:create-admin', ['--name' => 'Second_Admin', '--email' => 'second@example.test', '--no-interaction' => true])
            ->doesntExpectOutputToContain('very-secret-77')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'second@example.test')->firstOrFail()->hasRole('Admin'));
    }

    public function test_create_admin_command_can_promote_an_existing_member(): void
    {
        $this->artisan('platform:create-admin', ['--promote' => true, '--email' => 'member@example.com', '--no-interaction' => true])->assertSuccessful();

        $this->assertTrue(User::where('email', 'member@example.com')->firstOrFail()->hasRole('Admin'));
    }
}
