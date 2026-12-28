<?php

declare(strict_types=1);

use App\Domain\Kids\MemoryDeck;
use App\Enums\Kids\KidSkill;
use Random\Engine\Mt19937;
use Random\Randomizer;

/*
 * Game lật thẻ (document/11-goc-cua-con.md BE-13).
 */

test('a picture deck has two identical cards for every pair', function (int $pairs) {
    $cards = (new MemoryDeck(new Randomizer(new Mt19937(7))))->pictures($pairs);

    expect($cards)->toHaveCount($pairs * 2)
        ->and(array_count_values(array_column($cards, 'pair')))->each->toBe(2)
        ->and(array_unique(array_column($cards, 'text')))->toHaveCount($pairs);
})->with(MemoryDeck::PAIRS);

test('a calculation deck never has two calculations with the same result', function (KidSkill $skill) {
    $cards = (new MemoryDeck(new Randomizer(new Mt19937(7))))->calculations(10, [$skill, KidSkill::DongHo]);

    // Mỗi cặp có một phép tính và một kết quả, nên 20 chữ khác nhau nghĩa là không có kết quả trùng.
    expect($cards)->toHaveCount(20)->and(array_unique(array_column($cards, 'text')))->toHaveCount(20);
})->with([KidSkill::CongTru20, KidSkill::CongTru100, KidSkill::CongTru1000, KidSkill::Nhan, KidSkill::Chia]);

test('calculations need a skill whose answer is a number', function () {
    expect(MemoryDeck::canUseCalculations([KidSkill::DongHo, KidSkill::SoSanh, KidSkill::LoiVan]))->toBeFalse()
        ->and(MemoryDeck::canUseCalculations([KidSkill::DongHo, KidSkill::Chia]))->toBeTrue();
});
