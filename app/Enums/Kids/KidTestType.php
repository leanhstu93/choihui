<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Dạng câu trong đề bố mẹ nhập (document/11-goc-cua-con.md mục 13 và 14).
 */
enum KidTestType: string
{
    case ChonChu = 'chon_chu';
    case DungSai = 'dung_sai';
    case HinhChonTu = 'hinh_chon_tu';
    case ChonHinh = 'chon_hinh';
    case HinhDungSai = 'hinh_dung_sai';
    case GoTu = 'go_tu';
    case XepChu = 'xep_chu';
    case XepCau = 'xep_cau';
    case Noi = 'noi';
    case DienTu = 'dien_tu';

    public function label(): string
    {
        return match ($this) {
            self::ChonChu => 'Chọn A, B, C, D',
            self::DungSai => 'Đúng / Sai',
            self::HinhChonTu => 'Nhìn hình chọn từ',
            self::ChonHinh => 'Đọc câu chọn hình',
            self::HinhDungSai => 'Hình và câu: đúng / sai',
            self::GoTu => 'Gõ đáp án',
            self::XepChu => 'Xếp chữ cái',
            self::XepCau => 'Sắp xếp câu',
            self::Noi => 'Nối',
            self::DienTu => 'Điền từ trong khung',
        };
    }

    /** Câu hỏi khi bố mẹ để trống; null là bắt buộc phải nhập. */
    public function defaultPrompt(): ?string
    {
        return match ($this) {
            self::HinhChonTu => 'Từ nào chỉ hình này?',
            self::GoTu => 'Con nhìn hình và gõ từ nhé',
            self::XepChu => 'Con xếp chữ cái thành từ nhé',
            self::XepCau => 'Con xếp các từ thành câu nhé',
            self::Noi => 'Con nối cho đúng nhé',
            self::DienTu => 'Con chọn từ điền vào chỗ trống nhé',
            default => null,
        };
    }

    public function isTrueFalse(): bool
    {
        return $this === self::DungSai || $this === self::HinhDungSai;
    }

    public function needsPicture(): bool
    {
        return $this === self::HinhChonTu || $this === self::HinhDungSai;
    }

    public function isMatching(): bool
    {
        return $this === self::Noi || $this === self::DienTu;
    }

    public function isOrdering(): bool
    {
        return $this === self::XepChu || $this === self::XepCau;
    }

    public function isChoice(): bool
    {
        return ! $this->isMatching() && ! $this->isOrdering() && $this !== self::GoTu;
    }
}
