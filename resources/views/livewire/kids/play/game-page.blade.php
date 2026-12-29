<div class="flex flex-1 flex-col gap-4" wire:ignore
     x-data="kidMemory({{ \Illuminate\Support\Js::from(['startUrl' => route('kids.play.game.start'), 'pingUrl' => route('kids.play.game.ping'), 'remaining' => $play->remainingSeconds, 'pairs' => $pairOptions[0]]) }})">
    <x-kids.game-frame title="Lật thẻ" :play="$play">
        <x-slot:setup>
            <div>
                <h2 class="text-xl font-bold text-sky-900">Con muốn tìm gì?</h2>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    @foreach (array_filter(['hinh' => ['🐼 🐼', 'Hình giống nhau'], 'phep_tinh' => $canUseCalculations ? ['7 + 5 · 12', 'Phép tính và kết quả'] : null]) as $mode => [$sample, $label])
                        <button type="button" x-on:click="mode = '{{ $mode }}'" x-bind:aria-pressed="mode === '{{ $mode }}'" class="min-h-24 rounded-2xl border-4 p-3 text-lg font-semibold" x-bind:class="mode === '{{ $mode }}' ? 'border-violet-700 bg-violet-50 text-violet-950' : 'border-slate-200'">
                            <span class="block text-2xl">{{ $sample }}</span>{{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div>
                <h2 class="text-xl font-bold text-sky-900">Bao nhiêu cặp?</h2>
                <div class="mt-3 grid grid-cols-3 gap-3">
                    @foreach ($pairOptions as $option)
                        <button type="button" x-on:click="pairs = {{ $option }}" x-bind:aria-pressed="pairs === {{ $option }}" class="h-20 rounded-2xl border-4 text-2xl font-bold" x-bind:class="pairs === {{ $option }} ? 'border-violet-700 bg-violet-50 text-violet-950' : 'border-slate-200'">{{ $option }}</button>
                    @endforeach
                </div>
            </div>
        </x-slot:setup>

        <div x-show="phase === 'playing'" x-cloak class="m-auto grid w-full gap-2.5 sm:gap-4" x-bind:class="cards.length <= 12 ? 'max-w-3xl grid-cols-3 sm:grid-cols-4' : (cards.length <= 16 ? 'max-w-3xl grid-cols-4' : 'max-w-4xl grid-cols-4 sm:grid-cols-5')">
            <template x-for="(card, cardIndex) in cards" x-bind:key="round + '-' + cardIndex">
                <button type="button" x-on:click="flip(cardIndex)" class="flex h-24 items-center justify-center rounded-2xl text-center font-bold shadow-sm motion-safe:transition sm:h-28"
                        x-bind:class="[card.matched ? 'bg-emerald-100 text-emerald-950 ring-4 ring-emerald-700' : (card.open ? 'bg-white text-slate-900' : 'bg-violet-700 text-violet-100'), mode === 'hinh' || ! (card.open || card.matched) ? 'text-5xl' : 'text-xl sm:text-3xl']"
                        x-bind:aria-label="card.open || card.matched ? card.text + (card.matched ? ', đã ghép' : '') : 'Thẻ ' + (cardIndex + 1) + ', đang úp'"
                        x-text="card.open || card.matched ? card.text : '?'"></button>
            </template>
        </div>

        <x-slot:won>
            <div class="text-7xl motion-safe:animate-bounce" aria-hidden="true">🎉</div>
            <h2 class="text-3xl font-bold text-sky-900">Con ghép hết rồi!</h2>
            <p class="text-xl">Con lật <strong x-text="moves"></strong> lượt để tìm đủ các cặp.</p>
        </x-slot:won>
    </x-kids.game-frame>
</div>
