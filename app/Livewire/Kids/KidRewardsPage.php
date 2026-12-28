<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\GiveStars;
use App\Actions\Kids\SaveKidReward;
use App\Actions\Kids\ToggleKidReward;
use App\Http\Requests\Kids\StoreKidRewardRequest;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReward;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

/**
 * Phần thưởng, tặng sao và lịch sử sao (document/11-goc-cua-con.md BE-05).
 */
#[Layout('layouts.app')]
#[Title('Phần thưởng')]
class KidRewardsPage extends ParentPage
{
    public const int HISTORY = 30;

    public bool $showForm = false;

    #[Locked]
    public ?string $editingId = null;

    public string $title = '';

    public string $icon = 'qua';

    public string $cost = '';

    public string $giftAmount = '5';

    public string $giftReason = '';

    /** Mỗi lần mở form tặng có một mã, bấm hai lần chỉ tặng một lần. */
    #[Locked]
    public string $giftToken = '';

    public function mount(KidProfile $kidProfile): void
    {
        parent::mount($kidProfile);
        $this->giftToken = (string) Str::ulid();
    }

    public function create(): void
    {
        $this->reset('editingId', 'title', 'icon', 'cost');
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(string $rewardId): void
    {
        $reward = $this->reward($rewardId);
        $this->resetValidation();
        $this->editingId = $reward->id;
        $this->title = $reward->title;
        $this->icon = $reward->icon;
        $this->cost = (string) $reward->cost;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->reset('showForm', 'editingId', 'title', 'icon', 'cost');
        $this->resetValidation();
    }

    public function save(SaveKidReward $saveKidReward): void
    {
        $kid = $this->kid();

        /** @var array{title: string, icon: string, cost: int} $validated */
        $validated = StoreKidRewardRequest::makeValidator(['title' => trim($this->title), 'icon' => $this->icon, 'cost' => ctype_digit($this->cost) ? (int) $this->cost : $this->cost])->validate();
        $saveKidReward->handle($kid, $this->editingId === null ? null : $this->reward($this->editingId), $validated);
        $this->closeForm();
    }

    public function addSuggestion(int $index, SaveKidReward $saveKidReward): void
    {
        [$title, $icon, $cost] = KidReward::SUGGESTIONS[$index] ?? abort(404);
        $kid = $this->kid();

        if ($kid->rewards()->where('title', $title)->doesntExist()) {
            $saveKidReward->handle($kid, null, ['title' => $title, 'icon' => $icon, 'cost' => $cost]);
        }
    }

    public function toggle(string $rewardId, ToggleKidReward $toggleKidReward): void
    {
        $toggleKidReward->handle($this->reward($rewardId));
    }

    public function give(GiveStars $giveStars): void
    {
        $validated = $this->validate([
            'giftAmount' => ['required', 'integer', 'min:1', 'max:'.GiveStars::MAX],
            'giftReason' => ['required', 'string', 'max:100'],
        ], attributes: ['giftAmount' => 'số sao', 'giftReason' => 'lý do']);

        $giveStars->handle($this->kid(), (int) $validated['giftAmount'], trim($validated['giftReason']), $this->giftToken);
        $this->reset('giftAmount', 'giftReason');
        $this->giftToken = (string) Str::ulid();
        $this->dispatch('stars-given');
    }

    public function render(): View
    {
        $kid = $this->kid();
        $rewards = $kid->rewards()->orderByRaw('hidden_at IS NOT NULL')->orderBy('cost')->orderBy('id')->get();

        return view('livewire.kids.kid-rewards-page', [
            'kid' => $kid,
            'stars' => $kid->starBalance(),
            'rewards' => $rewards,
            'suggestions' => array_filter(KidReward::SUGGESTIONS, fn (array $suggestion): bool => ! $rewards->contains('title', $suggestion[0])),
            'icons' => KidReward::ICONS,
            'entries' => $kid->starEntries()->latest('entry_on')->latest('id')->limit(self::HISTORY)->get(),
        ]);
    }

    private function reward(string $rewardId): KidReward
    {
        return $this->kid()->rewards()->findOrFail($rewardId);
    }
}
