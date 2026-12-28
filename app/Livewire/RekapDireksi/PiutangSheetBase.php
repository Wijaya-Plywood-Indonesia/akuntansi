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
    /** nama (huruf kecil) => akun yang dikeluarkan HANYA untuk akun itu */
    protected function kecualikanAkun(): array
    {
        return [];
    }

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

        $hasil = app(RekapPiutangService::class)->hitung($dari, $sampai, $this->mode, $this->sertakan(), $this->kecualikan(), $this->akun(), $this->sisiAwal(), $this->pasangPerAkun(), $this->kecualikanAkun());

        // Nomor nota yang benar-benar punya halaman detail (Pembelian / Penjualan) -> link langsung.
        $docs = [];
        foreach ($hasil['grup'] as $g) {
            foreach ($g['rows'] as $r) {
                foreach ([$r['debit'], $r['kredit']] as $e) {
                    if ($e && filled($e['nota'] ?? null)) {
                        $docs[mb_strtolower(trim($e['nota']))] = true;
                    }
                }
            }
        }
        $linkNota = [];
        if ($docs) {
            foreach (array_chunk(array_keys($docs), 500) as $chunk) {
                foreach (\App\Models\Pembelian::whereIn(\DB::raw('LOWER(nomor_nota)'), $chunk)->get(['id', 'nomor_nota']) as $m) {
                    $linkNota[mb_strtolower(trim($m->nomor_nota))] = \App\Filament\Resources\Pembelians\PembeliansResource::getUrl('view', ['record' => $m->id]);
                }
                foreach (\App\Models\Penjualan::whereIn(\DB::raw('LOWER(no_nota)'), $chunk)->get(['id', 'no_nota']) as $m) {
                    $linkNota[mb_strtolower(trim($m->no_nota))] ??= \App\Filament\Resources\Penjualans\PenjualanResource::getUrl('view', ['record' => $m->id]);
                }
            }
        }

        return view('livewire.rekap-direksi.piutang-sj-sheet', [
            'linkNota' => $linkNota,
            'judulSheet' => $this->judul(),
            'perBaris' => $this->pasangPerAkun(),
            'kata' => $this->sisiAwal() === 'k' ? 'hutang' : 'piutang',
            'mulai' => $dari,
            'akhir' => $sampai,
            'hasil' => $hasil,
        ]);
    }
}
