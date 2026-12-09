<?php

namespace Tests\Feature\Characterization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Characterization test: every parameterless GET route must respond without a
 * server error for a guest, a member and an administrator. It records current
 * behaviour so the modular refactor can be checked against it.
 */
class RouteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Routes that depend on live third-party services or stream files. */
    private const SKIP_PREFIXES = [
        'auth/steam',          // redirects to Steam OpenID
        'api/link-preview',    // fetches arbitrary remote URLs
        'sanctum/',
        '_ignition',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // No real outbound HTTP during the smoke run.
        Http::fake();
        config(['plan.enabled' => false]);
    }

    public function test_guest_routes_do_not_error(): void
    {
        $this->assertNoServerErrors(null);
    }

    public function test_member_routes_do_not_error(): void
    {
        $this->assertNoServerErrors(User::where('email', 'member@example.com')->firstOrFail());
    }

    public function test_admin_routes_do_not_error(): void
    {
        $this->assertNoServerErrors(User::where('email', 'admin@example.com')->firstOrFail());
    }

    private function assertNoServerErrors(?User $user): void
    {
        $failures = [];
        $checked = 0;

        foreach ($this->parameterlessGetRoutes() as $uri) {
            if ($user) {
                $this->actingAs($user);
            } else {
                $this->app['auth']->forgetGuards();
            }

            try {
                $response = $this->get('/' . ltrim($uri, '/'));
                $status = $response->getStatusCode();
                if ($status >= 500) {
                    $exception = $response->exception ? (class_basename($response->exception) . ': ' . Str::limit($response->exception->getMessage(), 160)) : '';
                    $failures[] = "{$status} /{$uri} {$exception}";
                }
            } catch (\Throwable $e) {
                $failures[] = 'EXC /' . $uri . ' ' . class_basename($e) . ': ' . Str::limit($e->getMessage(), 160);
            }
            $checked++;
        }

        $this->assertGreaterThan(50, $checked, 'Route discovery found too few routes.');
        $this->assertSame([], $failures, ($user ? $user->email : 'guest') . " - server errors:\n" . implode("\n", $failures));
    }

    /** @return list<string> */
    private function parameterlessGetRoutes(): array
    {
        return collect($this->app['router']->getRoutes()->getRoutes())
            ->filter(fn (Route $r) => in_array('GET', $r->methods(), true))
            ->reject(fn (Route $r) => str_contains($r->uri(), '{'))
            ->reject(fn (Route $r) => Str::startsWith($r->uri(), self::SKIP_PREFIXES))
            ->map(fn (Route $r) => $r->uri())
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
