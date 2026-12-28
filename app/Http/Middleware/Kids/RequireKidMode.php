<?php

declare(strict_types=1);

namespace App\Http\Middleware\Kids;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Các trang /be chỉ mở khi máy đang ở chế độ trẻ em; nếu không thì về khu vực bố mẹ.
 */
class RequireKidMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (ConfineToKidMode::isActive($request)) {
            return $next($request);
        }

        // Xóa cookie cũ (của tài khoản khác), nếu không trang bố mẹ sẽ tự đẩy ngược về /be.
        ConfineToKidMode::leave();

        return $request->expectsJson() ? abort(409, 'Máy không còn ở chế độ trẻ em.') : redirect()->route('kids.index');
    }
}
