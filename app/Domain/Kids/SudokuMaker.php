<?php

declare(strict_types=1);

namespace App\Domain\Kids;

use Random\Randomizer;

/**
 * Sinh sudoku 4×4 (document/11-goc-cua-con.md mục 11): số 1–4, mỗi hàng, cột và ô 2×2 không lặp, và
 * mỗi đề chỉ có đúng một cách giải để con không bị báo sai oan.
 */
final readonly class SudokuMaker
{
    /** Số ô trống theo mức: dễ, vừa, khó. */
    public const array BLANKS = [5, 7, 9];

    public function __construct(private Randomizer $random) {}

    /**
     * @return array{puzzle: list<int>, solution: list<int>} 16 ô, trái sang phải, trên xuống dưới; 0 là ô trống
     */
    public function make(int $blanks): array
    {
        $solution = $this->solved();

        do {
            $puzzle = $solution;
            $left = $blanks;

            foreach ($this->random->shuffleArray(range(0, 15)) as $cell) {
                if ($left === 0) {
                    break;
                }

                $value = $puzzle[$cell];
                $puzzle[$cell] = 0;

                if (self::countSolutions($puzzle) === 1) {
                    $left--;
                } else {
                    $puzzle[$cell] = $value;
                }
            }
        } while ($left > 0);

        return ['puzzle' => array_values($puzzle), 'solution' => $solution];
    }

    /**
     * @param  array<int, int>  $grid
     * @return int Số cách giải, dừng đếm ở 2
     */
    public static function countSolutions(array $grid): int
    {
        $cell = array_search(0, $grid, true);

        if ($cell === false) {
            return 1;
        }

        $count = 0;

        for ($value = 1; $value <= 4 && $count < 2; $value++) {
            if (self::fits($grid, $cell, $value)) {
                $grid[$cell] = $value;
                $count += self::countSolutions($grid);
                $grid[$cell] = 0;
            }
        }

        return min(2, $count);
    }

    /**
     * @param  array<int, int>  $grid
     */
    private static function fits(array $grid, int $cell, int $value): bool
    {
        foreach ($grid as $other => $existing) {
            $sameRow = intdiv($other, 4) === intdiv($cell, 4);
            $sameColumn = $other % 4 === $cell % 4;
            $sameBox = intdiv($other, 8) === intdiv($cell, 8) && intdiv($other % 4, 2) === intdiv($cell % 4, 2);

            if ($other !== $cell && $existing === $value && ($sameRow || $sameColumn || $sameBox)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Bảng mẫu đúng luật, xáo số, xáo hàng trong từng cặp và xáo cột trong từng cặp.
     *
     * @return list<int>
     */
    private function solved(): array
    {
        $base = [[0, 1, 2, 3], [2, 3, 0, 1], [1, 0, 3, 2], [3, 2, 1, 0]];
        $numbers = $this->random->shuffleArray([1, 2, 3, 4]);
        $rows = [...$this->random->shuffleArray([0, 1]), ...$this->random->shuffleArray([2, 3])];
        $columns = [...$this->random->shuffleArray([0, 1]), ...$this->random->shuffleArray([2, 3])];
        $grid = [];

        foreach ($rows as $row) {
            foreach ($columns as $column) {
                $grid[] = $numbers[$base[$row][$column]];
            }
        }

        return $grid;
    }
}
