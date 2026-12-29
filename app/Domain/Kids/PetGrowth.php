<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Thú nuôi lớn dần theo số lần được cho ăn (document/11-goc-cua-con.md mục 11). Thú không đói, không
 * ốm, không bỏ đi: con nghỉ vài hôm quay lại vẫn thấy bạn ấy vui.
 */
final class PetGrowth
{
    /** Từ bao nhiêu bữa => [tên giai đoạn, món đồ đeo]. */
    private const array STAGES = [0 => ['Quả trứng', ''], 1 => ['Mới nở', ''], 5 => ['Đang lớn', ''], 12 => ['Lanh lợi', '🎀'], 25 => ['Trưởng thành', '🎩'], 50 => ['Siêu cấp', '👑']];

    /**
     * @return array{level: int, name: string, accessory: string, next: int|null} next: còn mấy bữa nữa thì lớn thêm
     */
    public static function stage(int $meals): array
    {
        $level = 0;
        $current = self::STAGES[0];
        $next = null;

        foreach (array_keys(self::STAGES) as $index => $needed) {
            if ($meals < $needed) {
                $next = $needed - $meals;

                break;
            }

            $level = $index;
            $current = self::STAGES[$needed];
        }

        return ['level' => $level, 'name' => $current[0], 'accessory' => $current[1], 'next' => $next];
    }
}
