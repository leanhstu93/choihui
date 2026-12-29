<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\HomeworkPhotos;
use App\Actions\Kids\SaveKidHomework;
use App\Enums\Kids\HomeworkPhotoKind;
use App\Enums\Kids\HomeworkReview;
use App\Models\Kids\KidHomework;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

/**
 * Con xem đề, viết lên đề hoặc chụp bài làm trên giấy rồi nộp (document/11-goc-cua-con.md mục 12).
 */
#[Layout('layouts.kids')]
#[Title('Làm bài tập')]
class HomeworkPage extends KidPage
{
    #[Locked]
    public string $homeworkId = '';

    public function mount(string $homeworkId): void
    {
        $this->homeworkId = $homeworkId;
        $this->homework();
    }

    public function finish(SaveKidHomework $saveHomework): void
    {
        $homework = $this->homework();

        if ($homework->review !== HomeworkReview::Dat) {
            $saveHomework->mark($homework, true);
        }

        $this->redirectRoute('kids.play.school');
    }

    public function deletePhoto(string $id, HomeworkPhotos $homeworkPhotos): void
    {
        $homework = $this->homework();

        if ($homework->review !== HomeworkReview::Dat) {
            $homeworkPhotos->delete($homework->photos()->where('kind', HomeworkPhotoKind::Bai)->findOrFail($id));
        }
    }

    public function render(): View
    {
        $homework = $this->homework();
        $photos = $homework->photos()->oldest()->oldest('id')->get();

        return view('livewire.kids.play.homework-page', [
            'homework' => $homework,
            'sheets' => $photos->where('kind', HomeworkPhotoKind::De)->values(),
            'works' => $photos->where('kind', HomeworkPhotoKind::Bai)->values(),
            'locked' => $homework->review === HomeworkReview::Dat,
            'today' => CarbonImmutable::today(),
        ]);
    }

    private function homework(): KidHomework
    {
        return $this->kid()->homework()->findOrFail($this->homeworkId);
    }
}
