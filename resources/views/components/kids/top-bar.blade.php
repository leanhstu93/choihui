@props(['title', 'stars' => null])

<header class="flex items-center justify-between gap-3">
    <a href="{{ route('kids.play.home') }}" class="flex h-14 min-w-14 items-center justify-center gap-2 rounded-2xl bg-white px-4 text-lg font-semibold text-sky-800 shadow-sm">
        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z" /></svg>
        <span class="max-sm:sr-only">Về nhà</span>
    </a>
    <h1 class="truncate text-xl font-bold text-sky-900 sm:text-2xl">{{ $title }}</h1>
    <div class="flex min-w-14 items-center justify-end gap-2">
        {{ $slot }}
        @if ($stars !== null)
            <span class="flex h-14 items-center gap-1.5 rounded-2xl bg-white px-4 text-xl font-bold text-amber-800 shadow-sm"><span aria-hidden="true">⭐</span>{{ $stars }}<span class="sr-only"> sao</span></span>
        @endif
    </div>
</header>
