<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Kết quả bố mẹ chấm một bài tập về nhà (document/11-goc-cua-con.md mục 12).
 */
enum HomeworkReview: string
{
    case Dat = 'dat';
    case LamLai = 'lam_lai';
}
