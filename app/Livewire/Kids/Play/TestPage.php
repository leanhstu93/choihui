<?php

declare(strict_types=1);

namespace App\Livewire\Kids\Play;

use App\Actions\Kids\TakeKidTest;
use App\Domain\Kids\TestQuestion;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidTestAttempt;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Con làm một đề (document/11-goc-cua-con.md mục 13). Trả lời gửi qua KidPlayController.
 */
#[Layout('layouts.kids')]
#[Title('Làm đề')]
class TestPage extends KidPage
{
    #[Locked]
    public string $attemptId = '';

    public function mount(string $testId, Request $request, TakeKidTest $takeTest): void
    {
        $test = $this->kid()->tests()->findOrFail($testId);

        try {
            $this->attemptId = $takeTest->start($test, $request->boolean('cau_sai'))->id;
        } catch (KidsActionException) {
            throw new HttpResponseException(new RedirectResponse(route('kids.play.tests')));
        }
    }

    public function render(): View
    {
        $kid = $this->kid();
        /** @var KidTestAttempt $attempt */
        $attempt = $kid->testAttempts()->with('test')->findOrFail($this->attemptId);

        return view('livewire.kids.play.test-page', [
            'kid' => $kid,
            'attempt' => $attempt,
            // Không gửi đáp án của câu chưa làm xuống trình duyệt.
            'questions' => array_map(function (array $row, int $index) use ($attempt): array {
                $question = TestQuestion::fromArray($row);

                return $question->forKid() + ['correct' => isset($attempt->answers[$index]) ? $question->isCorrect($attempt->answers[$index]) : null];
            }, $attempt->questions, array_keys($attempt->questions)),
        ]);
    }
}
