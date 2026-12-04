<?php

namespace App\Livewire\RekapDireksi;

use App\Services\RekapKasHarianService;
use Carbon\Carbon;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class RekapKasSheet extends Component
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

        return view('livewire.rekap-direksi.rekap-kas-sheet', [
            'tgl' => $tgl,
            'hasil' => app(RekapKasHarianService::class)->hitungHari($tgl),
        ]);
    }
}
