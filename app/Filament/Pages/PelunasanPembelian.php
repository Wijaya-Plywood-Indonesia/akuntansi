<?php

namespace App\Filament\Pages;

use App\Models\Pembelian;
use App\Models\RekeningPerusahaan;
use App\Services\PembelianPelunasanService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Throwable;
use UnitEnum;

class PelunasanPembelian extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Transaksi';

    protected string $view = 'filament.pages.pelunasan-pembelian';

    protected static ?string $navigationLabel = 'Pelunasan Pembelian';

    protected static ?string $title = 'Pelunasan Pembelian';

    public ?string $search = '';

    public ?int $pembelian_id = null;

    public ?Pembelian $selectedNota = null;

    public string $metode_pembayaran = PembelianPelunasanService::METODE_TUNAI;

    public ?int $rekening_perusahaan_id = null;

    public float $nominal = 0;

    public float $nominal_tunai = 0;

    public float $nominal_transfer = 0;

    public ?string $keterangan = '';

    public function mount(): void
    {
        $id = request()->integer('pembelian_id');
        if ($id) {
            $this->selectNota($id);
        }
    }

    #[Computed]
    public function daftarNota(): Collection
    {
        return app(PembelianPelunasanService::class)->getBelumLunas($this->search, 30);
    }

    #[Computed]
    public function daftarRekening(): Collection
    {
        return RekeningPerusahaan::query()->orderBy('nama_rekening')->get();
    }

    public function selectNota(int $id): void
    {
        $nota = Pembelian::with('metodePembayarans')->find($id);
        if (! $nota) {
            return;
        }

        $this->pembelian_id = $nota->id;
        $this->selectedNota = $nota;
        $sisa = app(PembelianPelunasanService::class)->sisaTagihan($nota);
        $this->nominal = $sisa;
        $this->nominal_tunai = $sisa;
        $this->nominal_transfer = 0;
        $this->keterangan = '';
    }

    public function proses(): void
    {
        if (! $this->selectedNota) {
            Notification::make()->title('Pilih nota pembelian terlebih dahulu.')->warning()->send();
            return;
        }

        try {
            $updated = app(PembelianPelunasanService::class)->prosesPelunasan($this->selectedNota, [
                'metode_pembayaran' => $this->metode_pembayaran,
                'nominal' => $this->nominal,
                'nominal_tunai' => $this->nominal_tunai,
                'nominal_transfer' => $this->nominal_transfer,
                'rekening_perusahaan_id' => $this->rekening_perusahaan_id,
                'keterangan' => $this->keterangan,
            ]);

            $this->selectedNota = $updated;
            $sisa = app(PembelianPelunasanService::class)->sisaTagihan($updated);
            $this->nominal = $sisa;
            $this->nominal_tunai = $sisa;
            $this->nominal_transfer = 0;
            $this->keterangan = '';
            unset($this->daftarNota);

            Notification::make()
                ->title('Pelunasan berhasil disimpan')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal memproses pelunasan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
