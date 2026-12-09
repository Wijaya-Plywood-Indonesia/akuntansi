<?php

namespace App\Livewire\RekapDireksi;

class HutangSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Hutang';
    }

    protected function kecualikan(): array
    {
        return ['multijaya forestindo'];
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
