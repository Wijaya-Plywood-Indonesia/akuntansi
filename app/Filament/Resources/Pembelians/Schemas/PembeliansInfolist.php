<?php

namespace App\Filament\Resources\Pembelians\Schemas;

use App\Models\Pembelian;
use App\Models\PembelianMetodePembayaran;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class PembeliansInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // 
                Section::make(fn ($record) => $record?->supplier_name ?? 'Informasi Pembelian')
                    ->headerActions([
                        Action::make('info_supplier')
                            ->icon('heroicon-o-information-circle')
                            ->iconButton()
                            ->color('gray')
                            ->tooltip('Detail Supplier')
                            ->modalHeading(fn ($record) => $record?->supplier_name ?? 'Detail Supplier')
                            ->modalWidth(Width::Medium)
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                            ->modalContent(fn ($record) => new HtmlString(
                                '<div class="space-y-3 text-sm">'
                                . '<div><div class="font-medium text-gray-500 dark:text-gray-400">Telepon</div><div class="text-gray-900 dark:text-white">' . e($record?->supplier_phone ?: '-') . '</div></div>'
                                . '<div><div class="font-medium text-gray-500 dark:text-gray-400">NPWP</div><div class="text-gray-900 dark:text-white">' . e($record?->supplier?->npwp ?: '-') . '</div></div>'
                                . '<div><div class="font-medium text-gray-500 dark:text-gray-400">Alamat</div><div class="text-gray-900 dark:text-white">' . e($record?->supplier_address ?: '-') . '</div></div>'
                                . '</div>'
                            )),
                    ])
                    ->schema([
                        TextEntry::make('nomor_nota')
                            ->label('Nomor Nota'),

                        TextEntry::make('tanggal')
                            ->label('Tanggal')
                            ->date('d M Y'),
                    ])
                    ->columns(2),

                Section::make('Pembayaran')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('grand_total')
                            ->label('Total')
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('bayar_transfer')
                            ->label('Transfer')
                            ->state(fn ($record) => (float) $record->metodePembayarans
                                ->where('payment_method', PembelianMetodePembayaran::METODE_TRANSFER)
                                ->sum('amount'))
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold)
                            ->visible(fn ($record) => (float) $record->metodePembayarans
                                ->where('payment_method', PembelianMetodePembayaran::METODE_TRANSFER)
                                ->sum('amount') > 0),

                        TextEntry::make('bayar_tunai')
                            ->label('Tunai')
                            ->state(fn ($record) => (float) $record->metodePembayarans
                                ->where('payment_method', PembelianMetodePembayaran::METODE_TUNAI)
                                ->sum('amount'))
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold)
                            ->visible(fn ($record) => (float) $record->metodePembayarans
                                ->where('payment_method', PembelianMetodePembayaran::METODE_TUNAI)
                                ->sum('amount') > 0),

                        TextEntry::make('sub_total')
                            ->label('SubTotal')
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold)
                            ->placeholder('Rp 0'),

                        TextEntry::make('ongkir')
                            ->label('Ongkir')
                            ->money('IDR', locale: 'id_ID')
                            ->color('gray')
                            ->placeholder('Rp 0'),

                        TextEntry::make('total_ppn')
                            ->label('PPN')
                            ->money('IDR', locale: 'id_ID')
                            ->color('gray')
                            ->placeholder('Rp 0'),

                        TextEntry::make('sisa')
                            ->label('Sisa')
                            ->state(fn ($record) => max(0, (float) $record->grand_total - (float) $record->metodePembayarans->sum('amount')))
                            ->formatStateUsing(fn ($state) => (float) $state > 0 ? 'Rp ' . number_format((float) $state, 2, ',', '.') : 'Rp -')
                            ->weight(FontWeight::Bold)
                            ->color(fn ($state) => (float) $state > 0 ? 'danger' : 'success'),

                        ImageEntry::make('foto')
                            ->label('Foto Nota')
                            ->disk('public')
                            ->visibility('public')
                            ->imageHeight(48)
                            ->extraImgAttributes(['class' => 'cursor-pointer hover:opacity-80 transition rounded-lg'])
                            ->action(
                                Action::make('lihatFotoNota')
                                    ->label('Lihat Foto')
                                    ->modalHeading('Foto Nota')
                                    ->modalWidth(Width::FourExtraLarge)
                                    ->modalSubmitAction(false)
                                    ->modalCancelActionLabel('Tutup')
                                    ->visible(fn($record) => filled($record->foto))
                                    ->modalContent(function ($record) {
                                        $paths = is_array($record->foto) ? $record->foto : [$record->foto];
                                        $paths = array_filter($paths);

                                        if (blank($paths)) {
                                            return new HtmlString('<p class="text-sm text-gray-500">Foto tidak ditemukan.</p>');
                                        }

                                        $satuFoto = count($paths) === 1;
                                        $gridClass = $satuFoto ? '' : 'grid grid-cols-1 sm:grid-cols-2 gap-4';
                                        $imgClass = $satuFoto
                                            ? 'max-w-full max-h-[75vh] object-contain rounded-lg border border-gray-200 dark:border-gray-700 mx-auto'
                                            : 'w-full h-72 object-contain bg-gray-50 dark:bg-gray-950 rounded-lg border border-gray-200 dark:border-gray-700 hover:opacity-80 transition p-1';

                                        $html = "<div class=\"{$gridClass}\">";
                                        foreach ($paths as $path) {
                                            $url = Storage::disk('public')->url($path);
                                            $url = preg_replace('#(?<!:)//+#', '/', $url);
                                            $html .= "<a href=\"{$url}\" target=\"_blank\" class=\"block\">"
                                                . "<img src=\"{$url}\" alt=\"Foto nota\" class=\"{$imgClass}\" />"
                                                . "</a>";
                                        }
                                        $html .= '</div>';

                                        return new HtmlString($html);
                                    })
                            ),

                        Section::make('Riwayat / Metode Pembayaran')
                            ->description('Detail pembayaran untuk transaksi ini.')
                            ->collapsible()
                            ->collapsed()
                            ->columnSpanFull()
                    ->schema([
                        // Asumsi: Relasi hasMany di Model Pembelian bernama 'pembayarans' atau 'metodePembayarans'
                        // Silakan sesuaikan nama string di bawah ini dengan nama relasi di model Pembelian Anda
                        RepeatableEntry::make('metodePembayarans')
                            ->hiddenLabel() // Sembunyikan label karena sudah ada judul Section
                            ->schema([
                                TextEntry::make('tanggal_bayar')
                                    ->label('Tanggal Bayar')
                                    ->date('d M Y'),

                                TextEntry::make('payment_method')
                                    ->label('Metode')
                                    ->badge()
                                    ->formatStateUsing(fn(string $state) => PembelianMetodePembayaran::labelMetode()[$state] ?? $state)
                                    ->color(fn(string $state) => match ($state) {
                                        PembelianMetodePembayaran::METODE_TUNAI => 'success',
                                        PembelianMetodePembayaran::METODE_TRANSFER => 'info',
                                        PembelianMetodePembayaran::METODE_CICILAN => 'warning',
                                        PembelianMetodePembayaran::METODE_LAINNYA => 'primary',
                                        default => 'gray',
                                    }),

                                TextEntry::make('reference_number')
                                    ->label('No. Referensi / Rekening')
                                    ->placeholder('-') // Jika tunai biasanya kosong, tampilkan '-'
                                    ->copyable(),

                                TextEntry::make('amount')
                                    ->label('Nominal Terbayar')
                                    ->badge()
                                    ->color(function ($record) {
                                        // Ambil grand_total dari relasi pembelian
                                        $grandTotal = $record->pembelian->grand_total ?? 0;
                                        $nominalBayar = $record->amount ?? 0;

                                        // Jika bayarnya kurang dari total tagihan, berikan warna orange (warning)
                                        // Jika pas atau lebih (lunas), berikan warna hijau (success)
                                        return $nominalBayar < $grandTotal ? 'warning' : 'success';
                                    })
                                    ->formatStateUsing(function ($record, $state) {
                                        $grandTotal = $record->pembelian->grand_total ?? 0;
                                        $nominalBayar = $record->amount ?? 0;

                                        $formattedAmount = 'Rp ' . number_format($state, 0, ',', '.');

                                        // Opsional: Tambahkan teks tambahan jika belum lunas agar lebih informatif
                                        return $nominalBayar < $grandTotal
                                            ? "{$formattedAmount}"
                                            : "{$formattedAmount} (Lunas)";
                                    }),

                                TextEntry::make('createdBy.name')
                                    ->label('Diinput Oleh'),

                                TextEntry::make('validatedBy.name')
                                    ->label('Divalidasi Oleh')
                                    ->placeholder('Belum Divalidasi'),

                                TextEntry::make('catatan')
                                    ->label('Catatan')
                                    ->columnSpanFull()
                                    ->placeholder('Tidak ada catatan.'),
                            ])
                            ->columns(3) // Tampilan akan dipecah jadi 3 kolom agar hemat ruang
                    ]),
                    ]),
            ]);
    }
}