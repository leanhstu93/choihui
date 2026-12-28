<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Enums\Kids\KidSkill;
use App\Queries\Kids\KidResults;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Kết quả học: theo dạng, câu hay sai, từng lượt (document/11-goc-cua-con.md BE-04).
 */
#[Layout('layouts.app')]
#[Title('Kết quả học')]
class KidResultsPage extends ParentPage
{
    public const int SESSIONS_PER_PAGE = 10;

    public int $sessionLimit = self::SESSIONS_PER_PAGE;

    public function showMore(): void
    {
        $this->sessionLimit = min(200, $this->sessionLimit + self::SESSIONS_PER_PAGE);
    }

    public function render(KidResults $results): View
    {
        $kid = $this->kid();
        $limit = max(1, min(200, $this->sessionLimit));
        $sessions = $results->recentSessions($kid, $limit + 1);

        return view('livewire.kids.kid-results-page', [
            'kid' => $kid,
            'skills' => KidSkill::cases(),
            'bySkill' => $results->bySkill($kid),
            'missed' => $results->mostMissed($kid),
            'sessions' => $sessions->take($limit),
            'hasMore' => $sessions->count() > $limit,
        ]);
    }
}
