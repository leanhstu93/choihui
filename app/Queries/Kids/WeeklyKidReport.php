<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Domain\Kids\Question;
use App\Enums\Kids\KidSkill;
use App\Models\Kids\KidBook;
use App\Models\Kids\KidDrawing;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidPracticeQuestion;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidStarEntry;
use App\Models\Kids\KidTeacherNote;
use App\Models\Kids\KidTestAttempt;
use Carbon\CarbonImmutable;

/**
 * Báo cáo một tuần, thứ 2 tới chủ nhật (document/11-goc-cua-con.md mục 10). Chạy nền không có ai đăng
 * nhập nên lọc theo hồ sơ và bỏ global scope.
 *
 * @phpstan-type Report array{kid: KidProfile, days: int, lessons: int, stars: int, skills: list<array{label: string, percent: int, total: int}>, missed: list<string>, homeworkDone: int, homeworkLate: int, books: list<string>, drawings: int, tests: list<string>, notes: list<KidTeacherNote>}
 */
final class WeeklyKidReport
{
    /**
     * @return Report|null null khi cả tuần không có gì để kể
     */
    public function for(KidProfile $profile, CarbonImmutable $day): ?array
    {
        $monday = $day->startOfWeek(CarbonImmutable::MONDAY);
        $week = [$monday->toDateString(), $monday->addDays(6)->toDateString()];
        $scope = KidProfile::OWNER_SCOPE;

        $sessions = KidPracticeSession::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->whereBetween('finished_on', $week)->get();
        $notes = KidTeacherNote::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->whereBetween('noted_on', $week)->orderBy('noted_on')->get();
        $homeworkDone = KidHomework::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->where('done_at', '>=', $monday)->where('done_at', '<', $monday->addDays(7))->count();

        $books = KidBook::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->whereBetween('read_on', $week)->orderBy('read_on')->get();
        $drawings = KidDrawing::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->whereBetween('drawn_on', $week)->count();

        $tests = KidTestAttempt::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->where('only_missed', false)->where('finished_at', '>=', $monday)->where('finished_at', '<', $monday->addDays(7))
            ->with(['test' => fn ($query) => $query->withoutGlobalScope($scope)])->orderBy('finished_at')->get();

        if ($tests->isEmpty() && $sessions->isEmpty() && $notes->isEmpty() && $homeworkDone === 0 && $books->isEmpty() && $drawings === 0) {
            return null;
        }

        $questions = KidPracticeQuestion::query()->withoutGlobalScope($scope)->whereIn('kid_practice_session_id', $sessions->pluck('id'))->get();
        $skills = [];

        foreach ($questions->groupBy(fn (KidPracticeQuestion $row): string => $row->skill->value) as $skill => $rows) {
            $skills[] = ['label' => KidSkill::from((string) $skill)->label(), 'percent' => (int) round($rows->where('first_correct', true)->count() / $rows->count() * 100), 'total' => $rows->count()];
        }

        usort($skills, fn (array $a, array $b): int => $a['percent'] <=> $b['percent']);

        return [
            'kid' => $profile,
            'days' => $sessions->countBy(fn (KidPracticeSession $session): string => (string) $session->finished_on?->toDateString())->count(),
            'lessons' => $sessions->count(),
            'stars' => (int) KidStarEntry::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->whereBetween('entry_on', $week)->whereIn('kind', ['luyen_tap', 'thuong_tuan', 'tang'])->sum('amount'),
            'skills' => $skills,
            'missed' => $questions->where('first_correct', false)->countBy('fact_key')->sortDesc()->keys()->take(5)->map(fn (string $key): string => Question::fromKey($key)->solution)->values()->all(),
            'homeworkDone' => $homeworkDone,
            'homeworkLate' => KidHomework::query()->withoutGlobalScope($scope)->where('kid_profile_id', $profile->id)->whereNull('done_at')->where('due_on', '<=', $day->toDateString())->count(),
            'books' => $books->map(fn (KidBook $book): string => $book->title)->values()->all(),
            'drawings' => $drawings,
            'tests' => $tests->map(fn (KidTestAttempt $attempt): string => "{$attempt->test->title}: {$attempt->mark()} điểm")->values()->all(),
            'notes' => $notes->values()->all(),
        ];
    }
}
