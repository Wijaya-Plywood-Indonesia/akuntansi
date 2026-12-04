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

    protected static string|UnitEnum|null $navigationGroup = 'Jurnal & Akuntansi';

    protected string $view = 'filament.pages.rekap-direksi-page';

    protected static ?string $navigationLabel = 'Rekap Direksi';

    protected static ?string $title = 'Rekap Direksi';

    #[Url(as: 'sheet')]
    public string $activeSheet = 'rekap-kas';

    /** Tanggal global: dipakai semua sheet, tidak reset saat pindah tab. */
    #[Url(as: 'tanggal')]
    public string $tanggal = '';

    public function mount(): void
    {
        if ($this->tanggal === '' || strtotime($this->tanggal) === false) {
            $this->tanggal = now()->format('Y-m-d');
        }
    }

    public function geserTanggal(int $hari): void
    {
        $this->tanggal = \Carbon\Carbon::parse($this->tanggal)->addDays($hari)->format('Y-m-d');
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
}
