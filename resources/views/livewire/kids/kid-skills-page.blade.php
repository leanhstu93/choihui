<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" :step="$step" current="kids.skills" />

    <div>
        <h2 class="text-lg font-semibold">{{ $kid->nickname }} đã học những dạng nào?</h2>
        <p class="text-sm text-gray-600">Chỉ bật dạng con đã học ở lớp, để con không gặp bài lạ. Bấm là lưu ngay.</p>
    </div>

    @if ($actionError) <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $actionError }}</p> @endif

    @foreach ($subjects as $subject)
    <section class="space-y-2">
    <h3 class="px-1 text-sm font-semibold text-gray-600">{{ $subject->icon() }} {{ $subject->label() }}</h3>
    @if ($subject !== \App\Enums\Kids\KidSubject::Toan)
        <p class="px-1 text-sm text-gray-500">Câu hỏi do app tự soạn. Bạn bấm "Xem trước" để duyệt rồi hãy bật cho con.</p>
    @else
        <p class="px-1 text-sm text-gray-500">Đề do app sinh ngẫu nhiên, mỗi lần một khác. Bấm "Xem câu ví dụ" để biết con sẽ gặp gì.</p>
    @endif
    <ul class="divide-y divide-gray-100 rounded-2xl bg-white shadow-sm">
        @foreach ($skills as $skill)
            @continue($skill->subject() !== $subject)
            @php
                $isOn = in_array($skill, $enabled, true);
                $row = $bySkill[$skill->value] ?? null;
            @endphp
            <li wire:key="skill-{{ $skill->value }}">
                <button type="button" role="switch" aria-checked="{{ $isOn ? 'true' : 'false' }}" wire:click="toggle('{{ $skill->value }}')" class="flex w-full items-center gap-3 p-4 text-left">
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium">{{ $skill->label() }}</span>
                        <span class="block text-sm text-gray-500">{{ $skill->example() }}</span>
                        @if ($row) <span class="block text-sm text-gray-700">30 ngày qua: đúng lần đầu {{ round($row['correct'] / $row['total'] * 100) }}% ({{ $row['correct'] }}/{{ $row['total'] }} câu)</span> @endif
                    </span>
                    <span @class(['relative h-7 w-12 shrink-0 rounded-full transition', 'bg-emerald-700' => $isOn, 'bg-gray-300' => ! $isOn]) aria-hidden="true"><span @class(['absolute top-0.5 h-6 w-6 rounded-full bg-white shadow transition-all', 'left-[1.375rem]' => $isOn, 'left-0.5' => ! $isOn])></span></span>
                </button>
                    <div class="px-4 pb-3">
                        <button type="button" wire:click="togglePreview('{{ $skill->value }}')" aria-expanded="{{ $previewSkill === $skill->value ? 'true' : 'false' }}" class="py-1 text-sm font-medium text-emerald-700">{{ $previewSkill === $skill->value ? 'Đóng' : ($subject === \App\Enums\Kids\KidSubject::Toan ? 'Xem câu ví dụ' : 'Xem trước câu hỏi') }}</button>
                        @if ($previewSkill === $skill->value)
                            <ol class="mt-1 grid gap-x-4 gap-y-1 text-sm text-gray-700 sm:grid-cols-2">
                                @foreach ($preview as $solution) <li>{{ $loop->iteration }}. {{ $solution }}</li> @endforeach
                            </ol>
                        @endif
                    </div>
            </li>
        @endforeach
    </ul>
    </section>
    @endforeach

    @if ($step > 0)
        <a href="{{ route('kids.rewards', [$kid, 'buoc' => 3]) }}" wire:navigate class="block w-full rounded-lg bg-emerald-700 py-3 text-center text-sm font-semibold text-white">Tiếp tục</a>
    @endif
</div>
