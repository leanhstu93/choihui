<?php

declare(strict_types=1);

namespace Database\Factories\Kids;

use App\Models\Kids\KidProfile;
use App\Models\Kids\KidReward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KidReward>
 */
class KidRewardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kid_profile_id' => KidProfile::factory(),
            'user_id' => fn (array $attributes) => KidProfile::query()->withoutGlobalScopes()->findOrFail($attributes['kid_profile_id'])->user_id,
            'title' => 'Xem TV 20 phút',
            'icon' => 'tivi',
            'cost' => 30,
        ];
    }
}
