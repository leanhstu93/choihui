<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use InvalidArgumentException;

/**
 * Một câu hỏi, dựng lại được hoàn toàn từ mã của nó (document/11-goc-cua-con.md mục 4):
 * "add:7:5", "sub:12:5", "mul:5:4", "div:20:5", "cmp:312:321", "clock:3:30", "word:2:add:7:5", "tv:l_n:12", "en:en_con_vat:hinh:3".
 */
final readonly class Question
{
    private const array SIGNS = ['add' => '+', 'sub' => '−', 'mul' => '×', 'div' => ':'];

    /**
     * Mẫu câu có lời văn, {a} và {b} là hai số của phép tính.
     */
    public const array STORIES = [
        'add' => [
            'Mai có {a} cái kẹo, mẹ cho thêm {b} cái. Hỏi Mai có tất cả bao nhiêu cái kẹo?',
            'Trên sân có {a} con gà và {b} con vịt. Hỏi trên sân có tất cả bao nhiêu con?',
            'Buổi sáng lớp em hái {a} quả cam, buổi chiều hái {b} quả. Hỏi cả ngày hái được bao nhiêu quả cam?',
            'Nam có {a} viên bi, Việt có nhiều hơn Nam {b} viên. Hỏi Việt có bao nhiêu viên bi?',
        ],
        'sub' => [
            'Lan có {a} cái nhãn vở, Lan cho bạn {b} cái. Hỏi Lan còn lại bao nhiêu cái nhãn vở?',
            'Trong rổ có {a} quả trứng, bà lấy ra {b} quả. Hỏi trong rổ còn bao nhiêu quả trứng?',
            'Anh gấp được {a} con hạc, em gấp được ít hơn anh {b} con. Hỏi em gấp được bao nhiêu con hạc?',
            'Quyển truyện có {a} trang, Minh đã đọc {b} trang. Hỏi Minh còn phải đọc bao nhiêu trang?',
        ],
        'mul' => [
            'Mỗi đĩa có {a} quả cam. Hỏi {b} đĩa như thế có bao nhiêu quả cam?',
            'Mỗi bạn có {a} bông hoa. Hỏi {b} bạn có tất cả bao nhiêu bông hoa?',
            'Mỗi hộp có {a} cái bánh. Hỏi {b} hộp như thế có bao nhiêu cái bánh?',
        ],
        'div' => [
            'Có {a} cái kẹo chia đều cho {b} bạn. Hỏi mỗi bạn được mấy cái kẹo?',
            'Có {a} bông hoa cắm vào các lọ, mỗi lọ {b} bông. Hỏi cắm được mấy lọ hoa?',
            'Có {a} quyển vở xếp đều vào {b} chồng. Hỏi mỗi chồng có mấy quyển vở?',
        ],
    ];

    /**
     * @param  'number'|'sign'|'clock'|'choice'  $kind  Kiểu trả lời: gõ số, chọn dấu, chọn giờ, chọn từ
     * @param  list<string>  $choices
     */
    private function __construct(
        public string $key,
        public string $kind,
        public string $prompt,
        public string $answer,
        public string $hint,
        public string $solution,
        public array $choices = [],
        public ?string $story = null,
        public ?string $clock = null,
        public ?string $dots = null,
    ) {}

    /**
     * @throws InvalidArgumentException khi mã không hợp lệ
     */
    public static function fromKey(string $key): self
    {
        $parts = explode(':', $key);

        return match ($parts[0]) {
            'add', 'sub', 'mul', 'div' => self::calculation($key, $parts[0], self::numbers($key, array_slice($parts, 1))),
            'cmp' => self::comparison($key, self::numbers($key, array_slice($parts, 1))),
            'clock' => self::clock($key, self::numbers($key, array_slice($parts, 1))),
            'word' => self::story($key, $parts),
            'tv' => self::vietnamese($key, $parts),
            'en' => self::english($key, $parts),
            default => throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}"),
        };
    }

    public function isCorrect(string $answer): bool
    {
        $answer = trim($answer);

        return $this->kind === 'number' && ctype_digit($answer)
            ? (int) $answer === (int) $this->answer
            : $answer === $this->answer;
    }

    /**
     * Phần được gửi xuống trình duyệt: không có đáp án, gợi ý hay lời giải (K15).
     *
     * @return array{kind: string, prompt: string, choices: list<string>, story: string|null, clock: string|null}
     */
    public function toPublicArray(): array
    {
        return ['kind' => $this->kind, 'prompt' => $this->prompt, 'choices' => $this->choices, 'story' => $this->story, 'clock' => $this->clock];
    }

    public static function clockLabel(int $hour, int $minute): string
    {
        return $minute === 0 ? "{$hour} giờ" : "{$hour} giờ {$minute} phút";
    }

    /**
     * @param  list<string>  $parts
     * @return array{int, int}
     */
    private static function numbers(string $key, array $parts): array
    {
        if (count($parts) !== 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1]) || (int) $parts[0] > 1000 || (int) $parts[1] > 1000) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        return [(int) $parts[0], (int) $parts[1]];
    }

    /**
     * @param  array{int, int}  $numbers
     */
    private static function calculation(string $key, string $operation, array $numbers): self
    {
        [$a, $b] = $numbers;

        if (($operation === 'sub' && $b > $a) || ($operation === 'div' && ($b === 0 || $a % $b !== 0))) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        $result = match ($operation) {
            'add' => $a + $b,
            'sub' => $a - $b,
            'mul' => $a * $b,
            default => intdiv($a, $b),
        };
        $prompt = "{$a} ".self::SIGNS[$operation]." {$b}";
        $dots = match (true) {
            $operation === 'add' && $result <= 20 => "{$a},{$b}",
            $operation === 'mul' && $result <= 50 && $b > 0 => implode(',', array_fill(0, $b, $a)),
            default => null,
        };

        return new self($key, 'number', $prompt, (string) $result, self::calculationHint($operation, $a, $b), "{$prompt} = {$result}", dots: $dots);
    }

    private static function calculationHint(string $operation, int $a, int $b): string
    {
        $onesA = $a % 10;
        $onesB = $b % 10;

        if ($operation === 'mul') {
            return "{$a} × {$b} nghĩa là {$a} được lấy {$b} lần. Con đếm thêm {$a} nhé.";
        }

        if ($operation === 'div') {
            return "Con nhẩm bảng nhân: {$b} nhân mấy bằng {$a}?";
        }

        if ($operation === 'add') {
            if ($a < 10 && $b < 10 && $a + $b > 10) {
                [$big, $small] = $a >= $b ? [$a, $b] : [$b, $a];
                $need = 10 - $big;

                return "{$big} thêm {$need} là 10. Con tách {$small} thành {$need} và ".($small - $need).' nhé.';
            }

            return $onesA + $onesB >= 10
                ? "Cộng hàng đơn vị trước: {$onesA} + {$onesB} = ".($onesA + $onesB).'. Viết '.(($onesA + $onesB) % 10).', nhớ 1 sang hàng chục.'
                : 'Con cộng hàng đơn vị trước, rồi hàng chục, rồi hàng trăm. Đủ 10 thì nhớ 1.';
        }

        if ($a > 10 && $a < 20 && $b < 10 && $b > $onesA) {
            return "{$a} bớt {$onesA} còn 10. Rồi con bớt tiếp ".($b - $onesA).' nữa.';
        }

        return $onesA < $onesB
            ? "Hàng đơn vị: {$onesA} không trừ được {$onesB}, lấy 1{$onesA} − {$onesB} = ".(10 + $onesA - $onesB).'. Nhớ 1 sang hàng chục.'
            : 'Con trừ hàng đơn vị trước, rồi hàng chục, rồi hàng trăm. Không trừ được thì mượn 1.';
    }

    /**
     * @param  array{int, int}  $numbers
     */
    private static function comparison(string $key, array $numbers): self
    {
        [$a, $b] = $numbers;
        $sign = ['<', '=', '>'][($a <=> $b) + 1];

        return new self($key, 'sign', "{$a} … {$b}", $sign, 'Con so hàng trăm trước. Bằng nhau thì so hàng chục, rồi hàng đơn vị.', "{$a} {$sign} {$b}", ['<', '=', '>']);
    }

    /**
     * @param  array{int, int}  $numbers
     */
    private static function clock(string $key, array $numbers): self
    {
        [$hour, $minute] = $numbers;

        if ($hour < 1 || $hour > 12 || ! in_array($minute, [0, 15, 30], true)) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        $nextHour = $hour % 12 + 1;
        $otherMinute = $minute === 30 ? 15 : 30;
        $times = [[$hour, $minute], [$nextHour, $minute], [$hour, $otherMinute], [$nextHour, $otherMinute]];
        sort($times);
        $label = self::clockLabel($hour, $minute);

        return new self(
            $key, 'clock', 'Đồng hồ chỉ mấy giờ?', $label,
            'Kim ngắn chỉ giờ, kim dài chỉ phút. Kim dài chỉ số 12 là giờ đúng, số 3 là 15 phút, số 6 là 30 phút.',
            "Đồng hồ chỉ {$label}",
            array_map(fn (array $time): string => self::clockLabel($time[0], $time[1]), $times),
            clock: "{$hour}:{$minute}",
        );
    }

    /**
     * @param  list<string>  $parts
     */
    private static function vietnamese(string $key, array $parts): self
    {
        $skill = $parts[1] ?? '';
        $item = count($parts) === 3 && ctype_digit($parts[2]) ? VietnameseBank::find($skill, (int) $parts[2]) : null;

        if ($item === null) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        return new self($key, 'choice', $item['prompt'], $item['answer'], VietnameseBank::HINTS[$skill], $item['solution'], $item['choices']);
    }

    /**
     * @param  list<string>  $parts
     */
    private static function english(string $key, array $parts): self
    {
        $item = count($parts) === 4 && ctype_digit($parts[3]) ? EnglishBank::find($parts[1], $parts[2], (int) $parts[3]) : null;

        if ($item === null) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        return new self($key, 'choice', $item['prompt'], $item['answer'], $item['hint'], $item['solution'], $item['choices']);
    }

    /**
     * @param  list<string>  $parts
     */
    private static function story(string $key, array $parts): self
    {
        $operation = $parts[2] ?? '';
        $template = ctype_digit($parts[1] ?? '') ? (self::STORIES[$operation][(int) $parts[1]] ?? null) : null;

        if ($template === null) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        $numbers = self::numbers($key, array_slice($parts, 3));
        $calculation = self::calculation($key, $operation, $numbers);
        $name = ['add' => 'phép cộng', 'sub' => 'phép trừ', 'mul' => 'phép nhân', 'div' => 'phép chia'][$operation];

        return new self(
            $key, 'number', 'Con hãy đọc kỹ đề rồi tính nhé', $calculation->answer,
            "Bài này dùng {$name}: {$calculation->prompt}. ".$calculation->hint,
            $calculation->solution,
            story: strtr($template, ['{a}' => (string) $numbers[0], '{b}' => (string) $numbers[1]]),
            dots: $calculation->dots,
        );
    }
}
