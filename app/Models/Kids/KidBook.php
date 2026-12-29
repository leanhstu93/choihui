<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một cuốn trên tủ sách: sách giấy bố mẹ thêm, hoặc truyện trong app con đã đọc (document/11-goc-cua-con.md mục 11).
 *
 * @property string $kid_profile_id
 * @property string $title
 * @property string|null $story_key
 * @property CarbonImmutable|null $read_on
 * @property string|null $feeling
 */
#[Fillable(['title', 'story_key', 'read_on', 'feeling'])]
class KidBook extends KidModel
{
    public const int MAX_PER_KID = 300;

    public const array FEELINGS = ['rat_thich' => ['😍', 'Rất thích'], 'hay' => ['🙂', 'Cũng hay'], 'chua_thich' => ['😐', 'Chưa thích lắm']];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    public function feelingEmoji(): string
    {
        return self::FEELINGS[$this->feeling][0] ?? '';
    }
}
