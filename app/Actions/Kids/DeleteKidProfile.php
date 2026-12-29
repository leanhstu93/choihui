<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Exceptions\KidsActionException;
use App\Models\Kids\KidHomeworkPhoto;
use App\Models\Kids\KidProfile;
use Illuminate\Support\Facades\Storage;

/**
 * Xóa hồ sơ bé cùng toàn bộ kết quả, sao và quà (cascade); phải gõ lại tên (K16).
 */
final class DeleteKidProfile
{
    public function handle(KidProfile $profile, string $typedName): void
    {
        if (mb_strtolower(trim($typedName)) !== mb_strtolower($profile->nickname)) {
            throw new KidsActionException('Tên gõ lại chưa khớp nên chưa xóa gì.');
        }

        $paths = KidHomeworkPhoto::query()->whereIn('kid_homework_id', $profile->homework()->select('id'))->pluck('path')->all();
        $profile->delete();
        Storage::disk(KidHomeworkPhoto::DISK)->delete($paths);
    }
}
