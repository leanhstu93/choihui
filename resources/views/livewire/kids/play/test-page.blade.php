<div class="flex flex-1 flex-col gap-4" wire:ignore
     x-data="kidTest({{ \Illuminate\Support\Js::from(['questions' => $questions, 'answerUrl' => route('kids.play.test.answer', $attempt->id), 'language' => $attempt->test->subject->language()]) }})">
    <x-kids.top-bar :title="$attempt->test->title">
        <a href="{{ route('kids.play.tests') }}" class="flex h-14 items-center rounded-2xl bg-white px-4 text-lg font-semibold text-sky-900 shadow-sm">📋<span class="max-sm:sr-only">&nbsp;Đề khác</span></a>
    </x-kids.top-bar>

    <div x-show="! summary" class="flex items-center gap-3">
        <div class="h-4 flex-1 overflow-hidden rounded-full bg-white" aria-hidden="true"><div class="h-full rounded-full bg-emerald-700" x-bind:style="{ width: `${(index + (result ? 1 : 0)) / questions.length * 100}%` }"></div></div>
        <p class="shrink-0 text-lg font-bold text-sky-900">Câu <span x-text="index + 1"></span>/<span x-text="questions.length"></span></p>
    </div>
    <p x-show="reconnecting" x-cloak role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950">Đang nối lại… Con chờ một chút nhé, câu trả lời vẫn còn đây.</p>
    <p x-show="error" x-cloak role="alert" x-text="error" class="rounded-2xl bg-white px-4 py-3 text-center text-lg font-semibold text-rose-800"></p>

    <template x-if="! summary">
        <div class="grid flex-1 items-center gap-4 landscape:md:grid-cols-2">
            <section class="flex h-full flex-col items-center justify-center gap-4 rounded-3xl bg-white p-5 text-center shadow-sm sm:p-8" aria-live="polite">
                <p x-show="question.picture" x-text="question.picture" class="text-8xl leading-tight sm:text-9xl"></p>
                <p x-show="! hidesPrompt()" x-text="question.prompt" class="whitespace-pre-line text-[28px] font-semibold leading-snug"></p>
                <p x-show="hidesPrompt()" class="text-[28px] font-semibold leading-snug">Con bấm nghe rồi chọn nhé</p>
                <div x-show="canSpeak" class="flex flex-wrap justify-center gap-3">
                    <button type="button" x-on:click="listen()" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Nghe</button>
                    <button type="button" x-show="question.listen" x-on:click="listen(0.55)" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🐢 Nghe chậm</button>
                </div>
                <template x-if="result">
                    <div role="status" class="w-full rounded-2xl p-4" x-bind:class="result.correct ? 'bg-emerald-100 text-emerald-950' : 'bg-amber-100 text-amber-950'">
                        <p class="text-2xl font-bold" x-text="result.correct ? '✅ Đúng rồi!' : '💡 Chưa đúng, con xem đáp án nhé'"></p>
                        <p x-show="result.explain" class="mt-1 text-xl" x-text="result.explain"></p>
                    </div>
                </template>
            </section>

            <section class="mx-auto w-full max-w-lg space-y-3" aria-label="Trả lời">
                <div class="grid gap-3" x-bind:class="question.options.every((option) => option.length <= 14) && question.options.length !== 3 ? 'grid-cols-2' : (question.options.every(isPicture) ? 'grid-cols-3' : 'grid-cols-1')">
                    <template x-for="option in question.options" x-bind:key="index + option">
                        <button type="button" x-on:click="submit(option)" x-bind:disabled="busy || result" class="min-h-20 rounded-3xl border-4 px-4 py-3 font-bold shadow-sm"
                                x-bind:class="[isPicture(option) ? 'text-6xl' : 'text-2xl', result && option === result.answer ? 'border-emerald-700 bg-emerald-100' : (result && option === chosen ? 'border-amber-500 bg-amber-100' : 'border-white bg-white active:bg-sky-200')]">
                            <span x-text="option"></span><span class="sr-only" x-show="result && option === result.answer">, đáp án đúng</span>
                        </button>
                    </template>
                </div>
                <button type="button" x-show="result" x-cloak x-on:click="next()" class="h-20 w-full rounded-3xl bg-emerald-700 text-2xl font-bold text-white shadow-lg" x-text="result?.finished ? 'Xem kết quả' : 'Câu tiếp theo'"></button>
            </section>
        </div>
    </template>

    <template x-if="summary">
        <section class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-6 text-center shadow-lg sm:p-10" role="status">
            <div class="text-7xl motion-safe:animate-bounce" aria-hidden="true">🌟</div>
            <h2 class="text-3xl font-bold text-sky-900">{{ $kid->nickname }} làm xong rồi!</h2>
            <p class="text-2xl">Con đúng <strong x-text="summary.correct"></strong>/<span x-text="summary.total"></span> câu</p>
            @unless ($attempt->only_missed) <p class="text-5xl font-bold text-emerald-800"><span x-text="summary.mark"></span> điểm</p> @endunless
            <p class="text-3xl font-bold text-amber-800" x-show="summary.stars > 0"><span x-text="'+' + summary.stars"></span> <span aria-hidden="true">⭐</span><span class="sr-only">sao</span></p>
            <div class="grid gap-3 sm:grid-cols-2">
                <a x-show="summary.correct < summary.total" href="{{ route('kids.play.test', [$attempt->kid_test_id, 'cau_sai' => 1]) }}" class="flex h-16 items-center justify-center rounded-2xl bg-amber-200 text-xl font-bold text-amber-950">Luyện câu sai</a>
                <a href="{{ route('kids.play.tests') }}" class="flex h-16 items-center justify-center rounded-2xl bg-sky-800 text-xl font-bold text-white">Đề khác</a>
                <a href="{{ route('kids.play.home') }}" class="flex h-16 items-center justify-center rounded-2xl bg-violet-700 text-xl font-bold text-white">Về nhà</a>
            </div>
        </section>
    </template>
</div>
