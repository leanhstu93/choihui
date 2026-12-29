<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Môn của đề bố mẹ nhập (document/11-goc-cua-con.md mục 13).
 */
enum KidTestSubject: string
{
    case Toan = 'toan';
    case TiengViet = 'tieng_viet';
    case TiengAnh = 'tieng_anh';
    case TinHoc = 'tin_hoc';
    case Khac = 'khac';

    public function label(): string
    {
        return match ($this) {
            self::Toan => 'Toán',
            self::TiengViet => 'Tiếng Việt',
            self::TiengAnh => 'Tiếng Anh',
            self::TinHoc => 'Tin học',
            self::Khac => 'Môn khác',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Toan => '🔢',
            self::TiengViet => '📖',
            self::TiengAnh => '🔤',
            self::TinHoc => '💻',
            self::Khac => '📋',
        };
    }

    public function language(): string
    {
        return $this === self::TiengAnh ? 'en' : 'vi';
    }
}
