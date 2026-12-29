@props(['kid', 'step' => 0])

{{-- Đầu trang của một bé: tên và các mục, hoặc 3 bước hướng dẫn lần đầu (BE-01). --}}
@if ($step > 0)
    <ol class="flex items-center gap-2 text-sm" aria-label="Các bước thiết lập">
        @foreach ([1 => 'Hồ sơ', 2 => 'Dạng bài', 3 => 'Phần thưởng'] as $number => $label)
            <li class="flex flex-1 items-center gap-2" @if ($number === $step) aria-current="step" @endif>
                <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold', 'bg-emerald-700 text-white' => $number <= $step, 'bg-gray-200 text-gray-600' => $number > $step])>{{ $number < $step ? '✓' : $number }}</span>
                <span @class(['font-semibold text-gray-900' => $number === $step, 'text-gray-500' => $number !== $step])>{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@else
    <div class="space-y-3">
        <div class="flex items-center gap-3">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-sky-100 text-2xl" aria-hidden="true">{{ $kid->avatarEmoji() }}</span>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-xl font-semibold">{{ $kid->nickname }}</h1>
                <p class="text-sm text-gray-500">Lớp {{ $kid->grade }}</p>
            </div>
            <a href="{{ route('kids.edit', $kid) }}" wire:navigate class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium">Sửa hồ sơ</a>
        </div>
        <nav class="flex gap-1 overflow-x-auto rounded-xl bg-white p-1 text-center text-sm shadow-sm [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="Mục của {{ $kid->nickname }}">
            @foreach (['kids.show' => 'Tổng quan', 'kids.school' => 'Ở lớp', 'kids.results' => 'Kết quả', 'kids.skills' => 'Dạng bài', 'kids.tests' => 'Đề ôn', 'kids.rewards' => 'Quà & sao', 'kids.shelf' => 'Sách & tranh'] as $route => $label)
                <a href="{{ route($route, $kid) }}" wire:navigate @if ($attributes->get('current') === $route) aria-current="page" @endif
                   @class(['flex-1 whitespace-nowrap rounded-lg px-2 py-2', 'bg-emerald-700 font-semibold text-white' => $attributes->get('current') === $route, 'text-gray-600 hover:bg-gray-50' => $attributes->get('current') !== $route])>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
@endif
