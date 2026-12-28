<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use App\Queries\Kids\KidPlayTime;
use Illuminate\Support\Facades\DB;

/**
 * Tính giờ chơi theo đồng hồ máy chủ (K13, mục 5): mở ván thì bấm mốc, mỗi nhịp cộng thời gian
 * từ nhịp trước, tối đa 15 giây.
 */
final class TrackPlayTime
{
    public const int PING_SECONDS = 15;

    public function __construct(private readonly KidPlayTime $playTime) {}

    /**
     * Bắt đầu một ván. Chưa học hoặc hết giờ thì từ chối.
     */
    public function start(KidProfile $profile): void
    {
        DB::transaction(function () use ($profile): void {
            $profile = StarLedger::lock($profile->id);
            $status = $this->playTime->status($profile);

            if (! $status->unlocked) {
                throw new KidsActionException('Làm xong 1 bài để chơi nhé!');
            }

            if ($status->remainingSeconds <= 0) {
                throw new KidsActionException('Hôm nay con chơi đủ giờ rồi. Mai mình chơi tiếp nhé!');
            }

            $profile->playDays()->updateOrCreate(['played_on' => now()->toImmutable()->startOfDay()], ['last_ping_at' => now()]);
        });
    }

    /**
     * @return int Số giây còn lại; âm là đang chơi nốt ván sau khi hết giờ
     */
    public function ping(KidProfile $profile): int
    {
        return DB::transaction(function () use ($profile): int {
            $profile = StarLedger::lock($profile->id);
            $now = now()->toImmutable();
            $day = $profile->playDays()->firstOrNew(['played_on' => $now->startOfDay()]);
            $elapsed = $day->last_ping_at === null ? 0 : (int) $day->last_ping_at->diffInSeconds($now);
            $day->fill(['seconds' => $day->seconds + max(0, min(self::PING_SECONDS, $elapsed)), 'last_ping_at' => $now])->save();

            return $profile->play_minutes_per_day * 60 - $day->seconds;
        });
    }
}
