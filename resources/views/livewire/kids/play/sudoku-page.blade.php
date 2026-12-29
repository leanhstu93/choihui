<div class="flex flex-1 flex-col gap-4" wire:ignore
     x-data="kidSudoku({{ \Illuminate\Support\Js::from(['startUrl' => route('kids.play.game.start'), 'pingUrl' => route('kids.play.game.ping'), 'remaining' => $play->remainingSeconds, 'blanks' => array_key_first($levels)]) }})">
    <x-kids.game-frame title="Sudoku" :play="$play">
        <x-slot:setup>
            <div class="space-y-2 text-xl">
                <h2 class="font-bold text-sky-900">Cách chơi</h2>
                <p>Điền số 1, 2, 3, 4 vào ô trống. Mỗi hàng ngang, mỗi hàng dọc và mỗi khung 4 ô, số nào cũng chỉ có một lần.</p>
            </div>
            <div class="grid grid-cols-3 gap-3" role="group" aria-label="Mức chơi">
                @foreach ($levels as $level => $label)
                    <button type="button" x-on:click="blanks = {{ $level }}" x-bind:aria-pressed="blanks === {{ $level }}" class="h-20 rounded-2xl border-4 text-xl font-bold" x-bind:class="blanks === {{ $level }} ? 'border-violet-700 bg-violet-50 text-violet-950' : 'border-slate-200'">{{ $label }}</button>
                @endforeach
            </div>
        </x-slot:setup>

        <div x-show="phase === 'playing'" x-cloak class="m-auto grid w-full max-w-4xl items-center gap-6 landscape:md:grid-cols-2">
            <div class="mx-auto grid w-full max-w-md grid-cols-4 overflow-hidden rounded-2xl border-4 border-violet-900 bg-white" role="grid" aria-label="Bảng sudoku">
                <template x-for="(value, cell) in cells" x-bind:key="round + '-' + cell">
                    <button type="button" x-on:click="pick(cell)" class="flex aspect-square items-center justify-center border border-violet-300 text-4xl font-bold sm:text-5xl"
                            x-bind:class="[cellClass(cell), cell % 4 === 1 ? 'border-r-4 border-r-violet-900' : '', Math.floor(cell / 4) === 1 ? 'border-b-4 border-b-violet-900' : '']"
                            x-bind:aria-label="'Hàng ' + (Math.floor(cell / 4) + 1) + ' cột ' + (cell % 4 + 1) + ': ' + (value || 'trống') + (clashes(cell) ? ', bị trùng' : '')"
                            x-bind:aria-pressed="selected === cell" x-text="value || ''"></button>
                </template>
            </div>
            <div class="mx-auto w-full max-w-md space-y-3">
                <p class="min-h-14 text-center text-xl font-semibold text-sky-950" role="status" x-text="message"></p>
                <div class="grid grid-cols-4 gap-3">
                    @foreach ([1, 2, 3, 4] as $number)
                        <button type="button" x-on:click="put({{ $number }})" class="h-20 rounded-2xl bg-violet-700 text-4xl font-bold text-white shadow-sm active:bg-violet-900">{{ $number }}</button>
                    @endforeach
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" x-on:click="put(0)" class="h-16 rounded-2xl bg-white text-xl font-bold shadow-sm">Xóa ô</button>
                    <button type="button" x-on:click="help()" class="h-16 rounded-2xl bg-white text-xl font-bold shadow-sm">💡 Gợi ý</button>
                </div>
            </div>
        </div>

        <x-slot:won>
            <div class="text-7xl motion-safe:animate-bounce" aria-hidden="true">🎉</div>
            <h2 class="text-3xl font-bold text-sky-900">Con giải được rồi!</h2>
            <p class="text-xl">Hàng nào, cột nào cũng đủ 1, 2, 3, 4. Giỏi quá!</p>
        </x-slot:won>
    </x-kids.game-frame>
</div>
