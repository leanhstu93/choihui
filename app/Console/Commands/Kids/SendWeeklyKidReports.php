<?php

declare(strict_types=1);

namespace App\Console\Commands\Kids;

use App\Mail\Kids\WeeklyKidReportMail;
use App\Models\Kids\KidProfile;
use App\Models\User;
use App\Queries\Kids\WeeklyKidReport;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * 20:00 chủ nhật: báo cáo tuần học của các con (document/11-goc-cua-con.md mục 10).
 */
#[Signature('kids:send-weekly-report {--date= : Ngày trong tuần cần báo cáo (Y-m-d), mặc định hôm nay}')]
#[Description('Gửi email báo cáo tuần học của con')]
class SendWeeklyKidReports extends Command
{
    public function handle(WeeklyKidReport $weeklyReport): int
    {
        $today = CarbonImmutable::parse($this->option('date') ?: 'today')->startOfDay();
        $monday = $today->startOfWeek(CarbonImmutable::MONDAY);
        $sentCount = 0;

        KidProfile::query()->withoutGlobalScope(KidProfile::OWNER_SCOPE)
            ->where('weekly_report', true)
            ->where(fn ($query) => $query->whereNull('weekly_reported_on')->orWhere('weekly_reported_on', '<', $monday->toDateString()))
            ->whereIn('user_id', User::query()->whereNull('locked_at')->select('id'))
            ->with('user')->orderBy('created_at')->get()->groupBy('user_id')
            ->each(function ($profiles) use ($weeklyReport, $today, $monday, &$sentCount): void {
                $reports = $profiles->map(fn (KidProfile $profile): ?array => $weeklyReport->for($profile, $today))->filter()->values()->all();

                if ($reports === []) {
                    return;
                }

                $user = $profiles->first()->user;

                try {
                    Mail::to($user)->send(new WeeklyKidReportMail($user, $reports, $monday));
                    array_map(fn (array $report) => $report['kid']->forceFill(['weekly_reported_on' => $today])->save(), $reports);
                    $sentCount++;
                } catch (Throwable $exception) {
                    report($exception);
                    $this->error("Không gửi được cho user #{$user->id}: {$exception->getMessage()}");
                }
            });

        $this->info("Đã gửi {$sentCount} báo cáo tuần.");

        return self::SUCCESS;
    }
}
