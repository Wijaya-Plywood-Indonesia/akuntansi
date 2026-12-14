<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class JurnalUmum extends Model
{
    // Inisiasi table 
    protected $guarded = [];

    protected $fillable = [
        'tgl',
        'jurnal',
        'no_akun',
        'id_barang',
        'id_pembeli',
        'id_supplier',
        'nama_akun',
        'nama',
        'banyak',
        'mm',
        'm3',
        'harga',
        'keterangan',
        'hit_kbk',
        'no-dokumen',
        'map',
        'diposting_oleh',
        'melunasi_id',
    ];

    // Database Casting
    protected $casts = [
        'tgl' => 'date',
        'jurnal' => 'integer',
        'no_akun' => 'string',
        'banyak' => 'decimal:4',
        'harga' => 'decimal:2',
    ];

    // Accessor and Mutator to map no_dokumen (used in PHP/Blade/Livewire) to no-dokumen (database column)
    public function getNoDokumenAttribute()
    {
        return $this->attributes['no-dokumen'] ?? null;
    }

    public function setNoDokumenAttribute($value)
    {
        $this->attributes['no-dokumen'] = $value;
    }

    // RelationShip
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier');
    }

    public function pembeli()
    {
        return $this->belongsTo(Pembeli::class, 'id_pembeli');
    }

    // User yang memposting baris jurnal ini ke Jurnal Umum
    public function pemosting()
    {
        return $this->belongsTo(User::class, 'diposting_oleh');
    }

    public function subAkun()
    {
        return $this->belongsTo(
            SubAnakAkun::class,
            'no_akun',
            'kode_sub_anak_akun'
        );
    }
    public function anakAkun()
    {
        return $this->subAkun?->anakAkun();
    }

    public function indukAkun()
    {
        return $this->subAkun?->indukAkun();
    }

    // Nilai baris jurnal, mengikuti hit_kbk (samakan dengan rumus di
    // Filament\Pages\JurnalUmum agar Debit/Kredit di sini konsisten
    // dengan yang ditampilkan di halaman Jurnal Umum & Buku Pembantu):
    //   b -> banyak * harga | m -> m3 * harga | selain itu -> harga
    public function getNilaiAttribute()
    {
        $hitKbk = strtolower((string) $this->hit_kbk);

        return match ($hitKbk) {
            'b' => (float) $this->banyak * (float) $this->harga,
            'm' => (float) $this->m3 * (float) $this->harga,
            default => (float) $this->harga,
        };
    }

    // Perhitungan Debit dan Kredit
    public function getDebitAttribute()
    {
        return in_array(strtolower($this->map), ['d', 'debit'])
            ? $this->nilai
            : 0;
    }

    public function getKreditAttribute()
    {
        return in_array(strtolower($this->map), ['k', 'kredit'])
            ? $this->nilai
            : 0;
    }

    /**
     * Sama seperti di JurnalPembantuHeader — bersihkan lampiran yang jadi
     * sampah kalau nomor jurnal ini (setelah baris JurnalUmum dihapus)
     * ternyata sudah tidak punya baris apa pun lagi sama sekali, baik di
     * sini maupun di jurnal_pembantu_headers.
     */
    protected static function booted(): void
    {
        // Catat siapa yang memposting. Kalau pemanggil sudah mengisi
        // diposting_oleh secara eksplisit (mis. PostingJurnalPembantuService),
        // nilai itu yang dipakai; kalau belum, pakai user yang sedang login.
        static::creating(function (self $jurnal) {
            if (empty($jurnal->diposting_oleh) && Auth::check()) {
                $jurnal->diposting_oleh = Auth::id();
            }

            // Nomor jurnal bulanan (reset tiap tanggal 1, mulai 2026-12-01):
            // diberikan saat baris pertama sebuah jurnal dibuat.
            if (! empty($jurnal->jurnal) && ! empty($jurnal->tgl)) {
                \App\Support\NomorJurnalBulanan::pastikan((int) $jurnal->jurnal, $jurnal->tgl);
            }
        });

        static::deleted(function (self $jurnal) {
            JurnalPembantuHeader::bersihkanLampiranJikaKosong((int) $jurnal->jurnal);
            \App\Support\NomorJurnalBulanan::bersihkanBilaKosong((int) $jurnal->jurnal);
        });
    }
}