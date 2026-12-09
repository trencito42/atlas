<?php

namespace Tests\Feature\Performance;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LastSeenTest extends TestCase
{
    use RefreshDatabase;

    private function writes(callable $fn): int
    {
        $count = 0;
        DB::listen(function ($q) use (&$count) {
            if (str_starts_with(strtolower($q->sql), 'update `users`') && str_contains($q->sql, 'last_seen')) {
                $count++;
            }
        });
        $fn();

        return $count;
    }

    public function test_last_seen_is_written_at_most_once_a_minute(): void
    {
        $member = User::where('email', 'member@example.com')->firstOrFail();
        $member->forceFill(['last_seen' => now()->subHour()])->saveQuietly();

        $writes = $this->writes(function () use ($member) {
            $this->actingAs($member->fresh())->get('/dashboard')->assertOk();
            $this->actingAs($member->fresh())->get('/dashboard')->assertOk();
            $this->actingAs($member->fresh())->get('/dashboard')->assertOk();
        });

        $this->assertSame(1, $writes);
        $this->assertTrue($member->fresh()->last_seen->gt(now()->subMinute()));
        $this->assertTrue($member->fresh()->is_online);
    }
}
