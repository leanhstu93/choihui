<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Domain\Kids\Question;
use App\Enums\Kids\KidRequestStatus;
use App\Models\Kids\KidPracticeQuestion;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidRewardRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Kết quả học của bé cho bố mẹ xem (document/11-goc-cua-con.md BE-02, BE-04).
 */
final class KidResults
{
    public const int DAYS = 30;

    /**
     * Tỉ lệ đúng lần đầu theo dạng trong 30 ngày.
     *
     * @return array<string, float>
     */
    public function accuracy(KidProfile $profile): array
    {
        return array_map(fn (array $row): float => $row['correct'] / $row['total'], $this->bySkill($profile));
    }

    /**
     * @return array<string, array{correct: int, total: int}>
     */
    public function bySkill(KidProfile $profile): array
    {
        $rows = $this->answered($profile)->toBase()->selectRaw('skill, SUM(first_correct) AS correct, COUNT(*) AS total')->groupBy('skill')->get();
        $result = [];

        foreach ($rows as $row) {
            $result[(string) $row->skill] = ['correct' => (int) $row->correct, 'total' => (int) $row->total];
        }

        return $result;
    }

    /**
     * Câu hay sai nhất trong 30 ngày.
     *
     * @return list<array{solution: string, wrong: int}>
     */
    public function mostMissed(KidProfile $profile, int $limit = 10): array
    {
        return $this->answered($profile)->toBase()->where('first_correct', false)
            ->selectRaw('fact_key, COUNT(*) AS wrong, MAX(created_at) AS latest')->groupBy('fact_key')
            ->orderByDesc('wrong')->orderByDesc('latest')->orderBy('fact_key')->limit($limit)->get()
            ->map(fn (object $row): array => ['solution' => Question::fromKey((string) $row->fact_key)->solution, 'wrong' => (int) $row->wrong])
            ->values()->all();
    }

    /**
     * @return Collection<int, KidPracticeSession>
     */
    public function recentSessions(KidProfile $profile, int $limit = 10): Collection
    {
        return $profile->practiceSessions()->whereNotNull('finished_at')->latest('finished_at')->limit($limit)->with('questions')->get();
    }

    /**
     * Bảy ngày gần nhất, cũ trước.
     *
     * @return list<array{date: CarbonImmutable, lessons: int}>
     */
    public function lastSevenDays(KidProfile $profile): array
    {
        $today = CarbonImmutable::today();
        $lessons = $profile->practiceSessions()->where('finished_on', '>=', $today->subDays(6)->toDateString())->get(['finished_on'])
            ->countBy(fn (KidPracticeSession $session): string => (string) $session->finished_on?->toDateString());

        return array_map(function (int $ago) use ($today, $lessons): array {
            $date = $today->subDays($ago);

            return ['date' => $date, 'lessons' => (int) ($lessons[$date->toDateString()] ?? 0)];
        }, range(6, 0));
    }

    /**
     * Số yêu cầu đổi quà đang chờ của cả nhà, cho huy hiệu trên tab "Con" (BE-08).
     */
    public function pendingRequestCount(): int
    {
        return KidRewardRequest::query()->where('status', KidRequestStatus::Cho)->count();
    }

    /**
     * @return Builder<KidPracticeQuestion>
     */
    private function answered(KidProfile $profile): Builder
    {
        return KidPracticeQuestion::query()->whereNotNull('first_correct')
            ->where('created_at', '>=', CarbonImmutable::today()->subDays(self::DAYS))
            ->whereIn('kid_practice_session_id', $profile->practiceSessions()->select('id'));
    }
}
