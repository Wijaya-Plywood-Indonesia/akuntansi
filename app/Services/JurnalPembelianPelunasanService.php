<?php

namespace App\Services;

use App\Models\BukuKitab;
use App\Models\Pembelian;
use App\Models\RekeningPerusahaan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class JurnalPembelianPelunasanService
{
    public function __construct(
        private readonly BukuKitabJurnalService $engine,
    ) {}

    /**
     * Posting jurnal pelunasan hutang pembelian (mendukung TUNAI, TRANSFER, atau campur).
     *
     * @param  array<int, array{metode: string, nominal: float, rekening_perusahaan_id?: int|null}>  $bayarList
     */
    public function buatJurnalPelunasan(
        Pembelian $pembelian,
        array $bayarList,
        int $userId,
        ?string $keterangan = null,
    ): void {
        $bayarList = array_values(array_filter($bayarList, fn ($item) => (float) ($item['nominal'] ?? 0) > 0));

        if (empty($bayarList)) {
            return;
        }

        DB::transaction(function () use ($pembelian, $bayarList, $userId, $keterangan) {
            $noJurnal = $this->engine->generateNoJurnal('pembelian_barang', $pembelian->tanggal ?? now());

            foreach ($bayarList as $item) {
                $nominal = (float) $item['nominal'];
                $kodeKitab = $this->resolveKodeKitab($item['metode'], $item['rekening_perusahaan_id'] ?? null);

                $this->engine->buatJurnalDariKitab(
                    kodeKitab: $kodeKitab,
                    context: [
                        'hutang_usaha' => $nominal,
                        'nominal_kas' => $nominal,
                    ],
                    noDokumen: $pembelian->nomor_nota,
                    tglTransaksi: now(),
                    modulAsal: 'pembelian_barang',
                    jenisTransaksi: 'bm',
                    userId: $userId,
                    jenisPihak: 'supplier',
                    namaPihak: $pembelian->supplier_name ?: 'Supplier',
                    keteranganDefault: $keterangan ?: 'Pelunasan Hutang Pembelian',
                    noJurnalOverride: $noJurnal,
                );
            }
        });
    }

    private function resolveKodeKitab(string $metode, ?int $rekeningPerusahaanId): string
    {
        if ($metode === 'TRANSFER' && $rekeningPerusahaanId) {
            $rekening = RekeningPerusahaan::with('subAnakAkun')->find($rekeningPerusahaanId);
            if ($rekening?->subAnakAkun?->no_akun) {
                $kitab = BukuKitab::where('kode', 'like', 'pembelian_bayar_dibelakang_lunas%')
                    ->whereHas('details', fn ($q) => $q->where('no_akun', $rekening->subAnakAkun->no_akun))
                    ->value('kode');

                if ($kitab) {
                    return $kitab;
                }
            }
        }

        if (! BukuKitab::where('kode', 'pembelian_bayar_dibelakang_lunas')->exists()) {
            throw new RuntimeException('Template Buku Kitab "pembelian_bayar_dibelakang_lunas" tidak ditemukan.');
        }

        return 'pembelian_bayar_dibelakang_lunas';
    }
}
