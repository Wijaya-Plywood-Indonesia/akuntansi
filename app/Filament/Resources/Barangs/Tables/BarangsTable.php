<?php

namespace App\Filament\Resources\Barangs\Tables;

use App\Models\Kategori;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BarangsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('kode_barang')
                    ->label('Kode')
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->toggleable(isToggledHiddenByDefault: true),

                // Pencarian: beberapa kata sekaligus (urutan bebas), "x" = "×", koma = titik,
                // dan cari di nama maupun kode barang.
                // Filament memecah pencarian per kata dan memanggil closure ini sekali per
                // kata. Karena itu yang dipakai adalah frasa lengkap dari kotak pencarian:
                //  - kata 1 huruf (mis. "s" pada "core s") harus cocok sebagai kata utuh,
                //    bukan potongan huruf di dalam kata lain ("Basah" mengandung "s");
                //  - kata 2 huruf atau lebih dicocokkan sebagai potongan teks.
                TextColumn::make('nama_barang')
                    ->label('Nama Barang')
                    ->weight('bold')
                    ->searchable(query: function (Builder $query, string $search) use ($table): Builder {
                        $full = (string) ($table->getLivewire()->getTableSearch() ?? $search);
                        $norm = fn (string $t): string => str_replace(['×', '*', ','], ['x', 'x', '.'], mb_strtolower(trim($t)));
                        $esc = fn (string $t): string => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $t);

                        $term = $norm($full);
                        $words = preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                        if ($words === []) {
                            return $query;
                        }

                        $compact = str_replace([' ', '.'], '', $term);
                        $nama = "REPLACE(REPLACE(LOWER(nama_barang), '×', 'x'), ',', '.')";
                        $kode = "REPLACE(REPLACE(LOWER(kode_barang), '×', 'x'), ',', '.')";

                        return $query->orWhere(function (Builder $q) use ($words, $nama, $kode, $compact, $esc) {
                            // Semua kata harus cocok (urutan bebas)
                            $q->where(function (Builder $all) use ($words, $nama, $kode, $esc) {
                                foreach ($words as $w) {
                                    $all->where(function (Builder $one) use ($w, $nama, $kode, $esc) {
                                        $e = $esc($w);
                                        if (mb_strlen($w) <= 1) {
                                            $one->whereRaw("CONCAT(' ', {$nama}, ' ') LIKE ?", ["% {$e} %"]);
                                        } else {
                                            $one->whereRaw("{$nama} LIKE ?", ["%{$e}%"])
                                                ->orWhereRaw("{$kode} LIKE ?", ["%{$e}%"]);
                                        }
                                    });
                                }
                            });
                            // Atau tanpa spasi/titik, mis. "veneercore18"
                            if (mb_strlen($compact) > 1) {
                                $q->orWhereRaw("REPLACE(REPLACE({$nama}, ' ', ''), '.', '') LIKE ?", ["%{$esc($compact)}%"]);
                            }
                        });
                    })
                    ->sortable()
                    ->wrap(),

                TextColumn::make('kategori.nama_kategori')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('satuan.nama_satuan')
                    ->label('Satuan')
                    ->badge()
                    ->color('info'),

                TextColumn::make('harga_beli')
                    ->label('HPP')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('harga_jual')
                    ->label('Harga Jual')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('stok_minimum')
                    ->label('Stok Min')
                    ->badge()
                    ->color(fn(int $state) => $state > 0 ? 'warning' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                // ── TAMPILAN AKUN PERSEDIAAN ────────────────────────────────
                TextColumn::make('subAnakAkun.kode_sub_anak_akun')
                    ->label('Akun Persediaan')
                    ->badge()
                    ->color('warning')
                    ->placeholder('Belum diset')
                    ->alignment('center')
                    ->wrap()
                    ->description(fn ($record) => $record->subAnakAkun?->nama_sub_anak_akun)
                    // Kode akun hanya dicari kalau seluruh isi kotak pencarian berupa kode
                    // (mis. 1402.8). Kata biasa/angka dari nama barang tidak boleh ikut
                    // mencocokkan akun.
                    ->searchable(query: function (Builder $query, string $search) use ($table): Builder {
                        $full = trim((string) ($table->getLivewire()->getTableSearch() ?? $search));
                        if (! preg_match('/^\d{3,}(\.\d+)?$/', $full)) {
                            return $query;
                        }

                        return $query->orWhereHas('subAnakAkun', function (Builder $q) use ($full) {
                            $q->where('kode_sub_anak_akun', 'like', "%{$full}%");
                        });
                    }),

                TextColumn::make('subAnakAkun.nama_sub_anak_akun')
                    ->label('Nama Akun Persediaan')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                // ── TAMPILAN AKUN PENDAPATAN ────────────────────────────────
                TextColumn::make('akunPendapatan.kode_sub_anak_akun')
                    ->label('Akun Pendapatan')
                    ->badge()
                    ->color('success')
                    ->placeholder('Belum diset')
                    ->alignment('center')
                    ->wrap()
                    ->description(fn ($record) => $record->akunPendapatan?->nama_sub_anak_akun),

                // ── TAMPILAN AKUN HPP ───────────────────────────────────────
                TextColumn::make('akunHpp.kode_sub_anak_akun')
                    ->label('Akun HPP')
                    ->badge()
                    ->color('danger')
                    ->placeholder('Belum diset')
                    ->alignment('center')
                    ->wrap()
                    ->description(fn ($record) => $record->akunHpp?->nama_sub_anak_akun),

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->date('d M Y')
                    ->toggleable(isToggledHiddenByDefault: true),

            ])
            ->filters([
                // ── FILTER KATEGORI BERJENJANG ──────────────────────────────
                // Pilih kategori induk (mis. "Veneer") -> tampil SEMUA barang di
                // kategori itu + semua anaknya (Veneer Basah/Kering/Jadi).
                // Pilih kategori anak -> tampil spesifik anak itu saja.
                SelectFilter::make('id_kategori')
                    ->label('Kategori')
                    ->options(function (): array {
                        $options = [];

                        $parents = Kategori::whereNull('parent_id')
                            ->orderBy('nama_kategori')
                            ->with(['children' => fn ($q) => $q->orderBy('nama_kategori')])
                            ->get();

                        foreach ($parents as $parent) {
                            $options[$parent->id] = $parent->nama_kategori;

                            foreach ($parent->children as $child) {
                                $options[$child->id] = '— '.$child->nama_kategori;
                            }
                        }

                        return $options;
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $selected = $data['value'] ?? null;

                        if (blank($selected)) {
                            return $query;
                        }

                        $kategori = Kategori::find($selected);

                        if (! $kategori) {
                            return $query;
                        }

                        // Kategori induk (parent_id null) -> gabung id-nya sendiri + semua id anak
                        $ids = $kategori->parent_id === null
                            ? $kategori->children()->pluck('id')->push($kategori->id)
                            : collect([$kategori->id]);

                        return $query->whereIn('id_kategori', $ids);
                    }),
            ])
            ->deferFilters(false) // langsung apply begitu dipilih, tidak perlu klik "Apply" lagi
            ->recordActions([
                // ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->searchPlaceholder('Cari barang... contoh: 12m uty, veneer core 1.8, 1404.2')
            ->searchDebounce('400ms')
            ->defaultSort('nama_barang');
    }
}