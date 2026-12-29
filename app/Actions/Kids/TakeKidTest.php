<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\StarRules;
use App\Domain\Kids\TestQuestion;
use App\Enums\Kids\KidStarKind;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTest;
use App\Models\Kids\KidTestAttempt;
use Illuminate\Support\Facades\DB;
use Random\Randomizer;

/**
 * Con làm đề (document/11-goc-cua-con.md mục 13): mỗi lần làm xáo lại câu và lựa chọn, trả lời một lần mỗi câu,
 * server chấm. Gửi lại cùng một câu thì nhận lại kết quả cũ.
 *
 * @phpstan-type TestResult array{correct: bool, score: float, answer: string, explain: string|null, finished: array{correct: int, total: int, mark: string, stars: int, balance: int}|null}
 */
final class TakeKidTest
{
    public function __construct(private readonly StarLedger $stars) {}

    /**
     * Làm tiếp bài dở trong ngày, hoặc bắt đầu bài mới.
     *
     * @param  bool  $onlyMissed  Chỉ các câu sai của lần làm gần nhất
     */
    public function start(KidTest $test, bool $onlyMissed): KidTestAttempt
    {
        return DB::transaction(function () use ($test, $onlyMissed): KidTestAttempt {
            $profile = StarLedger::lock($test->kid_profile_id);
            $open = $test->attempts()->whereNull('finished_at')->where('only_missed', $onlyMissed)->where('started_at', '>=', now()->startOfDay())->first();

            if ($open !== null) {
                return $open;
            }

            $questions = $test->readyQuestions();

            if ($onlyMissed) {
                $last = $test->attempts()->whereNotNull('finished_at')->latest('finished_at')->latest('id')->first();
                $missed = array_map(fn (array $row): string => $row['question']->id, $last?->missed() ?? []);
                $questions = array_filter($questions, fn (TestQuestion $question): bool => in_array($question->id, $missed, true));
            }

            if ($questions === []) {
                throw new KidsActionException($onlyMissed ? 'Con không còn câu sai nào.' : 'Đề này chưa có câu nào.');
            }

            $test->attempts()->whereNull('finished_at')->delete();
            $random = new Randomizer;

            return $profile->testAttempts()->create([
                'kid_test_id' => $test->id,
                'only_missed' => $onlyMissed,
                'questions' => array_map(fn (TestQuestion $question): array => $question->shuffled($random)->toArray(), $random->shuffleArray($questions)),
                'answers' => [],
                'started_at' => now(),
            ]);
        });
    }

    /**
     * @return TestResult
     */
    public function answer(KidTestAttempt $attempt, int $index, string $answer): array
    {
        return DB::transaction(function () use ($attempt, $index, $answer): array {
            $profile = StarLedger::lock($attempt->kid_profile_id);
            $attempt->refresh();
            $question = TestQuestion::fromArray($attempt->questions[$index] ?? throw new KidsActionException('Đề không có câu này.'));
            $answered = count($attempt->answers);

            if ($index > $answered) {
                throw new KidsActionException('Con làm câu trước đã nhé.');
            }

            if ($index === $answered) {
                if (! $question->canGrade($answer)) {
                    throw new KidsActionException($question->type->isChoice() ? 'Con chọn lại một đáp án nhé.' : 'Con làm cho đủ rồi bấm Xong nhé.');
                }

                $attempt->answers = [...$attempt->answers, $answer];

                if ($answered + 1 === count($attempt->questions)) {
                    $this->finish($profile, $attempt);
                }

                $attempt->save();
            }

            return [
                'correct' => $question->isCorrect($attempt->answers[$index]),
                'score' => $question->score($attempt->answers[$index]),
                'answer' => $question->answer,
                'explain' => $question->explain,
                'finished' => $attempt->finished_at === null ? null : $this->summary($profile, $attempt),
            ];
        });
    }

    /**
     * Sao quy về lượt 10 câu, chung mức tối đa trong ngày; mỗi đề mỗi ngày chỉ cho sao một lần, và luyện lại
     * câu sai không cho sao, để đề ngắn không thành chỗ kiếm sao.
     */
    private function finish(KidProfile $profile, KidTestAttempt $attempt): void
    {
        $today = now()->toImmutable()->startOfDay();
        $attempt->finished_at = now()->toImmutable();
        $attempt->correct = count($attempt->questions) - count($attempt->missed());

        if ($attempt->only_missed) {
            return;
        }

        $earnedToday = (int) $profile->starEntries()->where('kind', KidStarKind::LuyenTap)->whereDate('entry_on', $today)->sum('amount');
        $stars = StarRules::forLesson((int) floor($attempt->share() * 10), $earnedToday);

        if ($stars > 0) {
            $this->stars->record($profile, $stars, KidStarKind::LuyenTap, self::starKey($attempt), $today);
        }
    }

    /**
     * @return array{correct: int, total: int, mark: string, stars: int, balance: int}
     */
    private function summary(KidProfile $profile, KidTestAttempt $attempt): array
    {
        // Chỉ khoe sao ở đúng lần làm mang lại nó.
        $first = $profile->testAttempts()->where('kid_test_id', $attempt->kid_test_id)->where('only_missed', false)->whereDate('finished_at', $attempt->finished_at)->oldest('finished_at')->oldest('id')->value('id');

        return [
            'correct' => (int) $attempt->correct,
            'total' => count($attempt->questions),
            'mark' => $attempt->mark(),
            'stars' => $first === $attempt->id ? (int) $profile->starEntries()->where('source_key', self::starKey($attempt))->sum('amount') : 0,
            'balance' => $profile->starBalance(),
        ];
    }

    private static function starKey(KidTestAttempt $attempt): string
    {
        return "test:{$attempt->kid_test_id}:".$attempt->finished_at?->toDateString();
    }
}
