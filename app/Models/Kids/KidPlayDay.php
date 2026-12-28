<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Thời gian chơi game của bé trong một ngày (K13).
 *
 * @property string $kid_profile_id
 * @property CarbonImmutable $played_on
 * @property int $seconds
 * @property CarbonImmutable|null $last_ping_at
 */
#[Fillable(['played_on', 'seconds', 'last_ping_at'])]
class KidPlayDay extends KidModel
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'seconds' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'played_on' => 'immutable_date',
            'seconds' => 'integer',
            'last_ping_at' => 'immutable_datetime',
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
