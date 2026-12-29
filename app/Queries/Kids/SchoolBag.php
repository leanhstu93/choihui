<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Models\Kids\KidHomework;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTimetableDay;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Buổi học sắp tới và bài tập chưa làm (document/11-goc-cua-con.md mục 10). Lọc theo hồ sơ và bỏ global
 * scope, vì email buổi tối chạy nền không có ai đăng nhập; nơi gọi phải có hồ sơ của đúng tài khoản.
 */
final class SchoolBag
{
    /**
     * Ngày mai có đi học thì trả về thời khóa biểu của ngày mai.
     */
    public function tomorrow(KidProfile $profile, CarbonImmutable $today): ?KidTimetableDay
    {
        $tomorrow = $today->startOfDay()->addDay();

        return $this->onBreak($profile, $tomorrow) ? null : $this->timetable($profile)->firstWhere('weekday', $tomorrow->dayOfWeekIso);
    }

    /**
     * Buổi học gần nhất kể từ ngày mai, tính cả kỳ nghỉ.
     *
     * @return array{date: CarbonImmutable, day: KidTimetableDay}|null
     */
    public function next(KidProfile $profile, CarbonImmutable $today): ?array
    {
        $first = $today->startOfDay()->addDay();

        if ($this->onBreak($profile, $first) && $profile->school_break_until !== null) {
            $first = $profile->school_break_until->startOfDay()->addDay();
        }

        $days = $this->timetable($profile)->keyBy('weekday');

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $first->addDays($offset);
            $day = $days->get($date->dayOfWeekIso);

            if ($day !== null) {
                return ['date' => $date, 'day' => $day];
            }
        }

        return null;
    }

    /**
     * @return Collection<int, KidTimetableDay>
     */
    public function timetable(KidProfile $profile): Collection
    {
        return KidTimetableDay::query()->withoutGlobalScope(KidProfile::OWNER_SCOPE)->where('kid_profile_id', $profile->id)->orderBy('weekday')->get();
    }

    /**
     * Bài chưa làm, hạn gần nhất trước; $until để chỉ lấy bài tới hạn.
     *
     * @return Collection<int, KidHomework>
     */
    public function openHomework(KidProfile $profile, ?CarbonImmutable $until = null): Collection
    {
        return KidHomework::query()->withoutGlobalScope(KidProfile::OWNER_SCOPE)->where('kid_profile_id', $profile->id)->whereNull('done_at')
            ->when($until, fn ($query) => $query->where('due_on', '<=', $until->toDateString()))
            ->withCount('photos')->orderBy('due_on')->orderBy('id')->get();
    }

    private function onBreak(KidProfile $profile, CarbonImmutable $date): bool
    {
        return $profile->school_break_until !== null && $profile->school_break_until->gte($date->startOfDay());
    }
}
