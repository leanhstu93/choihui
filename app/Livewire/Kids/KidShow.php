<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\DecideRewardRequest;
use App\Enums\Kids\HomeworkPhotoKind;
use App\Enums\Kids\KidRequestStatus;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Models\User;
use App\Queries\Kids\KidPlayTime;
use App\Queries\Kids\KidResults;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Tổng quan một bé và nút "Đưa máy cho con" (document/11-goc-cua-con.md BE-02, BE-05, BE-07).
 */
#[Layout('layouts.app')]
#[Title('Góc của con')]
class KidShow extends ParentPage
{
    public function handOver(): void
    {
        $kid = $this->kid();
        /** @var User $user */
        $user = Auth::user();

        if ($user->pin_hash === null) {
            session()->flash('status', 'Bạn đặt mã PIN trước nhé: con cần PIN của bố mẹ mới thoát ra được. Đặt xong, quay lại tab Con.');
            $this->redirectRoute('settings');

            return;
        }

        ConfineToKidMode::enter($kid);
        // Tải lại hẳn trang, không dùng navigate, để bộ nhớ trang của Livewire không còn trang cũ.
        $this->redirectRoute('kids.play.home');
    }

    public function decide(string $requestId, bool $granted, DecideRewardRequest $decideRewardRequest): void
    {
        $request = $this->kid()->rewardRequests()->findOrFail($requestId);
        $decideRewardRequest->handle($request, $granted);
        $this->dispatch('kids-changed');
    }

    public function render(KidResults $results, KidPlayTime $playTime): View
    {
        $kid = $this->kid();

        return view('livewire.kids.kid-show', [
            'kid' => $kid,
            'stars' => $kid->starBalance(),
            'days' => $results->lastSevenDays($kid),
            'play' => $playTime->status($kid),
            'requests' => $kid->rewardRequests()->where('status', KidRequestStatus::Cho)->oldest()->get(),
            'toReviewCount' => $kid->homework()->whereNotNull('done_at')->whereNull('review')->whereHas('photos', fn ($query) => $query->where('kind', HomeworkPhotoKind::Bai))->count(),
            'homeworkCount' => $kid->homework()->whereNull('done_at')->count(),
            'hasRewards' => $kid->rewards()->whereNull('hidden_at')->exists(),
            'enabledSkills' => $kid->enabledSkills(),
        ]);
    }
}
