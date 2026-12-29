<div class="flex flex-1 flex-col gap-5">
    <x-kids.top-bar :title="$pet ? $pet->name : 'Nhận nuôi một bạn thú'" />

    @if ($message) <p role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-xl font-semibold text-amber-950">{{ $message }}</p> @endif

    @if ($pet === null)
        <section class="m-auto w-full max-w-2xl space-y-6 rounded-3xl bg-white p-6 shadow-lg sm:p-8">
            <div>
                <h2 class="text-xl font-bold text-sky-900">Trong quả trứng là bạn nào?</h2>
                <div class="mt-3 grid grid-cols-3 gap-3">
                    @foreach ($allSpecies as $key => $emoji)
                        <button type="button" wire:click="$set('species', '{{ $key }}')" aria-pressed="{{ $species === $key ? 'true' : 'false' }}" aria-label="{{ ['meo' => 'Mèo', 'cho' => 'Chó', 'tho' => 'Thỏ', 'ga' => 'Gà', 'rong' => 'Rồng', 'khung_long' => 'Khủng long'][$key] }}" @class(['h-24 rounded-2xl border-4 text-5xl', 'border-violet-700 bg-violet-50' => $species === $key, 'border-slate-200' => $species !== $key])>{{ $emoji }}</button>
                    @endforeach
                </div>
            </div>
            <div>
                <h2 class="text-xl font-bold text-sky-900">Con đặt tên gì?</h2>
                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($names as $option)
                        <button type="button" wire:click="$set('name', '{{ $option }}')" aria-pressed="{{ $name === $option ? 'true' : 'false' }}" @class(['h-14 rounded-2xl border-4 px-4 text-xl font-semibold', 'border-violet-700 bg-violet-50' => $name === $option, 'border-slate-200' => $name !== $option])>{{ $option }}</button>
                    @endforeach
                </div>
            </div>
            <button type="button" wire:click="adopt" wire:loading.attr="disabled" @disabled($species === '' || $name === '') class="h-20 w-full rounded-3xl bg-emerald-700 text-2xl font-bold text-white shadow-lg disabled:bg-slate-300 disabled:text-slate-700">Nhận nuôi</button>
        </section>
    @else
        <div class="grid flex-1 items-center gap-5 md:grid-cols-2">
            <button type="button" x-data="{ hop: false }" x-on:click="hop = true; setTimeout(() => hop = false, 700)" x-on:pet-fed.window="hop = true; setTimeout(() => hop = false, 1400)" class="relative flex min-h-72 items-end justify-center overflow-hidden rounded-3xl bg-gradient-to-b from-sky-300 to-emerald-300 pb-8 shadow-lg md:min-h-96" aria-label="Vuốt ve {{ $pet->name }}">
                <span class="absolute left-6 top-5 text-5xl" aria-hidden="true">☀️</span><span class="absolute right-8 top-10 text-4xl" aria-hidden="true">☁️</span>
                <span class="relative leading-none" x-bind:class="hop ? 'motion-safe:animate-bounce' : ''" style="font-size: {{ [7, 5.5, 7, 8.5, 10, 11.5][$stage['level']] }}rem" aria-hidden="true">{{ $pet->emoji() }}@if ($stage['accessory'])<span class="absolute left-1/2 top-0 -translate-x-1/2 -translate-y-2/3" style="font-size: 0.4em">{{ $stage['accessory'] }}</span>@endif</span>
                <span x-show="hop" x-cloak class="absolute left-1/2 top-10 -translate-x-1/2 text-5xl" aria-hidden="true">💛</span>
            </button>
            <section class="space-y-4 rounded-3xl bg-white p-6 text-center shadow-lg">
                <p class="text-lg text-slate-700">{{ $stage['name'] }}</p>
                <h2 class="text-3xl font-bold text-sky-900">{{ $pet->meals === 0 ? "{$pet->name} còn ngủ trong trứng" : "{$pet->name} rất vui gặp {$kid->nickname}!" }}</h2>
                @if ($stage['next'])
                    <p class="text-xl">{{ $pet->meals === 0 ? 'Cho 1 phần ăn để trứng nở nhé.' : "Ăn {$stage['next']} bữa nữa là {$pet->name} lớn thêm." }}</p>
                @else
                    <p class="text-xl">{{ $pet->name }} đã lớn hết cỡ. Con nuôi giỏi quá!</p>
                @endif
                @if ($food > 0)
                    <button type="button" wire:click="feed" wire:loading.attr="disabled" class="h-20 w-full rounded-3xl bg-orange-700 text-2xl font-bold text-white shadow-lg disabled:opacity-60">🍎 Cho ăn (còn {{ $food }})</button>
                @else
                    <p class="text-xl font-semibold">Học xong 1 bài là có 1 phần ăn cho {{ $pet->name }}.</p>
                    <a href="{{ route('kids.play.subjects') }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">✏️ Đi học nào</a>
                @endif
            </section>
        </div>
    @endif
</div>
