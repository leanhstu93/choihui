<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\SaveKidBook;
use App\Actions\Kids\SaveKidDrawing;
use App\Domain\Kids\PetGrowth;
use App\Exceptions\KidsActionException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Bố mẹ xem tủ sách, tranh và thú nuôi của con (document/11-goc-cua-con.md mục 11).
 */
#[Layout('layouts.app')]
#[Title('Sách và tranh')]
class KidShelfPage extends ParentPage
{
    public string $bookTitle = '';

    public function addBook(SaveKidBook $saveBook): void
    {
        $this->bookTitle = trim($this->bookTitle);
        $this->validate(['bookTitle' => ['required', 'string', 'max:100']], attributes: ['bookTitle' => 'tên sách']);

        try {
            $saveBook->add($this->kid(), $this->bookTitle);
        } catch (KidsActionException $exception) {
            $this->addError('bookTitle', $exception->getMessage());

            return;
        }

        $this->reset('bookTitle');
    }

    public function deleteBook(string $id, SaveKidBook $saveBook): void
    {
        $saveBook->delete($this->kid()->books()->findOrFail($id));
    }

    public function deleteDrawing(string $id, SaveKidDrawing $saveDrawing): void
    {
        $saveDrawing->delete($this->kid()->drawings()->findOrFail($id));
    }

    public function render(): View
    {
        $kid = $this->kid();
        $pet = $kid->pet()->first();

        return view('livewire.kids.kid-shelf-page', [
            'kid' => $kid,
            'books' => $kid->books()->orderByRaw('read_on is not null')->latest('read_on')->latest('id')->get(),
            'drawings' => $kid->drawings()->latest('drawn_on')->latest('id')->get(),
            'pet' => $pet,
            'stage' => PetGrowth::stage($pet->meals ?? 0),
        ]);
    }
}
