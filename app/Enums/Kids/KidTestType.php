<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Dạng câu trong đề bố mẹ nhập: đều là chọn đáp án (document/11-goc-cua-con.md mục 13).
 */
enum KidTestType: string
{
    case ChonChu = 'chon_chu';
    case DungSai = 'dung_sai';
    case HinhChonTu = 'hinh_chon_tu';
    case ChonHinh = 'chon_hinh';
    case HinhDungSai = 'hinh_dung_sai';

    public function label(): string
    {
        return match ($this) {
            self::ChonChu => 'Chọn A, B, C, D',
            self::DungSai => 'Đúng / Sai',
            self::HinhChonTu => 'Nhìn hình chọn từ',
            self::ChonHinh => 'Đọc câu chọn hình',
            self::HinhDungSai => 'Hình và câu: đúng / sai',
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
}
