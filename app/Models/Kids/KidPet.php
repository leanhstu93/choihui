<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Thú nuôi của con, mỗi bé một bạn (document/11-goc-cua-con.md mục 11).
 *
 * @property string $kid_profile_id
 * @property string $species
 * @property string $name
 * @property int $meals
 * @property CarbonImmutable $adopted_at
 */
#[Fillable(['species', 'name', 'meals', 'adopted_at'])]
class KidPet extends KidModel
{
    public const array SPECIES = ['meo' => '🐱', 'cho' => '🐶', 'tho' => '🐰', 'ga' => '🐥', 'rong' => '🐲', 'khung_long' => '🦕'];

    /** Tên chọn sẵn, để con không phải gõ bàn phím. */
    public const array NAMES = ['Bông', 'Mít', 'Kẹo', 'Sữa', 'Na', 'Đậu', 'Mochi', 'Bánh Bao', 'Sao', 'Mây', 'Cốm', 'Tí Nị'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meals' => 'integer',
            'adopted_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    public function emoji(): string
    {
        return $this->meals === 0 ? '🥚' : self::SPECIES[$this->species] ?? '🐱';
    }
}
