<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use App\Enums\Kids\KidTestSubject;
use App\Enums\Kids\KidTestType;

/**
 * Đề mẫu bố mẹ thêm bằng một lần bấm rồi sửa tùy ý (document/11-goc-cua-con.md mục 13). Soạn theo nội dung ôn
 * cuối học kỳ 1 lớp 2; không ghi tên trường hay tên học sinh.
 */
final class SampleTests
{
    /**
     * @return array<string, array{title: string, subject: KidTestSubject}>
     */
    public static function all(): array
    {
        return [
            'tin_hoc_2_hk1' => ['title' => 'Tin học lớp 2: ôn cuối kỳ 1', 'subject' => KidTestSubject::TinHoc],
            'tieng_anh_2_viet' => ['title' => 'Tiếng Anh lớp 2: luyện viết', 'subject' => KidTestSubject::TiengAnh],
            'tieng_anh_2_hk1' => ['title' => 'Tiếng Anh lớp 2: ôn cuối kỳ 1', 'subject' => KidTestSubject::TiengAnh],
        ];
    }

    /**
     * @return list<TestQuestion>
     */
    public static function questions(string $key): array
    {
        return match ($key) {
            'tin_hoc_2_hk1' => self::computing(),
            'tieng_anh_2_hk1' => self::english(),
            'tieng_anh_2_viet' => self::writing(),
            default => [],
        };
    }

    /**
     * Đáp án đúng đứng đầu danh sách; lúc con làm thì xáo lại.
     *
     * @return list<TestQuestion>
     */
    private static function computing(): array
    {
        $choices = [
            ['Thiết bị nào sau đây cũng là một loại máy tính?', ['Điện thoại thông minh', 'Quạt điện', 'Bàn học', 'Đèn bàn'], 'Điện thoại thông minh cũng là một chiếc máy tính nhỏ.', 'thiết bị'],
            ['Thiết bị nào là thiết bị vào?', ['Bàn phím', 'Màn hình', 'Loa', 'Máy in'], 'Bàn phím đưa chữ và số vào máy tính. Màn hình, loa, máy in đưa thông tin ra.', 'thiết bị'],
            ['Để mở một chương trình từ biểu tượng trên màn hình, em làm thế nào?', ['Nháy đúp chuột trái', 'Nháy chuột phải', 'Di chuyển chuột qua', 'Gõ phím cách'], 'Nháy đúp là bấm nút trái chuột hai lần thật nhanh.', 'dùng chuột'],
            ['Bạn An vừa rửa tay xong, tay còn ướt và muốn dùng máy tính. An nên làm gì?', ['Lau khô tay rồi mới dùng', 'Dùng chuột ngay', 'Dùng một ngón tay ướt', 'Lau tay vào chuột'], 'Tay ướt chạm vào thiết bị điện rất nguy hiểm.', 'an toàn'],
            ['Phần mềm Windows Media Player dùng để làm gì?', ['Nghe nhạc, xem phim', 'Vẽ tranh', 'Soạn văn bản', 'Luyện gõ phím'], 'Media Player là phần mềm phát nhạc và phim.', 'phần mềm'],
            ['Hai phím xuất phát trên hàng phím cơ sở là:', ['F và J', 'A và L', 'G và H', 'D và K'], 'Phím F và J có gờ nổi để em đặt hai ngón trỏ.', 'bàn phím'],
            ['Nhóm phím nào chỉ gồm các phím ở hàng phím dưới?', ['V, B, N', 'Q, W, E', 'A, S, D', 'J, K, L'], 'Q, W, E ở hàng trên. A, S, D, J, K, L ở hàng cơ sở. V, B, N ở hàng dưới.', 'bàn phím'],
            ['Để gõ chữ L in hoa khi đèn Caps Lock đang tắt, em làm thế nào?', ['Nhấn giữ Shift và gõ L', 'Gõ phím L hai lần', 'Nhấn Enter rồi gõ L', 'Nhấn giữ phím cách và gõ L'], 'Giữ phím Shift thì chữ gõ ra là chữ in hoa.', 'bàn phím'],
            ['Thư mục trong máy tính thường có biểu tượng màu gì?', ['Màu vàng', 'Màu đỏ', 'Màu tím', 'Màu đen'], 'Biểu tượng thư mục trông như chiếc cặp giấy màu vàng.', 'thư mục'],
            ['Trong Windows Media Player, thanh trượt cạnh hình chiếc loa dùng để làm gì?', ['Điều chỉnh âm lượng', 'Chuyển bài sau', 'Chuyển bài trước', 'Đóng phần mềm'], 'Kéo thanh cạnh chiếc loa để tiếng to hơn hoặc nhỏ hơn.', 'phần mềm'],
            ['Để đóng chương trình đúng cách, em nhấn nút nào?', ['Nút X ở góc trên bên phải cửa sổ', 'Nút nguồn máy tính', 'Phím Shift', 'Phím Tab'], 'Nút X đóng cửa sổ. Nút nguồn dùng để bật máy.', 'phần mềm'],
            ['Chuột máy tính dùng để làm gì?', ['Chỉ và chọn các mục trên màn hình', 'Phát ra âm thanh', 'In thông tin ra giấy', 'Gõ chữ và số'], 'Em di chuột để chỉ, bấm chuột để chọn.', 'thiết bị'],
            ['Thiết bị nào dùng để gõ chữ và số vào máy tính?', ['Bàn phím', 'Loa', 'Máy in', 'Màn hình'], 'Bàn phím có các phím chữ và phím số.', 'thiết bị'],
            ['Thiết bị nào hiển thị hình ảnh, kết quả?', ['Màn hình', 'Chuột', 'Bàn phím', 'Loa'], 'Em nhìn hình ảnh trên màn hình.', 'thiết bị'],
            ['Thiết bị nào phát ra âm thanh?', ['Loa', 'Máy in', 'Chuột', 'Màn hình'], 'Loa phát ra tiếng nhạc, tiếng nói.', 'thiết bị'],
            ['Thiết bị nào in thông tin ra giấy?', ['Máy in', 'Loa', 'Bàn phím', 'Chuột'], 'Máy in đưa chữ và hình ra giấy.', 'thiết bị'],
        ];
        $questions = array_map(fn (array $row): TestQuestion => self::choice($row[0], $row[1], $row[2], $row[3]), $choices);

        foreach ([['Q', 'trên'], ['A', 'cơ sở'], ['Z', 'dưới'], ['P', 'trên']] as [$key, $row]) {
            $others = array_values(array_diff(['trên', 'cơ sở', 'dưới'], [$row]));
            $questions[] = self::choice("Phím {$key} thuộc hàng phím nào?", ["Hàng phím {$row}", ...array_map(fn (string $other): string => "Hàng phím {$other}", $others)], "Phím {$key} nằm ở hàng phím {$row}.", 'bàn phím');
        }

        foreach ([
            ['Hàng phím cơ sở có hai phím F và J.', true, 'F và J là hai phím có gờ ở hàng cơ sở.', 'bàn phím'],
            ['Phím T thuộc hàng phím dưới.', false, 'Phím T ở hàng phím trên, cùng hàng với Q, W, E, R.', 'bàn phím'],
            ['Phím C thuộc hàng phím dưới.', true, 'Hàng phím dưới có Z, X, C, V, B, N, M.', 'bàn phím'],
            ['Khi luyện gõ, em nên luôn nhìn xuống bàn phím.', false, 'Em nhìn màn hình và tập nhớ vị trí phím.', 'bàn phím'],
        ] as [$statement, $isTrue, $explain, $tag]) {
            $questions[] = self::make(KidTestType::DungSai, $statement, null, [], TestQuestion::TRUE_FALSE[$isTrue ? 0 : 1], $explain, $tag);
        }

        return $questions;
    }

    /**
     * @return list<TestQuestion>
     */
    private static function english(): array
    {
        $questions = [];

        // Nghe rồi chọn hình.
        foreach ([
            ["It's a river.", ['🏞️', '🚲', '🛣️'], 'river = con sông.', 'river-road'],
            ['I like pizza.', ['🍕', '🐱', '🍝'], 'pizza = bánh pizza. pasta là mì Ý.', 'pizza-pasta'],
            ["Let's look at the sea.", ['🌊', '⛵', '🏖️'], 'sea = biển. sail là cánh buồm, sand là cát.', 'sea-sail-sand'],
            ['Pass me the milk, please.', ['🥛', '🧃', '🍿'], 'milk = sữa. juice là nước trái cây.', 'đồ uống'],
            ['She has a kitten.', ['🐱', '🪁', '🚲'], 'kitten = mèo con. kite là con diều.', 'kite-kitten'],
        ] as [$sentence, $pictures, $explain, $tag]) {
            $questions[] = self::make(KidTestType::ChonHinh, $sentence, null, $pictures, $pictures[0], $explain, $tag, true);
        }

        // Nhìn hình chọn từ.
        foreach ([
            ['🍿', ['popcorn', 'pasta', 'pizza'], 'popcorn = bắp rang.', 'pizza-pasta'],
            ['🐂', ['ox', 'fox', 'box'], 'ox = con bò. fox là con cáo, box là cái hộp.', 'ox-fox-box'],
            ['🦊', ['fox', 'ox', 'box'], 'fox = con cáo.', 'ox-fox-box'],
            ['📦', ['box', 'fox', 'ox'], 'box = cái hộp.', 'ox-fox-box'],
            ['🪁', ['kite', 'kitten', 'bike'], 'kite = con diều. kitten là mèo con.', 'kite-kitten'],
            ['🌈', ['rainbow', 'river', 'road'], 'rainbow = cầu vồng.', 'river-road'],
            ['🏐', ['volleyball', 'van', 'village'], 'volleyball = bóng chuyền.', 'van-village-volleyball'],
            ['🏖️', ['sand', 'sea', 'sail'], 'sand = cát.', 'sea-sail-sand'],
        ] as [$picture, $words, $explain, $tag]) {
            $questions[] = self::make(KidTestType::HinhChonTu, '', $picture, $words, $words[0], $explain, $tag);
        }

        // Đọc hội thoại chọn hình.
        $questions[] = self::make(KidTestType::ChonHinh, "A: Is there an ox?\nB: No, there isn't. There's a fox.", null, ['🦊', '🐂', '🐱'], '🦊', 'B trả lời No: không có con bò, mà có con cáo (fox).', 'câu trả lời No');
        $questions[] = self::make(KidTestType::ChonHinh, "A: Can you draw a van?\nB: No, I can't. I can draw a volleyball.", null, ['🏐', '🚐', '🌈'], '🏐', 'B không vẽ được cái xe (van), B vẽ được quả bóng chuyền (volleyball).', 'câu trả lời No');

        // Điền từ vào câu.
        foreach ([
            ['The ___ is yummy.', '🍝', ['pasta', 'bike', 'sail'], 'pasta = mì Ý. yummy = ngon.', 'pizza-pasta'],
            ["Is she flying a ___?\nYes, she is.", '🪁', ['kite', 'kitten', 'van'], 'flying a kite = thả diều.', 'kite-kitten'],
            ["What can you see?\nI can see a ___.", '🌈', ['rainbow', 'river', 'square'], 'rainbow = cầu vồng.', 'river-road'],
            ['Pass me the ___, please.', '🧃', ['juice', 'jam', 'jelly'], 'juice = nước trái cây. jam là mứt, jelly là thạch.', 'jam-jelly-juice'],
            ["Can you draw a ___?\nYes, I can.", '🚐', ['van', 'village', 'volleyball'], 'van = xe tải nhỏ. village là ngôi làng.', 'van-village-volleyball'],
        ] as [$sentence, $picture, $words, $explain, $tag]) {
            $questions[] = self::make(KidTestType::ChonChu, $sentence, $picture, $words, $words[0], $explain, $tag);
        }

        // Câu có khớp với hình không.
        foreach ([
            ['🏞️', 'I can see a river.', true, 'river = con sông.', 'river-road'],
            ['🐱', "It's a kite.", false, 'Hình là mèo con (kitten), không phải con diều (kite).', 'kite-kitten'],
            ['🍕', 'I like pasta.', false, 'Hình là pizza, không phải mì Ý (pasta).', 'pizza-pasta'],
            ['🐂', "There's a box.", false, 'Hình là con bò (ox), không phải cái hộp (box).', 'ox-fox-box'],
            ['⛵', 'I can see the sail.', true, 'sail = cánh buồm.', 'sea-sail-sand'],
            ['🏐', 'I can draw a village.', false, 'Hình là quả bóng chuyền (volleyball), không phải ngôi làng (village).', 'van-village-volleyball'],
        ] as [$picture, $sentence, $isTrue, $explain, $tag]) {
            $questions[] = self::make(KidTestType::HinhDungSai, $sentence, $picture, [], TestQuestion::TRUE_FALSE[$isTrue ? 0 : 1], $explain, $tag);
        }

        return $questions;
    }

    /**
     * Các dạng phải viết, xếp và nối (mục 14).
     *
     * @return list<TestQuestion>
     */
    private static function writing(): array
    {
        $rows = [];

        foreach ([
            ['✏️', 'pencil', 'pencil = bút chì, có chữ n ở giữa: pen-cil.'],
            ['🐱', 'kitten', 'kitten = mèo con, có hai chữ t.'],
            ['🍕', 'pizza', 'pizza có hai chữ z.'],
            ['🏐', 'volleyball', 'volleyball = bóng chuyền, có hai lần hai chữ l.'],
        ] as [$picture, $word, $explain]) {
            $rows[] = ['type' => 'xep_chu', 'picture' => $picture, 'answer' => $word, 'explain' => $explain, 'tag' => 'chính tả'];
        }

        foreach ([
            ['🏖️', 'sand', 'sand = cát, cuối từ là chữ d.'], ['🪁', 'kite', 'kite = con diều, cuối từ có chữ e.'],
            ['🦊', 'fox', 'fox = con cáo.'], ['🌈', 'rainbow', 'rainbow = rain (mưa) + bow (cánh cung).'],
        ] as [$picture, $word, $explain]) {
            $rows[] = ['type' => 'go_tu', 'picture' => $picture, 'listen' => true, 'answer' => $word, 'explain' => $explain, 'tag' => 'chính tả'];
        }

        foreach ([
            ["Is it a kite?\nYes, ___.", '🪁', 'it is', 'Hỏi Is it…? thì trả lời Yes, it is.'],
            ["Can you see a river?\nYes, ___.", '🏞️', 'I can', 'Hỏi Can you…? thì trả lời Yes, I can.'],
            ["Is there an ox?\nNo, ___.", '🦊', "there isn't", "Hỏi Is there…? thì trả lời No, there isn't."],
        ] as [$prompt, $picture, $answer, $explain]) {
            $rows[] = ['type' => 'go_tu', 'prompt' => $prompt, 'picture' => $picture, 'answer' => $answer, 'explain' => $explain, 'tag' => 'câu trả lời Yes / No'];
        }

        foreach ([
            ['may I go out?', 'May I…? = Con xin phép…'], ["there's a fox.", "There's a… = Có một…"], ['is there an ox?', 'Câu hỏi thì Is đứng đầu.'],
            ['pass me the juice, please.', 'Pass me… = Đưa giúp tôi…'], ["she's flying a kite.", "She's + việc đang làm."],
        ] as [$sentence, $explain]) {
            $rows[] = ['type' => 'xep_cau', 'answer' => $sentence, 'explain' => $explain, 'tag' => 'trật tự câu'];
        }

        $rows[] = ['type' => 'noi', 'lefts' => ['🐂', '🦊', '📦', '🐱'], 'options' => ['ox', 'fox', 'box', 'kitten', 'kite'], 'answer' => "ox\nfox\nbox\nkitten", 'explain' => 'kite là con diều, không có trong hình.', 'tag' => 'ox-fox-box'];
        $rows[] = ['type' => 'noi', 'prompt' => 'Con nối câu hỏi với câu trả lời', 'lefts' => ['Can you draw a van?', 'Is it a square?', 'What can you see?'], 'options' => ["No, I can't.", 'Yes, it is.', 'I can see a road.'], 'answer' => "No, I can't.\nYes, it is.\nI can see a road.", 'explain' => 'Hỏi Can you thì trả lời I can / I can\'t. Hỏi Is it thì trả lời it is / it isn\'t.', 'tag' => 'câu trả lời Yes / No'];
        $rows[] = ['type' => 'noi', 'listen' => true, 'prompt' => 'Con nghe rồi chọn hình nhé', 'lefts' => ["It's a kite.", "It's a kitten.", "It's a river.", "It's a van."], 'options' => ['🪁', '🐱', '🏞️', '🚐'], 'answer' => "🪁\n🐱\n🏞️\n🚐", 'explain' => 'kite và kitten nghe gần giống nhau.', 'tag' => 'kite-kitten'];
        $rows[] = ['type' => 'dien_tu', 'lefts' => ['I like eating ___.', "She's flying a ___.", 'There\'s a ___ in the sky.', 'I am drinking ___.'], 'options' => ['pasta', 'kite', 'rainbow', 'juice', 'bike'], 'answer' => "pasta\nkite\nrainbow\njuice", 'explain' => 'bike là từ thừa.', 'tag' => 'từ vựng'];

        return array_map(TestQuestion::fromArray(...), $rows);
    }

    /**
     * @param  list<string>  $options
     */
    private static function choice(string $prompt, array $options, string $explain, string $tag): TestQuestion
    {
        return self::make(KidTestType::ChonChu, $prompt, null, $options, $options[0], $explain, $tag);
    }

    /**
     * @param  list<string>  $options
     */
    private static function make(KidTestType $type, string $prompt, ?string $picture, array $options, string $answer, string $explain, string $tag, bool $listen = false): TestQuestion
    {
        return TestQuestion::fromArray(['type' => $type->value, 'prompt' => $prompt, 'picture' => $picture, 'options' => $options, 'answer' => $answer, 'explain' => $explain, 'tag' => $tag, 'listen' => $listen]);
    }
}
