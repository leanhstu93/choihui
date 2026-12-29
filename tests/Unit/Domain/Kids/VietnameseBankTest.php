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
            ->and($question->prompt)->not->toMatch('/[\[\]|#]/u')
            ->and(mb_strlen($question->answer))->toBeLessThanOrEqual(30)
            ->and(array_unique($question->choices))->toHaveCount(match ($skill) {
                KidSkill::DienTu, KidSkill::TraiNghia, KidSkill::TuLoai, KidSkill::KieuCau => 3,
                KidSkill::DauCau => 4,
                default => 2,
            })->toContain($question->answer)
            ->and($question->isCorrect($question->answer))->toBeTrue()
            ->and($question->solution)->not->toMatch('/[\[\]|…#▢]/u');
    }
    expect(array_unique($solutions))->toHaveCount(count($items));
})->with(array_values(array_filter(KidSkill::cases(), fn (KidSkill $skill) => $skill->subject() === KidSubject::TiengViet)));

test('a question outside the bank is rejected', function (string $key) {
    Question::fromKey($key);
})->throws(InvalidArgumentException::class)->with(['tv:l_n:999', 'tv:nhan:0', 'tv:l_n', 'tv:l_n:x']);

test('c or k, g or gh, ng or ngh always follow the spelling rule', function (string $skill, string $before) {
    foreach (array_keys(VietnameseBank::ITEMS[$skill]) as $index) {
        $item = VietnameseBank::find($skill, $index);
        preg_match('/…(.)/u', $item['prompt'], $next);
        $frontVowel = in_array(Normalizer::normalize($next[1], Normalizer::FORM_D)[0], ['i', 'e'], true);

        expect($item['answer'] === $before)->toBe($frontVowel, $item['solution']);
    }
})->with([['c_k', 'k'], ['g_gh', 'gh'], ['ng_ngh', 'ngh']]);

test('old questions keep their place, because results are stored by position', function (string $key, string $answer) {
    expect(Question::fromKey($key)->answer)->toBe($answer);
})->with([['tv:l_n:0', 'l'], ['tv:l_n:25', 'n'], ['tv:l_n:29', 'n'], ['tv:ch_tr:25', 'ch'], ['tv:s_x:26', 's'], ['tv:hoi_nga:27', 'sẽ'], ['tv:dien_tu:27', 'dài'], ['en:en_con_vat:hinh:14', 'frog'], ['en:en_gia_dinh:hinh:14', 'tooth'], ['word:3:add:7:5', '12']]);
