<?php

use App\Livewire\Actions\Logout;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Sổ việc vừa thay đổi: vẽ lại để cập nhật số trên tab "Việc" (document/10-viec-can-lam.md VL-11).
     */
    #[On('tasks-changed')]
    public function refreshTaskBadge(): void {}

    /**
     * Vừa xử lý yêu cầu đổi quà: cập nhật số trên tab "Con" (document/11-goc-cua-con.md BE-08).
     */
    #[On('kids-changed')]
    public function refreshKidsBadge(): void {}

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<header class="bg-emerald-700 text-white sticky top-0 z-20" style="padding-top: env(safe-area-inset-top)">
    <div class="max-w-2xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
        @php
            $area = session(\App\Http\Middleware\RememberAppArea::SESSION_KEY, \App\Http\Middleware\RememberAppArea::HUI);
            $tabs = [
                ['area' => \App\Http\Middleware\RememberAppArea::OVERVIEW, 'route' => 'net-worth', 'label' => 'Tổng'],
                ['area' => \App\Http\Middleware\RememberAppArea::HUI, 'route' => 'dashboard', 'label' => 'Hụi'],
                ['area' => \App\Http\Middleware\RememberAppArea::GOLD, 'route' => 'gold.index', 'label' => 'Vàng'],
                ['area' => \App\Http\Middleware\RememberAppArea::REPAIR, 'route' => 'repairs.index', 'label' => 'Sửa chữa'],
                ['area' => \App\Http\Middleware\RememberAppArea::FAMILY, 'route' => 'family.index', 'label' => 'Gia đình'],
                ['area' => \App\Http\Middleware\RememberAppArea::TASKS, 'route' => 'tasks.index', 'label' => 'Việc', 'badge' => app(\App\Queries\TaskAgenda::class)->dueCount(auth()->user(), now()->toImmutable()), 'badgeLabel' => 'việc cần làm hôm nay'],
                ['area' => \App\Http\Middleware\RememberAppArea::KIDS, 'route' => 'kids.index', 'label' => 'Con', 'badge' => app(\App\Queries\Kids\KidResults::class)->pendingRequestCount(), 'badgeLabel' => 'yêu cầu đổi quà đang chờ'],
            ];
        @endphp
        {{-- Bảy sổ không vừa màn 360px: thanh cuộn ngang, sổ đang mở tự cuộn vào khung. --}}
        <nav class="flex min-w-0 overflow-x-auto rounded-lg bg-emerald-800 p-0.5 text-sm [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="Chọn sổ"
             x-data x-init="requestAnimationFrame(() => { const tab = $el.querySelector('[aria-current]'); if (tab && tab.offsetLeft + tab.offsetWidth > $el.scrollLeft + $el.clientWidth) { $el.scrollLeft = tab.offsetLeft + tab.offsetWidth - $el.clientWidth + 4 } else if (tab && tab.offsetLeft < $el.scrollLeft) { $el.scrollLeft = tab.offsetLeft - 4 } })">
            @foreach ($tabs as $tab)
                <a href="{{ route($tab['route']) }}" wire:navigate @if ($area === $tab['area']) aria-current="page" @endif
                   @class(['shrink-0 whitespace-nowrap rounded-md px-2.5 py-1.5 sm:px-3', 'bg-white text-emerald-800 font-semibold' => $area === $tab['area'], 'text-emerald-50' => $area !== $tab['area']])>{{ $tab['label'] }}@if (($tab['badge'] ?? 0) > 0)<span class="ml-1 inline-flex min-w-4 items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-bold leading-4 text-amber-950" aria-label="{{ $tab['badge'] }} {{ $tab['badgeLabel'] }}">{{ $tab['badge'] > 99 ? '99+' : $tab['badge'] }}</span>@endif</a>
            @endforeach
        </nav>

        <div x-data="{ open: false }" class="relative shrink-0">
            <button type="button" x-on:click="open = ! open" class="flex min-w-0 items-center gap-1 text-sm text-emerald-50">
                <span class="max-w-16 truncate sm:max-w-24" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
            </button>

            <div x-show="open" x-on:click.outside="open = false" x-cloak
                 class="absolute right-0 mt-2 w-44 rounded-lg bg-white text-gray-800 shadow-lg ring-1 ring-black/5 py-1">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="block px-4 py-2 text-sm hover:bg-gray-50">Quản trị</a>
                @endif
                <a href="{{ route('settings') }}" wire:navigate class="block px-4 py-2 text-sm hover:bg-gray-50">Cài đặt</a>
                <button wire:click="logout" class="block w-full text-start px-4 py-2 text-sm hover:bg-gray-50">Đăng xuất</button>
            </div>
        </div>
    </div>
</header>
