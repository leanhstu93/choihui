<?php

declare(strict_types=1);

namespace App\Http\Controllers\Kids;

use App\Actions\Kids\AnswerQuestion;
use App\Actions\Kids\TrackPlayTime;
use App\Domain\Kids\MemoryDeck;
use App\Exceptions\KidsActionException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\Kids\ConfineToKidMode;
use App\Models\Kids\KidPracticeSession;
use App\Models\Kids\KidProfile;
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

    public function startGame(Request $request, TrackPlayTime $trackPlayTime, KidPlayTime $playTime): JsonResponse
    {
        $data = $request->validate([
            'pairs' => ['required', 'integer', Rule::in(MemoryDeck::PAIRS)],
            'mode' => ['required', 'in:hinh,phep_tinh'],
        ]);
        $kid = $this->kid($request);

        return $this->respond(function () use ($data, $kid, $trackPlayTime, $playTime): array {
            $trackPlayTime->start($kid);
            $deck = new MemoryDeck(new Randomizer);

            return [
                'cards' => $data['mode'] === 'hinh' ? $deck->pictures((int) $data['pairs']) : $deck->calculations((int) $data['pairs'], $kid->enabledSkills()),
                'remaining' => $playTime->status($kid)->remainingSeconds,
            ];
        });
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
