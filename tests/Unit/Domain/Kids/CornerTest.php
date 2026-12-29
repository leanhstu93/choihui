<?php

declare(strict_types=1);

use App\Domain\Kids\DrawingStrokes;
use App\Domain\Kids\EnglishBank;
use App\Domain\Kids\LessonPlanner;
use App\Domain\Kids\PetGrowth;
use App\Domain\Kids\PicturePuzzle;
use App\Domain\Kids\Question;
use App\Domain\Kids\StoryShelf;
use App\Domain\Kids\SudokuMaker;
use App\Enums\Kids\KidSkill;
use Random\Engine\Mt19937;
use Random\Randomizer;

/*
 * Tiếng Anh, sudoku, ghép hình, thú nuôi, tranh, truyện (document/11-goc-cua-con.md mục 11).
 */

test('every English topic gives well-formed questions both ways', function (KidSkill $skill) {
    $words = EnglishBank::WORDS[$skill->value];

    foreach ([0, 1, 2] as $column) {
        expect(array_unique(array_column($words, $column)))->toHaveCount(count($words));
    }

    foreach (array_keys($words) as $index) {
        foreach (EnglishBank::DIRECTIONS as $direction) {
            $question = Question::fromKey("en:{$skill->value}:{$direction}:{$index}");

            expect(array_unique($question->choices))->toHaveCount(4)->toContain($question->answer)
                ->and(mb_strlen($question->answer))->toBeLessThanOrEqual(30)
                ->and(mb_strlen($question->key))->toBeLessThanOrEqual(40)
                ->and($question->solution)->toStartWith($words[$index][0].' = ')
                ->and($question->toPublicArray())->not->toHaveKey('answer');
        }
    }

    expect((new LessonPlanner(new Randomizer(new Mt19937(1))))->plan([], [$skill], []))->toHaveCount(10);
})->with(array_values(array_filter(KidSkill::cases(), fn (KidSkill $skill) => isset(EnglishBank::WORDS[$skill->value]))));

test('wrong English choices change between lessons but stay the same inside one', function () {
    $choices = array_map(fn (int $seed): array => Question::fromKey('en:en_con_vat:hinh:0', $seed)->choices, range(1, 20));

    expect(array_unique($choices, SORT_REGULAR))->not->toHaveCount(1)
        ->and(Question::fromKey('en:en_con_vat:hinh:0', 7)->choices)->toBe($choices[6]);
});

test('every English sentence is well formed', function () {
    foreach (array_keys(EnglishBank::SENTENCES) as $index) {
        $question = Question::fromKey("en:en_mau_cau:cau:{$index}");

        expect(array_unique($question->choices))->toHaveCount(3)->toContain($question->answer)
            ->and($question->prompt)->toContain('…')->and($question->solution)->not->toMatch('/[\[\]|…]/u')->and(mb_strlen($question->answer))->toBeLessThanOrEqual(30);
    }
});

test('an English question outside the bank is rejected', function (string $key) {
    Question::fromKey($key);
})->throws(InvalidArgumentException::class)->with(['en:en_con_vat:hinh:99', 'en:en_con_vat:xuoi:1', 'en:l_n:hinh:1', 'en:en_con_vat:1', 'en', 'en:en_mau_cau:cau:99', 'en:en_mau_cau:hinh:0']);

test('each sudoku has the asked number of blanks and exactly one solution', function (int $blanks) {
    foreach (range(1, 40) as $seed) {
        ['puzzle' => $puzzle, 'solution' => $solution] = (new SudokuMaker(new Randomizer(new Mt19937($seed))))->make($blanks);

        expect(count(array_keys($puzzle, 0, true)))->toBe($blanks)->and(SudokuMaker::countSolutions($puzzle))->toBe(1);

        foreach (range(0, 3) as $line) {
            $row = array_slice($solution, $line * 4, 4);
            $column = array_map(fn (int $index): int => $solution[$index * 4 + $line], range(0, 3));
            $corner = intdiv($line, 2) * 8 + ($line % 2) * 2;
            $box = [$solution[$corner], $solution[$corner + 1], $solution[$corner + 4], $solution[$corner + 5]];
            expect($row)->toEqualCanonicalizing([1, 2, 3, 4])->and($column)->toEqualCanonicalizing([1, 2, 3, 4])->and($box)->toEqualCanonicalizing([1, 2, 3, 4]);
        }
    }
})->with(SudokuMaker::BLANKS);

test('a picture puzzle starts with no piece in place', function (int $pieces) {
    $order = (new PicturePuzzle(new Randomizer(new Mt19937(3))))->shuffle($pieces);

    expect($order)->toEqualCanonicalizing(range(0, $pieces - 1));
    foreach ($order as $position => $piece) {
        expect($piece)->not->toBe($position);
    }
})->with(array_keys(PicturePuzzle::SIZES));

test('every puzzle picture exists', function () {
    foreach (array_keys(PicturePuzzle::PICTURES) as $key) {
        expect(dirname(__DIR__, 4)."/public/images/kids/{$key}.svg")->toBeFile();
    }
});

test('a pet grows with meals', function (int $meals, int $level, ?int $next) {
    $stage = PetGrowth::stage($meals);
    expect($stage['level'])->toBe($level)->and($stage['next'])->toBe($next);
})->with([[0, 0, 1], [1, 1, 4], [4, 1, 1], [5, 2, 7], [12, 3, 13], [25, 4, 25], [50, 5, null], [900, 5, null]]);

test('only strokes made of known colours, widths and points are accepted', function (mixed $strokes, bool $valid) {
    expect(DrawingStrokes::isValid($strokes))->toBe($valid);
})->with([
    'line' => [[[0, 18, 10, 10, 20, 30]], true],
    'dot and stamp' => [[[9, 40, 0, 0], ['s', 7, 1000, 700]], true],
    'empty' => [[], false],
    'not a list' => [['a' => [0, 18, 1, 1]], false],
    'odd points' => [[[0, 18, 10, 10, 20]], false],
    'unknown colour' => [[[10, 18, 10, 10]], false],
    'colour as text' => [[['red" onload="x', 18, 10, 10]], false],
    'unknown width' => [[[0, 19, 10, 10]], false],
    'unknown stamp' => [[['s', 8, 10, 10]], false],
    'outside the paper' => [[[0, 18, 10, 701]], false],
    'point as text' => [[[0, 18, 10, '<script>']], false],
    'too big' => [[[0, 18, ...array_fill(0, 12000, 100)]], false],
]);

test('strokes become drawable shapes', function () {
    expect(DrawingStrokes::shapes([[1, 8, 5, 6], [0, 18, 1, 2, 3, 4], ['s', 0, 7, 8]]))->toBe([
        ['path' => 'M5 6 5 6', 'color' => '#dc2626', 'width' => 8],
        ['path' => 'M1 2 3 4', 'color' => '#0f172a', 'width' => 18],
        ['stamp' => '⭐', 'x' => 7, 'y' => 8],
    ]);
});

test('every story has short pages and a question to talk about', function () {
    foreach (StoryShelf::STORIES as $key => $story) {
        expect(strlen($key))->toBeLessThanOrEqual(30)->and($story['pages'])->toHaveCount(6)->and($story['question'])->toEndWith('?');
        foreach ($story['pages'] as [, $text]) {
            expect(mb_strlen($text))->toBeLessThanOrEqual(130);
        }

        expect($story['quiz'])->toHaveCount(3);
        foreach ($story['quiz'] as $index => [$question, $choices]) {
            expect($question)->toEndWith('?')->and(array_unique($choices))->toHaveCount(3);
            $shown = StoryShelf::quiz($key, new Randomizer(new Mt19937($index)))[$index];
            expect($shown['choices'][$shown['answer']])->toBe($choices[0])->and($shown['choices'])->toEqualCanonicalizing($choices);
        }
    }
});
