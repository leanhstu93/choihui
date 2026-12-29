<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Domain\Kids\Question;
use App\Enums\Kids\KidSkill;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một câu trong lượt luyện. Đề và đáp án dựng lại từ fact_key.
 *
 * @property string $kid_practice_session_id
 * @property int $position
 * @property KidSkill $skill
 * @property string $fact_key
 * @property bool $is_review
 * @property string|null $first_answer
 * @property string|null $second_answer
 * @property bool|null $first_correct
 * @property CarbonImmutable|null $answered_at
 * @property-read KidPracticeSession $practiceSession
 */
#[Fillable(['position', 'skill', 'fact_key', 'is_review'])]
class KidPracticeQuestion extends KidModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'skill' => KidSkill::class,
            'is_review' => 'boolean',
            'first_correct' => 'boolean',
            'answered_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<KidPracticeSession, $this>
     */
    public function practiceSession(): BelongsTo
    {
        return $this->belongsTo(KidPracticeSession::class, 'kid_practice_session_id');
    }

    public function question(): Question
    {
        return Question::fromKey($this->fact_key, crc32($this->id));
    }
}
