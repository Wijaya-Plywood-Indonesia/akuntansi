<?php

namespace App\Exports;

use App\Services\ArusKasPerAkunService;
use App\Support\NomorJurnalBulanan;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Export Arus Kas: satu sheet per kas/bank yang dipilih, berisi debit, kredit
 * dan saldo berjalan untuk rentang tanggal tertentu.
 */
class ArusKasKasExport implements WithMultipleSheets
{
    /** @param string[] $kodeAkun kode sub anak akun kas/bank yang dipilih */
    public function __construct(
        protected string $tglDari,
        protected string $tglSampai,
        protected array $kodeAkun,
    ) {}

    public function sheets(): array
    {
        $start = Carbon::parse($this->tglDari)->startOfDay();
        $end = Carbon::parse($this->tglSampai)->endOfDay();
        $service = app(ArusKasPerAkunService::class);

        $sheets = [];
        foreach (array_values($this->kodeAkun) as $kode) {
            $hasil = $service->hitung($start, $end, [$kode]);
            $sheets[] = new ArusKasKasSheet($kode, $hasil, $start, $end);
        }

        return $sheets;
    }
}
