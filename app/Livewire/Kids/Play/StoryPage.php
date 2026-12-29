<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\SaveKidBook;
use App\Domain\Kids\StoryShelf;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidBook;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Random\Randomizer;

/**
 * Đọc một truyện, từng trang một (document/11-goc-cua-con.md mục 11).
 */
#[Layout('layouts.kids')]
#[Title('Đọc truyện')]
class StoryPage extends KidPage
{
    #[Locked]
    public string $storyKey = '';

    public function mount(string $story): void
    {
        abort_if(StoryShelf::find($story) === null, 404);
        $this->storyKey = $story;
    }

    public function finish(string $feeling, SaveKidBook $saveBook): void
    {
        try {
            $saveBook->finishStory($this->kid(), $this->storyKey, $feeling);
        } catch (KidsActionException) {
            return;
        }

        $this->redirectRoute('kids.play.shelf');
    }

    public function render(): View
    {
        $this->kid();

        return view('livewire.kids.play.story-page', [
            'story' => StoryShelf::find($this->storyKey),
            'quiz' => StoryShelf::quiz($this->storyKey, new Randomizer),
            'feelings' => KidBook::FEELINGS,
        ]);
    }
}
