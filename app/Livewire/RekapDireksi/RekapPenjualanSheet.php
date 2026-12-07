<?php

namespace App\Livewire\RekapDireksi;

use App\Services\RekapPenjualanHarianService;
use Carbon\Carbon;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class RekapPenjualanSheet extends Component
{
    /** Diisi dari rentang tanggal global di halaman Rekap Direksi. */
    #[Reactive]
    public string $dari = '';

    #[Reactive]
    public string $sampai = '';

    public function render()
    {
        try {
            $start = Carbon::parse($this->dari ?: now()->format('Y-m-d'))->startOfDay();
            $end = Carbon::parse($this->sampai ?: $this->dari ?: now()->format('Y-m-d'))->startOfDay();
        } catch (\Throwable) {
            $start = $end = now()->startOfDay();
        }
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) > 92) {
            $start = $end->copy()->subDays(92);
        }

        return view('livewire.rekap-direksi.rekap-penjualan-sheet', [
            'start' => $start,
            'end' => $end,
            'hasil' => app(RekapPenjualanHarianService::class)->hitung($start, $end),
        ]);
    }
}
