<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Domain\Kids\TestQuestion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một lần con làm đề. Giữ bản chép câu hỏi đã xáo, nên bố mẹ sửa đề sau đó không làm sai kết quả cũ.
 *
 * @phpstan-import-type Row from TestQuestion
 *
 * @property string $kid_profile_id
 * @property string $kid_test_id
 * @property bool $only_missed
 * @property list<Row> $questions
 * @property list<string> $answers Câu trả lời theo thứ tự câu hỏi, mỗi câu một lần
 * @property int|null $correct
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property-read KidTest $test
 */
#[Fillable(['kid_test_id', 'only_missed', 'questions', 'answers', 'correct', 'started_at', 'finished_at'])]
class KidTestAttempt extends KidModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'only_missed' => 'boolean',
            'questions' => 'array',
            'answers' => 'array',
            'correct' => 'integer',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<KidTest, $this>
     */
    public function test(): BelongsTo
    {
        return $this->belongsTo(KidTest::class, 'kid_test_id');
    }

    /**
     * Các câu chưa đúng hẳn kèm câu trả lời của con.
     *
     * @return list<array{question: TestQuestion, answer: string}>
     */
    public function missed(): array
    {
        $missed = [];

        foreach ($this->answers as $index => $answer) {
            $question = TestQuestion::fromArray($this->questions[$index]);

            if (! $question->isCorrect($answer)) {
                $missed[] = ['question' => $question, 'answer' => $answer];
            }
        }

        return $missed;
    }

    /**
     * Phần làm đúng, từ 0 đến 1; câu nối đúng một nửa thì được nửa câu.
     */
    public function share(): float
    {
        $scores = array_map(fn (string $answer, int $index): float => TestQuestion::fromArray($this->questions[$index])->score($answer), $this->answers, array_keys($this->answers));

        return round(array_sum($scores) / max(1, count($this->questions)), 6);
    }

    /**
     * Điểm trên thang 10 như ở lớp, ví dụ "8,5".
     */
    public function mark(): string
    {
        return rtrim(rtrim(number_format($this->share() * 10, 1, ',', ''), '0'), ',');
    }
}
