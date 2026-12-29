<?php

declare(strict_types=1);

namespace App\Console\Commands\Kids;

use App\Mail\Kids\EveningBagMail;
use App\Models\Kids\KidProfile;
use App\Models\User;
use App\Queries\Kids\SchoolBag;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * 19:00 hằng ngày: ngày mai con đi học thì gửi thời khóa biểu và bài tập tới hạn (document/11-goc-cua-con.md mục 10).
 */
#[Signature('kids:send-evening-bag {--date= : Ngày chạy (Y-m-d), mặc định hôm nay}')]
#[Description('Gửi email nhắc soạn cặp và bài tập cho ngày mai')]
class SendEveningBagReminders extends Command
{
    public function handle(SchoolBag $bag): int
    {
        $today = CarbonImmutable::parse($this->option('date') ?: 'today')->startOfDay();
        $sentCount = 0;

        KidProfile::query()->withoutGlobalScope(KidProfile::OWNER_SCOPE)
            ->where('evening_reminder', true)
            ->where(fn ($query) => $query->whereNull('evening_reminded_on')->orWhere('evening_reminded_on', '<', $today->toDateString()))
            ->whereIn('user_id', User::query()->whereNull('locked_at')->select('id'))
            ->with('user')->orderBy('created_at')->get()->groupBy('user_id')
            ->each(function ($profiles) use ($bag, $today, &$sentCount): void {
                $kids = [];

                foreach ($profiles as $profile) {
                    $day = $bag->tomorrow($profile, $today);
                    $homework = $bag->openHomework($profile, $today->addDay());

                    // Không đi học ngày mai thì không nhắc, trừ khi có bài đúng hạn ngày mai.
                    if ($day !== null || $homework->contains(fn ($row): bool => $row->due_on->isSameDay($today->addDay()))) {
                        $kids[] = ['kid' => $profile, 'day' => $day, 'homework' => $homework];
                    }
                }

                if ($kids === []) {
                    return;
                }

                $user = $profiles->first()->user;

                try {
                    Mail::to($user)->send(new EveningBagMail($user, $kids, $today));
                    array_map(fn (array $row) => $row['kid']->forceFill(['evening_reminded_on' => $today])->save(), $kids);
                    $sentCount++;
                } catch (Throwable $exception) {
                    report($exception);
                    $this->error("Không gửi được cho user #{$user->id}: {$exception->getMessage()}");
                }
            });

        $this->info("Đã gửi {$sentCount} email soạn cặp.");

        return self::SUCCESS;
    }
}
