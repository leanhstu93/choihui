<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\HomeworkPhotos;
use App\Actions\Kids\SaveKidHomework;
use App\Enums\Kids\HomeworkPhotoKind;
use App\Enums\Kids\HomeworkReview;
use App\Exceptions\KidsActionException;
use App\Http\Requests\StorePhotosRequest;
use App\Models\Kids\KidHomework;
use App\Models\Kids\KidProfile;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\WithFileUploads;

/**
 * Bố mẹ xem một bài tập: ảnh đề, ảnh bài làm, chấm Đạt / Làm lại (document/11-goc-cua-con.md mục 12).
 */
#[Layout('layouts.app')]
#[Title('Chấm bài')]
class KidHomeworkPage extends ParentPage
{
    use WithFileUploads;

    #[Locked]
    public string $homeworkId = '';

    /** Nhóm ảnh đang tải lên; trình duyệt đặt ngay trước khi gửi. */
    public string $uploadKind = 'bai';

    /** @var array<int, UploadedFile> */
    public array $photos = [];

    public string $note = '';

    public function mount(KidProfile $kidProfile, string $homeworkId = ''): void
    {
        parent::mount($kidProfile);
        $this->homeworkId = $homeworkId;
        $this->note = (string) $this->homework()->review_note;
    }

    public function updatedPhotos(HomeworkPhotos $homeworkPhotos): void
    {
        $kind = HomeworkPhotoKind::tryFrom($this->uploadKind) ?? HomeworkPhotoKind::Bai;
        $homework = $this->homework();
        $files = $this->photos;
        $this->reset('photos');
        $this->resetValidation();
        StorePhotosRequest::makeValidator(['photos' => $files], $kind->max() - $homework->photos()->where('kind', $kind)->count(), $kind->max())->validate();

        try {
            $homeworkPhotos->add($homework, $kind, $files);
        } catch (KidsActionException $exception) {
            $this->addError('photos', $exception->getMessage());
        }
    }

    public function deletePhoto(string $id, HomeworkPhotos $homeworkPhotos): void
    {
        $homeworkPhotos->delete($this->homework()->photos()->findOrFail($id));
    }

    public function rotatePhoto(string $id, HomeworkPhotos $homeworkPhotos): void
    {
        $this->resetValidation();

        try {
            $homeworkPhotos->rotate($this->homework()->photos()->findOrFail($id));
        } catch (KidsActionException $exception) {
            $this->addError('photos', $exception->getMessage());
        }
    }

    public function review(string $result, SaveKidHomework $saveHomework): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:300']], attributes: ['note' => 'lời nhắn']);
        $saveHomework->review($this->homework(), HomeworkReview::from($result), trim($this->note) ?: null);
    }

    public function deleteHomework(SaveKidHomework $saveHomework): void
    {
        $saveHomework->delete($this->homework());
        $this->redirectRoute('kids.school', $this->kidId, navigate: true);
    }

    public function render(): View
    {
        $homework = $this->homework();

        return view('livewire.kids.kid-homework-page', [
            'kid' => $this->kid(),
            'homework' => $homework,
            'photosByKind' => $homework->photos()->oldest()->oldest('id')->get()->groupBy(fn ($photo): string => $photo->kind->value),
            'today' => CarbonImmutable::today(),
        ]);
    }

    private function homework(): KidHomework
    {
        return $this->kid()->homework()->findOrFail($this->homeworkId);
    }
}
