<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\SaveKidBook;
use App\Domain\Kids\StoryShelf;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidBook;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Tủ sách của con: truyện trong app và sách giấy ở nhà (document/11-goc-cua-con.md mục 11).
 */
#[Layout('layouts.kids')]
#[Title('Tủ sách')]
class ShelfPage extends KidPage
{
    /** Sách giấy đang chọn cảm nhận. */
    public string $choosingId = '';

    public function choose(string $id): void
    {
        $this->choosingId = $this->choosingId === $id ? '' : $id;
    }

    public function markRead(string $feeling, SaveKidBook $saveBook): void
    {
        try {
            $saveBook->markRead($this->kid()->books()->whereNull('story_key')->findOrFail($this->choosingId), $feeling);
        } catch (KidsActionException) {
            return;
        }

        $this->choosingId = '';
    }

    public function render(): View
    {
        $books = $this->kid()->books()->orderByRaw('read_on is not null')->latest('read_on')->latest('id')->get();

        return view('livewire.kids.play.shelf-page', [
            'topics' => collect(StoryShelf::STORIES)->groupBy('topic', preserveKeys: true),
            'readStories' => $books->whereNotNull('story_key')->keyBy('story_key'),
            'books' => $books->whereNull('story_key'),
            'readCount' => $books->whereNotNull('read_on')->count(),
            'feelings' => KidBook::FEELINGS,
        ]);
    }
}
