@php
    $rp = fn ($v) => number_format($v, 0, ',', '.');
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$tgl->dayOfWeek];
    $warnaStatus = [
        'LUNAS' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        'PIUTANG' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    ];
@endphp

<div class="space-y-5">
    <style>
    /* Warna baris tabel Rekap Direksi (terang & gelap), tanpa bergantung pada utility Tailwind */
    .rkd-odd, .rkd-even { color: #111827; }
    .rkd-odd  > td { background-color: #ffffff; }
    .rkd-even > td { background-color: #f9fafb; }
    :is(.dark) .rkd-odd, :is(.dark) .rkd-even { color: #f3f4f6; }
    :is(.dark) .rkd-odd  > td { background-color: transparent; }
    :is(.dark) .rkd-even > td { background-color: rgba(255, 255, 255, 0.04); }
</style>
    <div class="flex items-baseline justify-between gap-3">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
            Rekap Penjualan &middot; {{ $hari }}, {{ $tgl->format('d-m-Y') }}
        </h2>
        <span class="text-xs text-gray-500">Nota tervalidasi, tidak termasuk yang dibatalkan</span>
    </div>

    @if (empty($hasil['baris']))
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-8 text-center text-sm text-gray-500">
            Tidak ada penjualan tervalidasi pada tanggal ini.
        </div>
    @else
        {{-- Ringkasan --}}
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-green-700 dark:text-green-400">Uang diterima</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-green-700 dark:text-green-400">Rp {{ $rp($hasil['total_diterima']) }}</div>
                <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">dari nota LUNAS</div>
            </div>
            @foreach ($hasil['diterima'] as $akun => $nilai)
                <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ $akun }}</div>
                    <div class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">Rp {{ $rp($nilai) }}</div>
                    <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">masuk ke {{ $akun }}</div>
                </div>
            @endforeach
            <div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Piutang (belum diterima)</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-amber-700 dark:text-amber-400">Rp {{ $rp($hasil['total_piutang']) }}</div>
                <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">nota berstatus PIUTANG</div>
            </div>
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total penjualan</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">Rp {{ $rp($hasil['total_penjualan']) }}</div>
                <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">{{ count($hasil['baris']) }} nota</div>
            </div>
        </div>

        {{-- Daftar nota: satu baris per barang, Total Nota digabung per nota (seperti ekspor penjualan) --}}
        @php
            $kolom = ['No. SJ / Nota', 'Status', 'Pelanggan', 'Alamat', 'Metode', 'Bank', 'No. Rekening', 'Nama Barang', 'Qty', 'Satuan', 'Harga Jual', 'Subtotal', 'Total Nota'];
            $td = 'px-1.5 py-1 border-b border-gray-100 dark:border-gray-800 break-words';
        @endphp
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <table class="w-full table-fixed border-collapse text-xs leading-tight">
                <colgroup>
                    <col style="width:8%"><col style="width:5.5%"><col style="width:10%"><col style="width:15.5%"><col style="width:6%"><col style="width:7.5%"><col style="width:7.5%"><col style="width:12%"><col style="width:3.5%"><col style="width:4%"><col style="width:6%"><col style="width:7%"><col style="width:7.5%">
                </colgroup>
                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-semibold uppercase">
                    <tr>
                        @foreach ($kolom as $i => $k)
                            <th class="px-1.5 py-2 border-b border-gray-200 dark:border-gray-700 {{ in_array($i, [8, 10, 11, 12]) ? 'text-right' : 'text-left' }}">{{ $k }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="text-gray-900 dark:text-gray-100">
                    @foreach ($hasil['baris'] as $b)
                        @php
                            $items = $b['items'] ?: [null];
                            $n = count($items);
                            $zebra = $loop->odd ? 'rkd-odd' : 'rkd-even';
                            $pill = $b['status'] === 'LUNAS' ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : ($b['status'] === 'PIUTANG' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-gray-100 text-gray-700');
                            $isi = fn ($v) => filled($v) ? $v : '-';
                        @endphp
                        @foreach ($items as $i => $it)
                            <tr class="{{ $zebra }} align-top">
                                @if ($i === 0)
                                    <td rowspan="{{ $n }}" class="{{ $td }} font-semibold border-r border-gray-100 dark:border-gray-800">{{ $b['nota'] }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}"><span class="inline-block rounded-full px-1.5 py-0.5 text-[10px] font-semibold {{ $pill }}">{{ $b['status'] }}</span></td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}">{{ $isi($b['pelanggan']) }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }} text-gray-600 dark:text-gray-400">{{ $isi($b['alamat']) }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}">{{ $isi($b['metode']) }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }} font-medium">{{ $isi($b['akun']) }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}">{{ $isi($b['rekening']) }}</td>
                                @endif
                                <td class="{{ $td }}">{{ $it['barang'] ?? '-' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $it ? $rp($it['qty']) : '-' }}</td>
                                <td class="{{ $td }}">{{ $it['satuan'] ?? '-' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $it ? $rp($it['harga']) : '-' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $it ? $rp($it['subtotal']) : '-' }}</td>
                                @if ($i === 0)
                                    <td rowspan="{{ $n }}" class="{{ $td }} text-right tabular-nums font-bold border-l border-gray-100 dark:border-gray-800">{{ $rp($b['total']) }}</td>
                                @endif
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white">
                    <tr>
                        <td colspan="12" class="px-2 py-2 border-t-2 border-gray-300 dark:border-gray-600 text-sm">TOTAL PENJUALAN</td>
                        <td class="px-1.5 py-2 text-right tabular-nums border-t-2 border-gray-300 dark:border-gray-600 text-xs">{{ $rp($hasil['total_penjualan']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
