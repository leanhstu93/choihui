@php $inputClass = 'w-full rounded-lg border-gray-300 focus:border-emerald-600 focus:ring-emerald-600'; @endphp

<div class="space-y-4">
    <a href="{{ $kidId ? route('kids.show', $kidId) : route('kids.index') }}" wire:navigate class="text-sm text-emerald-700">‹ Quay lại</a>
    <h1 class="text-xl font-semibold">{{ $kidId ? 'Sửa hồ sơ' : 'Hồ sơ của con' }}</h1>
    @unless ($kidId)
        <x-kids.parent-header :kid="null" :step="1" />
    @endunless

    <form wire:submit="save" class="space-y-4 rounded-xl bg-white p-4 shadow-sm">
        @if ($actionError) <p class="text-sm text-red-600" role="alert">{{ $actionError }}</p> @endif

        <x-field label="Tên ở nhà" name="nickname" hint="Chỉ cần tên gọi, ví dụ: Bé Na. Không cần họ tên thật.">
            <input id="nickname" type="text" maxlength="30" autocomplete="off" wire:model="nickname" class="{{ $inputClass }}" required>
        </x-field>

        <fieldset>
            <legend class="text-sm font-medium text-gray-700">Hình đại diện</legend>
            <div class="mt-2 grid grid-cols-5 gap-2 sm:grid-cols-10">
                @foreach ($avatars as $key => $emoji)
                    <label class="flex aspect-square cursor-pointer items-center justify-center rounded-xl border-2 border-gray-200 text-2xl has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-emerald-600">
                        <input type="radio" wire:model="avatar" value="{{ $key }}" class="sr-only" aria-label="{{ $emoji }}">{{ $emoji }}
                    </label>
                @endforeach
            </div>
            @error('avatar') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Lớp" name="grade" hint="Bài luyện hiện có dành cho lớp 2.">
                <select id="grade" wire:model="grade" class="{{ $inputClass }}">
                    @for ($option = 1; $option <= 5; $option++) <option value="{{ $option }}">Lớp {{ $option }}</option> @endfor
                </select>
            </x-field>
            <x-field label="Giờ chơi mỗi ngày" name="play_minutes_per_day" hint="Con làm xong 1 bài mới được chơi.">
                <select id="play_minutes_per_day" wire:model="playMinutes" class="{{ $inputClass }}">
                    @foreach (array_unique([0, 5, 10, 15, 20, 30, 45, 60, $playMinutes]) as $option) <option value="{{ $option }}">{{ $option === 0 ? 'Không cho chơi' : $option.' phút' }}</option> @endforeach
                </select>
            </x-field>
        </div>

        <button type="submit" class="w-full rounded-lg bg-emerald-700 py-3 text-sm font-semibold text-white">{{ $kidId ? 'Lưu' : 'Tiếp tục' }}</button>
    </form>

    @if ($kidId)
        <details class="rounded-xl bg-white p-4 shadow-sm">
            <summary class="cursor-pointer text-sm font-medium text-red-700">Xóa hồ sơ này</summary>
            <form wire:submit="delete" class="mt-3 space-y-3">
                <p class="text-sm text-gray-600">Xóa hết kết quả học, sao và quà của bé, không khôi phục được. Gõ lại tên <strong>{{ $nickname }}</strong> để xác nhận.</p>
                <x-field label="Tên của bé" name="typedName">
                    <input id="typedName" type="text" autocomplete="off" wire:model="typedName" class="{{ $inputClass }}">
                </x-field>
                <button type="submit" class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white">Xóa hồ sơ</button>
            </form>
        </details>
    @endif
</div>
