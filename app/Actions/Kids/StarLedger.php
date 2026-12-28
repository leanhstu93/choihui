<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidStarKind;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Nơi duy nhất ghi sổ cái sao (document/11-goc-cua-con.md K11): khóa hồ sơ bé, chống trùng bằng
 * source_key, không để số dư âm.
 */
final class StarLedger
{
    /**
     * Khóa dòng hồ sơ để mọi thao tác về sao, lượt luyện và giờ chơi của một bé chạy lần lượt.
     * Phải là câu truy vấn đầu tiên trong transaction: đọc gì trước đó thì MySQL giữ nguyên ảnh dữ
     * liệu cũ, chờ khóa xong vẫn thấy số cũ. Vì vậy nhận id, không cần nạp hồ sơ trước.
     */
    public static function lock(string $profileId): KidProfile
    {
        return KidProfile::query()->lockForUpdate()->findOrFail($profileId);
    }

    /**
     * @return bool false khi khoản này đã được ghi trước đó
     */
    public function record(KidProfile $profile, int $amount, KidStarKind $kind, string $sourceKey, CarbonImmutable $on, ?string $note = null): bool
    {
        return DB::transaction(function () use ($profile, $amount, $kind, $sourceKey, $on, $note): bool {
            self::lock($profile->id);

            if ($profile->starEntries()->where('source_key', $sourceKey)->exists()) {
                return false;
            }

            $missing = -($profile->starBalance() + $amount);

            if ($amount < 0 && $missing > 0) {
                throw new KidsActionException("Còn thiếu {$missing} sao nữa.");
            }

            $profile->starEntries()->create(['amount' => $amount, 'kind' => $kind, 'source_key' => $sourceKey, 'entry_on' => $on, 'note' => $note]);

            return true;
        });
    }
}
