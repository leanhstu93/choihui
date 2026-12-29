@props(['play'])

<section class="m-auto w-full max-w-xl space-y-5 rounded-3xl bg-white p-8 text-center shadow-lg">
    <div class="text-7xl" aria-hidden="true">{{ $play->remainingSeconds <= 0 ? '🌙' : '✏️' }}</div>
    <h2 class="text-2xl font-bold text-sky-900">{{ $play->remainingSeconds <= 0 ? 'Hôm nay hết giờ chơi rồi. Hẹn con ngày mai!' : 'Làm xong 1 bài để chơi nhé' }}</h2>
    <a href="{{ $play->remainingSeconds <= 0 ? route('kids.play.home') : route('kids.play.subjects') }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 text-xl font-bold text-white">{{ $play->remainingSeconds <= 0 ? 'Về nhà' : 'Đi học nào' }}</a>
</section>
