<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Domain\Kids\TestQuestion;
use App\Enums\Kids\KidTestSubject;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Một đề bố mẹ nhập (document/11-goc-cua-con.md mục 13).
 *
 * @phpstan-import-type Row from TestQuestion
 *
 * @property string $kid_profile_id
 * @property string $title
 * @property KidTestSubject $subject
 * @property list<Row> $questions
 */
#[Fillable(['title', 'subject', 'questions'])]
class KidTest extends KidModel
{
    public const int MAX_PER_KID = 50;

    public const int MAX_QUESTIONS = 50;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['subject' => KidTestSubject::class, 'questions' => 'array'];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    /**
     * @return HasMany<KidTestAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(KidTestAttempt::class);
    }

    /**
     * Các câu đã có đáp án, tức là con làm được.
     *
     * @return list<TestQuestion>
     */
    public function readyQuestions(): array
    {
        return array_values(array_filter(array_map(TestQuestion::fromArray(...), $this->questions), fn (TestQuestion $question): bool => $question->isReady()));
    }
}
