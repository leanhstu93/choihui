<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Models\Kids\KidHomework;
use App\Models\Kids\KidProfile;
use Carbon\CarbonImmutable;

/**
 * Bài tập về nhà: thêm, đánh dấu xong, xóa (document/11-goc-cua-con.md mục 10).
 */
final class SaveKidHomework
{
    public function handle(KidProfile $profile, string $title, CarbonImmutable $dueOn): KidHomework
    {
        return $profile->homework()->create(['title' => $title, 'due_on' => $dueOn]);
    }

    public function mark(KidHomework $homework, bool $done): void
    {
        $homework->forceFill(['done_at' => $done ? ($homework->done_at ?? now()) : null])->save();
    }

    public function delete(KidHomework $homework): void
    {
        $homework->delete();
    }
}
