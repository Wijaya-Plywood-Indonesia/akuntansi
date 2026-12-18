<?php

namespace App\Filament\Resources\Penjualans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class PenjualanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Nota')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('tanggal')
                            ->label('Tgl')
                            ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->locale('id')->translatedFormat('j M Y') : '-')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('no_nota')
                            ->label('No SJ')
                            ->weight(FontWeight::Bold)
                            ->copyable(),

                        TextEntry::make('no_urut')
                            ->label('No. Urut')
                            ->placeholder('-')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('nama_customer')
                            ->label('Nama')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('alamat')
                            ->label('Alamat')
                            ->placeholder('-')
                            ->color('gray'),
                    ]),

                Section::make('Pembayaran')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('total')
                            ->label('Total')
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('bayar_transfer')
                            ->label(fn ($record) => $record->rekeningPerusahaan?->namaAkun() ?: ('Bank ' . ($record->bank ?: '-')))
                            ->state(function ($record) {
                                if ((float) $record->bayar_transfer > 0) {
                                    return (float) $record->bayar_transfer;
                                }

                                return $record->metode_pembayaran === 'TRANSFER' ? (float) $record->bayar : 0;
                            })
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold)
                            ->visible(fn ($record) => (float) $record->bayar_transfer > 0 || $record->metode_pembayaran === 'TRANSFER'),

                        TextEntry::make('bayar_tunai')
                            ->label('Tunai')
                            ->state(function ($record) {
                                if ((float) $record->bayar_tunai > 0) {
                                    return (float) $record->bayar_tunai;
                                }

                                return $record->metode_pembayaran === 'TUNAI' ? (float) $record->bayar : 0;
                            })
                            ->money('IDR', locale: 'id_ID')
                            ->weight(FontWeight::Bold)
                            ->visible(fn ($record) => (float) $record->bayar_tunai > 0 || $record->metode_pembayaran === 'TUNAI'),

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

                        TextEntry::make('ppn_nominal')
                            ->label('PPN')
                            ->money('IDR', locale: 'id_ID')
                            ->color('gray')
                            ->placeholder('Rp 0'),

                        TextEntry::make('sisa')
                            ->label('Sisa')
                            ->state(fn ($record) => max(0, (float) $record->total - (float) $record->bayar))
                            ->formatStateUsing(fn ($state) => (float) $state > 0 ? 'Rp ' . number_format((float) $state, 2, ',', '.') : 'Rp -')
                            ->weight(FontWeight::Bold)
                            ->color(fn ($state) => (float) $state > 0 ? 'danger' : 'success'),
                    ]),

                Section::make('Data Lain-Lain')
                    ->columns(3)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('kendaraan')
                            ->label('Kendaraan'),

                        TextEntry::make('nama_sopir')
                            ->label('Nama Sopir'),

                        TextEntry::make('plat_kendaraan')
                            ->placeholder('Belum Input NoPol')
                            ->label('Nomor Polisi Kendaraan'),

                        TextEntry::make('is_member')
                            ->label('Status Pelanggan')
                            ->formatStateUsing(fn (bool $state) => $state ? 'Dia Member' : 'Reguler')
                            ->color('gray'),

                        TextEntry::make('keterangan')
                            ->placeholder('Tidak Ada Catatan')
                            ->label('Keterangan Nota')
                            ->color('gray'),

                        TextEntry::make('metode_pembayaran')
                            ->label('Metode')
                            ->badge()
                            ->color(fn ($state) => $state === 'TUNAI' ? 'success' : 'warning'),

                        TextEntry::make('status_transaksi')
                            ->label('Status')
                            ->color('gray'),

                        TextEntry::make('keterangan_pembayaran')
                            ->label('Keterangan Pembayaran')
                            ->placeholder('Tidak Ada Catatan')
                            ->color('gray'),
                    ]),

                Section::make('Metadata')

                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Kasir'),

                        TextEntry::make('validator.name')
                            ->placeholder('Belum Divalidasi')
                            ->label('Validasi'),

                        TextEntry::make('created_at')
                            ->label('Dibuat')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('updated_at')
                            ->label('Diubah')
                            ->dateTime('d M Y H:i'),
                    ]),
                    ]
                    
                    );
    }
}
