<?php

declare(strict_types=1);

use App\Domain\Kids\LessonPlanner;
use App\Domain\Kids\Question;
use App\Domain\Kids\QuestionMaker;
use App\Domain\Kids\ReviewSchedule;
use App\Domain\Kids\StarRules;
use App\Enums\Kids\KidSkill;
use Random\Engine\Mt19937;
use Random\Randomizer;

/*
 * Bộ sinh đề, tính sao và lịch ôn (document/11-goc-cua-con.md mục 4, 5).
 */

/**
 * @return list<Question>
 */
function kidQuestions(KidSkill $skill, array $enabled = [], int $count = 400): array
{
    $maker = new QuestionMaker(new Randomizer(new Mt19937(2026)));

    return array_map(fn (): Question => $maker->make($skill, $enabled), range(1, $count));
}

test('a key rebuilds the question, its answer and its solution', function (string $key, string $answer, string $solution) {
    $question = Question::fromKey($key);

    expect($question->answer)->toBe($answer)->and($question->solution)->toBe($solution)->and($question->isCorrect($answer))->toBeTrue();
})->with([
    ['add:7:5', '12', '7 + 5 = 12'],
    ['sub:62:27', '35', '62 − 27 = 35'],
    ['mul:5:4', '20', '5 × 4 = 20'],
    ['div:20:5', '4', '20 : 5 = 4'],
    ['cmp:312:321', '<', '312 < 321'],
    ['cmp:400:400', '=', '400 = 400'],
    ['clock:12:30', '12 giờ 30 phút', 'Đồng hồ chỉ 12 giờ 30 phút'],
    ['word:0:add:8:5', '13', '8 + 5 = 13'],
]);

test('hints explain the step without the final answer', function (string $key, string $hint) {
    expect(Question::fromKey($key)->hint)->toBe($hint);
})->with([
    ['add:7:5', '7 thêm 3 là 10. Con tách 5 thành 3 và 2 nhé.'],
    ['add:4:9', '9 thêm 1 là 10. Con tách 4 thành 1 và 3 nhé.'],
    ['sub:12:5', '12 bớt 2 còn 10. Rồi con bớt tiếp 3 nữa.'],
    ['add:37:25', 'Cộng hàng đơn vị trước: 7 + 5 = 12. Viết 2, nhớ 1 sang hàng chục.'],
    ['sub:62:27', 'Hàng đơn vị: 2 không trừ được 7, lấy 12 − 7 = 5. Nhớ 1 sang hàng chục.'],
    ['div:20:5', 'Con nhẩm bảng nhân: 5 nhân mấy bằng 20?'],
]);

test('a malformed key is rejected', function (string $key) {
    Question::fromKey($key);
})->throws(InvalidArgumentException::class)->with(['', 'add:7', 'add:x:5', 'sub:5:7', 'div:7:2', 'div:7:0', 'clock:13:0', 'clock:3:20', 'word:99:add:1:2', 'word:0:pow:1:2', 'add:7:5:1', 'add:1001:1']);

test('the browser never receives the answer, hint or solution', function () {
    expect(array_keys(Question::fromKey('add:7:5')->toPublicArray()))->toBe(['kind', 'prompt', 'choices', 'story', 'clock', 'ask', 'figure']);
});

test('every clock question offers four different times including the right one', function () {
    foreach (range(1, 12) as $hour) {
        foreach ([0, 15, 30] as $minute) {
            $question = Question::fromKey("clock:{$hour}:{$minute}");

            expect(array_unique($question->choices))->toHaveCount(4)->toContain($question->answer);
        }
    }
});

test('add and subtract questions stay inside the range and carry limit of their skill', function (KidSkill $skill, int $minTotal, int $maxTotal, int $minCarries, int $maxCarries) {
    $operations = [];

    foreach (kidQuestions($skill) as $question) {
        [$operation, $a, $b] = explode(':', $question->key);
        $operations[$operation] = true;
        $total = $operation === 'add' ? $a + $b : (int) $a;
        $carries = QuestionMaker::carries($total - (int) $b, (int) $b);

        expect($total)->toBeBetween($minTotal, $maxTotal)->and($carries)->toBeBetween($minCarries, $maxCarries);
    }

    expect($operations)->toHaveCount(2);
})->with([
    'within 20' => [KidSkill::CongTru20, 11, 18, 1, 1],
    'within 100' => [KidSkill::CongTru100, 20, 99, 1, 1],
    'within 1000' => [KidSkill::CongTru1000, 100, 999, 0, 1],
]);

test('tables use only 2 and 5 and divide evenly', function () {
    foreach (kidQuestions(KidSkill::Nhan) as $question) {
        expect($question->key)->toMatch('/^mul:[25]:([1-9]|10)$/');
    }
    foreach (kidQuestions(KidSkill::Chia) as $question) {
        expect($question->key)->toMatch('/^div:\d+:[25]$/')->and((int) $question->answer)->toBeBetween(1, 10);
    }
});

test('word problems use only the operations that are switched on', function (array $enabled, string $pattern) {
    foreach (kidQuestions(KidSkill::LoiVan, $enabled) as $question) {
        expect($question->key)->toMatch($pattern)->and($question->story)->not->toContain('{');
    }
})->with([
    'only word problems' => [[KidSkill::LoiVan], '/^word:\d+:(add|sub):\d+:\d$/'],
    'multiplication' => [[KidSkill::LoiVan, KidSkill::Nhan], '/^word:\d+:mul:/'],
    'division' => [[KidSkill::Chia, KidSkill::LoiVan], '/^word:\d+:div:/'],
]);

test('a lesson has ten different questions, at most three reviews, shared between the skills', function () {
    $due = array_map(fn (int $b): array => ['skill' => KidSkill::CongTru20, 'key' => "add:9:{$b}"], [2, 3, 4, 5]);
    $lesson = (new LessonPlanner(new Randomizer(new Mt19937(1))))->plan($due, [KidSkill::Nhan, KidSkill::DongHo], ['nhan' => 0.9, 'dong_ho' => 0.4]);
    $new = array_filter($lesson, fn (array $item): bool => ! $item['review']);
    $counts = array_count_values(array_map(fn (array $item): string => $item['skill']->value, $new));

    expect(array_unique(array_column($lesson, 'key')))->toHaveCount(10)
        ->and(array_values(array_diff(array_column($lesson, 'key'), array_column($new, 'key'))))->toEqualCanonicalizing(['add:9:2', 'add:9:3', 'add:9:4'])
        ->and($counts)->toEqualCanonicalizing(['dong_ho' => 4, 'nhan' => 3]);
});

test('a lesson needs at least one skill', function () {
    (new LessonPlanner(new Randomizer))->plan([], [], []);
})->throws(InvalidArgumentException::class);

test('stars per lesson follow the worked examples', function (int $correct, int $earnedToday, int $stars) {
    expect(StarRules::forLesson($correct, $earnedToday))->toBe($stars);
})->with([[10, 0, 12], [7, 0, 9], [7, 36, 4], [10, 40, 0]]);

test('a wrong question comes back after 1, 3 and 7 days, then is learned', function () {
    $wrong = ReviewSchedule::next(0, false, new DateTimeImmutable('2026-12-28 20:00'));
    $second = ReviewSchedule::next(1, true, new DateTimeImmutable('2026-12-29'));
    $third = ReviewSchedule::next(2, true, new DateTimeImmutable('2027-01-01'));

    expect([$wrong['stage'], $wrong['dueOn']->format('Y-m-d')])->toBe([1, '2026-12-29'])
        ->and([$second['stage'], $second['dueOn']->format('Y-m-d')])->toBe([2, '2027-01-01'])
        ->and([$third['stage'], $third['dueOn']->format('Y-m-d')])->toBe([3, '2027-01-08'])
        ->and(ReviewSchedule::next(3, true, new DateTimeImmutable('2027-01-08')))->toBeNull()
        ->and(ReviewSchedule::next(3, false, new DateTimeImmutable('2027-01-08'))['stage'])->toBe(1);
});
