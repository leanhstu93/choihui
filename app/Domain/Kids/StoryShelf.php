<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Truyện ngắn tự viết cho con đọc trong app (document/11-goc-cua-con.md mục 11), không chép của ai. Mỗi trang gồm
 * hình và một, hai câu. Mã truyện được lưu lại khi con đọc xong nên không đổi và không xóa.
 */
final class StoryShelf
{
    public const array STORIES = [
        'hat_dau' => ['title' => 'Hạt đậu ngủ quên', 'cover' => '🌱', 'question' => 'Vì sao Hạt Đậu không sợ bóng tối nữa?', 'pages' => [
            ['🌰💤', 'Hạt Đậu nằm ngủ trong lòng đất. Xung quanh tối om và im ắng.'],
            ['🌧️', 'Tí tách, tí tách! Mưa xuân gõ cửa: "Dậy đi bạn ơi, trời ấm rồi!"'],
            ['🌰😟', 'Hạt Đậu lo lắng: "Trên kia có gì? Tớ sợ lắm."'],
            ['🪱', 'Bác Giun Đất bò ngang, mỉm cười: "Cháu cứ vươn lên từng chút một. Bác xới đất cho mềm nhé."'],
            ['🌱☀️', 'Hạt Đậu vươn vai. Một mầm xanh bé xíu nhô lên, gặp ngay ông Mặt Trời ấm áp.'],
            ['🌿🌸', 'Ít lâu sau, cây đậu nở hoa. Cây cúi xuống thì thầm với đất: "Cảm ơn bác Giun, cảm ơn cô Mưa!"'],
        ]],
        'chiec_o' => ['title' => 'Chiếc ô của Nhím', 'cover' => '🦔', 'question' => 'Nếu là Nhím, con sẽ làm gì khi gặp các bạn bị ướt?', 'pages' => [
            ['🦔☂️', 'Nhím có một chiếc ô đỏ rất đẹp. Nhím giữ ô cẩn thận, không cho ai mượn.'],
            ['🌧️🐰', 'Một hôm trời đổ mưa. Thỏ đứng run dưới gốc cây, hai tai ướt sũng.'],
            ['🦔💭', 'Nhím đi qua, rồi dừng lại. Nhím nghĩ: "Ô rộng thế này, một mình mình che thì phí quá."'],
            ['🦔☂️🐰', '"Vào đây với tớ!" Nhím gọi. Hai bạn đi sát bên nhau, vừa đi vừa hát.'],
            ['🐸🐭', 'Dọc đường, Ếch và Chuột cũng chui vào. Chiếc ô chật ních mà ai cũng cười.'],
            ['🌈', 'Mưa tạnh, cầu vồng hiện ra. Nhím nhận ra chiếc ô đẹp nhất là khi có bạn đi cùng.'],
        ]],
        'dom_dom' => ['title' => 'Đom Đóm tìm đèn', 'cover' => '✨', 'question' => 'Đom Đóm đã giúp Kiến Con bằng cách nào?', 'pages' => [
            ['🌙', 'Đêm xuống, cả khu vườn chìm trong bóng tối.'],
            ['🪲', 'Đom Đóm Nhỏ buồn thiu: "Đèn của mình bé quá, chẳng bằng ông Trăng."'],
            ['🐜😢', 'Bỗng có tiếng khóc. Kiến Con bị lạc, không thấy đường về tổ.'],
            ['🪲✨', '"Đi theo tớ nhé!" Đom Đóm bật đèn, bay thật thấp, soi từng viên sỏi, từng ngọn cỏ.'],
            ['🐜🏠', 'Đến cửa tổ, Kiến Con reo lên: "Ông Trăng ở xa quá. Đèn của bạn mới soi được lối nhỏ này!"'],
            ['🪲💛', 'Đom Đóm bay về, chiếc đèn bé xíu sáng hơn mọi ngày.'],
        ]],
        'rua_ve_tranh' => ['title' => 'Rùa vẽ mùa hè', 'cover' => '🐢', 'question' => 'Vì sao tranh của Rùa lại đẹp như vậy?', 'pages' => [
            ['🐢🎨', 'Lớp học trong rừng thi vẽ mùa hè. Rùa cầm bút, vẽ thật chậm.'],
            ['🐿️💨', 'Sóc vẽ xong đầu tiên: "Rùa ơi, bạn chậm quá, sắp hết giờ rồi!"'],
            ['🐢🌻', 'Rùa vẫn nhìn kỹ từng cánh hoa, đếm từng cái lá rồi mới tô.'],
            ['⏳', 'Hết giờ, tranh của Rùa chỉ có một bông hoa hướng dương.'],
            ['🦉', 'Cô Cú đeo kính, ngắm thật lâu: "Cô nhìn thấy cả giọt sương trên cánh hoa này!"'],
            ['🐿️🐢', 'Sóc chạy lại: "Bạn dạy tớ nhìn kỹ như bạn nhé!" Rùa gật đầu, chậm rãi mỉm cười.'],
        ]],
        'con_dieu' => ['title' => 'Con diều của hai anh em', 'cover' => '🪁', 'question' => 'Khi làm hỏng đồ của người khác, con sẽ nói gì?', 'pages' => [
            ['👦🪁', 'Bi được ông làm cho một con diều giấy hình con cá.'],
            ['👧', 'Em Na xin thả thử. Gió mạnh quá, diều vướng vào bụi tre, rách một góc.'],
            ['👧😢', 'Na sợ lắm nhưng vẫn chạy về nói: "Anh ơi, em làm rách diều của anh rồi. Em xin lỗi."'],
            ['👦💭', 'Bi đang định giận. Nhưng thấy em mắt đỏ hoe, Bi hít một hơi thật sâu.'],
            ['✂️📄', '"Mình cùng dán lại nhé!" Hai anh em cắt giấy, dán thêm cho con cá một cái đuôi thật dài.'],
            ['🪁☁️', 'Chiều hôm ấy, con diều đuôi dài bay cao hơn cả hôm qua.'],
        ]],
        'cho_que' => ['title' => 'Sáng đi chợ với bà', 'cover' => '🧺', 'question' => 'Con đã từng đi chợ với ai? Con nhớ nhất điều gì?', 'pages' => [
            ['🐓🌅', 'Gà vừa gáy, bà đã gọi: "Dậy đi chợ với bà nào!"'],
            ['🧺👵', 'Bà đi trước, chiếc làn đung đưa. Tớ đi sau, tay nắm vạt áo bà.'],
            ['🥬🍅', 'Chợ đông vui quá! Rau còn đọng sương, cà chua đỏ mọng xếp thành hàng.'],
            ['🐟', 'Tớ chỉ vào chậu cá. Một con quẫy mạnh, nước bắn cả lên mũi tớ.'],
            ['👵💰', 'Bà cho tớ tự trả tiền mớ rau. Tớ đếm đi đếm lại, cô bán hàng khen tớ giỏi.'],
            ['🍡', 'Trên đường về, bà mua cho tớ một chiếc bánh rán. Tớ bẻ đôi, nửa to đưa bà.'],
        ]],
    ];

    /**
     * @return array{title: string, cover: string, question: string, pages: list<array{string, string}>}|null
     */
    public static function find(string $key): ?array
    {
        return self::STORIES[$key] ?? null;
    }
}
