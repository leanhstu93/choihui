<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidTestType;
use InvalidArgumentException;
use Random\Randomizer;

/**
 * Một câu trong đề bố mẹ nhập (document/11-goc-cua-con.md mục 13). Đáp án lưu bằng nội dung chứ không bằng
 * chữ cái A / B / C, vì mỗi lần làm các lựa chọn được xáo lại. Đáp án rỗng là chưa chọn: câu chưa đưa cho con.
 *
 * @phpstan-type Row array{id: string, type: string, prompt: string, picture: string|null, listen: bool, options: list<string>, answer: string, explain: string|null, tag: string|null}
 */
final readonly class TestQuestion
{
    public const array TRUE_FALSE = ['Đúng', 'Sai'];

    public const int MAX_OPTIONS = 4;

    /**
     * @param  list<string>  $options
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
        $options = $type->isTrueFalse() ? self::TRUE_FALSE : self::options($row['options'] ?? []);
        $answer = self::text($row, 'answer', 200);

        if ($prompt === '') {
            $prompt = $type === KidTestType::HinhChonTu ? 'Từ nào chỉ hình này?' : throw new InvalidArgumentException('Bạn chưa nhập câu hỏi.');
        }

        if ($type->needsPicture() && $picture === '') {
            throw new InvalidArgumentException('Dạng này cần một hình.');
        }

        if ($answer !== '' && ! in_array($answer, $options, true)) {
            throw new InvalidArgumentException('Đáp án đúng phải là một trong các lựa chọn.');
        }

        $id = self::text($row, 'id', 26);

        return new self(
            id: $id === '' ? bin2hex(random_bytes(6)) : $id,
            type: $type,
            prompt: $prompt,
            picture: $picture === '' ? null : $picture,
            listen: ($row['listen'] ?? false) === true,
            options: $options,
            answer: $answer,
            explain: self::text($row, 'explain', 300) ?: null,
            tag: self::text($row, 'tag', 40) ?: null,
        );
    }

    public function isReady(): bool
    {
        return $this->answer !== '';
    }

    /**
     * Xáo thứ tự lựa chọn để con không học thuộc vị trí; Đúng / Sai thì giữ nguyên.
     */
    public function shuffled(Randomizer $random): self
    {
        if ($this->type->isTrueFalse()) {
            return $this;
        }

        return new self($this->id, $this->type, $this->prompt, $this->picture, $this->listen, $random->shuffleArray($this->options), $this->answer, $this->explain, $this->tag);
    }

    /**
     * @return Row
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'type' => $this->type->value, 'prompt' => $this->prompt, 'picture' => $this->picture, 'listen' => $this->listen,
            'options' => $this->options, 'answer' => $this->answer, 'explain' => $this->explain, 'tag' => $this->tag,
        ];
    }

    /**
     * @return list<string>
     */
    private static function options(mixed $raw): array
    {
        $options = [];

        foreach (is_array($raw) ? $raw : [] as $option) {
            $option = is_string($option) ? trim($option) : '';

            if (mb_strlen($option) > 200) {
                throw new InvalidArgumentException('Mỗi lựa chọn tối đa 200 chữ.');
            }

            if ($option !== '') {
                $options[] = $option;
            }
        }

        return match (true) {
            count($options) < 2 => throw new InvalidArgumentException('Cần ít nhất 2 lựa chọn.'),
            count($options) > self::MAX_OPTIONS => throw new InvalidArgumentException('Tối đa '.self::MAX_OPTIONS.' lựa chọn.'),
            count($options) !== count(array_unique($options)) => throw new InvalidArgumentException('Có hai lựa chọn giống nhau.'),
            default => $options,
        };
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
