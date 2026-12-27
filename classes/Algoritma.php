<?php
// Materi Desain & Analisis Algoritma
class Algoritma {
    // Linear Search: O(n) - memeriksa setiap baris terhadap kata kunci
    public static function linearSearch(array $rows, string $kw, array $fields): array {
        if ($kw === '') return $rows;
        $hasil = [];
        foreach ($rows as $r) {
            foreach ($fields as $f) {
                if (stripos((string)$r[$f], $kw) !== false) { $hasil[] = $r; break; }
            }
        }
        return $hasil;
    }
    // Bubble Sort: O(n^2) - cocok untuk data desa yang jumlahnya kecil
    public static function bubbleSort(array $rows, string $key, bool $asc = true): array {
        $n = count($rows);
        for ($i = 0; $i < $n - 1; $i++) {
            $tukar = false;
            for ($j = 0; $j < $n - $i - 1; $j++) {
                $cmp = strcasecmp((string)$rows[$j][$key], (string)$rows[$j + 1][$key]);
                if ($asc ? $cmp > 0 : $cmp < 0) {
                    [$rows[$j], $rows[$j + 1]] = [$rows[$j + 1], $rows[$j]];
                    $tukar = true;
                }
            }
            if (!$tukar) break;
        }
        return $rows;
    }
}
