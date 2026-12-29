<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Domain\Kids\TestQuestion;
use App\Models\Kids\KidProfile;

/**
 * Nhãn lỗi con hay sai khi làm đề trong 30 ngày (document/11-goc-cua-con.md mục 13).
 */
final class KidTestStats
{
    /**
     * @return list<array{tag: string, wrong: int, total: int}> Sai nhiều nhất trước, tối đa 5 nhãn
     */
    public function weakTags(KidProfile $profile): array
    {
        $tags = [];

        foreach ($profile->testAttempts()->where('finished_at', '>=', now()->subDays(30))->get() as $attempt) {
            foreach ($attempt->answers as $index => $answer) {
                $question = $attempt->questions[$index];
                $tag = $question['tag'];

                if ($tag !== null) {
                    $tags[$tag] ??= ['tag' => $tag, 'wrong' => 0, 'total' => 0];
                    $tags[$tag]['total']++;
                    $tags[$tag]['wrong'] += TestQuestion::fromArray($question)->isCorrect($answer) ? 0 : 1;
                }
            }
        }

        $tags = array_filter($tags, fn (array $row): bool => $row['wrong'] > 0);
        usort($tags, fn (array $a, array $b): int => [$b['wrong'], $a['total']] <=> [$a['wrong'], $b['total']]);

        return array_slice($tags, 0, 5);
    }
}
