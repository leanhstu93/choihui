<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Hình vẽ SVG kèm câu toán: tờ tiền, tờ lịch, hình học (document/11-goc-cua-con.md mục 15). Chỉ dựng từ số và mã
 * có sẵn trong code, không nhận chữ người dùng nhập, nên chèn thẳng vào trang được.
 */
final class MathFigure
{
    private const string INK = '#0c4a6e';

    /** Màu từng tờ, chỉ để dễ phân biệt, không vẽ giống tiền thật. */
    private const array NOTE_COLORS = [1 => '#fef3c7', 2 => '#e7e5e4', 5 => '#dbeafe', 10 => '#fde68a', 20 => '#bae6fd', 50 => '#fbcfe8'];

    private const array SHAPE_COLORS = ['#fde68a', '#bae6fd', '#bbf7d0', '#fbcfe8'];

    /**
     * @param  list<int>  $notes  Nghìn đồng
     */
    public static function money(array $notes): string
    {
        $body = '';

        foreach ($notes as $index => $note) {
            $x = 6 + ($index % 2) * 150;
            $y = 6 + intdiv($index, 2) * 76;
            $body .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"140\" height=\"66\" rx=\"8\" fill=\"".self::NOTE_COLORS[$note].'" stroke="'.self::INK.'" stroke-width="2"/>'
                .self::text($x + 70, $y + 27, (string) $note, 28).self::text($x + 70, $y + 52, 'nghìn đồng', 15);
        }

        return self::svg(count($notes) === 1 ? 152 : 302, 6 + (int) ceil(count($notes) / 2) * 76, $body);
    }

    /**
     * Tờ lịch một tháng, tuần bắt đầu từ thứ Hai.
     */
    public static function month(int $offset, int $days): string
    {
        $rows = (int) ceil(($offset + $days) / 7);
        $body = '<rect x="1" y="1" width="348" height="'.(38 + $rows * 34).'" rx="10" fill="#fff" stroke="'.self::INK.'" stroke-width="2"/>'
            .'<path d="M1 34V11A10 10 0 0 1 11 1H339A10 10 0 0 1 349 11V34Z" fill="#e0f2fe"/>';

        foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $column => $label) {
            $body .= self::text(26 + $column * 50, 18, $label, 15, $column === 6 ? '#be123c' : self::INK);
        }

        for ($day = 1; $day <= $days; $day++) {
            $cell = $offset + $day - 1;
            $body .= self::text(26 + ($cell % 7) * 50, 52 + intdiv($cell, 7) * 34, (string) $day, 18, $cell % 7 === 6 ? '#be123c' : '#0f172a');
        }

        return self::svg(350, 40 + $rows * 34, $body);
    }

    /**
     * Các hình nhỏ xếp lưới để đếm. $shapes là chuỗi chữ cái, xem MathTopics::COUNTED.
     */
    public static function shapes(string $shapes): string
    {
        $body = '';

        foreach (str_split($shapes) as $index => $shape) {
            $x = 50 + ($index % 4) * 80;
            $y = 45 + intdiv($index, 4) * 80;
            $style = 'fill="'.self::SHAPE_COLORS[$index % 4].'" stroke="'.self::INK.'" stroke-width="3" stroke-linejoin="round"';
            $body .= match ($shape) {
                't' => '<path d="M'.$x.' '.($y - 27).'L'.($x + 30).' '.($y + 24).'L'.($x - 30).' '.($y + 24)."Z\" {$style}/>",
                'v' => '<rect x="'.($x - 25).'" y="'.($y - 25)."\" width=\"50\" height=\"50\" {$style}/>",
                'n' => '<rect x="'.($x - 34).'" y="'.($y - 18)."\" width=\"68\" height=\"36\" {$style}/>",
                default => "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"27\" {$style}/>",
            };
        }

        return self::svg(340, 10 + (int) ceil(strlen($shapes) / 4) * 80, $body);
    }

    /**
     * Một hình hoặc một khối, mỗi loại có vài dáng.
     */
    public static function shape(string $shape, int $variant): string
    {
        $style = 'fill="'.self::SHAPE_COLORS[$variant % 4].'" stroke="'.self::INK.'" stroke-width="4" stroke-linejoin="round"';
        $turn = [0, 12, -15][$variant % 3];
        $body = match ($shape) {
            'tam_giac' => '<path d="'.['M120 25L205 165L35 165Z', 'M40 35L40 165L205 165Z', 'M85 25L210 120L30 165Z'][$variant % 3]."\" {$style}/>",
            'vuong' => "<rect x=\"60\" y=\"35\" width=\"120\" height=\"120\" transform=\"rotate({$turn} 120 95)\" {$style}/>",
            'chu_nhat' => "<rect x=\"35\" y=\"55\" width=\"170\" height=\"80\" transform=\"rotate({$turn} 120 95)\" {$style}/>",
            'tron' => '<circle cx="120" cy="95" r="'.[70, 55, 62][$variant % 3]."\" {$style}/>",
            'tu_giac' => '<path d="'.['M50 40L190 60L210 165L30 140Z', 'M80 25L200 80L150 170L35 120Z', 'M40 60L160 25L205 150L70 165Z'][$variant % 3]."\" {$style}/>",
            'khoi_tru' => "<path d=\"M65 45V145A55 18 0 0 0 175 145V45\" {$style}/><ellipse cx=\"120\" cy=\"45\" rx=\"55\" ry=\"18\" {$style}/>",
            'khoi_cau' => "<circle cx=\"120\" cy=\"95\" r=\"70\" {$style}/><path d=\"M50 95A70 20 0 0 0 190 95\" fill=\"none\" stroke=\"".self::INK.'" stroke-width="3"/><path d="M50 95A70 20 0 0 1 190 95" fill="none" stroke="'.self::INK.'" stroke-width="2" stroke-dasharray="6 6"/>',
            'khoi_lap_phuong' => "<path d=\"M60 65H150V155H60ZM60 65L95 30H185L150 65M185 30V120L150 155V65Z\" {$style}/>",
            default => "<path d=\"M30 85H165V150H30ZM30 85L70 45H205L165 85M205 45V110L165 150V85Z\" {$style}/>",
        };

        return self::svg(240, 190, $body);
    }

    /**
     * Đường gấp khúc, ghi độ dài từng đoạn.
     *
     * @param  list<int>  $lengths  Xăng-ti-mét
     */
    public static function zigzag(array $lengths): string
    {
        $letters = ['A', 'B', 'C', 'D', 'E'];
        $points = [];

        foreach (range(0, count($lengths)) as $index) {
            $points[] = [30 + $index * 95, $index % 2 === 0 ? 125 : 45];
        }

        $line = implode(' ', array_map(fn (array $point): string => "{$point[0]},{$point[1]}", $points));
        $body = "<polyline points=\"{$line}\" fill=\"none\" stroke=\"#be123c\" stroke-width=\"4\" stroke-linejoin=\"round\"/>";

        foreach ($points as $index => [$x, $y]) {
            $body .= "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"5\" fill=\"".self::INK.'"/>'.self::text($x, $y === 125 ? 148 : 24, $letters[$index], 18);
        }

        foreach ($lengths as $index => $length) {
            // Luôn ghi bên phải của đoạn: dưới đoạn đi lên, trên đoạn đi xuống, để các số không đè nhau.
            $body .= self::text($points[$index][0] + 76, $index % 2 === 0 ? 104 : 66, "{$length} cm", 16, '#0f172a');
        }

        return self::svg(60 + count($lengths) * 95, 165, $body);
    }

    private static function text(int $x, int $y, string $text, int $size, string $color = self::INK): string
    {
        return "<text x=\"{$x}\" y=\"{$y}\" text-anchor=\"middle\" dominant-baseline=\"central\" font-size=\"{$size}\" font-weight=\"700\" fill=\"{$color}\">{$text}</text>";
    }

    private static function svg(int $width, int $height, string $body): string
    {
        return "<svg viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\" width=\"{$width}\" height=\"{$height}\" aria-hidden=\"true\">{$body}</svg>";
    }
}
