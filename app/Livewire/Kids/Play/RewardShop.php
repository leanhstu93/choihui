<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\RequestReward;
use App\Enums\Kids\KidRequestStatus;
use App\Exceptions\KidsActionException;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

/**
 * Con đổi sao lấy quà (document/11-goc-cua-con.md BE-14).
 */
#[Layout('layouts.kids')]
#[Title('Đổi quà')]
class RewardShop extends KidPage
{
    #[Locked]
    public ?string $choosingId = null;

    /** Sinh lúc mở hộp hỏi lại, nên bấm "Đổi" hai lần chỉ trừ sao một lần. */
    #[Locked]
    public string $token = '';

    public ?string $message = null;

    public ?string $actionError = null;

    public function choose(string $rewardId): void
    {
        $this->reset('message', 'actionError');
        $this->choosingId = $this->kid()->rewards()->whereNull('hidden_at')->find($rewardId)?->id;
        $this->token = (string) Str::ulid();
    }

    public function cancel(): void
    {
        $this->reset('choosingId', 'token');
    }

    public function confirm(RequestReward $requestReward): void
    {
        if ($this->choosingId === null) {
            return;
        }

        try {
            $requestReward->handle($this->kid(), $this->choosingId, $this->token);
            $this->message = 'Con đổi quà rồi! Con khoe với bố mẹ để nhận quà nhé.';
        } catch (KidsActionException $exception) {
            $this->actionError = $exception->getMessage();
        }

        $this->cancel();
    }

    public function render(): View
    {
        $kid = $this->kid();
        $rewards = $kid->rewards()->whereNull('hidden_at')->orderBy('cost')->orderBy('id')->get();

        return view('livewire.kids.play.reward-shop', [
            'stars' => $kid->starBalance(),
            'rewards' => $rewards,
            'choosing' => $rewards->firstWhere('id', $this->choosingId),
            'waiting' => $kid->rewardRequests()->where('status', KidRequestStatus::Cho)->oldest()->get(),
        ]);
    }
}
