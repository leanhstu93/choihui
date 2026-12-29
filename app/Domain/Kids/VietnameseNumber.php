<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Đọc số từ 0 tới 1000 thành chữ như sách Toán lớp 2: "bốn trăm linh năm", "hai mươi mốt", "ba mươi lăm".
 */
final class VietnameseNumber
{
    private const array DIGITS = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];

    public static function read(int $number): string
    {
        if ($number === 1000) {
            return 'một nghìn';
        }

        $hundreds = intdiv($number, 100);
        $tens = intdiv($number % 100, 10);
        $ones = $number % 10;
        $words = $hundreds > 0 ? [self::DIGITS[$hundreds], 'trăm'] : [];

        if ($tens === 0) {
            if ($ones > 0 || $hundreds === 0) {
                array_push($words, ...($hundreds > 0 ? ['linh'] : []), ...[self::DIGITS[$ones]]);
            }

            return implode(' ', $words);
        }

        array_push($words, ...($tens === 1 ? ['mười'] : [self::DIGITS[$tens], 'mươi']));

        if ($ones > 0) {
            $words[] = match (true) {
                $ones === 1 && $tens > 1 => 'mốt',
                $ones === 4 && $tens > 1 => 'tư',
                $ones === 5 => 'lăm',
                default => self::DIGITS[$ones],
            };
        }

        return implode(' ', $words);
    }
}
