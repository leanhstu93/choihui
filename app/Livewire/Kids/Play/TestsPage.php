<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Models\Kids\KidTest;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Con chọn đề để làm (document/11-goc-cua-con.md mục 13).
 */
#[Layout('layouts.kids')]
#[Title('Đề ôn')]
class TestsPage extends KidPage
{
    public function render(): View
    {
        $tests = $this->kid()->tests()->with(['attempts' => fn ($query) => $query->latest('finished_at')->latest('id')])->latest()->latest('id')->get();

        return view('livewire.kids.play.tests-page', [
            'tests' => $tests->map(function (KidTest $test): array {
                $finished = $test->attempts->whereNotNull('finished_at');
                $last = $finished->first();

                return [
                    'test' => $test,
                    'count' => count($test->readyQuestions()),
                    'mark' => $finished->firstWhere('only_missed', false)?->mark(),
                    'missed' => $last === null ? 0 : count($last->missed()),
                    'unfinished' => $test->attempts->contains(fn ($attempt): bool => $attempt->finished_at === null && ! $attempt->only_missed && $attempt->started_at->isToday()),
                ];
            })->where('count', '>', 0)->values(),
        ]);
    }
}
