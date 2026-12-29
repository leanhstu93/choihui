@php
    $asPage = fn ($photo, bool $work): array => ['id' => $photo->id, 'url' => $photo->url('kids.play.homework.photo'), 'work' => $work];
    $first = $sheets->isNotEmpty() ? $asPage($sheets->first(), false) : ($works->isNotEmpty() ? $asPage($works->first(), true) : null);
@endphp

<div class="flex flex-1 flex-col gap-4" x-data="kidHomework({{ \Illuminate\Support\Js::from(['uploadUrl' => route('kids.play.homework.photo.store', $homework->id), 'first' => $first]) }})">
    <x-kids.top-bar title="Làm bài tập">
        <a href="{{ route('kids.play.school') }}" class="flex h-14 items-center rounded-2xl bg-white px-4 text-lg font-semibold text-sky-900 shadow-sm">🎒<span class="max-sm:sr-only">&nbsp;Bài khác</span></a>
    </x-kids.top-bar>

    <section class="rounded-3xl bg-white p-4 shadow-sm">
        <h2 class="text-2xl font-bold text-sky-900">{{ $homework->title }}</h2>
        <p class="text-lg text-slate-700">{{ $locked ? '🌟 Bố mẹ chấm Đạt' : $homework->dueLabel($today) }}</p>
        @if ($homework->review_note) <p class="mt-2 rounded-2xl bg-amber-100 px-4 py-3 text-lg font-semibold text-amber-950">💌 {{ $homework->review_note }}</p> @endif
        @if ($homework->review && ! $locked) <p class="mt-2 text-lg">Con sửa lại rồi nộp cho bố mẹ nhé.</p> @endif
    </section>

    <p x-show="error" x-cloak role="alert" x-text="error" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950"></p>

    @if ($sheets->isNotEmpty() || $works->isNotEmpty())
        <div class="flex gap-3 overflow-x-auto pb-1">
            @foreach ([...$sheets->map(fn ($photo) => [$photo, false]), ...$works->map(fn ($photo) => [$photo, true])] as $index => [$photo, $isWork])
                @php $label = $isWork ? 'Bài làm '.($index - $sheets->count() + 1) : 'Đề '.($index + 1); @endphp
                <div wire:key="thumb-{{ $photo->id }}" class="w-24 shrink-0 text-center">
                    <button type="button" x-on:click="open({{ \Illuminate\Support\Js::from($asPage($photo, $isWork)) }})" x-bind:aria-pressed="current?.id === '{{ $photo->id }}'" class="block w-full overflow-hidden rounded-2xl border-4 bg-white" x-bind:class="current?.id === '{{ $photo->id }}' ? 'border-sky-800' : 'border-white'">
                        <img src="{{ $photo->url('kids.play.homework.photo') }}" alt="" class="h-24 w-full object-cover object-top">
                        <span class="block py-1 text-base font-semibold">{{ $label }}</span>
                    </button>
                    @if ($isWork && ! $locked)
                        <button type="button" x-on:click="delete ink['{{ $photo->id }}']; if (current?.id === '{{ $photo->id }}') current = null" wire:click="deletePhoto('{{ $photo->id }}')" wire:confirm="Xóa ảnh bài làm này?" class="h-11 w-full text-base text-sky-900 underline" aria-label="Xóa {{ $label }}">Xóa</button>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p class="rounded-3xl bg-white p-6 text-center text-xl shadow-sm">Bài này không có ảnh đề. Con làm ra vở, rồi chụp lại cho bố mẹ xem nhé.</p>
    @endif

    <section x-ref="viewer" x-show="current" x-cloak wire:ignore class="space-y-3">
        <div class="flex flex-wrap justify-center gap-2">
            @unless ($locked)
                <button type="button" x-on:click="tool = 'move'" x-bind:aria-pressed="tool === 'move'" class="h-14 rounded-2xl border-4 bg-white px-4 text-lg font-bold text-sky-900" x-bind:class="tool === 'move' ? 'border-sky-800' : 'border-white'">✋ Xem</button>
                @foreach (['#1d4ed8' => 'xanh', '#111827' => 'đen'] as $hex => $name)
                    <button type="button" x-on:click="tool = 'pen'; color = '{{ $hex }}'" x-bind:aria-pressed="tool === 'pen' && color === '{{ $hex }}'" class="h-14 rounded-2xl border-4 bg-white px-4 text-lg font-bold" style="color: {{ $hex }}" x-bind:class="tool === 'pen' && color === '{{ $hex }}' ? 'border-sky-800' : 'border-white'">✏️ Bút {{ $name }}</button>
                @endforeach
                <button type="button" x-on:click="undo()" x-bind:disabled="strokes().length === 0" class="h-14 rounded-2xl bg-white px-4 text-lg font-bold text-sky-900 disabled:opacity-40">↩️ Bỏ nét cuối</button>
            @endunless
            <button type="button" x-on:click="zoom = Math.max(1, zoom - 0.5)" x-bind:disabled="zoom === 1" class="h-14 w-14 rounded-2xl bg-white text-2xl font-bold text-sky-900 disabled:opacity-40" aria-label="Thu nhỏ">−</button>
            <button type="button" x-on:click="zoom = Math.min(3, zoom + 0.5)" x-bind:disabled="zoom === 3" class="h-14 w-14 rounded-2xl bg-white text-2xl font-bold text-sky-900 disabled:opacity-40" aria-label="Phóng to">+</button>
        </div>
        <p x-show="tool === 'pen'" class="text-center text-lg text-slate-700">Muốn kéo đề lên xuống, con bấm ✋ Xem.</p>
        <div class="max-h-[75dvh] overflow-auto rounded-2xl bg-white shadow-lg">
            <div class="relative" x-bind:style="{ width: `${zoom * 100}%` }">
                <img x-ref="image" x-bind:src="current?.url" x-on:load="fit()" alt="Ảnh đang xem" draggable="false" class="block w-full">
                <canvas x-ref="canvas" class="absolute inset-0 h-full w-full" x-bind:class="tool === 'pen' ? 'touch-none' : 'pointer-events-none'"
                        x-on:pointerdown.prevent="begin($event)" x-on:pointermove.prevent="move($event)" x-on:pointerup="end($event)" x-on:pointercancel="end($event)" aria-label="Chỗ viết lên đề"></canvas>
            </div>
        </div>
    </section>

    @unless ($locked)
        <div class="grid gap-3 sm:grid-cols-3">
            <button type="button" x-on:click="save()" x-bind:disabled="busy || ! hasInk()" class="h-16 rounded-2xl bg-white text-lg font-bold text-sky-900 shadow-sm disabled:opacity-40">💾 Cất chữ đã viết</button>
            <label class="flex h-16 cursor-pointer items-center justify-center rounded-2xl bg-white text-lg font-bold text-sky-900 shadow-sm focus-within:ring-4 focus-within:ring-sky-700">📷 Chụp bài làm
                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" x-bind:disabled="busy" x-on:change="pick($event)">
            </label>
            <button type="button" x-on:click="finish()" x-bind:disabled="busy" class="h-16 rounded-2xl bg-emerald-700 text-lg font-bold text-white shadow-sm disabled:opacity-60"><span x-text="busy ? 'Đang gửi…' : 'Nộp bài'">Nộp bài</span></button>
        </div>
    @endunless
</div>
