<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Môn con luyện trong app (document/11-goc-cua-con.md mục 10).
 */
enum KidSubject: string
{
    case Toan = 'toan';
    case TiengViet = 'tieng_viet';
    case TiengAnh = 'tieng_anh';

    public function label(): string
    {
        return match ($this) {
            self::Toan => 'Toán',
            self::TiengViet => 'Tiếng Việt',
            self::TiengAnh => 'Tiếng Anh',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Toan => '🔢',
            self::TiengViet => '📖',
            self::TiengAnh => '🔤',
        };
    }
}
