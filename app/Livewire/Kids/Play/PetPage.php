<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\CareForPet;
use App\Domain\Kids\PetGrowth;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidPet;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Thú nuôi của con (document/11-goc-cua-con.md mục 11).
 */
#[Layout('layouts.kids')]
#[Title('Bạn thú của con')]
class PetPage extends KidPage
{
    public string $species = '';

    public string $name = '';

    public ?string $message = null;

    public function adopt(CareForPet $care): void
    {
        $this->attempt(fn () => $care->adopt($this->kid(), $this->species, $this->name));
    }

    public function feed(CareForPet $care): void
    {
        $this->attempt(function () use ($care): void {
            $pet = $care->feed($this->kid());
            $this->message = PetGrowth::stage($pet->meals)['level'] > PetGrowth::stage($pet->meals - 1)['level'] ? "🎉 {$pet->name} vừa lớn thêm!" : "{$pet->name} ăn ngon lành. Cảm ơn bạn nhé!";
            $this->dispatch('pet-fed');
        });
    }

    public function render(CareForPet $care): View
    {
        $kid = $this->kid();
        $pet = $kid->pet()->first();

        return view('livewire.kids.play.pet-page', [
            'kid' => $kid,
            'pet' => $pet,
            'stage' => PetGrowth::stage($pet->meals ?? 0),
            'food' => $pet === null ? 0 : $care->food($kid, $pet),
            'allSpecies' => KidPet::SPECIES,
            'names' => KidPet::NAMES,
        ]);
    }

    /**
     * @param  callable(): mixed  $action
     */
    private function attempt(callable $action): void
    {
        $this->message = null;

        try {
            $action();
        } catch (KidsActionException $exception) {
            $this->message = $exception->getMessage();
        }
    }
}
