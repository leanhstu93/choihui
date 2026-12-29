<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Con chọn môn khi có nhiều môn đang bật; chỉ có một môn thì vào thẳng (document/11-goc-cua-con.md mục 10).
 */
#[Layout('layouts.kids')]
#[Title('Chọn môn')]
class SubjectPage extends KidPage
{
    public function mount(): void
    {
        $subjects = $this->kid()->subjects();

        if (count($subjects) === 1 && $this->kid()->tests()->doesntExist()) {
            $this->redirectRoute('kids.play.practice', $subjects[0]->value);
        }
    }

    public function render(): View
    {
        $kid = $this->kid();

        return view('livewire.kids.play.subject-page', [
            'subjects' => $kid->subjects(),
            'testCount' => $kid->tests()->count(),
            'unfinished' => $kid->practiceSessions()->whereNull('finished_at')->where('started_at', '>=', now()->startOfDay())->get()->map(fn ($session): string => $session->subject->value)->all(),
        ]);
    }
}
