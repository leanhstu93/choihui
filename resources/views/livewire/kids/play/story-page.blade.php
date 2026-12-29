<div class="flex flex-1 flex-col gap-4" x-data="kidStory({{ \Illuminate\Support\Js::from($story['pages']) }}, {{ \Illuminate\Support\Js::from($quiz) }})" x-on:keydown.right.window="next()" x-on:keydown.left.window="back()">
    <x-kids.top-bar :title="$story['title']">
        <a href="{{ route('kids.play.shelf') }}" class="flex h-14 items-center rounded-2xl bg-white px-4 text-lg font-semibold text-sky-900 shadow-sm">📚<span class="max-sm:sr-only">&nbsp;Tủ sách</span></a>
    </x-kids.top-bar>

    <section x-show="page < pages.length" class="flex flex-1 flex-col items-center justify-center gap-6 rounded-3xl bg-white p-6 text-center shadow-lg sm:p-10" aria-live="polite">
        <p class="text-8xl leading-tight sm:text-9xl" aria-hidden="true" x-text="pages[page]?.[0]">{{ $story['pages'][0][0] }}</p>
        <p class="max-w-2xl text-[28px] font-semibold leading-relaxed sm:text-3xl sm:leading-relaxed" x-text="pages[page]?.[1]">{{ $story['pages'][0][1] }}</p>
        <button type="button" x-show="canSpeak" x-cloak x-on:click="read()" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Đọc cho con nghe</button>
    </section>

    {{-- Đọc hiểu: chọn sai thì thử lại, không tính điểm --}}
    <template x-if="question">
        <section class="flex flex-1 flex-col items-center justify-center gap-5 rounded-3xl bg-white p-6 text-center shadow-lg sm:p-10">
            <p class="text-lg font-semibold text-slate-700"><span aria-hidden="true">🔎</span> Con nhớ truyện không? <span class="whitespace-nowrap" x-text="(page - pages.length + 1) + ' / ' + quiz.length"></span></p>
            <h2 class="max-w-2xl text-[28px] font-bold leading-snug text-sky-900 sm:text-3xl" x-text="question.question"></h2>
            <button type="button" x-show="canSpeak" x-cloak x-on:click="read()" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Đọc câu hỏi</button>
            <div class="grid w-full max-w-xl gap-3">
                <template x-for="(choice, index) in question.choices" x-bind:key="choice">
                    <button type="button" x-on:click="pick(index)" x-bind:disabled="solved() || tried().includes(index)" class="min-h-16 rounded-2xl px-4 py-3 text-2xl font-semibold"
                        x-bind:class="solved() && index === question.answer ? 'bg-emerald-700 text-white' : tried().includes(index) ? 'bg-slate-100 text-slate-600 line-through' : 'bg-sky-100 text-sky-950 active:bg-sky-200'"><span x-show="solved() && index === question.answer" aria-hidden="true">✓ </span><span x-text="choice"></span></button>
                </template>
            </div>
            <p class="min-h-8 text-xl font-semibold" role="status" x-text="solved() ? 'Đúng rồi! Con đọc kỹ lắm!' : tried().length ? 'Chưa đúng, con thử lại nhé. Bấm Trang trước để đọc lại truyện cũng được.' : ''"></p>
        </section>
    </template>

    <section x-show="page >= steps" x-cloak class="flex flex-1 flex-col items-center justify-center gap-6 rounded-3xl bg-white p-6 text-center shadow-lg">
        <div class="text-7xl" aria-hidden="true">{{ $story['cover'] }}</div>
        <h2 class="text-3xl font-bold text-sky-900">Hết truyện rồi!</h2>
        <p class="rounded-2xl bg-amber-100 px-5 py-4 text-xl font-semibold text-amber-950">💬 Con kể cho bố mẹ nghe nhé: {{ $story['question'] }}</p>
        <p class="text-xl">Con thấy truyện thế nào?</p>
        <div class="grid w-full max-w-xl grid-cols-3 gap-3">
            @foreach ($feelings as $key => [$emoji, $label])
                <button type="button" wire:click="finish('{{ $key }}')" wire:loading.attr="disabled" class="min-h-28 rounded-2xl bg-sky-100 p-2 text-lg font-semibold"><span class="block text-5xl" aria-hidden="true">{{ $emoji }}</span>{{ $label }}</button>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4">
        <button type="button" x-on:click="back()" x-bind:disabled="page === 0" class="h-16 rounded-2xl bg-white text-xl font-bold text-sky-900 shadow-sm disabled:opacity-40">‹ <span class="max-sm:hidden">Trang </span><span class="max-sm:capitalize">trước</span></button>
        <span class="text-lg font-semibold tabular-nums text-sky-900" x-text="page < pages.length ? (page + 1) + ' / ' + pages.length : question ? 'Đọc hiểu' : 'Hết'"></span>
        <button type="button" x-on:click="next()" x-bind:disabled="page >= steps" class="h-16 rounded-2xl bg-emerald-700 text-xl font-bold text-white shadow-sm disabled:opacity-40"><span x-text="question ? (solved() ? 'Tiếp ›' : 'Bỏ qua ›') : 'Trang sau ›'">Trang sau ›</span></button>
    </div>
</div>
