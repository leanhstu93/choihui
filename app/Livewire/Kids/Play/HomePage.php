<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Queries\Kids\KidPlayTime;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Trang chủ của con: Học · Chơi · Đổi quà (document/11-goc-cua-con.md BE-10).
 */
#[Layout('layouts.kids')]
#[Title('Góc của con')]
class HomePage extends KidPage
{
    public function render(KidPlayTime $playTime): View
    {
        $kid = $this->kid();
        $today = now()->toImmutable()->startOfDay();

        return view('livewire.kids.play.home-page', [
            'kid' => $kid,
            'pet' => $kid->pet()->first(),
            'stars' => $kid->starBalance(),
            'homeworkCount' => $kid->homework()->whereNull('done_at')->count(),
            'hasTimetable' => $kid->timetableDays()->exists(),
            'play' => $playTime->status($kid),
            'hasUnfinishedLesson' => $kid->practiceSessions()->whereNull('finished_at')->where('started_at', '>=', $today)->exists(),
        ]);
    }
}
