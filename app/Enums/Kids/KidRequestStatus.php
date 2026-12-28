<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Trạng thái một yêu cầu đổi quà (document/11-goc-cua-con.md K12).
 */
enum KidRequestStatus: string
{
    case Cho = 'cho';
    case DaTrao = 'da_trao';
    case DeSau = 'de_sau';

    public function label(): string
    {
        return match ($this) {
            self::Cho => 'Đang chờ',
            self::DaTrao => 'Đã trao',
            self::DeSau => 'Để sau',
        };
    }
}
