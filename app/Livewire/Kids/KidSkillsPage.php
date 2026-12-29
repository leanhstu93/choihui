<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\SetKidSkill;
use App\Domain\Kids\EnglishBank;
use App\Domain\Kids\VietnameseBank;
use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidSubject;
use App\Exceptions\KidsActionException;
use App\Queries\Kids\KidResults;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Bật / tắt dạng bài, xem trước câu hỏi soạn sẵn (document/11-goc-cua-con.md BE-03).
 */
#[Layout('layouts.app')]
#[Title('Dạng bài')]
class KidSkillsPage extends ParentPage
{
    public ?string $actionError = null;

    /** Dạng đang mở danh sách câu hỏi để bố mẹ xem trước. */
    public string $previewSkill = '';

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

    public function togglePreview(string $skill): void
    {
        $this->previewSkill = $this->previewSkill === $skill ? '' : $skill;
    }

    public function render(KidResults $results): View
    {
        $kid = $this->kid();

        return view('livewire.kids.kid-skills-page', [
            'kid' => $kid,
            'subjects' => KidSubject::cases(),
            'skills' => KidSkill::cases(),
            'preview' => $this->previewQuestions(),
            'enabled' => $kid->enabledSkills(),
            'bySkill' => $results->bySkill($kid),
        ]);
    }

    /**
     * @return list<string> Đáp án của mọi câu trong dạng đang xem
     */
    private function previewQuestions(): array
    {
        if (isset(EnglishBank::WORDS[$this->previewSkill])) {
            return array_map(fn (array $word): string => "{$word[1]} {$word[0]}: {$word[2]}", EnglishBank::WORDS[$this->previewSkill]);
        }

        $count = count(VietnameseBank::ITEMS[$this->previewSkill] ?? []);

        return $count === 0 ? [] : array_map(fn (int $index): string => (string) (VietnameseBank::find($this->previewSkill, $index)['solution'] ?? ''), range(0, $count - 1));
    }
}
