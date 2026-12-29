<div class="space-y-4">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Góc của con</h1>
            <p class="text-sm text-gray-500">Học mỗi ngày một chút, nhận sao, đổi quà</p>
        </div>
        @if ($kids->isNotEmpty() && $kids->count() < \App\Models\Kids\KidProfile::MAX_PER_USER)
            <a href="{{ route('kids.create') }}" wire:navigate class="shrink-0 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">+ Thêm bé</a>
        @endif
    </div>

    @if ($kids->isEmpty())
        <section class="rounded-2xl bg-white p-6 text-center shadow-sm">
            <div class="text-5xl" aria-hidden="true">🧒</div>
            <h2 class="mt-3 text-lg font-semibold">Tạo góc riêng cho con</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-gray-600">Mỗi ngày 10 câu Toán lớp 2, làm đúng được sao, đủ sao thì đổi quà bố mẹ đặt. Học xong con được chơi một lúc.</p>
            <ol class="mx-auto mt-5 grid max-w-md gap-2 text-left text-sm sm:grid-cols-3 sm:text-center">
                @foreach (['🐰' => 'Tạo hồ sơ', '✏️' => 'Chọn dạng bài con đã học', '🎁' => 'Đặt phần thưởng'] as $icon => $label)
                    <li class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-3 sm:flex-col sm:gap-1"><span class="text-2xl" aria-hidden="true">{{ $icon }}</span><span>{{ $loop->iteration }}. {{ $label }}</span></li>
                @endforeach
            </ol>
            <a href="{{ route('kids.create') }}" wire:navigate class="mt-5 inline-block rounded-lg bg-emerald-700 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Bắt đầu</a>
        </section>
    @else
        <ul class="divide-y divide-gray-100 rounded-2xl bg-white shadow-sm">
            @foreach ($kids as $kid)
                <li wire:key="kid-{{ $kid->id }}">
                    <a href="{{ route('kids.show', $kid) }}" wire:navigate class="flex items-center gap-3 p-4 hover:bg-gray-50">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-sky-100 text-2xl" aria-hidden="true">{{ $kid->avatarEmoji() }}</span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $kid->nickname }}</span><span class="text-sm text-gray-500">Lớp {{ $kid->grade }}</span></span>
                        <span class="text-sm font-semibold text-amber-800">⭐ {{ (int) $kid->stars }}</span>
                        <span class="text-gray-400" aria-hidden="true">›</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
