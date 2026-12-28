<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidSkill;
use InvalidArgumentException;
use Random\Randomizer;

/**
 * Ghép một lượt luyện 10 câu: tối đa 3 câu ôn, còn lại câu mới chia đều cho các dạng đang bật,
 * dạng yếu nhất được câu dư (document/11-goc-cua-con.md mục 4).
 */
final readonly class LessonPlanner
{
    public const int QUESTIONS = 10;

    public const int MAX_REVIEWS = 3;

    private const int MAX_TRIES = 200;

    private QuestionMaker $maker;

    public function __construct(private Randomizer $random)
    {
        $this->maker = new QuestionMaker($random);
    }

    /**
     * @param  list<array{skill: KidSkill, key: string}>  $dueReviews  Hạn cũ nhất trước, chỉ thuộc dạng đang bật
     * @param  list<KidSkill>  $enabled
     * @param  array<string, float>  $accuracy  Tỉ lệ đúng lần đầu theo dạng; dạng chưa làm thì không có
     * @return list<array{skill: KidSkill, key: string, review: bool}>
     */
    public function plan(array $dueReviews, array $enabled, array $accuracy): array
    {
        if ($enabled === []) {
            throw new InvalidArgumentException('Phải bật ít nhất một dạng toán.');
        }

        $lesson = [];

        foreach (array_slice($dueReviews, 0, self::MAX_REVIEWS) as $review) {
            $lesson[$review['key']] = [...$review, 'review' => true];
        }

        usort($enabled, fn (KidSkill $a, KidSkill $b): int => ($accuracy[$a->value] ?? 0.0) <=> ($accuracy[$b->value] ?? 0.0));

        for ($index = 0; count($lesson) < self::QUESTIONS; $index++) {
            $skill = $enabled[$index % count($enabled)];

            for ($try = 0; $try < self::MAX_TRIES; $try++) {
                $key = $this->maker->make($skill, $enabled)->key;

                if (! isset($lesson[$key])) {
                    $lesson[$key] = ['skill' => $skill, 'key' => $key, 'review' => false];

                    break;
                }
            }
        }

        return $this->random->shuffleArray(array_values($lesson));
    }
}
