<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidSubject;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Một lượt luyện 10 câu (K7).
 *
 * @property string $kid_profile_id
 * @property KidSubject $subject
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $finished_on
 * @property int|null $first_try_correct
 * @property-read Collection<int, KidPracticeQuestion> $questions
 */
#[Fillable(['started_at', 'subject'])]
class KidPracticeSession extends KidModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject' => KidSubject::class,
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'finished_on' => 'immutable_date',
            'first_try_correct' => 'integer',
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
     * @return HasMany<KidPracticeQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(KidPracticeQuestion::class)->orderBy('position');
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }
}
