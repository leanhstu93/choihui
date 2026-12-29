<?php

declare(strict_types=1);

namespace App\Queries;

use App\Domain\LunarCalendar;
use App\Domain\VietnamHolidays;
use App\Models\HealthRecord;
use App\Models\HostEntry;
use App\Models\RepairRecord;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Gộp việc, hụi, ngày nhớ, tái khám, hạn bảo hành và ngày lễ cho trang Tổng (document/07-tong-tai-san.md
 * mục 5). Chỉ đọc; mỗi dòng dẫn về sổ gốc. Góc của con là module riêng nên không nằm ở đây.
 */
final class HomeAgenda
{
    public const int DAYS_AHEAD = 14;

    public function __construct(
        private readonly TaskAgenda $tasks,
        private readonly FamilyAgenda $family,
        private readonly UpcomingPayments $payments,
        private readonly HostDashboard $host,
    ) {}

    /**
     * @return array{today: list<AgendaItem>, upcoming: list<AgendaItem>} today gồm cả khoản quá hạn
     */
    public function forUser(User $user, CarbonImmutable $today): array
    {
        $today = $today->startOfDay();
        $until = $today->addDays(self::DAYS_AHEAD);
        $items = [
            ...$this->taskItems($user, $until),
            ...($user->isHost() ? $this->hostItems($user, $today, $until) : $this->paymentItems($user, $until)),
            ...$this->familyItems($user, $today, $until),
            ...$this->warrantyItems($user, $today, $until),
            ...$this->calendarItems($today, $until),
        ];

        usort($items, fn (AgendaItem $a, AgendaItem $b): int => [$a->date->toDateString(), $a->time ?? '99', $a->title] <=> [$b->date->toDateString(), $b->time ?? '99', $b->title]);

        return [
            // Việc của hôm nay lên trước, khoản quá hạn lâu ngày không che mất.
            'today' => [
                ...array_filter($items, fn (AgendaItem $item): bool => $item->date->isSameDay($today)),
                ...array_filter($items, fn (AgendaItem $item): bool => $item->date->lt($today)),
            ],
            'upcoming' => array_values(array_filter($items, fn (AgendaItem $item): bool => $item->date->gt($today))),
        ];
    }

    /**
     * @return list<AgendaItem>
     */
    private function taskItems(User $user, CarbonImmutable $until): array
    {
        return array_map(fn (Task $task): AgendaItem => new AgendaItem(
            $task->due_on ?? $until,
            $task->important ? '❗' : '📝',
            $task->title,
            route('tasks.index'),
            $task->due_time === null ? null : "Lúc {$task->due_time}",
            time: $task->due_time,
        ), $this->tasks->dueForEmail($user, $until));
    }

    /**
     * Các tay của cùng một kỳ gộp thành một dòng.
     *
     * @return list<AgendaItem>
     */
    private function paymentItems(User $user, CarbonImmutable $until): array
    {
        $byRound = [];

        foreach ($this->payments->forUser($user, $until) as $payment) {
            $byRound[$payment->roundId][] = $payment;
        }

        return array_values(array_map(fn (array $payments): AgendaItem => new AgendaItem(
            CarbonImmutable::instance($payments[0]->dueDate),
            '💵',
            "Đóng {$payments[0]->groupName}",
            route('rounds.show', $payments[0]->roundId),
            "Kỳ {$payments[0]->roundNo}".(count($payments) > 1 ? ', '.count($payments).' tay' : ''),
            array_sum(array_map(fn (UpcomingPayment $payment): int => $payment->amount, $payments)),
            $payments[0]->isEstimate,
        ), $byRound));
    }

    /**
     * @return list<AgendaItem>
     */
    private function hostItems(User $user, CarbonImmutable $today, CarbonImmutable $until): array
    {
        $dashboard = $this->host->forUser($user, $today, $until);
        $items = [];

        foreach ($dashboard['pendingResults'] as ['round' => $round, 'group' => $group]) {
            $items[] = new AgendaItem(CarbonImmutable::instance($round->open_date), '🔔', "Mở {$group->name}", route('host.rounds.show', $round), "Kỳ {$round->round_no}, chưa nhập kết quả");
        }

        foreach ($dashboard['rounds'] as $row) {
            $date = CarbonImmutable::instance($row['dueDate']);

            if ($row['unpaid'] !== [] && $date->lte($until)) {
                $left = array_sum(array_map(fn (HostEntry $entry): int => $entry->amount_expected - $entry->amount_actual, $row['unpaid']));
                $items[] = new AgendaItem($date, '💵', "Thu {$row['group']->name}", route('host.rounds.show', $row['round']), "Kỳ {$row['round']->round_no}, còn ".count($row['unpaid']).' tay chưa đóng', $left);
            }
        }

        return $items;
    }

    /**
     * @return list<AgendaItem>
     */
    private function familyItems(User $user, CarbonImmutable $today, CarbonImmutable $until): array
    {
        $occurrences = array_filter($this->family->upcoming($user, $today), fn (FamilyOccurrence $occurrence): bool => $occurrence->date->lte($until));
        $events = array_map(fn (FamilyOccurrence $occurrence): AgendaItem => new AgendaItem(
            $occurrence->date,
            $occurrence->event->kind->icon(),
            $occurrence->event->title,
            route('family.index'),
            implode(' · ', array_filter([$occurrence->yearsLabel, $occurrence->lunarLabel])),
        ), array_values($occurrences));

        $followUps = $this->family->followUps($user, $today, $until)->map(fn (HealthRecord $record): AgendaItem => new AgendaItem(
            $record->follow_up_on ?? $until,
            '🩺',
            "{$record->person->name} tái khám",
            route('family.health.show', $record->health_person_id),
            implode(' · ', array_filter([$record->title, $record->place])),
        ))->values()->all();

        return [...$events, ...$followUps];
    }

    /**
     * @return list<AgendaItem>
     */
    private function warrantyItems(User $user, CarbonImmutable $today, CarbonImmutable $until): array
    {
        return RepairRecord::query()
            ->withoutGlobalScope(RepairRecord::OWNER_SCOPE)
            ->where('user_id', $user->id)
            ->whereBetween('warranty_until', [$today->toDateString(), $until->toDateString()])
            ->with(['item' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->map(fn (RepairRecord $record): AgendaItem => new AgendaItem(
                $record->warranty_until ?? $until,
                '🛠️',
                "Hết bảo hành {$record->part}",
                route('repairs.show', $record->repair_item_id),
                $record->item->name,
            ))->values()->all();
    }

    /**
     * Ngày lễ, mùng một và rằm. Ngày đã có tên lễ (Rằm tháng Giêng) thì không lặp lại chữ "Rằm".
     *
     * @return list<AgendaItem>
     */
    private function calendarItems(CarbonImmutable $today, CarbonImmutable $until): array
    {
        $holidays = [];

        foreach (array_unique([$today->year, $until->year]) as $year) {
            foreach (VietnamHolidays::forYear($year) as $holiday) {
                $holidays[$holiday['date']->format('Y-m-d')][] = $holiday;
            }
        }

        $items = [];

        for ($day = $today; $day->lte($until); $day = $day->addDay()) {
            $url = route('lunar.day', $day->toDateString());
            $lunar = LunarCalendar::fromSolar($day);

            foreach ($holidays[$day->toDateString()] ?? [] as $holiday) {
                $items[] = new AgendaItem($day, $holiday['icon'], $holiday['name'], $url, $holiday['dayOff'] ? 'Ngày nghỉ lễ' : null);
            }

            if (! isset($holidays[$day->toDateString()]) && in_array($lunar->day, [1, 15], true)) {
                $month = [1 => 'Giêng', 12 => 'Chạp'][$lunar->month] ?? (string) $lunar->month;
                $items[] = new AgendaItem($day, $lunar->day === 1 ? '🌑' : '🌕', ($lunar->day === 1 ? 'Mùng 1' : 'Rằm')." tháng {$month}".($lunar->isLeap ? ' nhuận' : ''), $url, 'Âm lịch');
            }
        }

        return $items;
    }
}
