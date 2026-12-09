<?php

namespace App\Livewire\RekapDireksi;

class PiutangBkBmSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Piutang BK BM';
    }

    /** Piutang selain penjualan: Piutang Lainnya (tanpa Ina), Veneer dalam repair, Piutang PPN, Uang Muka Pembelian. */
    protected function kecualikan(): array
    {
        return ['ina'];
    }

    protected function akun(): array
    {
        return ['1124', '1402.19', '1423.1', '1499.1'];
    }

    protected function pasangPerAkun(): bool
    {
        return true;
    }
}
