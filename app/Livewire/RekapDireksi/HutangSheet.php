<?php

namespace App\Livewire\RekapDireksi;

class HutangSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Hutang';
    }

    /** Multijaya Forestindo: akun 2228.1-nya milik tab Piutang MJF, tapi Hutang PPN (2191.1) tetap tampil di sini. */
    protected function kecualikanAkun(): array
    {
        return ['multijaya forestindo' => ['2228.1']];
    }

    protected function akun(): array
    {
        return ['2102', '2191.1', '2228.1', '2303'];
    }

    protected function sisiAwal(): string
    {
        return 'k';
    }

    protected function pasangPerAkun(): bool
    {
        return true;
    }
}
