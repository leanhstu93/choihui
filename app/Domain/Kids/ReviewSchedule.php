<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use DateTimeImmutable;

/**
 * Lịch ôn câu sai: sau 1, 3 rồi 7 ngày (document/11-goc-cua-con.md K9, mục 5).
 */
final class ReviewSchedule
{
    public const array DAYS = [1 => 1, 2 => 3, 3 => 7];

    /**
     * @param  int  $stage  Bậc hiện tại 1–3, hoặc 0 khi câu chưa có trong danh sách ôn
     * @return array{stage: int, dueOn: DateTimeImmutable}|null null là đã thuộc
     */
    public static function next(int $stage, bool $correct, DateTimeImmutable $today): ?array
    {
        $nextStage = $correct ? $stage + 1 : 1;

        if (! isset(self::DAYS[$nextStage])) {
            return null;
        }

        return ['stage' => $nextStage, 'dueOn' => $today->setTime(0, 0)->modify('+'.self::DAYS[$nextStage].' days')];
    }
}
