<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Models\Kids\KidProfile;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Danh sách hồ sơ con; chỉ có một bé thì vào thẳng (document/11-goc-cua-con.md BE-01).
 */
#[Layout('layouts.app')]
#[Title('Góc của con')]
class KidIndex extends Component
{
    public function mount(): void
    {
        $kids = KidProfile::query()->limit(2)->get();

        if ($kids->count() === 1) {
            $this->redirectRoute('kids.show', $kids->first(), navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.kids.kid-index', [
            'kids' => KidProfile::query()->withSum('starEntries as stars', 'amount')->orderBy('created_at')->orderBy('id')->get(),
        ]);
    }
}
