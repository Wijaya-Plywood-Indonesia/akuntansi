<?php

namespace App\Filament\Pages;

use App\Models\Pembelian;
use App\Models\PembelianMetodePembayaran;
use App\Models\RekeningPerusahaan;
use App\Services\PembelianKedatanganService;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Filament\Support\Enums\Width;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\WithFileUploads;
use RuntimeException;
use UnitEnum;

class KedatanganBarangPembelian extends Page
{
    use HasPageShield;
    use WithFileUploads;

    private const PER_PAGE = 20;

    public int $limit = self::PER_PAGE;

    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected string $view = 'filament.pages.kedatangan-barang-pembelian';

    protected static ?string $navigationLabel = 'Pelunasan Pembelian';

    protected static ?string $title = 'Pelunasan Pembelian';

    // protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    public ?string $search = '';

    public ?int $pembelian_id = null;

    public ?Pembelian $selectedNota = null;

    /**
     * Tab aktif di panel kanan untuk nota DP yang barangnya BELUM datang:
     * 'dp' (Tambah DP) atau 'datang' (Konfirmasi Barang Datang). Dipisah
     * jadi tab supaya admin tidak salah isi kolom nominal antara dua aksi
     * yang beda konsekuensi (DP hanya nambah cicilan, Barang Datang
     * mengubah Persediaan & Utang Usaha).
     */
    public string $panelTab = 'dp';

    // ── Form "Tambah DP" ─────────────────────────────────────────────────
    public string $dp_tanggal = '';

    public string $dp_nominal = '';

    public string $dp_payment_method = PembelianMetodePembayaran::METODE_TUNAI;

    public ?int $dp_rekening_perusahaan_id = null;

    public ?string $dp_reference_number = null;

    public ?string $dp_catatan = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $dp_foto = [];

    // ── Form "Konfirmasi Barang Datang" (khusus sisa DP) ────────────────
    public string $sisa_tanggal = '';

    // Nota/surat jalan biasanya BELUM ada saat nota dibuat untuk transaksi
    // BAYAR_DIMUKA/DP (baru dikirim setelah barang berangkat dari
    // supplier). Field ini opsional diisi/direvisi begitu surat jalan
    // fisik diterima saat barang datang — kalau diisi, akan menimpa
    // nomor_nota Pembelian SEBELUM jurnal kedatangan barang dibuat.
    public string $sisa_nomor_nota = '';

    public string $sisa_nominal = '';

    public string $sisa_payment_method = PembelianMetodePembayaran::METODE_TUNAI;

    public ?int $sisa_rekening_perusahaan_id = null;

    public ?string $sisa_reference_number = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $sisa_foto = [];

    // ── Form "Bayar Hutang" (khusus NORMAL) ─────────────────────────────
    public string $hutang_tanggal = '';

    public string $hutang_nominal = '';

    public string $hutang_payment_method = PembelianMetodePembayaran::METODE_TUNAI;

    public ?int $hutang_rekening_perusahaan_id = null;

    public ?string $hutang_reference_number = null;

    public ?string $hutang_catatan = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $hutang_foto = [];

    // ── Form "Bayar Hutang DP" (khusus DP yang barangnya SUDAH datang
    //    tapi masih ada sisa tagihan) ────────────────────────────────────
    public string $hutangdp_tanggal = '';

    public string $hutangdp_nominal = '';

    public string $hutangdp_payment_method = PembelianMetodePembayaran::METODE_TUNAI;

    public ?int $hutangdp_rekening_perusahaan_id = null;

    public ?string $hutangdp_reference_number = null;

    public ?string $hutangdp_catatan = null;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $hutangdp_foto = [];

    /** @var Collection<int, RekeningPerusahaan> */
    public Collection $rekeningPerusahaan;

    protected $queryString = [
        'search' => ['except' => ''],
        'pembelian_id' => ['except' => null],
    ];

    public function mount(): void
    {
        $this->rekeningPerusahaan = RekeningPerusahaan::all();

        $pembelianId = request()->integer('pembelian_id');

        if ($pembelianId > 0) {
            $this->pilihNota($pembelianId);
        }
    }

    public function updatedSearch(): void
    {
        $this->limit = self::PER_PAGE;
    }

    public function loadMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    #[Computed]
    public function notaResults(): Collection
    {
        return app(PembelianKedatanganService::class)->getMenungguKedatangan($this->search, $this->limit);
    }

    #[Computed]
    public function hasMoreNota(): bool
    {
        return $this->notaResults->count() >= $this->limit;
    }

    public function pilihNota(int $id): void
    {
        $nota = Pembelian::with('detailPembelians')->find($id);

        if (! $nota) {
            Notification::make()
                ->title('Error')
                ->body('Pembelian tidak ditemukan.')
                ->danger()
                ->send();

            return;
        }

        $service = app(PembelianKedatanganService::class);

        $bisaKonfirmasiBarang = $service->bisaDikonfirmasi($nota);
        $bisaBayarHutang = $service->bisaBayarHutang($nota);
        $bisaBayarHutangDp = $service->bisaBayarHutangDp($nota);

        if (! $bisaKonfirmasiBarang && ! $bisaBayarHutang && ! $bisaBayarHutangDp) {
            Notification::make()
                ->title('Tidak Bisa Diproses')
                ->body('Nota ini tidak menunggu kedatangan barang maupun pelunasan hutang, atau sudah selesai diproses sebelumnya.')
                ->warning()
                ->send();

            return;
        }

        $this->pembelian_id = $id;
        $this->selectedNota = $nota;
        $this->resetFormFields();
    }

    public function batalPilihNota(): void
    {
        $this->pembelian_id = null;
        $this->selectedNota = null;
        $this->resetFormFields();
    }

    private function resetFormFields(): void
    {
        $this->panelTab = 'dp';

        $hariIni = now()->format('Y-m-d');

        $this->dp_tanggal = $hariIni;
        $this->dp_nominal = '';
        $this->dp_payment_method = PembelianMetodePembayaran::METODE_TUNAI;
        $this->dp_rekening_perusahaan_id = null;
        $this->dp_reference_number = null;
        $this->dp_catatan = null;
        $this->dp_foto = [];

        $this->sisa_tanggal = $hariIni;
        $this->sisa_nomor_nota = $this->selectedNota?->nomor_nota ?? '';
        $this->sisa_nominal = '';
        $this->sisa_payment_method = PembelianMetodePembayaran::METODE_TUNAI;
        $this->sisa_rekening_perusahaan_id = null;
        $this->sisa_reference_number = null;
        $this->sisa_foto = [];

        $this->hutang_tanggal = $hariIni;
        $this->hutang_nominal = '';
        $this->hutang_payment_method = PembelianMetodePembayaran::METODE_TUNAI;
        $this->hutang_rekening_perusahaan_id = null;
        $this->hutang_reference_number = null;
        $this->hutang_catatan = null;
        $this->hutang_foto = [];

        $this->hutangdp_tanggal = $hariIni;
        $this->hutangdp_nominal = '';
        $this->hutangdp_payment_method = PembelianMetodePembayaran::METODE_TUNAI;
        $this->hutangdp_rekening_perusahaan_id = null;
        $this->hutangdp_reference_number = null;
        $this->hutangdp_catatan = null;
        $this->hutangdp_foto = [];
    }

    /**
     * Hapus satu foto dari preview SEBELUM disimpan, di salah satu dari 4
     * form panel (dp_foto, sisa_foto, hutang_foto, hutangdp_foto). Dipakai
     * oleh tombol "×" di setiap thumbnail foto pada form.
     */
    public function removeFoto(string $property, int $index): void
    {
        if (! in_array($property, ['dp_foto', 'sisa_foto', 'hutang_foto', 'hutangdp_foto'], true)) {
            return;
        }

        $daftar = $this->{$property};

        if (! isset($daftar[$index])) {
            return;
        }

        unset($daftar[$index]);
        $this->{$property} = array_values($daftar);
    }

    /**
     * Simpan array TemporaryUploadedFile ke disk 'public' (folder
     * jurnal-lampiran, sama seperti lampiran Jurnal Umum) dan kembalikan
     * array path relatif-nya, siap dikirim ke service jurnal.
     *
     * @param  array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile>  $files
     * @return array<int, string>
     */
    private function simpanFotoLampiran(array $files): array
    {
        $paths = [];

        foreach ($files as $file) {
            if (! $file) {
                continue;
            }

            $paths[] = $file->store('jurnal-lampiran', 'public');
        }

        return $paths;
    }

    private function parseNumber(string $value): float
    {
        $clean = preg_replace('/[^0-9]/', '', $value) ?: '0';

        return (float) $clean;
    }

    /**
     * Aksi "Tambah DP" — boleh dipanggil berkali-kali, nominal bebas (tidak
     * wajib langsung lunas). Hanya muncul/berlaku untuk nota jenis DP.
     */
    public function tambahDp(): void
    {
        if (! $this->selectedNota) {
            Notification::make()
                ->title('Error')
                ->body('Silakan pilih nota pembelian terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        $service = app(PembelianKedatanganService::class);

        try {
            $updated = $service->tambahDp($this->selectedNota, [
                'tanggal'                => $this->dp_tanggal,
                'nominal'                => $this->parseNumber($this->dp_nominal),
                'payment_method'         => $this->dp_payment_method,
                'rekening_perusahaan_id' => $this->dp_rekening_perusahaan_id,
                'reference_number'       => $this->dp_reference_number,
                'catatan'                => $this->dp_catatan,
                'foto'                   => $this->simpanFotoLampiran($this->dp_foto),
            ], auth()->id());

            Notification::make()
                ->title('DP Berhasil Ditambahkan')
                ->body('Jurnal Uang Muka Pembelian sudah tercatat. Sisa tagihan sekarang: Rp '.number_format($updated->sisaTagihan()).'.')
                ->success()
                ->send();

            // Refresh nota yang lagi dipilih (sisa tagihan & total dibayar
            // berubah) tanpa kehilangan panel yang lagi terbuka.
            $this->selectedNota = $updated->load('detailPembelians');
            $this->dp_nominal = '';
            $this->dp_reference_number = null;
            $this->dp_catatan = null;
            $this->dp_foto = [];
            unset($this->notaResults);
        } catch (InvalidArgumentException|RuntimeException $e) {
            Notification::make()
                ->title('Gagal Menambah DP')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Aksi "Bayar Hutang" — khusus nota jenis NORMAL yang masih ada sisa
     * hutang. Boleh dipanggil berkali-kali (cicilan), nominal bebas.
     */
    public function bayarHutang(): void
    {
        if (! $this->selectedNota) {
            Notification::make()
                ->title('Error')
                ->body('Silakan pilih nota pembelian terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        $service = app(PembelianKedatanganService::class);

        try {
            $updated = $service->bayarHutang($this->selectedNota, [
                'tanggal'                => $this->hutang_tanggal,
                'nominal'                => $this->parseNumber($this->hutang_nominal),
                'payment_method'         => $this->hutang_payment_method,
                'rekening_perusahaan_id' => $this->hutang_rekening_perusahaan_id,
                'reference_number'       => $this->hutang_reference_number,
                'catatan'                => $this->hutang_catatan,
                'foto'                   => $this->simpanFotoLampiran($this->hutang_foto),
            ], auth()->id());

            Notification::make()
                ->title('Pembayaran Hutang Berhasil')
                ->body('Jurnal pelunasan sudah tercatat. Sisa hutang sekarang: Rp '.number_format($updated->sisaTagihan()).'.')
                ->success()
                ->send();

            unset($this->notaResults);

            if ($updated->sisaTagihan() <= 0) {
                // Sudah lunas total -> keluar dari panel, nota hilang dari daftar.
                $this->batalPilihNota();
            } else {
                $this->selectedNota = $updated->load('detailPembelians');
                $this->hutang_nominal = '';
                $this->hutang_reference_number = null;
                $this->hutang_catatan = null;
                $this->hutang_foto = [];
            }
        } catch (InvalidArgumentException|RuntimeException $e) {
            Notification::make()
                ->title('Gagal Membayar Hutang')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Aksi "Bayar Hutang DP" — khusus nota jenis DP yang barangnya SUDAH
     * dikonfirmasi datang (lewat "Konfirmasi Barang Datang" versi belum
     * lunas) tapi masih ada sisa tagihan. Boleh dipanggil berkali-kali
     * (cicilan), nominal bebas. Di cicilan yang menutup sisa ke 0, jurnal
     * service otomatis ikut membalik Uang Muka Pembelian yang sudah
     * terkumpul sejak awal.
     */
    public function bayarHutangDp(): void
    {
        if (! $this->selectedNota) {
            Notification::make()
                ->title('Error')
                ->body('Silakan pilih nota pembelian terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        $service = app(PembelianKedatanganService::class);

        try {
            $updated = $service->bayarHutangDp($this->selectedNota, [
                'tanggal'                => $this->hutangdp_tanggal,
                'nominal'                => $this->parseNumber($this->hutangdp_nominal),
                'payment_method'         => $this->hutangdp_payment_method,
                'rekening_perusahaan_id' => $this->hutangdp_rekening_perusahaan_id,
                'reference_number'       => $this->hutangdp_reference_number,
                'catatan'                => $this->hutangdp_catatan,
                'foto'                   => $this->simpanFotoLampiran($this->hutangdp_foto),
            ], auth()->id());

            Notification::make()
                ->title('Pembayaran Berhasil')
                ->body('Jurnal pelunasan sudah tercatat. Sisa tagihan sekarang: Rp '.number_format($updated->sisaTagihan()).'.')
                ->success()
                ->send();

            unset($this->notaResults);

            if ($updated->sisaTagihan() <= 0) {
                // Sudah lunas total -> keluar dari panel, nota hilang dari daftar.
                $this->batalPilihNota();
            } else {
                $this->selectedNota = $updated->load('detailPembelians');
                $this->hutangdp_nominal = '';
                $this->hutangdp_reference_number = null;
                $this->hutangdp_catatan = null;
                $this->hutangdp_foto = [];
            }
        } catch (InvalidArgumentException|RuntimeException $e) {
            Notification::make()
                ->title('Gagal Membayar Hutang')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function konfirmasiDatang(): void
    {
        if (! $this->selectedNota) {
            Notification::make()
                ->title('Error')
                ->body('Silakan pilih nota pembelian terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        $service = app(PembelianKedatanganService::class);

        $fotoPaths = $this->simpanFotoLampiran($this->sisa_foto);

        $payload = [
            'tanggal'    => $this->sisa_tanggal,
            'nomor_nota' => $this->sisa_nomor_nota,
            'foto'       => $fotoPaths,
        ];

        if ($this->selectedNota->jenis_pembayaran === Pembelian::JENIS_DP) {
            $payload = [
                'tanggal'                => $this->sisa_tanggal,
                'nomor_nota'             => $this->sisa_nomor_nota,
                'nominal'                => $this->parseNumber($this->sisa_nominal),
                'payment_method'         => $this->sisa_payment_method,
                'rekening_perusahaan_id' => $this->sisa_rekening_perusahaan_id,
                'reference_number'       => $this->sisa_reference_number,
                'foto'                   => $fotoPaths,
            ];
        }

        try {
            $service->konfirmasiBarangDatang($this->selectedNota, auth()->id(), $payload);

            Notification::make()
                ->title('Sukses')
                ->body('Barang dikonfirmasi datang. Persediaan & jurnal sudah tercatat.')
                ->success()
                ->send();

            $this->batalPilihNota();
            unset($this->notaResults);
        } catch (\Exception $e) {
            Notification::make()
                ->title('Gagal')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function getViewData(): array
    {
        return [
            'notaResults' => $this->notaResults,
        ];
    }
}