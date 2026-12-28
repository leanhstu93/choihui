<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Models\Kids\KidReward;

/**
 * Ẩn hoặc hiện lại phần thưởng trong trang đổi quà của con (BE-05).
 */
final class ToggleKidReward
{
    public function handle(KidReward $reward): void
    {
        $reward->forceFill(['hidden_at' => $reward->hidden_at === null ? now() : null])->save();
    }
}
