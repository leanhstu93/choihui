<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Ảnh của một bài tập về nhà (document/11-goc-cua-con.md mục 12).
 */
enum HomeworkPhotoKind: string
{
    case De = 'de';
    case Bai = 'bai';

    public function label(): string
    {
        return match ($this) {
            self::De => 'ảnh đề',
            self::Bai => 'ảnh bài làm',
        };
    }

    public function max(): int
    {
        return match ($this) {
            self::De => 6,
            self::Bai => 10,
        };
    }
}
