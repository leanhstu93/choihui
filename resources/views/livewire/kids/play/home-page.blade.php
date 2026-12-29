<div class="flex flex-1 flex-col gap-6">
    <header class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-white text-4xl shadow-sm sm:h-20 sm:w-20 sm:text-5xl" aria-hidden="true">{{ $kid->avatarEmoji() }}</span>
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold text-sky-900 sm:text-3xl">Chào {{ $kid->nickname }}!</h1>
                <p class="text-lg text-sky-900">Hôm nay mình làm gì nào?</p>
            </div>
        </div>
        <span class="flex h-14 shrink-0 items-center gap-1.5 rounded-2xl bg-white px-4 text-2xl font-bold text-amber-800 shadow-sm"><span aria-hidden="true">⭐</span>{{ $stars }}<span class="sr-only"> sao</span></span>
    </header>

    <nav class="grid flex-1 content-center gap-4 md:grid-cols-3" aria-label="Chọn việc">
        <a href="{{ route('kids.play.subjects') }}" class="flex items-center gap-5 rounded-3xl bg-emerald-700 p-6 text-white shadow-lg motion-safe:transition motion-safe:active:scale-95 md:min-h-60 md:flex-col md:justify-center md:text-center">
            <span class="text-6xl md:text-8xl" aria-hidden="true">✏️</span>
            <span>
                <span class="block text-3xl font-bold">Học</span>
                <span class="mt-1 block text-lg">{{ $hasUnfinishedLesson ? 'Làm tiếp bài đang dở' : '10 câu mỗi bài' }}</span>
            </span>
        </a>

        @if ($play->canPlay())
            <a href="{{ route('kids.play.games') }}" class="flex items-center gap-5 rounded-3xl bg-violet-700 p-6 text-white shadow-lg motion-safe:transition motion-safe:active:scale-95 md:min-h-60 md:flex-col md:justify-center md:text-center">
                <span class="text-6xl md:text-8xl" aria-hidden="true">🎮</span>
                <span>
                    <span class="block text-3xl font-bold">Chơi</span>
                    <span class="mt-1 block text-lg">Còn {{ $play->remainingMinutes() }} phút</span>
                </span>
            </a>
        @else
            <div class="flex items-center gap-5 rounded-3xl border-4 border-dashed border-violet-300 bg-white p-6 text-violet-900 md:min-h-60 md:flex-col md:justify-center md:text-center">
                <span class="text-6xl grayscale md:text-8xl" aria-hidden="true">🎮</span>
                <span>
                    <span class="block text-3xl font-bold">Chơi</span>
                    <span class="mt-1 block text-lg">{{ $play->remainingSeconds <= 0 ? 'Hôm nay hết giờ chơi rồi. Hẹn con ngày mai!' : 'Làm xong 1 bài để chơi nhé' }}</span>
                </span>
            </div>
        @endif

        <a href="{{ route('kids.play.rewards') }}" class="flex items-center gap-5 rounded-3xl bg-orange-700 p-6 text-white shadow-lg motion-safe:transition motion-safe:active:scale-95 md:min-h-60 md:flex-col md:justify-center md:text-center">
            <span class="text-6xl md:text-8xl" aria-hidden="true">🎁</span>
            <span>
                <span class="block text-3xl font-bold">Đổi quà</span>
                <span class="mt-1 block text-lg">Con có {{ $stars }} sao</span>
            </span>
        </a>
    </nav>

    <nav class="grid grid-cols-3 gap-3 sm:gap-4" aria-label="Góc riêng">
        @foreach ([['kids.play.pet', $pet?->emoji() ?? '🥚', $pet->name ?? 'Nuôi thú'], ['kids.play.shelf', '📚', 'Tủ sách'], ['kids.play.diary', '🎨', 'Vẽ']] as [$route, $icon, $label])
            <a href="{{ route($route) }}" class="flex min-h-24 flex-col items-center justify-center gap-1 rounded-3xl bg-white p-3 text-center text-sky-950 shadow-sm motion-safe:transition motion-safe:active:scale-95 sm:flex-row sm:gap-3"><span class="text-4xl" aria-hidden="true">{{ $icon }}</span><span class="text-lg font-bold sm:text-xl">{{ $label }}</span></a>
        @endforeach
    </nav>

    @if ($homeworkCount > 0 || $hasTimetable)
        <a href="{{ route('kids.play.school') }}" class="flex min-h-20 items-center gap-4 rounded-3xl bg-white px-6 py-4 text-sky-950 shadow-sm">
            <span class="text-4xl" aria-hidden="true">🎒</span>
            <span class="flex-1"><span class="block text-xl font-bold">Chuẩn bị đi học</span><span class="text-lg">{{ $homeworkCount > 0 ? "Con còn {$homeworkCount} bài tập về nhà" : 'Xem thời khóa biểu và soạn cặp' }}</span></span>
            <span class="text-2xl" aria-hidden="true">›</span>
        </a>
    @endif

    <a href="{{ route('kids.play.exit') }}" class="flex h-14 items-center self-center rounded-2xl px-6 text-base font-medium text-sky-900 underline-offset-4 hover:underline">🔒 Dành cho bố mẹ</a>
</div>
