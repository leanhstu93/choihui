<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidSkill;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một dạng toán bật hay tắt cho bé (K8).
 *
 * @property string $kid_profile_id
 * @property KidSkill $skill
 * @property bool $enabled
 */
#[Fillable(['skill', 'enabled'])]
class KidSkillSetting extends KidModel
{
    protected $table = 'kid_skills';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skill' => KidSkill::class,
            'enabled' => 'boolean',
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
