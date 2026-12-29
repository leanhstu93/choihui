<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\SaveKidDrawing;
use App\Models\Kids\KidDrawing;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Nhật ký vẽ: xem lại các tranh đã vẽ (document/11-goc-cua-con.md mục 11).
 */
#[Layout('layouts.kids')]
#[Title('Nhật ký vẽ')]
class DiaryPage extends KidPage
{
    private const int PAGE = 9;

    public int $shown = self::PAGE;

    public string $deletingId = '';

    public function more(): void
    {
        $this->shown = min(KidDrawing::MAX_PER_KID, $this->shown + self::PAGE);
    }

    public function askDelete(string $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(SaveKidDrawing $saveDrawing): void
    {
        $saveDrawing->delete($this->kid()->drawings()->findOrFail($this->deletingId));
        $this->deletingId = '';
    }

    public function render(): View
    {
        $kid = $this->kid();

        return view('livewire.kids.play.diary-page', [
            'drawings' => $kid->drawings()->latest('drawn_on')->latest('id')->limit(max(1, $this->shown))->get(),
            'total' => $kid->drawings()->count(),
        ]);
    }
}
