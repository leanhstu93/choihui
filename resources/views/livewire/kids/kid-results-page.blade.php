<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" current="kids.results" />

    @if ($sessions->isEmpty())
        <section class="rounded-2xl bg-white p-6 text-center shadow-sm">
            <div class="text-5xl" aria-hidden="true">📊</div>
            <h2 class="mt-3 text-lg font-semibold">Chưa có kết quả</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-gray-600">Khi {{ $kid->nickname }} làm xong bài đầu tiên, bạn sẽ thấy con vững dạng nào và hay sai câu nào.</p>
            <a href="{{ route('kids.show', $kid) }}" wire:navigate class="mt-4 inline-block rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white">Đưa máy cho con</a>
        </section>
    @else
        <section class="rounded-2xl bg-white p-4 shadow-sm">
            <h2 class="font-semibold">Đúng ngay lần đầu, theo dạng</h2>
            <p class="text-sm text-gray-500">30 ngày gần nhất</p>
            <ul class="mt-3 space-y-3">
                @foreach ($skills as $skill)
                    @continue(! isset($bySkill[$skill->value]))
                    @php $percent = (int) round($bySkill[$skill->value]['correct'] / $bySkill[$skill->value]['total'] * 100); @endphp
                    <li>
                        <div class="flex justify-between gap-3 text-sm"><span>{{ $skill->label() }}</span><span class="shrink-0 font-semibold">{{ $percent }}% <span class="font-normal text-gray-500">({{ $bySkill[$skill->value]['correct'] }}/{{ $bySkill[$skill->value]['total'] }})</span></span></div>
                        <div class="mt-1 h-2 rounded-full bg-gray-100" aria-hidden="true"><div class="h-2 rounded-full bg-emerald-700" style="width: {{ $percent }}%"></div></div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-2xl bg-white p-4 shadow-sm">
            <h2 class="font-semibold">Câu hay sai nhất</h2>
            @if ($missed === [])
                <p class="mt-1 text-sm text-gray-600">30 ngày qua con chưa sai câu nào ở lần đầu. 🎉</p>
            @else
                <p class="text-sm text-gray-500">App tự cho con ôn lại các câu này. Bạn có thể hỏi con lúc đi đường.</p>
                <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($missed as $item)
                        <li class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2"><span class="font-medium">{{ $item['solution'] }}</span><span class="text-sm text-gray-600">sai {{ $item['wrong'] }} lần</span></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl bg-white shadow-sm">
            <h2 class="p-4 pb-2 font-semibold">Từng bài</h2>
            <ul class="divide-y divide-gray-100">
                @foreach ($sessions as $practice)
                    <li wire:key="practice-{{ $practice->id }}">
                        <details>
                            <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm"><span>@weekday($practice->finished_at), {{ $practice->finished_at->format('H:i d/m/Y') }}</span><span class="font-semibold">Đúng ngay {{ $practice->first_try_correct }}/10</span></summary>
                            <ol class="space-y-1 px-4 pb-4 text-sm">
                                @foreach ($practice->questions as $row)
                                    @php $question = $row->question(); @endphp
                                    <li class="rounded-lg bg-gray-50 px-3 py-2">
                                        <div class="flex justify-between gap-3"><span class="font-medium">{{ $question->solution }}@if ($row->is_review) <span class="font-normal text-gray-500">· câu ôn</span>@endif</span><span @class(['shrink-0', 'text-emerald-800' => $row->first_correct, 'text-amber-800' => ! $row->first_correct])>{{ $row->first_correct ? '✓ Đúng ngay' : '↻ Sai lần đầu' }}</span></div>
                                        @if ($question->story) <p class="text-gray-600">{{ $question->story }}</p> @endif
                                        @unless ($row->first_correct) <p class="text-gray-600">Con trả lời: {{ $row->first_answer }}@if ($row->second_answer !== null), rồi {{ $row->second_answer }}@endif</p> @endunless
                                    </li>
                                @endforeach
                            </ol>
                        </details>
                    </li>
                @endforeach
            </ul>
            @if ($hasMore) <button type="button" wire:click="showMore" class="w-full border-t border-gray-100 py-3 text-sm font-medium text-emerald-700">Xem thêm</button> @endif
        </section>
    @endif
</div>
