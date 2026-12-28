<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Lý do một dòng trong sổ cái sao (document/11-goc-cua-con.md K11).
 */
enum KidStarKind: string
{
    case LuyenTap = 'luyen_tap';
    case ThuongTuan = 'thuong_tuan';
    case Tang = 'tang';
    case DoiQua = 'doi_qua';
    case HoanSao = 'hoan_sao';

    public function label(): string
    {
        return match ($this) {
            self::LuyenTap => 'Luyện tập',
            self::ThuongTuan => 'Học đủ 5 ngày trong tuần',
            self::Tang => 'Bố mẹ tặng',
            self::DoiQua => 'Đổi quà',
            self::HoanSao => 'Hoàn sao',
        };
    }
}
