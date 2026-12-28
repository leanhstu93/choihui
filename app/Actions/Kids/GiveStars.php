<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidStarKind;
use App\Models\Kids\KidProfile;

/**
 * Bố mẹ tặng sao kèm lý do (K11). $token do form sinh ra để bấm hai lần chỉ tặng một lần.
 */
final class GiveStars
{
    public const int MAX = 50;

    public function __construct(private readonly StarLedger $stars) {}

    public function handle(KidProfile $profile, int $amount, string $reason, string $token): void
    {
        $this->stars->record($profile, $amount, KidStarKind::Tang, "gift:{$token}", now()->toImmutable()->startOfDay(), $reason);
    }
}
