<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Models\Kids\KidProfile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Lớp gốc của các trang bố mẹ xem một bé (document/11-goc-cua-con.md mục 3).
 */
abstract class ParentPage extends Component
{
    #[Locked]
    public string $kidId = '';

    /** Bước trong hướng dẫn lần đầu (BE-01); 0 là không ở trong hướng dẫn. */
    #[Url(as: 'buoc', except: 0)]
    public int $step = 0;

    public function mount(KidProfile $kidProfile): void
    {
        $this->authorize('view', $kidProfile);
        $this->kidId = $kidProfile->id;
    }

    protected function kid(): KidProfile
    {
        $kid = KidProfile::query()->findOrFail($this->kidId);
        $this->authorize('update', $kid);

        return $kid;
    }
}
