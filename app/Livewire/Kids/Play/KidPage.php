<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Models\Kids\KidProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Livewire\Component;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Lớp gốc của các trang trong /be: bé lấy từ cookie chế độ trẻ em, không nhận id từ trình duyệt.
 */
abstract class KidPage extends Component
{
    /**
     * Không dùng redirect(): trong component, Livewire thay nó bằng bộ chuyển trang riêng.
     * Hồ sơ đã bị xóa trên máy khác thì chỉ còn trang thoát để bố mẹ nhập PIN.
     */
    protected function kid(): KidProfile
    {
        return ConfineToKidMode::profile(request()) ?? throw new HttpResponseException(new RedirectResponse(route('kids.play.exit')));
    }
}
