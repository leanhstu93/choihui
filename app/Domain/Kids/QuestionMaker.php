<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidSkill;
use App\Enums\Kids\KidSubject;
use Random\Randomizer;

/**
 * Sinh câu hỏi mới theo dạng (document/11-goc-cua-con.md mục 4). Nguồn ngẫu nhiên truyền từ
 * ngoài vào để test lặp lại được.
 */
final readonly class QuestionMaker
{
    public function __construct(private Randomizer $random) {}

    /**
     * @param  list<KidSkill>  $enabled  Các dạng đang bật, để toán có lời văn chỉ dùng phép tính con đã học
     */
    public function make(KidSkill $skill, array $enabled = []): Question
    {
        return Question::fromKey(match ($skill) {
            KidSkill::CongTru20 => $this->within20(),
            KidSkill::CongTru100 => $this->within100(),
            KidSkill::CongTru1000 => $this->within1000(),
            KidSkill::Nhan => 'mul:'.$this->twoOrFive().':'.$this->random->getInt(1, 10),
            KidSkill::Chia => $this->division(1),
            KidSkill::SoSanh => $this->comparison(),
            KidSkill::DongHo => 'clock:'.$this->random->getInt(1, 12).':'.([0, 15, 30][$this->random->getInt(0, 2)]),
            KidSkill::LoiVan => $this->story($enabled),
            KidSkill::MauCau => 'en:en_mau_cau:cau:'.$this->random->getInt(0, count(EnglishBank::SENTENCES) - 1),
            KidSkill::CauTaoSo, KidSkill::DaySo, KidSkill::TimSo, KidSkill::HaiPhep, KidSkill::DoLuong, KidSkill::TienViet, KidSkill::Lich, KidSkill::HinhHoc => MathTopics::make($skill, $this->random, in_array(KidSkill::CongTru100, $enabled, true)),
            default => $skill->subject() === KidSubject::TiengViet
                ? "tv:{$skill->value}:".$this->random->getInt(0, count(VietnameseBank::ITEMS[$skill->value]) - 1)
                : "en:{$skill->value}:".EnglishBank::DIRECTIONS[$this->random->getInt(0, 1)].':'.$this->random->getInt(0, count(EnglishBank::WORDS[$skill->value]) - 1),
        });
    }

    /**
     * Số lần nhớ khi cộng hai số.
     */
    public static function carries(int $a, int $b): int
    {
        $count = 0;
        $carry = 0;

        while ($a > 0 || $b > 0) {
            $carry = intdiv($a % 10 + $b % 10 + $carry, 10);
            $count += $carry;
            $a = intdiv($a, 10);
            $b = intdiv($b, 10);
        }

        return $count;
    }

    private function within20(): string
    {
        $a = $this->random->getInt(2, 9);

        return $this->addOrSubtract($a, $this->random->getInt(11 - $a, 9));
    }

    private function within100(): string
    {
        do {
            $a = $this->random->getInt(11, 89);
            $b = $this->random->getInt(2, 89);
        } while ($a + $b >= 100 || self::carries($a, $b) !== 1);

        return $this->addOrSubtract($a, $b);
    }

    private function within1000(): string
    {
        do {
            $a = $this->random->getInt(100, 899);
            $b = $this->random->getInt(11, 899);
        } while ($a + $b >= 1000 || self::carries($a, $b) > 1);

        return $this->addOrSubtract($a, $b);
    }

    private function addOrSubtract(int $a, int $b): string
    {
        return $this->random->getInt(0, 1) === 0 ? "add:{$a}:{$b}" : 'sub:'.($a + $b).":{$b}";
    }

    private function twoOrFive(): int
    {
        return $this->random->getInt(0, 1) === 0 ? 2 : 5;
    }

    private function division(int $smallestQuotient): string
    {
        $divisor = $this->twoOrFive();

        return 'div:'.($divisor * $this->random->getInt($smallestQuotient, 10)).":{$divisor}";
    }

    /**
     * Phần lớn là hai số gần nhau để con phải so từng hàng; thỉnh thoảng bằng nhau.
     */
    private function comparison(): string
    {
        $a = $this->random->getInt(100, 999);

        $b = match ($this->random->getInt(0, 5)) {
            0 => $a,
            1, 2 => intdiv($a, 10) * 10 + $this->random->getInt(0, 9),
            3, 4 => intdiv($a, 100) * 100 + $this->random->getInt(0, 99),
            default => $this->random->getInt(100, 999),
        };

        return "cmp:{$a}:{$b}";
    }

    /**
     * Lời văn dùng số trong phạm vi 100 để số liệu hợp lý ngoài đời.
     *
     * @param  list<KidSkill>  $enabled
     */
    private function story(array $enabled): string
    {
        $sources = array_values(array_unique(array_filter(array_map(fn (KidSkill $skill): ?string => match ($skill) {
            KidSkill::CongTru20 => 'within20',
            KidSkill::CongTru100, KidSkill::CongTru1000 => 'within100',
            KidSkill::Nhan => 'mul',
            KidSkill::Chia => 'div',
            default => null,
        }, $enabled)))) ?: ['within20'];

        $calculation = match ($sources[$this->random->getInt(0, count($sources) - 1)]) {
            'within100' => $this->within100(),
            'mul' => 'mul:'.$this->twoOrFive().':'.$this->random->getInt(2, 10),
            'div' => $this->division(2),
            default => $this->within20(),
        };
        $stories = WordProblems::TEMPLATES[explode(':', $calculation)[0]];

        return 'word:'.$this->random->getInt(0, count($stories) - 1).":{$calculation}";
    }
}
