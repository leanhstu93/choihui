@php $inputClass = 'w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600'; @endphp

<div class="space-y-4">
    <x-kids.parent-header :kid="$kid" :step="$step" current="kids.rewards" />

    <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
        <div class="flex items-center justify-between gap-3">
            <div><h2 class="font-semibold">Phần thưởng</h2><p class="text-sm text-gray-500">Mỗi bài được khoảng 10 sao. Quà nhỏ 30 sao là vừa 3 bài.</p></div>
            @unless ($showForm) <button type="button" wire:click="create" class="shrink-0 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">+ Thêm quà</button> @endunless
        </div>

        @if ($suggestions !== [])
            <div class="flex flex-wrap gap-2">
                @foreach ($suggestions as $index => [$suggestedTitle, $suggestedIcon, $suggestedCost])
                    <button type="button" wire:key="suggestion-{{ $index }}" wire:click="addSuggestion({{ $index }})" class="rounded-full border border-gray-300 px-3 py-2 text-sm hover:border-emerald-500 hover:bg-emerald-50">+ {{ $icons[$suggestedIcon] }} {{ $suggestedTitle }} ({{ $suggestedCost }})</button>
                @endforeach
            </div>
        @endif

        @if ($showForm)
            <form wire:submit="save" class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/50 p-3">
                <div class="grid gap-3 sm:grid-cols-[1fr_7rem]">
                    <x-field label="Tên quà" name="title"><input id="title" type="text" maxlength="60" autocomplete="off" wire:model="title" class="{{ $inputClass }}" autofocus></x-field>
                    <x-field label="Số sao" name="cost"><input id="cost" type="text" inputmode="numeric" maxlength="4" autocomplete="off" wire:model="cost" class="{{ $inputClass }}"></x-field>
                </div>
                <div class="grid grid-cols-5 gap-2 sm:grid-cols-10" role="radiogroup" aria-label="Biểu tượng">
                    @foreach ($icons as $key => $emoji)
                        <label class="flex aspect-square cursor-pointer items-center justify-center rounded-xl border-2 border-gray-200 bg-white text-2xl has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-600"><input type="radio" wire:model="icon" value="{{ $key }}" class="sr-only" aria-label="{{ $emoji }}">{{ $emoji }}</label>
                    @endforeach
                </div>
                <div class="flex gap-2"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Lưu quà</button><button type="button" wire:click="closeForm" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm">Hủy</button></div>
            </form>
        @endif

        @if ($rewards->isEmpty())
            <p class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600">Chưa có quà nào. Bấm một gợi ý ở trên để thêm nhanh.</p>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($rewards as $reward)
                    <li wire:key="reward-{{ $reward->id }}" class="flex items-center gap-3 py-3">
                        <span @class(['text-3xl', 'opacity-40 grayscale' => $reward->hidden_at]) aria-hidden="true">{{ $reward->iconEmoji() }}</span>
                        <span class="min-w-0 flex-1"><span @class(['block font-medium', 'text-gray-500' => $reward->hidden_at])>{{ $reward->title }}</span><span class="text-sm text-gray-600">⭐ {{ $reward->cost }}{{ $reward->hidden_at ? ' · đang ẩn' : '' }}</span></span>
                        <button type="button" wire:click="toggle('{{ $reward->id }}')" class="rounded-lg px-2 py-2 text-sm text-gray-600" aria-label="{{ $reward->hidden_at ? 'Hiện' : 'Ẩn' }} {{ $reward->title }}">{{ $reward->hidden_at ? 'Hiện' : 'Ẩn' }}</button>
                        <button type="button" wire:click="edit('{{ $reward->id }}')" class="rounded-lg px-2 py-2 text-sm font-medium text-emerald-700" aria-label="Sửa {{ $reward->title }}">Sửa</button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($step > 0)
        <a href="{{ route('kids.show', $kid) }}" wire:navigate class="block w-full rounded-lg bg-emerald-700 py-3 text-center text-sm font-semibold text-white">Xong, về trang của {{ $kid->nickname }}</a>
    @else
        <section class="space-y-3 rounded-2xl bg-white p-4 shadow-sm" x-data="{ given: false }" x-on:stars-given.window="given = true; setTimeout(() => given = false, 4000)">
            <h2 class="font-semibold">Tặng thêm sao</h2>
            <form wire:submit="give" class="grid items-start gap-3 sm:grid-cols-[6rem_1fr_auto]">
                <x-field label="Số sao" name="giftAmount"><input id="giftAmount" type="text" inputmode="numeric" maxlength="2" autocomplete="off" wire:model="giftAmount" class="{{ $inputClass }}"></x-field>
                <x-field label="Lý do" name="giftReason"><input id="giftReason" type="text" maxlength="100" autocomplete="off" placeholder="Tự soạn cặp sách" wire:model="giftReason" class="{{ $inputClass }}"></x-field>
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-amber-400 px-4 py-2.5 text-sm font-semibold text-amber-950 sm:mt-6">Tặng sao</button>
            </form>
            <p x-show="given" x-cloak class="text-sm font-medium text-emerald-800" role="status">Đã tặng sao cho {{ $kid->nickname }}.</p>
        </section>

        <section class="rounded-2xl bg-white p-4 shadow-sm">
            <div class="flex items-baseline justify-between"><h2 class="font-semibold">Lịch sử sao</h2><p class="font-semibold text-amber-800">⭐ {{ $stars }}</p></div>
            @if ($entries->isEmpty())
                <p class="mt-2 text-sm text-gray-600">Chưa có sao nào. Con làm xong một bài là có.</p>
            @else
                <ul class="mt-2 divide-y divide-gray-100 text-sm">
                    @foreach ($entries as $entry)
                        <li wire:key="entry-{{ $entry->id }}" class="flex justify-between gap-3 py-2"><span class="min-w-0"><span class="block">{{ $entry->kind->label() }}{{ $entry->note ? ': '.$entry->note : '' }}</span><span class="text-xs text-gray-500">@date($entry->entry_on)</span></span><span @class(['shrink-0 font-semibold', 'text-emerald-800' => $entry->amount > 0, 'text-gray-700' => $entry->amount < 0])>{{ $entry->amount > 0 ? '+'.$entry->amount : '−'.abs($entry->amount) }}</span></li>
                    @endforeach
                </ul>
                @if ($entries->count() === \App\Livewire\Kids\KidRewardsPage::HISTORY) <p class="mt-2 text-xs text-gray-500">Chỉ hiện {{ \App\Livewire\Kids\KidRewardsPage::HISTORY }} lần gần nhất.</p> @endif
            @endif
        </section>
    @endif
</div>
