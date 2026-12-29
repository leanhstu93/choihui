<div class="flex flex-1 flex-col gap-5">
    <x-kids.top-bar title="Đề ôn" />
    @if ($tests->isEmpty())
        <p class="m-auto max-w-lg rounded-3xl bg-white p-8 text-center text-2xl font-semibold shadow-lg">Chưa có đề nào. Con nhờ bố mẹ soạn giúp nhé.</p>
    @else
        <ul class="grid gap-4 md:grid-cols-2">
            @foreach ($tests as $row)
                <li class="flex flex-col gap-3 rounded-3xl bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-4">
                        <span class="text-5xl" aria-hidden="true">{{ $row['test']->subject->icon() }}</span>
                        <div class="min-w-0 flex-1"><h2 class="text-xl font-bold text-sky-900">{{ $row['test']->title }}</h2><p class="text-lg text-slate-700">{{ $row['count'] }} câu{{ $row['mark'] !== null ? ' · lần trước '.$row['mark'].' điểm' : '' }}</p></div>
                    </div>
                    <div class="mt-auto grid gap-3 {{ $row['missed'] > 0 ? 'grid-cols-2' : '' }}">
                        <a href="{{ route('kids.play.test', $row['test']->id) }}" class="flex h-16 items-center justify-center rounded-2xl bg-emerald-700 px-3 text-center text-lg font-bold text-white">{{ $row['unfinished'] ? 'Làm tiếp' : ($row['mark'] !== null ? 'Làm lại đề' : 'Làm đề') }}</a>
                        @if ($row['missed'] > 0) <a href="{{ route('kids.play.test', [$row['test']->id, 'cau_sai' => 1]) }}" class="flex h-16 items-center justify-center rounded-2xl bg-amber-200 px-3 text-center text-lg font-bold text-amber-950">Luyện {{ $row['missed'] }} câu sai</a> @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
