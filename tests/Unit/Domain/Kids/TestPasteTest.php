<?php

declare(strict_types=1);

use App\Domain\Kids\SampleTests;
use App\Domain\Kids\TestPaste;
use App\Domain\Kids\TestQuestion;
use App\Domain\Kids\TypedAnswer;
use App\Enums\Kids\KidTestType;
use Random\Engine\Mt19937;
use Random\Randomizer;

/*
 * Đề bố mẹ nhập (document/11-goc-cua-con.md mục 13).
 */

test('a pasted sheet becomes questions', function () {
    $result = TestPaste::parse(<<<'TEXT'
        ĐỀ ÔN THI
        Câu 1. Thiết bị nào là thiết bị vào?
        A. Màn hình      *B. Bàn phím     C. Loa       D. Máy in
        Câu 2: Hai phím xuất phát
        trên hàng phím cơ sở là:
        A. F và J
        B. A và L

        1. a. We play badminton.
        b. I have a pen.
        a. Hàng phím cơ sở có hai phím F và J. (Đ)
        Phím T thuộc hàng phím dưới (S)
        Câu 9. Viết về bản thân em
        TEXT);
    $rows = array_map(fn (TestQuestion $question): array => [$question->type, $question->prompt, $question->options, $question->answer], $result['questions']);

    expect($rows)->toBe([
        [KidTestType::ChonChu, 'Thiết bị nào là thiết bị vào?', ['Màn hình', 'Bàn phím', 'Loa', 'Máy in'], 'Bàn phím'],
        [KidTestType::ChonChu, "Hai phím xuất phát\ntrên hàng phím cơ sở là:", ['F và J', 'A và L'], ''],
        [KidTestType::DungSai, 'Hàng phím cơ sở có hai phím F và J.', ['Đúng', 'Sai'], 'Đúng'],
        [KidTestType::DungSai, 'Phím T thuộc hàng phím dưới', ['Đúng', 'Sai'], 'Sai'],
    ])->and($result['skipped'])->toHaveCount(3);
});

test('a question that makes no sense is refused', function (array $row, string $message) {
    TestQuestion::fromArray($row + ['type' => 'chon_chu', 'prompt' => 'Hỏi?', 'options' => ['a', 'b'], 'answer' => 'a']);
})->throws(InvalidArgumentException::class)->with([
    [['type' => 'la'], ''], [['prompt' => ' '], ''], [['options' => ['a', ' ']], ''], [['options' => ['a', 'a']], ''],
    [['options' => ['a', 'b', 'c', 'd', 'e']], ''], [['answer' => 'c'], ''], [['type' => 'hinh_chon_tu'], ''], [['prompt' => str_repeat('a', 1001)], ''],
]);

test('shuffling moves the options but never the answer', function () {
    $question = TestQuestion::fromArray(['type' => 'chon_chu', 'prompt' => 'Hỏi?', 'options' => ['a', 'b', 'c', 'd'], 'answer' => 'a']);
    $random = new Randomizer(new Mt19937(3));
    $orders = array_map(fn (): string => implode($question->shuffled($random)->options), range(1, 20));

    expect(count(array_unique($orders)))->toBeGreaterThan(5)->and($question->shuffled($random)->answer)->toBe('a')
        ->and(TestQuestion::fromArray(['type' => 'dung_sai', 'prompt' => 'Câu', 'answer' => 'Sai'])->shuffled($random)->options)->toBe(['Đúng', 'Sai']);
});

test('the sample tests are complete and fit in one test', function (string $key) {
    $questions = SampleTests::questions($key);

    expect(count($questions))->toBeGreaterThanOrEqual(20)->toBeLessThanOrEqual(50);

    foreach ($questions as $question) {
        expect($question->isReady())->toBeTrue()->and($question->explain)->not->toBeNull()->and($question->tag)->not->toBeNull()
            ->and(TestQuestion::fromArray($question->toArray()))->toEqual($question);
    }
})->with(array_keys(SampleTests::all()));

test('typed answers forgive what is not a mistake', function (string $given, string $answer, bool $expected) {
    expect(TypedAnswer::matches($given, $answer))->toBe($expected);
})->with([
    [' Pencil. ', 'pencil', true], ['pecil', 'pencil', false], ["I\u{2019}m  nine", 'I am nine', true], ["No, I can't", 'no, i cannot.', true],
    ["there isn't", 'there is not', true], ['nose', 'a nose', false], ['34l', '34 l', true], ['3 + 4', '3+4', true], ['34', '35', false],
    ['hoà bình', 'hòa bình', true], ['nghi', 'nghỉ', false], ["Ben's bike", 'Ben is bike', false],
]);

test('written questions are pasted with an arrow', function () {
    $result = TestPaste::parse(<<<'TEXT'
        1. clipen => pencil
        Câu 2. I / may / out / go / ? => May I go out?
        3. He is ___ years old. => nine | 9
        4. 50 l − 16 l = ? → 34 l
        5. ô => một hai
        6. => lạc
        TEXT);
    $rows = array_map(fn (TestQuestion $question): array => [$question->type, $question->answer, $question->accept], $result['questions']);

    expect($rows)->toBe([
        [KidTestType::XepChu, 'pencil', []], [KidTestType::XepCau, 'May I go out?', []],
        [KidTestType::GoTu, 'nine', ['9']], [KidTestType::GoTu, '34 l', []], [KidTestType::GoTu, 'một hai', []],
    ])->and($result['skipped'])->toHaveCount(1);
});

test('sentences and words become shuffled cards that still make the answer', function () {
    $random = new Randomizer(new Mt19937(5));
    $sentence = TestQuestion::fromArray(['type' => 'xep_cau', 'answer' => 'may / I / go out / ?']);
    expect($sentence->options)->toBe(['may', 'I', 'go out'])->and($sentence->answer)->toBe('may I go out?')->and($sentence->ending())->toBe('?');

    foreach ([$sentence, TestQuestion::fromArray(['type' => 'xep_chu', 'answer' => 'ox']), TestQuestion::fromArray(['type' => 'noi', 'lefts' => ['a', 'b', 'c'], 'options' => ['1', '2', '3', '4'], 'answer' => "1\n2\n3"])] as $question) {
        foreach (range(1, 20) as $ignored) {
            $shuffled = $question->shuffled($random);
            expect(TestQuestion::fromArray($shuffled->toArray()))->toEqual($shuffled)->and($shuffled->isCorrect($shuffled->answer))->toBeTrue();

            if ($question->type->isOrdering()) {
                expect($shuffled->options)->not->toBe($question->options);
            } else {
                expect($question->isCorrect(implode("\n", array_map(fn (string $left): string => array_combine($shuffled->lefts, explode("\n", $shuffled->answer))[$left], $question->lefts))))->toBeTrue();
            }
        }
    }

    expect($sentence->isCorrect('may I go out?'))->toBeTrue()->and($sentence->isCorrect('may go out I?'))->toBeFalse();
});

test('matching is marked pair by pair', function () {
    $question = TestQuestion::fromArray(['type' => 'dien_tu', 'lefts' => ['A ... b', 'c ___'], 'options' => ['x', 'y', 'z'], 'answer' => "x\ny"]);

    expect($question->lefts)->toBe(['A ___ b', 'c ___'])->and($question->score("x\nz"))->toBe(0.5)->and($question->canGrade('x'))->toBeFalse()->and($question->canGrade("x\nlạ"))->toBeFalse()
        ->and($question->describe("x\nz"))->toBe('A x b; c z')->and($question->isCorrect("x\ny"))->toBeTrue();
});

test('a written question that makes no sense is refused', function (array $row) {
    TestQuestion::fromArray($row);
})->throws(InvalidArgumentException::class)->with([
    [['type' => 'go_tu', 'answer' => 'ox']], [['type' => 'go_tu', 'prompt' => 'Hỏi?']], [['type' => 'xep_chu', 'answer' => 'hai từ']], [['type' => 'xep_chu', 'answer' => 'aaa']],
    [['type' => 'xep_cau', 'answer' => 'một']], [['type' => 'noi', 'lefts' => ['a'], 'options' => ['1', '2'], 'answer' => '1']],
    [['type' => 'noi', 'lefts' => ['a', 'b'], 'options' => ['1', '2'], 'answer' => '1']], [['type' => 'dien_tu', 'lefts' => ['a', 'b ___'], 'options' => ['1', '2'], 'answer' => "1\n2"]],
]);
