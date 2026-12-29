<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kids;

use App\Actions\Kids\AnswerQuestion;
use App\Actions\Kids\SaveKidDrawing;
use App\Actions\Kids\TakeKidTest;
use App\Actions\Kids\TrackPlayTime;
use App\Domain\Kids\MemoryDeck;
use App\Domain\Kids\PicturePuzzle;
use App\Domain\Kids\SudokuMaker;
use App\Domain\Kids\TestQuestion;
use App\Exceptions\KidsActionException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTestAttempt;
use App\Queries\Kids\KidPlayTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Random\Randomizer;

/**
 * Các lệnh nhỏ trong lúc con học và chơi (document/11-goc-cua-con.md K13, K15). Dùng JSON thay cho
 * Livewire để trình duyệt tự gửi lại được khi mất mạng.
 */
class KidPlayController extends Controller
{
    public function answer(Request $request, string $practiceSessionId, AnswerQuestion $answerQuestion): JsonResponse
    {
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:1', 'max:10'],
            'attempt' => ['required', 'integer', 'in:1,2'],
            'answer' => ['required', 'string', 'max:30'],
        ]);

        /** @var KidPracticeSession $session */
        $session = $this->kid($request)->practiceSessions()->findOrFail($practiceSessionId);

        return $this->respond(fn (): array => $answerQuestion->handle(
            $session,
            (int) $data['position'],
            (int) $data['attempt'] === 1 ? 1 : 2,
            (string) $data['answer'],
        ));
    }

    public function answerTest(Request $request, string $attemptId, TakeKidTest $takeTest): JsonResponse
    {
        $data = $request->validate(['index' => ['required', 'integer', 'min:0', 'max:100'], 'answer' => ['required', 'string', 'max:'.TestQuestion::MAX_ANSWER]]);
        /** @var KidTestAttempt $attempt */
        $attempt = $this->kid($request)->testAttempts()->findOrFail($attemptId);

        return $this->respond(fn (): array => $takeTest->answer($attempt, (int) $data['index'], (string) $data['answer']));
    }

    public function startGame(Request $request, TrackPlayTime $trackPlayTime, KidPlayTime $playTime): JsonResponse
    {
        $data = $request->validate([
            'game' => ['required', 'in:lat_the,sudoku,ghep_hinh'],
            'pairs' => ['required_if:game,lat_the', 'integer', Rule::in(MemoryDeck::PAIRS)],
            'mode' => ['required_if:game,lat_the', 'in:hinh,phep_tinh'],
            'blanks' => ['required_if:game,sudoku', 'integer', Rule::in(SudokuMaker::BLANKS)],
            'pieces' => ['required_if:game,ghep_hinh', 'integer', Rule::in(array_keys(PicturePuzzle::SIZES))],
        ]);
        $kid = $this->kid($request);

        return $this->respond(function () use ($data, $kid, $trackPlayTime, $playTime): array {
            $trackPlayTime->start($kid);
            $random = new Randomizer;

            return ['remaining' => $playTime->status($kid)->remainingSeconds] + match ($data['game']) {
                'sudoku' => (new SudokuMaker($random))->make((int) $data['blanks']),
                'ghep_hinh' => ['order' => (new PicturePuzzle($random))->shuffle((int) $data['pieces'])],
                default => ['cards' => $data['mode'] === 'hinh' ? (new MemoryDeck($random))->pictures((int) $data['pairs']) : (new MemoryDeck($random))->calculations((int) $data['pairs'], $kid->enabledSkills())],
            };
        });
    }

    public function saveDrawing(Request $request, SaveKidDrawing $saveDrawing): JsonResponse
    {
        $data = $request->validate(['key' => ['required', 'string', 'alpha_dash', 'max:40'], 'mood' => ['required', 'string'], 'strokes' => ['required', 'array']]);
        $kid = $this->kid($request);

        return $this->respond(fn (): array => ['id' => $saveDrawing->handle($kid, $data['key'], $data['mood'], $data['strokes'])->id]);
    }

    public function ping(Request $request, TrackPlayTime $trackPlayTime): JsonResponse
    {
        return response()->json(['remaining' => $trackPlayTime->ping($this->kid($request))]);
    }

    private function kid(Request $request): KidProfile
    {
        return ConfineToKidMode::profile($request) ?? abort(409, 'Hồ sơ của con không còn.');
    }

    /**
     * @param  callable(): array<string, mixed>  $action
     */
    private function respond(callable $action): JsonResponse
    {
        try {
            return response()->json($action());
        } catch (KidsActionException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }
}
