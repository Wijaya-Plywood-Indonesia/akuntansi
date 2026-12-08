<?php

namespace App\Livewire\RekapDireksi;

class PiutangDysonSheet extends PiutangSheetBase
{
    protected function judul(): string
    {
        return 'Piutang Dyson';
    }

    protected function sertakan(): ?array
    {
        return ['dyson'];
    }
}
