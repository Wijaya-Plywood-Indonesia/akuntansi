<?php

namespace App\Livewire\RekapDireksi;

use App\Services\RekapPiutangService;
use Carbon\Carbon;
use Livewire\Attributes\Reactive;
use Livewire\Component;

abstract class PiutangSheetBase extends Component
{
    #[Reactive]
    public string $dari = '';

    #[Reactive]
    public string $sampai = '';

    /** 'periode' = nota yang piutangnya timbul pada rentang tanggal (default); 'belum' = semua nota belum lunas. */
    public string $mode = RekapPiutangService::MODE_PERIODE;

    abstract protected function judul(): string;

    /** @return string[]|null nama pelanggan (huruf kecil) yang ikut; null = semua */
    protected function sertakan(): ?array
    {
        return null;
    }

    /** @return string[] */
    protected function kecualikan(): array
    {
        return [];
    }

    /** @return string[] awalan nomor akun yang dibaca */
    protected function akun(): array
    {
        return [RekapPiutangService::PREFIX_AKUN];
    }

    /** 'd' = piutang (kiri debit), 'k' = hutang (kiri kredit) */
    protected function sisiAwal(): string
    {
        return 'd';
    }

    /** Pelunasan tanpa pasangan dikurangkan dari piutang/hutang akun yang sama. */
    protected function pasangPerAkun(): bool
    {
        return false;
    }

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
            'judulSheet' => $this->judul(),
            'perBaris' => $this->pasangPerAkun(),
            'kata' => $this->sisiAwal() === 'k' ? 'hutang' : 'piutang',
            'mulai' => $dari,
            'akhir' => $sampai,
            'hasil' => app(RekapPiutangService::class)->hitung($dari, $sampai, $this->mode, $this->sertakan(), $this->kecualikan(), $this->akun(), $this->sisiAwal(), $this->pasangPerAkun()),
        ]);
    }
}
