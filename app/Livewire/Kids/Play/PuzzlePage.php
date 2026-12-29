<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Domain\Kids\PicturePuzzle;
use App\Queries\Kids\KidPlayTime;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Ghép hình (document/11-goc-cua-con.md mục 11). Ván mới và giờ chơi do KidPlayController giữ.
 */
#[Layout('layouts.kids')]
#[Title('Ghép hình')]
class PuzzlePage extends KidPage
{
    public function render(KidPlayTime $playTime): View
    {
        return view('livewire.kids.play.puzzle-page', ['play' => $playTime->status($this->kid()), 'pictures' => PicturePuzzle::PICTURES, 'sizes' => PicturePuzzle::SIZES]);
    }
}
