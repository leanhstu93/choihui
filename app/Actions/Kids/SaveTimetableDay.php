<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Models\Kids\KidProfile;
use Illuminate\Support\Facades\DB;

/**
 * Lưu thời khóa biểu một thứ; để trống cả hai buổi là ngày không đi học (document/11-goc-cua-con.md mục 10).
 */
final class SaveTimetableDay
{
    /**
     * @param  list<string>  $morning
     * @param  list<string>  $afternoon
     */
    public function handle(KidProfile $profile, int $weekday, array $morning, array $afternoon, ?string $bring): void
    {
        DB::transaction(function () use ($profile, $weekday, $morning, $afternoon, $bring): void {
            StarLedger::lock($profile->id);

            if ($morning === [] && $afternoon === []) {
                $profile->timetableDays()->where('weekday', $weekday)->delete();

                return;
            }

            $profile->timetableDays()->updateOrCreate(['weekday' => $weekday], ['morning' => $morning, 'afternoon' => $afternoon, 'bring' => $bring]);
        });
    }
}
