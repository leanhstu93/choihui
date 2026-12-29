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

    private const array EMPTY_PAIRS = [
        ['left' => '', 'right' => ''], ['left' => '', 'right' => ''], ['left' => '', 'right' => ''],
        ['left' => '', 'right' => ''], ['left' => '', 'right' => ''], ['left' => '', 'right' => ''],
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

    /** Đáp án phải viết: từ, câu trả lời hoặc câu cần xếp. */
    public string $answerText = '';

    /** Những cách viết khác cũng đúng, mỗi dòng một cách. */
    public string $acceptText = '';

    /** @var array<int, array{left: string, right: string}> */
    public array $pairs = self::EMPTY_PAIRS;

    /** Thẻ thừa của câu nối, điền từ, cách nhau bằng dấu phẩy. */
    public string $extras = '';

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
        $question = TestQuestion::fromArray($row);

        if ($question->type->isMatching()) {
            $rights = explode("\n", $question->answer);
            $this->pairs = array_replace(self::EMPTY_PAIRS, array_map(fn (string $left, string $right): array => ['left' => $left, 'right' => $right], $question->lefts, $rights));
            $this->extras = implode(', ', array_diff($question->options, $rights));
        } elseif ($question->type->isChoice()) {
            $this->options = array_pad($question->options, TestQuestion::MAX_OPTIONS, '');
            $index = array_search($question->answer, $question->options, true);
            $this->answerIndex = $index === false ? null : $index;
        } else {
            // Giữ cách chia thẻ của bố mẹ: "May / I / go out?"
            $this->answerText = $question->type === KidTestType::XepCau ? implode(' / ', $question->options).$question->ending() : $question->answer;
            $this->acceptText = implode("\n", $question->accept);
        }

        $this->explain = (string) $row['explain'];
        $this->tag = (string) $row['tag'];
    }

    public function saveQuestion(SaveKidTest $saveTest): void
    {
        $this->resetValidation();
        $answer = $this->answerInput();

        if ($answer['answer'] === '') {
            $this->addError('question', 'Bạn chọn hoặc nhập đáp án đúng giúp nhé.');

            return;
        }

        try {
            $saveTest->putQuestion($this->test(), [
                'id' => $this->editingId, 'type' => $this->type, 'prompt' => $this->prompt, 'picture' => $this->picture, 'listen' => $this->listen,
                'explain' => $this->explain, 'tag' => $this->tag,
            ] + $answer);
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

        $this->pasteResult = "Đã thêm {$added} câu.".($skipped === [] ? '' : ' Bỏ qua '.count($skipped).' đoạn chưa hiểu: '.implode(' | ', array_slice($skipped, 0, 5)));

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

    /**
     * @return array{answer: string, options?: array<int, string>, accept?: list<string>, lefts?: list<string>}
     */
    private function answerInput(): array
    {
        $type = KidTestType::tryFrom($this->type) ?? KidTestType::ChonChu;

        if ($type->isChoice()) {
            $options = $type->isTrueFalse() ? TestQuestion::TRUE_FALSE : $this->options;

            return ['options' => $options, 'answer' => trim((string) ($options[$this->answerIndex ?? -1] ?? ''))];
        }

        if (! $type->isMatching()) {
            return ['answer' => trim($this->answerText), 'accept' => preg_split('/\R/u', $this->acceptText) ?: []];
        }

        $clean = fn (string $text): string => trim((string) preg_replace('/\s+/u', ' ', $text));
        $pairs = array_filter(array_map(fn (array $pair): array => [$clean($pair['left']), $clean($pair['right'])], $this->pairs), fn (array $pair): bool => $pair !== ['', '']);

        if (array_filter($pairs, fn (array $pair): bool => in_array('', $pair, true)) !== []) {
            return ['answer' => ''];
        }

        $rights = array_column($pairs, 1);

        return [
            'lefts' => array_column($pairs, 0),
            'options' => array_values(array_unique(array_filter([...$rights, ...array_map($clean, explode(',', $this->extras))], fn (string $card): bool => $card !== ''))),
            'answer' => implode("\n", $rights),
        ];
    }

    private function resetQuestion(): void
    {
        $this->reset('editingId', 'formOpen', 'type', 'prompt', 'picture', 'listen', 'options', 'answerIndex', 'answerText', 'acceptText', 'pairs', 'extras', 'explain', 'tag');
        $this->resetValidation();
    }
}
