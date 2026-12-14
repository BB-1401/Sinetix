<?php

namespace App\Services\SeatLayout;

use InvalidArgumentException;

class LayoutGenerator
{
    public const TYPE_RANGES = [
        'REGULAR' => ['min_rows' => 5, 'max_rows' => 20, 'min_cols' => 6, 'max_cols' => 24],
        'PREMIERE' => ['min_rows' => 4, 'max_rows' => 8, 'min_cols' => 6, 'max_cols' => 10],
        'IMAX' => ['min_rows' => 12, 'max_rows' => 16, 'min_cols' => 16, 'max_cols' => 26],
    ];

    public function generateDefault(string $studioType): array
    {
        return match (strtoupper($studioType)) {
            'REGULAR' => $this->regularTemplate(),
            'PREMIERE' => $this->premiereTemplate(),
            'IMAX' => $this->imaxTemplate(),
            default => throw new InvalidArgumentException("Tipe studio tidak dikenal: {$studioType}"),
        };
    }

    public function regularTemplate(): array
    {
        $rows = [];
        for ($i = 0; $i < 10; $i++) {
            $rows[] = [
                'label' => $this->rowLabel($i),
                'seats' => 12,
                'offset' => 0,
                'shape' => 'SQUARE',
            ];
        }

        return [
            'template' => 'REGULAR',
            'screen' => [
                'shape' => 'arc',
                'widthPct' => 70,
                'heightScale' => 1.0,
                'label' => 'LAYAR',
                'thickBorder' => false,
            ],
            'gridCols' => 12,
            'aislesV' => [6],
            'aislesH' => [],
            'zones' => [],
            'rows' => $rows,
        ];
    }

    public function premiereTemplate(): array
    {
        $rows = [];
        for ($i = 0; $i < 6; $i++) {
            $rows[] = [
                'label' => $this->rowLabel($i),
                'seats' => 8,
                'offset' => 0,
                'shape' => 'RECLINER',
            ];
        }

        return [
            'template' => 'PREMIERE',
            'screen' => [
                'shape' => 'arc',
                'widthPct' => 60,
                'heightScale' => 1.15,
                'label' => 'LAYAR PREMIERE',
                'thickBorder' => true,
            ],
            'gridCols' => 8,
            'aislesV' => [4],
            'aislesH' => [],
            'zones' => [
                [
                    'name' => 'RECLINER',
                    'rowFrom' => 'A',
                    'rowTo' => 'F',
                    'colFrom' => 1,
                    'colTo' => 8,
                ],
            ],
            'rows' => $rows,
        ];
    }

    public function imaxTemplate(): array
    {
        $rows = [];
        $gridCols = 22;

        for ($i = 0; $i < 14; $i++) {
            $label = $this->rowLabel($i);
            if ($i <= 2) { // A-C: 16 seats, centered (offset 3)
                $count = 16;
                $offset = 3;
            } elseif ($i <= 6) { // D-G: 20 seats, centered (offset 1)
                $count = 20;
                $offset = 1;
            } else { // H-N: 22 seats, offset 0
                $count = 22;
                $offset = 0;
            }

            $rows[] = [
                'label' => $label,
                'seats' => $count,
                'offset' => $offset,
                'shape' => 'STADIUM',
            ];
        }

        return [
            'template' => 'IMAX',
            'screen' => [
                'shape' => 'arc',
                'widthPct' => 100,
                'heightScale' => 1.6,
                'label' => 'LAYAR IMAX',
                'thickBorder' => true,
            ],
            'gridCols' => $gridCols,
            'aislesV' => [5, 17],
            'aislesH' => [7], // Cross aisle after row G (7th row)
            'zones' => [
                [
                    'name' => 'PRIME',
                    'rowFrom' => 'J',
                    'rowTo' => 'L',
                    'colFrom' => 6,
                    'colTo' => 17,
                ],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Expand layout_json into flat seat rows ready for persistence in `seats`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function expandSeats(array $layout, array $inactiveLabels = []): array
    {
        $inactiveLookup = array_flip($inactiveLabels);
        $zones = $layout['zones'] ?? [];
        $seats = [];

        foreach ($layout['rows'] as $rowIndex => $row) {
            $rowLabel = (string) $row['label'];
            $gridRow = $rowIndex + 1;
            $offset = (int) ($row['offset'] ?? 0);
            $count = (int) $row['seats'];
            $shape = (string) ($row['shape'] ?? 'SQUARE');

            for ($seatNumber = 1; $seatNumber <= $count; $seatNumber++) {
                $gridCol = $offset + $seatNumber;
                $label = $rowLabel . $seatNumber;
                $zone = $this->resolveZone($rowLabel, $gridCol, $zones, $layout['template'] ?? 'REGULAR');

                $seats[] = [
                    'row_label' => $rowLabel,
                    'seat_number' => $seatNumber,
                    'label' => $label,
                    'grid_row' => $gridRow,
                    'grid_col' => $gridCol,
                    'seat_shape' => $shape,
                    'seat_zone' => $zone,
                    'is_active' => !isset($inactiveLookup[$label]),
                ];
            }
        }

        return $seats;
    }

    public function rowLabel(int $zeroBasedIndex): string
    {
        $letters = range('A', 'Z');
        if ($zeroBasedIndex < 26) {
            return $letters[$zeroBasedIndex];
        }
        $first = intdiv($zeroBasedIndex, 26) - 1;
        $second = $zeroBasedIndex % 26;
        return $letters[$first] . $letters[$second];
    }

    private function resolveZone(string $rowLabel, int $gridCol, array $zones, string $template): string
    {
        foreach ($zones as $zone) {
            $rowFrom = (string) ($zone['rowFrom'] ?? 'A');
            $rowTo = (string) ($zone['rowTo'] ?? 'Z');
            $colFrom = (int) ($zone['colFrom'] ?? 1);
            $colTo = (int) ($zone['colTo'] ?? 999);

            if (strcmp($rowLabel, $rowFrom) >= 0 && strcmp($rowLabel, $rowTo) <= 0
                && $gridCol >= $colFrom && $gridCol <= $colTo) {
                return strtoupper((string) ($zone['name'] ?? 'STANDARD'));
            }
        }

        return $template === 'PREMIERE' ? 'RECLINER' : 'STANDARD';
    }
}
