<div class="flex flex-1 flex-col gap-4" wire:ignore
     x-data="kidPractice({{ \Illuminate\Support\Js::from(['questions' => $questions, 'answerUrl' => route('kids.play.answer', $practiceSessionId), 'name' => $kid->nickname, 'english' => $subject === \App\Enums\Kids\KidSubject::TiengAnh]) }})"
     x-on:keydown.window="onKey($event)">
    <x-kids.top-bar :title="'Học '.$subject->label()">
        <button type="button" x-on:click="toggleSound()" class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-2xl shadow-sm" x-bind:aria-pressed="sound" aria-label="Âm thanh"><span x-text="sound ? '🔔' : '🔕'">🔔</span></button>
    </x-kids.top-bar>

    {{-- Tiến độ 10 chấm: ✓ đúng ngay, • đã làm --}}
    <ol class="flex justify-center gap-1.5 sm:gap-2.5" x-show="! summary" aria-label="Tiến độ">
        <template x-for="(item, itemIndex) in questions" x-bind:key="item.position">
            <li class="flex h-7 w-7 items-center justify-center rounded-full text-sm font-bold sm:h-9 sm:w-9 sm:text-base"
                x-bind:class="item.state === 'done' ? (item.correct ? 'bg-emerald-700 text-white' : 'bg-amber-200 text-amber-950') : (itemIndex === index ? 'bg-white text-sky-900 ring-4 ring-sky-600' : 'bg-white text-slate-600')"
                x-bind:aria-current="itemIndex === index ? 'step' : null"
                x-text="item.state === 'done' ? (item.correct ? '✓' : '•') : item.position"></li>
        </template>
    </ol>

    <p x-show="reconnecting" x-cloak role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950">Đang nối lại… Con chờ một chút nhé, câu trả lời vẫn còn đây.</p>
    <p x-show="error" x-cloak role="alert" x-text="error" class="rounded-2xl bg-white px-4 py-3 text-center text-lg font-semibold text-rose-800"></p>

    <template x-if="question && ! summary">
        <div class="grid flex-1 items-center gap-4 lg:grid-cols-2 landscape:md:grid-cols-2">
            <section class="flex h-full flex-col items-center justify-center gap-4 rounded-3xl bg-white p-5 text-center shadow-sm sm:p-8" aria-live="polite">
                <template x-if="question.story">
                    <div class="space-y-3">
                        <p class="text-[28px] font-semibold leading-snug" x-text="question.story"></p>
                        <button type="button" x-show="canSpeak" x-on:click="speak(question.story)" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Đọc đề</button>
                    </div>
                </template>

                <template x-if="question.clock">
                    <div class="flex flex-col items-center gap-3">
                        <p class="text-[28px] font-semibold" x-text="question.prompt"></p>
                        <svg viewBox="0 0 200 200" class="h-56 w-56 sm:h-64 sm:w-64" role="img" aria-label="Mặt đồng hồ kim">
                            <circle cx="100" cy="100" r="94" fill="#fff" stroke="#0c4a6e" stroke-width="6" />
                            @for ($minute = 0; $minute < 60; $minute++)
                                <line x1="100" y1="10" x2="100" y2="{{ $minute % 5 === 0 ? 18 : 14 }}" stroke="#0c4a6e" stroke-width="{{ $minute % 5 === 0 ? 3 : 1 }}" transform="rotate({{ $minute * 6 }} 100 100)" />
                            @endfor
                            @for ($hour = 1; $hour <= 12; $hour++)
                                <text x="{{ round(100 + 70 * sin(deg2rad($hour * 30)), 1) }}" y="{{ round(100 - 70 * cos(deg2rad($hour * 30)), 1) }}" text-anchor="middle" dominant-baseline="central" font-size="19" font-weight="700" fill="#0f172a">{{ $hour }}</text>
                            @endfor
                            <line x1="100" y1="100" x2="100" y2="58" stroke="#0f172a" stroke-width="8" stroke-linecap="round" x-bind:transform="`rotate(${clockAngles().hour} 100 100)`" />
                            <line x1="100" y1="100" x2="100" y2="34" stroke="#be123c" stroke-width="5" stroke-linecap="round" x-bind:transform="`rotate(${clockAngles().minute} 100 100)`" />
                            <circle cx="100" cy="100" r="6" fill="#0f172a" />
                        </svg>
                    </div>
                </template>

                <template x-if="! question.story && ! question.clock">
                    <div class="flex w-full flex-col items-center gap-4">
                        <p x-show="question.ask" class="text-xl font-semibold text-slate-700" x-text="question.ask"></p>
                        <div x-show="question.figure" x-html="question.figure" role="img" aria-label="Hình kèm câu hỏi" class="w-full max-w-sm [&_svg]:mx-auto [&_svg]:h-auto [&_svg]:max-h-72 [&_svg]:max-w-full"></div>
                        <p class="font-bold" x-bind:class="promptSize()"><span x-text="question.prompt"></span><span x-show="isSum()"> = ?</span></p>
                        <button type="button" x-show="canReadPrompt()" x-on:click="speak(question.prompt)" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Đọc đề</button>
                    </div>
                </template>

                <template x-if="english">
                    <div class="flex flex-col items-center gap-3">
                        <button type="button" x-show="canSpeakEnglish && (feedback || ! isPicture())" x-on:click="speak(englishWord(), 'en')" class="inline-flex h-14 items-center gap-2 rounded-2xl bg-sky-100 px-5 text-lg font-semibold text-sky-900">🔊 Nghe đọc</button>
                    </div>
                </template>

                {{-- Gợi ý sau lần sai đầu --}}
                <template x-if="question.state === 'retry'">
                    <div class="w-full space-y-3 rounded-2xl bg-amber-100 p-4 text-amber-950">
                        <p class="text-xl font-semibold"><span aria-hidden="true">💡</span> Chưa đúng rồi, con thử lại nhé!</p>
                        <p class="text-xl" x-text="question.hint"></p>
                        <div x-show="question.dots" class="flex flex-wrap justify-center gap-3" aria-hidden="true">
                            <template x-for="(size, group) in dotGroups()" x-bind:key="group">
                                <span class="grid grid-cols-5 gap-1 rounded-xl bg-white p-2">
                                    <template x-for="dot in size" x-bind:key="dot"><span class="h-3.5 w-3.5 rounded-full" x-bind:class="group % 2 ? 'bg-rose-600' : 'bg-sky-700'"></span></template>
                                </span>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="feedback === 'correct'">
                    <div class="w-full rounded-2xl bg-emerald-100 p-4 text-emerald-950 motion-safe:animate-[pulse_0.6s_ease-out_1]" role="status">
                        <p class="text-2xl font-bold"><span aria-hidden="true">✅</span> <span x-text="praise"></span></p>
                        <p class="mt-1 text-2xl font-semibold" x-text="solution"></p>
                    </div>
                </template>
                <template x-if="feedback === 'reveal'">
                    <div class="w-full rounded-2xl bg-sky-100 p-4 text-sky-950" role="status">
                        <p class="text-xl font-semibold"><span aria-hidden="true">📘</span> Mình cùng xem cách giải nhé</p>
                        <p class="mt-1 font-bold" x-bind:class="solution.length > 40 ? 'text-2xl' : 'text-3xl'" x-text="solution"></p>
                        <p class="mt-1 text-lg">Câu này sẽ quay lại để con ôn sau.</p>
                    </div>
                </template>
            </section>

            <section class="mx-auto w-full max-w-md" aria-label="Trả lời">
                <template x-if="feedback">
                    <button type="button" x-on:click="next()" class="h-20 w-full rounded-3xl bg-emerald-700 text-2xl font-bold text-white shadow-lg" x-text="finished ? 'Xem kết quả' : 'Câu tiếp theo'"></button>
                </template>

                <template x-if="! feedback && question.kind === 'number'">
                    <div class="space-y-3">
                        <output class="flex h-20 items-center justify-center rounded-3xl border-4 border-sky-600 bg-white text-5xl font-bold tabular-nums" aria-label="Câu trả lời của con" x-text="input || '…'"></output>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                                <button type="button" x-on:click="press('{{ $digit }}')" class="h-16 rounded-2xl bg-white text-3xl font-bold shadow-sm active:bg-sky-200 sm:h-[4.5rem]">{{ $digit }}</button>
                            @endforeach
                            <button type="button" x-on:click="erase()" class="h-16 rounded-2xl bg-white text-2xl font-bold shadow-sm active:bg-sky-200 sm:h-[4.5rem]" aria-label="Xóa">⌫</button>
                            <button type="button" x-on:click="press('0')" class="h-16 rounded-2xl bg-white text-3xl font-bold shadow-sm active:bg-sky-200 sm:h-[4.5rem]">0</button>
                            <button type="button" x-on:click="submit(input)" x-bind:disabled="busy || input === ''" class="h-16 rounded-2xl bg-emerald-700 text-xl font-bold text-white shadow-sm disabled:bg-slate-300 disabled:text-slate-700 sm:h-[4.5rem]">Trả lời</button>
                        </div>
                    </div>
                </template>

                <template x-if="! feedback && question.kind !== 'number'">
                    <div class="grid gap-3" x-bind:class="question.kind === 'sign' ? 'grid-cols-3' : 'grid-cols-1 sm:grid-cols-2'">
                        <template x-for="choice in question.choices" x-bind:key="choice">
                            <button type="button" x-on:click="submit(choice)" x-bind:disabled="busy" class="min-h-20 rounded-3xl bg-white px-3 font-bold shadow-sm active:bg-sky-200" x-bind:class="question.kind === 'sign' ? 'text-5xl' : (choice.length <= 2 ? 'text-4xl' : 'text-2xl')" x-text="choice" x-bind:aria-label="{ '<': 'bé hơn', '=': 'bằng', '>': 'lớn hơn' }[choice] ?? choice"></button>
                        </template>
                    </div>
                </template>
            </section>
        </div>
    </template>

    {{-- Màn kết thúc (BE-12) --}}
    <template x-if="summary">
        <section class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-6 text-center shadow-lg sm:p-10" role="status">
            <div class="text-7xl motion-safe:animate-bounce" aria-hidden="true">🌟</div>
            <h2 class="text-3xl font-bold text-sky-900">{{ $kid->nickname }} đã làm xong 10 câu!</h2>
            <p class="text-xl" x-text="effort()"></p>
            <p class="text-4xl font-bold text-amber-800" x-show="summary.stars > 0"><span x-text="'+' + summary.stars"></span> <span aria-hidden="true">⭐</span><span class="sr-only">sao</span></p>
            <p class="text-xl" x-show="summary.stars === 0">Hôm nay con đã nhận đủ sao rồi. Học thêm là để giỏi hơn!</p>
            <p class="rounded-2xl bg-amber-100 px-4 py-3 text-xl font-semibold text-amber-950" x-show="summary.weekly > 0">🏅 Con học đủ 5 ngày trong tuần, thưởng thêm <span x-text="summary.weekly"></span> sao!</p>
            <p class="text-lg text-slate-700">Con đang có <strong x-text="summary.balance"></strong> sao.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <a href="{{ route('kids.play.subjects') }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">✏️ Làm thêm bài</a>
                <a href="{{ route('kids.play.home') }}" class="flex h-16 items-center justify-center rounded-2xl bg-violet-700 text-xl font-bold text-white">🎮 Chơi, đổi quà</a>
            </div>
        </section>
    </template>
</div>
