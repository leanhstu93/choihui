<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidSkill;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use Illuminate\Support\Facades\DB;

/**
 * Thêm hoặc sửa hồ sơ bé (document/11-goc-cua-con.md BE-01). Hồ sơ mới bật sẵn D1 và D2.
 */
final class SaveKidProfile
{
    /**
     * @param  array{nickname: string, grade: int, avatar: string, play_minutes_per_day: int}  $data
     */
    public function handle(?KidProfile $profile, array $data): KidProfile
    {
        return DB::transaction(function () use ($profile, $data): KidProfile {
            if ($profile !== null) {
                $profile->update($data);

                return $profile;
            }

            if (KidProfile::query()->lockForUpdate()->count() >= KidProfile::MAX_PER_USER) {
                throw new KidsActionException('Mỗi tài khoản có tối đa '.KidProfile::MAX_PER_USER.' hồ sơ bé.');
            }

            $profile = KidProfile::create($data);

            foreach (KidSkill::defaults() as $skill) {
                $profile->skills()->create(['skill' => $skill, 'enabled' => true]);
            }

            return $profile;
        });
    }
}
