<?php

namespace App\Filament\Pages;

use App\Exports\JurnalUmumWorkbookExport;
use App\Models\Barang;
use App\Models\JurnalLampiran;
use App\Models\JurnalUmum as JurnalModel;
use App\Models\Pembeli;
use App\Models\Supplier;
use App\Models\SubAnakAkun;
use App\Services\NomorJurnalService;
use App\Support\NomorJurnalBulanan;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;
use UnitEnum;

class JurnalUmum extends Page implements HasActions, HasForms
{
    use HasPageShield;
    use InteractsWithActions;
    use InteractsWithForms;

    protected string $view = 'filament.pages.jurnal-umum';

    protected static UnitEnum|string|null $navigationGroup = 'Jurnal & Akuntansi';

    protected static ?string $title = 'Jurnal Umum';

    public $tgl;

    public $jurnal;

    // true jika No. Jurnal diketik manual oleh user (tidak otomatis diganti
    // saat simpan walau nomor itu sudah dipakai jurnal lain).
    public bool $jurnalManual = false;

    public $no_dokumen;

    // Pelunasan: id baris piutang/hutang yang dilunasi (opsional, hanya akun piutang/hutang BK BM).
    public $melunasi_id = null;

    // true = admin sudah diingatkan soal pilihan "melunasi yang mana", klik Masukkan Draft berikutnya langsung lanjut.
    public bool $lewatiMelunasi = false;

    public $no_akun;

    public $nama_akun;

    public $nama;

    public $keterangan;

    public $harga = '';

    public $total = '';

    public $banyak = '';

    public $mm = '';

    public $m3 = '';

    public $hit_kbk = '';

    public $map = 'd';

    public $items = [];

    // ── Pemilihan barang saat akun punya barang terkait ──────────
    public $id_barang = null;

    public array $barangOptions = [];

    public bool $showBarangPicker = false;

    // ── Pemilihan pembeli saat akun ditandai sebagai Buku Pembantu Piutang ──
    public $id_pembeli = null;

    // 'piutang' (pilih Pembeli -> id_pembeli) atau 'utang' (pilih Supplier -> id_supplier).
    // Picker yang sama dipakai untuk keduanya; opsinya yang beda.
    public ?string $pihakTipe = null;

    public array $pembeliOptions = [];

    public bool $showPembeliPicker = false;

    public bool $wasBalanced = false;

    // Deep-link dari Rekap Arus Kas (tombol "Lihat di Jurnal") mengisi
    // properti ini lewat query string, lalu applyFilter() dipanggil
    // otomatis di mount() jika keduanya terisi.
    #[Url]
    public $filterTglDariInput = '';

    #[Url]
    public $filterTglSampaiInput = '';

    public $filterTglDari = '';

    public $filterTglSampai = '';

    // Search bebas (nama akun, nama, keterangan, no. akun/dokumen, no. jurnal)
    // supaya tidak perlu scroll manual mencari baris tertentu.
    public $search = '';

    // Deep-link "Lihat di Jurnal" dari Rekap Arus Kas: jika terisi, tabel
    // history hanya menampilkan SATU nomor jurnal ini, mengabaikan filter
    // tanggal & pagination biasa. Tombol "Tampilkan Semua Jurnal" di view
    // akan mengosongkan ini lagi.
    #[Url]
    public $filterJurnalNomor = null;

    // Aktif saat user klik angka "Selisih" di header: tabel hanya menampilkan
    // nomor jurnal yang debit != kreditnya, barisnya diberi warna merah.
    public bool $filterTidakBalance = false;

    public int $perPage = 50;

    public bool $hasMorePages = true;

    public bool $isLoadingMore = false;

    public array $selectedIds = [];

    public bool $selectAll = false;

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function mount(): void
    {
        $draft = session()->get('jurnal_draft', []);

        $this->tgl = $draft['tgl'] ?? now()->format('Y-m-d');
        $this->items = $draft['items'] ?? [];
        $this->harga = $draft['harga'] ?? '';
        $this->no_dokumen = $draft['nodok'] ?? '';
        $this->nama = $draft['nama'] ?? '';
        $this->mm = $draft['mm'] ?? '';
        $this->m3 = $draft['m3'] ?? '';
        $this->hit_kbk = $draft['hitkbk'] ?? '';
        $this->jurnal = $draft['kode'] ?? $this->getNextJurnalNumber();
        $this->jurnalManual = (bool) ($draft['jurnal_manual'] ?? false);
        $this->total = $draft['total'] ?? '';
        $this->banyak = $draft['banyak'] ?? (strtolower($this->hit_kbk) === 'b' ? 1 : '');

        $savedMap = $draft['map'] ?? 'd';
        $this->map = in_array(strtolower($savedMap), ['d', 'k']) ? strtolower($savedMap) : 'd';

        // Deep-link dari Rekap Arus Kas: jika query string filter tanggal
        // sudah terisi (lewat #[Url]), langsung terapkan sebagai filter aktif.
        // Tidak perlu jika yang dipakai adalah deep-link nomor jurnal tunggal
        // (filterJurnalNomor), karena mode itu sudah menampilkan barisnya
        // sendiri tanpa perlu filter tanggal.
        if (blank($this->filterJurnalNomor) && filled($this->filterTglDariInput) && filled($this->filterTglSampaiInput)) {
            $this->applyFilter();
        }
    }

    /**
     * Nomor jurnal yang DILIHAT user di form untuk tanggal yang sedang dipilih:
     * - tanggal sebelum 2026-12-01 : nomor lama (maks nomor internal + 1)
     * - tanggal Desember dst.      : nomor bulanan berikutnya (reset 1 tiap bulan)
     */
    protected function getNextJurnalNumber(): int
    {
        $periode = NomorJurnalBulanan::periodeDari($this->tgl ?? now()->format('Y-m-d'));

        if ($periode !== null) {
            return NomorJurnalBulanan::berikutnya($periode);
        }

        return $this->nomorInternalBerikutnya();
    }

    /** Nomor internal berikutnya (maks nomor di Jurnal Umum + 1) — perilaku lama. */
    protected function nomorInternalBerikutnya(): int
    {
        $last = JurnalModel::max('jurnal');

        return $last ? (int) $last + 1 : 1;
    }

    /**
     * Nomor INTERNAL untuk jurnal di form (kunci lampiran foto dll). Jurnal lama:
     * sama dengan nomor yang tampil. Jurnal bulanan: nomor internal jurnal yang
     * sudah ada, atau calon nomor internal baru (maks Jurnal Umum/Pembantu + 1).
     */
    public function nomorInternalForm(): int
    {
        $periode = NomorJurnalBulanan::periodeDari($this->tgl ?? now()->format('Y-m-d'));

        if ($periode === null) {
            return (int) $this->jurnal;
        }

        $ada = NomorJurnalBulanan::cariInternal($periode, (int) $this->jurnal);
        if ($ada !== null) {
            return $ada;
        }

        return $this->calonNomorInternalBaru();
    }

    /** Calon nomor internal untuk jurnal baru: maks nomor di Jurnal Umum / Jurnal Pembantu + 1. */
    protected function calonNomorInternalBaru(): int
    {
        return max(
            (int) (JurnalModel::max('jurnal') ?? 0),
            (int) (\App\Models\JurnalPembantuHeader::max('jurnal') ?? 0)
        ) + 1;
    }

    /** Tanggal form berubah -> nomor otomatis ikut menyesuaikan bulannya (kecuali diketik manual). */
    public function updatedTgl($value): void
    {
        if (! $this->jurnalManual) {
            $this->jurnal = $this->getNextJurnalNumber();

            foreach ($this->items as &$item) {
                $item['jurnal'] = $this->jurnal;
            }
            unset($item);
        }

        $this->persistDraftState();
    }

    private function persistDraftState(): void
    {
        session()->put('jurnal_draft', [
            'items' => $this->items,
            'kode' => $this->jurnal,
            'jurnal_manual' => $this->jurnalManual,
            'tgl' => $this->tgl,
            'map' => $this->map,
            'harga' => $this->harga,
            'banyak' => $this->banyak,
            'nodok' => $this->no_dokumen,
            'nama' => $this->nama,
            'mm' => $this->mm,
            'm3' => $this->m3,
            'hitkbk' => $this->hit_kbk,
            'total' => $this->total,
        ]);
    }

    /**
     * No. Jurnal bisa diedit manual. Nilai harus angka bulat > 0; jika tidak
     * valid, dikembalikan ke nomor berikutnya otomatis. Semua item draft ikut
     * diperbarui ke nomor yang baru.
     */
    public function updatedJurnal($value): void
    {
        $value = trim((string) $value);

        if ($value === '' || ! ctype_digit($value) || (int) $value < 1) {
            $this->jurnal = $this->getNextJurnalNumber();
            $this->jurnalManual = false;
            $this->dispatch('toast', type: 'error', title: 'No. Jurnal tidak valid', msg: 'Isi dengan angka bulat lebih dari 0.');
        } else {
            $this->jurnal = (int) $value;
            $this->jurnalManual = true;
        }

        foreach ($this->items as &$item) {
            $item['jurnal'] = $this->jurnal;
        }
        unset($item);

        $this->persistDraftState();
    }

    /**
     * ── FITUR EXPORT JURNAL UMUM ──────────────────────────────
     * Menampilkan tombol "Export Excel" di header halaman.
     * Saat diklik, muncul modal untuk memilih rentang tanggal,
     * lalu file .xlsx otomatis terdownload dengan format yang
     * sama persis seperti sheet "isi jurnal" pada file referensi.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportJurnal')
                ->label('Export Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->modalHeading('Export Jurnal Umum')
                ->modalDescription('Pilih rentang tanggal yang ingin diexport. Kosongkan jika ingin export semua data.')
                ->modalSubmitActionLabel('Export')
                ->form([
                    Grid::make(2)->schema([
                        DatePicker::make('tgl_dari')
                            ->label('Dari Tanggal')
                            ->native(true),
                        DatePicker::make('tgl_sampai')
                            ->label('Sampai Tanggal')
                            ->native(true)
                            ->default(now()->format('Y-m-d')),
                    ]),
                ])
                ->action(function (array $data) {
                    $tglDari = $data['tgl_dari'] ?? null;
                    $tglSampai = $data['tgl_sampai'] ?? null;

                    $fileName = 'jurnal-umum';
                    if ($tglDari || $tglSampai) {
                        $fileName .= '_'.($tglDari ?: 'awal').'_sd_'.($tglSampai ?: 'akhir');
                    }
                    $fileName .= '.xlsx';

                    return Excel::download(
                        new JurnalUmumWorkbookExport($tglDari, $tglSampai),
                        $fileName
                    );
                }),
        ];
    }

    /**
     * Nomor jurnal yang total debit-nya TIDAK sama dengan total kredit-nya
     * (dihitung dengan rumus yang sama persis dengan total di header halaman).
     *
     * @return array<int, float>  [no_jurnal => selisih (debit - kredit)]
     */
    protected function hitungJurnalTidakBalance(): array
    {
        $nilai = "ROUND(CASE LOWER(hit_kbk) WHEN 'b' THEN banyak * harga WHEN 'm' THEN m3 * harga ELSE harga END, 2)";

        return JurnalModel::query()
            ->whereNotNull('jurnal')
            ->selectRaw("
                jurnal,
                SUM(CASE WHEN LOWER(map) IN ('d','debit') THEN {$nilai} ELSE 0 END) AS total_d,
                SUM(CASE WHEN LOWER(map) IN ('k','kredit') THEN {$nilai} ELSE 0 END) AS total_k
            ")
            ->groupBy('jurnal')
            ->havingRaw('ABS(total_d - total_k) >= 0.01')
            ->orderByDesc('jurnal')
            ->get()
            ->mapWithKeys(fn ($r) => [(int) $r->jurnal => round((float) $r->total_d - (float) $r->total_k, 2)])
            ->all();
    }

    /**
     * Dipanggil saat angka "Selisih" di header diklik.
     */
    public function tampilkanJurnalTidakBalance(): void
    {
        if (empty($this->hitungJurnalTidakBalance())) {
            $this->dispatch('toast', type: 'info', title: 'Tidak ada jurnal timpang', msg: 'Semua nomor jurnal balance. Selisih di header kemungkinan karena filter tanggal/pencarian yang memotong sebagian baris sebuah jurnal.');

            return;
        }

        $this->filterJurnalNomor = null;
        $this->filterTidakBalance = true;
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    protected function getViewData(): array
    {
        $modeJurnalTunggal = filled($this->filterJurnalNomor);
        $modeTidakBalance = $this->filterTidakBalance && ! $modeJurnalTunggal;
        $jurnalTidakBalance = $modeTidakBalance ? $this->hitungJurnalTidakBalance() : null;

        // ── URUTAN: nomor jurnal terbaru di atas (1 jurnal tetap menyatu),
        //    di dalam 1 nomor jurnal DEBIT dulu semua baru KREDIT,
        //    lalu urutan input asli (id).
        $query = JurnalModel::query()
            ->orderByDesc('jurnal')
            ->orderByRaw("CASE WHEN LOWER(map) IN ('d','debit') THEN 0 ELSE 1 END")
            ->orderBy('id');

        if ($modeJurnalTunggal) {
            $query->where('jurnal', $this->filterJurnalNomor);
        } elseif ($modeTidakBalance) {
            // Abaikan filter tanggal: tampilkan SEMUA jurnal timpang (utuh, semua barisnya).
            $query->whereIn('jurnal', array_keys($jurnalTidakBalance) ?: [0]);
        } else {
            if (! empty($this->filterTglDari)) {
                $query->whereDate('tgl', '>=', $this->filterTglDari);
            }
            if (! empty($this->filterTglSampai)) {
                $query->whereDate('tgl', '<=', $this->filterTglSampai);
            }
        }

        if (filled($this->search)) {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('nama_akun', 'like', "%{$needle}%")
                    ->orWhere('nama', 'like', "%{$needle}%")
                    ->orWhere('keterangan', 'like', "%{$needle}%")
                    ->orWhere('no_akun', 'like', "%{$needle}%")
                    ->orWhere('no-dokumen', 'like', "%{$needle}%")
                    ->orWhere('mm', 'like', "%{$needle}%");
                if (is_numeric($needle)) {
                    $q->orWhereIn('jurnal', NomorJurnalBulanan::internalDariNomorTampil((int) $needle));
                }
            });
        }

        // ── FIX: tambahkan selectRaw "total" agar kolom Debit/Kredit
        //         per baris di tabel history tidak menampilkan 0.
        //         Sebelumnya hanya select() kolom mentah tanpa "total",
        //         sehingga $hj->total selalu null di Blade.
        $modeDaftarPenuh = $modeJurnalTunggal || $modeTidakBalance;

        $data = $query->limit($modeDaftarPenuh ? 1000 : $this->perPage + 1)
            ->select([
                'id',
                'tgl',
                'jurnal',
                'no-dokumen',
                'no_akun',
                'nama_akun',
                'nama',
                'mm',
                'keterangan',
                'hit_kbk',
                'banyak',
                'm3',
                'harga',
                'map',
                'id_barang',
                'diposting_oleh',
            ])
            ->selectRaw("
                CASE LOWER(hit_kbk)
                    WHEN 'b' THEN banyak * harga
                    WHEN 'm' THEN m3 * harga
                    ELSE harga
                END as total
            ")
            ->get();

        $this->hasMorePages = $modeDaftarPenuh ? false : ($data->count() > $this->perPage);
        $historyJurnals = $modeDaftarPenuh ? $data : $data->take($this->perPage);

        // ── Ambil nama barang untuk baris yang punya id_barang ──────
        $barangIds = $historyJurnals->pluck('id_barang')->filter()->unique()->values();
        if ($barangIds->isNotEmpty()) {
            $barangNames = Barang::whereIn('id', $barangIds)->pluck('nama_barang', 'id');
            $historyJurnals->each(function ($hj) use ($barangNames) {
                $hj->nama_barang = $hj->id_barang ? ($barangNames[$hj->id_barang] ?? null) : null;
            });
        } else {
            $historyJurnals->each(function ($hj) {
                $hj->nama_barang = null;
            });
        }

        // ── Ambil nama user pemosting untuk kolom "Diposting Oleh" ──
        $pemostingIds = $historyJurnals->pluck('diposting_oleh')->filter()->unique()->values();
        $pemostingNames = $pemostingIds->isNotEmpty()
            ? \App\Models\User::whereIn('id', $pemostingIds)->pluck('name', 'id')
            : collect();

        // Nomor yang dilihat user (jurnal Desember dst. = nomor bulanan; jurnal lama = nomor lama).
        $historyJurnals->each(function ($hj) {
            $hj->no_jurnal_tampil = NomorJurnalBulanan::tampil($hj->jurnal);
        });

        $historyJurnals->each(function ($hj) use ($pemostingNames) {
            $hj->nama_pemosting = $hj->diposting_oleh
                ? ($pemostingNames[$hj->diposting_oleh] ?? null)
                : null;
        });

        // ── Rapikan tampilan jurnal otomatis (MASUK/REP/ROT/DRY/JOIN/KEDI/HP) ──
        // Hanya untuk tampilan: baris ini cuma dibaca (select sebagian kolom,
        // tidak pernah di-save), data di database TIDAK berubah. Aturannya
        // sama dengan ekspor Excel (JurnalUmumExport):
        //   MASUK -> No. Dokumen = Seri, Nama = supplier, Keterangan = lahan
        //   REP/ROT/... -> No. Dokumen kosong, Nama = label proses, Keterangan = deskripsi barang
        // Lahan kayu masuk tidak ada di keterangan jurnal umum; adanya di
        // keterangan ITEM jurnal pembantu (mis. "F", "AB"). Cari lewat
        // (no. jurnal, no. akun, nilai) lalu pakai satu per satu.
        $lahanPool = [];
        $jurnalMasuk = $historyJurnals
            ->filter(fn ($h) => \App\Support\JurnalMasukFormatter::isMasuk($h->no_dokumen)
                && str_starts_with((string) $h->no_akun, '1402'))
            ->pluck('jurnal')->unique()->values();
        if ($jurnalMasuk->isNotEmpty()) {
            \App\Models\JurnalPembantuHeader::query()
                ->where('modul_asal', 'pembelian_kayu')
                ->where('no_akun', 'like', '1402%')
                ->whereIn('jurnal', $jurnalMasuk)
                ->with('items:id,jurnal_pembantu_header_id,keterangan')
                ->orderBy('id')
                ->get(['id', 'jurnal', 'no_akun', 'total_nilai'])
                ->each(function ($h) use (&$lahanPool) {
                    $lahanPool[$h->jurnal.'|'.$h->no_akun][] = [
                        'nilai' => (float) $h->total_nilai,
                        'lahan' => $h->items->pluck('keterangan')
                            ->map(fn ($v) => trim((string) $v))->filter()->unique()->implode(', '),
                    ];
                });
        }

        $historyJurnals->each(function ($hj) use (&$lahanPool) {
            $noDok = $hj->no_dokumen;
            $masuk = \App\Support\JurnalMasukFormatter::parse($noDok, $hj->nama, $hj->keterangan);
            if ($masuk !== null) {
                $lahan = $masuk['lahan'];
                $kunci = $hj->jurnal.'|'.$hj->no_akun;
                if ($lahan === null && ! empty($lahanPool[$kunci])) {
                    foreach ($lahanPool[$kunci] as $i => $cand) {
                        if (abs($cand['nilai'] - (float) $hj->total) < 1) {
                            $lahan = $cand['lahan'] ?: null;
                            array_splice($lahanPool[$kunci], $i, 1);
                            break;
                        }
                    }
                }
                $hj->setAttribute('no-dokumen', $masuk['no']);
                $hj->setAttribute('nama', $masuk['nama'] ?? $hj->nama);
                $hj->setAttribute('keterangan', $lahan);

                return;
            }

            $produksi = \App\Support\JurnalProduksiFormatter::parse(
                $noDok, $hj->nama, $hj->keterangan, $hj->no_akun, $hj->nama_akun
            );
            if ($produksi !== null) {
                $hj->setAttribute('no-dokumen', $produksi['no']);
                $hj->setAttribute('nama', $produksi['nama']);
                $hj->setAttribute('keterangan', $produksi['keterangan']);

                return;
            }

            // Buang awalan bawaan ERP "Metode bayar ERP: Transfer | ..." (tampilan saja).
            $hj->setAttribute('keterangan', \App\Support\KeteranganOtomatis::bersihkan($hj->keterangan));
        });

        $totalsQuery = JurnalModel::query();
        if ($modeJurnalTunggal) {
            $totalsQuery->where('jurnal', $this->filterJurnalNomor);
        } elseif ($modeTidakBalance) {
            $totalsQuery->whereIn('jurnal', array_keys($jurnalTidakBalance) ?: [0]);
        } else {
            if (! empty($this->filterTglDari)) {
                $totalsQuery->whereDate('tgl', '>=', $this->filterTglDari);
            }
            if (! empty($this->filterTglSampai)) {
                $totalsQuery->whereDate('tgl', '<=', $this->filterTglSampai);
            }
        }

        if (filled($this->search)) {
            $needle = trim($this->search);
            $totalsQuery->where(function ($q) use ($needle) {
                $q->where('nama_akun', 'like', "%{$needle}%")
                    ->orWhere('nama', 'like', "%{$needle}%")
                    ->orWhere('keterangan', 'like', "%{$needle}%")
                    ->orWhere('no_akun', 'like', "%{$needle}%")
                    ->orWhere('no-dokumen', 'like', "%{$needle}%")
                    ->orWhere('mm', 'like', "%{$needle}%");
                if (is_numeric($needle)) {
                    $q->orWhereIn('jurnal', NomorJurnalBulanan::internalDariNomorTampil((int) $needle));
                }
            });
        }

        $totals = $totalsQuery->selectRaw("
                map,
                SUM(
                    ROUND(
                        CASE LOWER(hit_kbk)
                            WHEN 'b' THEN banyak * harga
                            WHEN 'm' THEN m3 * harga
                            ELSE harga
                        END,
                        2
                    )
                ) as total
            ")
            ->groupBy('map')
            ->pluck('total', 'map');

        $totalDebitDB = (float) ($totals[strtolower('d')] ?? 0);
        $totalKreditDB = (float) ($totals[strtolower('k')] ?? 0);
        $isHistoryBalanced = abs(round($totalDebitDB) - round($totalKreditDB)) < 1;
        $selisihDB = abs($totalDebitDB - $totalKreditDB);

        // Untuk pewarnaan merah: kalau header Unbalanced, tandai juga baris
        // jurnal timpang di tampilan biasa (bukan cuma saat filter aktif).
        if ($jurnalTidakBalance === null) {
            $jurnalTidakBalance = $isHistoryBalanced ? [] : $this->hitungJurnalTidakBalance();
        }

        // OPTIMASI CACHE: Simpan dalam bentuk array agar tidak menyentuh limit 1MB DB Cache
        $accountsMap = cache()->remember('sub_anak_akun_map_v2', 600, function () {
            return SubAnakAkun::pluck('nama_sub_anak_akun', 'kode_sub_anak_akun')->toArray();
        });

        $accounts = collect($accountsMap)->map(fn ($nama, $no) => (object) ['no' => $no, 'nama' => $nama])->values();

        // Jumlah + foto pertama lampiran per nomor jurnal yang tampil di
        // halaman ini (1 query saja, bukan N+1 per baris) — dipakai untuk
        // badge jumlah & thumbnail hover-zoom di kolom Aksi.
        $nomorJurnalDiHalamanIni = $historyJurnals->pluck('jurnal')->unique()->values();
        $lampiranRows = JurnalLampiran::whereIn('jurnal', $nomorJurnalDiHalamanIni)->get(['jurnal', 'paths']);
        $lampiranCounts = $lampiranRows->mapWithKeys(fn ($l) => [(int) $l->jurnal => count($l->paths ?? [])]);
        $lampiranThumbs = $lampiranRows->mapWithKeys(fn ($l) => [(int) $l->jurnal => ($l->paths[0] ?? null)]);
        // URL SEMUA foto per nomor jurnal — dipakai modal preview (galeri scroll + zoom).
        $lampiranUrls = $lampiranRows->mapWithKeys(fn ($l) => [
            (int) $l->jurnal => collect($l->paths ?? [])
                ->map(fn ($path) => \Illuminate\Support\Facades\Storage::disk('public')->url($path))
                ->values()
                ->all(),
        ]);

        // Kode akun mana saja yang tipe_buku_pembantu = 'piutang' — dipakai
        // di blade untuk nge-badge-in nama pembeli KHUSUS di baris akun
        // piutang (mis. 1122.0), bukan di semua baris transaksi.
        $piutangAkunCodes = cache()->remember('sub_anak_akun_piutang_codes_v2', 600, function () {
            return SubAnakAkun::whereIn('tipe_buku_pembantu', ['piutang', 'utang', 'campuran'])
                ->pluck('kode_sub_anak_akun')
                ->all();
        });

        return [
            'accounts' => $accounts,
            'historyJurnals' => $historyJurnals,
            'piutangAkunCodes' => $piutangAkunCodes,
            'totalDebitDB' => $totalDebitDB,
            'totalKreditDB' => $totalKreditDB,
            'isHistoryBalanced' => $isHistoryBalanced,
            'selisihDB' => $selisihDB,
            'modeJurnalTunggal' => $modeJurnalTunggal,
            'modeTidakBalance' => $modeTidakBalance,
            'jurnalTidakBalance' => $jurnalTidakBalance,
            'nomorJurnalDitampilkan' => $this->filterJurnalNomor,
            'nomorJurnalTampil' => filled($this->filterJurnalNomor) ? NomorJurnalBulanan::tampil($this->filterJurnalNomor) : null,
            'lampiranCounts' => $lampiranCounts,
            'lampiranThumbs' => $lampiranThumbs,
            'lampiranUrls' => $lampiranUrls,
        ];
    }

    public function applyFilter(): void
    {
        // Filter tanggal manual membatalkan mode "1 nomor jurnal" dari deep-link.
        $this->filterJurnalNomor = null;
        $this->filterTidakBalance = false;
        $this->filterTglDari = $this->filterTglDariInput;
        $this->filterTglSampai = $this->filterTglSampaiInput;
        $this->perPage = 50;
        $this->hasMorePages = true;
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    /**
     * Dipanggil dari tombol "Tampilkan Semua Jurnal" saat sedang dalam
     * mode deep-link 1 nomor jurnal (dari Rekap Arus Kas).
     */
    public function tampilkanSemuaJurnal(): void
    {
        $this->filterJurnalNomor = null;
        $this->filterTidakBalance = false;
        $this->filterTglDariInput = '';
        $this->filterTglSampaiInput = '';
        $this->filterTglDari = '';
        $this->filterTglSampai = '';
        $this->perPage = 50;
        $this->hasMorePages = true;
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function resetFilter(): void
    {
        $this->filterJurnalNomor = null;
        $this->filterTidakBalance = false;
        $this->filterTglDariInput = '';
        $this->filterTglSampaiInput = '';
        $this->filterTglDari = '';
        $this->filterTglSampai = '';
        $this->perPage = 50;
        $this->hasMorePages = true;
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function updatedSearch(): void
    {
        $this->perPage = 50;
        $this->hasMorePages = true;
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function loadMore(): void
    {
        if (! $this->hasMorePages) {
            return;
        }
        $this->perPage += 50;
        $this->selectAll = false;
    }

    protected function isDraftBalanced(): bool
    {
        if (empty($this->items)) {
            return false;
        }

        $data = collect($this->items);
        $debit = (float) $data->filter(fn ($i) => strtolower($i['map']) === 'd')->sum('total');
        $kredit = (float) $data->filter(fn ($i) => strtolower($i['map']) === 'k')->sum('total');

        return abs($debit - $kredit) < 0.01;
    }

    public function updatedNoAkun($value): void
    {
        $this->syncBarangPickerForAkun($value);
        $this->syncPembeliPickerForAkun($value);
    }

    /**
     * Sinkronkan nama_akun + opsi barang untuk kode akun yang dipilih.
     * Dipanggil dari hook Livewire (updatedNoAkun) DAN secara eksplisit
     * lewat $wire.syncBarangPickerForAkun(...) di Alpine — supaya tidak
     * bergantung sepenuhnya pada timing hook otomatis yang kadang tidak
     * ter-trigger saat properti diubah langsung dari sisi Alpine.
     */
    public function syncBarangPickerForAkun($value): void
    {
        if (blank($value)) {
            $this->nama_akun = '';
            $this->id_barang = null;
            $this->barangOptions = [];
            $this->showBarangPicker = false;

            return;
        }

        $accountsMap = cache()->remember('sub_anak_akun_map_v2', 600, function () {
            return SubAnakAkun::pluck('nama_sub_anak_akun', 'kode_sub_anak_akun')->toArray();
        });

        $this->nama_akun = $accountsMap[$value] ?? '';

        $barangs = Barang::whereHas(
            'subAnakAkun',
            fn ($q) => $q->where('kode_sub_anak_akun', $value)
        )->get(['id', 'nama_barang']);

        if ($barangs->isNotEmpty()) {
            // Dinamis: selama akun ini punya barang terkait (1 atau lebih), tampilkan picker.
            // Sengaja TIDAK auto-pilih meski hanya ada 1 opsi — user tetap harus
            // memilih secara sadar, konsisten dengan kasus >1 barang.
            $this->id_barang = null;
            $this->barangOptions = $barangs->map(fn ($b) => [
                'id' => $b->id,
                'nama' => $b->nama_barang,
            ])->values()->toArray();
            $this->showBarangPicker = true;
        } else {
            $this->id_barang = null;
            $this->barangOptions = [];
            $this->showBarangPicker = false;
        }
    }

    public function updatedHitKbk($value): void
    {
        if (blank($value)) {
            $this->total = $this->harga;
        }
    }

    /**
     * Sinkronkan picker Pembeli untuk kode akun yang dipilih. Muncul HANYA
     * kalau sub akun itu ditandai tipe_buku_pembantu = 'piutang' (lihat form
     * Sub Anak Akun) — supaya orang yang input manual di Jurnal Umum WAJIB
     * memilih pembelinya, bukan cuma ketik nama bebas, supaya Buku Pembantu
     * Piutang di Chart of Accounts bisa mengelompokkan dengan akurat.
     */
    public function syncPembeliPickerForAkun($value): void
    {
        $this->id_pembeli = null;
        $this->pembeliOptions = [];
        $this->showPembeliPicker = false;
        $this->pihakTipe = null;

        if (blank($value)) {
            return;
        }

        $tipe = SubAnakAkun::where('kode_sub_anak_akun', $value)
            ->whereIn('tipe_buku_pembantu', ['piutang', 'utang', 'campuran'])
            ->value('tipe_buku_pembantu');

        if (! $tipe) {
            return;
        }

        $this->pihakTipe = $tipe;

        if ($tipe === 'campuran') {
            // Gabungan Supplier + Pembeli. id option diberi prefix sup:/pem:
            // karena id supplier & id pembeli bisa kembar.
            $this->pembeliOptions = Supplier::orderBy('nama')->get(['id', 'nama'])
                ->map(fn ($p) => ['id' => 'sup:'.$p->id, 'nama' => $p->nama.' (Supplier)'])
                ->concat(
                    Pembeli::orderBy('nama')->get(['id', 'nama'])
                        ->map(fn ($p) => ['id' => 'pem:'.$p->id, 'nama' => $p->nama.' (Pembeli)'])
                )
                ->values()
                ->toArray();
            $this->showPembeliPicker = true;

            return;
        }

        $model = $tipe === 'utang' ? Supplier::class : Pembeli::class;
        $this->pembeliOptions = $model::orderBy('nama')->get(['id', 'nama'])->map(fn ($p) => [
            'id' => $p->id,
            'nama' => $p->nama,
        ])->values()->toArray();
        $this->showPembeliPicker = true;
    }

    private array $transientProps = [
        'no_akun',
        'id_barang',
        'id_pembeli',
        'pihakTipe',
        'nama_akun',
        'nama',
        'keterangan',
        'mm',
        'm3',
        'harga',
        'banyak',
        'hit_kbk',
        'map',
        'total',
        'no_dokumen',
        'melunasi_id',
    ];

    public function updated($propertyName): void
    {
        if (! in_array($propertyName, $this->transientProps)) {
            $this->persistDraftState();
        }
    }

    /** Akun piutang / hutang BK BM: awalan akun => sisi pelunasan (k = kredit melunasi piutang, d = debit melunasi hutang). */
    private const AKUN_PELUNASAN = [
        'piutang' => ['akun' => ['1124', '1402.19', '1423.1', '1499.1'], 'awal' => 'd', 'lunas' => 'k'],
        'hutang' => ['akun' => ['2102', '2191.1', '2228.1', '2303'], 'awal' => 'k', 'lunas' => 'd'],
    ];

    private function jenisPelunasan(?string $noAkun, ?string $map): ?array
    {
        $noAkun = (string) $noAkun;
        foreach (self::AKUN_PELUNASAN as $cfg) {
            foreach ($cfg['akun'] as $prefix) {
                if ($noAkun !== '' && str_starts_with($noAkun, $prefix) && strtolower((string) $map) === $cfg['lunas']) {
                    return $cfg;
                }
            }
        }

        return null;
    }

    /** Nama untuk mencari piutang: kolom Nama, atau nama pembeli/supplier yang dipilih lewat picker. */
    private function namaPihakForm(): string
    {
        $n = trim((string) $this->nama);
        if ($n !== '' || blank($this->id_pembeli)) {
            return $n;
        }
        $id = (string) $this->id_pembeli;
        if ($this->pihakTipe === 'campuran') {
            [$jenis, $idPihak] = array_pad(explode(':', $id, 2), 2, null);

            return trim((string) ($jenis === 'sup' ? Supplier::find((int) $idPihak)?->nama : Pembeli::find((int) $idPihak)?->nama));
        }

        return trim((string) ($this->pihakTipe === 'utang' ? Supplier::find((int) $id)?->nama : Pembeli::find((int) $id)?->nama));
    }

    private function melunasiValid(): ?int
    {
        if (blank($this->melunasi_id) || ! $this->jenisPelunasan($this->no_akun, $this->map)) {
            return null;
        }

        return (int) $this->melunasi_id;
    }

    /**
     * Pilihan "melunasi yang mana" untuk form (dipanggil dari Alpine): piutang/hutang atas nama yang sama yang masih bersisa.
     *
     * @return array<int,array{id:int,label:string}>
     */
    public function opsiMelunasi(string $noAkun, string $nama, string $map, bool $semua = false): array
    {
        $cfg = $this->jenisPelunasan($noAkun, $map);
        $nama = trim($nama);
        if (! $cfg || $nama === '') {
            return [];
        }

        $hasil = app(\App\Services\RekapPiutangService::class)->hitung(
            \Carbon\Carbon::create(2000, 1, 1), now()->startOfDay(), $semua ? 'periode' : 'belum',
            [mb_strtolower($nama)], [], $cfg['akun'], $cfg['awal'], true,
            // Sama dengan tab Hutang: titipan 2228.1 milik Multijaya Forestindo bukan pelunasan Hutang PPN dsb.
            ($cfg['awal'] === 'k' && ! str_starts_with($noAkun, '2228')) ? ['multijaya forestindo' => ['2228.1']] : []
        );

        $opsi = [];
        foreach ($hasil['grup'] as $g) {
            foreach ($g['rows'] as $r) {
                $d = $r['debit'] ?? null;
                $sisa = $r['efek'] ?? $r['sisa'];
                if (! $d || empty($d['id']) || (! $semua && $sisa < 0.5)) {
                    continue;
                }
                $ket = trim((string) ($d['ket'] ?? ''));
                $opsi[] = [
                    'id' => $d['id'],
                    'tgl' => $d['tgl'],
                    'label' => \Carbon\Carbon::parse($d['tgl'])->format('d-m-y')
                        .' · '.($d['nota'] ?: '-')
                        .($ket !== '' ? ' · '.\Illuminate\Support\Str::limit($ket, 45) : '')
                        .($sisa >= 0.5 ? ' · sisa '.number_format($sisa, 0, ',', '.') : ' · lunas'),
                ];
            }
        }
        usort($opsi, fn ($a, $b) => strcmp($b['tgl'], $a['tgl']));

        return array_map(fn ($o) => ['id' => $o['id'], 'label' => $o['label']], array_slice($opsi, 0, $semua ? 120 : 60));
    }

    public function addItem($rawHarga = null, $rawBanyak = null, $rawM3 = null, $rawTotal = null): void
    {
        if ($rawHarga !== null) {
            $this->harga = $rawHarga;
        }
        if ($rawBanyak !== null) {
            $this->banyak = $rawBanyak;
        }
        if ($rawM3 !== null) {
            $this->m3 = $rawM3;
        }
        if ($rawTotal !== null) {
            $this->total = $rawTotal;
        }

        $errors = [];

        if (blank($this->no_akun)) {
            $errors[] = 'No. Akun wajib dipilih.';
        }
        if (blank($this->nama_akun)) {
            $errors[] = 'Nama Akun belum terisi.';
        }
        if ($this->showBarangPicker && ! empty($this->barangOptions) && blank($this->id_barang)) {
            $errors[] = 'Akun ini terkait barang, pilih barangnya terlebih dahulu.';
        }
        if ($this->showPembeliPicker && blank($this->id_pembeli)) {
            $errors[] = match ($this->pihakTipe) {
                'utang' => 'Akun ini pakai Buku Pembantu Utang, pilih suppliernya terlebih dahulu.',
                'campuran' => 'Akun ini pakai Buku Pembantu Campuran, pilih supplier atau pembelinya terlebih dahulu.',
                default => 'Akun ini pakai Buku Pembantu Piutang, pilih pembelinya terlebih dahulu.',
            };
        }
        // Harga boleh minus; yang tidak boleh hanya kosong / 0.
        if (blank($this->harga) || abs((float) $this->harga) < 0.01) {
            $errors[] = 'Harga wajib diisi (tidak boleh 0, boleh minus).';
        }

        if (! empty($errors)) {
            foreach ($errors as $err) {
                $this->dispatch('toast', type: 'error', title: 'Validasi Gagal', msg: $err);
            }

            return;
        }

        // Pelunasan piutang/hutang BK BM tanpa pilihan "melunasi yang mana": ingatkan sekali kalau ada yang bisa dipilih.
        if (! $this->lewatiMelunasi && blank($this->melunasi_id) && $this->jenisPelunasan($this->no_akun, $this->map) && $this->namaPihakForm() !== '') {
            if ($this->opsiMelunasi((string) $this->no_akun, $this->namaPihakForm(), (string) $this->map)) {
                $this->lewatiMelunasi = true;
                $this->dispatch('muat-melunasi');
                $this->dispatch('toast', type: 'info', title: 'Melunasi yang mana?', msg: 'Ada piutang/hutang atas nama ini yang belum lunas. Pilih di kotak hijau "Melunasi yang mana?", atau klik Masukkan Draft sekali lagi untuk melewati.');

                return;
            }
        }

        $harga = (float) $this->harga;
        $banyak = blank($this->banyak) ? null : (float) $this->banyak;
        $m3 = blank($this->m3) ? null : (float) str_replace(',', '.', $this->m3);

        $total = match ($this->hit_kbk) {
            'b' => ($banyak ?? 0.0) * $harga,
            'm' => ($m3 ?? 0.0) * $harga,
            default => $harga,
        };

        if (abs($total) < 0.01) {
            $this->dispatch('toast', type: 'error', title: 'Validasi Gagal', msg: match ($this->hit_kbk) {
                'b' => 'Kuantitas tidak boleh 0.',
                'm' => 'Kubikasi (M3) tidak boleh 0.',
                default => 'Harga tidak boleh 0.',
            });

            return;
        }

        // ── Resolve nama barang (hanya untuk ditampilkan di draft, TIDAK diinsert ke DB) ──
        $namaBarangTerpilih = null;
        if (! blank($this->id_barang)) {
            $namaBarangTerpilih = Barang::find($this->id_barang)?->nama_barang;
        }

        // ── Kalau pembeli dipilih, kolom `nama` (teks) ikut diisi otomatis
        // dari nama pembeli itu (fallback tetap kompatibel dengan tampilan
        // Jurnal Umum & Buku Pembantu lama yang membaca kolom `nama`) ──
        $namaAkun = $this->nama;
        $idPembeliItem = null;
        $idSupplierItem = null;
        if (! blank($this->id_pembeli)) {
            if ($this->pihakTipe === 'campuran') {
                [$jenis, $idPihak] = array_pad(explode(':', (string) $this->id_pembeli, 2), 2, null);
                if ($jenis === 'sup') {
                    $idSupplierItem = (int) $idPihak;
                    $namaAkun = Supplier::find($idSupplierItem)?->nama ?: $this->nama;
                } else {
                    $idPembeliItem = (int) $idPihak;
                    $namaAkun = Pembeli::find($idPembeliItem)?->nama ?: $this->nama;
                }
            } elseif ($this->pihakTipe === 'utang') {
                $idSupplierItem = (int) $this->id_pembeli;
                $namaAkun = Supplier::find($idSupplierItem)?->nama ?: $this->nama;
            } else {
                $idPembeliItem = (int) $this->id_pembeli;
                $namaAkun = Pembeli::find($idPembeliItem)?->nama ?: $this->nama;
            }
        }

        $this->items[] = [
            'tgl' => $this->tgl,
            'jurnal' => $this->jurnal,
            'no_dokumen' => $this->no_dokumen,
            'no_akun' => $this->no_akun,
            'id_barang' => $this->id_barang,
            'nama_barang' => $namaBarangTerpilih,
            'id_pembeli' => $idPembeliItem,
            'id_supplier' => $idSupplierItem,
            'nama_akun' => $this->nama_akun,
            'nama' => $namaAkun,
            'mm' => trim((string) $this->mm) === '' ? null : trim((string) $this->mm),
            'keterangan' => $this->keterangan,
            'hit_kbk' => $this->hit_kbk,
            'banyak' => $banyak,
            'm3' => $m3,
            'harga' => $harga,
            'total' => $total,
            'map' => strtolower($this->map),
            'melunasi_id' => $this->melunasiValid(),
        ];

        $this->lewatiMelunasi = false;
        $this->reset([
            'melunasi_id',
            'no_akun',
            'nama_akun',
            'nama',
            'keterangan',
            'mm',
            'm3',
            'no_dokumen',
            'harga',
            'total',
            'hit_kbk',
            'id_barang',
            'barangOptions',
            'showBarangPicker',
            'id_pembeli',
            'pihakTipe',
            'pembeliOptions',
            'showPembeliPicker',
        ]);
        $this->banyak = '';

        $this->dispatch('toast', type: 'info', title: 'Item Ditambahkan', msg: 'Item berhasil masuk ke draft.');
        $this->persistDraftState();
    }

    public function removeItem(int $index): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        array_splice($this->items, $index, 1);
        $this->dispatch('toast', type: 'error', title: 'Item Dihapus', msg: 'Item berhasil dihapus dari draft.');
        $this->persistDraftState();
    }

    public function saveJurnal(): void
    {
        if (empty($this->items) || ! $this->isDraftBalanced()) {
            return;
        }

        // Periode jurnal ini menurut tanggal baris pertama: null = jurnal lama
        // (sebelum 2026-12-01), selain itu 'YYYY-MM' (nomor reset tiap bulan).
        $tglJurnal = $this->items[0]['tgl'] ?? $this->tgl;
        $periode = NomorJurnalBulanan::periodeDari($tglJurnal);

        // Nomor internal jurnal yang sudah ada untuk nomor yang tampil di form (jurnal bulanan).
        $internalAda = $periode !== null
            ? NomorJurnalBulanan::cariInternal($periode, (int) $this->jurnal)
            : null;

        // ── Auto-resolve jika No. Jurnal ternyata sudah dipakai transaksi lain.
        //    Dilewati kalau No. Jurnal diketik manual oleh user (disengaja,
        //    mis. menambah baris ke nomor jurnal yang sudah ada). ──
        $nomorSudahDipakai = $periode !== null
            ? $internalAda !== null
            : JurnalModel::where('jurnal', $this->jurnal)->exists();

        if (! $this->jurnalManual && $nomorSudahDipakai) {
            $this->jurnal = $this->getNextJurnalNumber();
            $internalAda = null;

            foreach ($this->items as &$item) {
                $item['jurnal'] = $this->jurnal;
            }
            unset($item);

            $this->persistDraftState();

            $this->dispatch(
                'toast',
                type: 'info',
                title: 'No. Jurnal Diperbarui',
                msg: "No. Jurnal sebelumnya sudah terpakai, otomatis diganti menjadi {$this->jurnal}."
            );
        }

        try {
            DB::transaction(function () use ($periode, $internalAda, $tglJurnal) {
                // Nomor internal yang dipakai untuk menyimpan.
                // - Jurnal lama: nomor yang tampil = nomor internal (perilaku lama).
                // - Jurnal bulanan: pakai nomor internal jurnal yang sudah ada (menambah
                //   baris), atau nomor internal baru. Calon nomor yang dipratinjau di form
                //   (kunci lampiran foto) dipakai kalau masih kosong; kalau tidak, ambil dari counter.
                $nomorInternal = (int) $this->jurnal;

                if ($periode !== null) {
                    if ($internalAda !== null) {
                        $nomorInternal = $internalAda;
                    } else {
                        $calon = $this->calonNomorInternalBaru();
                        $terpakai = JurnalModel::where('jurnal', $calon)->exists()
                            || \App\Models\JurnalPembantuHeader::where('jurnal', $calon)->exists();

                        $nomorInternal = $terpakai ? NomorJurnalService::nextJurnal() : $calon;
                        NomorJurnalBulanan::rencanakan($nomorInternal, (int) $this->jurnal);
                    }
                }

                // ── Insert DEBIT dulu semua, baru KREDIT (urutan input asli
                //    tetap dijaga di dalam masing-masing grup) agar id di DB
                //    juga berurutan debit → kredit.
                $sorted = collect($this->items)
                    ->map(fn ($item, $idx) => ['item' => $item, 'idx' => $idx])
                    ->sortBy(fn ($row) => [
                        strtolower($row['item']['map']) === 'd' ? 0 : 1,
                        $row['idx'],
                    ])
                    ->pluck('item')
                    ->values();

                foreach ($sorted as $item) {
                    $insertData = $item;
                    $insertData['jurnal'] = $nomorInternal;
                    unset($insertData['total']);
                    unset($insertData['nama_barang']);

                    if (empty($insertData['melunasi_id'])) {
                        unset($insertData['melunasi_id']);
                    }

                    if (array_key_exists('no_dokumen', $insertData)) {
                        $insertData['no-dokumen'] = $insertData['no_dokumen'];
                        unset($insertData['no_dokumen']);
                    }

                    JurnalModel::create([
                        ...$insertData,
                        'status' => 'belum sinkron',
                        'created_by' => Auth::user()->name,
                    ]);
                }
            });
        } catch (QueryException $e) {
            // Fallback kalau ternyata masih bentrok di level DB (unique constraint / race condition)
            if ((int) $e->getCode() === 23000) {
                $this->jurnal = $this->getNextJurnalNumber();
                $this->jurnalManual = false;
                foreach ($this->items as &$item) {
                    $item['jurnal'] = $this->jurnal;
                }
                unset($item);
                $this->persistDraftState();

                $this->dispatch('toast', type: 'error', title: 'Bentrok Nomor Jurnal', msg: "No. Jurnal bentrok saat disimpan, sudah diganti ke {$this->jurnal}. Silakan klik Posting Jurnal sekali lagi.");

                return;
            }

            $this->dispatch('toast', type: 'error', title: 'Error Sistem', msg: 'Gagal menyimpan jurnal: '.$e->getMessage());

            return;
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', title: 'Error Sistem', msg: 'Gagal menyimpan jurnal: '.$e->getMessage());

            return;
        }

        session()->forget('jurnal_draft');

        $this->items = [];
        $this->wasBalanced = false;
        $this->reset(['no_akun', 'nama_akun', 'nama', 'keterangan', 'mm', 'm3', 'id_barang', 'barangOptions', 'showBarangPicker', 'id_pembeli', 'pihakTipe', 'pembeliOptions', 'showPembeliPicker']);
        $this->harga = '';
        $this->banyak = '';
        $this->map = 'd';
        $this->hit_kbk = '';
        $this->total = '';
        $this->perPage = 50;
        $this->hasMorePages = true;
        $this->jurnalManual = false;
        $this->jurnal = $this->getNextJurnalNumber();

        $this->dispatch('toast', type: 'success', title: 'Jurnal Diposting!', msg: 'Semua entri berhasil disimpan ke database.');
    }

    public function resetForm(): void
    {
        $this->reset(['no_akun', 'nama_akun', 'nama', 'keterangan', 'mm', 'm3', 'id_barang', 'barangOptions', 'showBarangPicker', 'id_pembeli', 'pihakTipe', 'pembeliOptions', 'showPembeliPicker']);
        $this->harga = '';
        $this->map = 'd';
        $this->hit_kbk = '';
        $this->m3 = '';
        $this->total = '';
    }

    public function toggleSelectAll(array $ids): void
    {
        if ($this->selectAll) {
            $this->selectedIds = [];
            $this->selectAll = false;
        } else {
            $this->selectedIds = $ids;
            $this->selectAll = true;
        }
    }

    public function toggleSelected(int $id): void
    {
        if (in_array($id, $this->selectedIds)) {
            $this->selectedIds = array_values(array_filter(
                $this->selectedIds,
                fn ($i) => $i !== $id
            ));
        } else {
            $this->selectedIds[] = $id;
        }
        $this->selectAll = false;
    }

    public function bulkDelete(): void
    {
        if (empty($this->selectedIds)) {
            $this->dispatch('toast', type: 'error', title: 'Tidak ada yang dipilih', msg: 'Centang minimal 1 baris terlebih dahulu.');

            return;
        }

        $count = count($this->selectedIds);

        try {
            JurnalModel::whereIn('id', $this->selectedIds)->delete();
        } catch (\Throwable $e) {
            $this->dispatch('toast', type: 'error', title: 'Gagal Hapus', msg: $e->getMessage());

            return;
        }

        $this->selectedIds = [];
        $this->selectAll = false;

        $this->dispatch('toast', type: 'success', title: 'Berhasil Dihapus', msg: "{$count} transaksi berhasil dihapus.");
        $this->dispatch('bulk-delete-done');
    }

    protected function getJurnalFormSchema(): array
    {
        return [
            Grid::make(2)->schema([
                DatePicker::make('tgl')->label('Tanggal')->required()->native(false),
                TextInput::make('jurnal')->label('No. Jurnal')->required(),
                TextInput::make('no_dokumen')->label('No. Dokumen'),
                TextInput::make('nama')->label('Nama'),

                Select::make('no_akun')
                    ->label('Cari Nomor Akun')
                    ->required()
                    ->searchable()
                    ->options(function () {
                        $accountsMap = cache()->remember('sub_anak_akun_map_v2', 600, function () {
                            return SubAnakAkun::pluck('nama_sub_anak_akun', 'kode_sub_anak_akun')->toArray();
                        });

                        return collect($accountsMap)->mapWithKeys(fn ($nama, $no) => [
                            $no => "{$no} - {$nama}",
                        ]);
                    })
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        $accountsMap = cache()->remember('sub_anak_akun_map_v2', 600, function () {
                            return SubAnakAkun::pluck('nama_sub_anak_akun', 'kode_sub_anak_akun')->toArray();
                        });
                        $set('nama_akun', $accountsMap[$state] ?? '');
                        $set('id_barang', null); // reset pilihan barang saat akun ganti
                        $set('id_pembeli', null); // reset pilihan pembeli saat akun ganti
                        $set('id_supplier', null); // reset pilihan supplier saat akun ganti
                    }),
                TextInput::make('nama_akun')->label('Nama Akun')->required()->readOnly(),

                // ── FIELD: Nama Barang, muncul jika akun punya barang terkait (selalu wajib dipilih manual) ──
                Select::make('id_barang')
                    ->label('Nama Barang')
                    ->searchable()
                    ->options(function (Get $get) {
                        $noAkun = $get('no_akun');
                        if (blank($noAkun)) {
                            return [];
                        }

                        return Barang::whereHas(
                            'subAnakAkun',
                            fn ($q) => $q->where('kode_sub_anak_akun', $noAkun)
                        )->pluck('nama_barang', 'id');
                    })
                    ->visible(function (Get $get) {
                        $noAkun = $get('no_akun');
                        if (blank($noAkun)) {
                            return false;
                        }

                        return Barang::whereHas(
                            'subAnakAkun',
                            fn ($q) => $q->where('kode_sub_anak_akun', $noAkun)
                        )->exists();
                    })
                    ->required(fn (Get $get) => Barang::whereHas(
                        'subAnakAkun',
                        fn ($q) => $q->where('kode_sub_anak_akun', $get('no_akun'))
                    )->exists())
                    ->live(),

                // ── FIELD: Pilih Pembeli, muncul jika akun ditandai Buku Pembantu = Piutang ──
                Select::make('id_pembeli')
                    ->label('Pembeli (Piutang)')
                    ->searchable()
                    ->options(fn () => Pembeli::orderBy('nama')->pluck('nama', 'id'))
                    ->visible(fn (Get $get) => SubAnakAkun::where('kode_sub_anak_akun', $get('no_akun'))
                        ->whereIn('tipe_buku_pembantu', ['piutang', 'campuran'])
                        ->exists())
                    // Akun campuran: boleh isi salah satu (pembeli ATAU supplier).
                    ->required(fn (Get $get) => SubAnakAkun::where('kode_sub_anak_akun', $get('no_akun'))
                        ->where('tipe_buku_pembantu', 'piutang')
                        ->exists())
                    ->live(),

                // ── FIELD: Pilih Supplier, muncul jika akun ditandai Buku Pembantu = Utang ──
                Select::make('id_supplier')
                    ->label('Supplier (Utang)')
                    ->searchable()
                    ->options(fn () => Supplier::orderBy('nama')->pluck('nama', 'id'))
                    ->visible(fn (Get $get) => SubAnakAkun::where('kode_sub_anak_akun', $get('no_akun'))
                        ->whereIn('tipe_buku_pembantu', ['utang', 'campuran'])
                        ->exists())
                    ->required(fn (Get $get) => SubAnakAkun::where('kode_sub_anak_akun', $get('no_akun'))
                        ->where('tipe_buku_pembantu', 'utang')
                        ->exists())
                    ->live(),

                TextInput::make('mm')->label('MM / Ukuran / Jenis')->maxLength(150),
                TextInput::make('keterangan')->label('Keterangan'),

                Select::make('hit_kbk')
                    ->label('Hit KBK')
                    ->options([
                        'b' => 'Banyak',
                        'm' => 'Kubikasi',
                    ])
                    ->placeholder('-- Tidak ada --'),
                Select::make('map')
                    ->label('Posisi')
                    ->options(['d' => 'Debit', 'k' => 'Kredit'])
                    ->required(),

                // numeric() Filament tidak membatasi nilai minus (tanpa minValue).
                TextInput::make('banyak')->label('Kuantitas (Banyak)')->numeric(),
                TextInput::make('m3')->label('Kubikasi (M3)')->numeric(),

                TextInput::make('harga')
                    ->label('Harga Satuan')
                    ->numeric()
                    ->prefix('Rp')
                    ->required()
                    ->columnSpanFull(),

                // Pelunasan piutang/hutang BK BM: pilih piutang/hutang yang dilunasi (boleh kosong = dipasangkan otomatis).
                Select::make('melunasi_id')
                    ->label('Melunasi yang mana? (boleh dikosongkan)')
                    ->placeholder('— Tidak dipilih (dipasangkan otomatis) —')
                    ->native(false)
                    ->searchable()
                    ->columnSpanFull()
                    ->options(function (Get $get) {
                        $opsi = collect($this->opsiMelunasi((string) $get('no_akun'), (string) $get('nama'), (string) $get('map'), true))
                            ->pluck('label', 'id')->all();
                        $sekarang = $get('melunasi_id');
                        if (filled($sekarang) && ! isset($opsi[(int) $sekarang])) { // pilihan yang tersimpan tetap tampil walau piutangnya sudah lunas
                            $r = JurnalModel::find((int) $sekarang);
                            if ($r) {
                                $opsi[(int) $sekarang] = $r->tgl->format('d-m-y').' · '.($r->{'no-dokumen'} ?: '-').' · '.\Illuminate\Support\Str::limit((string) $r->keterangan, 45);
                            }
                        }

                        return $opsi;
                    })
                    ->visible(fn (Get $get) => (bool) $this->jenisPelunasan((string) $get('no_akun'), (string) $get('map')) && filled(trim((string) $get('nama')))),
            ]),
        ];
    }

    public function editDraftAction(): Action
    {
        return Action::make('editDraft')
            ->modalHeading('Edit Draft Transaksi')
            ->modalSubmitActionLabel('Simpan Perubahan')
            ->form($this->getJurnalFormSchema())
            ->fillForm(function (array $arguments) {
                return $this->items[$arguments['index']];
            })
            ->action(function (array $data, array $arguments, Action $action): void {
                $index = $arguments['index'];

                $data['melunasi_id'] = filled($data['melunasi_id'] ?? null) && $this->jenisPelunasan((string) ($data['no_akun'] ?? ''), (string) ($data['map'] ?? ''))
                    ? (int) $data['melunasi_id'] : null;
                $data['hit_kbk'] = $data['hit_kbk'] ?? '';
                $data['keterangan'] = $data['keterangan'] ?? '';
                $data['no_dokumen'] = $data['no_dokumen'] ?? '';
                $data['nama'] = $data['nama'] ?? '';

                $harga = blank($data['harga'] ?? null) ? 0.0 : (float) $data['harga'];
                $banyak = blank($data['banyak'] ?? null) ? null : (float) $data['banyak'];
                $m3 = blank($data['m3'] ?? null) ? null : (float) str_replace(',', '.', $data['m3']);
                $hit_kbk = $data['hit_kbk'];

                $total = match ($hit_kbk) {
                    'b' => ($banyak ?? 0.0) * $harga,
                    'm' => ($m3 ?? 0.0) * $harga,
                    default => $harga,
                };

                $errors = $this->validateJurnalData($hit_kbk, $harga, $total, $banyak, $m3);

                if (! empty($errors)) {
                    Notification::make()->title('Validasi Gagal')->body($errors[0])->danger()->send();
                    $action->halt();

                    return;
                }

                $data['banyak'] = $banyak;
                $data['m3'] = $m3;
                $data['harga'] = $harga;
                $data['total'] = $total;

                // Pastikan nama_barang di draft ikut diperbarui jika id_barang berubah atau dipilih
                if (! blank($data['id_barang'] ?? null)) {
                    $data['nama_barang'] = Barang::find($data['id_barang'])?->nama_barang;
                } else {
                    $data['nama_barang'] = null;
                }

                $this->items[$index] = array_merge($this->items[$index], $data);
                $this->persistDraftState();
                Notification::make()->title('Draft berhasil diperbarui')->success()->send();
            });
    }

    public function editHistoryAction(): Action
    {
        return Action::make('editHistory')
            ->visible(fn () => auth()->user()?->hasRole('super_admin'))
            ->modalHeading('Edit Transaksi Riwayat')
            ->modalSubmitActionLabel('Simpan Perubahan')
            ->form($this->getJurnalFormSchema())
            ->fillForm(function (array $arguments) {
                $record = JurnalModel::find($arguments['id']);
                if (! $record) {
                    return [];
                }

                $data = $record->toArray();
                $data['no_dokumen'] = $record->{'no-dokumen'} ?? $record->no_dokumen;
                $data['id_barang'] = $record->id_barang;
                $data['id_pembeli'] = $record->id_pembeli;
                $data['id_supplier'] = $record->id_supplier;

                return $data;
            })
            ->action(function (array $data, array $arguments, Action $action): void {
                $record = JurnalModel::find($arguments['id']);
                if (! $record) {
                    Notification::make()->title('Error')->body('Data tidak ditemukan.')->danger()->send();

                    return;
                }

                $data['melunasi_id'] = filled($data['melunasi_id'] ?? null) && $this->jenisPelunasan((string) ($data['no_akun'] ?? ''), (string) ($data['map'] ?? ''))
                    ? (int) $data['melunasi_id'] : null;
                $data['hit_kbk'] = $data['hit_kbk'] ?? '';
                $data['keterangan'] = $data['keterangan'] ?? '';
                $data['no_dokumen'] = $data['no_dokumen'] ?? '';
                $data['nama'] = $data['nama'] ?? '';

                $harga = blank($data['harga'] ?? null) ? 0.0 : (float) $data['harga'];
                $banyak = blank($data['banyak'] ?? null) ? null : (float) $data['banyak'];
                $m3 = blank($data['m3'] ?? null) ? null : (float) str_replace(',', '.', $data['m3']);
                $hit_kbk = $data['hit_kbk'];

                $total = match ($hit_kbk) {
                    'b' => ($banyak ?? 0.0) * $harga,
                    'm' => ($m3 ?? 0.0) * $harga,
                    default => $harga,
                };

                $errors = $this->validateJurnalData($hit_kbk, $harga, $total, $banyak, $m3);

                if (! empty($errors)) {
                    Notification::make()->title('Validasi Gagal')->body($errors[0])->danger()->send();
                    $action->halt();

                    return;
                }

                $data['banyak'] = $banyak;
                $data['m3'] = $m3;
                $data['harga'] = $harga;

                $updateData = $data;
                unset($updateData['total']);

                if (array_key_exists('no_dokumen', $updateData)) {
                    $updateData['no-dokumen'] = $updateData['no_dokumen'];
                    unset($updateData['no_dokumen']);
                }

                $record->update($updateData);
                Notification::make()->title('Data riwayat berhasil diperbarui')->success()->send();
            });
    }

    public function deleteHistoryAction(): Action
    {
        return Action::make('deleteHistory')
            ->visible(fn () => auth()->user()?->hasRole('super_admin'))
            ->requiresConfirmation()
            ->modalHeading('Hapus Transaksi')
            ->modalDescription('Yakin ingin menghapus data ini secara permanen?')
            ->modalSubmitActionLabel('Ya, Hapus')
            ->color('danger')
            ->action(function (array $arguments): void {
                $record = JurnalModel::find($arguments['id']);
                if ($record) {
                    $record->delete();
                    Notification::make()->title('Data riwayat berhasil dihapus')->success()->send();
                }
            });
    }

    /**
     * Lampiran (foto nota/bukti) untuk 1 nomor jurnal — bukan per baris
     * debit/kredit. Bisa dibuka dari baris manapun yang punya nomor jurnal
     * yang sama, dan otomatis tersambung dengan lampiran yang sama yang
     * diupload dari halaman "Jurnal Pembantu Headers" (sebelum diposting),
     * karena keduanya dikaitkan lewat kolom "jurnal" yang sama.
     */
    public function lampiranAction(): Action
    {
        return Action::make('lampiran')
            ->label('Lampiran')
            ->modalHeading(fn (array $arguments) => 'Lampiran — No. Jurnal '.($arguments['no'] ?? NomorJurnalBulanan::tampil($arguments['jurnal'] ?? null) ?? '-'))
            ->modalSubmitActionLabel('Simpan')
            ->form([
                FileUpload::make('paths')
                    ->label('Foto Nota / Bukti')
                    ->multiple()
                    ->image()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('jurnal-lampiran')
                    ->reorderable()
                    ->downloadable()
                    ->openable()
                    // Kompres/perkecil resolusi foto SEBELUM diupload (bukan
                    // dipotong kotak seperti foto pegawai — mode 'contain'
                    // supaya seluruh isi nota tetap utuh, cuma dimuat ulang
                    // ke resolusi maksimal 1600x1600, aspect ratio asli
                    // dipertahankan). Foto HP yang aslinya 8-10 MB biasanya
                    // jadi hanya beberapa ratus KB setelah ini.
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('1600')
                    ->imageResizeTargetHeight('1600')
                    // Batas ukuran file SEBELUM di-resize oleh browser (dalam KB).
                    // Set eksplisit supaya ada pesan error yang jelas ke user kalau
                    // kelebihan, bukan macet diam-diam di livewire/php upload limit.
                    ->maxSize(15360),
            ])
            ->fillForm(function (array $arguments): array {
                $lampiran = JurnalLampiran::untukJurnal((int) $arguments['jurnal']);

                return ['paths' => $lampiran->paths ?? []];
            })
            ->action(function (array $data, array $arguments): void {
                $jurnal = (int) $arguments['jurnal'];

                JurnalLampiran::updateOrCreate(
                    ['jurnal' => $jurnal],
                    [
                        'paths' => $data['paths'] ?? [],
                        'uploaded_by' => auth()->id(),
                    ]
                );

                Notification::make()->title('Lampiran untuk jurnal #'.NomorJurnalBulanan::tampil($jurnal).' disimpan')->success()->send();
            });
    }

    /**
     * Validasi harga/kuantitas/kubikasi/total. Nilai MINUS diperbolehkan
     * (mis. koreksi/retur); yang ditolak hanya nilai 0 / kosong.
     */
    protected function validateJurnalData(string $hit_kbk, float &$harga, float &$total, ?float &$banyak, ?float &$m3): array
    {
        $errors = [];
        if (blank($hit_kbk)) {
            if (abs($harga) < 0.01 && abs($total) >= 0.01) {
                $harga = $total;
            } elseif (abs($total) < 0.01 && abs($harga) >= 0.01) {
                $total = $harga;
            }
            if ($banyak === '' || $banyak === null) {
                $banyak = null;
            }
            if ($m3 === '' || $m3 === null) {
                $m3 = null;
            }
            if (abs($harga) < 0.01) {
                $errors[] = 'Harga atau Total wajib diisi (tidak boleh 0, boleh minus).';
            }
            if (abs($total - $harga) >= 0.01) {
                $errors[] = 'Data tidak sesuai: Karena Hit KBK kosong, Total harus sama dengan Harga (Rp '.number_format($harga, 0, ',', '.').'), sedangkan Total diisi Rp '.number_format($total, 0, ',', '.').'.';
            }
        } else {
            if (abs($harga) < 0.01) {
                $errors[] = 'Harga wajib diisi (tidak boleh 0, boleh minus).';
            }

            if ($hit_kbk === 'b') {
                if ($banyak === null || abs($banyak) < 0.0001) {
                    $errors[] = 'Kuantitas (Banyak) harus diisi dan tidak boleh 0.';
                } else {
                    $expected = $banyak * $harga;
                    if (abs($total - $expected) >= 0.01) {
                        $errors[] = 'Data tidak sesuai: Kuantitas ('.$banyak.') x Harga (Rp '.number_format($harga, 0, ',', '.').') = Rp '.number_format($expected, 0, ',', '.').', sedangkan Total diisi Rp '.number_format($total, 0, ',', '.').'.';
                    }
                }
            } elseif ($hit_kbk === 'm') {
                if ($m3 === null || abs($m3) < 0.000001) {
                    $errors[] = 'Kubikasi (M3) harus diisi dan tidak boleh 0.';
                } else {
                    $expected = $m3 * $harga;
                    if (abs($total - $expected) >= 0.01) {
                        $errors[] = 'Data tidak sesuai: Kubikasi ('.$m3.') x Harga (Rp '.number_format($harga, 0, ',', '.').') = Rp '.number_format($expected, 2, ',', '.').', sedangkan Total diisi Rp '.number_format($total, 0, ',', '.').'.';
                    }
                }
            }
        }

        return $errors;
    }
}