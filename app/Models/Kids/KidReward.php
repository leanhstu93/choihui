<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Carbon\CarbonImmutable;
use Database\Factories\Kids\KidRewardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Phần thưởng bố mẹ đặt (K12).
 *
 * @property string $kid_profile_id
 * @property string $title
 * @property string $icon
 * @property int $cost
 * @property CarbonImmutable|null $hidden_at
 */
#[Fillable(['title', 'icon', 'cost'])]
class KidReward extends KidModel
{
    /** @use HasFactory<KidRewardFactory> */
    use HasFactory;

    public const array ICONS = ['tivi' => '📺', 'mon_an' => '🍜', 'cong_vien' => '🎡', 'kem' => '🍦', 'sach' => '📚', 'do_choi' => '🧸', 'boi' => '🏊', 'phim' => '🍿', 'xe_dap' => '🚲', 'qua' => '🎁'];

    /** Gợi ý bấm là thêm: tên, biểu tượng, giá sao. */
    public const array SUGGESTIONS = [['Xem TV 20 phút', 'tivi', 30], ['Chọn món tối', 'mon_an', 40], ['Đi công viên', 'cong_vien', 80]];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'hidden_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    public function iconEmoji(): string
    {
        return self::ICONS[$this->icon] ?? '🎁';
    }
}
