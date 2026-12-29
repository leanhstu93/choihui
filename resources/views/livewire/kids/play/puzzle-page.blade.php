<div class="flex flex-1 flex-col gap-4" wire:ignore
     x-data="kidPuzzle({{ \Illuminate\Support\Js::from(['startUrl' => route('kids.play.game.start'), 'pingUrl' => route('kids.play.game.ping'), 'remaining' => $play->remainingSeconds, 'sizes' => $sizes, 'imageBase' => asset('images/kids')]) }})">
    <x-kids.game-frame title="Ghép hình" :play="$play">
        <x-slot:setup>
            <div>
                <h2 class="text-xl font-bold text-sky-900">Con chọn bức tranh nào?</h2>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    @foreach ($pictures as $key => $label)
                        <button type="button" x-on:click="picture = '{{ $key }}'" x-bind:aria-pressed="picture === '{{ $key }}'" class="overflow-hidden rounded-2xl border-4 text-lg font-semibold" x-bind:class="picture === '{{ $key }}' ? 'border-violet-700 bg-violet-50 text-violet-950' : 'border-slate-200'"><img src="{{ asset("images/kids/{$key}.svg") }}" alt="" class="aspect-[4/3] w-full"><span class="block py-1.5">{{ $label }}</span></button>
                    @endforeach
                </div>
            </div>
            <div>
                <h2 class="text-xl font-bold text-sky-900">Bao nhiêu mảnh?</h2>
                <div class="mt-3 grid grid-cols-3 gap-3">
                    @foreach (array_keys($sizes) as $size)
                        <button type="button" x-on:click="pieces = {{ $size }}" x-bind:aria-pressed="pieces === {{ $size }}" class="h-16 rounded-2xl border-4 text-xl font-bold" x-bind:class="pieces === {{ $size }} ? 'border-violet-700 bg-violet-50 text-violet-950' : 'border-slate-200'">{{ $size }}</button>
                    @endforeach
                </div>
            </div>
        </x-slot:setup>

        <div x-show="phase === 'playing'" x-cloak class="m-auto w-full max-w-3xl space-y-4">
            <div class="flex items-center justify-center gap-4">
                <img x-bind:src="imageUrl()" alt="Tranh mẫu" class="h-20 rounded-xl border-4 border-white shadow-sm sm:h-24">
                <p class="text-lg font-semibold text-sky-950">Bấm hai mảnh để đổi chỗ. Mảnh đúng chỗ sẽ có dấu ✓.</p>
            </div>
            <div class="mx-auto grid aspect-[4/3] w-full gap-1 rounded-2xl bg-white p-1 shadow-lg landscape:max-h-[62dvh] landscape:w-auto" x-bind:style="`grid-template-columns: repeat(${grid()[0]}, minmax(0, 1fr)); grid-template-rows: repeat(${grid()[1]}, minmax(0, 1fr))`">
                <template x-for="(piece, position) in order" x-bind:key="round + '-' + position">
                    <button type="button" x-on:click="tap(position)" x-bind:style="pieceStyle(piece)" class="relative overflow-hidden rounded-lg"
                            x-bind:class="selected === position ? 'z-10 ring-8 ring-violet-700' : ''" x-bind:aria-pressed="selected === position"
                            x-bind:aria-label="'Mảnh ' + (piece + 1) + ' ở ô ' + (position + 1) + (piece === position ? ', đúng chỗ' : '')">
                        <span x-show="piece === position" class="absolute bottom-1 right-1 flex h-7 w-7 items-center justify-center rounded-full bg-emerald-700 text-base font-bold text-white" aria-hidden="true">✓</span>
                    </button>
                </template>
            </div>
        </div>

        <x-slot:won>
            <img x-bind:src="imageUrl()" alt="" class="w-full rounded-2xl">
            <h2 class="text-3xl font-bold text-sky-900">🎉 Bức tranh hoàn chỉnh rồi!</h2>
            <p class="text-xl">Con đổi chỗ <strong x-text="moves"></strong> lần.</p>
        </x-slot:won>
    </x-kids.game-frame>
</div>
