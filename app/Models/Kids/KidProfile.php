<?php

declare(strict_types=1);

namespace App\Models\Kids;

use App\Enums\Kids\KidSkill;
use Database\Factories\Kids\KidProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hồ sơ một bé (document/11-goc-cua-con.md K3).
 *
 * @property string $nickname
 * @property int $grade
 * @property string $avatar
 * @property int $play_minutes_per_day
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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'play_minutes_per_day' => 'integer',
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
     * Các dạng toán đang bật, theo thứ tự D1–D8.
     *
     * @return list<KidSkill>
     */
    public function enabledSkills(): array
    {
        $enabled = $this->skills->where('enabled', true)->pluck('skill')->all();

        return array_values(array_filter(KidSkill::cases(), fn (KidSkill $skill): bool => in_array($skill, $enabled, true)));
    }

    public function starBalance(): int
    {
        return (int) $this->starEntries()->sum('amount');
    }
}
