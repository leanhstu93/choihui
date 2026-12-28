<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidStarKind;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidRewardRequest;
use Illuminate\Support\Facades\DB;

/**
 * Bé đổi quà: giữ sao ngay, chờ bố mẹ trao (K12). $token chống bấm hai lần.
 */
final class RequestReward
{
    public function __construct(private readonly StarLedger $stars) {}

    public function handle(KidProfile $profile, string $rewardId, string $token): void
    {
        DB::transaction(function () use ($profile, $rewardId, $token): void {
            StarLedger::lock($profile->id);
            $reward = $profile->rewards()->whereNull('hidden_at')->find($rewardId);

            if ($reward === null) {
                throw new KidsActionException('Món quà này không còn nữa. Con chọn món khác nhé.');
            }

            if (! $this->stars->record($profile, -$reward->cost, KidStarKind::DoiQua, "redeem:{$token}", now()->toImmutable()->startOfDay(), $reward->title)) {
                return;
            }

            $request = new KidRewardRequest(['kid_reward_id' => $reward->id, 'title' => $reward->title, 'cost' => $reward->cost]);
            $profile->rewardRequests()->save($request);
        });
    }
}
