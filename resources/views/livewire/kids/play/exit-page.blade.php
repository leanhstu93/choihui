<div class="m-auto w-full max-w-md space-y-5 rounded-3xl bg-white p-6 shadow-lg sm:p-8">
    <div class="text-center">
        <div class="text-5xl" aria-hidden="true">🔒</div>
        <h1 class="mt-2 text-2xl font-bold">Dành cho bố mẹ</h1>
        <p class="mt-1 text-base text-slate-700">{{ $usePassword ? 'Nhập mật khẩu đăng nhập' : 'Nhập mã PIN' }} để thoát chế độ trẻ em.</p>
        @unless ($hasKid)
            <p class="mt-2 text-base text-slate-700">Hồ sơ của con trên máy này không còn nữa.</p>
        @endunless
    </div>

    <form wire:submit="unlock" class="space-y-3">
        @if ($usePassword)
            <input wire:key="password" type="password" wire:model="secret" autocomplete="current-password" autofocus aria-label="Mật khẩu"
                   class="h-16 w-full rounded-2xl border-slate-300 text-center text-xl focus:border-sky-700 focus:ring-sky-700">
        @else
            <input wire:key="pin" type="password" inputmode="numeric" maxlength="6" wire:model="secret" autocomplete="off" autofocus aria-label="Mã PIN"
                   class="h-16 w-full rounded-2xl border-slate-300 text-center text-3xl tracking-[0.5em] focus:border-sky-700 focus:ring-sky-700">
        @endif
        @error('secret') <p class="text-center font-medium text-red-700" role="alert">{{ $message }}</p> @enderror
        <button type="submit" wire:loading.attr="disabled" class="h-16 w-full rounded-2xl bg-sky-800 text-xl font-bold text-white">Thoát chế độ trẻ em</button>
    </form>

    @if ($hasPin)
        <button type="button" wire:click="switchMethod" class="h-14 w-full text-center text-base font-medium text-sky-900 underline-offset-4 hover:underline">{{ $usePassword ? 'Dùng mã PIN' : 'Quên PIN? Dùng mật khẩu đăng nhập' }}</button>
    @endif
    @if ($hasKid)
        <a href="{{ route('kids.play.home') }}" class="flex h-14 items-center justify-center rounded-2xl bg-sky-100 text-lg font-semibold text-sky-900">Quay lại chỗ của con</a>
    @endif
</div>
