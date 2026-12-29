<?php

declare(strict_types=1);

use App\Livewire\NetWorth\NetWorthPage;
use App\Models\FamilyEvent;
use App\Models\HealthPerson;
use App\Models\HealthRecord;
use App\Models\RepairItem;
use App\Models\RepairRecord;
use App\Models\Task;
use App\Models\User;
use App\Queries\AgendaItem;
use App\Queries\HomeAgenda;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/*
 * "Hôm nay" và "Sắp tới 14 ngày" ở trang Tổng (document/07-tong-tai-san.md mục 5).
 * 29/12/2026 là 21 tháng 11 âm; 08/01/2027 là mùng 1 tháng Chạp.
 */

beforeEach(function () {
    $this->travelTo('2026-12-29 09:00:00');
    $this->actingAs($this->user = User::factory()->create());
    $this->agenda = fn (string $list): array => array_map(
        fn (AgendaItem $item): string => $item->date->format('d/m').' '.$item->title,
        app(HomeAgenda::class)->forUser(auth()->user(), CarbonImmutable::today())[$list],
    );
});

test('an empty account still sees the calendar', function () {
    expect(($this->agenda)('today'))->toBe([])
        ->and(($this->agenda)('upcoming'))->toBe(['01/01 Tết Dương lịch', '08/01 Mùng 1 tháng Chạp']);

    Livewire::test(NetWorthPage::class)->assertSee('Thứ Ba, tháng 12/2026')->assertSee('Âm lịch 21/11')->assertSee('Không có gì tới hạn')->assertSee('Mùng 1 tháng Chạp');
});

test('every book feeds the two lists by date', function () {
    Task::factory()->for($this->user)->due('2026-12-27')->create(['title' => 'Việc trễ']);
    Task::factory()->for($this->user)->due('2026-12-29')->create(['title' => 'Việc cả ngày']);
    Task::factory()->for($this->user)->due('2026-12-29', '08:00')->create(['title' => 'Việc có giờ']);
    Task::factory()->for($this->user)->due('2026-12-29')->done()->create(['title' => 'Việc xong rồi']);
    Task::factory()->for($this->user)->due('2027-01-12')->create(['title' => 'Việc ngày 14']);
    Task::factory()->for($this->user)->due('2027-01-13')->create(['title' => 'Việc ngày 15']);
    FamilyEvent::factory()->for($this->user)->create(['title' => 'Sinh nhật mẹ', 'day' => 30, 'month' => 12]);
    HealthRecord::factory()->for(HealthPerson::factory()->for($this->user)->create(['name' => 'Bố']), 'person')->create(['follow_up_on' => '2027-01-02']);
    RepairRecord::factory()->for(RepairItem::factory()->for($this->user), 'item')->create(['part' => 'Ắc quy', 'warranty_until' => '2027-01-05']);

    expect(($this->agenda)('today'))->toBe(['29/12 Việc có giờ', '29/12 Việc cả ngày', '27/12 Việc trễ'])
        ->and(($this->agenda)('upcoming'))->toBe(['30/12 Sinh nhật mẹ', '01/01 Tết Dương lịch', '02/01 Bố tái khám', '05/01 Hết bảo hành Ắc quy', '08/01 Mùng 1 tháng Chạp', '12/01 Việc ngày 14']);

    Livewire::test(NetWorthPage::class)->assertSee('Quá hạn 2 ngày')->assertSee('Ngày mai')->assertSee('Xem thêm 1 mục')->assertDontSee('Việc ngày 15');
});

test('slots of one round share a line with an estimated total', function () {
    createHuiGroup(['start_date' => '2027-01-05'], ['Tay 1', 'Tay 2']);

    $item = collect(app(HomeAgenda::class)->forUser($this->user, CarbonImmutable::today())['upcoming'])->sole(fn (AgendaItem $item) => $item->icon === '💵');

    expect($item->title)->toBe('Đóng Hụi 1tr cô Hoa')->and($item->detail)->toBe('Kỳ 1, 2 tay')->and($item->amount)->toBe(2_000_000)->and($item->isEstimate)->toBeTrue();
});

test('a host sees rounds to open instead of payments', function () {
    $this->actingAs(User::factory()->host()->create());
    createHostGroup(['total_slots' => 3, 'start_date' => '2026-12-29']);

    expect(($this->agenda)('today'))->toBe(['29/12 Mở Hụi 1tr nhà mình']);
    Livewire::test(NetWorthPage::class)->assertSee('chưa nhập kết quả');
});

test('nothing of another account shows up', function () {
    Task::factory()->for($this->user)->due('2026-12-29')->create();
    createHuiGroup(['start_date' => '2026-12-29']);
    FamilyEvent::factory()->for($this->user)->create(['day' => 30, 'month' => 12]);
    RepairRecord::factory()->for(RepairItem::factory()->for($this->user), 'item')->create(['warranty_until' => '2027-01-05']);

    $this->actingAs(User::factory()->create());

    expect(($this->agenda)('today'))->toBe([])->and(($this->agenda)('upcoming'))->toHaveCount(2);
});
