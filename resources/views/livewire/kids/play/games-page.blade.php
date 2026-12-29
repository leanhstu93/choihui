<div class="flex flex-1 flex-col gap-6">
    <x-kids.top-bar title="Trò chơi">
        @if ($play->canPlay())
            <span class="flex h-14 items-center gap-1.5 whitespace-nowrap rounded-2xl bg-white px-4 text-lg font-bold text-violet-900 shadow-sm"><span aria-hidden="true">⏳</span>{{ $play->remainingMinutes() }} phút</span>
        @endif
    </x-kids.top-bar>
    @if (! $play->canPlay())
        <x-kids.play-locked :play="$play" />
    @else
        <nav class="grid flex-1 content-center gap-4 md:grid-cols-3" aria-label="Chọn trò chơi">
            @foreach ([['kids.play.game', '🃏', 'Lật thẻ', 'Tìm hai thẻ giống nhau'], ['kids.play.puzzle', '🧩', 'Ghép hình', 'Xếp lại bức tranh'], ['kids.play.sudoku', '🔢', 'Sudoku', 'Điền số từ 1 tới 4']] as [$route, $icon, $label, $hint])
                <a href="{{ route($route) }}" class="flex items-center gap-5 rounded-3xl bg-violet-700 p-6 text-white shadow-lg motion-safe:transition motion-safe:active:scale-95 md:min-h-72 md:flex-col md:justify-center md:text-center">
                    <span class="text-6xl md:text-8xl" aria-hidden="true">{{ $icon }}</span>
                    <span><span class="block text-3xl font-bold">{{ $label }}</span><span class="mt-1 block text-lg">{{ $hint }}</span></span>
                </a>
            @endforeach
        </nav>
    @endif
</div>
