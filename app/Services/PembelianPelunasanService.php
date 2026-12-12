<?php

namespace App\Services;

use App\Models\Pembelian;
use App\Models\PembelianMetodePembayaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PembelianPelunasanService
{
    public const METODE_TUNAI = 'TUNAI';

    public const METODE_TRANSFER = 'TRANSFER';

    public const METODE_CAMPUR = 'TUNAI & TRANSFER';

    public function __construct(
        private readonly JurnalPembelianPelunasanService $jurnalService,
    ) {}

    public function queryBelumLunas(?string $search = null): Builder
    {
        return Pembelian::query()
            ->whereNotNull('validated_by')
            ->whereNotIn('status', [Pembelian::STATUS_LUNAS, Pembelian::STATUS_BATAL])
            ->when($search, function (Builder $query) use ($search) {
                $query->where(function (Builder $q) use ($search) {
                    $q->where('nomor_nota', 'like', "%{$search}%")
                        ->orWhere('supplier_name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('tanggal');
    }

    public function getBelumLunas(?string $search = null, int $limit = 20): Collection
    {
        return $this->queryBelumLunas($search)->limit($limit)->get();
    }

    public function totalTerbayar(Pembelian $pembelian): float
    {
        return (float) $pembelian->metodePembayarans()->sum('amount');
    }

    public function sisaTagihan(Pembelian $pembelian): float
    {
        return max(0, (float) $pembelian->grand_total - $this->totalTerbayar($pembelian));
    }

    public function bisaDilunasi(Pembelian $pembelian): bool
    {
        return ! empty($pembelian->validated_by)
            && $pembelian->status !== Pembelian::STATUS_BATAL
            && $pembelian->status !== Pembelian::STATUS_LUNAS
            && $this->sisaTagihan($pembelian) > 0;
    }

    /**
     * Proses pelunasan pembelian (mendukung TUNAI, TRANSFER, atau TUNAI & TRANSFER).
     *
     * @param  array{
     *     metode_pembayaran: string,
     *     nominal?: float|int,
     *     nominal_tunai?: float|int,
     *     nominal_transfer?: float|int,
     *     rekening_perusahaan_id?: int|null,
     *     keterangan?: string|null,
     * }  $payload
     */
    public function prosesPelunasan(Pembelian $pembelian, array $payload): Pembelian
    {
        if (! $this->bisaDilunasi($pembelian)) {
            throw new RuntimeException('Nota pembelian ini tidak memenuhi syarat untuk dilunasi.');
        }

        $metode = $payload['metode_pembayaran'] ?? self::METODE_TUNAI;
        $sisa = $this->sisaTagihan($pembelian);

        $bayarList = [];
        if ($metode === self::METODE_CAMPUR) {
            $tunai = (float) ($payload['nominal_tunai'] ?? 0);
            $transfer = (float) ($payload['nominal_transfer'] ?? 0);
            $nominal = $tunai + $transfer;

            if ($tunai > 0) {
                $bayarList[] = ['metode' => self::METODE_TUNAI, 'nominal' => $tunai, 'rekening_perusahaan_id' => null];
            }
            if ($transfer > 0) {
                if (empty($payload['rekening_perusahaan_id'])) {
                    throw new InvalidArgumentException('Rekening perusahaan wajib dipilih untuk pembayaran transfer.');
                }
                $bayarList[] = [
                    'metode' => self::METODE_TRANSFER,
                    'nominal' => $transfer,
                    'rekening_perusahaan_id' => (int) $payload['rekening_perusahaan_id'],
                ];
            }
        } else {
            $nominal = (float) ($payload['nominal'] ?? 0);
            if ($metode === self::METODE_TRANSFER && empty($payload['rekening_perusahaan_id'])) {
                throw new InvalidArgumentException('Rekening perusahaan wajib dipilih untuk pembayaran transfer.');
            }
            $bayarList[] = [
                'metode' => $metode,
                'nominal' => $nominal,
                'rekening_perusahaan_id' => $metode === self::METODE_TRANSFER ? (int) $payload['rekening_perusahaan_id'] : null,
            ];
        }

        if ($nominal <= 0) {
            throw new InvalidArgumentException('Nominal pelunasan harus lebih besar dari 0.');
        }

        if ($nominal > $sisa) {
            throw new InvalidArgumentException('Nominal pelunasan melebihi sisa tagihan.');
        }

        $userId = (int) (Auth::id() ?? 1);
        $keterangan = $payload['keterangan'] ?? null;

        return DB::transaction(function () use ($pembelian, $bayarList, $nominal, $sisa, $userId, $keterangan) {
            foreach ($bayarList as $item) {
                PembelianMetodePembayaran::create([
                    'pembelian_id' => $pembelian->id,
                    'payment_method' => $item['metode'] === self::METODE_TRANSFER
                        ? PembelianMetodePembayaran::METODE_TRANSFER
                        : PembelianMetodePembayaran::METODE_TUNAI,
                    'rekening_perusahaan_id' => $item['rekening_perusahaan_id'],
                    'amount' => $item['nominal'],
                    'tanggal_bayar' => now()->toDateString(),
                    'catatan' => $keterangan,
                    'created_by' => $userId,
                    'validated_by' => $userId,
                    'tanggal_validasi' => now(),
                ]);
            }

            $sisaSetelah = max(0, $sisa - $nominal);
            $pembelian->update([
                'status' => $sisaSetelah <= 0 ? Pembelian::STATUS_LUNAS : Pembelian::STATUS_CICILAN,
            ]);

            $this->jurnalService->buatJurnalPelunasan($pembelian, $bayarList, $userId, $keterangan);

            return $pembelian->fresh(['metodePembayarans']);
        });
    }
}
