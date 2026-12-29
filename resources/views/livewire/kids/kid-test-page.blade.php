@use(App\Enums\Kids\KidTestType)
@use(App\Domain\Kids\TestQuestion)
@php $inputClass = 'w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600'; @endphp

<div class="space-y-4">
    <a href="{{ route('kids.tests', $kid) }}" wire:navigate class="inline-block py-1 text-sm font-medium text-emerald-700">‹ Đề ôn</a>

    <section class="rounded-2xl bg-white p-4 shadow-sm" x-data="{ saved: false }" x-on:test-saved="saved = true; setTimeout(() => saved = false, 3000)">
        <form wire:submit="saveDetails" class="grid items-start gap-3 sm:grid-cols-[1fr_10rem_auto]">
            <x-field label="Tên đề" name="title"><input id="title" type="text" maxlength="100" autocomplete="off" wire:model="title" class="{{ $inputClass }}"></x-field>
            <x-field label="Môn" name="subject"><select id="subject" wire:model="subject" class="{{ $inputClass }}">@foreach ($subjects as $option) <option value="{{ $option->value }}">{{ $option->label() }}</option> @endforeach</select></x-field>
            <button type="submit" class="rounded-lg border border-emerald-700 px-4 py-2.5 text-sm font-semibold text-emerald-800 sm:mt-6" x-text="saved ? 'Đã lưu' : 'Lưu'">Lưu</button>
        </form>
    </section>

    @if ($attempts->isNotEmpty())
        <section class="rounded-2xl bg-white shadow-sm">
            <h2 class="p-4 pb-2 font-semibold">{{ $kid->nickname }} đã làm</h2>
            <ul class="divide-y divide-gray-100">
                @foreach ($attempts as $attempt)
                    @php $missed = $attempt->missed(); @endphp
                    <li wire:key="attempt-{{ $attempt->id }}">
                        <details>
                            <summary class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm"><span>{{ $attempt->finished_at->format('H:i d/m/Y') }}{{ $attempt->only_missed ? ' · luyện câu sai' : '' }}</span><span class="font-semibold">Đúng {{ $attempt->correct }}/{{ count($attempt->questions) }}{{ $attempt->only_missed ? '' : ' · '.$attempt->mark().' điểm' }}</span></summary>
                            <ul class="space-y-1 px-4 pb-4 text-sm">
                                @forelse ($missed as $row)
                                    <li class="rounded-lg bg-gray-50 px-3 py-2"><span class="whitespace-pre-line font-medium">{{ $row['question']->picture }} {{ $row['question']->prompt }}</span><span class="block text-gray-600">{{ $row['question']->type->isChoice() ? 'Con chọn' : 'Con làm' }}: {{ $row['question']->describe($row['answer']) }}. Đáp án: <strong>{{ $row['question']->describe($row['question']->answer) }}</strong></span></li>
                                @empty
                                    <li class="text-gray-600">Không sai câu nào. 🎉</li>
                                @endforelse
                            </ul>
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold">{{ count($test->questions) }} câu</h2>
            <button type="button" wire:click="newQuestion" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">+ Thêm câu</button>
        </div>

        @if ($formOpen)
            <form wire:submit="saveQuestion" wire:key="question-form-{{ $editingId }}" class="scroll-mt-20 space-y-4 rounded-2xl border border-emerald-200 bg-white p-4 shadow-sm" x-data="{ field: null, put(picture) { const options = [...this.$root.querySelectorAll('[data-option]')]; const input = this.field?.isConnected ? this.field : this.$root.querySelector('#picture') ?? options.find((option) => option.value === '') ?? options.at(-1); this.field = null; input.value = picture; input.dispatchEvent(new Event('input', { bubbles: true })); } }" x-init="$el.scrollIntoView({ block: 'start', behavior: 'smooth' })">
                <h3 class="font-semibold">{{ $editingId ? 'Sửa câu' : 'Câu mới' }}</h3>
                <div class="flex flex-wrap gap-2" role="group" aria-label="Dạng câu">
                    @foreach ($types as $option)
                        <button type="button" wire:click="$set('type', '{{ $option->value }}')" aria-pressed="{{ $currentType === $option ? 'true' : 'false' }}" @class(['rounded-full border px-3 py-2 text-sm', 'border-emerald-700 bg-emerald-700 font-semibold text-white' => $currentType === $option, 'border-gray-300 text-gray-700' => $currentType !== $option])>{{ $option->label() }}</button>
                    @endforeach
                </div>

                <x-field :label="$currentType->defaultPrompt() ? 'Câu hỏi (để trống thì ghi: '.$currentType->defaultPrompt().')' : 'Câu hỏi'" name="prompt"><textarea id="prompt" rows="2" maxlength="1000" wire:model="prompt" class="{{ $inputClass }}"></textarea></x-field>

                @if ($currentType !== KidTestType::ChonHinh && ! $currentType->isMatching())
                    <x-field :label="$currentType->needsPicture() ? 'Hình' : 'Hình (không bắt buộc)'" name="picture"><input id="picture" type="text" maxlength="16" autocomplete="off" placeholder="Bấm chọn hình ở dưới" wire:model="picture" x-on:focus="field = $el" class="{{ $inputClass }} text-2xl placeholder:text-base"></x-field>
                @endif

                @if ($currentType->isMatching())
                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium text-gray-700">{{ $currentType === KidTestType::DienTu ? 'Câu có chỗ trống ___ và từ cần điền' : 'Các cặp đúng, app tự xáo khi con làm' }}</legend>
                        @foreach ($pairs as $index => $pair)
                            <div class="flex items-center gap-2" wire:key="pair-{{ $index }}">
                                <input type="text" data-option maxlength="200" autocomplete="off" wire:model="pairs.{{ $index }}.left" x-on:focus="field = $el" placeholder="{{ $index > 1 ? 'Để trống nếu không cần' : ($currentType === KidTestType::DienTu ? 'She\'s flying a ___.' : 'Câu hoặc hình') }}" aria-label="Dòng {{ $index + 1 }}, bên trái" class="{{ $inputClass }} min-w-0 flex-[3]">
                                <span class="text-gray-400" aria-hidden="true">→</span>
                                <input type="text" maxlength="200" autocomplete="off" wire:model="pairs.{{ $index }}.right" x-on:focus="field = $el" placeholder="{{ $index > 1 ? '' : 'Đáp án' }}" aria-label="Dòng {{ $index + 1 }}, đáp án" class="{{ $inputClass }} min-w-0 flex-[2]">
                            </div>
                        @endforeach
                    </fieldset>
                    <x-field label="Từ thừa để đánh lạc hướng (không bắt buộc)" name="extras" hint="Cách nhau bằng dấu phẩy."><input id="extras" type="text" maxlength="300" autocomplete="off" wire:model="extras" class="{{ $inputClass }}"></x-field>
                @elseif (! $currentType->isChoice())
                    <x-field :label="match ($currentType) { KidTestType::XepCau => 'Câu đúng', KidTestType::XepChu => 'Từ đúng', default => 'Đáp án' }" name="answerText"
                             :hint="match ($currentType) { KidTestType::XepCau => 'App tự tách từng từ. Muốn gom cụm thì thêm dấu / giữa các cụm. Viết thường chữ đầu câu để không lộ từ đứng đầu.', KidTestType::XepChu => 'App tự xáo các chữ cái.', default => 'Không tính lỗi viết hoa, dấu cách thừa, dấu câu cuối.' }">
                        <input id="answerText" type="text" maxlength="300" autocomplete="off" autocapitalize="off" spellcheck="false" wire:model="answerText" placeholder="{{ $currentType === KidTestType::XepCau ? 'may / I / go out?' : 'pencil' }}" class="{{ $inputClass }}">
                    </x-field>
                    @if ($currentType !== KidTestType::XepChu)
                        <x-field label="Cách viết khác cũng đúng (không bắt buộc)" name="acceptText" hint="Mỗi dòng một cách."><textarea id="acceptText" rows="2" maxlength="1000" autocapitalize="off" spellcheck="false" wire:model="acceptText" class="{{ $inputClass }}"></textarea></x-field>
                    @endif
                @else
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium text-gray-700">{{ $currentType->isTrueFalse() ? 'Đáp án' : 'Các lựa chọn, đánh dấu câu đúng' }}</legend>
                    @foreach ($currentType->isTrueFalse() ? TestQuestion::TRUE_FALSE : range(0, 3) as $index => $option)
                        <div class="flex items-center gap-3" wire:key="option-{{ $currentType->isTrueFalse() ? 'tf' : 'text' }}-{{ $index }}">
                            <input type="radio" id="answer-{{ $index }}" name="answer" value="{{ $index }}" wire:model="answerIndex" class="h-5 w-5 border-gray-400 text-emerald-700 focus:ring-emerald-600" aria-label="Lựa chọn {{ $index + 1 }} là đáp án đúng">
                            @if ($currentType->isTrueFalse())
                                <label for="answer-{{ $index }}" class="flex-1 py-1">{{ $option }}</label>
                            @else
                                <input type="text" data-option maxlength="200" autocomplete="off" wire:model="options.{{ $index }}" x-on:focus="field = $el" placeholder="{{ $index < 2 ? 'Lựa chọn '.($index + 1) : 'Để trống nếu không cần' }}" aria-label="Lựa chọn {{ $index + 1 }}" class="{{ $inputClass }}">
                            @endif
                        </div>
                    @endforeach
                </fieldset>
                @endif

                @if ($currentType !== KidTestType::DungSai && $currentType !== KidTestType::DienTu)
                    <details @if ($currentType->needsPicture() || in_array($currentType, [KidTestType::ChonHinh, KidTestType::Noi], true)) open @endif wire:key="pictures-{{ $type }}">
                        <summary class="cursor-pointer py-1 text-sm font-medium text-emerald-700">Chọn hình</summary>
                        <p class="text-xs text-gray-500">{{ $currentType === KidTestType::ChonHinh || $currentType === KidTestType::Noi ? 'Bấm lần lượt từng hình, app điền vào các ô trống.' : 'Bấm hình để điền vào ô Hình.' }} Muốn đổi ô nào thì bấm vào ô đó trước. Cũng gõ được emoji từ bàn phím.</p>
                        <div class="mt-2 grid grid-cols-8 gap-1 sm:grid-cols-12">
                            @foreach (\App\Livewire\Kids\KidTestPage::PICTURES as $emoji)
                                <button type="button" x-on:click="put('{{ $emoji }}')" class="flex h-10 items-center justify-center rounded-lg text-2xl hover:bg-gray-100" aria-label="Hình {{ $emoji }}">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </details>
                @endif

                <label class="flex items-center gap-3 text-sm"><input type="checkbox" wire:model="listen" class="h-5 w-5 rounded border-gray-400 text-emerald-700 focus:ring-emerald-600"><span>{{ match (true) { $currentType === KidTestType::Noi => 'Câu nghe: máy đọc các dòng bên trái, con không thấy chữ', $currentType->isChoice() => 'Câu nghe: máy đọc câu hỏi, con không thấy chữ', default => 'Chính tả: để trống câu hỏi thì máy đọc đáp án cho con viết' } }}</span></label>
                <div class="grid gap-3 sm:grid-cols-[1fr_12rem]">
                    <x-field label="Giải thích sau khi làm (không bắt buộc)" name="explain"><input id="explain" type="text" maxlength="300" autocomplete="off" placeholder="Hình là con bò: ox, không phải fox" wire:model="explain" class="{{ $inputClass }}"></x-field>
                    <x-field label="Nhãn lỗi (không bắt buộc)" name="tag"><input id="tag" type="text" maxlength="40" autocomplete="off" list="tags" placeholder="ox-fox-box" wire:model="tag" class="{{ $inputClass }}"><datalist id="tags">@foreach ($tags as $option) <option value="{{ $option }}"></option> @endforeach</datalist></x-field>
                </div>

                @error('question') <p role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p> @enderror
                <div class="flex gap-3">
                    <button type="submit" wire:loading.attr="disabled" class="flex-1 rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white">{{ $editingId ? 'Lưu câu' : 'Lưu và nhập câu tiếp' }}</button>
                    <button type="button" wire:click="closeQuestion" class="rounded-lg border border-gray-300 px-4 py-3 text-sm font-medium">Đóng</button>
                </div>
            </form>
        @endif

        <details class="rounded-2xl bg-white p-4 shadow-sm" @if ($test->questions === [] || $pasteResult || $errors->has('pasted')) open @endif>
            <summary class="cursor-pointer font-semibold">Dán cả đề</summary>
            <form wire:submit="pasteAll" class="mt-3 space-y-3">
                <p class="text-sm text-gray-600">Trên điện thoại, mở ảnh đề rồi giữ vào chữ để chép (iPhone có sẵn, Android dùng Google Ống kính), sau đó dán vào đây. Dán xong bạn bấm chọn đáp án đúng cho từng câu.</p>
                <p class="text-sm text-gray-600">Câu phải viết thì thêm <strong>=&gt;</strong> rồi đáp án, ví dụ <em>clipen =&gt; pencil</em> hoặc <em>May / go / I / out =&gt; May I go out?</em></p>
                <x-field label="Nội dung đề" name="pasted" hint="Muốn đánh dấu sẵn: thêm * trước đáp án đúng. Câu đúng sai thì thêm (Đ) hoặc (S) ở cuối."><textarea id="pasted" rows="8" wire:model="pasted" placeholder="Câu 1. Thiết bị nào là thiết bị vào?&#10;A. Màn hình&#10;*B. Bàn phím&#10;C. Loa&#10;&#10;Phím T thuộc hàng phím dưới. (S)" class="{{ $inputClass }} text-sm"></textarea></x-field>
                @if ($pasteResult) <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ $pasteResult }}</p> @endif
                <button type="submit" wire:loading.attr="disabled" class="w-full rounded-lg bg-emerald-700 px-4 py-3 text-sm font-semibold text-white">Tách thành từng câu</button>
            </form>
        </details>

        @if ($unanswered > 0)
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Còn {{ $unanswered }} câu chưa có đáp án đúng. Bấm vào đáp án đúng để chọn; chưa chọn thì {{ $kid->nickname }} chưa thấy câu đó.</p>
        @endif

        <ol class="space-y-3">
            @foreach ($test->questions as $question)
                <li wire:key="question-{{ $question['id'] }}" @class(['rounded-2xl bg-white p-4 shadow-sm', 'ring-2 ring-amber-400' => $question['answer'] === ''])>
                    <div class="flex items-start gap-3">
                        <span class="w-6 shrink-0 text-sm font-semibold text-gray-500">{{ $loop->iteration }}</span>
                        <p class="min-w-0 flex-1 whitespace-pre-line font-medium">{{ $question['listen'] ? '🔊 ' : '' }}@if ($question['picture'])<span class="mr-2 text-2xl">{{ $question['picture'] }}</span>@endif{{ $question['prompt'] }}</p>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2 pl-9">
                        @php $item = TestQuestion::fromArray($question); @endphp
                        @if (! $item->type->isChoice())
                            <span class="text-sm text-gray-700">{{ $item->type->label() }}: <strong class="text-emerald-900">{{ $item->describe($item->answer) }}</strong>{{ $item->accept ? ' (cũng đúng: '.implode(', ', $item->accept).')' : '' }}</span>
                        @endif
                        @foreach ($item->type->isChoice() ? $question['options'] : [] as $index => $option)
                            <button type="button" wire:click="setAnswer('{{ $question['id'] }}', {{ $index }})" aria-pressed="{{ $question['answer'] === $option ? 'true' : 'false' }}" @class(['rounded-lg border px-3 py-2 text-left text-sm', 'border-emerald-700 bg-emerald-50 font-semibold text-emerald-900' => $question['answer'] === $option, 'border-gray-200 text-gray-700' => $question['answer'] !== $option])>{{ $question['answer'] === $option ? '✓ ' : '' }}{{ $option }}</button>
                        @endforeach
                    </div>
                    <div class="mt-2 flex items-center gap-4 pl-9 text-sm">
                        <span class="min-w-0 flex-1 text-gray-500">{{ implode(' · ', array_filter([$question['explain'], $question['tag'] ? '🏷️ '.$question['tag'] : null])) }}</span>
                        <button type="button" wire:click="editQuestion('{{ $question['id'] }}')" class="py-2 font-medium text-emerald-700">Sửa</button>
                        <button type="button" wire:click="removeQuestion('{{ $question['id'] }}')" wire:confirm="Xóa câu này?" class="py-2 text-gray-500">Xóa</button>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <button type="button" wire:click="deleteTest" wire:confirm="Xóa đề này cùng kết quả các lần làm?" class="w-full py-3 text-center text-sm text-red-600">Xóa đề</button>
</div>
