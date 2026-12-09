<?php

namespace Tests\Feature\Licensing;

use App\Models\User;
use App\Platform\Licensing\InvalidLicence;
use App\Platform\Licensing\LicenceManager;
use App\Platform\Licensing\SignatureVerifier;
use App\Platform\Modules\Entitlements;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleManifest;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LicensingTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();
        // A throwaway vendor key for this test only. Real signing keys never exist in the repository.
        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($pair);
        config([
            'licensing.public_keys' => ['test-key' => base64_encode(sodium_crypto_sign_publickey($pair))],
            'licensing.enforce' => true,
        ]);
        $this->app->forgetInstance(SignatureVerifier::class);
        $this->app->forgetInstance(LicenceManager::class);
        $this->app->forgetInstance(ModuleManager::class);
    }

    private function issue(array $overrides = [], ?string $secret = null, string $keyId = 'test-key'): string
    {
        $data = array_replace_recursive([
            'format' => 1,
            'licence_id' => 'L-TEST-1',
            'licensee' => 'Frag Hall Ltd',
            'edition' => 'pro',
            'issued_at' => '2026-01-01',
            'entitlements' => [
                'updates_until' => now()->addYear()->toDateString(),
                'security_until' => now()->addYear()->addMonths(6)->toDateString(),
                'support_until' => now()->addYear()->toDateString(),
                'modules' => ['gaming.sourcebans'],
            ],
            'domains' => [],
        ], $overrides);
        $payload = json_encode($data);

        return json_encode([
            'key_id' => $keyId,
            'payload' => base64_encode($payload),
            'signature' => base64_encode(sodium_crypto_sign_detached($payload, $secret ?? $this->secretKey)),
        ]);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@example.com')->firstOrFail();
    }

    public function test_a_valid_licence_is_verified_offline_and_exposes_separate_entitlements(): void
    {
        $licence = app(LicenceManager::class)->install($this->issue());

        $this->assertSame('Frag Hall Ltd', $licence->licensee);
        $this->assertTrue($licence->updatesActive());
        $this->assertTrue($licence->securityActive());
        $this->assertTrue($licence->supportActive());
        $this->assertTrue($licence->coversModule('gaming.sourcebans'));
        $this->assertFalse($licence->coversModule('engagement.other'));
    }

    public function test_tampered_or_foreign_licences_are_rejected(): void
    {
        $document = json_decode($this->issue(), true);
        $payload = json_decode(base64_decode($document['payload']), true);
        $payload['entitlements']['modules'] = ['*'];
        $document['payload'] = base64_encode(json_encode($payload));

        try {
            app(LicenceManager::class)->install(json_encode($document));
            $this->fail('A tampered licence was accepted.');
        } catch (InvalidLicence $e) {
            $this->assertStringContainsString('signature is not valid', $e->getMessage());
        }

        $otherVendor = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
        $this->expectException(InvalidLicence::class);
        app(LicenceManager::class)->install($this->issue([], $otherVendor));
    }

    public function test_unknown_signing_keys_are_rejected(): void
    {
        $this->expectExceptionMessage('unknown key');
        app(LicenceManager::class)->install($this->issue([], null, 'someone-else'));
    }

    public function test_licensed_modules_need_a_licence_that_includes_them(): void
    {
        $modules = app(ModuleManager::class);

        $this->assertNotNull(app(Entitlements::class)->denialReason($this->sourcebansManifest()));

        app(LicenceManager::class)->install($this->issue(['entitlements' => ['modules' => ['other.module']]]));
        $this->app->forgetInstance(LicenceManager::class);
        $this->assertStringContainsString('does not include', (string) app(Entitlements::class)->denialReason($this->sourcebansManifest()));

        app(LicenceManager::class)->install($this->issue());
        $this->app->forgetInstance(LicenceManager::class);
        $this->assertNull(app(Entitlements::class)->denialReason($this->sourcebansManifest()));
        $this->assertNotNull($modules);
    }

    public function test_expiry_never_switches_anything_off(): void
    {
        $expired = $this->issue(['entitlements' => [
            'updates_until' => '2020-01-01', 'security_until' => '2020-06-01', 'support_until' => '2020-01-01',
        ]]);
        $licence = app(LicenceManager::class)->install($expired);

        // Entitlements ended, but the licence is still valid: modules it covers stay allowed.
        $this->assertFalse($licence->updatesActive());
        $this->assertFalse($licence->supportActive());
        $this->assertNull(app(Entitlements::class)->denialReason($this->sourcebansManifest()));

        // And the site works normally.
        $this->get('/')->assertOk();
        $this->actingAs($this->admin())->get('/admin/system/license')->assertOk()->assertSee('Ended')->assertSee('Perpetual');
    }

    public function test_updates_and_security_windows_decide_which_releases_may_be_installed(): void
    {
        $licence = app(LicenceManager::class)->parse($this->issue(['entitlements' => [
            'updates_until' => '2027-01-31', 'security_until' => '2027-07-31',
        ]]));

        $this->assertTrue($licence->coversRelease(CarbonImmutable::parse('2027-01-20'), security: false));
        $this->assertFalse($licence->coversRelease(CarbonImmutable::parse('2027-03-01'), security: false));
        $this->assertTrue($licence->coversRelease(CarbonImmutable::parse('2027-03-01'), security: true));
        $this->assertFalse($licence->coversRelease(CarbonImmutable::parse('2027-09-01'), security: true));
    }

    public function test_domain_binding_allows_subdomains_and_local_development(): void
    {
        $licence = app(LicenceManager::class)->parse($this->issue(['domains' => ['fraghall.example']]));

        $this->assertTrue($licence->allowsHost('fraghall.example'));
        $this->assertTrue($licence->allowsHost('forum.fraghall.example'));
        $this->assertTrue($licence->allowsHost('localhost'));
        $this->assertTrue($licence->allowsHost('atlas.test'));
        $this->assertFalse($licence->allowsHost('evilfraghall.example'));
    }

    public function test_admin_can_add_and_remove_a_licence_and_members_cannot(): void
    {
        $member = User::where('email', 'member@example.com')->firstOrFail();
        $this->actingAs($member)->put('/admin/system/license', ['licence' => $this->issue()])->assertForbidden();

        $this->actingAs($this->admin())->put('/admin/system/license', ['licence' => 'nonsense'])->assertSessionHasErrors('licence');
        $this->actingAs($this->admin())->put('/admin/system/license', ['licence' => $this->issue()])->assertRedirect('/admin/system/license');
        $this->actingAs($this->admin())->get('/admin/system/license')->assertSee('Frag Hall Ltd');

        $this->actingAs($this->admin())->delete('/admin/system/license')->assertRedirect('/admin/system/license');
        $this->app->forgetInstance(LicenceManager::class);
        $this->assertNull(app(LicenceManager::class)->current());
    }

    public function test_no_signing_key_material_is_shipped(): void
    {
        $offenders = [];
        $roots = [app_path(), config_path(), base_path('modules'), resource_path(), public_path(), database_path(), base_path('routes')];
        foreach ($roots as $root) {
            foreach (File::allFiles($root) as $file) {
                if (in_array($file->getExtension(), ['png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'mp3', 'svg'], true) || $file->getSize() > 2_000_000) {
                    continue;
                }
                $contents = $file->getContents();
                if (preg_match('/BEGIN (?:OPENSSH |EC |RSA )?PRIVATE KEY|sodium_crypto_sign_secretkey|SIGNING_SECRET_KEY\s*=/', $contents)) {
                    $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
        }
        $this->assertSame([], $offenders);
        $this->assertSame([], glob(base_path('*.key')) ?: []);
    }

    private function sourcebansManifest(): ModuleManifest
    {
        foreach (app(ModuleManager::class)->overview() as $row) {
            if ($row['manifest']->id === 'gaming.sourcebans') {
                return $row['manifest'];
            }
        }
        $this->fail('SourceBans module manifest not found.');
    }
}
