<?php

declare(strict_types=1);

namespace App\Domain\Kids;

/**
 * Mẫu câu toán có lời văn (document/11-goc-cua-con.md D8), {a} và {b} là hai số của phép tính. Số liệu phải hợp
 * lý với mọi số sinh ra: cộng, trừ tới 99; nhân, chia có một số là 2 hoặc 5.
 *
 * Mã câu hỏi là vị trí trong danh sách và được lưu trong kết quả của con, nên CHỈ thêm vào cuối.
 */
final class WordProblems
{
    public const array TEMPLATES = [
        'add' => [
            'Mai có {a} cái kẹo, mẹ cho thêm {b} cái. Hỏi Mai có tất cả bao nhiêu cái kẹo?',
            'Trên sân có {a} con gà và {b} con vịt. Hỏi trên sân có tất cả bao nhiêu con?',
            'Buổi sáng lớp em hái {a} quả cam, buổi chiều hái {b} quả. Hỏi cả ngày hái được bao nhiêu quả cam?',
            'Nam có {a} viên bi, Việt có nhiều hơn Nam {b} viên. Hỏi Việt có bao nhiêu viên bi?',
            'Bao gạo cân nặng {a} kg, bao ngô cân nặng {b} kg. Hỏi cả hai bao cân nặng bao nhiêu ki-lô-gam?',
            'Thùng thứ nhất có {a} lít nước, thùng thứ hai có {b} lít nước. Hỏi cả hai thùng có bao nhiêu lít nước?',
            'Sợi dây đỏ dài {a} cm, sợi dây xanh dài hơn sợi dây đỏ {b} cm. Hỏi sợi dây xanh dài bao nhiêu xăng-ti-mét?',
            'Trong vườn có {a} cây chuối, bác Tư trồng thêm {b} cây nữa. Hỏi trong vườn có tất cả bao nhiêu cây chuối?',
            'Hôm qua Hà đọc {a} trang sách, hôm nay Hà đọc {b} trang. Hỏi cả hai ngày Hà đọc bao nhiêu trang sách?',
            'Tổ Một gom được {a} vỏ chai để tái chế, tổ Hai gom được {b} vỏ chai. Hỏi cả hai tổ gom được bao nhiêu vỏ chai?',
            'Bến xe có {a} ô tô, có thêm {b} ô tô vào bến. Hỏi bến xe có tất cả bao nhiêu ô tô?',
            'Sau khi cho bạn {b} tấm thẻ, Tuấn còn {a} tấm. Hỏi lúc đầu Tuấn có bao nhiêu tấm thẻ?',
            'Cửa hàng bán được {a} quyển vở kẻ ngang và {b} quyển vở ô li. Hỏi cửa hàng bán được tất cả bao nhiêu quyển vở?',
            'Đàn cò có {a} con đậu trên cây, {b} con đang bay tới. Hỏi đàn cò có tất cả bao nhiêu con?',
        ],
        'sub' => [
            'Lan có {a} cái nhãn vở, Lan cho bạn {b} cái. Hỏi Lan còn lại bao nhiêu cái nhãn vở?',
            'Trong rổ có {a} quả trứng, bà lấy ra {b} quả. Hỏi trong rổ còn bao nhiêu quả trứng?',
            'Anh gấp được {a} con hạc, em gấp được ít hơn anh {b} con. Hỏi em gấp được bao nhiêu con hạc?',
            'Quyển truyện có {a} trang, Minh đã đọc {b} trang. Hỏi Minh còn phải đọc bao nhiêu trang?',
            'Trên cây có {a} con chim, {b} con bay đi. Hỏi trên cây còn lại bao nhiêu con chim?',
            'Thùng có {a} lít dầu, bác bán hàng rót ra {b} lít. Hỏi trong thùng còn bao nhiêu lít dầu?',
            'Cuộn ruy băng dài {a} cm, cô cắt đi {b} cm để gói quà. Hỏi cuộn ruy băng còn lại bao nhiêu xăng-ti-mét?',
            'Có {a} bạn tham gia trồng cây, trong đó có {b} bạn nam. Hỏi có bao nhiêu bạn nữ?',
            'Dũng có {a} viên bi, Hải có {b} viên bi. Hỏi Dũng có nhiều hơn Hải bao nhiêu viên bi?',
            'Cây bưởi cao {a} dm, cây hoa hồng thấp hơn cây bưởi {b} dm. Hỏi cây hoa hồng cao bao nhiêu đề-xi-mét?',
            'Bình phải tưới {a} chậu hoa, Bình đã tưới {b} chậu. Hỏi Bình còn phải tưới bao nhiêu chậu hoa?',
            'Trong hộp có {a} cái bút chì và bút màu, trong đó có {b} cái bút chì. Hỏi có bao nhiêu cái bút màu?',
            'Quầy hàng có {a} quả dưa hấu, cô đã bán {b} quả. Hỏi quầy hàng còn bao nhiêu quả dưa hấu?',
            'Lúc đầu có {b} người trên tàu, đến ga có thêm một số người lên thì trên tàu có {a} người. Hỏi có bao nhiêu người vừa lên tàu?',
        ],
        'mul' => [
            'Mỗi đĩa có {a} quả cam. Hỏi {b} đĩa như thế có bao nhiêu quả cam?',
            'Mỗi bạn có {a} bông hoa. Hỏi {b} bạn có tất cả bao nhiêu bông hoa?',
            'Mỗi hộp có {a} cái bánh. Hỏi {b} hộp như thế có bao nhiêu cái bánh?',
            'Mỗi can đựng {a} lít nước mắm. Hỏi {b} can như thế đựng bao nhiêu lít nước mắm?',
            'Mỗi túi gạo cân nặng {a} kg. Hỏi {b} túi như thế cân nặng bao nhiêu ki-lô-gam?',
            'Mỗi bàn có {a} bạn ngồi. Hỏi {b} bàn như thế có bao nhiêu bạn ngồi?',
            'Mỗi hàng có {a} cây rau cải. Hỏi {b} hàng như thế có bao nhiêu cây rau cải?',
            'Mỗi ngày Linh tập viết {a} trang vở. Hỏi {b} ngày Linh tập viết được bao nhiêu trang vở?',
        ],
        'div' => [
            'Có {a} cái kẹo chia đều cho {b} bạn. Hỏi mỗi bạn được mấy cái kẹo?',
            'Có {a} bông hoa cắm vào các lọ, mỗi lọ {b} bông. Hỏi cắm được mấy lọ hoa?',
            'Có {a} quyển vở xếp đều vào {b} chồng. Hỏi mỗi chồng có mấy quyển vở?',
            'Có {a} bạn chia đều thành {b} nhóm. Hỏi mỗi nhóm có mấy bạn?',
            'Rót {a} lít nước mắm vào các can, mỗi can {b} lít. Hỏi rót được mấy can?',
            'Có {a} quả táo, mẹ xếp mỗi đĩa {b} quả. Hỏi xếp được mấy đĩa táo?',
            'Sợi dây dài {a} m được cắt thành {b} đoạn bằng nhau. Hỏi mỗi đoạn dài mấy mét?',
            'Có {a} con cá thả đều vào {b} bể. Hỏi mỗi bể có mấy con cá?',
        ],
    ];
}
