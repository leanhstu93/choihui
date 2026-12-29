<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Dạng bài con luyện: Toán lớp 2 (document/11-goc-cua-con.md mục 4, D1–D8), Tiếng Việt (mục 10), Tiếng Anh (mục 11).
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
    case AmLN = 'l_n';
    case AmChTr = 'ch_tr';
    case AmSX = 's_x';
    case HoiNga = 'hoi_nga';
    case DienTu = 'dien_tu';
    case ConVat = 'en_con_vat';
    case MauSo = 'en_mau_so';
    case DoAn = 'en_do_an';
    case DoVat = 'en_do_vat';
    case GiaDinh = 'en_gia_dinh';

    /**
     * Bật sẵn cho hồ sơ mới (K8).
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return [self::CongTru20, self::CongTru100];
    }

    public function subject(): KidSubject
    {
        return match ($this) {
            self::AmLN, self::AmChTr, self::AmSX, self::HoiNga, self::DienTu => KidSubject::TiengViet,
            self::ConVat, self::MauSo, self::DoAn, self::DoVat, self::GiaDinh => KidSubject::TiengAnh,
            default => KidSubject::Toan,
        };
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
            self::AmLN => 'Chính tả: l hay n',
            self::AmChTr => 'Chính tả: ch hay tr',
            self::AmSX => 'Chính tả: s hay x',
            self::HoiNga => 'Chính tả: dấu hỏi hay dấu ngã',
            self::DienTu => 'Chọn từ điền vào câu',
            self::ConVat => 'Từ vựng: con vật',
            self::MauSo => 'Từ vựng: màu sắc và số',
            self::DoAn => 'Từ vựng: đồ ăn',
            self::DoVat => 'Từ vựng: đồ vật',
            self::GiaDinh => 'Từ vựng: gia đình và cơ thể',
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
            self::AmLN => '…á cây · …ắng vàng',
            self::AmChTr => '…ơi bóng · cây …e',
            self::AmSX => '…ách vở · …e đạp',
            self::HoiNga => 'vẽ tranh · ngủ trưa',
            self::DienTu => 'Đàn cá … dưới nước.',
            self::ConVat => 'cat 🐱 · dog 🐶',
            self::MauSo => 'red 🔴 · one 1️⃣',
            self::DoAn => 'apple 🍎 · milk 🥛',
            self::DoVat => 'book 📖 · chair 🪑',
            self::GiaDinh => 'mother 👩 · hand ✋',
        };
    }
}
