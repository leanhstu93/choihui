<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidSkill;
use Random\Randomizer;

/**
 * Các dạng toán D9–D15 (document/11-goc-cua-con.md mục 15): số có ba chữ số, dãy số, tìm số còn thiếu, hai phép
 * tính, đo lường, tiền Việt Nam, lịch, hình học.
 *
 * Mã câu bắt đầu bằng "m:", tối đa 40 ký tự, dựng lại được cả câu lẫn hình. Các danh sách có vị trí lưu trong kết
 * quả của con nên CHỈ thêm vào cuối.
 *
 * @phpstan-type Item array{kind: 'number'|'choice', prompt: string, answer: string, hint: string, solution: string, choices: list<string>, figure: string|null, ask: string|null}
 */
final class MathTopics
{
    private const array WEEKDAYS = ['thứ Hai', 'thứ Ba', 'thứ Tư', 'thứ Năm', 'thứ Sáu', 'thứ Bảy', 'Chủ nhật'];

    /** Đơn vị lớn, đơn vị nhỏ, một đơn vị lớn bằng bao nhiêu đơn vị nhỏ. */
    private const array CONVERSIONS = [['dm', 'cm', 10], ['m', 'dm', 10], ['m', 'cm', 100], ['km', 'm', 1000]];

    private const array UNITS = ['kg', 'lít', 'cm', 'dm', 'm'];

    private const array NOTES = [1, 2, 5, 10, 20, 50];

    private const array SHAPES = [
        'tam_giac' => 'hình tam giác', 'vuong' => 'hình vuông', 'chu_nhat' => 'hình chữ nhật', 'tron' => 'hình tròn', 'tu_giac' => 'hình tứ giác',
        'khoi_tru' => 'khối trụ', 'khoi_cau' => 'khối cầu', 'khoi_lap_phuong' => 'khối lập phương', 'khoi_hop' => 'khối hộp chữ nhật',
    ];

    public const array COUNTED = ['t' => 'hình tam giác', 'v' => 'hình vuông', 'n' => 'hình chữ nhật', 'o' => 'hình tròn'];

    /** Ước lượng độ dài, cân nặng: đáp án đúng đứng đầu trong ngoặc. */
    public const array ESTIMATES = [
        'Chiếc bút chì mới dài khoảng 18 [cm|m|km].', 'Bàn học của em cao khoảng 6 [dm|cm|km].', 'Cột cờ trường em cao khoảng 8 [m|cm|km].', 'Quãng đường từ Hà Nội đến Hải Phòng dài khoảng 120 [km|m|dm].',
        'Bạn Nam lớp 2 cân nặng khoảng 25 [kg|lít|cm].', 'Chai nước mắm to đựng 1 [lít|cm|m].', 'Quyển sách Toán dài khoảng 27 [cm|dm|m].', 'Lớp học dài khoảng 8 [m|dm|cm].',
        'Con gà mái cân nặng khoảng 2 [kg|lít|dm].', 'Xô nước đựng khoảng 10 [lít|dm|cm].', 'Cục tẩy dài khoảng 4 [cm|dm|m].', 'Bao gạo cân nặng 50 [kg|cm|lít].',
        'Gang tay của mẹ dài khoảng 2 [dm|m|cm].', 'Cây dừa cao khoảng 9 [m|cm|km].', 'Bình nước uống của lớp đựng 20 [lít|m|cm].', 'Chiếc ghim giấy dài khoảng 3 [cm|dm|m].',
    ];

    /** Mua hàng: {a} là tiền đưa, {b} là tiền hàng, đơn vị nghìn đồng. */
    private const array CHANGE = [
        'Mẹ mua rau hết {b} nghìn đồng, mẹ đưa cô bán hàng {a} nghìn đồng. Hỏi cô trả lại mẹ bao nhiêu nghìn đồng?',
        'Hoa có {a} nghìn đồng, Hoa mua quyển truyện {b} nghìn đồng. Hỏi Hoa còn lại bao nhiêu nghìn đồng?',
        'Quả bóng giá {a} nghìn đồng, Tí đã để dành được {b} nghìn đồng. Hỏi Tí cần thêm bao nhiêu nghìn đồng để mua quả bóng?',
        'Bút giá {b} nghìn đồng, hộp màu giá {a} nghìn đồng. Hỏi hộp màu đắt hơn bút bao nhiêu nghìn đồng?',
    ];

    /** Điều cần nhớ về thời gian. @var list<array{string, int}> */
    public const array TIME_FACTS = [
        ['Một tuần lễ có … ngày.', 7], ['Một ngày có … giờ.', 24], ['Một giờ có … phút.', 60], ['Một năm có … tháng.', 12], ['Nửa giờ là … phút.', 30],
        ['Tháng Một có … ngày.', 31], ['Tháng Tư có … ngày.', 30], ['Tháng Năm có … ngày.', 31], ['Tháng Sáu có … ngày.', 30], ['Tháng Mười Hai có … ngày.', 31],
        ['Hai tuần lễ có … ngày.', 14], ['Hai ngày có … giờ.', 48],
    ];

    /** Đồ vật quen thuộc và khối của nó. */
    public const array SOLIDS = [
        'Quả bóng đá có dạng [khối cầu|khối trụ|khối lập phương].', 'Lon nước ngọt có dạng [khối trụ|khối cầu|khối lập phương].', 'Viên bi có dạng [khối cầu|khối trụ|khối hộp chữ nhật].', 'Con xúc xắc có dạng [khối lập phương|khối cầu|khối trụ].',
        'Hộp sữa giấy có dạng [khối hộp chữ nhật|khối cầu|khối trụ].', 'Khúc gỗ tròn dài có dạng [khối trụ|khối cầu|khối lập phương].', 'Viên gạch xây nhà có dạng [khối hộp chữ nhật|khối cầu|khối trụ].', 'Quả địa cầu có dạng [khối cầu|khối trụ|khối hộp chữ nhật].',
        'Khối ru-bích có dạng [khối lập phương|khối trụ|khối cầu].', 'Hộp sữa bột có dạng [khối trụ|khối cầu|khối lập phương].', 'Tủ lạnh có dạng [khối hộp chữ nhật|khối cầu|khối trụ].', 'Quả bóng bàn có dạng [khối cầu|khối lập phương|khối trụ].',
    ];

    /**
     * Mã một câu mới của dạng này.
     *
     * @param  bool  $large  Con đã học cộng trừ trong phạm vi 100
     */
    public static function make(KidSkill $skill, Randomizer $random, bool $large): string
    {
        $pick = fn (int $min, int $max): int => $random->getInt($min, $max);

        return 'm:'.match ($skill) {
            KidSkill::CauTaoSo => match ($pick(0, 3)) {
                0 => 'ghep:'.$pick(1, 9).':'.$pick(0, 9).':'.$pick(0, 9),
                1 => 'doc:'.$pick(101, 999),
                2 => 'hang:'.$pick(0, 2).':'.$pick(101, 999),
                default => 'tong:'.$pick(0, 2).':'.($pick(1, 9) * 100 + $pick(1, 9) * 10 + $pick(1, 9)),
            },
            KidSkill::DaySo => match ($pick(0, 3)) {
                0 => ($pick(0, 1) === 0 ? 'truoc:' : 'sau:').($pick(0, 1) === 0 ? $pick(1, 99) * 10 : $pick(11, 998)),
                1 => self::sequence($random, 'tang'),
                2 => self::sequence($random, 'giam'),
                default => ($pick(0, 1) === 0 ? 'lon:' : 'be:').implode('-', self::closeNumbers($random)),
            },
            KidSkill::TimSo => 'tim:'.$pick(0, 3).':'.implode(':', self::addends($random, $large)),
            KidSkill::HaiPhep => self::twoSteps($random, $large),
            KidSkill::DoLuong => match ($pick(0, 3)) {
                0 => 'doi:'.$pick(0, 1).':'.['0:'.$pick(1, 9), '1:'.$pick(1, 9), '2:'.$pick(1, 5), '3:1'][$pick(0, 3)],
                1 => 'uoc:'.$pick(0, count(self::ESTIMATES) - 1),
                default => 'don:'.$pick(0, 1).':'.$pick(0, count(self::UNITS) - 1).':'.implode(':', self::addends($random, $large)),
            },
            KidSkill::TienViet => $pick(0, 2) === 0
                ? 'thoi:'.$pick(0, count(self::CHANGE) - 1).':'.['20:'.$pick(5, 15), '50:'.$pick(5, 45), '100:'.$pick(5, 95)][$pick(0, 2)]
                : self::notes($random),
            KidSkill::Lich => match ($pick(0, 4)) {
                0, 1 => 'thang:'.$pick(0, 6).':'.$pick(30, 31).':'.$pick(1, 30),
                2 => $pick(0, 1) === 0 ? 'nua:'.$pick(0, 6).':'.$pick(1, 6) : 'tuan:'.$pick(0, 6).':'.$pick(1, 21),
                3 => 'gio:'.$pick(13, 23),
                default => 'nho:'.$pick(0, count(self::TIME_FACTS) - 1),
            },
            default => match ($pick(0, 3)) {
                0 => 'ten:'.array_keys(self::SHAPES)[$pick(0, count(self::SHAPES) - 1)].':'.$pick(0, 2),
                1 => self::countedShapes($random),
                2 => 'gap:'.implode('-', array_map(fn (): int => $pick(2, 9), range(1, $pick(2, 3)))),
                default => 'vat:'.$pick(0, count(self::SOLIDS) - 1),
            },
        };
    }

    /**
     * @param  list<string>  $parts  Các phần của mã, bỏ "m" ở đầu
     * @return Item|null null khi mã không hợp lệ
     */
    public static function find(array $parts): ?array
    {
        $type = array_shift($parts) ?? '';

        if ($type === 'ten') {
            return count($parts) === 2 && isset(self::SHAPES[$parts[0]]) && in_array($parts[1], ['0', '1', '2'], true) ? self::shapeName($parts[0], (int) $parts[1]) : null;
        }

        if ($type === 'dem') {
            return count($parts) === 2 && isset(self::COUNTED[$parts[0]]) && preg_match('/^[tvno]{4,12}$/', $parts[1]) === 1 ? self::shapeCount($parts[0], $parts[1]) : null;
        }

        if (in_array($type, ['lon', 'be', 'tien', 'gap'], true)) {
            $list = count($parts) === 1 && preg_match('/^\d{1,3}(-\d{1,3}){1,3}$/', $parts[0]) === 1 ? array_map(intval(...), explode('-', $parts[0])) : [];

            return match (true) {
                $list === [] => null,
                $type === 'tien' => array_diff($list, self::NOTES) === [] ? self::money($list) : null,
                $type === 'gap' => min($list) > 0 ? self::zigzag($list) : null,
                default => count(array_unique($list)) === 4 ? self::extreme($type, $list) : null,
            };
        }

        foreach ($parts as $part) {
            if (! ctype_digit($part) || strlen($part) > 4) {
                return null;
            }
        }

        $numbers = array_map(intval(...), $parts);
        [$a, $b, $c, $d] = $numbers + [0, 0, 0, 0];

        return match ($type.count($numbers)) {
            'ghep3' => $a >= 1 && max($a, $b, $c) <= 9 ? self::compose($a, $b, $c) : null,
            'doc1' => $a >= 100 && $a <= 999 ? self::number('Viết số: '.VietnameseNumber::read($a), $a, 'Con viết chữ số hàng trăm trước, rồi hàng chục, rồi hàng đơn vị. "linh" nghĩa là hàng chục bằng 0.', VietnameseNumber::read($a)." → {$a}") : null,
            'hang2' => $a <= 2 && $b >= 100 && $b <= 999 ? self::digit($a, $b) : null,
            'tong2' => $a <= 2 && $b >= 111 && $b <= 999 && ! str_contains((string) $b, '0') ? self::expanded($a, $b) : null,
            'truoc1' => $a >= 1 && $a <= 1000 ? self::number("Số liền trước của {$a} là số nào?", $a - 1, 'Số liền trước kém số đó 1 đơn vị.', "{$a} − 1 = ".($a - 1)) : null,
            'sau1' => $a <= 999 ? self::number("Số liền sau của {$a} là số nào?", $a + 1, 'Số liền sau hơn số đó 1 đơn vị.', "{$a} + 1 = ".($a + 1)) : null,
            'tang2' => $b >= 1 && $a + 3 * $b <= 1000 ? self::pattern($a, $b, 1) : null,
            'giam2' => $b >= 1 && $a >= 3 * $b && $a <= 1000 ? self::pattern($a, $b, -1) : null,
            'tim3' => $a <= 3 && $b >= 1 && $c >= 1 && $b + $c <= 100 ? self::missing($a, $b, $c) : null,
            'hai4' => $a <= 2 ? self::twoStepItem($a, $b, $c, $d) : null,
            'doi3' => $a <= 1 && isset(self::CONVERSIONS[$b]) && $c >= 1 && $c * self::CONVERSIONS[$b][2] <= 1000 ? self::conversion($a === 1, $b, $c) : null,
            'uoc1' => self::bank(self::ESTIMATES, $a, 'Con nhớ lại: 1 cm bằng khoảng bề ngang ngón tay út, 1 dm bằng 10 cm, 1 m bằng 100 cm. Cân nặng dùng kg, nước dùng lít.', 'Chọn đơn vị thích hợp'),
            'don4' => $a <= 1 && isset(self::UNITS[$b]) && $c + $d <= 100 ? self::withUnit($a === 1, self::UNITS[$b], $c, $d) : null,
            'thoi3' => isset(self::CHANGE[$a]) && $b >= $c && $b <= 100 ? self::change($a, $b, $c) : null,
            'thang3' => $a <= 6 && in_array($b, [30, 31], true) && $c >= 1 && $c <= $b ? self::calendar($a, $b, $c) : null,
            'nua2' => $a <= 6 && $b >= 1 && $b <= 6 ? self::daysLater($a, $b) : null,
            'tuan2' => $a <= 6 && $b >= 1 && $b <= 21 ? self::nextWeek($a, $b) : null,
            'gio1' => $a >= 13 && $a <= 23 ? self::afternoon($a) : null,
            'nho1' => isset(self::TIME_FACTS[$a]) ? self::number(self::TIME_FACTS[$a][0], self::TIME_FACTS[$a][1], 'Con nhớ lại: một tuần có 7 ngày, một ngày có 24 giờ, một giờ có 60 phút. Xem lịch trên tường để đếm số ngày trong tháng nhé.', str_replace('…', (string) self::TIME_FACTS[$a][1], self::TIME_FACTS[$a][0])) : null,
            'vat1' => self::bank(self::SOLIDS, $a, 'Khối cầu tròn như quả bóng, lăn được mọi phía. Khối trụ như cái lon. Khối lập phương có các mặt đều là hình vuông.', 'Đồ vật này giống khối nào?'),
            default => null,
        };
    }

    /**
     * Hai số cộng lại không quá 20, hoặc không quá 100 khi con đã học.
     *
     * @return array{int, int}
     */
    private static function addends(Randomizer $random, bool $large): array
    {
        if ($large && $random->getInt(0, 2) > 0) {
            $a = $random->getInt(11, 80);

            return [$a, $random->getInt(5, 95 - $a)];
        }

        $a = $random->getInt(2, 12);

        return [$a, $random->getInt(2, min(9, 20 - $a))];
    }

    private static function sequence(Randomizer $random, string $direction): string
    {
        $step = [1, 2, 5, 10, 100][$random->getInt(0, 4)];
        // Dãy cách 5, 10, 100 bắt đầu từ số tròn để giống dãy trong sách.
        $start = match ($step) {
            1, 2 => $random->getInt(1, 200),
            5, 10 => $step * $random->getInt(1, 60),
            default => 100 * $random->getInt(1, 6),
        };

        return "{$direction}:".($direction === 'giam' ? $start + 3 * $step : $start).":{$step}";
    }

    /**
     * @return list<int> Bốn số khác nhau, gần nhau
     */
    private static function closeNumbers(Randomizer $random): array
    {
        [$a, $b, $c] = $random->shuffleArray(range(1, 9));

        return $random->shuffleArray([$a * 100 + $b * 10 + $c, $a * 100 + $c * 10 + $b, $b * 100 + $a * 10 + $c, $b * 100 + $c * 10 + $a]);
    }

    private static function twoSteps(Randomizer $random, bool $large): string
    {
        $limit = $large ? 100 : 20;
        $kind = $random->getInt(0, 2);

        do {
            [$a, $b, $c] = [$random->getInt(2, $limit), $random->getInt(2, $limit), $random->getInt(2, $limit)];
        } while (self::steps($kind, $a, $b, $c, $limit) === null);

        return "hai:{$kind}:{$a}:{$b}:{$c}";
    }

    /**
     * @return array{int, int}|null Kết quả bước một và bước hai; null khi vượt giới hạn
     */
    private static function steps(int $kind, int $a, int $b, int $c, int $limit): ?array
    {
        $first = $kind === 0 || $kind === 1 ? $a + $b : $a - $b;
        $second = $kind === 1 ? $first + $c : ($kind === 0 ? $first - $c : $first + $c);

        return min($first, $second) < 0 || max($a, $first, $second) > $limit ? null : [$first, $second];
    }

    private static function notes(Randomizer $random): string
    {
        do {
            $notes = array_map(fn (): int => self::NOTES[$random->getInt(0, count(self::NOTES) - 1)], range(1, $random->getInt(2, 4)));
        } while (array_sum($notes) > 100);

        // Tờ lớn trước, để cùng một nhóm tờ tiền luôn là một câu.
        rsort($notes);

        return 'tien:'.implode('-', $notes);
    }

    private static function countedShapes(Randomizer $random): string
    {
        $target = array_keys(self::COUNTED)[$random->getInt(0, 3)];
        $count = $random->getInt(2, 6);
        $others = array_values(array_diff(array_keys(self::COUNTED), [$target]));
        $shapes = [...array_fill(0, $count, $target), ...array_map(fn (): string => $others[$random->getInt(0, 2)], range(1, $random->getInt(3, 6)))];

        return "dem:{$target}:".implode('', $random->shuffleArray($shapes));
    }

    /**
     * @return Item
     */
    private static function compose(int $hundreds, int $tens, int $ones): array
    {
        $number = $hundreds * 100 + $tens * 10 + $ones;

        return self::number("Số gồm {$hundreds} trăm, {$tens} chục, {$ones} đơn vị là số nào?", $number, 'Con viết lần lượt chữ số hàng trăm, hàng chục, hàng đơn vị. Hàng nào không có thì viết 0.', "{$hundreds} trăm, {$tens} chục, {$ones} đơn vị là {$number}");
    }

    /**
     * @return Item
     */
    private static function digit(int $place, int $number): array
    {
        $name = ['trăm', 'chục', 'đơn vị'][$place];
        $digit = (int) ((string) $number)[$place];

        return self::number("Trong số {$number}, chữ số hàng {$name} là chữ số nào?", $digit, 'Từ trái sang phải là hàng trăm, hàng chục, hàng đơn vị.', "Số {$number} có chữ số hàng {$name} là {$digit}");
    }

    /**
     * @return Item
     */
    private static function expanded(int $place, int $number): array
    {
        $terms = [intdiv($number, 100) * 100, intdiv($number % 100, 10) * 10, $number % 10];
        $shown = $terms;
        $shown[$place] = '…';

        return self::number("{$number} = ".implode(' + ', $shown), $terms[$place], 'Con tách số thành trăm, chục và đơn vị, rồi xem còn thiếu phần nào.', "{$number} = ".implode(' + ', $terms));
    }

    /**
     * @return Item
     */
    private static function pattern(int $start, int $step, int $sign): array
    {
        $numbers = array_map(fn (int $index): int => $start + $sign * $step * $index, range(0, 3));

        return self::number(implode(', ', array_slice($numbers, 0, 3)).', …', $numbers[3], 'Con xem hai số đứng cạnh nhau hơn kém nhau mấy đơn vị.', implode(', ', $numbers).($sign > 0 ? " (mỗi lần thêm {$step})" : " (mỗi lần bớt {$step})"), 'Số tiếp theo là số nào?');
    }

    /**
     * @param  list<int>  $numbers
     * @return Item
     */
    private static function extreme(string $type, array $numbers): array
    {
        $answer = $type === 'lon' ? max($numbers) : min($numbers);
        $label = $type === 'lon' ? 'lớn nhất' : 'bé nhất';

        return self::choice("Số nào {$label}?", (string) $answer, array_map(strval(...), $numbers), 'Con so chữ số hàng trăm trước. Bằng nhau thì so hàng chục, rồi hàng đơn vị.', "Số {$label} là {$answer}");
    }

    /**
     * @return Item
     */
    private static function missing(int $kind, int $a, int $b): array
    {
        $sum = $a + $b;

        return match ($kind) {
            0 => self::number("… + {$b} = {$sum}", $a, "Muốn tìm số hạng, con lấy tổng trừ số hạng kia: {$sum} − {$b}.", "{$a} + {$b} = {$sum}", 'Tìm số còn thiếu'),
            1 => self::number("{$a} + … = {$sum}", $b, "Muốn tìm số hạng, con lấy tổng trừ số hạng kia: {$sum} − {$a}.", "{$a} + {$b} = {$sum}", 'Tìm số còn thiếu'),
            2 => self::number("… − {$b} = {$a}", $sum, "Muốn tìm số bị trừ, con lấy hiệu cộng số trừ: {$a} + {$b}.", "{$sum} − {$b} = {$a}", 'Tìm số còn thiếu'),
            default => self::number("{$sum} − … = {$a}", $b, "Muốn tìm số trừ, con lấy số bị trừ trừ hiệu: {$sum} − {$a}.", "{$sum} − {$b} = {$a}", 'Tìm số còn thiếu'),
        };
    }

    /**
     * @return Item|null
     */
    private static function twoStepItem(int $kind, int $a, int $b, int $c): ?array
    {
        $steps = self::steps($kind, $a, $b, $c, 100);

        if ($steps === null) {
            return null;
        }

        [$one, $two] = [['+', '−'], ['+', '+'], ['−', '+']][$kind];
        $prompt = "{$a} {$one} {$b} {$two} {$c}";

        return self::number($prompt, $steps[1], "Con tính từ trái sang phải: {$a} {$one} {$b} = {$steps[0]}. Rồi lấy {$steps[0]} {$two} {$c}.", "{$prompt} = {$steps[0]} {$two} {$c} = {$steps[1]}");
    }

    /**
     * @return Item
     */
    private static function conversion(bool $reverse, int $index, int $amount): array
    {
        [$big, $small, $rate] = self::CONVERSIONS[$index];
        $total = $amount * $rate;

        return $reverse
            ? self::number("{$total} {$small} = … {$big}", $amount, "Con nhớ: 1 {$big} = {$rate} {$small}.", "{$total} {$small} = {$amount} {$big}")
            : self::number("{$amount} {$big} = … {$small}", $total, "Con nhớ: 1 {$big} = {$rate} {$small}.", "{$amount} {$big} = {$total} {$small}");
    }

    /**
     * @return Item
     */
    private static function withUnit(bool $subtract, string $unit, int $a, int $b): array
    {
        [$first, $sign, $result] = $subtract ? [$a + $b, '−', $a] : [$a, '+', $a + $b];
        $left = "{$first} {$unit} {$sign} {$b} {$unit}";

        return self::number("{$left} = … {$unit}", $result, "Con tính {$first} {$sign} {$b} như bình thường, đơn vị vẫn là {$unit}.", "{$left} = {$result} {$unit}");
    }

    /**
     * @param  list<int>  $notes
     * @return Item
     */
    private static function money(array $notes): array
    {
        $sum = array_sum($notes);

        return self::number('Có tất cả bao nhiêu nghìn đồng?', $sum, 'Con cộng từ tờ lớn nhất trước, rồi thêm dần các tờ nhỏ.', implode(' + ', $notes)." = {$sum} (nghìn đồng)", figure: MathFigure::money($notes));
    }

    /**
     * @return Item
     */
    private static function change(int $index, int $a, int $b): array
    {
        $rest = $a - $b;

        return self::number(strtr(self::CHANGE[$index], ['{a}' => (string) $a, '{b}' => (string) $b]), $rest, "Bài này dùng phép trừ: {$a} − {$b}.", "{$a} − {$b} = {$rest} (nghìn đồng)");
    }

    /**
     * @return Item
     */
    private static function calendar(int $offset, int $days, int $day): array
    {
        $weekday = ($offset + $day - 1) % 7;

        return self::choice("Ngày {$day} là thứ mấy?", self::WEEKDAYS[$weekday], self::weekdaysNear($weekday), "Con tìm số {$day} trên tờ lịch, rồi nhìn thẳng lên hàng trên cùng.", "Ngày {$day} là ".self::WEEKDAYS[$weekday], MathFigure::month($offset, $days));
    }

    /**
     * @return Item
     */
    private static function daysLater(int $weekday, int $days): array
    {
        $later = ($weekday + $days) % 7;

        return self::choice('Hôm nay là '.self::WEEKDAYS[$weekday].". {$days} ngày nữa là thứ mấy?", self::WEEKDAYS[$later], self::weekdaysNear($later), 'Con đếm tiếp từng ngày, bắt đầu từ ngày mai. Sau Chủ nhật là thứ Hai.', "{$days} ngày sau ".self::WEEKDAYS[$weekday].' là '.self::WEEKDAYS[$later]);
    }

    /**
     * @return Item
     */
    private static function nextWeek(int $weekday, int $day): array
    {
        $name = self::WEEKDAYS[$weekday];
        $next = $day + 7;

        return self::number("Nếu {$name} tuần này là ngày {$day} thì {$name} tuần sau là ngày bao nhiêu?", $next, 'Một tuần có 7 ngày, con lấy số ngày cộng thêm 7.', "{$day} + 7 = {$next}");
    }

    /**
     * @return Item
     */
    private static function afternoon(int $hour): array
    {
        $part = match (true) {
            $hour <= 18 => 'chiều',
            $hour <= 21 => 'tối',
            default => 'đêm',
        };
        $short = $hour - 12;

        return self::number("{$hour} giờ còn gọi là … giờ {$part}.", $short, 'Sau 12 giờ trưa, con lấy số giờ trừ đi 12.', "{$hour} giờ là {$short} giờ {$part}");
    }

    /**
     * @return Item
     */
    private static function shapeName(string $shape, int $variant): array
    {
        $isSolid = str_starts_with($shape, 'khoi_');
        // Hình vuông, hình chữ nhật cũng là tứ giác nên không đưa "hình tứ giác" làm lựa chọn sai của chúng.
        $choices = match (true) {
            $isSolid => ['khoi_tru', 'khoi_cau', 'khoi_lap_phuong', 'khoi_hop'],
            $shape === 'tu_giac' => ['tu_giac', 'tam_giac', 'vuong', 'tron'],
            default => ['tam_giac', 'vuong', 'chu_nhat', 'tron'],
        };
        $name = self::SHAPES[$shape];

        return self::choice($isSolid ? 'Đây là khối gì?' : 'Đây là hình gì?', $name, array_map(fn (string $key): string => self::SHAPES[$key], $choices), $isSolid ? 'Con xem các mặt của khối: mặt tròn hay mặt vuông, có lăn được không?' : 'Con đếm xem hình có mấy cạnh, các cạnh dài bằng nhau không.', "Đây là {$name}", MathFigure::shape($shape, $variant));
    }

    /**
     * @return Item
     */
    private static function shapeCount(string $target, string $shapes): array
    {
        $count = substr_count($shapes, $target);
        $name = self::COUNTED[$target];

        return self::number("Có mấy {$name}?", $count, 'Con đếm lần lượt từng hàng, từ trái sang phải để không bỏ sót.', "Có {$count} {$name}", figure: MathFigure::shapes($shapes));
    }

    /**
     * @param  list<int>  $lengths
     * @return Item
     */
    private static function zigzag(array $lengths): array
    {
        $sum = array_sum($lengths);

        return self::number('Đường gấp khúc dài bao nhiêu cm?', $sum, 'Con cộng độ dài tất cả các đoạn lại.', implode(' + ', $lengths)." = {$sum} (cm)", figure: MathFigure::zigzag($lengths));
    }

    /**
     * @param  list<string>  $bank
     * @return Item|null
     */
    private static function bank(array $bank, int $index, string $hint, string $ask): ?array
    {
        if (preg_match('/^(.*)\[([^\]]+)\](.*)$/u', $bank[$index] ?? '', $parts) !== 1) {
            return null;
        }

        $choices = explode('|', $parts[2]);

        return self::choice($parts[1].'…'.$parts[3], $choices[0], $choices, $hint, $parts[1].$choices[0].$parts[3], ask: $ask);
    }

    /**
     * @return list<string> Bốn thứ liền nhau có chứa thứ này
     */
    private static function weekdaysNear(int $weekday): array
    {
        $start = max(0, min(3, $weekday - 1));

        return array_slice(self::WEEKDAYS, $start, 4);
    }

    /**
     * @return Item
     */
    private static function number(string $prompt, int $answer, string $hint, string $solution, ?string $ask = null, ?string $figure = null): array
    {
        return ['kind' => 'number', 'prompt' => $prompt, 'answer' => (string) $answer, 'hint' => $hint, 'solution' => $solution, 'choices' => [], 'figure' => $figure, 'ask' => $ask];
    }

    /**
     * @param  list<string>  $choices
     * @return Item
     */
    private static function choice(string $prompt, string $answer, array $choices, string $hint, string $solution, ?string $figure = null, ?string $ask = null): array
    {
        // Thứ trong tuần giữ thứ tự lịch, các lựa chọn khác xếp theo chữ cái để vị trí không lộ đáp án.
        if (! in_array($answer, self::WEEKDAYS, true)) {
            sort($choices, SORT_STRING);
        }

        return ['kind' => 'choice', 'prompt' => $prompt, 'answer' => $answer, 'hint' => $hint, 'solution' => $solution, 'choices' => $choices, 'figure' => $figure, 'ask' => $ask];
    }
}
