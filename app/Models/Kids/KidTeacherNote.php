<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidNoteKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nhận xét của cô, bố mẹ ghi lại (document/11-goc-cua-con.md mục 10).
 *
 * @property string $kid_profile_id
 * @property CarbonImmutable $noted_on
 * @property KidNoteKind $kind
 * @property string $content
 */
#[Fillable(['noted_on', 'kind', 'content'])]
class KidTeacherNote extends KidModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'noted_on' => 'immutable_date',
            'kind' => KidNoteKind::class,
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
