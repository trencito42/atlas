<?php

namespace App\Services;

use App\Models\User;

class XpMultiplierService
{
    public static function effective(User $user): float
    {
        $supporter = $user->xpMultiplier();
        $weekend = self::weekendMultiplier();

        return round($supporter * $weekend, 2);
    }

    public static function weekendMultiplier(): float
    {
        $cfg = (float) config('xp.weekend_global_xp_multiplier', 1.0);
        if ($cfg <= 1) {
            return 1.0;
        }
        $dow = now()->dayOfWeekIso; // 6 = Sat, 7 = Sun
        if (in_array($dow, [6, 7], true)) {
            return $cfg;
        }

        return 1.0;
    }
}
