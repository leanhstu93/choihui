<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidTestType;
use InvalidArgumentException;
use Random\Randomizer;

/**
 * Một câu trong đề bố mẹ nhập (document/11-goc-cua-con.md mục 13 và 14). Đáp án lưu bằng nội dung chứ không bằng
 * vị trí, vì mỗi lần làm các lựa chọn được xáo lại. Đáp án rỗng là chưa chọn: câu chưa đưa cho con.
 *
 * Theo dạng câu thì:
 *  - chọn đáp án: options là các lựa chọn, answer là một trong số đó
 *  - gõ: answer là đáp án, accept là những cách viết khác cũng đúng
 *  - xếp chữ, xếp câu: options là các thẻ, answer là từ hoặc câu hoàn chỉnh
 *  - nối, điền từ: lefts là cột trái (hoặc câu có ___), options là cột phải kể cả thẻ thừa, answer là thẻ đúng của
 *    từng dòng bên trái, cách nhau bằng dấu xuống dòng
 *
 * @phpstan-type Row array{id: string, type: string, prompt: string, picture: string|null, listen: bool, options: list<string>, answer: string, explain: string|null, tag: string|null, accept?: list<string>, lefts?: list<string>}
 */
final readonly class TestQuestion
{
    public const array TRUE_FALSE = ['Đúng', 'Sai'];

    public const int MAX_OPTIONS = 4;

    public const int MAX_PAIRS = 6;

    public const int MAX_CARDS = 10;

    public const int MAX_LETTERS = 14;

    public const int MAX_WORDS = 14;

    public const int MAX_ANSWER = 1500;

    /**
     * @param  list<string>  $options
     * @param  list<string>  $accept
     * @param  list<string>  $lefts
     */
    private function __construct(
        public string $id,
        public KidTestType $type,
        public string $prompt,
        public ?string $picture,
        public bool $listen,
        public array $options,
        public string $answer,
        public ?string $explain,
        public ?string $tag,
        public array $accept = [],
        public array $lefts = [],
    ) {}

    /**
     * @param  array<mixed>  $row
     *
     * @throws InvalidArgumentException với lời giải thích cho bố mẹ
     */
    public static function fromArray(array $row): self
    {
        $type = KidTestType::tryFrom(self::text($row, 'type', 20)) ?? throw new InvalidArgumentException('Dạng câu không hợp lệ.');
        $prompt = self::text($row, 'prompt', 1000);
        $picture = self::text($row, 'picture', 16);
        $answer = self::text($row, 'answer', self::MAX_ANSWER);
        $listen = ($row['listen'] ?? false) === true;
        $accept = $type === KidTestType::GoTu || $type === KidTestType::XepCau ? self::texts($row['accept'] ?? [], 200) : [];
        $lefts = $type->isMatching() ? self::lefts($row['lefts'] ?? [], $type) : [];

        if ($type->needsPicture() && $picture === '') {
            throw new InvalidArgumentException('Dạng này cần một hình.');
        }

        if (! $type->isChoice() && $answer === '') {
            throw new InvalidArgumentException('Bạn chưa nhập đáp án.');
        }

        if ($prompt === '') {
            $prompt = match (true) {
                // Chính tả: để trống câu hỏi thì máy đọc luôn từ cần viết.
                $listen && ($type === KidTestType::GoTu || $type->isOrdering()) => (string) preg_replace('/\s*\/\s*/u', ' ', $answer),
                $type === KidTestType::GoTu && $picture === '' => throw new InvalidArgumentException('Bạn nhập câu hỏi, hoặc chọn một hình.'),
                default => $type->defaultPrompt() ?? throw new InvalidArgumentException('Bạn chưa nhập câu hỏi.'),
            };
        }

        [$options, $answer] = match (true) {
            $type->isTrueFalse() => [self::TRUE_FALSE, $answer],
            $type === KidTestType::GoTu => [[], $answer],
            $type === KidTestType::XepChu => self::letters($row['options'] ?? [], $answer),
            $type === KidTestType::XepCau => self::words($row['options'] ?? [], $answer),
            default => [self::options($row['options'] ?? [], $type->isMatching() ? self::MAX_CARDS : self::MAX_OPTIONS), $answer],
        };

        if ($type->isChoice() && $answer !== '' && ! in_array($answer, $options, true)) {
            throw new InvalidArgumentException('Đáp án đúng phải là một trong các lựa chọn.');
        }

        if ($type->isMatching() && ! self::fits($answer, $lefts, $options)) {
            throw new InvalidArgumentException('Mỗi dòng cần một đáp án.');
        }

        $id = self::text($row, 'id', 26);

        return new self(
            id: $id === '' ? bin2hex(random_bytes(6)) : $id,
            type: $type,
            prompt: $prompt,
            picture: $picture === '' ? null : $picture,
            listen: $listen,
            options: $options,
            answer: $answer,
            explain: self::text($row, 'explain', 300) ?: null,
            tag: self::text($row, 'tag', 40) ?: null,
            accept: $accept,
            lefts: $lefts,
        );
    }

    public function isReady(): bool
    {
        return $this->answer !== '';
    }

    /**
     * Xáo thứ tự để con không học thuộc vị trí. Đúng / Sai giữ nguyên; điền từ giữ thứ tự câu vì có thể là một đoạn văn.
     */
    public function shuffled(Randomizer $random): self
    {
        if ($this->type->isTrueFalse() || $this->type === KidTestType::GoTu) {
            return $this;
        }

        $options = $random->shuffleArray($this->options);

        // Thẻ chữ xáo xong mà vẫn đúng thứ tự thì thành cho sẵn đáp án.
        for ($try = 0; $this->type->isOrdering() && $try < 10 && $options === $this->options; $try++) {
            $options = $random->shuffleArray($this->options);
        }

        $lefts = $this->lefts;
        $answer = $this->answer;

        if ($this->type === KidTestType::Noi) {
            $rights = explode("\n", $answer);
            $order = $random->shuffleArray(array_keys($lefts));
            $lefts = array_map(fn (int $index): string => $this->lefts[$index], $order);
            $answer = implode("\n", array_map(fn (int $index): string => $rights[$index], $order));
        }

        return new self($this->id, $this->type, $this->prompt, $this->picture, $this->listen, $options, $answer, $this->explain, $this->tag, $this->accept, $lefts);
    }

    /**
     * Câu trả lời gửi lên có đủ để chấm không; chưa đủ thì con được làm tiếp chứ không tính sai.
     */
    public function canGrade(string $given): bool
    {
        return match (true) {
            $this->type->isMatching() => self::fits($given, $this->lefts, $this->options),
            $this->type->isChoice() => in_array($given, $this->options, true),
            default => trim($given) !== '',
        };
    }

    /**
     * Phần điểm của câu, từ 0 đến 1. Nối và điền từ tính theo từng cặp.
     */
    public function score(string $given): float
    {
        if ($this->type->isMatching()) {
            $rights = explode("\n", $this->answer);

            return count(array_filter(explode("\n", $given), fn (string $card, int $index): bool => $card === ($rights[$index] ?? null), ARRAY_FILTER_USE_BOTH)) / count($rights);
        }

        if ($this->type->isChoice()) {
            return $given === $this->answer ? 1.0 : 0.0;
        }

        foreach ([$this->answer, ...$this->accept] as $answer) {
            if (TypedAnswer::matches($given, $answer)) {
                return 1.0;
            }
        }

        return 0.0;
    }

    public function isCorrect(string $given): bool
    {
        return $this->score($given) >= 1.0;
    }

    /**
     * Viết một câu trả lời cho người đọc, ví dụ "🐱 → kitten; 🪁 → kite".
     */
    public function describe(string $given): string
    {
        if (! $this->type->isMatching()) {
            return $given;
        }

        return implode('; ', array_map(
            fn (string $left, string $right): string => $this->type === KidTestType::DienTu ? (string) preg_replace('/_{2,}/', $right, $left, 1) : "{$left} → {$right}",
            $this->lefts, array_pad(array_slice(explode("\n", $given), 0, count($this->lefts)), count($this->lefts), '?'),
        ));
    }

    /**
     * Dấu câu cuối của câu cần xếp, cho con thấy sẵn: "?" gợi ý đó là câu hỏi.
     */
    public function ending(): string
    {
        return $this->type === KidTestType::XepCau && preg_match('/[.?!]+$/', $this->answer, $match) === 1 ? $match[0] : '';
    }

    /**
     * Phần gửi xuống trình duyệt: không có đáp án, cũng không có những cách viết được chấp nhận.
     *
     * @return array{kind: string, prompt: string, picture: string|null, listen: bool, options: list<string>, lefts: list<string>, ending: string, numeric: bool}
     */
    public function forKid(): array
    {
        return [
            'kind' => match (true) {
                $this->type->isChoice() => 'choice',
                $this->type === KidTestType::GoTu => 'type',
                $this->type === KidTestType::XepChu => 'letters',
                $this->type === KidTestType::XepCau => 'words',
                $this->type === KidTestType::DienTu => 'blanks',
                default => 'match',
            },
            'prompt' => $this->prompt,
            'picture' => $this->picture,
            'listen' => $this->listen,
            'options' => $this->options,
            'lefts' => $this->lefts,
            'ending' => $this->ending(),
            'numeric' => $this->type === KidTestType::GoTu && ctype_digit($this->answer),
        ];
    }

    /**
     * @return Row
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'type' => $this->type->value, 'prompt' => $this->prompt, 'picture' => $this->picture, 'listen' => $this->listen,
            'options' => $this->options, 'answer' => $this->answer, 'explain' => $this->explain, 'tag' => $this->tag,
        ] + ($this->accept === [] ? [] : ['accept' => $this->accept]) + ($this->lefts === [] ? [] : ['lefts' => $this->lefts]);
    }

    /**
     * @return list<string>
     */
    private static function options(mixed $raw, int $max): array
    {
        $options = self::texts($raw, 200);

        return match (true) {
            count($options) < 2 => throw new InvalidArgumentException('Cần ít nhất 2 lựa chọn.'),
            count($options) > $max => throw new InvalidArgumentException("Tối đa {$max} lựa chọn."),
            count($options) !== count(array_unique($options)) => throw new InvalidArgumentException('Có hai lựa chọn giống nhau.'),
            default => $options,
        };
    }

    /**
     * @return list<string>
     */
    private static function lefts(mixed $raw, KidTestType $type): array
    {
        $lefts = self::texts($raw, 200);

        if ($type === KidTestType::DienTu) {
            $lefts = array_map(fn (string $left): string => (string) preg_replace('/_{2,}|\.{3,}|…+/u', '___', $left), $lefts);
        }

        return match (true) {
            count($lefts) < 2 => throw new InvalidArgumentException('Cần ít nhất 2 dòng.'),
            count($lefts) > self::MAX_PAIRS => throw new InvalidArgumentException('Tối đa '.self::MAX_PAIRS.' dòng.'),
            $type === KidTestType::DienTu && array_filter($lefts, fn (string $left): bool => substr_count($left, '___') !== 1) !== [] => throw new InvalidArgumentException('Mỗi câu cần đúng một chỗ trống, gõ là ___'),
            default => $lefts,
        };
    }

    /**
     * @return array{list<string>, string}
     */
    private static function letters(mixed $raw, string $answer): array
    {
        $letters = mb_str_split($answer);

        return match (true) {
            preg_match('/\s/u', $answer) === 1 => throw new InvalidArgumentException('Xếp chữ cái chỉ dùng cho một từ. Nhiều từ thì chọn Sắp xếp câu.'),
            count($letters) < 2, count($letters) > self::MAX_LETTERS => throw new InvalidArgumentException('Từ cần có từ 2 đến '.self::MAX_LETTERS.' chữ cái.'),
            count(array_unique($letters)) < 2 => throw new InvalidArgumentException('Từ này không xáo được.'),
            default => [self::cards($raw, $letters), $answer],
        };
    }

    /**
     * Bố mẹ viết câu đúng; dấu / chia thẻ theo cụm ("May / I / go out?"), không có thì mỗi từ một thẻ.
     *
     * @return array{list<string>, string}
     */
    private static function words(mixed $raw, string $answer): array
    {
        $separator = str_contains($answer, '/') ? '/\s*\/\s*/u' : '/\s+/u';
        $body = trim((string) preg_replace('/[\s\/]*[.?!]+$/u', '', $answer));
        preg_match('/[.?!]+$/u', $answer, $ending);
        $words = preg_split($separator, $body, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $answer = implode(' ', $words).($ending[0] ?? '');

        return match (true) {
            count($words) < 2, count($words) > self::MAX_WORDS => throw new InvalidArgumentException('Câu cần có từ 2 đến '.self::MAX_WORDS.' thẻ. Câu dài thì chia cụm bằng dấu /'),
            count(array_unique($words)) < 2 => throw new InvalidArgumentException('Câu này không xáo được.'),
            default => [self::cards($raw, $words), $answer],
        };
    }

    /**
     * Giữ các thẻ đã lưu (có thể đã xáo, hoặc chia theo cụm) nếu chúng vẫn ghép được thành đáp án.
     *
     * @param  list<string>  $fresh
     * @return list<string>
     */
    private static function cards(mixed $raw, array $fresh): array
    {
        $saved = self::texts($raw, 200);
        $pieces = function (array $cards): array {
            $pieces = explode(' ', implode(' ', $cards));
            sort($pieces);

            return $pieces;
        };

        return count($saved) >= 2 && $pieces($saved) === $pieces($fresh) ? $saved : $fresh;
    }

    /**
     * @param  list<string>  $lefts
     * @param  list<string>  $options
     */
    private static function fits(string $answer, array $lefts, array $options): bool
    {
        $rights = explode("\n", $answer);

        return count($rights) === count($lefts) && array_diff($rights, $options) === [];
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $raw, int $max): array
    {
        $texts = [];

        foreach (is_array($raw) ? $raw : [] as $text) {
            $text = is_string($text) ? trim((string) preg_replace('/\s+/u', ' ', $text)) : '';

            if (mb_strlen($text) > $max) {
                throw new InvalidArgumentException("Mỗi lựa chọn tối đa {$max} chữ.");
            }

            if ($text !== '') {
                $texts[] = $text;
            }
        }

        return $texts;
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function text(array $row, string $key, int $max): string
    {
        $value = $row[$key] ?? '';
        $value = is_string($value) ? trim($value) : '';

        if (mb_strlen($value) > $max) {
            throw new InvalidArgumentException("Nội dung dài quá, tối đa {$max} chữ.");
        }

        return $value;
    }
}
