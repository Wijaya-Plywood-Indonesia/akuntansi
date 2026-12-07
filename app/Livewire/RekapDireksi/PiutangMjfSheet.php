<?php

namespace App\Livewire\RekapDireksi;

class PiutangMjfSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Piutang MJF';
    }

    protected function sertakan(): ?array
    {
        return ['multijaya forestindo'];
    }

    protected function akun(): array
    {
        return ['1122', '2228.1'];
    }
}
