<div class="flex flex-1 flex-col gap-5">
    <x-kids.top-bar title="Đổi quà" :stars="$stars" />

    @if ($message)
        <p role="status" class="rounded-2xl bg-emerald-100 px-4 py-4 text-center text-xl font-semibold text-emerald-950">🎉 {{ $message }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded-2xl bg-amber-100 px-4 py-4 text-center text-xl font-semibold text-amber-950">{{ $actionError }}</p>
    @endif

    @if ($waiting->isNotEmpty())
        <section class="rounded-3xl bg-white p-5 shadow-sm">
            <h2 class="text-xl font-bold text-sky-900">⏳ Đang chờ bố mẹ trao</h2>
            <ul class="mt-2 space-y-1 text-lg">
                @foreach ($waiting as $request)
                    <li wire:key="waiting-{{ $request->id }}">{{ $request->title }} <span class="text-slate-700">({{ $request->cost }} sao)</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($rewards->isEmpty())
        <section class="m-auto max-w-xl rounded-3xl bg-white p-8 text-center shadow-sm">
            <div class="text-7xl" aria-hidden="true">🎁</div>
            <h2 class="mt-3 text-2xl font-bold text-sky-900">Chưa có món quà nào</h2>
            <p class="mt-1 text-xl">Con rủ bố mẹ đặt quà cho mình nhé!</p>
        </section>
    @endif

    <ul class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
        @foreach ($rewards as $reward)
            @php $missing = $reward->cost - $stars; @endphp
            <li wire:key="reward-{{ $reward->id }}">
                <button type="button" wire:click="choose('{{ $reward->id }}')" @disabled($missing > 0)
                        @class(['flex h-full min-h-48 w-full flex-col items-center justify-center gap-2 rounded-3xl p-4 text-center', 'bg-white shadow-lg ring-4 ring-orange-600 motion-safe:transition motion-safe:active:scale-95' => $missing <= 0, 'bg-white/70' => $missing > 0])>
                    <span @class(['text-6xl', 'grayscale' => $missing > 0]) aria-hidden="true">{{ $reward->iconEmoji() }}</span>
                    <span class="text-xl font-bold">{{ $reward->title }}</span>
                    <span class="text-lg font-semibold text-amber-900">⭐ {{ $reward->cost }}</span>
                    <span @class(['text-lg font-semibold', 'text-emerald-800' => $missing <= 0, 'text-slate-700' => $missing > 0])>{{ $missing > 0 ? "Còn thiếu {$missing} sao" : 'Đổi được rồi!' }}</span>
                </button>
            </li>
        @endforeach
    </ul>

    @if ($choosing)
        <div class="fixed inset-0 z-10 flex items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-title" x-data x-on:keydown.escape.window="$wire.cancel()">
            <div class="w-full max-w-md space-y-5 rounded-3xl bg-white p-6 text-center" x-init="$nextTick(() => $refs.confirm.focus())">
                <div class="text-7xl" aria-hidden="true">{{ $choosing->iconEmoji() }}</div>
                <h2 id="confirm-title" class="text-2xl font-bold">Đổi {{ $choosing->cost }} sao lấy "{{ $choosing->title }}" nhé?</h2>
                <p class="text-lg">Con sẽ còn lại {{ max(0, $stars - $choosing->cost) }} sao.</p>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" wire:click="cancel" class="h-16 rounded-2xl bg-slate-200 text-xl font-bold">Để dành</button>
                    <button type="button" x-ref="confirm" wire:click="confirm" wire:loading.attr="disabled" class="h-16 rounded-2xl bg-orange-700 text-xl font-bold text-white">Đổi quà</button>
                </div>
            </div>
        </div>
    @endif
</div>
