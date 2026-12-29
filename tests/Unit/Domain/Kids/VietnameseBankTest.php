<?php

declare(strict_types=1);

use App\Domain\Kids\Question;
use App\Domain\Kids\VietnameseBank;
use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidSubject;

/*
 * Ngân hàng câu hỏi Tiếng Việt (document/11-goc-cua-con.md mục 10).
 */

test('every Vietnamese skill has a hint and enough well-formed questions for a lesson', function (KidSkill $skill) {
    $items = VietnameseBank::ITEMS[$skill->value];
    expect(count($items))->toBeGreaterThanOrEqual(25)->and(VietnameseBank::HINTS)->toHaveKey($skill->value);

    $solutions = [];
    foreach (array_keys($items) as $index) {
        $question = Question::fromKey("tv:{$skill->value}:{$index}");
        $solutions[] = $question->solution;

        expect($question->kind)->toBe('choice')
            ->and($question->prompt)->toContain('…')
            ->and(array_unique($question->choices))->toHaveCount($skill === KidSkill::DienTu ? 3 : 2)->toContain($question->answer)
            ->and($question->isCorrect($question->answer))->toBeTrue()
            ->and($question->solution)->not->toMatch('/[\[\]|…]/');
    }
    expect(array_unique($solutions))->toHaveCount(count($items));
})->with(array_values(array_filter(KidSkill::cases(), fn (KidSkill $skill) => $skill->subject() === KidSubject::TiengViet)));

test('a question outside the bank is rejected', function (string $key) {
    Question::fromKey($key);
})->throws(InvalidArgumentException::class)->with(['tv:l_n:999', 'tv:nhan:0', 'tv:l_n', 'tv:l_n:x']);
