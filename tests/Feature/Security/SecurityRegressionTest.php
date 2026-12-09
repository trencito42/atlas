<?php

namespace Tests\Feature\Security;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regression tests for the issues fixed in the Phase 1 security pass.
 */
class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_removed_debug_and_license_endpoints_are_gone(): void
    {
        foreach (['/api/debug/auth', '/test-email', '/test/users/search', '/license-status', '/spa-test', '/demo/context-menu'] as $uri) {
            $this->assertContains($this->get($uri)->getStatusCode(), [404, 405], "{$uri} should not exist");
        }
        // The GET-only fallback route turns unknown POSTs into 405.
        $this->assertContains($this->postJson('/api/license/validate', [])->getStatusCode(), [404, 405]);
    }

    public function test_like_then_unlike_does_not_farm_xp(): void
    {
        $user = User::where('email', 'member@example.com')->firstOrFail();
        $user->refresh();
        $before = (float) $user->total_xp;

        $user->addActivityXp(5);
        $user->addActivityXp(-5);

        $this->assertEqualsWithDelta($before, (float) $user->fresh()->total_xp, 0.001);
    }

    public function test_xp_never_goes_negative(): void
    {
        $user = User::where('email', 'member@example.com')->firstOrFail();
        $user->addActivityXp(-100000);
        $this->assertGreaterThanOrEqual(0, (float) $user->fresh()->total_xp);
    }

    public function test_group_style_markup_rejects_script_and_urls(): void
    {
        $this->assertTrue(Group::isSafeStyleMarkup('<span style="color:#f00;font-weight:bold">', '</span>'));
        $this->assertTrue(Group::isSafeStyleMarkup('<b><span class="glow">', '</span></b>'));

        $this->assertFalse(Group::isSafeStyleMarkup('<script>alert(1)</script><span>', '</span>'));
        $this->assertFalse(Group::isSafeStyleMarkup('<span onmouseover="alert(1)">', '</span>'));
        $this->assertFalse(Group::isSafeStyleMarkup('<span style="background:url(https://x.test/a.png)">', '</span>'));
        $this->assertFalse(Group::isSafeStyleMarkup('<img src=x onerror=alert(1)>', ''));
        $this->assertFalse(Group::isSafeStyleMarkup('<span>', ''));

        $group = new Group(['name' => 'Evil', 'color' => '#fff']);
        $group->use_custom_css = true;
        $group->css_prefix = '<img src=x onerror=alert(1)>';
        $group->css_suffix = '';
        $this->assertStringNotContainsString('onerror', $group->renderUserName('bob'));
    }

    public function test_registration_requires_turnstile_when_configured(): void
    {
        config(['services.turnstile.sitekey' => 'site', 'services.turnstile.secret' => 'secret']);
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $payload = ['name' => 'NewPerson', 'email' => 'new@example.test', 'password' => 'password123', 'password_confirmation' => 'password123'];

        $this->post('/register', $payload + ['cf-turnstile-response' => 'dev-bypass'])->assertSessionHasErrors('cf-turnstile-response');
        $this->post('/register', $payload)->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);
    }

    public function test_registration_works_without_turnstile_configured(): void
    {
        config(['services.turnstile.sitekey' => null, 'services.turnstile.secret' => null]);

        $this->post('/register', ['name' => 'NewPerson', 'email' => 'new@example.test', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'new@example.test']);
    }

    public function test_paypal_ipn_rejected_when_not_configured(): void
    {
        config(['services.paypal.receiver_email' => null]);
        Http::fake();

        $this->post('/subscriptions/ipn', ['txn_id' => 'T1', 'payment_status' => 'Completed'])->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_paypal_ipn_rejects_wrong_receiver(): void
    {
        config(['services.paypal.receiver_email' => 'shop@example.test', 'services.paypal.sandbox' => true]);
        Http::fake(['ipnpb.sandbox.paypal.com/*' => Http::response('VERIFIED')]);

        $this->post('/subscriptions/ipn', [
            'txn_id' => 'T2', 'payment_status' => 'Completed', 'receiver_email' => 'attacker@example.test',
            'custom' => '1-1-0', 'mc_gross' => '1.00', 'mc_currency' => 'USD',
        ])->assertStatus(400);
    }

    public function test_only_admins_can_change_modules(): void
    {
        $member = User::where('email', 'member@example.com')->firstOrFail();

        $this->actingAs($member)->get('/admin/modules')->assertForbidden();
        $this->actingAs($member)->post('/admin/modules/gaming.sourcebans', ['action' => 'enable'])->assertForbidden();
        $this->assertDatabaseMissing('platform_modules', ['module_id' => 'gaming.sourcebans', 'state' => 'enabled']);
    }

    public function test_user_search_requires_auth_and_returns_public_fields_only(): void
    {
        $this->getJson('/api/users/search?q=ad')->assertUnauthorized();

        $member = User::where('email', 'member@example.com')->firstOrFail();
        $response = $this->actingAs($member)->getJson('/api/users/search?q=ad')->assertOk();

        foreach ($response->json() as $row) {
            $this->assertSame(['id', 'name', 'avatar'], array_keys($row));
        }
    }
}
