<?php

namespace App\Livewire\RekapDireksi;

use App\Services\RekapPenjualanHarianService;
use Carbon\Carbon;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class RekapPenjualanSheet extends Component
{
    /** Diisi dari tanggal global di halaman Rekap Direksi. */
    #[Reactive]
    public string $tanggal = '';

    public function render()
    {
        try {
            $tgl = Carbon::parse($this->tanggal ?: now()->format('Y-m-d'))->startOfDay();
        } catch (\Throwable) {
            $tgl = now()->startOfDay();
        }

        return view('livewire.rekap-direksi.rekap-penjualan-sheet', [
            'tgl' => $tgl,
            'hasil' => app(RekapPenjualanHarianService::class)->hitungHari($tgl),
        ]);
    }
}
