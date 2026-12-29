<?php

declare(strict_types=1);

use App\Domain\Kids\MathTopics;
use App\Domain\Kids\Question;
use App\Domain\Kids\QuestionMaker;
use App\Domain\Kids\VietnameseNumber;
use App\Domain\Kids\WordProblems;
use App\Enums\Kids\KidSkill;
use Random\Engine\Mt19937;
use Random\Randomizer;

/*
 * Các dạng toán thêm sau (document/11-goc-cua-con.md mục 15).
 */

const TOPIC_SKILLS = [KidSkill::CauTaoSo, KidSkill::DaySo, KidSkill::TimSo, KidSkill::HaiPhep, KidSkill::DoLuong, KidSkill::TienViet, KidSkill::Lich, KidSkill::HinhHoc];

test('every new maths skill makes valid, varied questions', function (KidSkill $skill, bool $large) {
    $maker = new QuestionMaker(new Randomizer(new Mt19937(2027)));
    $keys = [];

    foreach (range(1, 1500) as $try) {
        $question = $maker->make($skill, $large ? [KidSkill::CongTru100] : []);
        $keys[$question->key] = true;

        expect(strlen($question->key))->toBeLessThanOrEqual(40)
            ->and(mb_strlen($question->answer))->toBeLessThanOrEqual(30)
            ->and($question->isCorrect($question->answer))->toBeTrue()
            ->and($question->prompt.$question->solution.$question->hint)->not->toMatch('/[\[\]{}|]/')
            ->and($question->solution)->not->toContain('…');

        if ($question->kind === 'number') {
            expect((int) $question->answer)->toBeBetween(0, 1000);
        } else {
            expect(array_unique($question->choices))->toContain($question->answer)->and(count($question->choices))->toBeBetween(3, 4);
        }

        if ($question->figure !== null) {
            expect(simplexml_load_string($question->figure))->not->toBeFalse();
        }
    }

    expect(count($keys))->toBeGreaterThan(40);
})->with(array_map(fn (KidSkill $skill): array => [$skill], TOPIC_SKILLS))->with([true, false]);

test('a topic key rebuilds the question and its answer', function (string $key, string $answer) {
    expect(Question::fromKey($key)->answer)->toBe($answer);
})->with([
    ['m:ghep:3:0:5', '305'], ['m:doc:405', '405'], ['m:hang:1:345', '4'], ['m:tong:1:345', '40'],
    ['m:truoc:300', '299'], ['m:sau:299', '300'], ['m:tang:5:5', '20'], ['m:giam:100:10', '70'],
    ['m:lon:345-354-435-453', '453'], ['m:be:345-354-435-453', '345'],
    ['m:tim:0:7:8', '7'], ['m:tim:1:7:8', '8'], ['m:tim:2:7:8', '15'], ['m:tim:3:7:8', '8'],
    ['m:hai:0:35:20:15', '40'], ['m:hai:2:35:20:15', '30'],
    ['m:doi:0:0:3', '30'], ['m:doi:1:2:4', '4'], ['m:doi:0:3:1', '1000'], ['m:don:0:0:25:17', '42'], ['m:don:1:1:25:17', '25'],
    ['m:tien:50-20-5', '75'], ['m:thoi:0:50:32', '18'],
    ['m:thang:0:31:12', 'thứ Sáu'], ['m:thang:6:30:1', 'Chủ nhật'], ['m:nua:5:3', 'thứ Ba'], ['m:tuan:1:5', '12'], ['m:gio:15', '3'], ['m:nho:0', '7'],
    ['m:ten:khoi_tru:0', 'khối trụ'], ['m:dem:t:tvtot', '3'], ['m:gap:3-4-5', '12'], ['m:vat:0', 'khối cầu'],
]);

test('the calendar agrees with real dates', function () {
    // Tháng 12/2026 bắt đầu vào thứ Ba (lệch 1), có 31 ngày.
    foreach (range(1, 31) as $day) {
        $weekday = (int) (new DateTimeImmutable("2026-12-{$day}"))->format('N');
        expect(Question::fromKey("m:thang:1:31:{$day}")->answer)->toBe(['thứ Hai', 'thứ Ba', 'thứ Tư', 'thứ Năm', 'thứ Sáu', 'thứ Bảy', 'Chủ nhật'][$weekday - 1]);
    }
});

test('a malformed topic key is rejected', function (string $key) {
    Question::fromKey($key);
})->throws(InvalidArgumentException::class)->with([
    'm', 'm:', 'm:la:1', 'm:ghep:0:1:2', 'm:ghep:3:4', 'm:doc:99', 'm:tong:1:305', 'm:hai:0:10:5:90', 'm:hai:2:5:9:1', 'm:doi:0:3:2', 'm:tien:3-4', 'm:tien:50', 'm:thoi:0:20:50',
    'm:thang:7:31:1', 'm:thang:0:31:32', 'm:gio:12', 'm:ten:<b>:0', 'm:ten:tron:5', 'm:dem:t:xxxx', 'm:dem:x:tttt', 'm:gap:0-3', 'm:vat:99', 'm:uoc:99', 'm:lon:3-3-4-5', 'm:sau:-1',
]);

test('numbers are read like the grade 2 textbook', function (int $number, string $words) {
    expect(VietnameseNumber::read($number))->toBe($words);
})->with([
    [0, 'không'], [5, 'năm'], [10, 'mười'], [11, 'mười một'], [14, 'mười bốn'], [15, 'mười lăm'], [21, 'hai mươi mốt'], [24, 'hai mươi tư'], [55, 'năm mươi lăm'],
    [100, 'một trăm'], [405, 'bốn trăm linh năm'], [310, 'ba trăm mười'], [999, 'chín trăm chín mươi chín'], [1000, 'một nghìn'],
]);

test('banks have no duplicate and every word problem uses both numbers', function () {
    foreach ([MathTopics::ESTIMATES, MathTopics::SOLIDS] as $bank) {
        expect(array_unique($bank))->toHaveCount(count($bank));
    }

    foreach (WordProblems::TEMPLATES as $templates) {
        expect(array_unique($templates))->toHaveCount(count($templates));

        foreach ($templates as $template) {
            expect(substr_count($template, '{a}'))->toBe(1)->and(substr_count($template, '{b}'))->toBe(1)->and($template)->toEndWith('?');
        }
    }
});
