@php
    $lessonsToday = $days[6]['lessons'];
    $studiedDays = count(array_filter($days, fn (array $day): bool => $day['lessons'] > 0));
@endphp

<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" current="kids.show" />

    <section class="rounded-2xl bg-gradient-to-br from-sky-700 to-sky-900 p-5 text-white shadow-sm" x-data="{ help: false }">
        <h2 class="text-lg font-semibold">Đến giờ của {{ $kid->nickname }}?</h2>
        <p class="mt-1 text-sm text-sky-50">Máy sẽ chỉ mở được trang của con trong {{ config('app.name') }}. Muốn thoát phải nhập mã PIN.</p>
        <button type="button" wire:click="handOver" wire:loading.attr="disabled" class="mt-4 w-full rounded-xl bg-white py-3 font-semibold text-sky-900">Đưa máy cho con</button>
        <button type="button" x-on:click="help = ! help" x-bind:aria-expanded="help" class="mt-3 text-sm text-sky-50 underline underline-offset-2">Giữ con không thoát ra ngoài trình duyệt</button>
        <div x-show="help" x-cloak class="mt-2 space-y-1 text-sm text-sky-50">
            <p>Trang web không khóa được cả máy. Bạn bật thêm một trong hai cách này:</p>
            <p><strong>iPad:</strong> Cài đặt → Trợ năng → Truy cập được hướng dẫn, rồi bấm nút nguồn (hoặc nút Home) 3 lần khi đang mở trang.</p>
            <p><strong>Android:</strong> Cài đặt → Bảo mật → Ghim ứng dụng, rồi ghim trình duyệt từ màn hình ứng dụng gần đây. Tên mục có thể khác tùy máy.</p>
        </div>
    </section>

    @if ($requests->isNotEmpty())
        <section class="rounded-2xl border border-amber-300 bg-amber-50 p-4">
            <h2 class="font-semibold text-amber-950">🎁 {{ $kid->nickname }} muốn đổi quà</h2>
            <ul class="mt-2 divide-y divide-amber-200">
                @foreach ($requests as $request)
                    <li wire:key="request-{{ $request->id }}" class="flex flex-wrap items-center gap-2 py-3">
                        <div class="min-w-0 basis-full sm:flex-1 sm:basis-40"><p class="font-medium">{{ $request->title }}</p><p class="text-sm text-amber-900">⭐ {{ $request->cost }} · {{ $request->created_at->format('H:i d/m') }}</p></div>
                        <button type="button" wire:click="decide('{{ $request->id }}', false)" class="flex-1 rounded-lg border border-amber-400 bg-white px-3 py-2 text-sm font-medium">Để sau, trả lại sao</button>
                        <button type="button" wire:click="decide('{{ $request->id }}', true)" class="flex-1 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">Đã trao</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-2xl bg-white p-3 shadow-sm"><p class="text-xs text-gray-500">Hôm nay</p><p class="mt-1 font-semibold">{{ $lessonsToday > 0 ? "✅ {$lessonsToday} bài" : 'Chưa học' }}</p></div>
        <div class="rounded-2xl bg-white p-3 shadow-sm"><p class="text-xs text-gray-500">Sao đang có</p><p class="mt-1 font-semibold">⭐ {{ $stars }}</p></div>
        <div class="rounded-2xl bg-white p-3 shadow-sm"><p class="text-xs text-gray-500">Giờ chơi còn</p><p class="mt-1 font-semibold">{{ $play->remainingMinutes() }} phút</p></div>
    </section>

    <section class="rounded-2xl bg-white p-4 shadow-sm">
        <div class="flex items-baseline justify-between"><h2 class="font-semibold">7 ngày gần nhất</h2><p class="text-sm text-gray-500">Học {{ $studiedDays }}/7 ngày</p></div>
        <ol class="mt-3 grid grid-cols-7 gap-1 text-center">
            @foreach ($days as $day)
                <li class="space-y-1">
                    <span @class(['mx-auto flex h-10 w-10 items-center justify-center rounded-full text-sm font-semibold', 'bg-emerald-700 text-white' => $day['lessons'] > 0, 'bg-gray-100 text-gray-500' => $day['lessons'] === 0])>{{ $day['lessons'] ?: '–' }}<span class="sr-only"> bài</span></span>
                    <span class="block text-xs text-gray-500">{{ $day['date']->dayOfWeekIso === 7 ? 'CN' : 'T'.($day['date']->dayOfWeekIso + 1) }}</span>
                </li>
            @endforeach
        </ol>
        <p class="mt-3 text-xs text-gray-500">Số trong vòng tròn là số bài đã xong. Học đủ 5 ngày từ thứ 2 tới chủ nhật được thưởng 10 sao.</p>
    </section>

    <section class="divide-y divide-gray-100 rounded-2xl bg-white shadow-sm">
        <a href="{{ route('kids.school', $kid) }}" wire:navigate class="flex items-center gap-3 p-4"><span class="text-2xl" aria-hidden="true">🎒</span><span class="min-w-0 flex-1"><span class="block font-medium">{{ $toReviewCount > 0 ? "{$toReviewCount} bài con nộp đang chờ chấm" : ($homeworkCount > 0 ? "Còn {$homeworkCount} bài tập về nhà" : 'Bài tập, thời khóa biểu, nhận xét của cô') }}</span><span class="block text-sm text-gray-500">{{ $homeworkCount > 0 ? 'Xem hạn nộp và thời khóa biểu' : 'App nhắc soạn cặp mỗi tối' }}</span></span><span class="text-gray-400" aria-hidden="true">›</span></a>
        <a href="{{ route('kids.skills', $kid) }}" wire:navigate class="flex items-center gap-3 p-4"><span class="text-2xl" aria-hidden="true">✏️</span><span class="min-w-0 flex-1"><span class="block font-medium">Đang luyện {{ count($enabledSkills) }} dạng bài</span><span class="block truncate text-sm text-gray-500">{{ implode(' · ', array_map(fn ($skill) => $skill->label(), $enabledSkills)) }}</span></span><span class="text-gray-400" aria-hidden="true">›</span></a>
        @unless ($hasRewards)
            <a href="{{ route('kids.rewards', $kid) }}" wire:navigate class="flex items-center gap-3 p-4"><span class="text-2xl" aria-hidden="true">🎁</span><span class="flex-1"><span class="block font-medium">Đặt phần thưởng đầu tiên</span><span class="block text-sm text-gray-500">Có quà để đổi, con sẽ thích học hơn.</span></span><span class="text-gray-400" aria-hidden="true">›</span></a>
        @endunless
        <a href="{{ route('kids.create') }}" wire:navigate class="flex items-center gap-3 p-4"><span class="text-2xl" aria-hidden="true">➕</span><span class="flex-1 font-medium">Thêm bé khác</span><span class="text-gray-400" aria-hidden="true">›</span></a>
    </section>
</div>
