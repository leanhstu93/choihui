<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\SampleTests;
use App\Domain\Kids\TestPaste;
use App\Domain\Kids\TestQuestion;
use App\Enums\Kids\KidTestSubject;
use App\Enums\Kids\KidTestType;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTest;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Bố mẹ soạn đề: tạo, thêm câu, dán cả đề, sửa đáp án, xóa câu (document/11-goc-cua-con.md mục 13).
 *
 * @phpstan-import-type Row from TestQuestion
 */
final class SaveKidTest
{
    /**
     * @param  list<TestQuestion>  $questions
     */
    public function create(KidProfile $profile, string $title, KidTestSubject $subject, array $questions = []): KidTest
    {
        return DB::transaction(function () use ($profile, $title, $subject, $questions): KidTest {
            StarLedger::lock($profile->id);

            if ($profile->tests()->count() >= KidTest::MAX_PER_KID) {
                throw new KidsActionException('Mỗi bé có tối đa '.KidTest::MAX_PER_KID.' đề. Bạn xóa bớt đề cũ nhé.');
            }

            return $profile->tests()->create(['title' => $title, 'subject' => $subject, 'questions' => self::rows($questions)]);
        });
    }

    public function createSample(KidProfile $profile, string $key): KidTest
    {
        $sample = SampleTests::all()[$key] ?? throw new KidsActionException('Không có đề mẫu này.');

        return $this->create($profile, $sample['title'], $sample['subject'], SampleTests::questions($key));
    }

    /**
     * Thêm câu mới, hoặc thay câu có cùng mã.
     *
     * @param  array<mixed>  $input
     *
     * @throws KidsActionException kèm lời giải thích khi câu chưa hợp lệ
     */
    public function putQuestion(KidTest $test, array $input): void
    {
        try {
            $question = TestQuestion::fromArray($input);
        } catch (InvalidArgumentException $exception) {
            throw new KidsActionException($exception->getMessage(), previous: $exception);
        }

        $this->change($test, function (array $rows) use ($question): array {
            $index = array_search($question->id, array_column($rows, 'id'), true);
            $rows[$index === false ? count($rows) : $index] = $question->toArray();

            return $rows;
        });
    }

    /**
     * @return array{added: int, skipped: list<string>}
     */
    public function paste(KidTest $test, string $text): array
    {
        ['questions' => $questions, 'skipped' => $skipped] = TestPaste::parse($text);
        $this->change($test, fn (array $rows): array => [...$rows, ...self::rows($questions)]);

        return ['added' => count($questions), 'skipped' => $skipped];
    }

    public function setAnswer(KidTest $test, string $questionId, int $option): void
    {
        $this->change($test, fn (array $rows): array => array_map(
            fn (array $row): array => $row['id'] === $questionId && KidTestType::from($row['type'])->isChoice() && isset($row['options'][$option]) ? ['answer' => $row['options'][$option]] + $row : $row,
            $rows,
        ));
    }

    public function removeQuestion(KidTest $test, string $questionId): void
    {
        $this->change($test, fn (array $rows): array => array_filter($rows, fn (array $row): bool => $row['id'] !== $questionId));
    }

    /**
     * @param  callable(list<Row>): array<int, Row>  $change
     */
    private function change(KidTest $test, callable $change): void
    {
        DB::transaction(function () use ($test, $change): void {
            $locked = KidTest::query()->lockForUpdate()->findOrFail($test->id);
            $rows = array_values($change($locked->questions));

            if (count($rows) > KidTest::MAX_QUESTIONS) {
                throw new KidsActionException('Mỗi đề có tối đa '.KidTest::MAX_QUESTIONS.' câu. Bạn chia thành hai đề nhé.');
            }

            $locked->forceFill(['questions' => $rows])->save();
        });
    }

    /**
     * @param  list<TestQuestion>  $questions
     * @return list<Row>
     */
    private static function rows(array $questions): array
    {
        return array_map(fn (TestQuestion $question): array => $question->toArray(), $questions);
    }
}
