<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Từ vựng Tiếng Anh theo chủ đề (document/11-goc-cua-con.md mục 11). Mỗi từ hỏi được hai chiều: nhìn
 * hình chọn từ ("hinh") và đọc từ chọn nghĩa ("nghia").
 *
 * Mã câu hỏi là vị trí trong danh sách và được lưu trong kết quả của con, nên CHỈ thêm vào cuối,
 * không chèn giữa, không xóa, không đổi chỗ.
 */
final class EnglishBank
{
    public const array DIRECTIONS = ['hinh', 'nghia'];

    private const int CHOICES = 4;

    public const array WORDS = [
        'en_con_vat' => [
            ['cat', '🐱', 'con mèo'], ['dog', '🐶', 'con chó'], ['fish', '🐟', 'con cá'], ['bird', '🐦', 'con chim'], ['duck', '🦆', 'con vịt'],
            ['rabbit', '🐰', 'con thỏ'], ['elephant', '🐘', 'con voi'], ['monkey', '🐵', 'con khỉ'], ['tiger', '🐯', 'con hổ'], ['lion', '🦁', 'con sư tử'],
            ['pig', '🐷', 'con lợn'], ['cow', '🐮', 'con bò'], ['horse', '🐴', 'con ngựa'], ['bee', '🐝', 'con ong'], ['frog', '🐸', 'con ếch'],
            ['bear', '🐻', 'con gấu'], ['mouse', '🐭', 'con chuột'], ['chicken', '🐔', 'con gà'], ['turtle', '🐢', 'con rùa'], ['butterfly', '🦋', 'con bướm'],
            ['snake', '🐍', 'con rắn'], ['penguin', '🐧', 'chim cánh cụt'],
        ],
        'en_mau_so' => [
            ['red', '🔴', 'màu đỏ'], ['yellow', '🟡', 'màu vàng'], ['green', '🟢', 'màu xanh lá cây'], ['blue', '🔵', 'màu xanh dương'], ['orange', '🟠', 'màu cam'],
            ['purple', '🟣', 'màu tím'], ['black', '⚫', 'màu đen'], ['one', '1️⃣', 'số một'], ['two', '2️⃣', 'số hai'], ['three', '3️⃣', 'số ba'],
            ['four', '4️⃣', 'số bốn'], ['five', '5️⃣', 'số năm'], ['six', '6️⃣', 'số sáu'], ['seven', '7️⃣', 'số bảy'], ['eight', '8️⃣', 'số tám'],
            ['nine', '9️⃣', 'số chín'], ['ten', '🔟', 'số mười'], ['zero', '0️⃣', 'số không'], ['white', '⚪', 'màu trắng'], ['brown', '🟤', 'màu nâu'],
        ],
        'en_do_an' => [
            ['apple', '🍎', 'quả táo'], ['banana', '🍌', 'quả chuối'], ['grapes', '🍇', 'quả nho'], ['lemon', '🍋', 'quả chanh vàng'], ['bread', '🍞', 'bánh mì'],
            ['egg', '🥚', 'quả trứng'], ['milk', '🥛', 'sữa'], ['rice', '🍚', 'cơm'], ['cake', '🎂', 'bánh ngọt'], ['ice cream', '🍦', 'kem'],
            ['carrot', '🥕', 'củ cà rốt'], ['corn', '🌽', 'bắp ngô'], ['cheese', '🧀', 'phô mai'], ['candy', '🍬', 'kẹo'], ['tomato', '🍅', 'quả cà chua'],
            ['orange', '🍊', 'quả cam'], ['watermelon', '🍉', 'quả dưa hấu'], ['strawberry', '🍓', 'quả dâu tây'], ['pineapple', '🍍', 'quả dứa'], ['potato', '🥔', 'củ khoai tây'],
            ['noodles', '🍜', 'mì sợi'], ['cookie', '🍪', 'bánh quy'],
        ],
        'en_do_vat' => [
            ['book', '📖', 'quyển sách'], ['pencil', '✏️', 'bút chì'], ['ruler', '📏', 'cái thước kẻ'], ['bag', '🎒', 'cái cặp'], ['chair', '🪑', 'cái ghế'],
            ['bed', '🛏️', 'cái giường'], ['door', '🚪', 'cái cửa'], ['clock', '⏰', 'đồng hồ'], ['ball', '⚽', 'quả bóng'], ['car', '🚗', 'ô tô'],
            ['bus', '🚌', 'xe buýt'], ['bike', '🚲', 'xe đạp'], ['hat', '👒', 'cái mũ'], ['key', '🔑', 'chìa khóa'], ['house', '🏠', 'ngôi nhà'],
            ['phone', '📱', 'điện thoại'], ['umbrella', '☂️', 'cái ô'], ['kite', '🪁', 'con diều'], ['plane', '✈️', 'máy bay'], ['boat', '⛵', 'chiếc thuyền'],
            ['train', '🚂', 'tàu hỏa'], ['television', '📺', 'ti vi'],
        ],
        'en_gia_dinh' => [
            ['grandfather', '👴', 'ông'], ['grandmother', '👵', 'bà'], ['father', '👨', 'bố'], ['mother', '👩', 'mẹ'], ['baby', '👶', 'em bé'],
            ['boy', '👦', 'bé trai'], ['girl', '👧', 'bé gái'], ['family', '👪', 'gia đình'], ['eye', '👁️', 'mắt'], ['ear', '👂', 'tai'],
            ['nose', '👃', 'mũi'], ['mouth', '👄', 'miệng'], ['hand', '✋', 'bàn tay'], ['foot', '🦶', 'bàn chân'], ['tooth', '🦷', 'răng'],
            ['arm', '💪', 'cánh tay'], ['leg', '🦵', 'chân'], ['finger', '👆', 'ngón tay'], ['tongue', '👅', 'lưỡi'], ['heart', '❤️', 'trái tim'],
        ],
        'en_truong_lop' => [
            ['school', '🏫', 'trường học'], ['teacher', '👩‍🏫', 'giáo viên'], ['pen', '🖊️', 'cái bút mực'], ['crayon', '🖍️', 'bút sáp màu'], ['scissors', '✂️', 'cái kéo'],
            ['notebook', '📓', 'quyển vở'], ['computer', '💻', 'máy tính'], ['paintbrush', '🖌️', 'cọ vẽ'], ['paper', '📄', 'tờ giấy'], ['calendar', '📅', 'tờ lịch'],
            ['map', '🗺️', 'bản đồ'], ['globe', '🌍', 'quả địa cầu'], ['bell', '🔔', 'cái chuông'], ['music', '🎵', 'âm nhạc'], ['art', '🎨', 'mĩ thuật'],
            ['maths', '🔢', 'môn Toán'], ['flag', '🚩', 'lá cờ'], ['letter', '✉️', 'lá thư'], ['magnet', '🧲', 'nam châm'], ['trophy', '🏆', 'chiếc cúp'],
        ],
        'en_thien_nhien' => [
            ['sun', '☀️', 'mặt trời'], ['moon', '🌙', 'mặt trăng'], ['star', '⭐', 'ngôi sao'], ['cloud', '☁️', 'đám mây'], ['rain', '🌧️', 'mưa'],
            ['snow', '❄️', 'tuyết'], ['wind', '🌬️', 'gió'], ['rainbow', '🌈', 'cầu vồng'], ['lightning', '⚡', 'tia chớp'], ['fire', '🔥', 'lửa'],
            ['tree', '🌳', 'cái cây'], ['flower', '🌸', 'bông hoa'], ['leaf', '🍃', 'chiếc lá'], ['mushroom', '🍄', 'cây nấm'], ['cactus', '🌵', 'cây xương rồng'],
            ['mountain', '⛰️', 'ngọn núi'], ['volcano', '🌋', 'núi lửa'], ['sea', '🌊', 'biển'], ['island', '🏝️', 'hòn đảo'], ['shell', '🐚', 'vỏ ốc'],
        ],
        'en_quan_ao' => [
            ['T-shirt', '👕', 'áo phông'], ['dress', '👗', 'cái váy'], ['trousers', '👖', 'quần dài'], ['shorts', '🩳', 'quần đùi'], ['coat', '🧥', 'áo khoác'],
            ['socks', '🧦', 'đôi tất'], ['shoes', '👟', 'đôi giày'], ['sandals', '👡', 'đôi dép'], ['boots', '👢', 'đôi ủng'], ['cap', '🧢', 'mũ lưỡi trai'],
            ['gloves', '🧤', 'găng tay'], ['scarf', '🧣', 'khăn quàng cổ'], ['swimsuit', '🩱', 'đồ bơi'], ['glasses', '👓', 'kính mắt'], ['sunglasses', '🕶️', 'kính râm'],
            ['watch', '⌚', 'đồng hồ đeo tay'], ['ring', '💍', 'chiếc nhẫn'], ['crown', '👑', 'vương miện'], ['handbag', '👜', 'túi xách'], ['ribbon', '🎀', 'cái nơ'],
        ],
        'en_hanh_dong' => [
            ['run', '🏃', 'chạy'], ['walk', '🚶', 'đi bộ'], ['swim', '🏊', 'bơi'], ['dance', '💃', 'nhảy múa'], ['sing', '🎤', 'hát'],
            ['sleep', '😴', 'ngủ'], ['read', '📖', 'đọc'], ['write', '✍️', 'viết'], ['draw', '🎨', 'vẽ'], ['eat', '🍽️', 'ăn'],
            ['drink', '🥤', 'uống'], ['cook', '🍳', 'nấu ăn'], ['climb', '🧗', 'leo trèo'], ['ride a bike', '🚴', 'đạp xe'], ['play football', '⚽', 'đá bóng'],
            ['listen', '👂', 'nghe'], ['look', '👀', 'nhìn'], ['cry', '😭', 'khóc'], ['laugh', '😂', 'cười'], ['think', '🤔', 'suy nghĩ'],
            ['clap', '👏', 'vỗ tay'], ['wash', '🧼', 'rửa'],
        ],
        'en_tinh_tu' => [
            ['happy', '😀', 'vui'], ['sad', '😢', 'buồn'], ['angry', '😠', 'tức giận'], ['scared', '😨', 'sợ hãi'], ['surprised', '😮', 'ngạc nhiên'],
            ['sleepy', '😴', 'buồn ngủ'], ['sick', '🤒', 'bị ốm'], ['quiet', '🤫', 'yên lặng'], ['hot', '🥵', 'nóng'], ['cold', '🥶', 'lạnh'],
            ['big', '🐘', 'to lớn'], ['small', '🐜', 'nhỏ bé'], ['fast', '🚀', 'nhanh'], ['slow', '🐌', 'chậm'], ['sweet', '🍯', 'ngọt'],
            ['sour', '🍋', 'chua'], ['salty', '🧂', 'mặn'], ['wet', '💦', 'ướt'], ['clean', '🧼', 'sạch sẽ'], ['dark', '🌑', 'tối'],
        ],
    ];

    /** Mẫu câu: đáp án đúng đứng đầu trong ngoặc, kèm nghĩa cả câu. */
    public const array SENTENCES = [
        ['My name [is|am|are] Nam.', 'Tên tớ là Nam.'],
        ['I [am|is|are] seven years old.', 'Tớ bảy tuổi.'],
        ['How [old|many|color] are you? – I am eight.', 'Bạn mấy tuổi? – Tớ tám tuổi.'],
        ['[What|Who|How] is your name? – My name is Mai.', 'Tên bạn là gì? – Tên tớ là Mai.'],
        ['How are you? – I am [fine|seven|Nam], thank you.', 'Bạn khỏe không? – Tớ khỏe, cảm ơn bạn.'],
        ['[Good morning|Good night|Goodbye], teacher! – Hello, class!', 'Chào buổi sáng cô ạ! – Chào cả lớp!'],
        ['It is time for bed. [Good night|Good morning|Hello], Mum!', 'Đến giờ đi ngủ rồi. Chúc mẹ ngủ ngon!'],
        ['This [is|are|am] my book.', 'Đây là quyển sách của tớ.'],
        ['These [are|is|am] my shoes.', 'Đây là đôi giày của tớ.'],
        ['She [is|are|am] my sister.', 'Đó là chị gái của tớ.'],
        ['They [are|is|am] my friends.', 'Họ là bạn của tớ.'],
        ['I [like|likes|liking] apples.', 'Tớ thích táo.'],
        ['He [likes|like|liking] milk.', 'Bạn ấy thích sữa.'],
        ['I have two [cats|cat|a cat].', 'Tớ có hai con mèo.'],
        ['There are three [dogs|dog|a dog] in the garden.', 'Có ba con chó trong vườn.'],
        ['This is [an|a|two] apple.', 'Đây là một quả táo.'],
        ['It is [a|an|two] ball.', 'Nó là một quả bóng.'],
        ['What [color|time|name] is it? – It is red.', 'Nó màu gì? – Nó màu đỏ.'],
        ['The sky is [blue|green|seven].', 'Bầu trời màu xanh dương.'],
        ['The banana is [yellow|purple|black].', 'Quả chuối màu vàng.'],
        ['How [many|old|color] pens? – Five pens.', 'Có mấy cái bút? – Năm cái bút.'],
        ['I can [swim|swims|swimming].', 'Tớ biết bơi.'],
        ['A bird can [fly|read|cook].', 'Con chim biết bay.'],
        ['A fish can [swim|sing|run].', 'Con cá biết bơi.'],
        ['Can you dance? – Yes, I [can|am|is].', 'Bạn biết nhảy múa không? – Có, tớ biết.'],
        ['The cat is [under|yellow|two] the table.', 'Con mèo ở dưới gầm bàn.'],
        ['The book is [on|red|is] the desk.', 'Quyển sách ở trên bàn học.'],
        ['[Where|Who|How old] is my bag? – It is on the chair.', 'Cặp của tớ đâu? – Nó ở trên ghế.'],
        ['[Who|Where|How many] is he? – He is my father.', 'Người đó là ai? – Đó là bố tớ.'],
        ['I see with my [eyes|ears|hands].', 'Tớ nhìn bằng mắt.'],
        ['I hear with my [ears|eyes|feet].', 'Tớ nghe bằng tai.'],
        ['It is raining. Take your [umbrella|ruler|ball].', 'Trời đang mưa. Bạn mang ô đi nhé.'],
        ['It is cold. Put on your [coat|kite|book].', 'Trời lạnh. Con mặc áo khoác vào.'],
        ['I go to [school|banana|yellow] by bus.', 'Tớ đi học bằng xe buýt.'],
        ['Open your [book|cloud|nose], please.', 'Các em mở sách ra nào.'],
        ['[Sit down|Stand up|Run], please. – The class sits.', 'Mời các em ngồi xuống. – Cả lớp ngồi.'],
        ['Here is a gift for you. – [Thank you|Sorry|Goodbye]!', 'Tặng bạn món quà này. – Cảm ơn bạn!'],
        ['I broke your pencil. I am [sorry|happy|fine].', 'Tớ làm gãy bút chì của bạn. Tớ xin lỗi.'],
        ['I am hungry. I want some [bread|chairs|shoes].', 'Tớ đói. Tớ muốn ăn bánh mì.'],
        ['One, two, [three|ten|five], four.', 'Một, hai, ba, bốn.'],
    ];

    /**
     * $seed đổi theo từng lần hỏi để bộ đáp án sai không lặp lại; cùng $seed thì ra cùng một bộ.
     *
     * @return array{prompt: string, answer: string, choices: list<string>, hint: string, solution: string, ask: string}|null null khi không có câu này
     */
    public static function find(string $topic, string $direction, int $index, int $seed = 0): ?array
    {
        if ($topic === 'en_mau_cau') {
            return $direction === 'cau' ? self::sentence($index) : null;
        }

        $words = self::WORDS[$topic] ?? [];
        $word = $words[$index] ?? null;

        if ($word === null || ! in_array($direction, self::DIRECTIONS, true)) {
            return null;
        }

        [$english, $picture, $meaning] = $word;
        $column = $direction === 'hinh' ? 0 : 2;
        $others = array_values(array_diff(array_column($words, $column), [$word[$column]]));
        $choices = [$word[$column], ...array_slice((new Randomizer(new Mt19937($seed + $index)))->shuffleArray($others), 0, self::CHOICES - 1)];
        // Xếp theo chữ cái để vị trí không lộ đáp án.
        sort($choices, SORT_STRING);

        return [
            'prompt' => $direction === 'hinh' ? $picture : $english,
            'answer' => $word[$column],
            'choices' => $choices,
            'hint' => $direction === 'hinh'
                ? 'Từ này bắt đầu bằng chữ "'.$english[0].'" và có '.strlen((string) preg_replace('/[^a-z]/i', '', $english)).' chữ cái.'
                : "Con nhìn hình này rồi đoán nhé: {$picture}",
            'solution' => "{$english} = {$meaning} {$picture}",
            'ask' => $direction === 'hinh' ? 'Từ nào chỉ hình này?' : 'Từ này nghĩa là gì?',
        ];
    }

    /**
     * @return array{prompt: string, answer: string, choices: list<string>, hint: string, solution: string, ask: string}|null
     */
    private static function sentence(int $index): ?array
    {
        [$sentence, $meaning] = self::SENTENCES[$index] ?? ['', ''];

        if (preg_match('/^(.*)\[([^\]]+)\](.*)$/u', $sentence, $parts) !== 1) {
            return null;
        }

        $choices = explode('|', $parts[2]);
        $answer = $choices[0];
        sort($choices, SORT_STRING);

        return [
            'prompt' => $parts[1].'…'.$parts[3],
            'answer' => $answer,
            'choices' => $choices,
            'hint' => "Cả câu nghĩa là: {$meaning}",
            'solution' => $parts[1].$answer.$parts[3]." = {$meaning}",
            'ask' => 'Chọn từ còn thiếu trong câu',
        ];
    }
}
