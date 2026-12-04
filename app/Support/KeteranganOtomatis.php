<?php

namespace App\Support;

/**
 * Membuang teks bawaan sistem dari keterangan.
 *
 * ERP pusat mengirim catatan pembayaran nota berawalan "Metode bayar ERP: <Tunai|Transfer>".
 * Menu Pelunasan lalu menambahkan catatan yang diketik user di belakangnya, misalnya
 *   "Metode bayar ERP: Transfer | industri"
 * padahal yang diisi user hanya "industri". Awalan itu bukan keterangan yang diinput
 * manusia, jadi dibuang di tampilan dan saat jurnal pelunasan dibuat.
 *
 *   "Metode bayar ERP: Transfer | industri"        -> "industri"
 *   "Metode bayar ERP: Tunai | kas bu eddy (...)"  -> "kas bu eddy (...)"
 *   "Metode bayar ERP: Tunai"                      -> ""   (user tidak mengisi catatan)
 *   teks lain                                      -> tidak berubah
 */
class KeteranganOtomatis
{
    private const RE_ERP = '/^\s*Metode bayar ERP:[^|]*(?:\|\s*|$)/iu';

    public static function bersihkan(?string $teks): ?string
    {
        if ($teks === null || $teks === '') {
            return $teks;
        }

        if (! preg_match(self::RE_ERP, $teks)) {
            return $teks;
        }

        return trim((string) preg_replace(self::RE_ERP, '', $teks, 1));
    }
}
