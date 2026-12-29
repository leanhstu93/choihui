<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Thời khóa biểu một thứ trong tuần (document/11-goc-cua-con.md mục 10).
 *
 * @property string $kid_profile_id
 * @property int $weekday Thứ ISO 1–7
 * @property list<string> $morning
 * @property list<string> $afternoon
 * @property string|null $bring
 */
#[Fillable(['weekday', 'morning', 'afternoon', 'bring'])]
class KidTimetableDay extends KidModel
{
    public const int MAX_SUBJECTS = 8;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'morning' => 'array',
            'afternoon' => 'array',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    /**
     * Các môn trong ngày, mỗi môn một lần, để soạn cặp.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return array_values(array_unique([...$this->morning, ...$this->afternoon]));
    }

    public static function weekdayLabel(int $weekday): string
    {
        return $weekday === 7 ? 'Chủ nhật' : 'Thứ '.($weekday + 1);
    }
}
