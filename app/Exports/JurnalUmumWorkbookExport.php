<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * File export Jurnal Umum berisi 2 sheet:
 *  1. "isi jurnal"         -> sheet lama, urut tgl + no jurnal di program (Desember dst. = nomor bulanan) [sheet default]
 *  2. "jurnal berkelompok" -> per tanggal dikelompokkan seperti jurnal Excel lama; kolom "no jurnal" =
 *     nomor baru 1,2,3,... dan kolom "no web" di sebelahnya = no jurnal asli di program
 */
class JurnalUmumWorkbookExport implements WithMultipleSheets
{
    public function __construct(
        protected ?string $tglDari = null,
        protected ?string $tglSampai = null,
        protected bool $formatJurnal = true,
    ) {}

    public function sheets(): array
    {
        return [
            new JurnalUmumLamaExport($this->tglDari, $this->tglSampai, $this->formatJurnal),
            new JurnalUmumExport($this->tglDari, $this->tglSampai, $this->formatJurnal, true),
        ];
    }
}