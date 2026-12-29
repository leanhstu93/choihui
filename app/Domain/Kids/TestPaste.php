<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidTestType;
use InvalidArgumentException;

/**
 * Tách cả đề dán vào thành từng câu (document/11-goc-cua-con.md mục 13). Hiểu hai kiểu:
 *
 *   Câu 1. Thiết bị nào là thiết bị vào?        Phím T thuộc hàng phím dưới. (S)
 *   A. Màn hình   *B. Bàn phím   C. Loa
 *
 * Dấu * trước lựa chọn là đáp án đúng; không có thì bố mẹ bấm chọn sau.
 */
final class TestPaste
{
    private const string OPTION_START = '/^\*?\s*[A-Da-d]\s*[.)]\s*/u';

    /**
     * @return array{questions: list<TestQuestion>, skipped: list<string>} skipped là câu không đủ lựa chọn
     */
    public static function parse(string $text): array
    {
        $questions = [];
        $skipped = [];
        $prompt = '';
        $options = [];
        $answer = '';

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $line));

            if ($line === '') {
                continue;
            }

            if (preg_match('/^(?:[a-zA-Z]\s*[.)]|\d+\s*[.)])?\s*(.+?)\s*[(\[]\s*(Đ|Đúng|True|T|S|Sai|False|F)\s*[)\]]$/u', $line, $match) === 1) {
                self::add($questions, $skipped, $prompt, $options, $answer);
                [$prompt, $options, $answer] = ['', [], ''];
                $isTrue = in_array($match[2], ['Đ', 'Đúng', 'True', 'T'], true);
                $questions[] = TestQuestion::fromArray(['type' => KidTestType::DungSai->value, 'prompt' => mb_substr($match[1], 0, 1000), 'answer' => TestQuestion::TRUE_FALSE[$isTrue ? 0 : 1]]);

                continue;
            }

            if ($prompt !== '' && preg_match(self::OPTION_START, $line) === 1) {
                foreach (preg_split('/\s+(?=\*?\s*[A-Da-d]\s*[.)]\s)/u', $line) ?: [] as $part) {
                    $option = trim((string) preg_replace(self::OPTION_START, '', $part));
                    $options[] = $option;

                    if (str_starts_with($part, '*')) {
                        $answer = $option;
                    }
                }

                continue;
            }

            $isNumbered = preg_match('/^(?:Câu|Bài|Question)?\s*\d+\s*[.:)]\s*(.+)$/ui', $line, $match) === 1;

            if ($isNumbered || $options !== []) {
                self::add($questions, $skipped, $prompt, $options, $answer);
                [$prompt, $options, $answer] = ['', [], ''];
            }

            $prompt = trim($prompt."\n".($isNumbered ? $match[1] : $line));
        }

        self::add($questions, $skipped, $prompt, $options, $answer);

        return ['questions' => $questions, 'skipped' => $skipped];
    }

    /**
     * @param  list<TestQuestion>  $questions
     * @param  list<string>  $skipped
     * @param  list<string>  $options
     */
    private static function add(array &$questions, array &$skipped, string $prompt, array $options, string $answer): void
    {
        if ($prompt === '') {
            return;
        }

        try {
            $questions[] = TestQuestion::fromArray(['type' => KidTestType::ChonChu->value, 'prompt' => $prompt, 'options' => $options, 'answer' => $answer]);
        } catch (InvalidArgumentException) {
            $skipped[] = mb_strimwidth($prompt, 0, 80, '…');
        }
    }
}
