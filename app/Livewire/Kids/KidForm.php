<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\DeleteKidProfile;
use App\Actions\Kids\SaveKidProfile;
use App\Exceptions\KidsActionException;
use App\Http\Requests\Kids\StoreKidProfileRequest;
use App\Models\Kids\KidProfile;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Thêm, sửa, xóa hồ sơ con (document/11-goc-cua-con.md BE-01, BE-06). Hồ sơ mới đi tiếp sang bước
 * chọn dạng toán.
 */
#[Layout('layouts.app')]
#[Title('Hồ sơ của con')]
class KidForm extends Component
{
    #[Locked]
    public ?string $kidId = null;

    public string $nickname = '';

    public int $grade = 2;

    public string $avatar = 'meo';

    public int $playMinutes = 15;

    public string $typedName = '';

    public ?string $actionError = null;

    public function mount(?KidProfile $kidProfile = null): void
    {
        if ($kidProfile?->exists) {
            $this->authorize('update', $kidProfile);
            $this->kidId = $kidProfile->id;
            $this->nickname = $kidProfile->nickname;
            $this->grade = $kidProfile->grade;
            $this->avatar = $kidProfile->avatar;
            $this->playMinutes = $kidProfile->play_minutes_per_day;
        }
    }

    public function save(SaveKidProfile $saveKidProfile): void
    {
        $this->actionError = null;
        $kid = $this->kidId === null ? null : $this->kid();

        /** @var array{nickname: string, grade: int, avatar: string, play_minutes_per_day: int} $validated */
        $validated = StoreKidProfileRequest::makeValidator([
            'nickname' => trim($this->nickname),
            'grade' => $this->grade,
            'avatar' => $this->avatar,
            'play_minutes_per_day' => $this->playMinutes,
        ])->validate();

        try {
            $saved = $saveKidProfile->handle($kid, $validated);
        } catch (KidsActionException $exception) {
            $this->actionError = $exception->getMessage();

            return;
        }

        $this->redirect($kid === null ? route('kids.skills', [$saved, 'buoc' => 2]) : route('kids.show', $saved), navigate: true);
    }

    public function delete(DeleteKidProfile $deleteKidProfile): void
    {
        $kid = $this->kid();
        $this->authorize('delete', $kid);

        try {
            $deleteKidProfile->handle($kid, $this->typedName);
        } catch (KidsActionException $exception) {
            $this->addError('typedName', $exception->getMessage());

            return;
        }

        session()->flash('status', "Đã xóa hồ sơ của {$kid->nickname}.");
        $this->redirectRoute('kids.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.kids.kid-form', ['avatars' => KidProfile::AVATARS]);
    }

    private function kid(): KidProfile
    {
        $kid = KidProfile::query()->findOrFail($this->kidId);
        $this->authorize('update', $kid);

        return $kid;
    }
}
