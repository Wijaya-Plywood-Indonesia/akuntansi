<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Nomor jurnal yang dilihat user: reset ke 1 tiap tanggal 1, berlaku mulai
 * MULAI (2026-12-01). Disimpan permanen di tabel `jurnal_nomor_bulanan`.
 *
 * - Nomor INTERNAL (kolom `jurnal` di semua tabel) tidak berubah dan tetap
 *   menjadi kunci relasi (lampiran, arus kas, buku besar, posting, dst).
 * - Jurnal bertanggal sebelum MULAI tidak punya pemetaan: nomor yang dilihat
 *   user = nomor internalnya (data lama dibiarkan).
 * - Nomor diberikan saat baris Jurnal Umum pertama sebuah jurnal dibuat
 *   (lihat hook di App\Models\JurnalUmum), jadi urutannya = urutan posting.
 */
class NomorJurnalBulanan
{
    public const MULAI = '2026-12-01';

    private const TABEL = 'jurnal_nomor_bulanan';

    /** @var array<int,int>|null cache seluruh pemetaan [internal => no] selama 1 request */
    private static ?array $semua = null;

    /** @var array<int,int> nomor yang diminta manual: [internal => no], dipakai hook sekali */
    private static array $rencana = [];

    /** Periode 'YYYY-MM' untuk tanggal ini, atau null bila tanggalnya sebelum MULAI (nomor lama). */
    public static function periodeDari($tgl): ?string
    {
        if (blank($tgl)) {
            return null;
        }

        $t = Carbon::parse($tgl)->toDateString();

        return $t >= self::MULAI ? substr($t, 0, 7) : null;
    }

    /** Nomor yang dilihat user untuk satu nomor internal. */
    public static function tampil(int|string|null $jurnal): int|string|null
    {
        if ($jurnal === null || $jurnal === '') {
            return $jurnal;
        }

        self::$semua ??= DB::table(self::TABEL)->pluck('no', 'jurnal')->map(fn ($v) => (int) $v)->all();

        return self::$semua[(int) $jurnal] ?? $jurnal;
    }

    /**
     * Untuk Jurnal Pembantu: jurnal yang belum diposting (belum punya nomor bulanan)
     * tapi bertanggal Desember dst. memakai nomor sementara -> tampil "draft 2737".
     */
    public static function tampilHeader(int|string|null $jurnal, $tglTransaksi): int|string|null
    {
        $no = self::tampil($jurnal);

        if ($no === $jurnal && self::periodeDari($tglTransaksi) !== null && ! self::adaPemetaan((int) $jurnal)) {
            return 'draft '.$jurnal;
        }

        return $no;
    }

    public static function adaPemetaan(int $jurnal): bool
    {
        return DB::table(self::TABEL)->where('jurnal', $jurnal)->exists();
    }

    /** Nomor internal dari nomor yang dilihat user pada periode tertentu (null bila belum ada). */
    public static function cariInternal(string $periode, int $no): ?int
    {
        $j = DB::table(self::TABEL)->where('periode', $periode)->where('no', $no)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('jurnal_umums')->whereColumn('jurnal_umums.jurnal', self::TABEL.'.jurnal'))
            ->value('jurnal');

        return $j !== null ? (int) $j : null;
    }

    /** Nomor bulan berikutnya untuk periode ini (maks + 1). */
    public static function berikutnya(string $periode): int
    {
        // Hanya nomor yang jurnalnya MASIH ADA di Jurnal Umum. Nomor "yatim" (jurnalnya sudah
        // dihapus) tidak dihitung, jadi nomor yang kosong karena dihapus dipakai lagi.
        return (int) (DB::table(self::TABEL)->where('periode', $periode)
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('jurnal_umums')->whereColumn('jurnal_umums.jurnal', self::TABEL.'.jurnal'))
            ->max('no') ?? 0) + 1;
    }

    /**
     * Semua nomor internal yang cocok dengan angka yang diketik user di pencarian:
     * jurnal bulanan bernomor itu + jurnal lama (tanpa pemetaan) yang nomor internalnya itu.
     *
     * @return array<int,int>
     */
    public static function internalDariNomorTampil(int $no): array
    {
        $hasil = DB::table(self::TABEL)->where('no', $no)->pluck('jurnal')->map(fn ($v) => (int) $v)->all();

        if (! self::adaPemetaan($no)) {
            $hasil[] = $no;
        }

        return $hasil;
    }

    /** Minta nomor tertentu untuk jurnal internal ini (dipakai input manual), sebelum baris dibuat. */
    public static function rencanakan(int $jurnal, int $no): void
    {
        self::$rencana[$jurnal] = $no;
    }

    /**
     * Pastikan jurnal ini punya nomor bulanan. Dipanggil dari hook pembuatan baris
     * Jurnal Umum; baris ke-2 dst. dari jurnal yang sama tidak mengubah apa-apa.
     */
    public static function pastikan(int $jurnal, $tgl): void
    {
        $periode = self::periodeDari($tgl);
        if ($periode === null) {
            return; // jurnal lama: tanpa pemetaan
        }

        $sudahAdaBaris = DB::table('jurnal_umums')->where('jurnal', $jurnal)->exists();

        if (self::adaPemetaan($jurnal)) {
            if ($sudahAdaBaris) {
                return; // jurnal ini sudah berjalan
            }
            // Pemetaan yatim (semua baris jurnal itu pernah dihapus lalu nomor internalnya dipakai lagi).
            DB::table(self::TABEL)->where('jurnal', $jurnal)->delete();
            self::$semua = null;
        }

        $diminta = self::$rencana[$jurnal] ?? null;
        unset(self::$rencana[$jurnal]);

        for ($i = 0; $i < 5; $i++) {
            $no = $diminta ?? self::berikutnya($periode);

            // Singkirkan pemetaan yatim yang masih memegang nomor ini (unique periode+no).
            DB::table(self::TABEL)->where('periode', $periode)->where('no', $no)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('jurnal_umums')->whereColumn('jurnal_umums.jurnal', self::TABEL.'.jurnal'))
                ->delete();

            try {
                DB::table(self::TABEL)->insert([
                    'jurnal' => $jurnal,
                    'periode' => $periode,
                    'no' => $no,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                self::$semua = null;

                return;
            } catch (QueryException $e) {
                if ((int) $e->getCode() !== 23000) {
                    throw $e;
                }
                if (self::adaPemetaan($jurnal)) {
                    return; // proses lain sudah memberi nomor untuk jurnal ini
                }
                $diminta = null; // nomor bentrok -> ambil yang berikutnya
            }
        }

        throw new \RuntimeException("Gagal memberi nomor bulanan untuk jurnal {$jurnal}.");
    }

    /** Hapus pemetaan bila jurnal ini sudah tidak punya baris di Jurnal Umum. */
    public static function bersihkanBilaKosong(int $jurnal): void
    {
        if (! DB::table('jurnal_umums')->where('jurnal', $jurnal)->exists()) {
            DB::table(self::TABEL)->where('jurnal', $jurnal)->delete();
            self::$semua = null;
        }
    }

    public static function lupakanCache(): void
    {
        self::$semua = null;
    }
}
