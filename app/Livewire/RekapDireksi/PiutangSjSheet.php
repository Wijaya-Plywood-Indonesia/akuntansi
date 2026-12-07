<?php

namespace App\Livewire\RekapDireksi;

use App\Services\RekapPiutangService;
use Carbon\Carbon;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class PiutangSjSheet extends Component
{
    /** Pelanggan yang punya sheet sendiri (Piutang INA / Dyson / MJF), tidak masuk Piutang SJ. */
    private const DIKECUALIKAN = ['ina', 'dyson', 'multijaya forestindo'];

    #[Reactive]
    public string $dari = '';

    #[Reactive]
    public string $sampai = '';

    /** 'periode' = nota yang piutangnya timbul pada rentang tanggal (default); 'belum' = semua nota belum lunas. */
    public string $mode = RekapPiutangService::MODE_PERIODE;

    public function setMode(string $mode): void
    {
        $this->mode = $mode === RekapPiutangService::MODE_PERIODE
            ? RekapPiutangService::MODE_PERIODE
            : RekapPiutangService::MODE_BELUM;
    }

    public function render()
    {
        try {
            $dari = Carbon::parse($this->dari ?: now()->format('Y-m-d'))->startOfDay();
            $sampai = Carbon::parse($this->sampai ?: $this->dari ?: now()->format('Y-m-d'))->startOfDay();
        } catch (\Throwable) {
            $dari = $sampai = now()->startOfDay();
        }
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return view('livewire.rekap-direksi.piutang-sj-sheet', [
            'mulai' => $dari,
            'akhir' => $sampai,
            'hasil' => app(RekapPiutangService::class)->hitung($dari, $sampai, $this->mode, null, self::DIKECUALIKAN),
        ]);
    }
}
