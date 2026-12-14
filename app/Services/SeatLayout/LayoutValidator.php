<?php

namespace App\Services\SeatLayout;

class LayoutValidator
{
    /**
     * Validate a layout against its studio type constraints (PRD ADM-07B).
     *
     * @return array<int, string> List of human-readable error messages (empty = valid)
     */
    public function validate(string $studioType, array $layout, array $inactiveLabels = []): array
    {
        $type = strtoupper($studioType);
        $errors = [];

        if (!isset(LayoutGenerator::TYPE_RANGES[$type])) {
            return ["Tipe studio tidak valid: {$studioType}."];
        }

        $range = LayoutGenerator::TYPE_RANGES[$type];
        $rows = $layout['rows'] ?? [];
        $rowCount = count($rows);

        if ($rowCount < $range['min_rows'] || $rowCount > $range['max_rows']) {
            $errors[] = "{$this->typeLabel($type)} membutuhkan {$range['min_rows']}–{$range['max_rows']} baris. Atur ulang jumlah baris.";
        }

        $maxGridCol = 0;
        $totalSeats = 0;
        $inactiveLookup = array_flip($inactiveLabels);
        $activeSeats = 0;

        foreach ($rows as $idx => $row) {
            $seats = (int) ($row['seats'] ?? 0);
            $offset = (int) ($row['offset'] ?? 0);
            $label = (string) ($row['label'] ?? '');

            if ($seats < $range['min_cols'] || $seats > $range['max_cols']) {
                $errors[] = "{$this->typeLabel($type)} membutuhkan {$range['min_cols']}–{$range['max_cols']} kursi per baris (baris {$label} memiliki {$seats} kursi).";
                break;
            }

            if ($offset < 0) {
                $errors[] = "Offset baris {$label} tidak boleh negatif.";
            }

            $maxGridCol = max($maxGridCol, $offset + $seats);
            $totalSeats += $seats;

            for ($n = 1; $n <= $seats; $n++) {
                if (!isset($inactiveLookup[$label . $n])) {
                    $activeSeats++;
                }
            }
        }

        $gridCols = (int) ($layout['gridCols'] ?? $maxGridCol);
        foreach ($layout['aislesV'] ?? [] as $aisleCol) {
            if (!is_numeric($aisleCol) || $aisleCol < 1 || $aisleCol >= max(2, $gridCols)) {
                $errors[] = "Posisi lorong vertikal ({$aisleCol}) berada di luar batas kolom (1–" . max(1, $gridCols - 1) . ").";
            }
        }

        foreach ($layout['aislesH'] ?? [] as $aisleRow) {
            if (!is_numeric($aisleRow) || $aisleRow < 1 || $aisleRow >= max(2, $rowCount)) {
                $errors[] = "Posisi lorong silang ({$aisleRow}) berada di luar batas baris (1–" . max(1, $rowCount - 1) . ").";
            }
        }

        if ($totalSeats < 1 || $activeSeats < 1) {
            $errors[] = "Studio harus memiliki minimal 1 kursi aktif.";
        }

        return $errors;
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'REGULAR' => 'Reguler',
            'PREMIERE' => 'Premiere',
            'IMAX' => 'IMAX',
            default => $type,
        };
    }
}
