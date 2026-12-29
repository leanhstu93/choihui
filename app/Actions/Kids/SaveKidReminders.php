<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Models\Kids\KidProfile;
use Carbon\CarbonImmutable;

/**
 * Bật tắt email nhắc soạn cặp, báo cáo tuần và đặt kỳ nghỉ (document/11-goc-cua-con.md mục 10).
 */
final class SaveKidReminders
{
    public function handle(KidProfile $profile, bool $eveningReminder, bool $weeklyReport, ?CarbonImmutable $breakUntil): void
    {
        $profile->forceFill(['evening_reminder' => $eveningReminder, 'weekly_report' => $weeklyReport, 'school_break_until' => $breakUntil])->save();
    }
}
