<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReward;

/**
 * Thêm hoặc sửa phần thưởng (BE-05). Yêu cầu đã gửi giữ nguyên tên và giá cũ.
 */
final class SaveKidReward
{
    /**
     * @param  array{title: string, icon: string, cost: int}  $data
     */
    public function handle(KidProfile $profile, ?KidReward $reward, array $data): KidReward
    {
        if ($reward === null) {
            return $profile->rewards()->create($data);
        }

        $reward->update($data);

        return $reward;
    }
}
