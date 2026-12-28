<?php

declare(strict_types=1);

namespace App\Http\Middleware\Kids;

use App\Http\Middleware\EnsurePinUnlocked;
use App\Models\Kids\KidProfile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chế độ trẻ em (document/11-goc-cua-con.md K4, mục 6): thiết bị có cookie này chỉ mở được /be.
 * Chạy trên cả nhóm web và mặc định cấm, nên route thêm sau này cũng bị chặn sẵn.
 *
 * Request Livewire đều đi qua một địa chỉ chung nên xét theo tên component; tên nằm trong
 * snapshot có checksum, trình duyệt không sửa được.
 */
class ConfineToKidMode
{
    /** Cookie mã hóa, giữ "<user id>|<hồ sơ bé>". */
    public const string COOKIE = 'kid_mode';

    /** Cookie đọc được bằng JS, chỉ để trang cũ trong lịch sử trình duyệt tự quay về /be. */
    public const string MARKER_COOKIE = 'kid_mode_on';

    private const int LIFETIME_MINUTES = 60 * 24 * 365;

    private const string COMPONENT_PREFIX = 'kids.play.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() && $request->hasCookie(self::COOKIE)) {
            return $this->isAllowedForGuest($request) ? $next($request) : $this->deny($request, 'login');
        }

        if (! self::isActive($request) || $this->isAllowed($request)) {
            return $next($request);
        }

        return $this->deny($request, 'kids.play.home');
    }

    private function deny(Request $request, string $route): Response
    {

        return $request->isMethod('GET') && ! $request->expectsJson() && ! $request->hasHeader('X-Livewire')
            ? redirect()->route($route)
            : abort(403, 'Máy đang ở chế độ trẻ em.');
    }

    /**
     * Khóa lại luôn PIN của phiên: nếu cookie mất thì vẫn phải nhập PIN mới vào được sổ.
     */
    public static function enter(KidProfile $profile): void
    {
        session()->forget(EnsurePinUnlocked::SESSION_UNLOCKED_AT);
        Cookie::queue(Cookie::make(self::COOKIE, "{$profile->user_id}|{$profile->id}", self::LIFETIME_MINUTES));
        Cookie::queue(Cookie::make(self::MARKER_COOKIE, '1', self::LIFETIME_MINUTES, httpOnly: false));
    }

    public static function leave(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
        Cookie::queue(Cookie::forget(self::MARKER_COOKIE));
    }

    public static function isActive(Request $request): bool
    {
        return Auth::check() && Str::before((string) $request->cookie(self::COOKIE), '|') === (string) Auth::id();
    }

    /**
     * Bé đang dùng máy; null khi không ở chế độ trẻ em hoặc hồ sơ đã bị xóa.
     */
    public static function profile(Request $request): ?KidProfile
    {
        return self::isActive($request) ? KidProfile::query()->find(Str::after((string) $request->cookie(self::COOKIE), '|')) : null;
    }

    private function isAllowed(Request $request): bool
    {
        if ($request->routeIs('kids.play.*')) {
            return true;
        }

        return $this->isLivewireScript($request) || $this->onlyComponents($request, self::COMPONENT_PREFIX);
    }

    /**
     * Phiên đăng nhập hết hạn khi máy đang ở chế độ trẻ em: chỉ mở trang đăng nhập và đặt lại mật
     * khẩu, không để lộ các trang công khai (Gửi file, đăng ký...).
     */
    private function isAllowedForGuest(Request $request): bool
    {
        return $request->routeIs('login', 'password.request', 'password.reset')
            || $this->isLivewireScript($request)
            || $this->onlyComponents($request, 'pages.auth.');
    }

    /**
     * File JavaScript của chính Livewire do PHP trả về.
     */
    private function isLivewireScript(Request $request): bool
    {
        return $request->isMethod('GET') && preg_match('#^livewire[^/]*/livewire[a-z.]*\.js(\.map)?$#', $request->path()) === 1;
    }

    private function onlyComponents(Request $request, string $prefix): bool
    {
        if (! $request->routeIs('*livewire.update')) {
            return false;
        }

        $components = $request->input('components');

        if (! is_array($components) || $components === []) {
            return false;
        }

        foreach ($components as $component) {
            $snapshot = json_decode((string) ($component['snapshot'] ?? ''), true);

            if (! str_starts_with((string) ($snapshot['memo']['name'] ?? ''), $prefix)) {
                return false;
            }
        }

        return true;
    }
}
