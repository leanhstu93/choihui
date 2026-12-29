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
        'c_k' => 'Con nhìn chữ đứng ngay sau: trước "i", "e", "ê" thì viết "k", còn lại viết "c".',
        'g_gh' => 'Con nhìn chữ đứng ngay sau: trước "i", "e", "ê" thì viết "gh", còn lại viết "g".',
        'ng_ngh' => 'Con nhìn chữ đứng ngay sau: trước "i", "e", "ê" thì viết "ngh", còn lại viết "ng".',
        'van_de_lan' => 'Con đọc to và thật chậm cả cụm từ, nghe kỹ âm cuối của từ còn thiếu nhé.',
        'trai_nghia' => 'Trái nghĩa là ngược hẳn nhau, như "cao" và "thấp". Cùng nghĩa là gần giống nhau, như "chăm" và "siêng".',
        'tu_loai' => 'Từ chỉ sự vật gọi tên người, con vật, đồ vật, cây cối. Từ chỉ hoạt động là việc làm. Từ chỉ đặc điểm tả màu sắc, hình dáng, tính nết.',
        'kieu_cau' => 'Câu giới thiệu thường có từ "là". Câu nêu hoạt động kể ai đang làm gì. Câu nêu đặc điểm tả ai, cái gì như thế nào.',
        'dau_cau' => 'Câu hỏi dùng dấu chấm hỏi. Câu khen, ngạc nhiên dùng dấu chấm than. Câu kể dùng dấu chấm. Ngăn các từ kể ra cùng nhau dùng dấu phẩy.',
    ];

    public const array ITEMS = [
        'l_n' => [
            '[l|n]á cây', '[n|l]ắng vàng', '[l|n]àng quê', '[n|l]ón lá', 'hoa [l|n]an', '[n|l]ấu cơm', '[l|n]o lắng', '[n|l]ăm học',
            '[l|n]ớp học', '[n|l]ước suối', 'con [l|n]ợn', 'quả [n|l]a', '[l|n]úa chín', 'ngọn [n|l]úi', '[l|n]ạnh giá', '[n|l]óng bức',
            'chiếc [l|n]ược', 'ông [n|l]ội', '[l|n]ễ phép', '[n|l]ụ cười', '[l|n]ời nói', '[n|l]ặng nề', '[l|n]ửa cháy', '[n|l]ấm rơm',
            '[l|n]eo núi', 'đeo mặt [n|l]ạ', '[l|n]ọ hoa', 'cái [n|l]ôi', '[l|n]âu đài', '[n|l]ô nức',
            '[l|n]ấp lánh', '[n|l]ải chuối', 'quả [l|n]ê', '[n|l]ồi cơm', '[l|n]ưỡi câu', 'bánh [n|l]ướng', '[l|n]ật trang sách', '[n|l]ói chuyện',
            'cái [l|n]ều', '[n|l]uôi gà', 'xe [l|n]ửa', '[n|l]ằm ngủ', '[l|n]ính cứu hỏa', 'cái [n|l]ơ hồng', 'đi [l|n]àm',
        ],
        'ch_tr' => [
            '[ch|tr]ơi bóng', '[tr|ch]ường học', 'cây [tr|ch]e', 'con [ch|tr]im', 'bức [tr|ch]anh', 'quả [ch|tr]anh', 'bầu [tr|ch]ời', '[ch|tr]ăm chỉ',
            'mặt [tr|ch]ăng', '[ch|tr]ạy nhảy', 'cái [tr|ch]ống', '[ch|tr]ia kẹo', '[tr|ch]ồng cây', '[ch|tr]ú bộ đội', '[tr|ch]ang sách', '[ch|tr]ong chóng',
            'quả [tr|ch]ứng', '[ch|tr]ữ viết', 'buổi [tr|ch]ưa', '[ch|tr]ào cờ', 'con [tr|ch]âu', 'cái [ch|tr]ổi', '[tr|ch]ái cây', 'bánh [ch|tr]ưng',
            '[tr|ch]ẻ em', '[ch|tr]uồn chuồn',
            'con [tr|ch]ăn', '[ch|tr]ăn trâu', 'cuộn [ch|tr]ỉ', 'cầu [tr|ch]ượt', 'bóng [ch|tr]uyền', 'quyển [tr|ch]uyện', '[ch|tr]ăm sóc', 'tết [tr|ch]ung thu',
            '[ch|tr]e nắng', '[tr|ch]ò chơi', 'cây [ch|tr]uối', 'leo [tr|ch]èo', 'nước [ch|tr]ảy', '[ch|tr]uột nhắt', 'phiên [ch|tr]ợ',
        ],
        's_x' => [
            '[s|x]ách vở', '[x|s]e đạp', 'hoa [s|x]en', 'mùa [x|s]uân', 'dòng [s|x]ông', 'lá [x|s]anh', 'ngôi [s|x]ao', '[x|s]inh đẹp',
            '[s|x]ạch sẽ', 'cái [x|s]ẻng', 'buổi [s|x]áng', '[x|s]em phim', 'con [s|x]óc', 'quả [x|s]oài', 'chim [s|x]ẻ', 'đồng [x|s]u',
            '[s|x]ương sớm', '[x|s]a xôi', '[s|x]ấm sét', '[x|s]ếp hàng', 'cá [s|x]ấu', '[x|s]ôi gấc', 'cửa [s|x]ổ', '[x|s]in lỗi',
            '[s|x]inh nhật', '[x|s]à phòng', '[s|x]ân trường',
            'hoa [s|x]úng', '[x|s]ây nhà', 'con [s|x]âu', '[x|s]ích đu', '[s|x]ư tử', 'bến [x|s]e', 'ốc [s|x]ên', 'cái [x|s]ô',
            'chai [s|x]ữa', '[x|s]in chào', 'quyển [s|x]ách', '[x|s]anh biếc', 'bát [s|x]úp', 'hàng [x|s]óm',
        ],
        'hoi_nga' => [
            '[vẽ|vẻ] tranh', '[ngủ|ngũ] trưa', '[nghĩ|nghỉ] ngợi', '[nghỉ|nghĩ] hè', '[sữa|sửa] chua', '[sửa|sữa] xe', 'cái [tủ|tũ]', '[mũ|mủ] len',
            '[chữ|chử] đẹp', '[cửa|cữa] sổ', 'con [khỉ|khĩ]', '[những|nhửng] bông hoa', 'quả [bưởi|bưỡi]', '[giữ|giử] gìn', 'đôi [đũa|đủa]', '[thỏ|thõ] trắng',
            '[dũng|dủng] cảm', '[nhỏ|nhõ] bé', '[vững|vửng] vàng', '[kể|kễ] chuyện', '[lễ|lể] phép', '[nhảy|nhãy] dây', '[bảng|bãng] đen', '[quyển|quyễn] vở',
            '[rửa|rữa] tay', '[gõ|gỏ] cửa', '[tuổi|tuỗi] thơ', 'sạch [sẽ|sẻ]',
            'quả [ổi|ỗi]', 'con [hổ|hỗ]', '[vỗ|vổ] tay', 'cái [võng|vỏng]', 'mâm [cỗ|cổ]', 'cây [cổ|cỗ] thụ', 'cái [mũi|mủi]', '[khỏe|khõe] mạnh',
            'bộ [não|nảo]', 'mệt [mỏi|mõi]', 'suy [nghĩ|nghỉ]', 'đèn [đỏ|đõ]', 'bãi [biển|biễn]', 'thật [giỏi|giõi]', '[giỏ|giõ] hoa',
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
            'Trời mưa, em nhớ mang theo [áo mưa|kính râm|quạt giấy].', 'Bác đưa thư mang [thư|bánh|rau] đến từng nhà.', 'Chú lái xe dừng lại khi gặp đèn [đỏ|xanh|vàng nhạt].',
            'Khi ăn cơm xong, em giúp mẹ [rửa bát|nhổ răng|thả diều].', 'Mùa thu, lá vàng [rụng|bơi|hót] đầy sân.', 'Muốn đọc sách rõ chữ, em cần [bật đèn|tắt đèn|nhắm mắt].',
            'Trước khi ăn, em phải [rửa tay|đi ngủ|đội mũ].', 'Đi xe máy, em nhớ [đội mũ bảo hiểm|đứng lên yên|nhắm mắt].', 'Ở thư viện, em cần [giữ im lặng|hát thật to|chạy nhảy].',
            'Người trồng lúa là [bác nông dân|chú bộ đội|cô ca sĩ].', 'Người chữa cháy là [lính cứu hỏa|thợ may|đầu bếp].', 'Con ong bay đi tìm [mật hoa|hạt thóc|con cá].',
            'Trên bầu trời đêm có nhiều [ngôi sao|ngôi trường|ngôi nhà].', 'Dòng sông [uốn lượn|gặm cỏ|nảy mầm] qua cánh đồng.', 'Mẹ ru bé ngủ bằng một [bài hát|bài toán|bài báo].',
        ],
        // Luật chính tả: k, gh, ngh đứng trước i, e, ê.
        'c_k' => [
            'con [c|k]á', 'cái [k|c]éo', '[c|k]ây bàng', '[k|c]ể chuyện', 'quả [c|k]am', 'que [k|c]em', 'con [c|k]ò', 'con [k|c]iến',
            'lá [c|k]ờ', '[k|c]ẹo dừa', '[c|k]ô giáo', 'thước [k|c]ẻ', '[c|k]ửa sổ', '[k|c]ính mắt', '[c|k]ơm trắng', 'dòng [k|c]ênh',
            '[c|k]ốc nước', '[k|c]im chỉ', 'bắp [c|k]ải', '[k|c]ết bạn', 'cây [c|k]ầu', 'thanh [k|c]iếm', '[c|k]ủ khoai', '[k|c]iên nhẫn',
            '[c|k]ười vui', 'tiếng [k|c]èn', '[c|k]ưỡi ngựa', '[k|c]ệ sách', '[c|k]ánh chim', '[k|c]ì nghỉ hè', 'quả [c|k]à', '[k|c]éo co',
        ],
        'g_gh' => [
            'con [g|gh]à', 'cái [gh|g]ế', '[g|gh]ạo trắng', '[gh|g]i bài', '[g|gh]ấu bông', '[gh|g]ép hình', 'cái [g|gh]ối', '[gh|g]é thăm bà',
            '[g|gh]ương soi', 'con [gh|g]ẹ', '[g|gh]õ cửa', 'chiếc [gh|g]e', 'bình [g|gh]ốm', 'cái [gh|g]im', '[g|gh]ánh lúa', '[gh|g]i nhớ',
            '[g|gh]ần gũi', '[gh|g]ê sợ', 'củ [g|gh]ừng', '[gh|g]ềnh đá', 'nhà [g|gh]a', 'gồ [gh|g]ề', '[g|gh]ọi điện', '[gh|g]ét bỏ',
            '[g|gh]ấp giấy', 'xuồng [gh|g]e', '[g|gh]ót chân', 'chiếc bàn [g|gh]ỗ', '[g|gh]ắn bó', 'bàn [gh|g]ế',
        ],
        'ng_ngh' => [
            '[ng|ngh]ôi nhà', '[ngh|ng]e nhạc', '[ng|ngh]ủ ngon', '[ngh|ng]ỉ hè', 'con [ng|ngh]ựa', 'con [ngh|ng]é', 'bắp [ng|ngh]ô', '[ngh|ng]ề nghiệp',
            '[ng|ngh]ón tay', 'suy [ngh|ng]ĩ', '[ng|ngh]ày mai', 'củ [ngh|ng]ệ', '[ng|ngh]ọt ngào', '[ngh|ng]iêng đầu', 'bé [ng|ngh]oan', '[ngh|ng]ịch cát',
            '[ng|ngh]ồi học', 'một [ngh|ng]ìn', '[ng|ngh]ắm trăng', '[ngh|ng]ệ sĩ', 'con [ng|ngh]ỗng', '[ngh|ng]iêm trang', '[ng|ngh]ửi hoa', 'đông [ngh|ng]ịt',
            '[ng|ngh]ọn núi', 'lắng [ngh|ng]e', '[ng|ngh]ạc nhiên', '[ngh|ng]iên cứu', '[ng|ngh]ã ba', 'nhà [ngh|ng]èo',
        ],
        'van_de_lan' => [
            'cái [bàn|bàng]', 'cây [bàng|bàn]', 'hoa [lan|lang]', '[làng|làn] quê', 'con [lươn|lương]', 'cái [gương|gươn]', '[vườn|vường] rau', 'con [đường|đườn]',
            '[khăn|khăng] mặt', '[măng|măn] tre', 'ánh [trăng|trăn]', 'thợ [săn|săng]', 'cái [chuông|chuôn]', '[buồn|buồng] bã', '[buồng|buồn] chuối', '[cuốn|cuống] sách',
            '[xuống|xuốn] núi', '[tiếng|tiến] hát', 'cô [tiên|tiêng]', '[siêng|siên] năng', 'bãi [cát|các]', '[các|cát] bạn', '[mặc|mặt] áo', 'rửa [mặt|mặc]',
            '[hạt|hạc] thóc', 'con [hạc|hạt]', 'đôi [mắt|mắc]', '[nước|nướt] mưa', 'quần áo bị [ướt|ước]', '[ước|ướt] mơ', '[viết|viếc] chữ', 'xanh [biếc|biết]',
            'giúp mẹ [việc|việt] nhà', '[rừng|rừn] cây',
        ],
        'trai_nghia' => [
            'Trái nghĩa với "dài" là [ngắn|cao|to].', 'Trái nghĩa với "nhanh" là [chậm|mạnh|vội].', 'Trái nghĩa với "sáng" là [tối|trưa|trắng].', 'Trái nghĩa với "nóng" là [lạnh|ấm|cay].',
            'Trái nghĩa với "chăm chỉ" là [lười biếng|cần cù|thông minh].', 'Trái nghĩa với "sạch" là [bẩn|đẹp|thơm].', 'Trái nghĩa với "khỏe" là [yếu|to|cao].', 'Trái nghĩa với "đóng" là [mở|khóa|đậy].',
            'Trái nghĩa với "khóc" là [cười|nói|hét].', 'Trái nghĩa với "lên" là [xuống|ra|đến].', 'Trái nghĩa với "ngoài" là [trong|trên|xa].', 'Trái nghĩa với "trước" là [sau|bên|gần].',
            'Trái nghĩa với "gần" là [xa|bên|cạnh].', 'Trái nghĩa với "mới" là [cũ|đẹp|xinh].', 'Trái nghĩa với "dày" là [mỏng|nặng|rộng].', 'Trái nghĩa với "nặng" là [nhẹ|to|dày].',
            'Trái nghĩa với "rộng" là [hẹp|dài|sâu].', 'Trái nghĩa với "ồn ào" là [yên tĩnh|đông đúc|náo nhiệt].', 'Trái nghĩa với "dũng cảm" là [nhút nhát|mạnh mẽ|gan dạ].', 'Trái nghĩa với "bắt đầu" là [kết thúc|mở đầu|tiếp tục].',
            'Trái nghĩa với "khen" là [chê|thưởng|tặng].', 'Trái nghĩa với "cho" là [nhận|biếu|tặng].', 'Trái nghĩa với "khô" là [ướt|nóng|cứng].', 'Trái nghĩa với "cứng" là [mềm|chắc|dày].',
            'Cùng nghĩa với "to" là [lớn|nhỏ|thấp].', 'Cùng nghĩa với "bố" là [ba|chú|bác trai].', 'Cùng nghĩa với "mẹ" là [má|dì|cô].', 'Cùng nghĩa với "quả" là [trái|lá|cành].',
            'Cùng nghĩa với "lợn" là [heo|bò|gà].', 'Cùng nghĩa với "bát" là [chén|đũa|thìa].', 'Cùng nghĩa với "xinh" là [đẹp|xấu|cao].', 'Cùng nghĩa với "vui mừng" là [phấn khởi|buồn bã|giận dữ].',
            'Cùng nghĩa với "dũng cảm" là [gan dạ|nhút nhát|hiền lành].', 'Cùng nghĩa với "tổ quốc" là [đất nước|thành phố|gia đình].', 'Cùng nghĩa với "giúp đỡ" là [hỗ trợ|cản trở|chờ đợi].', 'Cùng nghĩa với "tí hon" là [nhỏ xíu|khổng lồ|cao lớn].',
        ],
        // Câu và nhãn đúng cách nhau bởi dấu #, xem LABELS.
        'tu_loai' => [
            'chạy#hd', 'bàn#sv', 'cao#dd', 'hát#hd', 'mèo#sv', 'đỏ#dd', 'viết#hd', 'cô giáo#sv', 'chăm chỉ#dd', 'nhảy#hd', 'bông hoa#sv', 'ngọt#dd',
            'đọc#hd', 'xe đạp#sv', 'nhanh#dd', 'bơi#hd', 'ngôi nhà#sv', 'tròn#dd', 'vẽ#hd', 'dòng sông#sv', 'hiền lành#dd', 'ăn#hd', 'học sinh#sv', 'xinh đẹp#dd',
            'quét nhà#hd', 'mặt trời#sv', 'mềm mại#dd', 'tưới cây#hd', 'quyển sách#sv', 'xanh biếc#dd', 'leo núi#hd', 'cánh đồng#sv', 'to lớn#dd', 'gấp quần áo#hd', 'đám mây#sv', 'lười biếng#dd',
        ],
        'kieu_cau' => [
            'Mẹ em là bác sĩ.#gt', 'Bạn Nam đang đá bóng.#hd', 'Mái tóc của bà bạc trắng.#dd', 'Em là học sinh lớp 2.#gt', 'Chú mèo đang rình chuột.#hd', 'Bầu trời hôm nay rất xanh.#dd',
            'Hà Nội là thủ đô của nước ta.#gt', 'Bố tưới cây ngoài vườn.#hd', 'Chiếc cặp của em rất nhẹ.#dd', 'Bạn Lan là lớp trưởng lớp em.#gt', 'Các bạn nhảy dây trên sân trường.#hd', 'Đôi mắt em bé tròn xoe.#dd',
            'Hoa sen là loài hoa em yêu nhất.#gt', 'Bà kể chuyện cho cháu nghe.#hd', 'Dòng suối trong vắt.#dd', 'Ông nội em là thợ mộc.#gt', 'Đàn chim bay về tổ.#hd', 'Quả ớt này rất cay.#dd',
            'Chó là con vật trung thành.#gt', 'Cô giáo viết chữ lên bảng.#hd', 'Cánh đồng lúa rộng mênh mông.#dd', 'Đây là trường của em.#gt', 'Chị Hoa nấu cơm giúp mẹ.#hd', 'Bạn Minh rất chăm chỉ.#dd',
            'Món quà em thích nhất là quyển truyện.#gt', 'Bác nông dân gặt lúa.#hd', 'Tiếng sáo diều rất du dương.#dd', 'Người bạn thân của em là Mai.#gt', 'Gà mẹ dẫn đàn con đi kiếm mồi.#hd', 'Bộ lông của chú thỏ trắng như bông.#dd',
        ],
        // Trong ngoặc là dấu câu đúng, xem MARKS.
        'dau_cau' => [
            'Bạn tên là gì[?]', 'Em là học sinh lớp 2[.]', 'Ôi, bông hoa đẹp quá[!]', 'Em thích cam[,] táo và chuối.', 'Mấy giờ thì con đi học[?]', 'Mẹ em đang nấu cơm[.]',
            'A, bố về rồi[!]', 'Trong cặp có sách[,] vở và bút.', 'Quyển truyện này của ai[?]', 'Nhà em có bốn người[.]', 'Trời ơi, con mèo con dễ thương quá[!]', 'Mai[,] Lan và Hoa là bạn thân.',
            'Vì sao trời lại mưa[?]', 'Buổi sáng, em đi học cùng chị[.]', 'Bức tranh của bạn đẹp quá[!]', 'Vườn nhà bà trồng rau[,] hoa và cây ăn quả.', 'Hôm nay là thứ mấy[?]', 'Ông em trồng một cây bưởi[.]',
            'Ôi, nóng quá[!]', 'Bạn Nam chăm chỉ[,] thông minh và tốt bụng.', 'Con đã làm bài tập chưa[?]', 'Con chó nhà em có bộ lông màu vàng[.]', 'Hoan hô, đội mình thắng rồi[!]', 'Buổi tối[,] cả nhà cùng xem ti vi.',
            'Ai là người trồng cây này[?]', 'Lớp em có ba mươi bạn[.]', 'Ôi chao, biển rộng quá[!]', 'Chim hót[,] hoa nở khắp vườn.', 'Bạn có muốn đi chơi với tớ không[?]', 'Chủ nhật, cả nhà em về quê[.]',
            'Mùa hè[,] em được đi biển.', 'Nhà bạn ở đâu[?]',
        ],
    ];

    /** Lời hỏi hiện phía trên đề. */
    private const array ASKS = [
        'tu_loai' => 'Đây là từ chỉ gì?',
        'kieu_cau' => 'Đây là kiểu câu nào?',
        'dau_cau' => 'Đặt dấu câu nào vào ô trống?',
    ];

    private const array LABELS = [
        'tu_loai' => ['sv' => 'từ chỉ sự vật', 'hd' => 'từ chỉ hoạt động', 'dd' => 'từ chỉ đặc điểm'],
        'kieu_cau' => ['gt' => 'câu giới thiệu', 'hd' => 'câu nêu hoạt động', 'dd' => 'câu nêu đặc điểm'],
    ];

    private const array MARKS = ['.' => 'Dấu chấm  .', ',' => 'Dấu phẩy  ,', '?' => 'Dấu chấm hỏi  ?', '!' => 'Dấu chấm than  !'];

    /**
     * @return array{prompt: string, answer: string, choices: list<string>, solution: string, ask: string|null}|null null khi không có câu này
     */
    public static function find(string $skill, int $index): ?array
    {
        $item = self::ITEMS[$skill][$index] ?? null;

        if ($item === null) {
            return null;
        }

        $ask = self::ASKS[$skill] ?? null;

        if (isset(self::LABELS[$skill])) {
            [$text, $label] = explode('#', $item);
            $answer = self::LABELS[$skill][$label];

            return ['prompt' => $text, 'answer' => $answer, 'choices' => array_values(self::LABELS[$skill]), 'solution' => "{$text} → {$answer}", 'ask' => $ask];
        }

        if (preg_match('/^(.*)\[([^\]]+)\](.*)$/u', $item, $parts) !== 1) {
            return null;
        }

        [, $before, $inside, $after] = $parts;

        if ($skill === 'dau_cau') {
            return ['prompt' => "{$before} ▢{$after}", 'answer' => self::MARKS[$inside], 'choices' => array_values(self::MARKS), 'solution' => $before.$inside.$after, 'ask' => $ask];
        }

        $choices = explode('|', $inside);
        $answer = $choices[0];
        // Xếp theo bảng chữ cái để vị trí không lộ đáp án.
        sort($choices, SORT_STRING);

        return ['prompt' => $before.'…'.$after, 'answer' => $answer, 'choices' => $choices, 'solution' => $before.$answer.$after, 'ask' => $ask];
    }
}
