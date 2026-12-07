<?php

namespace App\Livewire\RekapDireksi;

use App\Services\RekapKasHarianService;
use Carbon\Carbon;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class RekapKasSheet extends Component
{
    /** Diisi dari rentang tanggal global di halaman Rekap Direksi. */
    #[Reactive]
    public string $dari = '';

    #[Reactive]
    public string $sampai = '';

    /** Pilihan manual kas/bank. null = otomatis (hanya yang ada transaksi pada rentang). */
    public ?array $akunManual = null;

    public function toggleAkun(string $kode): void
    {
        $saatIni = $this->akunManual ?? $this->hitung()['terpilih'];

        $this->akunManual = in_array($kode, $saatIni, true)
            ? array_values(array_diff($saatIni, [$kode]))
            : array_values(array_merge($saatIni, [$kode]));
    }

    public function resetAkun(): void
    {
        $this->akunManual = null;
    }

    private function rentang(): array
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

        return [$start, $end];
    }

    private function hitung(): array
    {
        [$start, $end] = $this->rentang();

        return app(RekapKasHarianService::class)->hitung($start, $end, $this->akunManual);
    }

    public function render()
    {
        [$start, $end] = $this->rentang();

        return view('livewire.rekap-direksi.rekap-kas-sheet', [
            'start' => $start,
            'end' => $end,
            'hasil' => $this->hitung(),
            'manual' => $this->akunManual !== null,
        ]);
    }
}
