<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Dạng toán lớp 2 (document/11-goc-cua-con.md mục 4, D1–D8).
 */
enum KidSkill: string
{
    case CongTru20 = 'cong_tru_20';
    case CongTru100 = 'cong_tru_100';
    case Nhan = 'nhan';
    case Chia = 'chia';
    case SoSanh = 'so_sanh';
    case CongTru1000 = 'cong_tru_1000';
    case DongHo = 'dong_ho';
    case LoiVan = 'loi_van';

    /**
     * Bật sẵn cho hồ sơ mới (K8).
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return [self::CongTru20, self::CongTru100];
    }

    public function label(): string
    {
        return match ($this) {
            self::CongTru20 => 'Cộng, trừ có nhớ trong phạm vi 20',
            self::CongTru100 => 'Cộng, trừ có nhớ trong phạm vi 100',
            self::Nhan => 'Bảng nhân 2 và 5',
            self::Chia => 'Bảng chia 2 và 5',
            self::SoSanh => 'So sánh số trong phạm vi 1000',
            self::CongTru1000 => 'Cộng, trừ trong phạm vi 1000',
            self::DongHo => 'Xem đồng hồ',
            self::LoiVan => 'Toán có lời văn',
        };
    }

    public function example(): string
    {
        return match ($this) {
            self::CongTru20 => '7 + 5 · 13 − 8',
            self::CongTru100 => '37 + 25 · 62 − 27',
            self::Nhan => '2 × 6 · 5 × 4',
            self::Chia => '12 : 2 · 20 : 5',
            self::SoSanh => '312 … 321',
            self::CongTru1000 => '345 + 128 · 473 − 128',
            self::DongHo => '3 giờ 15 phút · 7 giờ 30 phút',
            self::LoiVan => 'Mai có 8 cái kẹo, mẹ cho thêm 5 cái…',
        };
    }
}
