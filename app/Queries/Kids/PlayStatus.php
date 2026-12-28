<?php

declare(strict_types=1);

namespace App\Queries\Kids;

/**
 * Bé được chơi chưa và còn bao lâu trong hôm nay (document/11-goc-cua-con.md K13).
 */
final readonly class PlayStatus
{
    public function __construct(public bool $unlocked, public int $remainingSeconds) {}

    public function canPlay(): bool
    {
        return $this->unlocked && $this->remainingSeconds > 0;
    }

    public function remainingMinutes(): int
    {
        return (int) ceil(max(0, $this->remainingSeconds) / 60);
    }
}
