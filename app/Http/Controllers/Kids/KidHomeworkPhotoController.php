<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kids;

use App\Actions\Kids\HomeworkPhotos;
use App\Enums\Kids\HomeworkPhotoKind;
use App\Enums\Kids\HomeworkReview;
use App\Exceptions\KidsActionException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Http\Requests\StorePhotosRequest;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidHomeworkPhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ảnh đề và ảnh bài làm (document/11-goc-cua-con.md mục 12). Chế độ trẻ em chặn đường tải file của Livewire,
 * nên con gửi ảnh qua đây.
 */
class KidHomeworkPhotoController extends Controller
{
    public function show(KidHomeworkPhoto $kidHomeworkPhoto): BinaryFileResponse
    {
        Gate::authorize('view', $kidHomeworkPhoto);

        return $this->file($kidHomeworkPhoto);
    }

    /**
     * Trong /be: chỉ ảnh của đúng bé đang dùng máy, không cho xem của anh chị em.
     */
    public function play(Request $request, string $photoId): BinaryFileResponse
    {
        $kid = ConfineToKidMode::profile($request) ?? abort(404);

        return $this->file(KidHomeworkPhoto::query()
            ->whereHas('homework', fn (Builder $query) => $query->where('kid_profile_id', $kid->id))
            ->findOrFail($photoId));
    }

    public function store(Request $request, string $homeworkId, HomeworkPhotos $photos): JsonResponse
    {
        $kid = ConfineToKidMode::profile($request) ?? abort(409, 'Hồ sơ của con không còn.');
        $request->validate(
            ['photo' => ['required', ...StorePhotosRequest::rulesFor(1)['photos.*']], 'replaces' => ['nullable', 'string']],
            ['photo.*' => 'Ảnh này không gửi được. Con chụp lại nhé.'],
        );

        /** @var KidHomework $homework */
        $homework = $kid->homework()->findOrFail($homeworkId);

        if ($homework->review === HomeworkReview::Dat) {
            return response()->json(['message' => 'Bài này bố mẹ chấm Đạt rồi.'], 422);
        }

        /** @var UploadedFile $file */
        $file = $request->file('photo');
        $replaces = $request->filled('replaces') ? $homework->photos()->where('kind', HomeworkPhotoKind::Bai)->find($request->string('replaces')->toString()) : null;

        try {
            [$photo] = $photos->add($homework, HomeworkPhotoKind::Bai, [$file], $replaces);
        } catch (KidsActionException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['id' => $photo->id, 'url' => $photo->url('kids.play.homework.photo')]);
    }

    private function file(KidHomeworkPhoto $photo): BinaryFileResponse
    {
        $disk = Storage::disk(KidHomeworkPhoto::DISK);
        abort_unless($disk->exists($photo->path), 404);

        return response()->file($disk->path($photo->path), ['X-Content-Type-Options' => 'nosniff'])->setPrivate()->setMaxAge(3600);
    }
}
