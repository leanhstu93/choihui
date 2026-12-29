<?php

declare(strict_types=1);

namespace App\Livewire\Kids;

use App\Actions\Kids\SaveKidTest;
use App\Domain\Kids\TestQuestion;
use App\Enums\Kids\KidTestSubject;
use App\Enums\Kids\KidTestType;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTest;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

/**
 * Soạn một đề: thêm từng câu hoặc dán cả đề, bấm chọn đáp án đúng, xem các lần con làm (document/11-goc-cua-con.md mục 13).
 */
#[Layout('layouts.app')]
#[Title('Soạn đề')]
class KidTestPage extends ParentPage
{
    /** Hình hay gặp trong đề, để bấm chọn thay vì tìm trên bàn phím. */
    public const array PICTURES = [
        '🐱', '🐶', '🐂', '🦊', '🐟', '🐦', '🦆', '🐰', '🐘', '🐵', '🐯', '🦁', '🐷', '🐴', '🐸', '🐝',
        '🍎', '🍌', '🍇', '🍞', '🥚', '🥛', '🧃', '🍚', '🎂', '🍦', '🍕', '🍝', '🍿', '🥕', '🌽', '🍬',
        '🚲', '🚐', '🚗', '🚌', '✈️', '⛵', '🪁', '🏐', '⚽', '📦', '📖', '✏️', '📏', '🎒', '🪑', '⏰',
        '🌈', '🏞️', '🌊', '🏖️', '🛣️', '🏠', '🏫', '🌳', '🌸', '☀️', '🌙', '👁️', '👂', '👃', '✋', '🟥',
    ];

    #[Locked]
    public string $testId = '';

    public string $title = '';

    public string $subject = '';

    /** Mã câu đang sửa; rỗng là câu mới. */
    #[Locked]
    public string $editingId = '';

    public bool $formOpen = false;

    public string $type = 'chon_chu';

    public string $prompt = '';

    public string $picture = '';

    public bool $listen = false;

    /** @var array<int, string> */
    public array $options = ['', '', '', ''];

    /** Vị trí của đáp án đúng trong $options; với Đúng / Sai thì 0 là Đúng. */
    public ?int $answerIndex = null;

    public string $explain = '';

    public string $tag = '';

    public string $pasted = '';

    public ?string $pasteResult = null;

    public function mount(KidProfile $kidProfile, string $testId = ''): void
    {
        parent::mount($kidProfile);
        $this->testId = $testId;
        $test = $this->test();
        $this->title = $test->title;
        $this->subject = $test->subject->value;
    }

    public function saveDetails(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:100'],
            'subject' => ['required', Rule::enum(KidTestSubject::class)],
        ], attributes: ['title' => 'tên đề', 'subject' => 'môn']);

        $this->test()->update(['title' => trim($validated['title']), 'subject' => $validated['subject']]);
        $this->dispatch('test-saved');
    }

    public function newQuestion(): void
    {
        $this->resetQuestion();
        $this->formOpen = true;
    }

    public function editQuestion(string $id): void
    {
        $row = collect($this->test()->questions)->firstWhere('id', $id);
        abort_if($row === null, 404);
        $this->resetQuestion();
        $this->formOpen = true;
        $this->editingId = $id;
        $this->type = $row['type'];
        $this->prompt = $row['prompt'];
        $this->picture = (string) $row['picture'];
        $this->listen = $row['listen'];
        $this->options = array_pad($row['options'], TestQuestion::MAX_OPTIONS, '');
        $index = array_search($row['answer'], $row['options'], true);
        $this->answerIndex = $index === false ? null : $index;
        $this->explain = (string) $row['explain'];
        $this->tag = (string) $row['tag'];
    }

    public function saveQuestion(SaveKidTest $saveTest): void
    {
        $this->resetValidation();
        $isTrueFalse = KidTestType::tryFrom($this->type)?->isTrueFalse() ?? false;
        $options = $isTrueFalse ? TestQuestion::TRUE_FALSE : $this->options;
        $answer = trim((string) ($options[$this->answerIndex ?? -1] ?? ''));

        if ($answer === '') {
            $this->addError('question', 'Bạn chọn đáp án đúng giúp nhé.');

            return;
        }

        try {
            $saveTest->putQuestion($this->test(), [
                'id' => $this->editingId, 'type' => $this->type, 'prompt' => $this->prompt, 'picture' => $this->picture, 'listen' => $this->listen,
                'options' => $options, 'answer' => $answer, 'explain' => $this->explain, 'tag' => $this->tag,
            ]);
        } catch (KidsActionException $exception) {
            $this->addError('question', $exception->getMessage());

            return;
        }

        // Thêm câu mới thì giữ nguyên dạng để nhập tiếp câu sau.
        $wasEditing = $this->editingId !== '';
        $type = $this->type;
        $this->resetQuestion();
        $this->type = $type;
        $this->formOpen = ! $wasEditing;
        $this->dispatch('question-saved');
    }

    public function closeQuestion(): void
    {
        $this->resetQuestion();
    }

    public function setAnswer(string $id, int $option, SaveKidTest $saveTest): void
    {
        $saveTest->setAnswer($this->test(), $id, $option);
    }

    public function removeQuestion(string $id, SaveKidTest $saveTest): void
    {
        $saveTest->removeQuestion($this->test(), $id);

        if ($this->editingId === $id) {
            $this->resetQuestion();
        }
    }

    public function pasteAll(SaveKidTest $saveTest): void
    {
        $this->pasteResult = null;
        $this->validate(['pasted' => ['required', 'string', 'max:20000']], attributes: ['pasted' => 'nội dung đề']);

        try {
            ['added' => $added, 'skipped' => $skipped] = $saveTest->paste($this->test(), $this->pasted);
        } catch (KidsActionException $exception) {
            $this->addError('pasted', $exception->getMessage());

            return;
        }

        $this->pasteResult = "Đã thêm {$added} câu.".($skipped === [] ? '' : ' Bỏ qua '.count($skipped).' đoạn chưa đủ lựa chọn: '.implode(' | ', array_slice($skipped, 0, 5)));

        if ($added > 0) {
            $this->reset('pasted');
        }
    }

    public function deleteTest(): void
    {
        $this->test()->delete();
        $this->redirectRoute('kids.tests', $this->kidId, navigate: true);
    }

    public function render(): View
    {
        $test = $this->test();

        return view('livewire.kids.kid-test-page', [
            'kid' => $this->kid(),
            'test' => $test,
            'unanswered' => count($test->questions) - count($test->readyQuestions()),
            'attempts' => $test->attempts()->whereNotNull('finished_at')->latest('finished_at')->limit(10)->get(),
            'types' => KidTestType::cases(),
            'currentType' => KidTestType::tryFrom($this->type) ?? KidTestType::ChonChu,
            'subjects' => KidTestSubject::cases(),
            'tags' => collect($test->questions)->pluck('tag')->filter()->unique()->values()->all(),
        ]);
    }

    private function test(): KidTest
    {
        return $this->kid()->tests()->findOrFail($this->testId);
    }

    private function resetQuestion(): void
    {
        $this->reset('editingId', 'formOpen', 'type', 'prompt', 'picture', 'listen', 'options', 'answerIndex', 'explain', 'tag');
        $this->resetValidation();
    }
}
