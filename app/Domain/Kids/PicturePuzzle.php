<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use Random\Randomizer;

/**
 * Ghép hình (document/11-goc-cua-con.md mục 11): bức tranh cắt thành ô, xáo lên, con đổi chỗ hai ô một.
 * Tranh tự vẽ, nằm ở public/images/kids/<mã>.svg.
 */
final readonly class PicturePuzzle
{
    public const array PICTURES = ['nong_trai' => 'Nông trại', 'bien' => 'Dưới biển', 'vu_tru' => 'Vũ trụ', 'khu_rung' => 'Khu rừng'];

    /** Số ô => [cột, hàng]. */
    public const array SIZES = [6 => [3, 2], 9 => [3, 3], 16 => [4, 4]];

    public function __construct(private Randomizer $random) {}

    /**
     * @return list<int> Mảnh nằm ở từng vị trí; lúc đầu không mảnh nào đúng chỗ
     */
    public function shuffle(int $pieces): array
    {
        do {
            $order = $this->random->shuffleArray(range(0, $pieces - 1));
        } while (array_filter($order, fn (int $piece, int $position): bool => $piece === $position, ARRAY_FILTER_USE_BOTH) !== []);

        return $order;
    }
}
