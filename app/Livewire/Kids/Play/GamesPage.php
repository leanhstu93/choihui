<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Queries\Kids\KidPlayTime;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Con chọn trò chơi; mọi trò chung một quỹ giờ chơi (document/11-goc-cua-con.md mục 11).
 */
#[Layout('layouts.kids')]
#[Title('Chơi gì nào?')]
class GamesPage extends KidPage
{
    public function render(KidPlayTime $playTime): View
    {
        return view('livewire.kids.play.games-page', ['play' => $playTime->status($this->kid())]);
    }
}
