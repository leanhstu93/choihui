<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Exceptions\KidsActionException;
use App\Models\Kids\KidPet;
use App\Models\Kids\KidProfile;
use Illuminate\Support\Facades\DB;

/**
 * Nhận nuôi và cho thú ăn (document/11-goc-cua-con.md mục 11). Mỗi bài học xong kể từ ngày nhận nuôi là một bữa ăn;
 * thú không dùng sao, để con dành sao đổi quà.
 */
final class CareForPet
{
    public function adopt(KidProfile $profile, string $species, string $name): KidPet
    {
        if (! isset(KidPet::SPECIES[$species]) || ! in_array($name, KidPet::NAMES, true)) {
            throw new KidsActionException('Con chọn lại bạn thú và tên nhé.');
        }

        return DB::transaction(function () use ($profile, $species, $name): KidPet {
            StarLedger::lock($profile->id);

            // Bài học từ đầu ngày cũng được tính, để con cho ăn ngay hôm nhận nuôi.
            return $profile->pet()->first() ?? $profile->pet()->create(['species' => $species, 'name' => $name, 'meals' => 0, 'adopted_at' => now()->startOfDay()]);
        });
    }

    public function feed(KidProfile $profile): KidPet
    {
        return DB::transaction(function () use ($profile): KidPet {
            StarLedger::lock($profile->id);
            /** @var KidPet $pet */
            $pet = $profile->pet()->firstOrFail();

            if ($this->food($profile, $pet) <= 0) {
                throw new KidsActionException('Hết đồ ăn rồi. Con học xong 1 bài là có thêm nhé!');
            }

            $pet->forceFill(['meals' => $pet->meals + 1])->save();

            return $pet;
        });
    }

    public function food(KidProfile $profile, KidPet $pet): int
    {
        return max(0, $profile->practiceSessions()->where('finished_at', '>=', $pet->adopted_at)->count() - $pet->meals);
    }
}
