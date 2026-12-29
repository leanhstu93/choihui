<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\HomeworkPhotoKind;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidHomeworkPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Thêm, thay và xóa ảnh của một bài tập (document/11-goc-cua-con.md mục 12). Tên file do server sinh; lỗi
 * giữa chừng thì xóa các file đã ghi.
 */
final class HomeworkPhotos
{
    /**
     * @param  array<int, UploadedFile>  $files
     * @param  KidHomeworkPhoto|null  $replaces  Ảnh bài làm cũ được thay khi con viết tiếp lên nó
     * @return list<KidHomeworkPhoto>
     *
     * @throws KidsActionException khi vượt số ảnh tối đa hoặc không ghi được file
     */
    public function add(KidHomework $homework, HomeworkPhotoKind $kind, array $files, ?KidHomeworkPhoto $replaces = null): array
    {
        $stored = [];

        try {
            $photos = DB::transaction(function () use ($homework, $kind, $files, $replaces, &$stored): array {
                $locked = KidHomework::query()->lockForUpdate()->findOrFail($homework->id);
                $replaces?->delete();

                if ($locked->photos()->where('kind', $kind)->count() + count($files) > $kind->max()) {
                    throw new KidsActionException("Mỗi bài có tối đa {$kind->max()} {$kind->label()}.");
                }

                $photos = [];

                foreach ($files as $file) {
                    $path = $file->store("kids/{$locked->user_id}", KidHomeworkPhoto::DISK);

                    if ($path === false) {
                        throw new KidsActionException('Không lưu được ảnh, vui lòng thử lại.');
                    }

                    $stored[] = $path;
                    $photos[] = $locked->photos()->create(['kind' => $kind, 'path' => $path]);
                }

                return $photos;
            });
        } catch (Throwable $exception) {
            Storage::disk(KidHomeworkPhoto::DISK)->delete($stored);

            throw $exception;
        }

        if ($replaces !== null) {
            Storage::disk(KidHomeworkPhoto::DISK)->delete($replaces->path);
        }

        return $photos;
    }

    /**
     * Xoay ảnh chụp nằm ngang 90 độ theo chiều kim đồng hồ, ghi thành file mới.
     *
     * @throws KidsActionException khi không đọc được ảnh
     */
    public function rotate(KidHomeworkPhoto $photo): void
    {
        $disk = Storage::disk(KidHomeworkPhoto::DISK);
        $image = extension_loaded('gd') ? @imagecreatefromstring((string) $disk->get($photo->path)) : false;
        $rotated = $image === false ? false : imagerotate($image, 270, 0);

        if ($rotated === false) {
            throw new KidsActionException('Không xoay được ảnh này. Bạn chụp lại giúp nhé.');
        }

        ob_start();
        imagejpeg($rotated, null, 88);
        $path = dirname($photo->path).'/'.Str::random(40).'.jpg';
        $old = $photo->path;

        if (! $disk->put($path, (string) ob_get_clean())) {
            throw new KidsActionException('Không lưu được ảnh, vui lòng thử lại.');
        }

        $photo->forceFill(['path' => $path])->save();
        $disk->delete($old);
    }

    public function delete(KidHomeworkPhoto $photo): void
    {
        $photo->delete();
        Storage::disk(KidHomeworkPhoto::DISK)->delete($photo->path);
    }
}
