<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\StartPractice;
use App\Enums\Kids\KidSubject;
use App\Exceptions\KidsActionException;
use App\Queries\Kids\PracticeSheet;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Lượt luyện 10 câu (document/11-goc-cua-con.md BE-11, BE-12). Trả lời gửi qua KidPlayController.
 */
#[Layout('layouts.kids')]
#[Title('Học bài')]
class PracticePage extends KidPage
{
    #[Locked]
    public string $practiceSessionId = '';

    #[Locked]
    public KidSubject $subject = KidSubject::Toan;

    public function mount(KidSubject $subject, StartPractice $startPractice): void
    {
        $this->subject = $subject;

        try {
            $this->practiceSessionId = $startPractice->handle($this->kid(), $this->subject)->id;
        } catch (KidsActionException) {
            // Bố mẹ vừa tắt môn này trên máy khác.
            throw new HttpResponseException(new RedirectResponse(route('kids.play.subjects')));
        }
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
