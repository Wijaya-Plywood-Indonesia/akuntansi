<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * File export Jurnal Umum: satu sheet "jurnal berkelompok".
 * Per tanggal dikelompokkan seperti jurnal Excel lama; kolom "no jurnal" = nomor baru 1,2,3,...
 * dan kolom "no web" di sebelahnya = no jurnal asli di program.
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
        ];
    }
}