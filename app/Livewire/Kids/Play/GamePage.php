<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Domain\Kids\MemoryDeck;
use App\Queries\Kids\KidPlayTime;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Game lật thẻ (document/11-goc-cua-con.md BE-13). Ván mới và giờ chơi do KidPlayController giữ.
 */
#[Layout('layouts.kids')]
#[Title('Lật thẻ')]
class GamePage extends KidPage
{
    public function render(KidPlayTime $playTime): View
    {
        $kid = $this->kid();

        return view('livewire.kids.play.game-page', [
            'play' => $playTime->status($kid),
            'pairOptions' => MemoryDeck::PAIRS,
            'canUseCalculations' => MemoryDeck::canUseCalculations($kid->enabledSkills()),
        ]);
    }
}
