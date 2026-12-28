<?php

declare(strict_types=1);

use App\Actions\Kids\AnswerQuestion;
use App\Actions\Kids\SetKidSkill;
use App\Actions\Kids\StartPractice;
use App\Enums\Kids\KidSkill;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
 * Lượt luyện, sao và ôn câu sai (document/11-goc-cua-con.md mục 4, 5). 28/12/2026 là thứ 2.
 */

beforeEach(function () {
    $this->travelTo('2026-12-28 09:00:00');
    $this->actingAs($user = User::factory()->create());
    $this->kid = KidProfile::factory()->for($user)->create();
});

test('a finished lesson earns one star per first-try answer plus two', function (int $wrong, int $stars) {
    $finished = finishKidLesson($this->kid, $wrong)['finished'];

    expect($finished)->toBe(['stars' => $stars, 'weekly' => 0, 'correct' => 10 - $wrong, 'balance' => $stars])
        ->and($this->kid->starBalance())->toBe($stars);
})->with(['all correct' => [0, 12], 'three corrected on the second try' => [3, 9]]);

test('practice stars stop at forty a day', function () {
    foreach (range(1, 3) as $lesson) {
        finishKidLesson($this->kid);
    }

    expect(finishKidLesson($this->kid, 3)['finished']['stars'])->toBe(4)
        ->and(finishKidLesson($this->kid)['finished']['stars'])->toBe(0)
        ->and($this->kid->starBalance())->toBe(40);
});

test('an unfinished lesson gives no stars and is resumed the same day only', function () {
    $session = app(StartPractice::class)->handle($this->kid);

    foreach ($session->questions()->limit(6)->get() as $question) {
        app(AnswerQuestion::class)->handle($session, $question->position, 1, $question->question()->answer);
    }

    expect($this->kid->starBalance())->toBe(0)
        ->and(app(StartPractice::class)->handle($this->kid)->id)->toBe($session->id);

    $this->travelTo('2026-12-29 07:00:00');
    expect(app(StartPractice::class)->handle($this->kid)->id)->not->toBe($session->id);
});

test('sending an answer again neither counts twice nor changes the first answer', function () {
    $session = app(StartPractice::class)->handle($this->kid);
    $answer = app(AnswerQuestion::class);
    $first = $answer->handle($session, 1, 1, '9999');
    $repeated = $answer->handle($session, 1, 1, $session->questions()->first()->question()->answer);

    expect($first['status'])->toBe('retry')->and($first['solution'])->toBeNull()->and($repeated)->toBe($first);

    $answer->handle($session, 1, 2, '9999');

    foreach (range(2, 10) as $position) {
        $last = $answer->handle($session, $position, 1, $session->questions()->where('position', $position)->first()->question()->answer);
    }

    expect($answer->handle($session, 10, 1, $session->questions()->where('position', 10)->first()->question()->answer))->toBe($last)
        ->and($this->kid->starEntries()->count())->toBe(1)
        ->and($this->kid->starBalance())->toBe(11);
});

test('questions are answered in order', function () {
    app(AnswerQuestion::class)->handle(app(StartPractice::class)->handle($this->kid), 2, 1, '1');
})->throws(KidsActionException::class, 'Con làm câu trước đã nhé.');

test('the profile is locked before anything else is read', function () {
    $session = app(StartPractice::class)->handle($this->kid);
    DB::enableQueryLog();
    app(AnswerQuestion::class)->handle($session, 1, 1, '1');

    expect(DB::getQueryLog()[0]['query'])->toContain('kid_profiles')->toContain('for update');
});

test('a lesson finished after midnight counts for the new day', function () {
    $this->travelTo('2026-12-28 23:55:00');
    $session = app(StartPractice::class)->handle($this->kid);

    $this->travelTo('2026-12-29 00:03:00');
    foreach ($session->questions()->get() as $question) {
        app(AnswerQuestion::class)->handle($session, $question->position, 1, $question->question()->answer);
    }

    expect($session->fresh()->finished_on->toDateString())->toBe('2026-12-29')
        ->and($this->kid->starEntries()->sole()->entry_on->toDateString())->toBe('2026-12-29');
});

test('the fifth study day of a week brings ten extra stars once', function () {
    foreach (['2026-12-28', '2026-12-29', '2026-12-31', '2027-01-01'] as $day) {
        $this->travelTo($day.' 18:00:00');
        expect(finishKidLesson($this->kid)['finished']['weekly'])->toBe(0);
    }

    $this->travelTo('2027-01-03 18:00:00');

    expect(finishKidLesson($this->kid)['finished']['weekly'])->toBe(10)
        ->and(finishKidLesson($this->kid)['finished']['weekly'])->toBe(0)
        ->and($this->kid->starEntries()->where('source_key', 'week:2026-12-28')->sole()->entry_on->toDateString())->toBe('2027-01-03');
});

test('a wrong question returns after 1, 3 and 7 days and is then learned', function () {
    $session = app(StartPractice::class)->handle($this->kid);
    $key = $session->questions()->first()->fact_key;
    finishKidLesson($this->kid, 1);

    foreach (['2026-12-29', '2027-01-01', '2027-01-08'] as $due) {
        expect($this->kid->reviewItems()->sole()->due_on->toDateString())->toBe($due);

        $this->travelTo($due.' 09:00:00');
        $lesson = app(StartPractice::class)->handle($this->kid);
        expect($lesson->questions()->where('is_review', true)->sole()->fact_key)->toBe($key);
        finishKidLesson($this->kid);
    }

    expect($this->kid->reviewItems()->count())->toBe(0);
});

test('a review of a switched off skill waits until the skill is back on', function () {
    $this->kid->reviewItems()->create(['skill' => KidSkill::Nhan, 'fact_key' => 'mul:5:4', 'stage' => 1, 'due_on' => '2026-12-20']);

    expect(app(StartPractice::class)->handle($this->kid)->questions()->where('is_review', true)->count())->toBe(0);

    KidPracticeSession::query()->delete();
    app(SetKidSkill::class)->handle($this->kid, KidSkill::Nhan, true);

    expect(app(StartPractice::class)->handle($this->kid->fresh())->questions()->where('is_review', true)->sole()->fact_key)->toBe('mul:5:4');
});

test('the last skill cannot be switched off', function () {
    app(SetKidSkill::class)->handle($this->kid, KidSkill::CongTru20, false);
    app(SetKidSkill::class)->handle($this->kid, KidSkill::CongTru100, false);
})->throws(KidsActionException::class, 'Cần bật ít nhất một dạng toán');
