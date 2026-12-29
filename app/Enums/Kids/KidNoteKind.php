<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Loại nhận xét của cô (document/11-goc-cua-con.md mục 10).
 */
enum KidNoteKind: string
{
    case Khen = 'khen';
    case CoGang = 'co_gang';
    case DanDo = 'dan_do';

    public function label(): string
    {
        return match ($this) {
            self::Khen => 'Cô khen',
            self::CoGang => 'Cần cố gắng',
            self::DanDo => 'Cô dặn',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Khen => '🌟',
            self::CoGang => '🌱',
            self::DanDo => '📌',
        };
    }
}
