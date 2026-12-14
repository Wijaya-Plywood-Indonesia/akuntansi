<?php

namespace App\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Livewire\Attributes\Url;
use UnitEnum;

class RekapDireksiPage extends Page
{
    use HasPageShield;

    // Tanpa grup + urutan paling kecil = tampil di baris paling atas menu samping.
    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = -100;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected string $view = 'filament.pages.rekap-direksi-page';

    protected static ?string $navigationLabel = 'Rekap Direksi';

    protected static ?string $title = 'Rekap Direksi';

    #[Url(as: 'sheet')]
    public string $activeSheet = 'rekap-kas';

    /** Rentang tanggal global: dipakai semua sheet, tidak reset saat pindah tab. */
    #[Url(as: 'dari')]
    public string $dari = '';

    #[Url(as: 'sampai')]
    public string $sampai = '';

    public function mount(): void
    {
        $hariIni = now()->format('Y-m-d');
        if ($this->dari === '' || strtotime($this->dari) === false) {
            $this->dari = $hariIni;
        }
        if ($this->sampai === '' || strtotime($this->sampai) === false) {
            $this->sampai = $this->dari;
        }
        if ($this->sampai < $this->dari) {
            $this->sampai = $this->dari;
        }
    }

    public function updatedDari(): void
    {
        if ($this->dari === '') {
            $this->dari = now()->format('Y-m-d');
        }
        if ($this->sampai < $this->dari) {
            $this->sampai = $this->dari;
        }
    }

    public function updatedSampai(): void
    {
        if ($this->sampai === '') {
            $this->sampai = $this->dari;
        }
        if ($this->sampai < $this->dari) {
            $this->dari = $this->sampai;
        }
    }

    /** Geser seluruh rentang maju/mundur sebanyak panjang rentangnya (1 hari kalau rentang 1 hari). */
    public function geser(int $arah): void
    {
        $d = \Carbon\Carbon::parse($this->dari);
        $e = \Carbon\Carbon::parse($this->sampai);
        $hari = $d->diffInDays($e) + 1;
        $this->dari = $d->addDays($arah * $hari)->format('Y-m-d');
        $this->sampai = $e->addDays($arah * $hari)->format('Y-m-d');
    }

    public function setHariIni(): void
    {
        $this->dari = $this->sampai = now()->format('Y-m-d');
    }

    public function setBulanIni(): void
    {
        $this->dari = now()->startOfMonth()->format('Y-m-d');
        $this->sampai = now()->format('Y-m-d');
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    /**
     * Daftar sheet yang tersedia di halaman Rekap Direksi.
     * Setiap sheet di-render oleh Livewire component terpisah agar pengembangan tidak saling conflict.
     *
     * @return array<string, array{label: string, component: string}>
     */
    public function getSheets(): array
    {
        return [
            'rekap-kas' => [
                'label' => 'Rekap Kas',
                'component' => 'rekap-direksi.rekap-kas-sheet',
            ],
            'rekap-penjualan' => [
                'label' => 'Rekap Penjualan',
                'component' => 'rekap-direksi.rekap-penjualan-sheet',
            ],
            'piutang-sj' => [
                'label' => 'Piutang SJ',
                'component' => 'rekap-direksi.piutang-sj-sheet',
            ],
            'piutang-ina' => [
                'label' => 'Piutang INA',
                'component' => 'rekap-direksi.piutang-ina-sheet',
            ],
            'piutang-mjf' => [
                'label' => 'Piutang MJF',
                'component' => 'rekap-direksi.piutang-mjf-sheet',
            ],
            'piutang-dyson' => [
                'label' => 'Piutang Dyson',
                'component' => 'rekap-direksi.piutang-dyson-sheet',
            ],
            'piutang-bk-bm' => [
                'label' => 'Piutang BK BM',
                'component' => 'rekap-direksi.piutang-bk-bm-sheet',
            ],
            'hutang' => [
                'label' => 'Hutang',
                'component' => 'rekap-direksi.hutang-sheet',
            ],
        ];
    }

    public function setActiveSheet(string $sheetKey): void
    {
        if (array_key_exists($sheetKey, $this->getSheets())) {
            $this->activeSheet = $sheetKey;
        }
    }

    /** Route tambahan: halaman detail nota (dibuka di tab baru dari klik baris). Tidak perlu edit routes/web.php. */
    public static function routes(\Filament\Panel $panel): void
    {
        parent::routes($panel);

        \Illuminate\Support\Facades\Route::get('/rekap-direksi-nota/{jurnal}', [\App\Http\Controllers\RekapDireksiNotaController::class, 'show'])
            ->whereNumber('jurnal')
            ->name('rekap-direksi-nota');
    }
}
