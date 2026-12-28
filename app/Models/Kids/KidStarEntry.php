<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidStarKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một dòng trong sổ cái sao: chỉ thêm, không sửa hay xóa (K11).
 *
 * @property string $kid_profile_id
 * @property int $amount
 * @property KidStarKind $kind
 * @property string $source_key
 * @property string|null $note
 * @property CarbonImmutable $entry_on
 * @property CarbonImmutable $created_at
 */
#[Fillable(['amount', 'kind', 'source_key', 'note', 'entry_on'])]
class KidStarEntry extends KidModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'kind' => KidStarKind::class,
            'entry_on' => 'immutable_date',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }
}
