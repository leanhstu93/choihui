<?php

declare(strict_types=1);

namespace App\Queries\Kids;

use App\Models\Kids\KidPracticeQuestion;
use App\Models\Kids\KidPracticeSession;

/**
 * Đề của một lượt luyện gửi xuống trình duyệt (document/11-goc-cua-con.md K15): không kèm đáp án.
 * Câu đã sai một lần thì kèm gợi ý, để mở lại trang vẫn làm tiếp đúng chỗ.
 */
final class PracticeSheet
{
    /**
     * @return list<array{position: int, state: 'new'|'retry'|'done', correct: bool|null, hint: string|null, dots: string|null, kind: string, prompt: string, choices: list<string>, story: string|null, clock: string|null, ask: string|null, figure: string|null}>
     */
    public function for(KidPracticeSession $session): array
    {
        return $session->questions()->get()->map(function (KidPracticeQuestion $row): array {
            $question = $row->question();
            $retry = $row->first_correct === false && $row->answered_at === null;

            return [
                'position' => $row->position,
                'state' => $row->answered_at !== null ? 'done' : ($retry ? 'retry' : 'new'),
                'correct' => $row->first_correct,
                'hint' => $retry ? $question->hint : null,
                'dots' => $retry ? $question->dots : null,
                ...$question->toPublicArray(),
            ];
        })->values()->all();
    }
}
