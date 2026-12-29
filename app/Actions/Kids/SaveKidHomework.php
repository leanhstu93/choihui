<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\HomeworkReview;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidHomeworkPhoto;
use App\Models\Kids\KidProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Bài tập về nhà: thêm, đánh dấu xong, chấm, xóa (document/11-goc-cua-con.md mục 10, 12).
 */
final class SaveKidHomework
{
    public function handle(KidProfile $profile, string $title, CarbonImmutable $dueOn): KidHomework
    {
        return $profile->homework()->create(['title' => $title, 'due_on' => $dueOn]);
    }

    /**
     * Đổi trạng thái thì bỏ kết quả chấm cũ: nộp lại là chờ chấm lại.
     */
    public function mark(KidHomework $homework, bool $done): void
    {
        if ($done !== ($homework->done_at !== null)) {
            $homework->forceFill(['done_at' => $done ? now() : null, 'review' => null, 'review_note' => null])->save();
        }
    }

    /**
     * Đạt thì tính là xong; Làm lại thì trả bài về danh sách của con kèm lời nhắn.
     */
    public function review(KidHomework $homework, HomeworkReview $review, ?string $note): void
    {
        $homework->forceFill([
            'done_at' => $review === HomeworkReview::Dat ? ($homework->done_at ?? now()) : null,
            'review' => $review,
            'review_note' => $note,
        ])->save();
    }

    public function delete(KidHomework $homework): void
    {
        $paths = DB::transaction(function () use ($homework): array {
            $paths = $homework->photos()->pluck('path')->all();
            $homework->delete();

            return $paths;
        });

        Storage::disk(KidHomeworkPhoto::DISK)->delete($paths);
    }
}
