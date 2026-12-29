<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use Random\Randomizer;

/**
 * Truyện ngắn tự viết cho con đọc trong app (document/11-goc-cua-con.md mục 11), không chép của ai; "Thỏ và Rùa"
 * và "Bó đũa" kể lại truyện dân gian bằng lời của app. Mỗi trang gồm hình và một, hai câu, cuối truyện có ba câu đọc
 * hiểu, đáp án đúng đứng đầu. Mã truyện được lưu lại khi con đọc xong nên không đổi và không xóa.
 */
final class StoryShelf
{
    public const array STORIES = [
        'hat_dau' => ['topic' => 'Tình bạn, lòng tốt', 'title' => 'Hạt đậu ngủ quên', 'cover' => '🌱', 'question' => 'Vì sao Hạt Đậu không sợ bóng tối nữa?', 'quiz' => [
            ['Ai đã xới đất cho Hạt Đậu?', ['Bác Giun Đất', 'Ông Mặt Trời', 'Cô Mưa']],
            ['Lúc đầu Hạt Đậu cảm thấy thế nào?', ['Lo lắng', 'Tức giận', 'Buồn ngủ']],
            ['Khi nở hoa, cây đậu đã nói gì với đất?', ['Lời cảm ơn', 'Lời xin lỗi', 'Lời tạm biệt']],
        ], 'pages' => [
            ['🌰💤', 'Hạt Đậu nằm ngủ trong lòng đất. Xung quanh tối om và im ắng.'],
            ['🌧️', 'Tí tách, tí tách! Mưa xuân gõ cửa: "Dậy đi bạn ơi, trời ấm rồi!"'],
            ['🌰😟', 'Hạt Đậu lo lắng: "Trên kia có gì? Tớ sợ lắm."'],
            ['🪱', 'Bác Giun Đất bò ngang, mỉm cười: "Cháu cứ vươn lên từng chút một. Bác xới đất cho mềm nhé."'],
            ['🌱☀️', 'Hạt Đậu vươn vai. Một mầm xanh bé xíu nhô lên, gặp ngay ông Mặt Trời ấm áp.'],
            ['🌿🌸', 'Ít lâu sau, cây đậu nở hoa. Cây cúi xuống thì thầm với đất: "Cảm ơn bác Giun, cảm ơn cô Mưa!"'],
        ]],
        'chiec_o' => ['topic' => 'Tình bạn, lòng tốt', 'title' => 'Chiếc ô của Nhím', 'cover' => '🦔', 'question' => 'Nếu là Nhím, con sẽ làm gì khi gặp các bạn bị ướt?', 'quiz' => [
            ['Chiếc ô của Nhím màu gì?', ['Màu đỏ', 'Màu xanh', 'Màu vàng']],
            ['Ai đứng run dưới gốc cây?', ['Thỏ', 'Ếch', 'Chuột']],
            ['Nhím nhận ra chiếc ô đẹp nhất khi nào?', ['Khi có bạn đi cùng', 'Khi được giữ thật mới', 'Khi trời nắng to']],
        ], 'pages' => [
            ['🦔☂️', 'Nhím có một chiếc ô đỏ rất đẹp. Nhím giữ ô cẩn thận, không cho ai mượn.'],
            ['🌧️🐰', 'Một hôm trời đổ mưa. Thỏ đứng run dưới gốc cây, hai tai ướt sũng.'],
            ['🦔💭', 'Nhím đi qua, rồi dừng lại. Nhím nghĩ: "Ô rộng thế này, một mình mình che thì phí quá."'],
            ['🦔☂️🐰', '"Vào đây với tớ!" Nhím gọi. Hai bạn đi sát bên nhau, vừa đi vừa hát.'],
            ['🐸🐭', 'Dọc đường, Ếch và Chuột cũng chui vào. Chiếc ô chật ních mà ai cũng cười.'],
            ['🌈', 'Mưa tạnh, cầu vồng hiện ra. Nhím nhận ra chiếc ô đẹp nhất là khi có bạn đi cùng.'],
        ]],
        'dom_dom' => ['topic' => 'Tình bạn, lòng tốt', 'title' => 'Đom Đóm tìm đèn', 'cover' => '✨', 'question' => 'Đom Đóm đã giúp Kiến Con bằng cách nào?', 'quiz' => [
            ['Vì sao Đom Đóm buồn?', ['Vì đèn của mình bé quá', 'Vì bị lạc đường', 'Vì trời mưa']],
            ['Ai bị lạc đường về tổ?', ['Kiến Con', 'Ông Trăng', 'Đom Đóm']],
            ['Đom Đóm bay thế nào để soi đường?', ['Bay thật thấp', 'Bay thật cao', 'Bay thật nhanh']],
        ], 'pages' => [
            ['🌙', 'Đêm xuống, cả khu vườn chìm trong bóng tối.'],
            ['🪲', 'Đom Đóm Nhỏ buồn thiu: "Đèn của mình bé quá, chẳng bằng ông Trăng."'],
            ['🐜😢', 'Bỗng có tiếng khóc. Kiến Con bị lạc, không thấy đường về tổ.'],
            ['🪲✨', '"Đi theo tớ nhé!" Đom Đóm bật đèn, bay thật thấp, soi từng viên sỏi, từng ngọn cỏ.'],
            ['🐜🏠', 'Đến cửa tổ, Kiến Con reo lên: "Ông Trăng ở xa quá. Đèn của bạn mới soi được lối nhỏ này!"'],
            ['🪲💛', 'Đom Đóm bay về, chiếc đèn bé xíu sáng hơn mọi ngày.'],
        ]],
        'rua_ve_tranh' => ['topic' => 'Bài học hay', 'title' => 'Rùa vẽ mùa hè', 'cover' => '🐢', 'question' => 'Vì sao tranh của Rùa lại đẹp như vậy?', 'quiz' => [
            ['Lớp học trong rừng thi gì?', ['Vẽ mùa hè', 'Chạy nhanh', 'Hát hay']],
            ['Tranh của Rùa vẽ gì?', ['Một bông hoa hướng dương', 'Một cánh rừng', 'Ông mặt trời']],
            ['Cô Cú nhìn thấy gì trên cánh hoa?', ['Giọt sương', 'Con ong', 'Chiếc lá']],
        ], 'pages' => [
            ['🐢🎨', 'Lớp học trong rừng thi vẽ mùa hè. Rùa cầm bút, vẽ thật chậm.'],
            ['🐿️💨', 'Sóc vẽ xong đầu tiên: "Rùa ơi, bạn chậm quá, sắp hết giờ rồi!"'],
            ['🐢🌻', 'Rùa vẫn nhìn kỹ từng cánh hoa, đếm từng cái lá rồi mới tô.'],
            ['⏳', 'Hết giờ, tranh của Rùa chỉ có một bông hoa hướng dương.'],
            ['🦉', 'Cô Cú đeo kính, ngắm thật lâu: "Cô nhìn thấy cả giọt sương trên cánh hoa này!"'],
            ['🐿️🐢', 'Sóc chạy lại: "Bạn dạy tớ nhìn kỹ như bạn nhé!" Rùa gật đầu, chậm rãi mỉm cười.'],
        ]],
        'con_dieu' => ['topic' => 'Gia đình và trường lớp', 'title' => 'Con diều của hai anh em', 'cover' => '🪁', 'question' => 'Khi làm hỏng đồ của người khác, con sẽ nói gì?', 'quiz' => [
            ['Con diều của Bi có hình gì?', ['Con cá', 'Con chim', 'Con bướm']],
            ['Diều bị rách vì đâu?', ['Vướng vào bụi tre', 'Rơi xuống ao', 'Bị mưa ướt']],
            ['Hai anh em đã làm gì với con diều?', ['Dán lại và thêm đuôi dài', 'Vứt đi', 'Nhờ ông làm cái mới']],
        ], 'pages' => [
            ['👦🪁', 'Bi được ông làm cho một con diều giấy hình con cá.'],
            ['👧', 'Em Na xin thả thử. Gió mạnh quá, diều vướng vào bụi tre, rách một góc.'],
            ['👧😢', 'Na sợ lắm nhưng vẫn chạy về nói: "Anh ơi, em làm rách diều của anh rồi. Em xin lỗi."'],
            ['👦💭', 'Bi đang định giận. Nhưng thấy em mắt đỏ hoe, Bi hít một hơi thật sâu.'],
            ['✂️📄', '"Mình cùng dán lại nhé!" Hai anh em cắt giấy, dán thêm cho con cá một cái đuôi thật dài.'],
            ['🪁☁️', 'Chiều hôm ấy, con diều đuôi dài bay cao hơn cả hôm qua.'],
        ]],
        'cho_que' => ['topic' => 'Gia đình và trường lớp', 'title' => 'Sáng đi chợ với bà', 'cover' => '🧺', 'question' => 'Con đã từng đi chợ với ai? Con nhớ nhất điều gì?', 'quiz' => [
            ['Bạn nhỏ đi chợ với ai?', ['Với bà', 'Với mẹ', 'Với chị']],
            ['Bạn nhỏ tự trả tiền mua gì?', ['Mớ rau', 'Con cá', 'Quả cà chua']],
            ['Bạn nhỏ chia bánh rán như thế nào?', ['Đưa bà nửa to', 'Ăn hết một mình', 'Đưa bà nửa nhỏ']],
        ], 'pages' => [
            ['🐓🌅', 'Gà vừa gáy, bà đã gọi: "Dậy đi chợ với bà nào!"'],
            ['🧺👵', 'Bà đi trước, chiếc làn đung đưa. Tớ đi sau, tay nắm vạt áo bà.'],
            ['🥬🍅', 'Chợ đông vui quá! Rau còn đọng sương, cà chua đỏ mọng xếp thành hàng.'],
            ['🐟', 'Tớ chỉ vào chậu cá. Một con quẫy mạnh, nước bắn cả lên mũi tớ.'],
            ['👵💰', 'Bà cho tớ tự trả tiền mớ rau. Tớ đếm đi đếm lại, cô bán hàng khen tớ giỏi.'],
            ['🍡', 'Trên đường về, bà mua cho tớ một chiếc bánh rán. Tớ bẻ đôi, nửa to đưa bà.'],
        ]],
        'tho_rua' => ['topic' => 'Bài học hay', 'title' => 'Thỏ và Rùa chạy thi', 'cover' => '🐇', 'question' => 'Con thích Thỏ hay Rùa hơn? Vì sao?', 'quiz' => [
            ['Thỏ và Rùa chạy thi tới đâu?', ['Tới gốc đa', 'Tới bờ suối', 'Tới chân núi']],
            ['Thỏ làm gì giữa cuộc thi?', ['Nằm ngủ', 'Ăn cà rốt', 'Đợi Rùa']],
            ['Vì sao Rùa thắng?', ['Vì Rùa đi đều, không nghỉ', 'Vì Rùa chạy nhanh hơn', 'Vì Rùa đi đường tắt']],
        ], 'pages' => [
            ['🐇💨', 'Thỏ chạy rất nhanh. Gặp Rùa, Thỏ cười to: "Cậu bò chậm thế kia thì đến bao giờ!"'],
            ['🐢', 'Rùa bình tĩnh đáp: "Mình cùng chạy thi tới gốc đa nhé!"'],
            ['🏁', 'Cuộc thi bắt đầu. Thỏ vọt đi, thoáng cái đã bỏ Rùa lại rất xa.'],
            ['🐇😴', 'Thỏ nghĩ: "Còn lâu Rùa mới tới." Thế là Thỏ nằm dưới bóng cây, ngủ một giấc ngon lành.'],
            ['🐢👣', 'Rùa không nghỉ. Từng bước, từng bước một, Rùa cứ đi về phía gốc đa.'],
            ['🏆🐢', 'Thỏ giật mình tỉnh dậy, chạy thật nhanh. Nhưng Rùa đã đứng ở đích, mỉm cười chờ bạn.'],
        ]],
        'bo_dua' => ['topic' => 'Bài học hay', 'title' => 'Bó đũa của cha', 'cover' => '🥢', 'question' => 'Con và anh chị em hoặc bạn bè đã giúp nhau việc gì?', 'quiz' => [
            ['Vì sao người cha buồn?', ['Vì các con hay cãi nhau', 'Vì nhà hết gạo', 'Vì bó đũa bị gãy']],
            ['Người cha bẻ gãy đũa bằng cách nào?', ['Bẻ từng chiếc một', 'Dùng dao chặt', 'Nhờ người khác bẻ']],
            ['Câu chuyện khuyên anh em điều gì?', ['Phải đoàn kết', 'Phải khỏe mạnh', 'Phải ăn nhiều']],
        ], 'pages' => [
            ['👨‍👧‍👦', 'Ngày xưa, có một người cha rất buồn vì các con hay cãi nhau.'],
            ['🥢', 'Một hôm, ông đặt bó đũa lên bàn: "Ai bẻ gãy được bó đũa này, cha sẽ thưởng."'],
            ['💪😣', 'Người anh cả bẻ, người em út bẻ, ai cũng đỏ mặt tía tai mà bó đũa vẫn nguyên.'],
            ['👴✨', 'Người cha cởi bó đũa ra, thong thả bẻ từng chiếc. Chiếc nào cũng gãy rất dễ.'],
            ['💡', 'Các con reo lên: "Cha ơi, bẻ từng chiếc thì dễ quá!"'],
            ['🤝', 'Người cha gật đầu: "Đúng thế. Các con chia rẽ thì yếu, đoàn kết thì mạnh." Từ đó, anh em rất thương yêu nhau.'],
        ]],
        'heo_dat' => ['topic' => 'Bài học hay', 'title' => 'Chú heo đất của Bông', 'cover' => '🐷', 'question' => 'Con muốn để dành tiền để làm gì?', 'quiz' => [
            ['Ai tặng Bông chú heo đất?', ['Ông', 'Mẹ', 'Cô giáo']],
            ['Chiếc áo mưa của ai bị rách?', ['Em Tôm', 'Bông', 'Ông']],
            ['Bông dùng tiền trong heo đất để làm gì?', ['Mua áo mưa cho em', 'Mua kẹo', 'Mua heo đất mới']],
        ], 'pages' => [
            ['🐷🎁', 'Sinh nhật Bông, ông tặng một chú heo đất màu hồng, bụng tròn xoe.'],
            ['💰', 'Mỗi lần được cho tiền ăn quà, Bông bớt lại một ít, bỏ vào bụng heo. "Keng!"'],
            ['🍭🤔', 'Đi qua hàng kẹo, Bông rất thèm. Bông tự nhủ: "Hôm nay mình đã ăn quà rồi, để dành cho heo vậy."'],
            ['🌧️👧', 'Mùa mưa đến. Bông thấy chiếc áo mưa của em Tôm đã rách một mảng to.'],
            ['🔨🐷', 'Bông xin phép mẹ đập heo. Tiền lẻ xếp thành một chồng cao.'],
            ['🧥😊', 'Em Tôm có áo mưa mới, nhảy tưng tưng. Bông thấy vui hơn cả được ăn mười cây kẹo.'],
        ]],
        'ban_moi' => ['topic' => 'Tình bạn, lòng tốt', 'title' => 'Người bạn mới', 'cover' => '🎒', 'question' => 'Nếu lớp con có bạn mới, con sẽ làm gì đầu tiên?', 'quiz' => [
            ['Bạn Mây chuyển đến từ đâu?', ['Từ miền núi', 'Từ miền biển', 'Từ nước ngoài']],
            ['Ai là người đầu tiên rủ Mây chơi?', ['An', 'Cô giáo', 'Lớp trưởng']],
            ['Mây kể cho các bạn nghe chuyện gì?', ['Chuyện hái mận', 'Chuyện đi biển', 'Chuyện xem phim']],
        ], 'pages' => [
            ['👩‍🏫', 'Sáng thứ Hai, cô giáo dắt vào lớp một bạn gái tóc tết hai bên. "Đây là bạn Mây, mới chuyển từ miền núi về."'],
            ['👧😳', 'Mây cúi mặt, nói rất nhỏ. Mấy bạn cuối lớp thì thầm: "Bạn ấy nói giọng lạ quá!"'],
            ['🪑', 'Giờ ra chơi, Mây ngồi một mình. An cầm quả bóng, đứng nhìn một lúc.'],
            ['⚽🤝', 'An chạy lại: "Cậu chơi chuyền bóng với tớ không?" Mây ngẩng lên, mắt sáng rỡ.'],
            ['⛰️🗣️', 'Vừa chơi, Mây vừa kể chuyện hái mận, chuyện mây bay vào tận trong nhà. Cả lớp xúm lại nghe.'],
            ['👧👦', 'Tan học, ai cũng vẫy tay: "Mai gặp lại nhé, Mây!"'],
        ]],
        'banh_chung' => ['topic' => 'Gia đình và trường lớp', 'title' => 'Nồi bánh chưng đêm cuối năm', 'cover' => '🎍', 'question' => 'Tết nhà con thường làm món gì? Con giúp được việc gì?', 'quiz' => [
            ['Bánh chưng được gói bằng lá gì?', ['Lá dong', 'Lá sen', 'Lá bàng']],
            ['Ông kể chuyện về ai?', ['Lang Liêu', 'Thánh Gióng', 'Thạch Sanh']],
            ['Tít biếu ai chiếc bánh nhỏ của mình?', ['Cụ', 'Bà', 'Bố']],
        ], 'pages' => [
            ['🍃', 'Hai mươi tám Tết, bà trải chiếu giữa sân. Lá dong xanh mướt, gạo nếp trắng tinh.'],
            ['👵🍚', 'Bà xếp lá thành hình vuông, đổ gạo, rải đậu xanh, đặt miếng thịt vào giữa.'],
            ['👦💚', 'Tít xin gói một chiếc bé xíu. Chiếc bánh hơi méo, bà bảo: "Bánh này có duyên nhất!"'],
            ['🔥🌙', 'Tối đến, bố nhóm lửa. Cả nhà ngồi quanh nồi bánh, nghe củi nổ tí tách.'],
            ['📖', 'Ông kể chuyện chàng Lang Liêu nghèo mà hiếu thảo, làm bánh chưng dâng vua cha.'],
            ['🎁', 'Sáng ra, bánh chín thơm lừng. Tít mang chiếc bánh méo của mình lên biếu cụ. Cụ cười móm mém.'],
        ]],
        'den_ong_sao' => ['topic' => 'Gia đình và trường lớp', 'title' => 'Chiếc đèn ông sao', 'cover' => '⭐', 'question' => 'Trung thu vừa rồi con đã làm gì?', 'quiz' => [
            ['Đèn ông sao có mấy cánh?', ['Năm cánh', 'Bốn cánh', 'Sáu cánh']],
            ['Khi cánh sao bị nhăn, bố khuyên Na làm gì?', ['Gỡ ra làm lại từ từ', 'Bỏ đi', 'Mua đèn mới']],
            ['Vì sao Na hãnh diện?', ['Vì đèn do hai bố con tự làm', 'Vì đèn đắt tiền', 'Vì đèn biết hát']],
        ], 'pages' => [
            ['🌕', 'Sắp đến rằm tháng Tám. Cửa hàng đầy đèn nhấp nháy, biết hát.'],
            ['👨🎋', 'Bố không mua đèn. Bố mang về mấy thanh tre: "Năm nay bố con mình tự làm nhé!"'],
            ['⭐✂️', 'Bố vót tre, buộc thành ngôi sao năm cánh. Na dán giấy bóng đỏ, giấy bóng vàng.'],
            ['😟', 'Dán vội quá, một cánh sao bị nhăn. Na định bỏ, bố bảo: "Mình gỡ ra, làm lại từ từ."'],
            ['🕯️', 'Đêm rằm, Na rước đèn đi đầu. Ánh nến lung linh qua lớp giấy bóng.'],
            ['🥰', 'Các bạn hỏi: "Đèn mua ở đâu mà đẹp thế?" Na hãnh diện: "Tớ với bố tự làm đấy!"'],
        ]],
        'di_lac' => ['topic' => 'Gia đình và trường lớp', 'title' => 'Tí bị lạc trong siêu thị', 'cover' => '🛒', 'question' => 'Nếu bị lạc, con sẽ tìm ai giúp? Con có nhớ số điện thoại của bố mẹ không?', 'quiz' => [
            ['Khi bị lạc, Tí làm gì đầu tiên?', ['Đứng yên và nhớ lời mẹ dặn', 'Chạy ra ngoài đường', 'Khóc thật to']],
            ['Tí làm gì khi người lạ rủ đi theo?', ['Từ chối', 'Đi theo ngay', 'Cho xem đồ chơi']],
            ['Tí nhờ ai giúp?', ['Cô nhân viên siêu thị', 'Một bạn nhỏ', 'Người lạ']],
        ], 'pages' => [
            ['🛒', 'Chủ nhật, Tí đi siêu thị với mẹ. Tí mải ngắm mấy con khủng long đồ chơi.'],
            ['😨', 'Quay lại, Tí không thấy mẹ đâu! Tim Tí đập thình thịch.'],
            ['🧠', 'Tí nhớ lời mẹ dặn: "Nếu bị lạc, con đứng yên, đừng chạy lung tung, đừng ra khỏi cửa."'],
            ['🙅', 'Một người lạ bảo: "Đi theo chú, chú dẫn ra ngoài tìm mẹ." Tí lắc đầu: "Cháu không đi theo người lạ ạ."'],
            ['👮‍♀️', 'Tí nhìn quanh, thấy cô nhân viên mặc đồng phục ở quầy thu ngân. Tí đến nói tên mình và số điện thoại của mẹ.'],
            ['📢🤗', 'Loa siêu thị vang lên. Mẹ chạy tới ôm chầm lấy Tí: "Con mẹ giỏi quá!"'],
        ]],
        'rang_sua' => ['topic' => 'Gia đình và trường lớp', 'title' => 'Chiếc răng lung lay', 'cover' => '🦷', 'question' => 'Con đã thay mấy chiếc răng rồi? Con giữ răng sạch thế nào?', 'quiz' => [
            ['Chiếc răng lung lay của Bin là răng gì?', ['Răng sữa', 'Răng giả', 'Răng khôn']],
            ['Vì sao răng sữa rụng?', ['Để răng mới mọc lên', 'Vì Bin ăn táo', 'Vì Bin đánh răng']],
            ['Mẹ dặn Bin điều gì?', ['Đánh răng sáng, tối', 'Không được cười', 'Không ăn cơm']],
        ], 'pages' => [
            ['🦷', 'Sáng nay, Bin cắn miếng táo và thấy một chiếc răng cửa lung lay.'],
            ['😱', 'Bin hốt hoảng: "Mẹ ơi, răng con hỏng rồi!"'],
            ['👩😊', 'Mẹ cười: "Răng sữa đấy con ạ. Nó rụng để nhường chỗ cho răng mới mọc lên, cứng và to hơn."'],
            ['🪥', 'Mẹ dặn Bin không lấy tay bẩn sờ vào răng, và nhớ đánh răng sáng, tối.'],
            ['🍚', 'Ba hôm sau, đang ăn cơm, chiếc răng rơi ra bé như hạt gạo. Bin chẳng thấy đau mấy.'],
            ['😁', 'Bin soi gương, cười toe toét. Chỗ trống bé xíu ấy đang chờ một chiếc răng mới.'],
        ]],
        'giot_nuoc' => ['topic' => 'Khám phá', 'title' => 'Giọt Nước đi du lịch', 'cover' => '💧', 'question' => 'Con kể lại chuyến đi của Giọt Nước được không?', 'quiz' => [
            ['Nhờ đâu Giọt Nước bay được lên trời?', ['Nhờ nắng ấm của Mặt Trời', 'Nhờ con chim', 'Nhờ cơn gió thổi mạnh']],
            ['Trên cao, các giọt nước tụ lại thành gì?', ['Đám mây', 'Cầu vồng', 'Ngôi sao']],
            ['Cuối cùng Giọt Nước về đâu?', ['Về biển', 'Về sa mạc', 'Lên Mặt Trăng']],
        ], 'pages' => [
            ['🌊💧', 'Giọt Nước Tí Xíu sống ở biển. Tí Xíu ao ước được bay lên trời.'],
            ['☀️⬆️', 'Ông Mặt Trời chiếu nắng ấm. Tí Xíu nhẹ bỗng, biến thành hơi nước rồi bay lên cao.'],
            ['☁️', 'Trên cao lạnh quá! Tí Xíu và các bạn đứng sát vào nhau, thành một đám mây trắng.'],
            ['🌧️', 'Mây mỗi lúc một nặng, một xám. "Nhảy thôi!" Thế là Tí Xíu thành giọt mưa.'],
            ['🌾', 'Tí Xíu rơi xuống cánh đồng, tưới mát cây lúa, rồi chảy vào con suối nhỏ.'],
            ['🏞️🌊', 'Suối chảy ra sông, sông chảy ra biển. Tí Xíu về nhà rồi, và lại chuẩn bị cho chuyến đi sau!'],
        ]],
        'ong_mat' => ['topic' => 'Khám phá', 'title' => 'Ong Vàng đi làm', 'cover' => '🐝', 'question' => 'Con biết thêm điều gì về loài ong?', 'quiz' => [
            ['Ong hút mật ở đâu?', ['Ở bông hoa', 'Ở lá cây', 'Ở dòng suối']],
            ['Ong chỉ đường cho bạn bằng cách nào?', ['Nhảy múa', 'Hát', 'Viết thư']],
            ['Ong giúp gì cho cây?', ['Mang phấn hoa để cây kết quả', 'Tưới nước cho cây', 'Bắt sâu cho cây']],
        ], 'pages' => [
            ['🐝🌅', 'Trời vừa sáng, Ong Vàng đã bay khỏi tổ. Hôm nay là ngày đầu Ong Vàng đi tìm mật.'],
            ['🌼', 'Ong Vàng đậu xuống bông cúc, thò chiếc vòi nhỏ hút mật ngọt.'],
            ['🟡', 'Phấn hoa dính đầy chân Ong Vàng. Bay sang bông khác, Ong Vàng làm rơi lại một ít.'],
            ['🍎', 'Nhờ thế mà hoa kết thành quả. Bác Cây Táo nói: "Cảm ơn cháu nhé!"'],
            ['💃', 'Về tổ, Ong Vàng nhảy một điệu múa để chỉ đường cho các bạn tới vườn hoa.'],
            ['🍯', 'Cả đàn cùng góp mật. Để có một thìa mật ong, rất nhiều chú ong phải làm việc chăm chỉ.'],
        ]],
        'trang_khuyet' => ['topic' => 'Khám phá', 'title' => 'Vì sao trăng lúc tròn lúc khuyết?', 'cover' => '🌙', 'question' => 'Tối nay con nhìn thử xem trăng hình gì nhé?', 'quiz' => [
            ['Ông dùng gì để làm Mặt Trời?', ['Đèn pin', 'Quả bóng', 'Cây nến']],
            ['Mặt Trăng sáng nhờ đâu?', ['Nhờ Mặt Trời chiếu vào', 'Tự nó phát sáng', 'Nhờ các ngôi sao']],
            ['Vì sao ta thấy trăng khuyết?', ['Vì chỉ thấy một phần sáng', 'Vì trăng bị cắn mất', 'Vì trăng nhỏ đi']],
        ], 'pages' => [
            ['🌙', 'Tối mùng ba, Bo thấy trăng mỏng như lưỡi liềm. Bo hỏi: "Ai cắn mất mặt trăng rồi ạ?"'],
            ['👴🔦', 'Ông cười, tắt đèn, lấy đèn pin và một quả bóng trắng. "Đèn pin là Mặt Trời, quả bóng là Mặt Trăng."'],
            ['⚪', 'Ông chiếu đèn. Một nửa quả bóng sáng, nửa kia tối. "Mặt Trăng không tự sáng, nó được Mặt Trời chiếu sáng."'],
            ['🔄', 'Bo đứng giữa, ông cầm bóng đi một vòng quanh Bo. Lúc thì Bo thấy cả phần sáng, lúc chỉ thấy một chút.'],
            ['🌕', '"A, cháu hiểu rồi! Trăng vẫn tròn, chỉ là mình nhìn thấy phần sáng nhiều hay ít thôi!"'],
            ['📅', 'Từ hôm ấy, tối nào Bo cũng ra sân, vẽ lại hình mặt trăng vào sổ.'],
        ]],
        'cay_bang' => ['topic' => 'Khám phá', 'title' => 'Cây bàng bốn mùa', 'cover' => '🌳', 'question' => 'Con thích cây bàng vào mùa nào nhất?', 'quiz' => [
            ['Mùa hè, lá bàng to bằng gì?', ['Cái quạt', 'Cái nón', 'Bàn tay']],
            ['Lá bàng chuyển sang màu đỏ vào mùa nào?', ['Mùa đông', 'Mùa xuân', 'Mùa hè']],
            ['Vì sao cây rụng lá?', ['Để dành sức', 'Vì cây chết', 'Vì bị sâu ăn']],
        ], 'pages' => [
            ['🌱', 'Mùa xuân, cây bàng đầu ngõ nảy những búp non xanh mơn mởn như ngọn nến.'],
            ['🌳☀️', 'Mùa hè, lá bàng to bằng cái quạt. Bọn trẻ ngồi chơi ô ăn quan dưới bóng mát.'],
            ['🟡', 'Mùa thu, quả bàng chín vàng. Tớ nhặt một quả, mùi thơm dịu nhẹ.'],
            ['🍂', 'Mùa đông, lá chuyển sang màu đỏ, rồi rụng dần theo gió.'],
            ['❄️🌳', 'Cây trơ cành. Tớ lo lắng hỏi: "Bà ơi, cây chết rồi ạ?"'],
            ['👵🌱', 'Bà bảo: "Cây rụng lá để dành sức đấy. Cháu cứ chờ xem!" Quả nhiên, xuân về, cây lại đầy búp non.'],
        ]],
    ];

    /**
     * @return array{topic: string, title: string, cover: string, question: string, quiz: list<array{string, list<string>}>, pages: list<array{string, string}>}|null
     */
    public static function find(string $key): ?array
    {
        return self::STORIES[$key] ?? null;
    }

    /**
     * Câu đọc hiểu gửi xuống trang: các lựa chọn đã xáo, kèm vị trí đúng. Phần này không cho sao và không lưu kết quả,
     * nên chấm ngay trên máy của con.
     *
     * @return list<array{question: string, choices: list<string>, answer: int}>
     */
    public static function quiz(string $key, Randomizer $random): array
    {
        return array_map(function (array $item) use ($random): array {
            [$question, $choices] = $item;
            $shuffled = $random->shuffleArray($choices);

            return ['question' => $question, 'choices' => $shuffled, 'answer' => (int) array_search($choices[0], $shuffled, true)];
        }, self::STORIES[$key]['quiz'] ?? []);
    }
}
