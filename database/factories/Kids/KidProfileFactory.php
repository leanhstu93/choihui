<?php

declare(strict_types=1);

namespace Database\Factories\Kids;

use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidStarKind;
use App\Models\Kids\KidProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KidProfile>
 */
class KidProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nickname' => 'Bé Na',
            'grade' => 2,
            'avatar' => 'tho',
            'play_minutes_per_day' => 15,
        ];
    }

    /**
     * Mặc định bật D1 và D2 như hồ sơ tạo trên giao diện.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (KidProfile $profile): void {
            if ($profile->skills()->withoutGlobalScopes()->doesntExist()) {
                $this->addSkills($profile, KidSkill::defaults());
            }
        });
    }

    public function withSkills(KidSkill ...$skills): static
    {
        return $this->afterCreating(function (KidProfile $profile) use ($skills): void {
            $profile->skills()->withoutGlobalScopes()->delete();
            $this->addSkills($profile, array_values($skills));
        });
    }

    public function withStars(int $amount): static
    {
        return $this->afterCreating(function (KidProfile $profile) use ($amount): void {
            $profile->starEntries()->make([
                'amount' => $amount, 'kind' => KidStarKind::Tang, 'source_key' => 'gift:'.Str::ulid(), 'entry_on' => '2026-01-01',
            ])->forceFill(['user_id' => $profile->user_id])->save();
        });
    }

    /**
     * @param  list<KidSkill>  $skills
     */
    private function addSkills(KidProfile $profile, array $skills): void
    {
        foreach ($skills as $skill) {
            $profile->skills()->make(['skill' => $skill, 'enabled' => true])->forceFill(['user_id' => $profile->user_id])->save();
        }
    }
}
