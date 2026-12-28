<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidSkill;
use Random\Randomizer;

/**
 * Xếp bài cho game lật thẻ (document/11-goc-cua-con.md BE-13): cặp hình giống nhau, hoặc phép tính
 * đi với kết quả. Các kết quả trong một ván luôn khác nhau để mỗi thẻ chỉ có một bạn.
 */
final readonly class MemoryDeck
{
    public const array PAIRS = [6, 8, 10];

    private const array PICTURES = ['🐱', '🐶', '🐰', '🦊', '🐼', '🐯', '🐸', '🦄', '🐧', '🐢', '🍎', '🍌', '🍉', '🍓', '🚗', '🚀', '⚽', '🌈', '🌻', '🎈'];

    private const array CALCULATION_SKILLS = [KidSkill::CongTru20, KidSkill::CongTru100, KidSkill::CongTru1000, KidSkill::Nhan, KidSkill::Chia];

    private const int MAX_TRIES = 2000;

    public function __construct(private Randomizer $random) {}

    /**
     * @param  list<KidSkill>  $enabled
     */
    public static function canUseCalculations(array $enabled): bool
    {
        return self::calculationSkills($enabled) !== [];
    }

    /**
     * @return list<array{pair: int, text: string}>
     */
    public function pictures(int $pairs): array
    {
        $cards = [];

        foreach (array_slice($this->random->shuffleArray(self::PICTURES), 0, $pairs) as $pair => $picture) {
            $cards[] = ['pair' => $pair, 'text' => $picture];
            $cards[] = ['pair' => $pair, 'text' => $picture];
        }

        return $this->random->shuffleArray($cards);
    }

    /**
     * Dạng đang bật không đủ kết quả khác nhau thì ván ít cặp hơn.
     *
     * @param  list<KidSkill>  $enabled
     * @return list<array{pair: int, text: string}>
     */
    public function calculations(int $pairs, array $enabled): array
    {
        $skills = self::calculationSkills($enabled) ?: [KidSkill::CongTru20];
        $maker = new QuestionMaker($this->random);
        $prompts = [];

        for ($try = 0; $try < self::MAX_TRIES && count($prompts) < $pairs; $try++) {
            $question = $maker->make($skills[$try % count($skills)]);
            $prompts[$question->answer] ??= $question->prompt;
        }

        $cards = [];
        $pair = 0;

        foreach ($prompts as $answer => $prompt) {
            $cards[] = ['pair' => $pair, 'text' => $prompt];
            $cards[] = ['pair' => $pair++, 'text' => (string) $answer];
        }

        return $this->random->shuffleArray($cards);
    }

    /**
     * @param  list<KidSkill>  $enabled
     * @return list<KidSkill>
     */
    private static function calculationSkills(array $enabled): array
    {
        return array_values(array_filter($enabled, fn (KidSkill $skill): bool => in_array($skill, self::CALCULATION_SKILLS, true)));
    }
}
