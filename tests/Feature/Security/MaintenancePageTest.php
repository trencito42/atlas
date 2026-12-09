<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * `php artisan down --render` renders the 503 page once, during the admin's request,
 * and serves that HTML to everyone. It previously embedded the bypass secret (and the
 * admin's controls), letting any visitor skip maintenance mode.
 */
class MaintenancePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_prerendered_maintenance_page_contains_no_secret_or_admin_data(): void
    {
        $secret = 'bypass-secret-'.bin2hex(random_bytes(8));
        Cache::put('maintenance_secret', $secret, 60);
        Cache::put('maintenance_data', ['message' => 'Upgrading', 'started_by' => 'Admin', 'started_at' => now()->toISOString(), 'expected_end' => now()->addMinutes(30)->toISOString()], 60);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($admin)->get('/'); // start a session as the admin, as when they enable maintenance

        $html = view('errors.503')->render();

        $this->assertStringNotContainsString($secret, $html);
        $this->assertStringNotContainsString('maintenance-secret', $html);
        $this->assertStringNotContainsString($admin->email, $html);
        $this->assertStringNotContainsString('Emergency', $html);
        $this->assertStringContainsString('Upgrading', $html);
    }
}
