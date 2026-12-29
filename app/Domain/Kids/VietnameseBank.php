<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Câu hỏi Tiếng Việt lớp 2 tự soạn (document/11-goc-cua-con.md mục 10). Phần trong ngoặc vuông là chỗ
 * trống: lựa chọn đúng đứng đầu, các lựa chọn sai theo sau, cách nhau bằng "|".
 *
 * Mã câu hỏi là vị trí trong danh sách và được lưu trong kết quả của con, nên CHỈ thêm vào cuối,
 * không chèn giữa, không xóa, không đổi chỗ.
 */
final class VietnameseBank
{
    public const array HINTS = [
        'l_n' => 'Con đọc to cả cụm từ, để ý đầu lưỡi: "l" thì lưỡi cong lên, "n" thì hơi ra đằng mũi.',
        'ch_tr' => 'Con đọc chậm cả cụm từ rồi nhớ lại từ này viết trong sách thế nào nhé.',
        's_x' => 'Con đọc chậm cả cụm từ: "s" thì uốn lưỡi, "x" thì không.',
        'hoi_nga' => 'Con đọc to cả cụm từ và để ý dấu: dấu hỏi giọng đi xuống rồi lên, dấu ngã giọng gãy ở giữa.',
        'dien_tu' => 'Con thử đặt từng từ vào chỗ trống rồi đọc cả câu, câu nào nghe hợp lý nhất?',
    ];

    public const array ITEMS = [
        'l_n' => [
            '[l|n]á cây', '[n|l]ắng vàng', '[l|n]àng quê', '[n|l]ón lá', 'hoa [l|n]an', '[n|l]ấu cơm', '[l|n]o lắng', '[n|l]ăm học',
            '[l|n]ớp học', '[n|l]ước suối', 'con [l|n]ợn', 'quả [n|l]a', '[l|n]úa chín', 'ngọn [n|l]úi', '[l|n]ạnh giá', '[n|l]óng bức',
            'chiếc [l|n]ược', 'ông [n|l]ội', '[l|n]ễ phép', '[n|l]ụ cười', '[l|n]ời nói', '[n|l]ặng nề', '[l|n]ửa cháy', '[n|l]ấm rơm',
            '[l|n]eo núi', 'mặt [n|l]ạ', '[l|n]ọ hoa', 'cái [n|l]ôi', '[l|n]âu đài', '[n|l]ô nức',
        ],
        'ch_tr' => [
            '[ch|tr]ơi bóng', '[tr|ch]ường học', 'cây [tr|ch]e', 'con [ch|tr]im', 'bức [tr|ch]anh', 'quả [ch|tr]anh', 'bầu [tr|ch]ời', '[ch|tr]ăm chỉ',
            'mặt [tr|ch]ăng', '[ch|tr]ạy nhảy', 'cái [tr|ch]ống', '[ch|tr]ia kẹo', '[tr|ch]ồng cây', '[ch|tr]ú bộ đội', '[tr|ch]ang sách', '[ch|tr]ong chóng',
            'quả [tr|ch]ứng', '[ch|tr]ữ viết', 'buổi [tr|ch]ưa', '[ch|tr]ào cờ', 'con [tr|ch]âu', 'cái [ch|tr]ổi', '[tr|ch]ái cây', 'bánh [ch|tr]ưng',
            '[tr|ch]ẻ em', '[ch|tr]uồn chuồn',
        ],
        's_x' => [
            '[s|x]ách vở', '[x|s]e đạp', 'hoa [s|x]en', 'mùa [x|s]uân', 'dòng [s|x]ông', 'lá [x|s]anh', 'ngôi [s|x]ao', '[x|s]inh đẹp',
            '[s|x]ạch sẽ', 'cái [x|s]ẻng', 'buổi [s|x]áng', '[x|s]em phim', 'con [s|x]óc', 'quả [x|s]oài', 'chim [s|x]ẻ', 'đồng [x|s]u',
            '[s|x]ương sớm', '[x|s]a xôi', '[s|x]ấm sét', '[x|s]ếp hàng', 'cá [s|x]ấu', '[x|s]ôi gấc', 'cửa [s|x]ổ', '[x|s]in lỗi',
            '[s|x]inh nhật', '[x|s]à phòng', '[s|x]ân trường',
        ],
        'hoi_nga' => [
            '[vẽ|vẻ] tranh', '[ngủ|ngũ] trưa', '[nghĩ|nghỉ] ngợi', '[nghỉ|nghĩ] hè', '[sữa|sửa] chua', '[sửa|sữa] xe', 'cái [tủ|tũ]', '[mũ|mủ] len',
            '[chữ|chử] đẹp', '[cửa|cữa] sổ', 'con [khỉ|khĩ]', '[những|nhửng] bông hoa', 'quả [bưởi|bưỡi]', '[giữ|giử] gìn', 'đôi [đũa|đủa]', '[thỏ|thõ] trắng',
            '[dũng|dủng] cảm', '[nhỏ|nhõ] bé', '[vững|vửng] vàng', '[kể|kễ] chuyện', '[lễ|lể] phép', '[nhảy|nhãy] dây', '[bảng|bãng] đen', '[quyển|quyễn] vở',
            '[rửa|rữa] tay', '[gõ|gỏ] cửa', '[tuổi|tuỗi] thơ', 'sạch [sẽ|sẻ]',
        ],
        'dien_tu' => [
            'Buổi sáng, mặt trời [mọc|lặn|bơi] ở đằng đông.', 'Con mèo đang [rình|hót|gáy] bắt chuột.', 'Buổi sáng, gà trống [gáy|sủa|hót] vang.',
            'Cô giáo [giảng|gặt|cày] bài cho cả lớp.', 'Bác sĩ [khám|dạy|xây] bệnh cho mọi người.', 'Bác nông dân [gặt|khám|dạy] lúa trên đồng.',
            'Chú thợ xây đang [xây|nấu|may] nhà.', 'Cô thợ may đang [may|hàn|gặt] áo.', 'Đàn cá [bơi|bay|chạy] dưới nước.',
            'Chim én [bay|bơi|bò] về báo hiệu mùa xuân.', 'Mùa hè trời rất [nóng|rét|lạnh].', 'Mùa đông trời rất [lạnh|nóng|oi bức].',
            'Quả chanh có vị [chua|mặn|cay].', 'Hạt muối có vị [mặn|chua|ngọt].', 'Con rùa đi rất [chậm|nhanh|vội].',
            'Con voi rất [to|nhỏ|bé].', 'Con kiến rất [nhỏ|to|cao].', 'Khi có lỗi, em cần nói lời [xin lỗi|cảm ơn|chúc mừng].',
            'Khi được giúp đỡ, em nói lời [cảm ơn|xin lỗi|tạm biệt].', 'Em [đánh răng|chải tóc|rửa chân] để răng luôn sạch.', 'Trái nghĩa với "cao" là [thấp|lớn|dài].',
            'Trái nghĩa với "vui" là [buồn|mừng|cười].', 'Trái nghĩa với "đầu tiên" là [cuối cùng|thứ nhất|ở giữa].', 'Cùng nghĩa với "chăm chỉ" là [siêng năng|lười biếng|nhanh nhẹn].',
            'Từ chỉ đồ dùng học tập là [bút chì|cái chảo|quả bóng].', 'Từ chỉ con vật là [con trâu|cái bàn|cây bàng].', 'Từ chỉ hoạt động là [chạy|xanh|ghế].',
            'Bạn Lan có mái tóc [dài|béo|cay].',
        ],
    ];

    /**
     * @return array{prompt: string, answer: string, choices: list<string>, solution: string}|null null khi không có câu này
     */
    public static function find(string $skill, int $index): ?array
    {
        $item = self::ITEMS[$skill][$index] ?? null;

        if ($item === null || preg_match('/^(.*)\[([^\]]+)\](.*)$/u', $item, $parts) !== 1) {
            return null;
        }

        $choices = explode('|', $parts[2]);
        $answer = $choices[0];
        // Xếp theo bảng chữ cái để vị trí không lộ đáp án.
        sort($choices, SORT_STRING);

        return ['prompt' => $parts[1].'…'.$parts[3], 'answer' => $answer, 'choices' => $choices, 'solution' => $parts[1].$answer.$parts[3]];
    }
}
