<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidSkill;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một câu bé từng làm sai, đang chờ ôn lại (K9).
 *
 * @property string $kid_profile_id
 * @property KidSkill $skill
 * @property string $fact_key
 * @property int $stage
 * @property CarbonImmutable $due_on
 */
#[Fillable(['skill', 'fact_key', 'stage', 'due_on'])]
class KidReviewItem extends KidModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skill' => KidSkill::class,
            'stage' => 'integer',
            'due_on' => 'immutable_date',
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
