<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * File export Jurnal Umum berisi 2 sheet:
 *  1. "jurnal berkelompok"  -> sheet utama: per tanggal dikelompokkan seperti jurnal Excel lama
 *  2. "isi jurnal"          -> urut tgl, no jurnal (tidak berubah)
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
            new JurnalUmumExport($this->tglDari, $this->tglSampai, $this->formatJurnal, true),
            new JurnalUmumExport($this->tglDari, $this->tglSampai, $this->formatJurnal, false),
        ];
    }
}