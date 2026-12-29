<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\DrawingStrokes;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidDrawing;
use App\Models\Kids\KidProfile;
use Illuminate\Support\Facades\DB;

/**
 * Lưu một trang nhật ký vẽ (document/11-goc-cua-con.md mục 11). Khóa do trình duyệt đặt, nên gửi lại khi mất mạng
 * không ra hai bức giống nhau.
 */
final class SaveKidDrawing
{
    public function handle(KidProfile $profile, string $clientKey, string $mood, mixed $strokes): KidDrawing
    {
        if (! isset(KidDrawing::MOODS[$mood]) || ! DrawingStrokes::isValid($strokes)) {
            throw new KidsActionException('Bức tranh này chưa lưu được. Con thử lại nhé.');
        }

        return DB::transaction(function () use ($profile, $clientKey, $mood, $strokes): KidDrawing {
            StarLedger::lock($profile->id);
            $existing = $profile->drawings()->where('client_key', $clientKey)->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($profile->drawings()->count() >= KidDrawing::MAX_PER_KID) {
                throw new KidsActionException('Nhật ký đầy rồi. Con xóa một tranh cũ, hoặc nhờ bố mẹ nhé.');
            }

            return $profile->drawings()->create(['client_key' => $clientKey, 'drawn_on' => now()->toImmutable()->startOfDay(), 'mood' => $mood, 'strokes' => $strokes]);
        });
    }

    public function delete(KidDrawing $drawing): void
    {
        $drawing->delete();
    }
}
