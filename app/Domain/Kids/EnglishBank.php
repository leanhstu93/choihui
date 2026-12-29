<?php

declare(strict_types=1);

namespace App\Domain\Kids;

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
        ],
        'en_mau_so' => [
            ['red', '🔴', 'màu đỏ'], ['yellow', '🟡', 'màu vàng'], ['green', '🟢', 'màu xanh lá cây'], ['blue', '🔵', 'màu xanh dương'], ['orange', '🟠', 'màu cam'],
            ['purple', '🟣', 'màu tím'], ['black', '⚫', 'màu đen'], ['one', '1️⃣', 'số một'], ['two', '2️⃣', 'số hai'], ['three', '3️⃣', 'số ba'],
            ['four', '4️⃣', 'số bốn'], ['five', '5️⃣', 'số năm'], ['six', '6️⃣', 'số sáu'], ['seven', '7️⃣', 'số bảy'], ['eight', '8️⃣', 'số tám'],
        ],
        'en_do_an' => [
            ['apple', '🍎', 'quả táo'], ['banana', '🍌', 'quả chuối'], ['grapes', '🍇', 'quả nho'], ['lemon', '🍋', 'quả chanh vàng'], ['bread', '🍞', 'bánh mì'],
            ['egg', '🥚', 'quả trứng'], ['milk', '🥛', 'sữa'], ['rice', '🍚', 'cơm'], ['cake', '🎂', 'bánh ngọt'], ['ice cream', '🍦', 'kem'],
            ['carrot', '🥕', 'củ cà rốt'], ['corn', '🌽', 'bắp ngô'], ['cheese', '🧀', 'phô mai'], ['candy', '🍬', 'kẹo'], ['tomato', '🍅', 'quả cà chua'],
        ],
        'en_do_vat' => [
            ['book', '📖', 'quyển sách'], ['pencil', '✏️', 'bút chì'], ['ruler', '📏', 'cái thước kẻ'], ['bag', '🎒', 'cái cặp'], ['chair', '🪑', 'cái ghế'],
            ['bed', '🛏️', 'cái giường'], ['door', '🚪', 'cái cửa'], ['clock', '⏰', 'đồng hồ'], ['ball', '⚽', 'quả bóng'], ['car', '🚗', 'ô tô'],
            ['bus', '🚌', 'xe buýt'], ['bike', '🚲', 'xe đạp'], ['hat', '👒', 'cái mũ'], ['key', '🔑', 'chìa khóa'], ['house', '🏠', 'ngôi nhà'],
        ],
        'en_gia_dinh' => [
            ['grandfather', '👴', 'ông'], ['grandmother', '👵', 'bà'], ['father', '👨', 'bố'], ['mother', '👩', 'mẹ'], ['baby', '👶', 'em bé'],
            ['boy', '👦', 'bạn trai'], ['girl', '👧', 'bạn gái'], ['family', '👪', 'gia đình'], ['eye', '👁️', 'mắt'], ['ear', '👂', 'tai'],
            ['nose', '👃', 'mũi'], ['mouth', '👄', 'miệng'], ['hand', '✋', 'bàn tay'], ['foot', '🦶', 'bàn chân'], ['tooth', '🦷', 'răng'],
        ],
    ];

    /**
     * @return array{prompt: string, answer: string, choices: list<string>, hint: string, solution: string}|null null khi không có câu này
     */
    public static function find(string $topic, string $direction, int $index): ?array
    {
        $words = self::WORDS[$topic] ?? [];
        $word = $words[$index] ?? null;

        if ($word === null || ! in_array($direction, self::DIRECTIONS, true)) {
            return null;
        }

        [$english, $picture, $meaning] = $word;
        $column = $direction === 'hinh' ? 0 : 2;
        // Lựa chọn sai là các từ đứng cạnh trong cùng chủ đề; xếp theo chữ cái để vị trí không lộ đáp án.
        $choices = array_map(fn (int $offset): string => $words[($index + $offset) % max(1, count($words))][$column], range(0, self::CHOICES - 1));
        sort($choices, SORT_STRING);

        return [
            'prompt' => $direction === 'hinh' ? $picture : $english,
            'answer' => $word[$column],
            'choices' => $choices,
            'hint' => $direction === 'hinh'
                ? 'Từ này bắt đầu bằng chữ "'.$english[0].'" và có '.strlen(str_replace(' ', '', $english)).' chữ cái.'
                : "Con nhìn hình này rồi đoán nhé: {$picture}",
            'solution' => "{$english} = {$meaning} {$picture}",
        ];
    }
}
