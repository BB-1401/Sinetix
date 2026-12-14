<?php

namespace Tests\Unit;

use App\Services\SeatLayout\LayoutGenerator;
use App\Services\SeatLayout\LayoutValidator;
use PHPUnit\Framework\TestCase;

class LayoutGeneratorTest extends TestCase
{
    public function test_three_standard_templates_have_exact_capacities_and_distinct_structures(): void
    {
        $gen = new LayoutGenerator();

        $reg = $gen->generateDefault('REGULAR');
        $prem = $gen->generateDefault('PREMIERE');
        $imax = $gen->generateDefault('IMAX');

        $regSeats = $gen->expandSeats($reg);
        $premSeats = $gen->expandSeats($prem);
        $imaxSeats = $gen->expandSeats($imax);

        // Capacities: 120 / 48 / 282 (BUILD-GUIDE §4.2)
        $this->assertCount(120, $regSeats);
        $this->assertCount(48, $premSeats);
        $this->assertCount(282, $imaxSeats);

        // Distinct structures (BR-23)
        $this->assertNotSame($reg['rows'], $prem['rows']);
        $this->assertNotSame($reg['rows'], $imax['rows']);
        $this->assertNotSame($prem['rows'], $imax['rows']);
        $this->assertSame([6], $reg['aislesV']);
        $this->assertSame([4], $prem['aislesV']);
        $this->assertSame([5, 17], $imax['aislesV']);
        $this->assertSame([7], $imax['aislesH']);

        // IMAX short row A starts at A1..A16 with centered grid_col (offset 3 => grid_col 4..19)
        $rowA = array_values(array_filter($imaxSeats, fn ($s) => $s['row_label'] === 'A'));
        $this->assertCount(16, $rowA);
        $this->assertSame('A1', $rowA[0]['label']);
        $this->assertSame(4, $rowA[0]['grid_col']);
        $this->assertSame('A16', $rowA[15]['label']);
        $this->assertSame(19, $rowA[15]['grid_col']);

        // IMAX Prime zone: rows J-L, cols 6-17 = 3 x 12 = 36 seats
        $primeSeats = array_filter($imaxSeats, fn ($s) => $s['seat_zone'] === 'PRIME');
        $this->assertCount(36, $primeSeats);

        // No duplicate (grid_row, grid_col) in any template
        foreach ([$regSeats, $premSeats, $imaxSeats] as $seatList) {
            $coords = array_map(fn ($s) => $s['grid_row'] . ':' . $s['grid_col'], $seatList);
            $this->assertCount(count($seatList), array_unique($coords));
        }
    }

    public function test_layout_validator_rejects_out_of_range_imax_rows_ac14(): void
    {
        $gen = new LayoutGenerator();
        $val = new LayoutValidator();

        $imax = $gen->generateDefault('IMAX');
        $this->assertEmpty($val->validate('IMAX', $imax));

        // Trim IMAX to 8 rows (out of 12-16 range) -> must be rejected (AC-14)
        $imax['rows'] = array_slice($imax['rows'], 0, 8);
        $errors = $val->validate('IMAX', $imax);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('12–16 baris', implode(' ', $errors));
    }
}
