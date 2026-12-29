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
                <p x-show="hidesPrompt()" x-text="hiddenHint()" class="text-[28px] font-semibold leading-snug"></p>
                <div x-show="canSpeak(question.prompt)" class="flex flex-wrap justify-center gap-3">
                    <button type="button" x-on:click="listen(question.prompt)" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Nghe</button>
                    <button type="button" x-show="question.listen && question.kind !== 'match'" x-on:click="listen(question.prompt, 0.55)" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🐢 Nghe chậm</button>
                </div>

                {{-- Nối và điền từ: mỗi dòng một ô, thẻ nằm bên cạnh --}}
                <template x-if="isMatching">
                    <ul class="w-full space-y-3 text-left text-2xl font-semibold">
                        <template x-for="(left, slot) in question.lefts" x-bind:key="index + '-' + slot">
                            <li>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-2" x-bind:class="question.kind === 'match' && 'justify-between'">
                                    <button type="button" x-show="hidesLefts()" x-on:click="listen(left)" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg text-sky-900">🔊 <span x-text="'Câu ' + (slot + 1)"></span></button>
                                    <span x-show="! hidesLefts()" x-text="question.kind === 'blanks' ? left.split('___')[0] : left" x-bind:class="question.kind === 'match' && (isPicture(left) ? 'text-5xl' : 'min-w-0 flex-1 basis-44')"></span>
                                    <button type="button" x-bind:data-slot="slot" x-on:click="tapSlot(slot)" x-on:pointerdown="placed[slot] !== null && grab($event, placed[slot], slot)" x-bind:disabled="Boolean(result)"
                                            class="min-h-14 min-w-28 rounded-2xl border-4 px-4 py-1" x-bind:aria-label="`Ô ${slot + 1}: ${placed[slot] === null ? 'còn trống' : question.options[placed[slot]]}`"
                                            x-bind:class="[placed[slot] === null ? 'border-dashed bg-sky-50' : 'touch-none bg-sky-100', placed[slot] !== null && isPicture(question.options[placed[slot]]) && 'text-5xl', question.kind === 'match' && 'ml-auto', result ? (isRight(slot) ? 'border-emerald-700' : 'border-amber-500') : (active === slot ? 'border-sky-700' : 'border-sky-300')]"><span x-text="placed[slot] === null ? '' : question.options[placed[slot]]"></span></button>
                                    <span x-show="question.kind === 'blanks'" x-text="left.split('___')[1]"></span>
                                </div>
                                <p x-show="result && ! isRight(slot)" class="mt-1 text-right text-xl text-emerald-800">Đáp án: <strong x-text="result && rightCard(slot)"></strong></p>
                            </li>
                        </template>
                    </ul>
                </template>

                <template x-if="result">
                    <div role="status" class="w-full rounded-2xl p-4" x-bind:class="result?.correct ? 'bg-emerald-100 text-emerald-950' : 'bg-amber-100 text-amber-950'">
                        <p class="text-2xl font-bold" x-text="verdict()"></p>
                        <template x-if="result && ! result.correct && (question.kind === 'type' || isOrdering)">
                            <p class="mt-2 text-3xl font-bold"><span class="sr-only" x-text="result?.answer"></span><span aria-hidden="true"><template x-for="(mark, place) in letters()" x-bind:key="place"><span class="whitespace-pre-wrap" x-text="mark.letter" x-bind:class="mark.missed && 'rounded bg-amber-300 underline'"></span></template></span></p>
                        </template>
                        <p x-show="result?.explain" class="mt-1 text-xl" x-text="result?.explain"></p>
                    </div>
                </template>
            </section>

            <section class="mx-auto w-full max-w-lg space-y-3" aria-label="Trả lời">
                <template x-if="question.kind === 'choice'">
                    <div class="grid gap-3" x-bind:class="question.options.every((option) => option.length <= 14) && question.options.length !== 3 ? 'grid-cols-2' : (question.options.every(isPicture) ? 'grid-cols-3' : 'grid-cols-1')">
                        <template x-for="option in question.options" x-bind:key="index + option">
                            <button type="button" x-on:click="submit(option)" x-bind:disabled="busy || result" class="min-h-20 rounded-3xl border-4 px-4 py-3 font-bold shadow-sm"
                                    x-bind:class="[isPicture(option) ? 'text-6xl' : 'text-2xl', result && option === result.answer ? 'border-emerald-700 bg-emerald-100' : (result && option === chosen ? 'border-amber-500 bg-amber-100' : 'border-white bg-white active:bg-sky-200')]">
                                <span x-text="option"></span><span class="sr-only" x-show="result && option === result.answer">, đáp án đúng</span>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="question.kind === 'type'">
                    <form x-on:submit.prevent="isComplete() && submit(work())">
                        <input type="text" x-model="typed" x-bind:readonly="busy || Boolean(result)" x-bind:inputmode="question.numeric ? 'numeric' : 'text'" maxlength="200" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="done" aria-label="Câu trả lời của con" placeholder="Con gõ ở đây"
                               class="h-20 w-full rounded-3xl border-4 px-5 text-center text-3xl font-bold placeholder:font-normal placeholder:text-slate-400 focus:border-sky-700 focus:ring-0" x-bind:class="result ? (result.correct ? 'border-emerald-700 bg-emerald-100' : 'border-amber-500 bg-amber-100') : 'border-sky-300 bg-white'">
                    </form>
                </template>

                <template x-if="isOrdering">
                    <div data-line class="flex min-h-24 flex-wrap items-center justify-center gap-2 rounded-3xl border-4 border-dashed p-3" x-bind:class="result ? (result.correct ? 'border-emerald-700 bg-emerald-100' : 'border-amber-500 bg-amber-100') : 'border-sky-400 bg-sky-50'" aria-label="Con xếp vào đây">
                        <p x-show="! placed.length" class="text-xl text-slate-600">Chạm hoặc kéo thẻ vào đây</p>
                        <template x-for="(card, slot) in placed" x-bind:key="card">
                            <button type="button" x-bind:data-slot="slot" x-on:click="tapSlot(slot)" x-on:pointerdown="grab($event, card, slot)" x-bind:disabled="Boolean(result)" x-text="cardText(card, slot)" class="min-h-14 min-w-14 touch-none rounded-2xl bg-white px-3 text-3xl font-bold shadow"></button>
                        </template>
                        <span x-show="placed.length && question.ending" x-text="question.ending" class="text-3xl font-bold"></span>
                    </div>
                </template>

                <template x-if="(isOrdering || isMatching) && ! result">
                    <div class="flex flex-wrap justify-center gap-3" aria-label="Các thẻ">
                        <template x-for="(option, card) in question.options" x-bind:key="index + '-' + card">
                            <button type="button" x-on:click="tapCard(card)" x-on:pointerdown="grab($event, card)" x-bind:disabled="isOrdering && isUsed(card)" x-text="option" class="min-h-16 min-w-16 touch-none select-none rounded-2xl bg-white px-4 py-2 font-bold shadow-md active:bg-sky-200"
                                    x-bind:class="[isPicture(option) ? 'text-5xl' : (question.kind === 'letters' ? 'text-4xl' : 'text-2xl'), isUsed(card) && (isOrdering ? 'invisible' : 'opacity-40'), drag?.card === card && 'opacity-40']"></button>
                        </template>
                    </div>
                </template>

                <button type="button" x-show="question.kind !== 'choice' && ! result" x-on:click="submit(work())" x-bind:disabled="busy || ! isComplete()" class="h-20 w-full rounded-3xl bg-emerald-700 text-2xl font-bold text-white shadow-lg disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none">Xong</button>
                <button type="button" x-show="result" x-cloak x-on:click="next()" class="h-20 w-full rounded-3xl bg-emerald-700 text-2xl font-bold text-white shadow-lg" x-text="result?.finished ? 'Xem kết quả' : 'Câu tiếp theo'"></button>
            </section>
        </div>
    </template>

    <div x-show="drag" x-cloak aria-hidden="true" class="pointer-events-none fixed z-50 -translate-x-1/2 -translate-y-1/2 rotate-3 rounded-2xl border-4 border-sky-700 bg-white px-4 py-2 text-3xl font-bold shadow-xl" x-bind:style="drag && { left: `${drag.x}px`, top: `${drag.y}px` }" x-text="drag ? question.options[drag.card] : ''"></div>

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
