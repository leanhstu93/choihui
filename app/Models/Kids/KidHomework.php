<?php

declare(strict_types=1);

namespace App\Models\Kids;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một bài tập về nhà (document/11-goc-cua-con.md mục 10).
 *
 * @property string $kid_profile_id
 * @property string $title
 * @property CarbonImmutable $due_on
 * @property CarbonImmutable|null $done_at
 */
#[Fillable(['title', 'due_on'])]
class KidHomework extends KidModel
{
    protected $table = 'kid_homework';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'immutable_date',
            'done_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<KidProfile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(KidProfile::class, 'kid_profile_id');
    }

    /**
     * Hạn nộp nói theo cách người nhà hay nói.
     */
    public function dueLabel(CarbonImmutable $today): string
    {
        $days = (int) $today->startOfDay()->diffInDays($this->due_on);

        return match (true) {
            $days < 0 => 'Quá hạn '.-$days.' ngày',
            $days === 0 => 'Nộp hôm nay',
            $days === 1 => 'Nộp ngày mai',
            default => 'Nộp '.mb_strtolower(KidTimetableDay::weekdayLabel($this->due_on->dayOfWeekIso)).', '.$this->due_on->format('d/m'),
        };
    }
}
