<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidRequestStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bé xin đổi quà; tên và giá chép lại lúc đổi (K12).
 *
 * @property string $kid_profile_id
 * @property string|null $kid_reward_id
 * @property string $title
 * @property int $cost
 * @property KidRequestStatus $status
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['kid_reward_id', 'title', 'cost'])]
class KidRewardRequest extends KidModel
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'cho',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost' => 'integer',
            'status' => KidRequestStatus::class,
            'decided_at' => 'immutable_datetime',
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
