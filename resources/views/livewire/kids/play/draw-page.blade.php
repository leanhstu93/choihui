<div class="flex flex-1 flex-col gap-3" wire:ignore
     x-data="kidDrawing({{ \Illuminate\Support\Js::from(['saveUrl' => route('kids.play.diary.store'), 'doneUrl' => route('kids.play.diary'), 'colors' => $colors, 'widths' => $widths, 'stamps' => $stamps, 'maxBytes' => \App\Domain\Kids\DrawingStrokes::MAX_BYTES]) }})">
    <x-kids.top-bar title="Vẽ tranh">
        <a href="{{ route('kids.play.diary') }}" class="flex h-14 items-center rounded-2xl bg-white px-4 text-lg font-semibold text-sky-900 shadow-sm">📔<span class="max-sm:sr-only">&nbsp;Nhật ký</span></a>
    </x-kids.top-bar>

    @if ($isFull)
        <p class="m-auto max-w-lg rounded-3xl bg-white p-8 text-center text-2xl font-semibold shadow-lg">Nhật ký đầy rồi. Con xóa một tranh cũ, hoặc nhờ bố mẹ xóa giúp nhé.</p>
    @else
        <p x-show="error" x-cloak role="alert" x-text="error" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950"></p>

        <canvas x-ref="canvas" width="1000" height="700" x-show="phase === 'draw'" class="mx-auto aspect-[10/7] w-full touch-none rounded-3xl bg-white shadow-lg landscape:max-h-[58dvh] landscape:w-auto"
                x-on:pointerdown.prevent="begin($event)" x-on:pointermove.prevent="move($event)" x-on:pointerup="end($event)" x-on:pointercancel="end($event)" aria-label="Khung vẽ"></canvas>

        <div x-show="phase === 'draw'" class="space-y-2">
            <div class="flex flex-wrap justify-center gap-2" role="group" aria-label="Màu">
                @foreach ($colors as $index => $color)
                    <button type="button" x-on:click="useColor({{ $index }})" x-bind:aria-pressed="stamp === null && color === {{ $index }}" aria-label="{{ ['Đen', 'Đỏ', 'Cam', 'Vàng', 'Xanh lá', 'Xanh dương', 'Tím', 'Hồng', 'Nâu', 'Tẩy'][$index] }}" class="flex h-14 w-14 items-center justify-center rounded-full border-4 text-2xl" x-bind:class="stamp === null && color === {{ $index }} ? 'scale-110 border-sky-800' : 'border-white'" style="background: {{ $color }}">{{ $loop->last ? '🧽' : '' }}</button>
                @endforeach
            </div>
            <div class="flex flex-wrap justify-center gap-2">
                @foreach ($widths as $index => $width)
                    <button type="button" x-on:click="width = {{ $width }}; stamp = null" x-bind:aria-pressed="stamp === null && width === {{ $width }}" aria-label="{{ ['Nét nhỏ', 'Nét vừa', 'Nét to'][$index] }}" class="flex h-14 w-14 items-center justify-center rounded-2xl border-4 bg-white" x-bind:class="stamp === null && width === {{ $width }} ? 'border-sky-800' : 'border-white'"><span class="rounded-full bg-slate-900" style="width: {{ [8, 16, 28][$index] }}px; height: {{ [8, 16, 28][$index] }}px"></span></button>
                @endforeach
                @foreach ($stamps as $index => $emoji)
                    <button type="button" x-on:click="stamp = {{ $index }}" x-bind:aria-pressed="stamp === {{ $index }}" aria-label="Hình dán {{ $emoji }}" class="flex h-14 w-14 items-center justify-center rounded-2xl border-4 bg-white text-3xl" x-bind:class="stamp === {{ $index }} ? 'border-sky-800' : 'border-white'">{{ $emoji }}</button>
                @endforeach
            </div>
            <div class="grid grid-cols-3 gap-3">
                <button type="button" x-on:click="undo()" x-bind:disabled="strokes.length === 0" class="h-16 rounded-2xl bg-white text-lg font-bold text-sky-900 shadow-sm disabled:opacity-40">↩️ Bỏ nét cuối</button>
                <button type="button" x-on:click="clear()" x-bind:disabled="strokes.length === 0" class="h-16 rounded-2xl bg-white text-lg font-bold text-sky-900 shadow-sm disabled:opacity-40" x-text="clearing ? 'Bấm lần nữa để xóa' : '🗑️ Vẽ lại'"></button>
                <button type="button" x-on:click="phase = 'mood'" x-bind:disabled="strokes.length === 0" class="h-16 rounded-2xl bg-emerald-700 text-lg font-bold text-white shadow-sm disabled:bg-slate-300 disabled:text-slate-700">Xong rồi</button>
            </div>
        </div>

        <section x-show="phase === 'mood'" x-cloak class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-6 text-center shadow-lg sm:p-8">
            <h2 class="text-2xl font-bold text-sky-900">Hôm nay con thấy thế nào?</h2>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                @foreach ($moods as $key => [$emoji, $label])
                    <button type="button" x-on:click="save('{{ $key }}')" x-bind:disabled="busy" class="min-h-24 rounded-2xl bg-sky-100 p-2 text-lg font-semibold disabled:opacity-60"><span class="block text-4xl" aria-hidden="true">{{ $emoji }}</span>{{ $label }}</button>
                @endforeach
            </div>
            <p x-show="busy" class="text-lg" role="status">Đang cất tranh…</p>
            <button type="button" x-on:click="phase = 'draw'" x-bind:disabled="busy" class="h-14 px-6 text-lg font-semibold text-sky-900 underline">Vẽ tiếp</button>
        </section>
    @endif
</div>
