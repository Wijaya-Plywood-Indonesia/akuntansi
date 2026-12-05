@php
    $rp = fn ($v) => number_format($v, 0, ',', '.');
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$tgl->dayOfWeek];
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
            Rekap Kas &middot; {{ $hari }}, {{ $tgl->format('d-m-Y') }}
        </h2>
        <span class="text-xs text-gray-500">Uang masuk &amp; keluar hari ini, bukan saldo</span>
    </div>

    @if (empty($hasil['akun']))
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-8 text-center text-sm text-gray-500">
            Tidak ada transaksi kas/bank pada tanggal ini.
        </div>
    @else
        {{-- Ringkasan: angka besar = BERSIH (masuk dikurangi keluar) --}}
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            @php $bersihTotal = $hasil['total_masuk'] - $hasil['total_keluar']; @endphp
            <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-green-700 dark:text-green-400">Total bersih</div>
                <div class="mt-1 text-2xl font-bold tabular-nums {{ $bersihTotal < 0 ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">Rp {{ $rp($bersihTotal) }}</div>
                <div class="mt-2 flex justify-between text-xs text-gray-600 dark:text-gray-400"><span>Masuk</span><span class="tabular-nums">Rp {{ $rp($hasil['total_masuk']) }}</span></div>
                <div class="mt-0.5 flex justify-between text-xs text-gray-600 dark:text-gray-400"><span>Keluar</span><span class="tabular-nums">Rp {{ $rp($hasil['total_keluar']) }}</span></div>
            </div>
            @foreach ($hasil['akun'] as $a)
                @php $bersih = $a['masuk'] - $a['keluar']; @endphp
                <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ $a['nama'] }}</div>
                    <div class="mt-1 text-2xl font-bold tabular-nums {{ $bersih < 0 ? 'text-red-700 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">Rp {{ $rp($bersih) }}</div>
                    <div class="mt-2 flex justify-between text-xs text-gray-600 dark:text-gray-400"><span>Masuk</span><span class="tabular-nums">Rp {{ $rp($a['masuk']) }}</span></div>
                    <div class="mt-0.5 flex justify-between text-xs text-gray-600 dark:text-gray-400"><span>Keluar</span><span class="tabular-nums">Rp {{ $rp($a['keluar']) }}</span></div>
                </div>
            @endforeach
        </div>

        {{-- Rincian transaksi --}}
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <table class="w-full table-fixed text-sm border-collapse">
                <colgroup>
                    <col>
                    @foreach ($hasil['akun'] as $a)
                        <col style="width: 7.5rem;">
                        <col style="width: 7.5rem;">
                    @endforeach
                </colgroup>
                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200">
                    <tr>
                        <th rowspan="2" class="px-4 py-2 text-left align-middle text-xs font-semibold uppercase tracking-wide border-b border-gray-200 dark:border-gray-700">Keterangan</th>
                        @foreach ($hasil['akun'] as $a)
                            <th colspan="2" class="px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide border-b border-l border-gray-200 dark:border-gray-700">{{ $a['nama'] }}</th>
                        @endforeach
                    </tr>
                    <tr class="text-[11px] uppercase">
                        @foreach ($hasil['akun'] as $a)
                            <th class="px-3 py-1.5 text-right font-semibold border-b border-l border-gray-200 dark:border-gray-700 text-green-700 dark:text-green-400">Masuk</th>
                            <th class="px-3 py-1.5 text-right font-semibold border-b border-gray-200 dark:border-gray-700 text-red-700 dark:text-red-400">Keluar</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="text-gray-900 dark:text-gray-100">
                    @foreach ($hasil['rows'] as $r)
                        <tr class="{{ $loop->odd ? 'rkd-odd' : 'rkd-even' }} border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2 break-words leading-snug">{{ $r['ket'] }}</td>
                            @foreach ($hasil['akun'] as $k => $a)
                                @php $c = $r['kolom'][$k] ?? null; @endphp
                                <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap border-l border-gray-100 dark:border-gray-800 font-medium text-green-700 dark:text-green-400">{{ $c && $c['masuk'] ? $rp($c['masuk']) : '' }}</td>
                                <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap font-medium text-red-700 dark:text-red-400">{{ $c && $c['keluar'] ? $rp($c['keluar']) : '' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white">
                    <tr>
                        <td class="px-4 py-2.5 border-t-2 border-gray-300 dark:border-gray-600">TOTAL</td>
                        @foreach ($hasil['akun'] as $a)
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap border-t-2 border-l border-gray-300 dark:border-gray-600">{{ $a['masuk'] ? $rp($a['masuk']) : '-' }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap border-t-2 border-gray-300 dark:border-gray-600">{{ $a['keluar'] ? $rp($a['keluar']) : '-' }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($hasil['mutasi_internal'] > 0)
            <p class="text-xs text-gray-500">
                Tidak termasuk perpindahan antar kas/bank (tarik tunai, setor): Rp {{ $rp($hasil['mutasi_internal']) }}.
            </p>
        @endif
    @endif
</div>
