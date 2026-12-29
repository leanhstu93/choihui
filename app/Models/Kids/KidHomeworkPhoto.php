<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\HomeworkPhotoKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ảnh đề hoặc ảnh bài con làm, lưu riêng tư, chỉ tải được qua route có kiểm tra (document/11-goc-cua-con.md mục 12).
 *
 * @property string $kid_homework_id
 * @property HomeworkPhotoKind $kind
 * @property string $path
 */
#[Fillable(['kind', 'path'])]
class KidHomeworkPhoto extends KidModel
{
    public const string DISK = 'local';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => HomeworkPhotoKind::class];
    }

    /**
     * Địa chỉ ảnh; đổi theo file để trình duyệt không giữ ảnh cũ sau khi xoay.
     */
    public function url(string $route): string
    {
        return route($route, [$this->id, 'v' => substr(hash('sha256', $this->path), 0, 8)]);
    }

    /**
     * @return BelongsTo<KidHomework, $this>
     */
    public function homework(): BelongsTo
    {
        return $this->belongsTo(KidHomework::class, 'kid_homework_id');
    }
}
