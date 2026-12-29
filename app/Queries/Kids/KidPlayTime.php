<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Models\Kids\KidProfile;

/**
 * Giờ chơi hôm nay của bé (document/11-goc-cua-con.md K13).
 */
final class KidPlayTime
{
    public function status(KidProfile $profile): PlayStatus
    {
        $today = now()->toDateString();

        return new PlayStatus(
            $profile->practiceSessions()->whereDate('finished_on', $today)->exists()
                || $profile->testAttempts()->where('only_missed', false)->whereDate('finished_at', $today)->exists(),
            $profile->play_minutes_per_day * 60 - (int) $profile->playDays()->whereDate('played_on', $today)->sum('seconds'),
        );
    }
}
