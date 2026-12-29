<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidSubject;
use Carbon\CarbonImmutable;
use Database\Factories\Kids\KidProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Hồ sơ một bé (document/11-goc-cua-con.md K3).
 *
 * @property string $nickname
 * @property int $grade
 * @property string $avatar
 * @property int $play_minutes_per_day
 * @property bool $evening_reminder
 * @property bool $weekly_report
 * @property CarbonImmutable|null $school_break_until
 * @property CarbonImmutable|null $evening_reminded_on
 * @property CarbonImmutable|null $weekly_reported_on
 * @property-read Collection<int, KidSkillSetting> $skills
 */
#[Fillable(['nickname', 'grade', 'avatar', 'play_minutes_per_day'])]
class KidProfile extends KidModel
{
    /** @use HasFactory<KidProfileFactory> */
    use HasFactory;

    public const int MAX_PER_USER = 5;

    public const array AVATARS = ['meo' => '🐱', 'cho' => '🐶', 'tho' => '🐰', 'cao' => '🦊', 'gau_truc' => '🐼', 'ho' => '🐯', 'ech' => '🐸', 'ky_lan' => '🦄', 'canh_cut' => '🐧', 'rua' => '🐢'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'grade' => 2,
        'play_minutes_per_day' => 15,
        'evening_reminder' => true,
        'weekly_report' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'play_minutes_per_day' => 'integer',
            'evening_reminder' => 'boolean',
            'weekly_report' => 'boolean',
            'school_break_until' => 'immutable_date',
            'evening_reminded_on' => 'immutable_date',
            'weekly_reported_on' => 'immutable_date',
        ];
    }

    /**
     * @return HasMany<KidSkillSetting, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(KidSkillSetting::class);
    }

    /**
     * @return HasMany<KidPracticeSession, $this>
     */
    public function practiceSessions(): HasMany
    {
        return $this->hasMany(KidPracticeSession::class);
    }

    /**
     * @return HasMany<KidReviewItem, $this>
     */
    public function reviewItems(): HasMany
    {
        return $this->hasMany(KidReviewItem::class);
    }

    /**
     * @return HasMany<KidStarEntry, $this>
     */
    public function starEntries(): HasMany
    {
        return $this->hasMany(KidStarEntry::class);
    }

    /**
     * @return HasMany<KidReward, $this>
     */
    public function rewards(): HasMany
    {
        return $this->hasMany(KidReward::class);
    }

    /**
     * @return HasMany<KidRewardRequest, $this>
     */
    public function rewardRequests(): HasMany
    {
        return $this->hasMany(KidRewardRequest::class);
    }

    /**
     * @return HasMany<KidPlayDay, $this>
     */
    public function playDays(): HasMany
    {
        return $this->hasMany(KidPlayDay::class);
    }

    public function avatarEmoji(): string
    {
        return self::AVATARS[$this->avatar] ?? '🐱';
    }

    /**
     * Các dạng bài đang bật theo thứ tự trong enum, của một môn hoặc mọi môn.
     *
     * @return list<KidSkill>
     */
    public function enabledSkills(?KidSubject $subject = null): array
    {
        $enabled = $this->skills->where('enabled', true)->pluck('skill')->all();

        return array_values(array_filter(KidSkill::cases(), fn (KidSkill $skill): bool => in_array($skill, $enabled, true) && ($subject === null || $skill->subject() === $subject)));
    }

    /**
     * Các môn có ít nhất một dạng đang bật.
     *
     * @return list<KidSubject>
     */
    public function subjects(): array
    {
        return array_values(array_filter(KidSubject::cases(), fn (KidSubject $subject): bool => $this->enabledSkills($subject) !== []));
    }

    /**
     * @return HasMany<KidTimetableDay, $this>
     */
    public function timetableDays(): HasMany
    {
        return $this->hasMany(KidTimetableDay::class);
    }

    /**
     * @return HasMany<KidHomework, $this>
     */
    public function homework(): HasMany
    {
        return $this->hasMany(KidHomework::class);
    }

    /**
     * @return HasMany<KidTeacherNote, $this>
     */
    public function teacherNotes(): HasMany
    {
        return $this->hasMany(KidTeacherNote::class);
    }

    /**
     * @return HasOne<KidPet, $this>
     */
    public function pet(): HasOne
    {
        return $this->hasOne(KidPet::class);
    }

    /**
     * @return HasMany<KidBook, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(KidBook::class);
    }

    /**
     * @return HasMany<KidDrawing, $this>
     */
    public function drawings(): HasMany
    {
        return $this->hasMany(KidDrawing::class);
    }

    /**
     * @return HasMany<KidTest, $this>
     */
    public function tests(): HasMany
    {
        return $this->hasMany(KidTest::class);
    }

    /**
     * @return HasMany<KidTestAttempt, $this>
     */
    public function testAttempts(): HasMany
    {
        return $this->hasMany(KidTestAttempt::class);
    }

    public function starBalance(): int
    {
        return (int) $this->starEntries()->sum('amount');
    }
}
