<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use InvalidArgumentException;

/**
 * Một câu hỏi, dựng lại được hoàn toàn từ mã của nó (document/11-goc-cua-con.md mục 4):
 * "add:7:5", "sub:12:5", "mul:5:4", "div:20:5", "cmp:312:321", "clock:3:30", "word:2:add:7:5", "tv:l_n:12", "en:en_con_vat:hinh:3", "m:doi:0:1:3" (MathTopics).
 */
final readonly class Question
{
    private const array SIGNS = ['add' => '+', 'sub' => '−', 'mul' => '×', 'div' => ':'];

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
        public ?string $ask = null,
        public ?string $figure = null,
    ) {}

    /**
     * @param  int  $seed  Đổi các lựa chọn sai của câu Tiếng Anh theo từng lần hỏi; không đổi đề và đáp án
     *
     * @throws InvalidArgumentException khi mã không hợp lệ
     */
    public static function fromKey(string $key, int $seed = 0): self
    {
        $parts = explode(':', $key);

        return match ($parts[0]) {
            'add', 'sub', 'mul', 'div' => self::calculation($key, $parts[0], self::numbers($key, array_slice($parts, 1))),
            'cmp' => self::comparison($key, self::numbers($key, array_slice($parts, 1))),
            'clock' => self::clock($key, self::numbers($key, array_slice($parts, 1))),
            'word' => self::story($key, $parts),
            'tv' => self::vietnamese($key, $parts),
            'en' => self::english($key, $parts, $seed),
            'm' => self::topic($key, $parts),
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
     * @return array{kind: string, prompt: string, choices: list<string>, story: string|null, clock: string|null, ask: string|null, figure: string|null}
     */
    public function toPublicArray(): array
    {
        return ['kind' => $this->kind, 'prompt' => $this->prompt, 'choices' => $this->choices, 'story' => $this->story, 'clock' => $this->clock, 'ask' => $this->ask, 'figure' => $this->figure];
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
     * Chỗ trống ở cuối câu thì bỏ dấu chấm câu, để không thành bốn dấu chấm.
     */
    private static function blank(string $prompt): string
    {
        return str_replace('….', '…', $prompt);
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

        return new self($key, 'choice', self::blank($item['prompt']), $item['answer'], VietnameseBank::HINTS[$skill], $item['solution'], $item['choices'], ask: $item['ask']);
    }

    /**
     * @param  list<string>  $parts
     */
    private static function english(string $key, array $parts, int $seed): self
    {
        $item = count($parts) === 4 && ctype_digit($parts[3]) ? EnglishBank::find($parts[1], $parts[2], (int) $parts[3], $seed) : null;

        if ($item === null) {
            throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");
        }

        return new self($key, 'choice', self::blank($item['prompt']), $item['answer'], $item['hint'], $item['solution'], $item['choices'], ask: $item['ask']);
    }

    /**
     * @param  list<string>  $parts
     */
    private static function topic(string $key, array $parts): self
    {
        $item = MathTopics::find(array_slice($parts, 1)) ?? throw new InvalidArgumentException("Mã câu hỏi không hợp lệ: {$key}");

        return new self($key, $item['kind'], self::blank($item['prompt']), $item['answer'], $item['hint'], $item['solution'], $item['choices'], ask: $item['ask'], figure: $item['figure']);
    }

    /**
     * @param  list<string>  $parts
     */
    private static function story(string $key, array $parts): self
    {
        $operation = $parts[2] ?? '';
        $template = ctype_digit($parts[1] ?? '') ? (WordProblems::TEMPLATES[$operation][(int) $parts[1]] ?? null) : null;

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
