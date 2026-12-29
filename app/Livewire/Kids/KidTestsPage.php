<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\SaveKidTest;
use App\Domain\Kids\SampleTests;
use App\Enums\Kids\KidTestSubject;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidTest;
use App\Queries\Kids\KidTestStats;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Danh sách đề của một bé (document/11-goc-cua-con.md mục 13).
 */
#[Layout('layouts.app')]
#[Title('Đề ôn')]
class KidTestsPage extends ParentPage
{
    public string $title = '';

    public string $subject = 'toan';

    public ?string $actionError = null;

    public function create(SaveKidTest $saveTest): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:100'],
            'subject' => ['required', Rule::enum(KidTestSubject::class)],
        ], attributes: ['title' => 'tên đề', 'subject' => 'môn']);

        $this->open(fn (): KidTest => $saveTest->create($this->kid(), trim($validated['title']), KidTestSubject::from($validated['subject'])));
    }

    public function addSample(string $key, SaveKidTest $saveTest): void
    {
        $this->open(fn (): KidTest => $saveTest->createSample($this->kid(), $key));
    }

    public function render(KidTestStats $stats): View
    {
        $kid = $this->kid();

        return view('livewire.kids.kid-tests-page', [
            'kid' => $kid,
            'tests' => $kid->tests()->with(['attempts' => fn ($query) => $query->whereNotNull('finished_at')->where('only_missed', false)->latest('finished_at')])->latest()->latest('id')->get(),
            'samples' => SampleTests::all(),
            'subjects' => KidTestSubject::cases(),
            'weakTags' => $stats->weakTags($kid),
        ]);
    }

    /**
     * @param  callable(): KidTest  $create
     */
    private function open(callable $create): void
    {
        $this->actionError = null;

        try {
            $this->redirectRoute('kids.test', [$this->kidId, $create()->id], navigate: true);
        } catch (KidsActionException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }
}
