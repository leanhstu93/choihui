<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Tranh con vẽ, lưu thành nét chứ không thành ảnh (document/11-goc-cua-con.md mục 11). Khung 1000 × 700.
 * Nét bút: [màu, độ dày, x1, y1, x2, y2...]; hình dán: ["s", mã hình, x, y]. Chỉ gồm số và mã có sẵn
 * nên dựng thành SVG không thể kèm mã lạ.
 */
final class DrawingStrokes
{
    public const int WIDTH = 1000;

    public const int HEIGHT = 700;

    public const int MAX_BYTES = 40_000;

    /** Màu cuối là màu giấy, dùng làm tẩy. */
    public const array COLORS = ['#0f172a', '#dc2626', '#ea580c', '#facc15', '#16a34a', '#0284c7', '#7c3aed', '#ec4899', '#92400e', '#ffffff'];

    public const array WIDTHS = [8, 18, 40];

    public const array STAMPS = ['⭐', '❤️', '🌸', '🦋', '🐱', '☀️', '🌈', '🏠'];

    public static function isValid(mixed $strokes): bool
    {
        if (! is_array($strokes) || ! array_is_list($strokes) || $strokes === [] || strlen((string) json_encode($strokes)) > self::MAX_BYTES) {
            return false;
        }

        foreach ($strokes as $stroke) {
            if (! is_array($stroke) || ! array_is_list($stroke) || count($stroke) < 4 || count($stroke) % 2 !== 0) {
                return false;
            }

            $isStamp = $stroke[0] === 's';

            if ($isStamp ? count($stroke) !== 4 || ! is_int($stroke[1]) || ! isset(self::STAMPS[$stroke[1]]) : ! is_int($stroke[0]) || ! isset(self::COLORS[$stroke[0]]) || ! in_array($stroke[1], self::WIDTHS, true)) {
                return false;
            }

            foreach (array_slice($stroke, 2) as $index => $number) {
                if (! is_int($number) || $number < 0 || $number > ($index % 2 === 0 ? self::WIDTH : self::HEIGHT)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  list<list<int|string>>  $strokes  Đã qua isValid()
     * @return list<array{stamp: string, x: int, y: int}|array{path: string, color: string, width: int}>
     */
    public static function shapes(array $strokes): array
    {
        return array_map(function (array $stroke): array {
            $points = array_map(intval(...), array_slice($stroke, 2));

            if ($stroke[0] === 's') {
                return ['stamp' => self::STAMPS[(int) $stroke[1]], 'x' => $points[0], 'y' => $points[1]];
            }

            // Một chấm vẫn cần một đoạn dài 0 để đầu bút tròn hiện ra.
            $points = count($points) === 2 ? [...$points, ...$points] : $points;

            return ['path' => 'M'.implode(' ', $points), 'color' => self::COLORS[(int) $stroke[0]], 'width' => (int) $stroke[1]];
        }, $strokes);
    }
}
