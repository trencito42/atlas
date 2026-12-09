<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Platform\Admin\AdminNavigation;
use App\Platform\Extensions\ExtensionRegistry;
use App\Platform\Health\HealthChecker;
use App\Platform\Settings\CommunitySettings;
use App\Platform\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminControlPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function member(): User
    {
        return User::where('email', 'member@example.com')->firstOrFail();
    }

    public function test_admin_pages_use_the_admin_bundle_and_never_the_public_theme_bundle(): void
    {
        foreach (['/admin', '/admin/health', '/admin/users', '/admin/modules', '/admin/appearance/branding'] as $url) {
            $html = $this->actingAs($this->admin())->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('data-acp', $html, $url);
            $this->assertMatchesRegularExpression('#build/assets/admin-[\w-]+\.css#', $html, $url);
            $this->assertDoesNotMatchRegularExpression('#build/assets/app-[\w-]+\.css#', $html, "{$url} loads the public theme CSS");
        }
    }

    public function test_no_admin_view_extends_the_public_layout(): void
    {
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views/admin'))) as $file) {
            if ($file->isFile() && preg_match("/@extends\('layouts\./", file_get_contents($file->getPathname()))) {
                $offenders[] = $file->getFilename();
            }
        }
        $this->assertSame([], $offenders);
    }

    public function test_members_cannot_open_or_change_admin_settings(): void
    {
        $this->actingAs($this->member())->get('/admin/health')->assertForbidden();
        $this->actingAs($this->member())->get('/admin/appearance/branding')->assertForbidden();
        $this->actingAs($this->member())->put('/admin/appearance/branding', ['name' => 'Hijacked', 'locale' => 'en'])->assertForbidden();

        $this->assertNotSame('Hijacked', app(CommunitySettings::class)->name());
    }

    public function test_branding_is_saved_in_the_database_and_applied_to_pages(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->put('/admin/appearance/branding', [
            'name' => 'Frag Hall',
            'tagline' => 'Play together',
            'support_email' => 'help@fraghall.test',
            'locale' => 'en',
            'show_powered_by' => '0',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 80),
        ])->assertRedirect('/admin/appearance/branding');

        $settings = app(SettingsRepository::class);
        $this->assertSame('Frag Hall', $settings->get('community.name'));
        $this->assertFalse($settings->get('community.show_powered_by'));
        Storage::disk('public')->assertExists($settings->get('community.logo'));

        // A fresh request picks the name up everywhere (config is overridden at boot).
        $this->refreshApplication();
        $this->get('/login')->assertOk()->assertSee('Frag Hall');
        $this->assertSame('Frag Hall', config('app.name'));
    }

    public function test_svg_logos_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->put('/admin/appearance/branding', [
            'name' => 'X Community',
            'locale' => 'en',
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
        ])->assertSessionHasErrors('logo');
    }

    public function test_navigation_mirrors_route_authorization_and_module_state(): void
    {
        $nav = app(AdminNavigation::class);

        $this->assertSame([], $nav->tree($this->member()), 'members see no admin navigation');

        $adminTree = $nav->tree($this->admin());
        $labels = collect($adminTree)->flatMap(fn ($s) => array_column($s['items'], 'label'))->all();
        $this->assertContains('Modules', $labels);
        $this->assertContains('Branding', $labels);
        $this->assertContains('License', $labels);
        $this->assertContains('Updates', $labels);

        // Items whose route does not exist are hidden.
        app(ExtensionRegistry::class)->nav('admin', ['label' => 'Ghost page', 'route' => 'admin.does-not-exist', 'icon' => 'help', 'section' => 'system']);
        $labels = collect($nav->tree($this->admin()))->flatMap(fn ($s) => array_column($s['items'], 'label'))->all();
        $this->assertNotContains('Ghost page', $labels);

        // An item that belongs to a disabled module is hidden.
        app(ExtensionRegistry::class)->nav('admin', ['label' => 'SB Bans', 'route' => 'admin.health', 'icon' => 'gavel', 'module' => 'gaming.sourcebans', 'section' => 'gaming']);
        $labels = collect($nav->tree($this->admin()))->flatMap(fn ($s) => array_column($s['items'], 'label'))->all();
        $this->assertNotContains('SB Bans', $labels);
    }

    public function test_health_checks_run_without_errors_on_a_working_install(): void
    {
        $checks = app(HealthChecker::class)->run();

        $this->assertNotEmpty($checks);
        $errors = array_values(array_filter($checks, fn ($c) => $c->status === 'error'));
        $this->assertSame([], array_map(fn ($c) => $c->label.': '.$c->message, $errors));
    }
}
