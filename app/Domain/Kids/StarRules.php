<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Số sao kiếm được (document/11-goc-cua-con.md K10, mục 5).
 */
final class StarRules
{
    public const int FINISH_BONUS = 2;

    public const int DAILY_LIMIT = 40;

    public const int WEEKLY_BONUS = 10;

    public const int WEEKLY_DAYS = 5;

    /**
     * Sao của một lượt đã làm xong, chặn ở mức tối đa trong ngày.
     */
    public static function forLesson(int $firstTryCorrect, int $earnedToday): int
    {
        return max(0, min($firstTryCorrect + self::FINISH_BONUS, self::DAILY_LIMIT - $earnedToday));
    }
}
