<div class="flex flex-1 flex-col gap-6">
    <x-kids.top-bar title="Con học môn gì?" />
    <nav class="grid flex-1 content-center gap-4 md:grid-cols-{{ min(3, count($subjects) + ($testCount > 0 ? 1 : 0)) }}" aria-label="Chọn môn">
        @foreach ($subjects as $subject)
            <a href="{{ route('kids.play.practice', $subject->value) }}" class="flex items-center gap-5 rounded-3xl bg-emerald-700 p-6 text-white shadow-lg motion-safe:transition motion-safe:active:scale-95 md:min-h-72 md:flex-col md:justify-center md:text-center">
                <span class="text-6xl md:text-8xl" aria-hidden="true">{{ $subject->icon() }}</span>
                <span><span class="block text-3xl font-bold">{{ $subject->label() }}</span><span class="mt-1 block text-lg">{{ in_array($subject->value, $unfinished, true) ? 'Làm tiếp bài đang dở' : '10 câu' }}</span></span>
            </a>
        @endforeach
        @if ($testCount > 0)
            <a href="{{ route('kids.play.tests') }}" class="flex items-center gap-5 rounded-3xl bg-sky-800 p-6 text-white shadow-lg motion-safe:transition motion-safe:active:scale-95 md:min-h-72 md:flex-col md:justify-center md:text-center">
                <span class="text-6xl md:text-8xl" aria-hidden="true">📋</span>
                <span><span class="block text-3xl font-bold">Đề ôn</span><span class="mt-1 block text-lg">{{ $testCount }} đề</span></span>
            </a>
        @endif
    </nav>
    {{-- Tailwind: md:grid-cols-1 md:grid-cols-2 md:grid-cols-3 --}}
</div>
