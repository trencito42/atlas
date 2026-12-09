<?php

namespace Tests\Feature\Themes;

use App\Models\User;
use App\Platform\Themes\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ThemeSystemTest extends TestCase
{
    use RefreshDatabase;

    private string $themesPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->themesPath = storage_path('framework/testing/themes');
        File::deleteDirectory($this->themesPath);
        File::ensureDirectoryExists($this->themesPath);
        config(['platform.themes_path' => $this->themesPath]);
        $this->app->forgetInstance(ThemeManager::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->themesPath);
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    private function member(): User
    {
        return User::where('email', 'member@example.com')->firstOrFail();
    }

    private function installTheme(string $id, array $overrides = []): void
    {
        $manifest = array_replace_recursive([
            'id' => $id,
            'name' => ucfirst($id),
            'version' => '1.0.0',
            'requires' => ['platform' => '>=0.1 <2.0'],
            'default_variant' => 'dark',
            'variants' => ['dark' => ['tokens' => [
                'canvas' => '1 2 3', 'surface' => '4 5 6', 'ink' => '250 250 250', 'accent' => '10 200 90',
            ]]],
        ], $overrides);
        File::ensureDirectoryExists("{$this->themesPath}/{$id}");
        File::put("{$this->themesPath}/{$id}/theme.json", json_encode($manifest));
    }

    public function test_bundled_themes_are_valid(): void
    {
        $themes = app(ThemeManager::class)->all();

        $this->assertArrayHasKey('playful-precision', $themes);
        $this->assertArrayHasKey('midnight', $themes);
        foreach ($themes as $theme) {
            $this->assertSame([], $theme->errors, $theme->id);
            $this->assertTrue($theme->isUsable(), $theme->id);
        }
    }

    public function test_public_pages_use_the_default_theme_tokens(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('data-theme="playful-precision"', $html);
        $this->assertStringContainsString('--t-canvas:251 251 248', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $html);
    }

    public function test_admin_can_preview_and_activate_a_theme(): void
    {
        $this->installTheme('ocean');

        $this->actingAs($this->admin())->post('/admin/appearance/themes/ocean/preview')->assertRedirect('/');
        $this->actingAs($this->admin())->get('/')->assertSee('data-theme="ocean"', false)->assertSee('Previewing the');

        // Preview is personal: other visitors still see the active theme.
        $this->actingAs($this->member())->get('/')->assertSee('data-theme="playful-precision"', false);

        $this->actingAs($this->admin())->post('/admin/appearance/themes/ocean/activate')->assertRedirect('/admin/appearance/themes');
        $this->assertSame('ocean', app(ThemeManager::class)->activeId());
        $this->actingAs($this->member())->get('/')->assertSee('data-theme="ocean"', false);
    }

    public function test_members_cannot_manage_themes(): void
    {
        $this->actingAs($this->member())->get('/admin/appearance/themes')->assertForbidden();
        $this->actingAs($this->member())->post('/admin/appearance/themes/midnight/activate')->assertForbidden();
        $this->assertSame(ThemeManager::DEFAULT, app(ThemeManager::class)->activeId());
    }

    public function test_invalid_tokens_are_rejected_so_css_cannot_be_injected(): void
    {
        $this->installTheme('evil', ['variants' => ['dark' => ['tokens' => [
            'canvas' => '0 0 0;}</style><script>alert(1)</script>',
            'surface' => 'url(https://tracker.test/x)',
            'position' => '1 1 1',
        ]]]]);

        $theme = app(ThemeManager::class)->find('evil');
        $this->assertFalse($theme->isUsable());
        $this->assertNotEmpty($theme->errors);

        $this->actingAs($this->admin())->post('/admin/appearance/themes/evil/activate')->assertSessionHas('error');
        $this->assertSame(ThemeManager::DEFAULT, app(ThemeManager::class)->activeId());
        $this->get('/login')->assertDontSee('alert(1)', false);
    }

    public function test_incompatible_themes_cannot_be_activated(): void
    {
        $this->installTheme('future', ['requires' => ['platform' => '>=9.0']]);

        $theme = app(ThemeManager::class)->find('future');
        $this->assertFalse($theme->compatible);
        $this->actingAs($this->admin())->post('/admin/appearance/themes/future/activate')->assertSessionHas('error');
    }

    public function test_a_broken_active_theme_falls_back_to_the_default(): void
    {
        $this->installTheme('fragile');
        $this->actingAs($this->admin())->post('/admin/appearance/themes/fragile/activate');

        // The theme is later deleted or corrupted on disk.
        File::put("{$this->themesPath}/fragile/theme.json", '{not json');
        $this->app->forgetInstance(ThemeManager::class);

        $this->get('/')->assertOk()->assertSee('data-theme="playful-precision"', false);
        $this->assertTrue(app(ThemeManager::class)->isFallingBack());
    }

    public function test_installed_themes_cannot_replace_bundled_ones(): void
    {
        $this->installTheme('playful-precision', ['name' => 'Impostor']);

        $this->assertSame('Playful Precision', app(ThemeManager::class)->find('playful-precision')->name);
    }

    public function test_member_variant_preference_is_respected_when_the_theme_offers_it(): void
    {
        $member = $this->member();
        $member->forceFill(['theme_preference' => 'dark'])->save();

        $this->actingAs($member)->get('/')->assertSee('data-variant="dark"', false);
    }

    public function test_admin_cp_is_never_themed(): void
    {
        $this->installTheme('ocean');
        app(ThemeManager::class)->activate('ocean');

        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();
        $this->assertStringNotContainsString('--t-canvas', $html);
        $this->assertStringNotContainsString('data-theme=', $html);
    }
}
