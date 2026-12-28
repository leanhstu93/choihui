@php
    $home = ['route' => 'dashboard', 'active' => ['dashboard'], 'label' => 'Trang chủ', 'icon' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z'];
    $groupsIcon = 'M4 6h16M4 12h16M4 18h10';
    $reportsIcon = 'M4 20V10m6 10V4m6 16v-7m4 7H2';
    $goldItems = [
        ['route' => 'gold.index', 'active' => ['gold.index', 'gold.create', 'gold.show', 'gold.edit'], 'label' => 'Tổng quan', 'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13.5v9M9.5 9.5h3.75a1.75 1.75 0 0 1 0 3.5h-2.5a1.75 1.75 0 0 0 0 3.5h3.75'],
        ['route' => 'gold.prices', 'active' => ['gold.prices'], 'label' => 'Giá vàng', 'icon' => 'M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8ZM7.5 7.5h.01'],
    ];
    $overviewItems = [
        ['route' => 'net-worth', 'active' => ['net-worth'], 'label' => 'Tổng tài sản', 'icon' => 'M12 3a9 9 0 1 0 9 9h-9V3Zm3-.5A9 9 0 0 1 21.5 9H15V2.5Z'],
    ];
    $repairItems = [
        ['route' => 'repairs.index', 'active' => ['repairs.*'], 'label' => 'Món đồ', 'icon' => 'M14.7 6.3a4 4 0 0 0-5.4 5.1L3 17.7V21h3.3l6.3-6.3a4 4 0 0 0 5.1-5.4l-2.6 2.6-2.8-.8-.8-2.8 2.2-2.2Z'],
    ];
    $familyItems = [
        ['route' => 'family.index', 'active' => ['family.index', 'family.events.*'], 'label' => 'Ngày nhớ', 'icon' => 'M8 3v4m8-4v4M3 10h18M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm7 9.5-1.1-1a1.6 1.6 0 1 0-2.2 2.3L12 18l3.3-3.2a1.6 1.6 0 1 0-2.2-2.3Z'],
        ['route' => 'family.health.index', 'active' => ['family.health.*'], 'label' => 'Sức khỏe', 'icon' => 'M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1L12 21.5l8.8-8.8a5 5 0 0 0 0-7.1ZM3.5 12h4l1.5-3 3 6 1.5-3h4'],
    ];
    $taskItems = [
        ['route' => 'tasks.index', 'active' => ['tasks.index'], 'label' => 'Hôm nay', 'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-3.5-9 2.5 2.5 4.5-5'],
        ['route' => 'tasks.all', 'active' => ['tasks.all'], 'label' => 'Tất cả', 'icon' => 'M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01'],
        ['route' => 'tasks.done', 'active' => ['tasks.done'], 'label' => 'Đã xong', 'icon' => 'M4 7h16v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7Zm-1-4h18v4H3V3Zm6 9h6'],
    ];
    $kidItems = [
        ['route' => 'kids.index', 'active' => ['kids.*'], 'label' => 'Góc của con', 'icon' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-3-11h.01M15 10h.01M8.5 14.5a4.5 4.5 0 0 0 7 0'],
    ];
    $area = session(\App\Http\Middleware\RememberAppArea::SESSION_KEY);
    $items = $area === \App\Http\Middleware\RememberAppArea::KIDS ? $kidItems : ($area === \App\Http\Middleware\RememberAppArea::TASKS ? $taskItems : ($area === \App\Http\Middleware\RememberAppArea::FAMILY ? $familyItems : ($area === \App\Http\Middleware\RememberAppArea::REPAIR ? $repairItems : ($area === \App\Http\Middleware\RememberAppArea::GOLD ? $goldItems : ($area === \App\Http\Middleware\RememberAppArea::OVERVIEW ? $overviewItems : (auth()->user()?->isHost() ? [
        ['route' => 'host.dashboard', 'active' => ['host.dashboard'], 'label' => 'Trang chủ', 'icon' => $home['icon']],
        ['route' => 'host.groups.index', 'active' => ['host.groups.*', 'host.rounds.*'], 'label' => 'Dây hụi', 'icon' => $groupsIcon],
        ['route' => 'host.members.index', 'active' => ['host.members.*'], 'label' => 'Hụi viên', 'icon' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm13 9v-1a4 4 0 0 0-3-3.9M16 4.1a3 3 0 0 1 0 5.8'],
        ['route' => 'host.reports', 'active' => ['host.reports'], 'label' => 'Báo cáo', 'icon' => $reportsIcon],
    ] : [
        $home,
        ['route' => 'groups.index', 'active' => ['groups.*', 'rounds.*'], 'label' => 'Dây hụi', 'icon' => $groupsIcon],
        ['route' => 'reports', 'active' => ['reports'], 'label' => 'Báo cáo', 'icon' => $reportsIcon],
    ]))))));
    $items[] = ['route' => 'settings', 'active' => ['settings', 'profile'], 'label' => 'Cài đặt', 'icon' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1.3l2-1.6-2-3.4-2.4 1a7.6 7.6 0 0 0-2.2-1.3L14.4 3h-4l-.4 2.4a7.6 7.6 0 0 0-2.2 1.3l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 0 0 0 2.6l-2 1.6 2 3.4 2.4-1a7.6 7.6 0 0 0 2.2 1.3l.4 2.4h4l.4-2.4a7.6 7.6 0 0 0 2.2-1.3l2.4 1 2-3.4-2-1.6c.1-.4.1-.9.1-1.3Z'];
@endphp

<nav class="fixed bottom-0 inset-x-0 z-20 bg-white border-t border-gray-200" style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Điều hướng chính">
    <div class="max-w-2xl mx-auto grid" style="grid-template-columns: repeat({{ count($items) }}, minmax(0, 1fr))">
        @foreach ($items as $item)
            @php $isActive = request()->routeIs(...$item['active']); @endphp
            <a href="{{ route($item['route']) }}" wire:navigate
               @class(['flex flex-col items-center gap-0.5 py-2 text-xs', 'text-emerald-700 font-semibold' => $isActive, 'text-gray-500' => ! $isActive])
               @if ($isActive) aria-current="page" @endif>
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $item['icon'] }}" /></svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>
