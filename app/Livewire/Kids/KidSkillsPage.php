<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\SetKidSkill;
use App\Domain\Kids\EnglishBank;
use App\Domain\Kids\QuestionMaker;
use App\Domain\Kids\VietnameseBank;
use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidSubject;
use App\Exceptions\KidsActionException;
use App\Queries\Kids\KidResults;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Random\Engine\Mt19937;
use Random\Randomizer;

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

    /** Số câu ví dụ của dạng Toán, vì đề Toán sinh ngẫu nhiên. */
    private const int EXAMPLES = 16;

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

        if ($this->previewSkill === KidSkill::MauCau->value) {
            return array_map(fn (int $index): string => (string) (EnglishBank::find('en_mau_cau', 'cau', $index)['solution'] ?? ''), array_keys(EnglishBank::SENTENCES));
        }

        $skill = KidSkill::tryFrom($this->previewSkill);

        if ($skill?->subject() === KidSubject::Toan) {
            return $this->examples($skill);
        }

        $count = count(VietnameseBank::ITEMS[$this->previewSkill] ?? []);

        return $count === 0 ? [] : array_map(fn (int $index): string => (string) (VietnameseBank::find($this->previewSkill, $index)['solution'] ?? ''), range(0, $count - 1));
    }

    /**
     * @return list<string> Vài câu ví dụ khác nhau; cùng một dạng thì lần nào mở cũng ra các câu này
     */
    private function examples(KidSkill $skill): array
    {
        $maker = new QuestionMaker(new Randomizer(new Mt19937(2027)));
        $enabled = [...$this->kid()->enabledSkills(KidSubject::Toan), $skill];
        $examples = [];

        for ($try = 0; $try < self::EXAMPLES * 5 && count($examples) < self::EXAMPLES; $try++) {
            $question = $maker->make($skill, $enabled);
            // Lời giải đã gồm cả đề (7 + 5 = 12, câu điền chỗ trống) thì không nhắc lại.
            $text = $question->story ?? (str_starts_with($question->solution, $question->prompt) || str_contains($question->prompt, '…') || $question->clock !== null ? null : $question->prompt);
            $examples[$question->key] = $text === null ? $question->solution : "{$text} → {$question->solution}";
        }

        return array_values($examples);
    }
}
