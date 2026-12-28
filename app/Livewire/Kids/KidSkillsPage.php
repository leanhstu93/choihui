<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\SetKidSkill;
use App\Enums\Kids\KidSkill;
use App\Exceptions\KidsActionException;
use App\Queries\Kids\KidResults;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Bật / tắt dạng toán (document/11-goc-cua-con.md BE-03).
 */
#[Layout('layouts.app')]
#[Title('Dạng toán')]
class KidSkillsPage extends ParentPage
{
    public ?string $actionError = null;

    public function toggle(string $skill, SetKidSkill $setKidSkill): void
    {
        $this->actionError = null;
        $kid = $this->kid();
        $kidSkill = KidSkill::tryFrom($skill) ?? abort(404);

        try {
            $setKidSkill->handle($kid, $kidSkill, ! in_array($kidSkill, $kid->enabledSkills(), true));
        } catch (KidsActionException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    public function render(KidResults $results): View
    {
        $kid = $this->kid();

        return view('livewire.kids.kid-skills-page', [
            'kid' => $kid,
            'skills' => KidSkill::cases(),
            'enabled' => $kid->enabledSkills(),
            'bySkill' => $results->bySkill($kid),
        ]);
    }
}
