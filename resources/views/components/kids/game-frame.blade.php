@props(['title', 'play'])

{{-- Khung chung của các trò chơi: giờ còn lại, lời nhắc hết giờ, màn khóa, màn thắng (K13). Dữ liệu Alpine nằm ở thẻ bao ngoài. --}}
<x-kids.top-bar :title="$title">
    <span x-show="remaining > 0" class="flex h-14 items-center gap-1.5 rounded-2xl bg-white px-4 text-lg font-bold text-violet-900 shadow-sm"><span aria-hidden="true">⏳</span><span x-text="Math.ceil(remaining / 60) + ' phút'"></span></span>
</x-kids.top-bar>

<p x-show="phase === 'playing' && remaining <= 120 && remaining > 0" x-cloak role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950">⏳ Sắp hết giờ chơi rồi, con chơi nốt ván này nhé.</p>
<p x-show="phase === 'playing' && remaining <= 0" x-cloak role="status" class="rounded-2xl bg-amber-100 px-4 py-3 text-center text-lg font-semibold text-amber-950">⏰ Hết giờ rồi. Con chơi nốt ván này thôi nhé!</p>
<p x-show="error" x-cloak role="alert" x-text="error" class="rounded-2xl bg-white px-4 py-3 text-center text-lg font-semibold text-violet-900"></p>

@if (! $play->canPlay())
    <x-kids.play-locked :play="$play" />
@else
    <section x-show="phase === 'setup'" class="m-auto w-full max-w-xl space-y-6 rounded-3xl bg-white p-6 shadow-lg sm:p-8">
        {{ $setup }}
        <button type="button" x-on:click="start()" x-bind:disabled="busy" class="h-20 w-full rounded-3xl bg-violet-700 text-2xl font-bold text-white shadow-lg disabled:opacity-60">Bắt đầu</button>
    </section>
@endif

{{ $slot }}

<section x-show="phase === 'won'" x-cloak class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-8 text-center shadow-lg" role="status">
    {{ $won }}
    <button type="button" x-show="remaining > 0" x-on:click="phase = 'setup'" class="h-16 w-full rounded-2xl bg-violet-700 text-xl font-bold text-white">Chơi ván mới</button>
    <p x-show="remaining <= 0" class="text-xl font-semibold">Hôm nay hết giờ chơi rồi. Hẹn con ngày mai!</p>
    <a href="{{ route('kids.play.home') }}" class="flex h-16 items-center justify-center rounded-2xl bg-sky-100 text-xl font-bold text-sky-900">Về nhà</a>
</section>

<section x-show="phase === 'over'" x-cloak class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-8 text-center shadow-lg" role="status">
    <div class="text-7xl" aria-hidden="true">🌙</div>
    <h2 class="text-2xl font-bold text-sky-900">Hết giờ chơi rồi. Hẹn con ngày mai!</h2>
    <a href="{{ route('kids.play.home') }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">Về nhà</a>
</section>
