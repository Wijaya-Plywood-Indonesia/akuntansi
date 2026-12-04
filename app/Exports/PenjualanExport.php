<?php

namespace App\Exports;

use App\Models\Penjualan;
use App\Models\RekeningPerusahaan;
use App\Models\SubAnakAkun;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PenjualanExport implements FromCollection, WithHeadings, WithMapping, WithColumnWidths, WithColumnFormatting, WithStyles, WithEvents
{
    /** Kolom "Total Nota" (N) — di-merge per nota supaya tidak terhitung ganda saat di-SUM. */
    private const KOLOM_TOTAL_NOTA = 'N';

    /** Kolom terakhir (Keterangan Nota). */
    private const KOLOM_TERAKHIR = 'T';

    /** @var array<string, string> no rekening => nama akun jurnal (mis. "Bank 99", "Bank Industri") */
    protected array $akunPerRekening = [];

    protected string $namaKasUtama = 'Kas Utama';

    /** @var array<int, array{0:int,1:int}> baris awal & akhir (nomor baris Excel) tiap nota yang punya >1 baris */
    protected array $rentangMerge = [];

    public function __construct(
        protected ?string $tglDari = null,
        protected ?string $tglSampai = null,
    ) {}

    public function collection(): Collection
    {
        $penjualans = Penjualan::query()
            ->scopes(['aktif'])
            ->whereNotNull('validated_by')
            ->when($this->tglDari, fn ($q) => $q->whereDate('tanggal', '>=', $this->tglDari))
            ->when($this->tglSampai, fn ($q) => $q->whereDate('tanggal', '<=', $this->tglSampai))
            ->with(['user', 'validator', 'details'])
            ->orderByRaw('urutan IS NULL ASC')
            ->orderBy('urutan', 'asc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Kolom "Bank" berisi nama akun jurnal rekening (mis. "Bank 99"), bukan nama bank "BCA".
        $this->akunPerRekening = RekeningPerusahaan::with('subAnakAkun')->get()
            ->mapWithKeys(fn ($r) => [trim((string) $r->no_rekening) => $r->namaAkun()])
            ->filter()
            ->all();
        $this->namaKasUtama = SubAnakAkun::where('kode_sub_anak_akun', '1101.1')->value('nama_sub_anak_akun') ?: 'Kas Utama';

        $rows = collect();
        $this->rentangMerge = [];
        $barisExcel = 2; // baris 1 = heading

        foreach ($penjualans as $p) {
            if ($p->details->isEmpty()) {
                $rows->push([
                    'penjualan' => $p,
                    'detail' => null,
                    'pertama' => true,
                ]);
                $barisExcel++;
            } else {
                $awal = $barisExcel;
                foreach ($p->details as $i => $d) {
                    $rows->push([
                        'penjualan' => $p,
                        'detail' => $d,
                        'pertama' => $i === 0,
                    ]);
                    $barisExcel++;
                }
                if ($barisExcel - 1 > $awal) {
                    $this->rentangMerge[] = [$awal, $barisExcel - 1];
                }
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'No. SJ / Nota',
            'Tanggal',
            'Status Transaksi',
            'Nama Pelanggan',
            'Alamat',
            'Metode Pembayaran',
            'Bank',
            'No. Rekening',
            'Nama Barang',
            'Qty',
            'Satuan',
            'Harga Jual',
            'Subtotal Item',
            'Total Nota',
            'Kasir',
            'Validator',
            'Kendaraan',
            'Plat Kendaraan',
            'Nama Sopir',
            'Keterangan Nota',
        ];
    }

    /**
     * @param array $row
     */
    public function map($row): array
    {
        $p = $row['penjualan'];
        $d = $row['detail'];

        return [
            $p->no_nota,
            $p->tanggal ? ExcelDate::dateTimeToExcel($p->tanggal) : '-',
            $p->status_transaksi ?? '-',
            $p->nama_customer ?? '-',
            $p->alamat ?? '-',
            $p->metode_pembayaran ?? '-',
            $this->akunKasBank($p),
            $p->no_rekening ? ' ' . $p->no_rekening : '-',
            $d ? $d->nama_barang : '-',
            $d ? $d->qty : '-',
            $d ? $d->satuan : '-',
            $d ? $d->harga_jual : 0,
            $d ? $d->subtotal : 0,
            // Total Nota hanya di baris pertama tiap nota (sel di-merge di AfterSheet)
            ($row['pertama'] ?? true) ? ($p->total ?? 0) : null,
            $p->user?->name ?? '-',
            $p->validator?->name ?? '-',
            $p->kendaraan ?? '-',
            $p->plat_kendaraan ?? '-',
            $p->nama_sopir ?? '-',
            $p->keterangan ?? '-',
        ];
    }

    /**
     * Nama akun jurnal tempat uang masuk, mis. "Bank 99", "Bank Industri", "Kas Utama".
     * - ada rekening terdaftar -> nama akun jurnal rekening itu (tabel Rekening Perusahaan)
     * - tunai tanpa rekening   -> Kas Utama
     * - bayar campur           -> "Kas Utama + Bank 99"
     */
    protected function akunKasBank(Penjualan $p): string
    {
        $rek = trim((string) $p->no_rekening);
        $metode = strtoupper((string) $p->metode_pembayaran);
        $namaRek = $rek !== '' ? ($this->akunPerRekening[$rek] ?? null) : null;

        if ($namaRek) {
            return (str_contains($metode, 'TUNAI') && str_contains($metode, 'TRANSFER'))
                ? $this->namaKasUtama.' + '.$namaRek
                : $namaRek;
        }

        if ($rek !== '') {
            return $p->bank ?: '-'; // rekening belum terdaftar di Rekening Perusahaan
        }

        return str_contains($metode, 'TUNAI') ? $this->namaKasUtama : '-';
    }

    /** Lebar kolom dilonggarkan supaya teks tidak menumpuk. */
    public function columnWidths(): array
    {
        return [
            'A' => 22, // No. SJ / Nota
            'B' => 12, // Tanggal
            'C' => 12, // Status Transaksi
            'D' => 24, // Nama Pelanggan
            'E' => 38, // Alamat
            'F' => 13, // Metode Pembayaran
            'G' => 13, // Akun Kas / Bank
            'H' => 15, // No. Rekening
            'I' => 22, // Nama Barang
            'J' => 8,  // Qty
            'K' => 9,  // Satuan
            'L' => 14, // Harga Jual
            'M' => 16, // Subtotal Item
            'N' => 16, // Total Nota
            'O' => 10, // Kasir
            'P' => 11, // Validator
            'Q' => 12, // Kendaraan
            'R' => 13, // Plat Kendaraan
            'S' => 12, // Nama Sopir
            'T' => 26, // Keterangan Nota
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => 'dd-mm-yyyy', // tanggal tanpa jam
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F4ED8'],
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $k = self::KOLOM_TOTAL_NOTA;

                // Teks panjang dibungkus ke bawah (tidak melebar ke samping).
                $rangeSemua = 'A1:'.self::KOLOM_TERAKHIR.$sheet->getHighestRow();
                $sheet->getStyle($rangeSemua)->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
                $sheet->getStyle('A1:'.self::KOLOM_TERAKHIR.'1')->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B2:B'.$sheet->getHighestRow())->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                foreach ($this->rentangMerge as [$awal, $akhir]) {
                    $sheet->mergeCells("{$k}{$awal}:{$k}{$akhir}");
                    $sheet->getStyle("{$k}{$awal}")->getAlignment()
                        ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
                }
            },
        ];
    }
}