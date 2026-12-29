<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Models\Kids\KidBook;
use App\Models\Kids\KidDrawing;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidPlayDay;
use App\Models\Kids\KidPracticeQuestion;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReviewItem;
use App\Models\Kids\KidReward;
use App\Models\Kids\KidRewardRequest;
use App\Models\Kids\KidSkillSetting;
use App\Models\Kids\KidStarEntry;
use App\Models\Kids\KidTeacherNote;
use App\Models\Kids\KidTest;
use App\Models\Kids\KidTestAttempt;
use App\Models\Kids\KidTimetableDay;
use App\Models\User;

/**
 * Phần "kids" trong file sao lưu (document/11-goc-cua-con.md K16). Khôi phục bằng
 * Actions\Kids\RestoreKids. Lượt đang làm dở không sao lưu vì chỉ làm tiếp được trong ngày; câu hỏi
 * viết gọn thành [dạng, mã câu, câu ôn, trả lời 1, trả lời 2] để file không phình theo năm tháng.
 */
final class KidsBackup
{
    /**
     * @return list<array<string, mixed>>
     */
    public function export(User $user): array
    {
        $unscoped = fn ($query) => $query->withoutGlobalScope(KidProfile::OWNER_SCOPE);

        return KidProfile::query()
            ->withoutGlobalScope(KidProfile::OWNER_SCOPE)
            ->where('user_id', $user->id)
            ->with([
                'skills' => $unscoped, 'reviewItems' => $unscoped, 'starEntries' => $unscoped, 'playDays' => $unscoped, 'rewards' => $unscoped, 'rewardRequests' => $unscoped, 'timetableDays' => $unscoped, 'homework' => $unscoped, 'teacherNotes' => $unscoped, 'pet' => $unscoped, 'books' => $unscoped, 'drawings' => $unscoped, 'tests' => $unscoped,
                'tests.attempts' => fn ($query) => $query->withoutGlobalScope(KidProfile::OWNER_SCOPE)->whereNotNull('finished_at')->orderBy('finished_at')->orderBy('id'),
                'practiceSessions' => fn ($query) => $query->withoutGlobalScope(KidProfile::OWNER_SCOPE)->whereNotNull('finished_at')->orderBy('finished_at')->orderBy('id'),
                'practiceSessions.questions' => $unscoped,
            ])
            ->orderBy('created_at')->orderBy('id')->get()
            ->map(fn (KidProfile $kid): array => [
                'nickname' => $kid->nickname,
                'grade' => $kid->grade,
                'avatar' => $kid->avatar,
                'play_minutes_per_day' => $kid->play_minutes_per_day,
                'evening_reminder' => $kid->evening_reminder,
                'weekly_report' => $kid->weekly_report,
                'school_break_until' => $kid->school_break_until?->toDateString(),
                'timetable' => $kid->timetableDays->sortBy('weekday')->map(fn (KidTimetableDay $row): array => ['weekday' => $row->weekday, 'morning' => $row->morning, 'afternoon' => $row->afternoon, 'bring' => $row->bring])->values()->all(),
                'homework' => $kid->homework->sortBy('id')->map(fn (KidHomework $row): array => ['title' => $row->title, 'due_on' => $row->due_on->toDateString(), 'done_at' => $row->done_at?->format('Y-m-d H:i:s'), 'review' => $row->review?->value, 'review_note' => $row->review_note])->values()->all(),
                'teacher_notes' => $kid->teacherNotes->sortBy('id')->map(fn (KidTeacherNote $row): array => ['noted_on' => $row->noted_on->toDateString(), 'kind' => $row->kind->value, 'content' => $row->content])->values()->all(),
                'pet' => $kid->pet === null ? null : ['species' => $kid->pet->species, 'name' => $kid->pet->name, 'meals' => $kid->pet->meals, 'adopted_at' => $kid->pet->adopted_at->format('Y-m-d H:i:s')],
                'books' => $kid->books->sortBy('id')->map(fn (KidBook $row): array => ['title' => $row->title, 'story_key' => $row->story_key, 'read_on' => $row->read_on?->toDateString(), 'feeling' => $row->feeling])->values()->all(),
                'drawings' => $kid->drawings->sortBy('id')->map(fn (KidDrawing $row): array => ['client_key' => $row->client_key, 'drawn_on' => $row->drawn_on->toDateString(), 'mood' => $row->mood, 'strokes' => $row->strokes])->values()->all(),
                'tests' => $kid->tests->sortBy('id')->map(fn (KidTest $test): array => [
                    'title' => $test->title, 'subject' => $test->subject->value, 'questions' => $test->questions,
                    'attempts' => $test->attempts->map(fn (KidTestAttempt $row): array => ['only_missed' => $row->only_missed, 'questions' => $row->questions, 'answers' => $row->answers, 'started_at' => $row->started_at->format('Y-m-d H:i:s'), 'finished_at' => $row->finished_at?->format('Y-m-d H:i:s')])->values()->all(),
                ])->values()->all(),
                'skills' => $kid->skills->sortBy('id')->map(fn (KidSkillSetting $row): array => ['skill' => $row->skill->value, 'enabled' => $row->enabled])->values()->all(),
                'sessions' => $kid->practiceSessions->map(fn (KidPracticeSession $session): array => [
                    'started_at' => $session->started_at->format('Y-m-d H:i:s'),
                    'finished_at' => $session->finished_at?->format('Y-m-d H:i:s'),
                    'questions' => $session->questions->map(fn (KidPracticeQuestion $row): array => [$row->skill->value, $row->fact_key, $row->is_review ? 1 : 0, (string) $row->first_answer, $row->second_answer])->values()->all(),
                ])->values()->all(),
                'reviews' => $kid->reviewItems->sortBy('id')->map(fn (KidReviewItem $row): array => ['skill' => $row->skill->value, 'fact_key' => $row->fact_key, 'stage' => $row->stage, 'due_on' => $row->due_on->toDateString()])->values()->all(),
                'stars' => $kid->starEntries->sortBy('id')->map(fn (KidStarEntry $row): array => ['amount' => $row->amount, 'kind' => $row->kind->value, 'source_key' => $row->source_key, 'note' => $row->note, 'entry_on' => $row->entry_on->toDateString()])->values()->all(),
                'rewards' => $kid->rewards->sortBy('id')->map(fn (KidReward $row): array => ['title' => $row->title, 'icon' => $row->icon, 'cost' => $row->cost, 'hidden' => $row->hidden_at !== null])->values()->all(),
                'requests' => $kid->rewardRequests->sortBy('id')->map(fn (KidRewardRequest $row): array => ['title' => $row->title, 'cost' => $row->cost, 'status' => $row->status->value, 'created_at' => $row->created_at->format('Y-m-d H:i:s'), 'decided_at' => $row->decided_at?->format('Y-m-d H:i:s')])->values()->all(),
                'play_days' => $kid->playDays->sortBy('played_on')->map(fn (KidPlayDay $row): array => ['played_on' => $row->played_on->toDateString(), 'seconds' => $row->seconds])->values()->all(),
            ])->values()->all();
    }
}
