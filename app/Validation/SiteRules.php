<?php

namespace App\Validation;

/** Aturan validasi tambahan website satker. */
class SiteRules
{
    /** Tanggal (Y-m-d) tidak boleh sebelum tanggal di isian lain, mis. date_not_before[date]. Kosong = lolos. */
    public function date_not_before($str, string $field, array $data): bool
    {
        $other = (string) ($data[$field] ?? '');
        if ($str === null || $str === '' || $other === '') {
            return true;
        }

        return (string) $str >= $other;
    }

    /** Tahun tanggal (Y-m-d) masuk akal: dari tahun pertama s.d. tahun ini + N, mis. year_between[2000,5]. Kosong = lolos. */
    public function year_between($str, string $params): bool
    {
        if ($str === null || $str === '') {
            return true;
        }
        [$min, $ahead] = array_map('intval', array_pad(explode(',', $params), 2, 5));
        $y = (int) substr((string) $str, 0, 4);

        return $y >= $min && $y <= (int) date('Y') + $ahead;
    }
}
