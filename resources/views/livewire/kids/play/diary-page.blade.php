<div class="flex flex-1 flex-col gap-6">
    <x-kids.top-bar title="Nhật ký vẽ" />

    <a href="{{ route('kids.play.draw') }}" class="flex min-h-24 items-center justify-center gap-4 rounded-3xl bg-pink-700 p-5 text-2xl font-bold text-white shadow-lg motion-safe:transition motion-safe:active:scale-95"><span class="text-5xl" aria-hidden="true">🎨</span>Vẽ hôm nay của con</a>

    @if ($drawings->isEmpty())
        <p class="m-auto max-w-md text-center text-2xl font-semibold text-sky-950">Hôm nay có gì vui? Con vẽ lại để sau này xem nhé.</p>
    @endif
    <ul class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
        @foreach ($drawings as $drawing)
            <li wire:key="drawing-{{ $drawing->id }}" class="overflow-hidden rounded-3xl bg-white shadow-sm">
                <x-kids.drawing :drawing="$drawing" />
                <div class="flex items-center gap-2 border-t border-slate-200 px-4 py-2">
                    <span class="flex-1 text-lg font-semibold"><span aria-label="{{ $drawing->moodLabel() }}">{{ $drawing->moodEmoji() }}</span> {{ $drawing->drawn_on->format('d/m/Y') }}</span>
                    @if ($deletingId === $drawing->id)
                        <button type="button" wire:click="askDelete('')" class="h-14 px-3 text-lg font-semibold text-sky-900">Giữ lại</button>
                        <button type="button" wire:click="delete" class="h-14 rounded-2xl bg-rose-700 px-4 text-lg font-bold text-white">Xóa</button>
                    @else
                        <button type="button" wire:click="askDelete('{{ $drawing->id }}')" class="h-14 px-3 text-base text-slate-700 underline">Xóa</button>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    @if ($total > $drawings->count())
        <button type="button" wire:click="more" class="h-16 rounded-2xl bg-white text-xl font-bold text-sky-900 shadow-sm">Xem thêm tranh cũ</button>
    @endif
</div>
