<?php

declare(strict_types=1);

namespace App\Queries;

use App\Domain\FamilyCalendar;
use Carbon\CarbonImmutable;

/**
 * Một dòng trong "Hôm nay" hoặc "Sắp tới 14 ngày" ở trang Tổng (document/07-tong-tai-san.md mục 5).
 */
final readonly class AgendaItem
{
    public function __construct(
        public CarbonImmutable $date,
        public string $icon,
        public string $title,
        public string $url,
        public ?string $detail = null,
        public ?int $amount = null,
        public bool $isEstimate = false,
        public ?string $time = null,
    ) {}

    public function daysFrom(CarbonImmutable $today): int
    {
        return FamilyCalendar::daysBetween($today, $this->date);
    }

    /**
     * "Quá hạn 2 ngày", "Hôm nay", "Ngày mai", "Còn 5 ngày".
     */
    public function countdown(CarbonImmutable $today): string
    {
        $days = $this->daysFrom($today);

        return match (true) {
            $days < 0 => 'Quá hạn '.-$days.' ngày',
            $days === 0 => 'Hôm nay',
            $days === 1 => 'Ngày mai',
            default => "Còn {$days} ngày",
        };
    }
}
