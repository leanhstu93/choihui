<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Http\Middleware\EnsurePinUnlocked;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Bố mẹ nhập PIN để thoát chế độ trẻ em (document/11-goc-cua-con.md K5). Sai nhiều lần chỉ khóa ô
 * nhập, không đăng xuất. Quên PIN thì nhập mật khẩu ngay tại đây, máy không rời chế độ trẻ em giữa chừng.
 */
#[Layout('layouts.kids')]
#[Title('Dành cho bố mẹ')]
class ExitPage extends Component
{
    public const int MAX_ATTEMPTS = 5;

    private const int LOCK_SECONDS = 5 * 60;

    public string $secret = '';

    public bool $usePassword = false;

    public function mount(): void
    {
        $this->usePassword = $this->user()->pin_hash === null;
    }

    public function switchMethod(): void
    {
        $this->usePassword = $this->user()->pin_hash === null || ! $this->usePassword;
        $this->secret = '';
        $this->resetValidation();
    }

    public function unlock(): void
    {
        $this->resetValidation();
        $user = $this->user();
        $throttleKey = 'kid-exit:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $this->addLockedError($throttleKey);

            return;
        }

        $hash = $this->usePassword ? $user->password : (string) $user->pin_hash;

        if ($hash === '' || ! Hash::check($this->secret, $hash)) {
            $attempts = RateLimiter::hit($throttleKey, self::LOCK_SECONDS);
            $this->secret = '';

            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->addLockedError($throttleKey);
            } else {
                $this->addError('secret', $this->usePassword ? 'Mật khẩu không đúng.' : 'Mã PIN không đúng.');
            }

            return;
        }

        RateLimiter::clear($throttleKey);
        $kid = ConfineToKidMode::profile(request());
        ConfineToKidMode::leave();
        EnsurePinUnlocked::markUnlocked();
        $this->redirect($kid === null ? route('kids.index') : route('kids.show', $kid));
    }

    public function render(): View
    {
        return view('livewire.kids.play.exit-page', [
            'hasPin' => $this->user()->pin_hash !== null,
            'hasKid' => ConfineToKidMode::profile(request()) !== null,
        ]);
    }

    private function addLockedError(string $throttleKey): void
    {
        $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
        $this->secret = '';
        $this->addError('secret', "Nhập sai nhiều lần. Thử lại sau {$minutes} phút nhé.");
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
