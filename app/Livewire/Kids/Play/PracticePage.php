<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\StartPractice;
use App\Queries\Kids\PracticeSheet;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

/**
 * Lượt luyện 10 câu (document/11-goc-cua-con.md BE-11, BE-12). Trả lời gửi qua KidPlayController.
 */
#[Layout('layouts.kids')]
#[Title('Học Toán')]
class PracticePage extends KidPage
{
    #[Locked]
    public string $practiceSessionId = '';

    public function mount(StartPractice $startPractice): void
    {
        $this->practiceSessionId = $startPractice->handle($this->kid())->id;
    }

    public function render(PracticeSheet $sheet): View
    {
        $kid = $this->kid();

        return view('livewire.kids.play.practice-page', [
            'kid' => $kid,
            'questions' => $sheet->for($kid->practiceSessions()->findOrFail($this->practiceSessionId)),
        ]);
    }
}
