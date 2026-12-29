@php $inputClass = 'w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600'; @endphp

<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" current="kids.school" />

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">📝 Bài tập về nhà</h2>
        <form wire:submit="addHomework" x-data="photoPicker(2000)" class="grid items-start gap-3 sm:grid-cols-[1fr_10rem_auto]">
            <x-field label="Bài tập" name="homeworkTitle"><input id="homeworkTitle" type="text" maxlength="200" autocomplete="off" placeholder="Toán: bài 2, 3 trang 45" wire:model="homeworkTitle" class="{{ $inputClass }}"></x-field>
            <x-field label="Nộp ngày" name="homeworkDueOn"><x-date-input id="homeworkDueOn" model="homeworkDueOn" /></x-field>
            <button type="submit" wire:loading.attr="disabled" x-bind:disabled="busy" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50 max-sm:order-last sm:mt-6">Thêm</button>
            <div class="sm:col-span-3"><x-photo-field label="Ảnh đề cô giao (không bắt buộc)" :saved-photos="collect()" :photos="$photos" photo-route="kids.homework.photo" hint="Tối đa {{ \App\Enums\Kids\HomeworkPhotoKind::De->max() }} ảnh. Có ảnh thì không cần gõ tên bài." /></div>
        </form>
        @if ($openHomework->isEmpty() && $doneHomework->isEmpty())
            <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">Ghi hoặc chụp bài cô giao. {{ $kid->nickname }} mở ra xem đề, viết lên đề hoặc chụp bài làm trên giấy rồi nộp để bạn chấm.</p>
        @endif
        <ul class="divide-y divide-gray-100">
            @foreach ($openHomework as $item)
                <li wire:key="homework-{{ $item->id }}" class="flex items-center gap-3 py-2">
                    <button type="button" wire:click="markHomework('{{ $item->id }}', true)" class="flex h-11 w-11 shrink-0 items-center justify-center" aria-label="Đánh dấu xong: {{ $item->title }}"><span class="h-6 w-6 rounded-full border-2 border-gray-400"></span></button>
                    <a href="{{ route('kids.homework', [$kid, $item->id]) }}" wire:navigate class="min-w-0 flex-1"><span class="block font-medium">{{ $item->title }}@if ($item->photos_count > 0) <span class="whitespace-nowrap text-sm font-normal text-gray-500">📎 {{ $item->photos_count }} ảnh</span>@endif</span>@if ($item->review) <span class="mr-2 text-sm font-medium text-amber-800">Đang làm lại</span>@endif<span @class(['text-sm', 'font-medium text-red-700' => $item->due_on->lt($today), 'text-gray-500' => $item->due_on->gte($today)])>{{ $item->dueLabel($today) }}</span></a>
                    <button type="button" wire:click="deleteHomework('{{ $item->id }}')" wire:confirm="Xóa bài tập này?" class="px-2 py-2 text-sm text-gray-500" aria-label="Xóa {{ $item->title }}">Xóa</button>
                </li>
            @endforeach
            @foreach ($doneHomework as $item)
                <li wire:key="homework-{{ $item->id }}" class="flex items-center gap-3 py-2 text-gray-500">
                    <button type="button" wire:click="markHomework('{{ $item->id }}', false)" class="flex h-11 w-11 shrink-0 items-center justify-center" aria-label="Đưa về chưa xong: {{ $item->title }}"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-700 text-xs text-white">✓</span></button>
                    <a href="{{ route('kids.homework', [$kid, $item->id]) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-2"><span class="min-w-0 flex-1"><span @class(['block', 'line-through' => $item->review])>{{ $item->title }}@if ($item->photos_count > 0) <span class="whitespace-nowrap text-sm">📎 {{ $item->photos_count }} ảnh</span>@endif</span><span class="text-sm">Xong lúc {{ $item->done_at->format('H:i d/m') }}</span></span>@if ($item->review) <span class="shrink-0 text-sm font-medium text-emerald-800">Đạt</span>@else <span class="shrink-0 rounded-lg border border-emerald-700 px-3 py-1.5 text-sm font-semibold text-emerald-800">Chấm bài</span>@endif</a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">🎒 Thời khóa biểu</h2>
        <p class="text-sm text-gray-500">Bấm một ngày để nhập. App dùng để nhắc soạn cặp tối hôm trước.</p>
        <ul class="mt-2 divide-y divide-gray-100">
            @foreach (range(1, 7) as $weekday)
                @php $day = $timetable->get($weekday); @endphp
                <li wire:key="weekday-{{ $weekday }}">
                    @if ($editingWeekday === $weekday)
                        <form wire:submit="saveDay" class="my-2 space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/50 p-3">
                            <p class="font-semibold">{{ \App\Models\Kids\KidTimetableDay::weekdayLabel($weekday) }}</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-field label="Buổi sáng" name="morning" hint="Mỗi dòng một môn."><textarea id="morning" rows="5" wire:model="morning" placeholder="Chào cờ&#10;Toán&#10;Tiếng Việt" class="{{ $inputClass }}"></textarea></x-field>
                                <x-field label="Buổi chiều" name="afternoon" hint="Không học thì để trống."><textarea id="afternoon" rows="5" wire:model="afternoon" class="{{ $inputClass }}"></textarea></x-field>
                            </div>
                            <x-field label="Nhớ mang" name="bring"><input id="bring" type="text" maxlength="200" autocomplete="off" placeholder="Màu vẽ, giày thể thao" wire:model="bring" class="{{ $inputClass }}"></x-field>
                            @error('morning.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                            @error('afternoon.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                            <div class="flex gap-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Lưu</button><button type="button" wire:click="closeDay" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm">Hủy</button></div>
                        </form>
                    @else
                        <button type="button" wire:click="editDay({{ $weekday }})" class="flex w-full items-start gap-3 py-3 text-left">
                            <span class="w-20 shrink-0 font-medium">{{ \App\Models\Kids\KidTimetableDay::weekdayLabel($weekday) }}</span>
                            <span class="min-w-0 flex-1 text-sm text-gray-600">
                                @if ($day)
                                    @if ($day->morning !== []) <span class="block">Sáng: {{ implode(', ', $day->morning) }}</span> @endif
                                    @if ($day->afternoon !== []) <span class="block">Chiều: {{ implode(', ', $day->afternoon) }}</span> @endif
                                    @if ($day->bring) <span class="block text-amber-800">Nhớ mang: {{ $day->bring }}</span> @endif
                                @else
                                    <span class="text-gray-500">{{ $weekday >= 6 ? 'Nghỉ' : 'Chưa nhập' }}</span>
                                @endif
                            </span>
                            <span class="shrink-0 text-sm font-medium text-emerald-700">Sửa</span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <h2 class="font-semibold">💬 Nhận xét của cô</h2>
        <form wire:submit="addNote" class="space-y-3">
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Loại nhận xét">
                @foreach ($noteKinds as $kind)
                    <label class="cursor-pointer rounded-full border border-gray-300 px-3 py-2 text-sm has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50 has-[:checked]:font-semibold has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-600"><input type="radio" wire:model="noteKind" value="{{ $kind->value }}" class="sr-only">{{ $kind->icon() }} {{ $kind->label() }}</label>
                @endforeach
            </div>
            <div class="grid items-start gap-3 sm:grid-cols-[1fr_10rem_auto]">
                <x-field label="Nội dung" name="noteContent"><textarea id="noteContent" rows="2" maxlength="1000" wire:model="noteContent" placeholder="Hôm nay con hăng hái phát biểu" class="{{ $inputClass }}"></textarea></x-field>
                <x-field label="Ngày" name="noteOn"><x-date-input id="noteOn" model="noteOn" /></x-field>
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white sm:mt-6">Ghi lại</button>
            </div>
        </form>
        <ul class="divide-y divide-gray-100">
            @foreach ($notes as $note)
                <li wire:key="note-{{ $note->id }}" class="flex gap-3 py-3">
                    <span class="text-xl" aria-hidden="true">{{ $note->kind->icon() }}</span>
                    <span class="min-w-0 flex-1"><span class="block text-sm text-gray-500">{{ $note->kind->label() }} · @date($note->noted_on)</span><span class="block whitespace-pre-line">{{ $note->content }}</span></span>
                    <button type="button" wire:click="deleteNote('{{ $note->id }}')" wire:confirm="Xóa nhận xét này?" class="self-start px-2 py-1 text-sm text-gray-500">Xóa</button>
                </li>
            @endforeach
        </ul>
    </section>

    <form wire:submit="saveReminders" class="space-y-3 rounded-2xl bg-white p-4 shadow-sm" x-data="{ saved: false }" x-on:reminders-saved.window="saved = true; setTimeout(() => saved = false, 4000)">
        <h2 class="font-semibold">📧 Email cho bố mẹ</h2>
        <label class="flex items-start gap-3"><input type="checkbox" wire:model="eveningReminder" class="mt-1 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600"><span><span class="block text-sm font-medium">Nhắc soạn cặp lúc 19:00</span><span class="text-sm text-gray-500">Chỉ gửi khi ngày mai có thời khóa biểu hoặc có bài phải nộp.</span></span></label>
        <label class="flex items-start gap-3"><input type="checkbox" wire:model="weeklyReport" class="mt-1 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600"><span><span class="block text-sm font-medium">Báo cáo tuần, tối chủ nhật</span><span class="text-sm text-gray-500">Con học mấy ngày, dạng nào còn yếu, nhận xét của cô.</span></span></label>
        <x-field label="Đang nghỉ học đến hết ngày" name="breakUntil" hint="Nghỉ Tết, nghỉ hè: tới ngày này app không nhắc soạn cặp." class="sm:max-w-xs"><x-date-input id="breakUntil" model="breakUntil" /></x-field>
        <div class="flex items-center gap-3"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Lưu</button><span x-show="saved" x-cloak class="text-sm font-medium text-emerald-800" role="status">Đã lưu.</span></div>
    </form>
</div>
