@php
    $rp = fn ($v) => number_format($v, 0, ',', '.');
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $judulTgl = $start->equalTo($end)
        ? $hari[$start->dayOfWeek].', '.$start->format('d-m-Y')
        : $start->format('d-m-Y').' s/d '.$end->format('d-m-Y');
    $kolom = ['Tgl', 'No. SJ / Nota', 'Status', 'Pelanggan', 'Metode', 'Bank', 'Nama Barang', 'Qty', 'Satuan', 'Harga Jual', 'Subtotal', 'Total Nota'];
    $kanan = [7, 9, 10, 11];
    $lebar = [5.5, 8.5, 6.5, 13, 8.5, 10, 17, 4, 5, 7.5, 7.5, 7];
    $td = 'px-1.5 py-1 border-b border-gray-100 dark:border-gray-800 break-words';
    $pillClass = fn ($s) => $s === 'LUNAS'
        ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'
        : ($s === 'PIUTANG' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-gray-100 text-gray-700');
    $isi = fn ($v) => filled($v) ? $v : '';
@endphp

<div style="display:flex;flex-direction:column;gap:1.25rem;">
    <style>
        /* Warna baris & tampilan responsif Rekap Direksi (tanpa bergantung pada utility Tailwind) */
        .rkd-odd, .rkd-even { color: #111827; }
        .rkd-odd  > td { background-color: #ffffff; }
        .rkd-even > td { background-color: #f9fafb; }
        :is(.dark) .rkd-odd, :is(.dark) .rkd-even { color: #f3f4f6; }
        :is(.dark) .rkd-odd  > td { background-color: transparent; }
        :is(.dark) .rkd-even > td { background-color: rgba(255, 255, 255, 0.04); }
        .rkd-mobile { display: none; }
        .rkd-mobile.rkd-always { display: block; }
        @media (max-width: 767px) {
            .rkd-desktop { display: none; }
            .rkd-mobile { display: block; }
        }
        .rkd-pill { border: 1px solid #d1d5db; color: #6b7280; background: transparent; }
        .rkd-pill-on { border-color: #f59e0b; background: #fffbeb; color: #b45309; }
        :is(.dark) .rkd-pill { border-color: #4b5563; color: #9ca3af; }
        :is(.dark) .rkd-pill-on { border-color: #f59e0b; background: rgba(245, 158, 11, 0.18); color: #fcd34d; }
        tr > td.rkd-gap, tr > th.rkd-gap { background-color: #1f2937 !important; padding: 0 !important; border: 0 !important; }
        :is(.dark) tr > td.rkd-gap, :is(.dark) tr > th.rkd-gap { background-color: #e5e7eb !important; }
        .rkd-item { border-bottom: 1px solid #e5e7eb; padding: 0.6rem 0.25rem; }
        :is(.dark) .rkd-item { border-bottom-color: #374151; }
    </style>

    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rekap Penjualan &middot; {{ $judulTgl }}</h2>
        <span class="text-xs text-gray-500">Nota tervalidasi, tidak termasuk yang dibatalkan</span>
    </div>

    @if (empty($hasil['baris']))
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-8 text-center text-sm text-gray-500">
            Tidak ada penjualan tervalidasi pada rentang ini.
        </div>
    @else
        {{-- Ringkasan: total penjualan, total lunas, lalu per kas/bank --}}
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); align-items: start;">
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total penjualan</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">Rp {{ $rp($hasil['total_penjualan']) }}</div>
                <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">{{ count($hasil['baris']) }} nota</div>
                <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 dark:border-amber-800 dark:bg-amber-900/30">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Piutang</span>
                        <span class="text-base font-bold tabular-nums text-amber-700 dark:text-amber-400">Rp {{ $rp($hasil['total_piutang']) }}</span>
                    </div>
                    <div class="text-[11px] text-amber-700/80 dark:text-amber-300/80">{{ $hasil['jumlah_piutang'] }} nota belum diterima</div>
                </div>
            </div>
            <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-green-700 dark:text-green-400">Total lunas (uang diterima)</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-green-700 dark:text-green-400">Rp {{ $rp($hasil['total_lunas']) }}</div>
                <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">kas + semua bank</div>
            </div>
            @foreach ($hasil['diterima'] as $akun => $nilai)
                <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ $akun }}</div>
                    <div class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">Rp {{ $rp($nilai) }}</div>
                    <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">masuk ke {{ $akun }}</div>
                </div>
            @endforeach
        </div>

        {{-- Daftar nota: desktop --}}
        <div class="rkd-desktop rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <table class="w-full table-fixed border-collapse text-xs leading-tight">
                <colgroup>
                    @foreach ($lebar as $w)<col style="width:{{ $w }}%">@endforeach
                </colgroup>
                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-semibold uppercase">
                    <tr>
                        @foreach ($kolom as $i => $k)
                            <th class="px-1.5 py-2 border-b border-gray-200 dark:border-gray-700 {{ in_array($i, $kanan) ? 'text-right' : 'text-left' }}">{{ $k }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hasil['baris'] as $b)
                        @php
                            $items = $b['items'] ?: [null];
                            $n = count($items);
                            $zebra = $loop->odd ? 'rkd-odd' : 'rkd-even';
                        @endphp
                        @foreach ($items as $i => $it)
                            <tr class="{{ $zebra }} align-top">
                                @if ($i === 0)
                                    <td rowspan="{{ $n }}" class="{{ $td }}">{{ $b['tgl'] ? \Carbon\Carbon::parse($b['tgl'])->format('d-m-y') : '' }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }} font-semibold">{{ $b['nota'] }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}"><span class="inline-block rounded-full px-1.5 py-0.5 text-[10px] font-semibold {{ $pillClass($b['status']) }}">{{ $b['status'] }}</span></td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}">{{ $isi($b['pelanggan']) }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }}">{{ $isi($b['metode']) }}</td>
                                    <td rowspan="{{ $n }}" class="{{ $td }} font-medium">{{ $isi($b['bank']) }}</td>
                                @endif
                                <td class="{{ $td }}">{{ $it['barang'] ?? '' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $it ? $rp($it['qty']) : '' }}</td>
                                <td class="{{ $td }}">{{ $it['satuan'] ?? '' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $it ? $rp($it['harga']) : '' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $it ? $rp($it['subtotal']) : '' }}</td>
                                @if ($i === 0)
                                    <td rowspan="{{ $n }}" class="{{ $td }} text-right tabular-nums font-bold border-l border-gray-100 dark:border-gray-800">{{ $rp($b['total']) }}</td>
                                @endif
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white">
                    <tr>
                        <td colspan="11" class="px-2 py-2 border-t-2 border-gray-300 dark:border-gray-600 text-sm">TOTAL PENJUALAN</td>
                        <td class="px-1.5 py-2 text-right tabular-nums border-t-2 border-gray-300 dark:border-gray-600 text-xs">{{ $rp($hasil['total_penjualan']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Daftar nota: HP (satu kartu per nota) --}}
        <div class="rkd-mobile rounded-xl border border-gray-200 dark:border-gray-700 px-3">
            @foreach ($hasil['baris'] as $b)
                <div class="rkd-item text-gray-900 dark:text-gray-100">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-semibold">{{ $b['nota'] }}</div>
                            <div class="text-[11px] text-gray-500">{{ $b['tgl'] ? \Carbon\Carbon::parse($b['tgl'])->format('d-m-Y') : '' }}</div>
                        </div>
                        <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $pillClass($b['status']) }}">{{ $b['status'] }}</span>
                    </div>
                    <div class="mt-1 text-sm">{{ $isi($b['pelanggan']) }}</div>
                    @if (filled($b['metode']) || filled($b['bank']))
                        <div class="text-xs text-gray-600 dark:text-gray-400">{{ $b['metode'] }} &middot; {{ $b['bank'] }}</div>
                    @endif
                    <div class="mt-1 space-y-0.5">
                        @foreach ($b['items'] as $it)
                            <div class="flex justify-between gap-2 text-xs text-gray-600 dark:text-gray-400">
                                <span class="break-words">{{ $it['barang'] }} &times; {{ $rp($it['qty']) }} {{ $it['satuan'] }}</span>
                                <span class="tabular-nums whitespace-nowrap">{{ $rp($it['subtotal']) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-1 flex justify-between text-sm font-bold"><span>Total nota</span><span class="tabular-nums">Rp {{ $rp($b['total']) }}</span></div>
                </div>
            @endforeach
        </div>
    @endif
</div>
