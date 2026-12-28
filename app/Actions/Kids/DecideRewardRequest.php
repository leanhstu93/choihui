<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidRequestStatus;
use App\Enums\Kids\KidStarKind;
use App\Models\Kids\KidRewardRequest;
use Illuminate\Support\Facades\DB;

/**
 * Bố mẹ bấm "Đã trao", hoặc "Để sau" thì hoàn đủ sao (K12). Yêu cầu đã xử lý thì bỏ qua.
 */
final class DecideRewardRequest
{
    public function __construct(private readonly StarLedger $stars) {}

    public function handle(KidRewardRequest $request, bool $granted): void
    {
        DB::transaction(function () use ($request, $granted): void {
            $profile = StarLedger::lock($request->kid_profile_id);
            $request->refresh();

            if ($request->status !== KidRequestStatus::Cho) {
                return;
            }

            $request->forceFill(['status' => $granted ? KidRequestStatus::DaTrao : KidRequestStatus::DeSau, 'decided_at' => now()])->save();

            if (! $granted) {
                $this->stars->record($profile, $request->cost, KidStarKind::HoanSao, "refund:{$request->id}", now()->toImmutable()->startOfDay(), $request->title);
            }
        });
    }
}
