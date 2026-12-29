@php $inputClass = 'w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600'; @endphp

<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" current="kids.tests" />
    @if ($actionError) <p role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $actionError }}</p> @endif

    @if ($tests->isNotEmpty())
        <section class="rounded-2xl bg-white shadow-sm">
            <h2 class="p-4 pb-2 font-semibold">📋 Đề của {{ $kid->nickname }}</h2>
            <ul class="divide-y divide-gray-100">
                @foreach ($tests as $test)
                    @php $last = $test->attempts->first(); $ready = count($test->readyQuestions()); @endphp
                    <li wire:key="test-{{ $test->id }}">
                        <a href="{{ route('kids.test', [$kid, $test->id]) }}" wire:navigate class="flex items-center gap-3 px-4 py-3">
                            <span class="text-2xl" aria-hidden="true">{{ $test->subject->icon() }}</span>
                            <span class="min-w-0 flex-1"><span class="block font-medium">{{ $test->title }}</span><span class="block text-sm text-gray-500">{{ $ready }} câu{{ $ready < count($test->questions) ? ', '.(count($test->questions) - $ready).' câu chưa chọn đáp án' : '' }}{{ $last ? ' · làm '.$test->attempts->count().' lần' : ' · chưa làm' }}</span></span>
                            @if ($last) <span class="shrink-0 text-right"><span class="block text-lg font-semibold text-emerald-800">{{ $last->mark() }}</span><span class="block text-xs text-gray-500">điểm lần cuối</span></span> @endif
                            <span class="text-gray-400" aria-hidden="true">›</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($weakTags !== [])
        <section class="rounded-2xl bg-white p-4 shadow-sm">
            <h2 class="font-semibold">Hay sai nhất, 30 ngày qua</h2>
            <ul class="mt-2 divide-y divide-gray-100">
                @foreach ($weakTags as $row)
                    <li class="flex justify-between gap-3 py-2"><span class="font-medium">{{ $row['tag'] }}</span><span class="shrink-0 text-sm text-gray-600">sai {{ $row['wrong'] }}/{{ $row['total'] }} câu</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">Soạn đề mới</h2>
        <p class="text-sm text-gray-600">Đặt tên, chọn môn, rồi nhập từng câu hoặc dán cả đề. {{ $kid->nickname }} làm trong app, app tự chấm.</p>
        <form wire:submit="create" class="grid items-start gap-3 sm:grid-cols-[1fr_10rem_auto]">
            <x-field label="Tên đề" name="title"><input id="title" type="text" maxlength="100" autocomplete="off" placeholder="Đề ôn Toán tuần 17" wire:model="title" class="{{ $inputClass }}"></x-field>
            <x-field label="Môn" name="subject"><select id="subject" wire:model="subject" class="{{ $inputClass }}">@foreach ($subjects as $option) <option value="{{ $option->value }}">{{ $option->label() }}</option> @endforeach</select></x-field>
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white sm:mt-6">Tạo đề</button>
        </form>
    </section>

    <section class="rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">Thêm đề mẫu</h2>
        <p class="text-sm text-gray-600">Thêm xong bạn sửa hay xóa câu tùy ý.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            @foreach ($samples as $key => $sample)
                <button type="button" wire:click="addSample('{{ $key }}')" wire:loading.attr="disabled" class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 text-left"><span class="text-2xl" aria-hidden="true">{{ $sample['subject']->icon() }}</span><span class="flex-1 text-sm font-medium">{{ $sample['title'] }}</span><span class="text-sm font-semibold text-emerald-700">+ Thêm</span></button>
            @endforeach
        </div>
    </section>
</div>
