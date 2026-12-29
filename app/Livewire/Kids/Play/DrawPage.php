<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Domain\Kids\DrawingStrokes;
use App\Models\Kids\KidDrawing;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Bảng vẽ (document/11-goc-cua-con.md mục 11). Tranh gửi qua KidPlayController để mất mạng vẫn gửi lại được.
 */
#[Layout('layouts.kids')]
#[Title('Vẽ tranh')]
class DrawPage extends KidPage
{
    public function render(): View
    {
        return view('livewire.kids.play.draw-page', [
            'isFull' => $this->kid()->drawings()->count() >= KidDrawing::MAX_PER_KID,
            'colors' => DrawingStrokes::COLORS,
            'widths' => DrawingStrokes::WIDTHS,
            'stamps' => DrawingStrokes::STAMPS,
            'moods' => KidDrawing::MOODS,
        ]);
    }
}
