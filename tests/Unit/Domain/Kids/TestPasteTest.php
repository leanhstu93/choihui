<?php

declare(strict_types=1);

use App\Domain\Kids\SampleTests;
use App\Domain\Kids\TestPaste;
use App\Domain\Kids\TestQuestion;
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

    expect(count($questions))->toBeGreaterThan(20)->toBeLessThanOrEqual(50);

    foreach ($questions as $question) {
        expect($question->isReady())->toBeTrue()->and($question->explain)->not->toBeNull()->and($question->tag)->not->toBeNull()
            ->and(TestQuestion::fromArray($question->toArray()))->toEqual($question);
    }
})->with(array_keys(SampleTests::all()));
