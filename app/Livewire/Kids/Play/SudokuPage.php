<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Domain\Kids\SudokuMaker;
use App\Queries\Kids\KidPlayTime;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Sudoku 4×4 (document/11-goc-cua-con.md mục 11). Đề và giờ chơi do KidPlayController giữ.
 */
#[Layout('layouts.kids')]
#[Title('Sudoku')]
class SudokuPage extends KidPage
{
    public function render(KidPlayTime $playTime): View
    {
        return view('livewire.kids.play.sudoku-page', ['play' => $playTime->status($this->kid()), 'levels' => array_combine(SudokuMaker::BLANKS, ['Dễ', 'Vừa', 'Khó'])]);
    }
}
