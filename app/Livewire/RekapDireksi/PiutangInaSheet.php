<?php

namespace App\Livewire\RekapDireksi;

class PiutangInaSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Piutang INA';
    }

    protected function sertakan(): ?array
    {
        return ['ina'];
    }

    protected function akun(): array
    {
        return ['1122', '1124'];
    }
}
