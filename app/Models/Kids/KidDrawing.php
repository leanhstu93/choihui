<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một trang nhật ký vẽ (document/11-goc-cua-con.md mục 11).
 *
 * @property string $kid_profile_id
 * @property string $client_key
 * @property CarbonImmutable $drawn_on
 * @property string $mood
 * @property list<list<int|string>> $strokes
 */
#[Fillable(['client_key', 'drawn_on', 'mood', 'strokes'])]
class KidDrawing extends KidModel
{
    /** Đủ dùng mà file sao lưu vẫn tải lên lại được. */
    public const int MAX_PER_KID = 40;

    public const array MOODS = ['vui' => ['😀', 'Vui'], 'yeu' => ['🥰', 'Yêu thương'], 'buon_ngu' => ['😴', 'Buồn ngủ'], 'buon' => ['😢', 'Buồn'], 'gian' => ['😠', 'Giận']];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'drawn_on' => 'immutable_date',
            'strokes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    public function moodEmoji(): string
    {
        return self::MOODS[$this->mood][0] ?? '';
    }

    public function moodLabel(): string
    {
        return self::MOODS[$this->mood][1] ?? '';
    }
}
