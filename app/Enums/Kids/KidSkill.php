<?php

declare(strict_types=1);

namespace App\Enums\Kids;

/**
 * Dạng bài con luyện: Toán lớp 2 (document/11-goc-cua-con.md mục 4, D1–D16), Tiếng Việt (mục 10),
 * Tiếng Anh (mục 11), các dạng thêm sau (mục 15).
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
    case CauTaoSo = 'cau_tao_so';
    case DaySo = 'day_so';
    case TimSo = 'tim_so';
    case HaiPhep = 'hai_phep';
    case DoLuong = 'do_luong';
    case TienViet = 'tien_viet';
    case Lich = 'lich';
    case HinhHoc = 'hinh_hoc';
    case CK = 'c_k';
    case GGh = 'g_gh';
    case NgNgh = 'ng_ngh';
    case VanDeLan = 'van_de_lan';
    case TraiNghia = 'trai_nghia';
    case TuLoai = 'tu_loai';
    case KieuCau = 'kieu_cau';
    case DauCau = 'dau_cau';
    case TruongLop = 'en_truong_lop';
    case ThienNhien = 'en_thien_nhien';
    case QuanAo = 'en_quan_ao';
    case HanhDong = 'en_hanh_dong';
    case TinhTu = 'en_tinh_tu';
    case MauCau = 'en_mau_cau';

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
            self::AmLN, self::AmChTr, self::AmSX, self::HoiNga, self::DienTu,
            self::CK, self::GGh, self::NgNgh, self::VanDeLan, self::TraiNghia, self::TuLoai, self::KieuCau, self::DauCau => KidSubject::TiengViet,
            self::ConVat, self::MauSo, self::DoAn, self::DoVat, self::GiaDinh,
            self::TruongLop, self::ThienNhien, self::QuanAo, self::HanhDong, self::TinhTu, self::MauCau => KidSubject::TiengAnh,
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
            self::CauTaoSo => 'Số có ba chữ số',
            self::DaySo => 'Dãy số, số liền trước, liền sau',
            self::TimSo => 'Tìm số còn thiếu',
            self::HaiPhep => 'Tính có hai dấu phép tính',
            self::DoLuong => 'Đo lường: kg, lít, cm, dm, m, km',
            self::TienViet => 'Tiền Việt Nam',
            self::Lich => 'Xem lịch, ngày và giờ',
            self::HinhHoc => 'Hình phẳng, hình khối, đường gấp khúc',
            self::CK => 'Chính tả: c hay k',
            self::GGh => 'Chính tả: g hay gh',
            self::NgNgh => 'Chính tả: ng hay ngh',
            self::VanDeLan => 'Chính tả: vần dễ lẫn',
            self::TraiNghia => 'Từ trái nghĩa, cùng nghĩa',
            self::TuLoai => 'Từ chỉ sự vật, hoạt động, đặc điểm',
            self::KieuCau => 'Kiểu câu: giới thiệu, hoạt động, đặc điểm',
            self::DauCau => 'Đặt dấu câu',
            self::TruongLop => 'Từ vựng: trường lớp',
            self::ThienNhien => 'Từ vựng: thiên nhiên, thời tiết',
            self::QuanAo => 'Từ vựng: quần áo',
            self::HanhDong => 'Từ vựng: hành động',
            self::TinhTu => 'Từ vựng: cảm xúc, tính chất',
            self::MauCau => 'Mẫu câu ngắn',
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
            self::CauTaoSo => 'Số gồm 3 trăm, 4 chục, 5 đơn vị là…',
            self::DaySo => '5, 10, 15, … · liền sau của 299',
            self::TimSo => '… + 8 = 15 · 15 − … = 7',
            self::HaiPhep => '35 + 20 − 15',
            self::DoLuong => '3 dm = … cm · 25 kg + 17 kg',
            self::TienViet => 'Đếm tiền, tiền trả lại',
            self::Lich => 'Ngày 12 là thứ mấy? · 15 giờ là … giờ chiều',
            self::HinhHoc => 'Đếm hình tam giác · khối trụ',
            self::CK => '…éo · …á',
            self::GGh => '…ế · …à',
            self::NgNgh => '…e nhạc · …ôi nhà',
            self::VanDeLan => 'cái bàn · cây bàng',
            self::TraiNghia => 'dài và ngắn · bố và ba',
            self::TuLoai => 'chạy · bàn · cao',
            self::KieuCau => 'Mẹ em là bác sĩ.',
            self::DauCau => 'Bạn tên là gì ▢',
            self::TruongLop => 'school 🏫 · pen 🖊️',
            self::ThienNhien => 'sun ☀️ · rain 🌧️',
            self::QuanAo => 'dress 👗 · shoes 👟',
            self::HanhDong => 'run 🏃 · sing 🎤',
            self::TinhTu => 'happy 😀 · cold 🥶',
            self::MauCau => 'I … seven years old.',
        };
    }
}
