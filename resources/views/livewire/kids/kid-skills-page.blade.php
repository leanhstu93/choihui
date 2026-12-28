<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" :step="$step" current="kids.skills" />

    <div>
        <h2 class="text-lg font-semibold">{{ $kid->nickname }} đã học những dạng nào?</h2>
        <p class="text-sm text-gray-600">Chỉ bật dạng con đã học ở lớp, để con không gặp bài lạ. Bấm là lưu ngay.</p>
    </div>

    @if ($actionError) <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $actionError }}</p> @endif

    <ul class="divide-y divide-gray-100 rounded-2xl bg-white shadow-sm">
        @foreach ($skills as $skill)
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
            </li>
        @endforeach
    </ul>

    @if ($step > 0)
        <a href="{{ route('kids.rewards', [$kid, 'buoc' => 3]) }}" wire:navigate class="block w-full rounded-lg bg-emerald-700 py-3 text-center text-sm font-semibold text-white">Tiếp tục</a>
    @endif
</div>
