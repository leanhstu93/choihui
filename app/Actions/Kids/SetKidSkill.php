<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidSkill;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use Illuminate\Support\Facades\DB;

/**
 * Bật hoặc tắt một dạng toán; luôn còn ít nhất một dạng bật (K8, mục 4).
 */
final class SetKidSkill
{
    public function handle(KidProfile $profile, KidSkill $skill, bool $enabled): void
    {
        DB::transaction(function () use ($profile, $skill, $enabled): void {
            StarLedger::lock($profile->id);

            if (! $enabled && $profile->skills()->where('enabled', true)->where('skill', '!=', $skill)->doesntExist()) {
                throw new KidsActionException('Cần bật ít nhất một dạng toán để con có bài làm.');
            }

            $profile->skills()->updateOrCreate(['skill' => $skill], ['enabled' => $enabled]);
        });
    }
}
