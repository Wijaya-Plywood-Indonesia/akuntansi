<?php

namespace App\Livewire\RekapDireksi;

class PiutangSjSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Piutang SJ';
    }

    /** Pelanggan yang punya sheet sendiri (Piutang INA / Dyson / MJF). */
    protected function kecualikan(): array
    {
        return ['ina', 'dyson', 'multijaya forestindo'];
    }
}
