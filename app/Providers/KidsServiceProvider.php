<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Middleware\Kids\ConfineToKidMode;
use Illuminate\Auth\Events\Validated;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Khởi động module Góc của con (document/11-goc-cua-con.md).
 */
class KidsServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        EncryptCookies::except(ConfineToKidMode::MARKER_COOKIE);

        // Gõ đúng mật khẩu là người lớn: thoát chế độ trẻ em (K5). Đăng nhập lại bằng "Ghi nhớ"
        // không phát sự kiện này, nên hết phiên thì máy vẫn ở chế độ trẻ em.
        Event::listen(Validated::class, fn () => ConfineToKidMode::leave());
    }
}
