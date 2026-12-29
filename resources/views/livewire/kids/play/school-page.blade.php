<div class="flex flex-1 flex-col gap-5">
    <x-kids.top-bar title="Chuẩn bị đi học" />

    <div class="grid items-start gap-5 md:grid-cols-2">
        <section class="rounded-3xl bg-white p-5 shadow-sm">
            <h2 class="text-2xl font-bold text-sky-900">📝 Bài tập về nhà</h2>
            @if ($homework->isEmpty())
                <p class="mt-3 text-xl">{{ $doneToday->isEmpty() ? 'Không có bài tập nào đang chờ.' : 'Con làm hết bài tập rồi! 🎉' }}</p>
            @endif
            <ul class="mt-3 space-y-3">
                @foreach ($homework as $item)
                    <li wire:key="homework-{{ $item->id }}">
                        <div class="flex min-h-16 items-center gap-2 rounded-2xl border-4 {{ $item->review ? 'border-amber-400' : 'border-slate-200' }} p-2">
                            <button type="button" wire:click="mark('{{ $item->id }}', true)" wire:loading.attr="disabled" class="flex h-14 w-14 shrink-0 items-center justify-center" aria-label="Đánh dấu xong: {{ $item->title }}"><span class="h-9 w-9 rounded-full border-4 border-slate-400"></span></button>
                            <a href="{{ route('kids.play.homework', $item->id) }}" class="flex min-w-0 flex-1 items-center gap-3 py-1">
                                <span class="min-w-0 flex-1"><span class="block text-xl font-semibold">{{ $item->title }}</span><span class="text-lg text-slate-700">{{ $item->review ? 'Sửa lại rồi nộp nhé' : $item->dueLabel($today) }}</span></span>
                                <span class="shrink-0 rounded-xl bg-sky-800 px-4 py-3 text-lg font-bold text-white">Làm bài</span>
                            </a>
                        </div>
                    </li>
                @endforeach
                @foreach ($doneToday as $item)
                    <li wire:key="done-{{ $item->id }}" class="flex min-h-16 items-center gap-4 rounded-2xl bg-emerald-50 p-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-xl font-bold text-white" aria-label="Đã xong">✓</span>
                        <a href="{{ route('kids.play.homework', $item->id) }}" class="min-w-0 flex-1 py-2 text-xl font-semibold">{{ $item->title }}</a>
                        @if ($item->review)
                            <span class="shrink-0 px-2 text-lg font-bold text-emerald-800">🌟 Đạt</span>
                        @else
                            <button type="button" wire:click="mark('{{ $item->id }}', false)" class="h-14 shrink-0 px-3 text-base text-sky-900 underline">Chưa xong</button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm">
            <h2 class="text-2xl font-bold text-sky-900">🎒 Soạn cặp</h2>
            @if ($next === null)
                <p class="mt-3 text-xl">Chưa có thời khóa biểu. Con nhờ bố mẹ nhập giúp nhé.</p>
            @else
                <p class="mt-1 text-xl">Cho {{ $next['date']->isSameDay($today->addDay()) ? 'ngày mai, ' : '' }}{{ mb_strtolower(\App\Models\Kids\KidTimetableDay::weekdayLabel($next['date']->dayOfWeekIso)) }} {{ $next['date']->format('d/m') }}</p>
                {{-- Đánh dấu chỉ nằm trên máy, theo từng ngày, không cần lưu lên server. --}}
                <ul class="mt-3 space-y-3" wire:ignore x-data="kidBag('{{ $kid->id }}:{{ $next['date']->toDateString() }}')">
                    @foreach ([...array_map(fn ($subject) => 'Sách vở '.$subject, $next['day']->subjects()), ...($next['day']->bring ? [$next['day']->bring] : [])] as $index => $thing)
                        <li>
                            <button type="button" x-on:click="toggle({{ $index }})" x-bind:aria-pressed="packed.includes({{ $index }})" class="flex min-h-16 w-full items-center gap-4 rounded-2xl border-4 p-3 text-left text-xl font-semibold" x-bind:class="packed.includes({{ $index }}) ? 'border-emerald-700 bg-emerald-50' : 'border-slate-200'">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border-4 text-xl" x-bind:class="packed.includes({{ $index }}) ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-400'" aria-hidden="true"><span x-show="packed.includes({{ $index }})">✓</span></span>
                                {{ $thing }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
