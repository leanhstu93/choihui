<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\ReviewSchedule;
use App\Domain\Kids\StarRules;
use App\Enums\Kids\KidStarKind;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidPracticeQuestion;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Chấm một câu trả lời (document/11-goc-cua-con.md K7, K9, K10, K15). Trình duyệt gửi kèm số thứ tự
 * lần trả lời, nên gửi lại sau khi mất mạng không bị tính thành lần khác. Trả lời câu cuối thì
 * kết thúc lượt và cộng sao luôn.
 *
 * @phpstan-type AnswerResult array{status: 'correct'|'retry'|'reveal', hint: string|null, dots: string|null, solution: string|null, finished: array{stars: int, weekly: int, correct: int, balance: int}|null}
 */
final class AnswerQuestion
{
    public function __construct(private readonly StarLedger $stars) {}

    /**
     * @param  1|2  $attempt
     * @return AnswerResult
     */
    public function handle(KidPracticeSession $session, int $position, int $attempt, string $answer): array
    {
        return DB::transaction(function () use ($session, $position, $attempt, $answer): array {
            $profile = StarLedger::lock($session->kid_profile_id);
            $session->refresh();
            $question = $session->questions()->where('position', $position)->firstOrFail();
            $now = now()->toImmutable();

            if ($session->questions()->where('position', '<', $position)->whereNull('answered_at')->exists()) {
                throw new KidsActionException('Con làm câu trước đã nhé.');
            }

            if ($attempt === 1 && $question->first_correct === null) {
                $this->recordFirst($profile, $question, $answer, $now);
            } elseif ($attempt === 2 && $question->first_correct === false && $question->answered_at === null) {
                $question->second_answer = $answer;
                $question->answered_at = $now;
                $question->save();
            } elseif ($question->first_correct === null) {
                throw new KidsActionException('Câu này chưa có lần trả lời đầu.');
            }

            if (! $session->isFinished() && $session->questions()->whereNull('answered_at')->doesntExist()) {
                $this->finish($profile, $session, $now);
            }

            return $this->result($profile, $session, $question, $attempt);
        });
    }

    private function recordFirst(KidProfile $profile, KidPracticeQuestion $question, string $answer, CarbonImmutable $now): void
    {
        $correct = $question->question()->isCorrect($answer);
        $question->first_answer = $answer;
        $question->first_correct = $correct;
        $question->answered_at = $correct ? $now : null;
        $question->save();

        // Câu mới làm đúng thì không cần đưa vào danh sách ôn.
        if ($correct && ! $question->is_review) {
            return;
        }

        $item = $profile->reviewItems()->where('fact_key', $question->fact_key)->first();
        $next = ReviewSchedule::next($item !== null ? $item->stage : 0, $correct, $now);

        if ($next === null) {
            $item?->delete();

            return;
        }

        $profile->reviewItems()->updateOrCreate(
            ['fact_key' => $question->fact_key],
            ['skill' => $question->skill, 'stage' => $next['stage'], 'due_on' => CarbonImmutable::instance($next['dueOn'])],
        );
    }

    /**
     * Sao và ngày học tính vào ngày làm xong (mục 5).
     */
    private function finish(KidProfile $profile, KidPracticeSession $session, CarbonImmutable $now): void
    {
        $today = $now->startOfDay();
        $correct = $session->questions()->where('first_correct', true)->count();
        $session->forceFill(['finished_at' => $now, 'finished_on' => $today, 'first_try_correct' => $correct])->save();

        $earnedToday = (int) $profile->starEntries()->where('kind', KidStarKind::LuyenTap)->whereDate('entry_on', $today)->sum('amount');
        $stars = StarRules::forLesson($correct, $earnedToday);

        if ($stars > 0) {
            $this->stars->record($profile, $stars, KidStarKind::LuyenTap, "session:{$session->id}", $today);
        }

        $monday = $today->startOfWeek(CarbonImmutable::MONDAY);
        $days = $profile->practiceSessions()->whereBetween('finished_on', [$monday->toDateString(), $monday->addDays(6)->toDateString()])->distinct()->count('finished_on');

        if ($days >= StarRules::WEEKLY_DAYS) {
            $this->stars->record($profile, StarRules::WEEKLY_BONUS, KidStarKind::ThuongTuan, self::weekKey($monday), $today);
        }
    }

    /**
     * @return AnswerResult
     */
    private function result(KidProfile $profile, KidPracticeSession $session, KidPracticeQuestion $row, int $attempt): array
    {
        $question = $row->question();
        $correct = $attempt === 1 ? $row->first_correct === true : $question->isCorrect((string) $row->second_answer);
        $retry = ! $correct && $attempt === 1;

        return [
            'status' => $correct ? 'correct' : ($retry ? 'retry' : 'reveal'),
            'hint' => $retry ? $question->hint : null,
            'dots' => $retry ? $question->dots : null,
            'solution' => $retry ? null : $question->solution,
            'finished' => $session->isFinished() ? $this->summary($profile, $session) : null,
        ];
    }

    /**
     * @return array{stars: int, weekly: int, correct: int, balance: int}
     */
    private function summary(KidProfile $profile, KidPracticeSession $session): array
    {
        $finishedOn = $session->finished_on ?? now()->toImmutable();
        $weekKey = self::weekKey($finishedOn->startOfWeek(CarbonImmutable::MONDAY));

        return [
            'stars' => (int) $profile->starEntries()->where('source_key', "session:{$session->id}")->sum('amount'),
            // Chỉ khoe thưởng tuần ở đúng lượt mang lại nó.
            'weekly' => $profile->practiceSessions()->whereDate('finished_on', $finishedOn)->oldest('finished_at')->value('id') === $session->id
                ? (int) $profile->starEntries()->where('source_key', $weekKey)->whereDate('entry_on', $finishedOn)->sum('amount') : 0,
            'correct' => (int) $session->first_try_correct,
            'balance' => $profile->starBalance(),
        ];
    }

    private static function weekKey(CarbonImmutable $monday): string
    {
        return 'week:'.$monday->toDateString();
    }
}
