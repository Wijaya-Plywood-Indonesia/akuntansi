<?php

namespace App\Exports;

use App\Models\JurnalUmum as JurnalModel;
use App\Support\JurnalMasukFormatter;
use App\Support\JurnalProduksiFormatter;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class JurnalUmumExport extends DefaultValueBinder implements FromCollection, WithColumnFormatting, WithColumnWidths, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithTitle
{
    /** @var array<string, int> [tgl|jurnal asli => nomor baru] (hanya sheet berkelompok) */
    protected array $noBaru = [];

    protected int $rowIndex = 2; // Mulai row 3 (karena Row 1 = Total Summary, Row 2 = Headings)

    /**
     * @param  bool  $formatJurnal  true = kolom No/Nama/Keterangan baris MASUK/REP/ROT/DRY/JOIN/KEDI/HP dirapikan
     *                              (lihat JurnalMasukFormatter & JurnalProduksiFormatter)
     */
    public function __construct(
        protected ?string $tglDari = null,
        protected ?string $tglSampai = null,
        protected bool $formatJurnal = true,
        protected bool $berkelompok = false,
    ) {}

    public function title(): string
    {
        return $this->berkelompok ? 'jurnal berkelompok' : 'isi jurnal';
    }

    public function collection(): Collection
    {
        $query = JurnalModel::query();

        if (! empty($this->tglDari)) {
            $query->whereDate('tgl', '>=', $this->tglDari);
        }
        if (! empty($this->tglSampai)) {
            $query->whereDate('tgl', '<=', $this->tglSampai);
        }

        $rows = $query->orderBy('tgl')->orderBy('jurnal')->orderBy('id')->get();

        if (! $this->berkelompok) {
            return $rows;
        }

        $rows = $this->urutkanBerkelompok($rows);

        // Nomor baru 1,2,3,... mengikuti susunan berkelompok, bersambung sepanjang rentang export.
        // 1 jurnal (tgl + no asli) = 1 nomor baru; semua barisnya memakai nomor yang sama.
        // Mulai 2026-12-01 nomor ini reset ke 1 tiap bulan; data lama tetap bersambung.
        $this->noBaru = [];
        $urut = 0;
        $urutPerBulan = [];
        foreach ($rows as $r) {
            $key = $r->tgl?->format('Y-m-d').'|'.$r->jurnal;
            if (! isset($this->noBaru[$key])) {
                $periode = \App\Support\NomorJurnalBulanan::periodeDari($r->tgl);
                if ($periode === null) {
                    $this->noBaru[$key] = ++$urut;
                } else {
                    $urutPerBulan[$periode] = ($urutPerBulan[$periode] ?? 0) + 1;
                    $this->noBaru[$key] = $urutPerBulan[$periode];
                }
            }
        }

        return $rows;
    }

    /**
     * Urutan blok dalam satu tanggal (sheet "jurnal berkelompok"), meniru jurnal Excel lama:
     * penjualan -> pembelian -> kas/biaya/gaji/parkir -> kayu masuk -> produksi.
     * Di dalam blok: penjualan urut no SJ, pembelian urut no bk/bkl/bml, kayu masuk urut no seri.
     * Nomor jurnal TIDAK diubah, hanya posisi barisnya.
     */
    private const KEL_PENJUALAN = 1;

    private const KEL_PEMBELIAN = 2;

    private const KEL_BIAYA = 3;

    private const KEL_KAYU_MASUK = 4;

    private const KEL_PRODUKSI = 5;

    /** Jurnal "kas ..." tanpa dokumen: ikut blok jurnal sebelumnya (menurut no jurnal) di tanggal yang sama. */
    private const KEL_IKUT_SEBELUMNYA = 0;

    private function kelompokDari(?string $noDokumen): int
    {
        $no = trim((string) $noDokumen);

        if ($no === '') {
            return self::KEL_PRODUKSI; // di Excel lama: baris tanpa No = produksi
        }
        if (preg_match('~^sj\b~i', $no)) {
            return self::KEL_PENJUALAN;
        }
        if (preg_match('~^(bk|bkl|bml)\b~i', $no)) {
            return self::KEL_PEMBELIAN;
        }
        if (JurnalMasukFormatter::isMasuk($no)) {
            return self::KEL_KAYU_MASUK;
        }
        if (JurnalProduksiFormatter::isProduksi($no)) {
            return self::KEL_PRODUKSI;
        }
        if (preg_match('~^kas\b~i', $no)) {
            return self::KEL_IKUT_SEBELUMNYA;
        }

        // beban, bbm, ongkos, gaji, parkir, piutang, pdam, pendapatan, dll
        return self::KEL_BIAYA;
    }

    /**
     * Kunci urut di dalam blok (menaik): penjualan = no SJ, pembelian = jenis (bk<bkl<bml) lalu
     * no urutnya, kayu masuk = no seri. Blok lain [0,0,0] -> jatuh ke urutan no jurnal.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    private function kunciUrut(int $kel, $row): array
    {
        $no = trim((string) $row->no_dokumen);

        if ($kel === self::KEL_PENJUALAN && preg_match('~^sj\s*0*(\d+)~i', $no, $m)) {
            return [(int) $m[1], 0, 0];
        }
        if ($kel === self::KEL_PEMBELIAN && preg_match('~^(bk|bkl|bml)\s*0*(\d+)(?:\s*-\s*0*(\d+))?~i', $no, $m)) {
            $jenis = ['bk' => 1, 'bkl' => 2, 'bml' => 3][strtolower($m[1])];

            return [$jenis, (int) $m[2], (int) ($m[3] ?? 0)];
        }
        if ($kel === self::KEL_KAYU_MASUK) {
            $masuk = JurnalMasukFormatter::parse($row->no_dokumen, $row->nama, $row->keterangan);
            $seri = $masuk['no'] ?? '';

            return [ctype_digit(trim((string) $seri)) ? (int) $seri : PHP_INT_MAX, 0, 0];
        }

        return [0, 0, 0];
    }

    private function urutkanBerkelompok(Collection $rows): Collection
    {
        // 1 jurnal = 1 kelompok + 1 kunci urut (diambil dari baris pertamanya)
        $info = [];
        foreach ($rows as $r) {
            $key = $r->tgl?->format('Y-m-d').'|'.$r->jurnal;
            if (! isset($info[$key])) {
                $kel = $this->kelompokDari($r->no_dokumen);
                $info[$key] = ['kel' => $kel, 'urut' => $this->kunciUrut($kel, $r)];
            }
        }

        // $rows sudah urut tgl, jurnal. Jurnal "kas" tanpa dokumen mewarisi blok DAN kunci urut jurnal
        // sebelumnya di hari itu, jadi jatuh persis setelah jurnal tersebut.
        $sebelumnya = [];
        foreach ($info as $key => $i) {
            $tgl = strstr($key, '|', true);
            if ($i['kel'] === self::KEL_IKUT_SEBELUMNYA) {
                $info[$key] = $sebelumnya[$tgl] ?? ['kel' => self::KEL_BIAYA, 'urut' => [0, 0, 0]];
            } else {
                $sebelumnya[$tgl] = $i;
            }
        }

        $k = fn ($r) => $info[$r->tgl?->format('Y-m-d').'|'.$r->jurnal];

        return $rows->sortBy([
            fn ($a, $b) => $a->tgl <=> $b->tgl,
            fn ($a, $b) => $k($a)['kel'] <=> $k($b)['kel'],
            fn ($a, $b) => $k($a)['urut'] <=> $k($b)['urut'],
            fn ($a, $b) => $a->jurnal <=> $b->jurnal,
            fn ($a, $b) => $a->id <=> $b->id,
        ])->values();
    }

    public function headings(): array
    {
        return [
            // Baris 1: Summary / Total Header baris paling atas persis milik akuntan
            [
                '=SUM(A3:A$ROW)', '', '', '', '', '', '', '', '', '', '', '', '', '',
                '=SUM(O3:O$ROW)', '', '', '=SUM(R3:R$ROW)', '', '', '=SUM(U3:U$ROW)',
                '', '', '=SUM(X3:X$ROW)', '=SUM(Y3:Y$ROW)', '',
            ],
            // Baris 2: Header kolom
            [
                'Nama Akun',      // A
                'tgl',            // B
                'no jurnal',      // C  (sheet berkelompok: nomor baru 1,2,3,...)
                $this->berkelompok ? 'no web' : '', // D  (no jurnal asli di program)
                'No Akun',        // E
                'No',             // F
                'mm/keterangan',  // G
                'Nama',           // H
                'Keterangan',     // I
                'map',            // J
                'hit kbk',        // K
                'Banyak',         // L
                'M3',             // M
                'Harga',          // N
                'Total',          // O
                'bykd',           // P
                'm3d',            // Q
                'Debet',          // R
                'bykk',           // S
                'm3k',            // T
                'Kredit',         // U
                '',               // V
                '',               // W
                'DEBET',          // X
                'KREDIT',         // Y
                '',               // Z
            ],
        ];
    }

    public function map($row): array
    {
        $this->rowIndex++;
        $r = $this->rowIndex;

        $noDokumen = $row->no_dokumen;
        $nama = $row->nama;
        // Buang awalan bawaan ERP "Metode bayar ERP: ..."; hanya catatan yang diisi user.
        $keterangan = \App\Support\KeteranganOtomatis::bersihkan($row->keterangan);

        if ($this->formatJurnal) {
            // MASUK/... -> No = Seri, Nama = supplier, Keterangan = lahan (bila ada)
            $masuk = JurnalMasukFormatter::parse($row->no_dokumen, $row->nama, $row->keterangan);
            if ($masuk !== null) {
                $noDokumen = $masuk['no'];
                $nama = $masuk['nama'] ?? $row->nama;
                $keterangan = $masuk['lahan'];
            } else {
                // REP/ROT/DRY/JOIN/KEDI/HP -> No = kosong, Nama = label proses, Keterangan = deskripsi barang
                $produksi = JurnalProduksiFormatter::parse(
                    $row->no_dokumen, $row->nama, $row->keterangan, $row->no_akun, $row->nama_akun
                );
                if ($produksi !== null) {
                    $noDokumen = $produksi['no'];
                    $nama = $produksi['nama'];
                    $keterangan = $produksi['keterangan'];
                }
            }
        }

        return [
            $row->nama_akun,                                                        // A
            $row->tgl ? ExcelDate::dateTimeToExcel($row->tgl) : null,               // B
            $this->berkelompok
                ? ($this->noBaru[$row->tgl?->format('Y-m-d').'|'.$row->jurnal] ?? \App\Support\NomorJurnalBulanan::tampil($row->jurnal))
                : \App\Support\NomorJurnalBulanan::tampil($row->jurnal),         // C
            $this->berkelompok ? \App\Support\NomorJurnalBulanan::tampil($row->jurnal) : '', // D: no web (no jurnal di program)
            $row->no_akun,                                                          // E
            $noDokumen,                                                             // F
            $row->mm,                                                               // G
            $nama,                                                                  // H
            $keterangan,                                                            // I
            $row->map,                                                              // J
            $row->hit_kbk,                                                          // K
            $row->banyak !== null ? (float) $row->banyak : null,                    // L
            $row->m3 !== null ? (float) $row->m3 : null,                            // M
            $row->harga !== null ? (float) $row->harga : null,                      // N
            // O: Total -> jika hit_kbk 'b' => L*N, jika 'm' => M*N, jika kosong => N
            '=IF(K'.$r.'="b",L'.$r.'*N'.$r.',IF(K'.$r.'="m",M'.$r.'*N'.$r.',N'.$r.'))',
            '=IF(J'.$r.'="d",L'.$r.',"")',                                          // P: bykd
            '=IF(J'.$r.'="d",M'.$r.',"")',                                          // Q: m3d
            '=IF(J'.$r.'="d",O'.$r.',0)',                                           // R: Debet
            '=IF(J'.$r.'="k",L'.$r.',"")',                                          // S: bykk
            '=IF(J'.$r.'="k",M'.$r.',"")',                                          // T: m3k
            '=IF(J'.$r.'="k",O'.$r.',0)',                                           // U: Kredit
            '', // V
            '', // W
            '', // X
            '', // Y
            '', // Z
        ];
    }

    /**
     * Kolom E (No Akun) dan F (No) selalu disimpan sebagai teks.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        if (
            in_array($cell->getColumn(), ['E', 'F'], true)
            && $value !== null
            && $value !== ''
        ) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 38,
            'B' => 12,
            'C' => 10,
            'D' => 10,
            'E' => 10,
            'F' => 18,
            'G' => 8,
            'H' => 28,
            'I' => 40,
            'J' => 6,
            'K' => 6,
            'L' => 12,
            'M' => 12,
            'N' => 17,
            'O' => 17,
            'P' => 14,
            'Q' => 15,
            'R' => 17,
            'S' => 10,
            'T' => 15,
            'U' => 17,
            'V' => 8,
            'W' => 8,
            'X' => 14,
            'Y' => 14,
            'Z' => 14,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => 'dd-mm-yyyy',
            'E' => '@',
            'F' => '@',
            'L' => '#,##0',
            'M' => '#,##0.0000',
            'N' => '#,##0',
            'O' => '#,##0',
            'P' => '#,##0',
            'Q' => '#,##0.0000',
            'R' => '#,##0',
            'S' => '#,##0',
            'T' => '#,##0.0000',
            'U' => '#,##0',
            'X' => '#,##0',
            'Y' => '#,##0',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max($sheet->getHighestRow(), 2);

                // Fix formula row 1 yang mengandung token $ROW
                foreach (['A1', 'O1', 'R1', 'U1', 'X1', 'Y1'] as $coord) {
                    $cell = $sheet->getCell($coord);
                    $val = $cell->getValue();
                    if (is_string($val) && str_contains($val, '$ROW')) {
                        $cell->setValue(str_replace('$ROW', (string) $lastRow, $val));
                    }
                }

                $sheet->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

                $fullRange = "A2:U{$lastRow}";

                // 1. Fill Cyan (#CCFFFF) untuk kolom B sampai N (tgl s/d Harga)
                $sheet->getStyle("B2:N{$lastRow}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'CCFFFF'],
                    ],
                ]);

                // 2. Kolom A dan C tetap putih
                foreach (['A', 'C'] as $col) {
                    $sheet->getStyle("{$col}2:{$col}{$lastRow}")->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'FFFFFF'],
                        ],
                    ]);
                }

                // 3. Header Row 2: Bold & Alignment
                $sheet->getStyle('A2:U2')->applyFromArray([
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Summary Row 1: Bold
                $sheet->getStyle('A1:U1')->applyFromArray([
                    'font' => ['bold' => true],
                ]);

                // 4. Border Tipis
                $sheet->getStyle($fullRange)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // 5. Alignment data baris 3 s/d lastRow
                if ($lastRow >= 3) {
                    $sheet->getStyle("B3:D{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("J3:K{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E3:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("L3:U{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                // Format teks untuk NO.AKUN dan NO
                $sheet->getStyle("E3:F{$lastRow}")->getNumberFormat()->setFormatCode('@');

                $sheet->setAutoFilter("A2:U{$lastRow}");
                $sheet->freezePane('A3');
            },
        ];
    }
}