<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\LessonPlanner;
use App\Enums\Kids\KidSubject;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReviewItem;
use App\Queries\Kids\KidResults;
use Illuminate\Support\Facades\DB;
use Random\Randomizer;

/**
 * Mở lượt luyện: làm tiếp lượt dở trong ngày, nếu không có thì soạn lượt mới (K7, mục 4).
 */
final class StartPractice
{
    public function __construct(private readonly KidResults $results) {}

    public function handle(KidProfile $profile, KidSubject $subject = KidSubject::Toan): KidPracticeSession
    {
        return DB::transaction(function () use ($profile, $subject): KidPracticeSession {
            StarLedger::lock($profile->id);
            $now = now()->toImmutable();

            $unfinished = $profile->practiceSessions()->where('subject', $subject)->whereNull('finished_at')->where('started_at', '>=', $now->startOfDay())->latest('started_at')->first();

            if ($unfinished !== null) {
                return $unfinished;
            }

            $enabled = $profile->enabledSkills($subject);

            if ($enabled === []) {
                throw new KidsActionException("Chưa bật dạng bài nào của môn {$subject->label()}.");
            }

            $due = $profile->reviewItems()->where('due_on', '<=', $now->toDateString())->whereIn('skill', $enabled)
                ->orderBy('due_on')->orderBy('id')->limit(LessonPlanner::MAX_REVIEWS)->get()
                ->map(fn (KidReviewItem $item): array => ['skill' => $item->skill, 'key' => $item->fact_key])->values()->all();

            $session = $profile->practiceSessions()->create(['started_at' => $now, 'subject' => $subject]);

            foreach ((new LessonPlanner(new Randomizer))->plan($due, $enabled, $this->results->accuracy($profile)) as $index => $item) {
                $session->questions()->create(['position' => $index + 1, 'skill' => $item['skill'], 'fact_key' => $item['key'], 'is_review' => $item['review']]);
            }

            return $session;
        });
    }
}
