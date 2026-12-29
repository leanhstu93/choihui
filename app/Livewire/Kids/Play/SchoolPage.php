<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\SaveKidHomework;
use App\Enums\Kids\HomeworkReview;
use App\Queries\Kids\SchoolBag;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Con xem bài tập và tự soạn cặp cho buổi học tới (document/11-goc-cua-con.md mục 10).
 */
#[Layout('layouts.kids')]
#[Title('Chuẩn bị đi học')]
class SchoolPage extends KidPage
{
    public function mark(string $id, bool $done, SaveKidHomework $saveHomework): void
    {
        $homework = $this->kid()->homework()->findOrFail($id);

        // Bố mẹ đã chấm Đạt thì con không đổi lại được.
        if ($homework->review !== HomeworkReview::Dat) {
            $saveHomework->mark($homework, $done);
        }
    }

    public function render(SchoolBag $bag): View
    {
        $kid = $this->kid();
        $today = CarbonImmutable::today();

        return view('livewire.kids.play.school-page', [
            'kid' => $kid,
            'today' => $today,
            'homework' => $bag->openHomework($kid),
            'doneToday' => $kid->homework()->where('done_at', '>=', $today)->oldest('done_at')->get(),
            'next' => $bag->next($kid, $today),
        ]);
    }
}
