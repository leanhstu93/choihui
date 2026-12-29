<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\DrawingStrokes;
use App\Domain\Kids\LessonPlanner;
use App\Domain\Kids\Question;
use App\Domain\Kids\StoryShelf;
use App\Domain\Kids\TestQuestion;
use App\Enums\Kids\HomeworkReview;
use App\Enums\Kids\KidNoteKind;
use App\Enums\Kids\KidRequestStatus;
use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidStarKind;
use App\Enums\Kids\KidTestSubject;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidBook;
use App\Models\Kids\KidDrawing;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidHomeworkPhoto;
use App\Models\Kids\KidPet;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Khôi phục phần "kids" của file sao lưu (document/11-goc-cua-con.md K16). Gọi validate() trước khi
 * xóa bất cứ thứ gì, rồi handle() trong transaction của RestoreBackup.
 */
final class RestoreKids
{
    /**
     * @throws KidsActionException khi dữ liệu không hợp lệ
     */
    public function validate(mixed $kids): void
    {
        $dateTime = 'date_format:Y-m-d H:i:s';
        $validator = Validator::make(['kids' => $kids], [
            'kids' => ['present', 'array', 'list', 'max:'.KidProfile::MAX_PER_USER],
            'kids.*.nickname' => ['required', 'string', 'max:30'],
            'kids.*.grade' => ['required', 'integer', 'min:1', 'max:5'],
            'kids.*.avatar' => ['required', Rule::in(array_keys(KidProfile::AVATARS))],
            'kids.*.play_minutes_per_day' => ['required', 'integer', 'min:0', 'max:60'],
            // Các khóa thêm sau bản đầu tiên: file cũ không có thì bỏ qua.
            'kids.*.evening_reminder' => ['sometimes', 'boolean'],
            'kids.*.weekly_report' => ['sometimes', 'boolean'],
            'kids.*.school_break_until' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'kids.*.timetable' => ['sometimes', 'array', 'max:7'],
            'kids.*.timetable.*.weekday' => ['required', 'integer', 'min:1', 'max:7'],
            'kids.*.timetable.*.morning' => ['present', 'array', 'list', 'max:'.KidTimetableDay::MAX_SUBJECTS],
            'kids.*.timetable.*.morning.*' => ['string', 'max:40'],
            'kids.*.timetable.*.afternoon' => ['present', 'array', 'list', 'max:'.KidTimetableDay::MAX_SUBJECTS],
            'kids.*.timetable.*.afternoon.*' => ['string', 'max:40'],
            'kids.*.timetable.*.bring' => ['nullable', 'string', 'max:200'],
            'kids.*.homework' => ['sometimes', 'array', 'max:10000'],
            'kids.*.teacher_notes' => ['sometimes', 'array', 'max:10000'],
            'kids.*.tests' => ['sometimes', 'array', 'list', 'max:'.KidTest::MAX_PER_KID],
            'kids.*.pet' => ['sometimes', 'nullable', 'array'],
            'kids.*.pet.species' => ['required_with:kids.*.pet', Rule::in(array_keys(KidPet::SPECIES))],
            'kids.*.pet.name' => ['required_with:kids.*.pet', 'string', 'max:30'],
            'kids.*.pet.meals' => ['required_with:kids.*.pet', 'integer', 'min:0', 'max:1000000'],
            'kids.*.pet.adopted_at' => ['required_with:kids.*.pet', $dateTime],
            'kids.*.books' => ['sometimes', 'array', 'max:'.(KidBook::MAX_PER_KID + count(StoryShelf::STORIES))],
            'kids.*.books.*.title' => ['required', 'string', 'max:100'],
            'kids.*.books.*.story_key' => ['nullable', Rule::in(array_keys(StoryShelf::STORIES))],
            'kids.*.books.*.read_on' => ['nullable', 'date_format:Y-m-d'],
            'kids.*.books.*.feeling' => ['nullable', Rule::in(array_keys(KidBook::FEELINGS))],
            'kids.*.drawings' => ['sometimes', 'array', 'max:'.KidDrawing::MAX_PER_KID],
            'kids.*.skills' => ['present', 'array', 'max:'.count(KidSkill::cases())],
            'kids.*.skills.*.skill' => ['required', Rule::enum(KidSkill::class)],
            'kids.*.skills.*.enabled' => ['required', 'boolean'],
            'kids.*.sessions' => ['present', 'array', 'max:20000'],
            'kids.*.reviews' => ['present', 'array', 'max:20000'],
            'kids.*.stars' => ['present', 'array', 'max:50000'],
            'kids.*.rewards' => ['present', 'array', 'max:1000'],
            'kids.*.rewards.*.title' => ['required', 'string', 'max:60'],
            'kids.*.rewards.*.icon' => ['required', Rule::in(array_keys(KidReward::ICONS))],
            'kids.*.rewards.*.cost' => ['required', 'integer', 'min:1', 'max:1000'],
            'kids.*.rewards.*.hidden' => ['required', 'boolean'],
            'kids.*.requests' => ['present', 'array', 'max:10000'],
            'kids.*.play_days' => ['present', 'array', 'max:10000'],
        ]);
        $this->failWhenInvalid($validator);

        foreach ($kids as $index => $kid) {
            $position = 'Hồ sơ bé thứ '.($index + 1).': ';

            // Danh sách dài kiểm từng dòng: luật "kids.*.sessions.*" của Laravel rất chậm khi có hàng nghìn dòng.
            foreach ($kid['sessions'] as $session) {
                $this->failWhenInvalid(Validator::make((array) $session, ['started_at' => ['required', $dateTime], 'finished_at' => ['required', $dateTime, 'after_or_equal:started_at'], 'questions' => ['required', 'array', 'list', 'max:'.LessonPlanner::QUESTIONS]]), $position);

                foreach ($session['questions'] as $question) {
                    $this->validateQuestion($question, $position);
                }
            }

            foreach ($kid['reviews'] as $review) {
                $this->failWhenInvalid(Validator::make((array) $review, ['skill' => ['required', Rule::enum(KidSkill::class)], 'fact_key' => ['required', 'string', 'max:40'], 'stage' => ['required', 'integer', 'min:1', 'max:3'], 'due_on' => ['required', 'date_format:Y-m-d']]), $position);
                $this->validateKey($review['fact_key'], $position);
            }

            foreach ($kid['stars'] as $star) {
                $this->failWhenInvalid(Validator::make((array) $star, ['amount' => ['required', 'integer', 'min:-1000', 'max:1000', 'not_in:0'], 'kind' => ['required', Rule::enum(KidStarKind::class)], 'source_key' => ['required', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:100'], 'entry_on' => ['required', 'date_format:Y-m-d']]), $position);
            }

            foreach ($kid['requests'] as $request) {
                $this->failWhenInvalid(Validator::make((array) $request, ['title' => ['required', 'string', 'max:60'], 'cost' => ['required', 'integer', 'min:1', 'max:1000'], 'status' => ['required', Rule::enum(KidRequestStatus::class)], 'created_at' => ['required', $dateTime], 'decided_at' => ['nullable', $dateTime]]), $position);
            }

            foreach ($kid['play_days'] as $day) {
                $this->failWhenInvalid(Validator::make((array) $day, ['played_on' => ['required', 'date_format:Y-m-d'], 'seconds' => ['required', 'integer', 'min:0', 'max:65535']]), $position);
            }

            foreach ($kid['homework'] ?? [] as $homework) {
                $this->failWhenInvalid(Validator::make((array) $homework, ['title' => ['required', 'string', 'max:200'], 'due_on' => ['required', 'date_format:Y-m-d'], 'done_at' => ['nullable', $dateTime], 'review' => ['nullable', Rule::enum(HomeworkReview::class)], 'review_note' => ['nullable', 'string', 'max:300']]), $position);
            }

            foreach ($kid['teacher_notes'] ?? [] as $note) {
                $this->failWhenInvalid(Validator::make((array) $note, ['noted_on' => ['required', 'date_format:Y-m-d'], 'kind' => ['required', Rule::enum(KidNoteKind::class)], 'content' => ['required', 'string', 'max:1000']]), $position);
            }

            foreach ($kid['tests'] ?? [] as $test) {
                $this->failWhenInvalid(Validator::make((array) $test, ['title' => ['required', 'string', 'max:100'], 'subject' => ['required', Rule::enum(KidTestSubject::class)], 'questions' => ['present', 'array', 'list', 'max:'.KidTest::MAX_QUESTIONS], 'attempts' => ['present', 'array', 'list', 'max:10000']]), $position);
                $this->validateTestQuestions($test['questions'], $position);

                foreach ($test['attempts'] as $attempt) {
                    $this->failWhenInvalid(Validator::make((array) $attempt, ['only_missed' => ['required', 'boolean'], 'questions' => ['required', 'array', 'list', 'max:'.KidTest::MAX_QUESTIONS], 'answers' => ['required', 'array', 'list', 'size:'.count((array) ($attempt['questions'] ?? []))], 'answers.*' => ['required', 'string', 'max:'.TestQuestion::MAX_ANSWER], 'started_at' => ['required', $dateTime], 'finished_at' => ['required', $dateTime]]), $position);
                    $this->validateTestQuestions($attempt['questions'], $position);
                }
            }

            foreach ($kid['drawings'] ?? [] as $drawing) {
                $this->failWhenInvalid(Validator::make((array) $drawing, ['client_key' => ['required', 'string', 'alpha_dash', 'max:40'], 'drawn_on' => ['required', 'date_format:Y-m-d'], 'mood' => ['required', Rule::in(array_keys(KidDrawing::MOODS))]]), $position);

                if (! DrawingStrokes::isValid($drawing['strokes'] ?? null)) {
                    throw new KidsActionException($position.'có bức tranh không hợp lệ.');
                }
            }

            if (array_sum(array_column($kid['stars'], 'amount')) < 0) {
                throw new KidsActionException($position.'tổng số sao bị âm.');
            }

            foreach (['skills' => 'skill', 'reviews' => 'fact_key', 'stars' => 'source_key', 'play_days' => 'played_on', 'timetable' => 'weekday', 'drawings' => 'client_key', 'books' => 'story_key'] as $list => $column) {
                $values = array_filter(array_column($kid[$list] ?? [], $column), fn (mixed $value): bool => $value !== null);

                if (count($values) !== count(array_unique($values))) {
                    throw new KidsActionException($position.'có dòng bị trùng.');
                }
            }

            if (! in_array(true, array_column($kid['skills'], 'enabled'), false)) {
                throw new KidsActionException($position.'chưa bật dạng bài nào.');
            }
        }
    }

    private function validateTestQuestions(mixed $questions, string $position): void
    {
        foreach (is_array($questions) ? $questions : [] as $question) {
            try {
                // So lại để file bị sửa tay không đưa được dữ liệu lạ vào đề.
                $isValid = is_array($question) && TestQuestion::fromArray($question)->toArray() == $question;
            } catch (InvalidArgumentException) {
                $isValid = false;
            }

            if (! $isValid) {
                throw new KidsActionException($position.'có câu hỏi trong đề không hợp lệ.');
            }
        }
    }

    /**
     * Thay toàn bộ hồ sơ hiện có bằng dữ liệu trong file.
     *
     * @param  list<array<string, mixed>>  $kids
     * @return int Số hồ sơ đã khôi phục
     */
    public function handle(User $user, array $kids): int
    {
        return DB::transaction(function () use ($user, $kids): int {
            // File sao lưu không chứa ảnh, nên ảnh bài tập cũ mất theo hồ sơ cũ.
            $paths = KidHomeworkPhoto::query()->withoutGlobalScope(KidProfile::OWNER_SCOPE)->where('user_id', $user->id)->pluck('path')->all();
            KidProfile::query()->withoutGlobalScope(KidProfile::OWNER_SCOPE)->where('user_id', $user->id)->delete();
            DB::afterCommit(fn () => Storage::disk(KidHomeworkPhoto::DISK)->delete($paths));

            foreach ($kids as $kid) {
                $profile = (new KidProfile)->forceFill(['user_id' => $user->id] + array_intersect_key($kid, array_flip(['nickname', 'grade', 'avatar', 'play_minutes_per_day', 'evening_reminder', 'weekly_report', 'school_break_until'])));
                $profile->save();
                $owner = ['user_id' => $user->id, 'kid_profile_id' => $profile->id];

                foreach ($kid['timetable'] ?? [] as $row) {
                    (new KidTimetableDay)->forceFill($owner + ['weekday' => $row['weekday'], 'morning' => $row['morning'], 'afternoon' => $row['afternoon'], 'bring' => $row['bring'] ?? null])->save();
                }

                foreach ($kid['homework'] ?? [] as $row) {
                    (new KidHomework)->forceFill($owner + ['title' => $row['title'], 'due_on' => $row['due_on'], 'done_at' => $row['done_at'] ?? null, 'review' => $row['review'] ?? null, 'review_note' => $row['review_note'] ?? null])->save();
                }

                foreach ($kid['teacher_notes'] ?? [] as $row) {
                    (new KidTeacherNote)->forceFill($owner + ['noted_on' => $row['noted_on'], 'kind' => $row['kind'], 'content' => $row['content']])->save();
                }

                if (isset($kid['pet'])) {
                    (new KidPet)->forceFill($owner + array_intersect_key($kid['pet'], array_flip(['species', 'name', 'meals', 'adopted_at'])))->save();
                }

                foreach ($kid['books'] ?? [] as $row) {
                    (new KidBook)->forceFill($owner + ['title' => $row['title'], 'story_key' => $row['story_key'] ?? null, 'read_on' => $row['read_on'] ?? null, 'feeling' => $row['feeling'] ?? null])->save();
                }

                foreach ($kid['tests'] ?? [] as $row) {
                    $test = (new KidTest)->forceFill($owner + ['title' => $row['title'], 'subject' => $row['subject'], 'questions' => $row['questions']]);
                    $test->save();

                    foreach ($row['attempts'] as $attemptRow) {
                        $attempt = (new KidTestAttempt)->forceFill($owner + ['kid_test_id' => $test->id] + array_intersect_key($attemptRow, array_flip(['only_missed', 'questions', 'answers', 'started_at', 'finished_at'])));
                        $attempt->correct = count($attempt->questions) - count($attempt->missed());
                        $attempt->save();
                    }
                }

                foreach ($kid['drawings'] ?? [] as $row) {
                    (new KidDrawing)->forceFill($owner + array_intersect_key($row, array_flip(['client_key', 'drawn_on', 'mood', 'strokes'])))->save();
                }

                foreach ($kid['skills'] as $row) {
                    (new KidSkillSetting)->forceFill($owner + array_intersect_key($row, array_flip(['skill', 'enabled'])))->save();
                }

                foreach ($kid['sessions'] as $row) {
                    $this->restoreSession($owner, $row);
                }

                foreach ($kid['reviews'] as $row) {
                    (new KidReviewItem)->forceFill($owner + array_intersect_key($row, array_flip(['skill', 'fact_key', 'stage', 'due_on'])))->save();
                }

                foreach ($kid['stars'] as $row) {
                    (new KidStarEntry)->forceFill($owner + ['note' => $row['note'] ?? null] + array_intersect_key($row, array_flip(['amount', 'kind', 'source_key', 'entry_on'])))->save();
                }

                foreach ($kid['rewards'] as $row) {
                    (new KidReward)->forceFill($owner + ['title' => $row['title'], 'icon' => $row['icon'], 'cost' => $row['cost'], 'hidden_at' => $row['hidden'] ? now() : null])->save();
                }

                foreach ($kid['requests'] as $row) {
                    (new KidRewardRequest)->forceFill($owner + ['title' => $row['title'], 'cost' => $row['cost'], 'status' => $row['status'], 'created_at' => $row['created_at'], 'decided_at' => $row['decided_at'] ?? null])->save();
                }

                foreach ($kid['play_days'] as $row) {
                    (new KidPlayDay)->forceFill($owner + ['played_on' => $row['played_on'], 'seconds' => $row['seconds']])->save();
                }
            }

            return count($kids);
        });
    }

    /**
     * @param  array{user_id: int, kid_profile_id: string}  $owner
     * @param  array{started_at: string, finished_at: string, questions: list<array{string, string, int, string, string|null}>}  $data
     */
    private function restoreSession(array $owner, array $data): void
    {
        $rows = array_map(fn (array $item): array => [
            'skill' => $item[0], 'fact_key' => $item[1], 'is_review' => (bool) $item[2], 'first_answer' => $item[3], 'second_answer' => $item[4],
            'first_correct' => Question::fromKey($item[1])->isCorrect($item[3]),
        ], $data['questions']);

        $session = (new KidPracticeSession)->forceFill($owner + [
            'subject' => KidSkill::from($data['questions'][0][0])->subject(),
            'started_at' => $data['started_at'],
            'finished_at' => $data['finished_at'],
            'finished_on' => substr($data['finished_at'], 0, 10),
            'first_try_correct' => count(array_filter(array_column($rows, 'first_correct'))),
        ]);
        $session->save();

        foreach ($rows as $index => $row) {
            (new KidPracticeQuestion)->forceFill($row + [
                'user_id' => $owner['user_id'], 'kid_practice_session_id' => $session->id, 'position' => $index + 1,
                'answered_at' => $data['finished_at'], 'created_at' => $data['started_at'],
            ])->save();
        }
    }

    private function validateQuestion(mixed $question, string $position): void
    {
        if (! is_array($question) || ! array_is_list($question) || count($question) !== 5
            || ! is_string($question[0]) || KidSkill::tryFrom($question[0]) === null
            || ! is_string($question[1]) || mb_strlen($question[1]) > 40
            || ! in_array($question[2], [0, 1], true)
            || ! is_string($question[3]) || mb_strlen($question[3]) > 30
            || ! ($question[4] === null || (is_string($question[4]) && mb_strlen($question[4]) <= 30))) {
            throw new KidsActionException($position.'có câu hỏi không hợp lệ.');
        }

        $this->validateKey($question[1], $position);
    }

    private function validateKey(string $key, string $position): void
    {
        try {
            Question::fromKey($key);
        } catch (InvalidArgumentException) {
            throw new KidsActionException($position.'có câu hỏi không hợp lệ.');
        }
    }

    private function failWhenInvalid(\Illuminate\Validation\Validator $validator, string $prefix = ''): void
    {
        if ($validator->fails()) {
            throw new KidsActionException($prefix.$validator->errors()->first());
        }
    }
}
