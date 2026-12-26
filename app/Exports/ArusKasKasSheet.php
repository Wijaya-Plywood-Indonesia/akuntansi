<?php

namespace App\Exports;

use App\Support\NomorJurnalBulanan;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ArusKasKasSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
{
    protected int $jumlahBaris = 0;

    public function __construct(
        protected string $kode,
        protected array $hasil,
        protected Carbon $start,
        protected Carbon $end,
    ) {}

    protected function nama(): string
    {
        return $this->hasil['nama_akun'][$this->kode] ?? $this->kode;
    }

    public function title(): string
    {
        $judul = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->nama());

        return mb_substr(trim($judul) !== '' ? trim($judul) : $this->kode, 0, 31);
    }

    public function array(): array
    {
        $kode = $this->kode;
        $rows = [];

        $rows[] = [$this->nama().' ('.$kode.')', '', '', '', '', ''];
        $rows[] = ['Periode: '.$this->start->format('d/m/Y').' s.d. '.$this->end->format('d/m/Y'), '', '', '', '', ''];
        $rows[] = ['Tanggal', 'No Jurnal', 'Keterangan', 'Debit', 'Kredit', 'Saldo'];
        $rows[] = ['Saldo awal', '', '', '', '', (float) ($this->hasil['saldo_awal'][$kode] ?? 0)];

        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach ($this->hasil['baris'] as $b) {
            $debit = $b['kolom'][$kode]['debit'] ?? null;
            $kredit = $b['kolom'][$kode]['kredit'] ?? null;
            $totalDebit += (float) $debit;
            $totalKredit += (float) $kredit;

            $rows[] = [
                $b['tgl'] ? Carbon::parse($b['tgl'])->format('d/m/Y') : '',
                (string) NomorJurnalBulanan::tampil($b['jurnal']),
                (string) $b['deskripsi'],
                $debit !== null ? (float) $debit : null,
                $kredit !== null ? (float) $kredit : null,
                (float) ($b['saldo'][$kode] ?? 0),
            ];
        }

        $this->jumlahBaris = count($rows);

        $rows[] = ['Total', '', '', $totalDebit, $totalKredit, (float) ($this->hasil['saldo_akhir'][$kode] ?? 0)];

        return $rows;
    }

    public function columnFormats(): array
    {
        return ['D' => '#,##0', 'E' => '#,##0', 'F' => '#,##0'];
    }

    public function styles(Worksheet $sheet): array
    {
        $akhir = $this->jumlahBaris + 1;

        $sheet->getStyle('A3:F3')->getFont()->setBold(true);
        $sheet->getStyle('A3:F3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9E1F2');
        $sheet->getStyle('A'.$akhir.':F'.$akhir)->getFont()->setBold(true);
        $sheet->getStyle('A'.$akhir.':F'.$akhir)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
        $sheet->getStyle('A4:F4')->getFont()->setItalic(true);
        $sheet->getStyle('D3:F'.$akhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->freezePane('A4');

        return [];
    }
}
