<div class="flex flex-1 flex-col gap-4" wire:ignore
     x-data="kidMemory({{ \Illuminate\Support\Js::from(['startUrl' => route('kids.play.game.start'), 'pingUrl' => route('kids.play.game.ping'), 'remaining' => $play->remainingSeconds, 'pairs' => $pairOptions[0]]) }})">
    <x-kids.top-bar title="Lật thẻ">
        <span x-show="remaining > 0" class="flex h-14 items-center gap-1.5 rounded-2xl bg-white px-4 text-lg font-bold text-violet-900 shadow-sm"><span aria-hidden="true">⏳</span><span x-text="Math.ceil(remaining / 60) + ' phút'"></span></span>
    </x-kids.top-bar>

    <p x-show="phase === 'playing' && remaining <= 120 && remaining > 0" x-cloak role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950">⏳ Sắp hết giờ chơi rồi, con chơi nốt ván này nhé.</p>
    <p x-show="phase === 'playing' && remaining <= 0" x-cloak role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950">⏰ Hết giờ rồi. Con chơi nốt ván này thôi nhé!</p>
    <p x-show="error" x-cloak role="alert" x-text="error" class="rounded-2xl bg-white px-4 py-3 text-center text-lg font-semibold text-violet-900"></p>

    @if (! $play->canPlay())
        <section class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-8 text-center shadow-lg">
            <div class="text-7xl" aria-hidden="true">{{ $play->remainingSeconds <= 0 ? '🌙' : '✏️' }}</div>
            <h2 class="text-2xl font-bold text-sky-900">{{ $play->remainingSeconds <= 0 ? 'Hôm nay hết giờ chơi rồi. Hẹn con ngày mai!' : 'Làm xong 1 bài để chơi nhé' }}</h2>
            <a href="{{ $play->remainingSeconds <= 0 ? route('kids.play.home') : route('kids.play.subjects') }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">{{ $play->remainingSeconds <= 0 ? 'Về nhà' : 'Đi học nào' }}</a>
        </section>
    @else
        <section x-show="phase === 'setup'" class="m-auto w-full max-w-xl space-y-6 rounded-3xl bg-white p-6 shadow-lg sm:p-8">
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
            <button type="button" x-on:click="start()" x-bind:disabled="busy" class="h-20 w-full rounded-3xl bg-violet-700 text-2xl font-bold text-white shadow-lg disabled:opacity-60">Bắt đầu</button>
        </section>
    @endif

    <div x-show="phase === 'playing'" x-cloak class="m-auto grid w-full gap-2.5 sm:gap-4" x-bind:class="cards.length <= 12 ? 'max-w-3xl grid-cols-3 sm:grid-cols-4' : (cards.length <= 16 ? 'max-w-3xl grid-cols-4' : 'max-w-4xl grid-cols-4 sm:grid-cols-5')">
        <template x-for="(card, cardIndex) in cards" x-bind:key="round + '-' + cardIndex">
            <button type="button" x-on:click="flip(cardIndex)" class="flex h-24 items-center justify-center rounded-2xl text-center font-bold shadow-sm motion-safe:transition sm:h-28"
                    x-bind:class="[card.matched ? 'bg-emerald-100 text-emerald-950 ring-4 ring-emerald-700' : (card.open ? 'bg-white text-slate-900' : 'bg-violet-700 text-violet-100'), mode === 'hinh' || ! (card.open || card.matched) ? 'text-5xl' : 'text-xl sm:text-3xl']"
                    x-bind:aria-label="card.open || card.matched ? card.text + (card.matched ? ', đã ghép' : '') : 'Thẻ ' + (cardIndex + 1) + ', đang úp'"
                    x-text="card.open || card.matched ? card.text : '?'"></button>
        </template>
    </div>

    <section x-show="phase === 'won'" x-cloak class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-8 text-center shadow-lg" role="status">
        <div class="text-7xl motion-safe:animate-bounce" aria-hidden="true">🎉</div>
        <h2 class="text-3xl font-bold text-sky-900">Con ghép hết rồi!</h2>
        <p class="text-xl">Con lật <strong x-text="moves"></strong> lượt để tìm đủ các cặp.</p>
        <button type="button" x-show="remaining > 0" x-on:click="phase = 'setup'" class="h-16 w-full rounded-2xl bg-violet-700 text-xl font-bold text-white">Chơi ván mới</button>
        <p x-show="remaining <= 0" class="text-xl font-semibold">Hôm nay hết giờ chơi rồi. Hẹn con ngày mai!</p>
        <a href="{{ route('kids.play.home') }}" class="flex h-16 items-center justify-center rounded-2xl bg-sky-100 text-xl font-bold text-sky-900">Về nhà</a>
    </section>

    <section x-show="phase === 'over'" x-cloak class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-8 text-center shadow-lg" role="status">
        <div class="text-7xl" aria-hidden="true">🌙</div>
        <h2 class="text-2xl font-bold text-sky-900">Hết giờ chơi rồi. Hẹn con ngày mai!</h2>
        <a href="{{ route('kids.play.home') }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">Về nhà</a>
    </section>
</div>
