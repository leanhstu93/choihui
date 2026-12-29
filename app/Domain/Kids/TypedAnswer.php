<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use Normalizer;

/**
 * So chữ con gõ với đáp án (document/11-goc-cua-con.md mục 14): bỏ qua những khác biệt không phải lỗi của con,
 * như hoa / thường, dấu cách thừa, dấu câu cuối, kiểu dấu nháy, "hoà" và "hòa", "I'm" và "I am".
 */
final class TypedAnswer
{
    private const array OLD_TONES = [
        'oà' => 'òa', 'oá' => 'óa', 'oả' => 'ỏa', 'oã' => 'õa', 'oạ' => 'ọa', 'oè' => 'òe', 'oé' => 'óe', 'oẻ' => 'ỏe', 'oẽ' => 'õe', 'oẹ' => 'ọe',
        'uỳ' => 'ùy', 'uý' => 'úy', 'uỷ' => 'ủy', 'uỹ' => 'ũy', 'uỵ' => 'ụy',
    ];

    public static function matches(string $given, string $answer): bool
    {
        return self::normalize($given) === self::normalize($answer);
    }

    public static function normalize(string $text): string
    {
        if (class_exists(Normalizer::class)) {
            $text = Normalizer::normalize($text) ?: $text;
        }

        $text = mb_strtolower(strtr($text, ['’' => "'", '‘' => "'", 'ʼ' => "'", '`' => "'", '´' => "'", '−' => '-', '–' => '-']));
        $text = strtr($text, self::OLD_TONES);
        $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text), ' .!?,;');
        $text = (string) preg_replace(["/\\bi'm\\b/u", "/\\b(you|we|they)'re\\b/u", "/\\b(it|he|she|that|there|what|where|who|name)'s\\b/u", "/\\bcan't\\b|\\bcan not\\b/u", "/n't\\b/u"], ['i am', '$1 are', '$1 is', 'cannot', ' not'], $text);
        // "34 l" và "34l", "3 + 4" và "3+4" là một.
        $text = (string) preg_replace(['/(?<=\d) (?=\p{L})/u', '/ ?([+\-×x:=<>]) ?(?=\d)/u'], ['', '$1'], $text);

        return trim((string) preg_replace('/\s+([,.!?;])/u', '$1', $text));
    }
}
