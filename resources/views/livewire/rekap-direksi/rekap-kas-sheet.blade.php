@php
    $rp = fn ($v) => number_format($v, 0, ',', '.');
    $tglId = fn ($t) => \Carbon\Carbon::parse($t)->format('d-m-Y');
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $judulTgl = $start->equalTo($end)
        ? $hari[$start->dayOfWeek].', '.$start->format('d-m-Y')
        : $start->format('d-m-Y').' s/d '.$end->format('d-m-Y');
    $akunTampil = $hasil['akun'];
    $t = $hasil['total'];
    $nA = count($akunTampil);
    $pasang = true;       // selalu kolom Masuk & Keluar terpisah per kas/bank
    $tabel = true;
    // Lebar kolom dalam persen supaya berapa pun kas/bank yang dipilih tetap muat tanpa geser
    // persen lebar per kolom angka (2 kolom per kas/bank) supaya selalu muat tanpa geser
    $angkaW = $nA > 0 ? min(9, floor(72 / ($nA * 2) * 10) / 10) : 9;
    $ketW = 100 - 5 - ($nA * 2 * $angkaW);
    $fs = $nA > 5 ? 'text-[11px]' : ($nA > 3 ? 'text-xs' : 'text-sm');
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
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Rekap Kas &middot; {{ $judulTgl }}</h2>
        <span class="text-xs text-gray-500">Angka besar = sisa kas pada akhir rentang</span>
    </div>

    {{-- Pilihan kas/bank (default: yang ada transaksi pada rentang) --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:0.5rem;">
        @foreach ($hasil['daftar'] as $kode => $nama)
            @php $on = in_array($kode, $hasil['terpilih'], true); @endphp
            <button type="button" wire:click="toggleAkun('{{ $kode }}')"
                style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.3rem 0.8rem;" class="rkd-pill {{ $on ? 'rkd-pill-on' : '' }} rounded-full text-xs font-medium">
                <span>{{ $on ? '✓' : '+' }}</span>{{ $nama }}
            </button>
        @endforeach
        @if ($manual)
            <button type="button" wire:click="resetAkun" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400">Otomatis</button>
        @endif
    </div>

    @if (empty($akunTampil))
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-8 text-center text-sm text-gray-500">
            Tidak ada transaksi kas/bank pada rentang ini. Pilih kas/bank di atas untuk melihat saldonya.
        </div>
    @else
        {{-- Ringkasan: angka besar = sisa kas --}}
        <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); align-items: start;">
            @php
                $kartu = collect($akunTampil)->sortBy(fn ($x) => preg_match('/kas\s*utama/i', (string) $x['nama']) ? 0 : 1)->values();
            @endphp
            @foreach ($kartu as $a)
                @php $utama = (bool) preg_match('/kas\s*utama/i', (string) $a['nama']); @endphp
                <div class="rounded-xl {{ $utama ? 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800' : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700' }} p-4">
                    <div class="text-[11px] font-semibold uppercase tracking-wide {{ $utama ? 'text-green-700 dark:text-green-400' : 'text-gray-500' }}">{{ $a['nama'] }}</div>
                    <div class="mt-1 text-xl font-bold tabular-nums {{ $a['sisa'] < 0 ? 'text-red-700 dark:text-red-400' : ($utama ? 'text-green-700 dark:text-green-400' : 'text-gray-900 dark:text-white') }}">Rp {{ $rp($a['sisa']) }}</div>
                    <div class="mt-2 space-y-0.5 text-xs text-gray-600 dark:text-gray-400">
                        <div class="flex justify-between"><span>Saldo awal</span><span class="tabular-nums">Rp {{ $rp($a['awal']) }}</span></div>
                        <div class="flex justify-between"><span>Masuk</span><span class="tabular-nums">Rp {{ $rp($a['masuk']) }}</span></div>
                        <div class="flex justify-between"><span>Keluar</span><span class="tabular-nums">Rp {{ $rp($a['keluar']) }}</span></div>
                        @if (abs($a['pindah']) > 0.5)
                            <div class="flex justify-between"><span>Pindah kas/bank</span><span class="tabular-nums">{{ $a['pindah'] > 0 ? '+' : '-' }}Rp {{ $rp(abs($a['pindah'])) }}</span></div>
                        @endif
                    </div>
                </div>
            @endforeach
            <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total sisa kas</div>
                <div class="mt-1 text-xl font-bold tabular-nums {{ $t['sisa'] < 0 ? 'text-red-700 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">Rp {{ $rp($t['sisa']) }}</div>
                <div class="mt-2 space-y-0.5 text-xs text-gray-600 dark:text-gray-400">
                    <div class="flex justify-between"><span>Saldo awal</span><span class="tabular-nums">Rp {{ $rp($t['awal']) }}</span></div>
                    <div class="flex justify-between"><span>Masuk</span><span class="tabular-nums">Rp {{ $rp($t['masuk']) }}</span></div>
                    <div class="flex justify-between"><span>Keluar</span><span class="tabular-nums">Rp {{ $rp($t['keluar']) }}</span></div>
                </div>
            </div>
        </div>

        @if (abs($t['pindah']) > 0.5)
            <p class="text-xs text-gray-500">Selisih total karena perpindahan antar kas/bank dihitung terpisah.</p>
        @endif

        {{-- Rincian transaksi: desktop (kolom kas/bank berjajar) --}}
        @if ($tabel)
        <div class="rkd-desktop rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <table class="w-full table-fixed {{ $fs }} border-collapse">
                <colgroup>
                    @if ($pasang)
                        <col style="width: 5%">
                        <col style="width: {{ $ketW }}%">
                        @foreach ($akunTampil as $a)<col style="width: {{ $angkaW }}%"><col style="width: {{ $angkaW }}%">@endforeach
                    @else
                        <col style="width: 5%">
                        <col style="width: {{ $ketW }}%">
                        @foreach ($akunTampil as $a)<col style="width: {{ $akunW }}%">@endforeach
                    @endif
                </colgroup>
                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200">
                    <tr>
                        <th @if ($pasang) rowspan="2" @endif class="px-3 py-2 text-left align-middle text-xs font-semibold uppercase tracking-wide border-b border-gray-200 dark:border-gray-700">Tgl</th>
                        <th @if ($pasang) rowspan="2" @endif class="px-3 py-2 text-left align-middle text-xs font-semibold uppercase tracking-wide border-b border-gray-200 dark:border-gray-700">Keterangan</th>
                        @foreach ($akunTampil as $a)
                            <th @if ($pasang) colspan="2" @endif class="px-1 py-2 text-center text-[11px] font-semibold uppercase tracking-wide border-b border-l border-gray-200 dark:border-gray-700">{{ $a['nama'] }}</th>
                        @endforeach
                    </tr>
                    @if ($pasang)
                        <tr class="text-[11px] uppercase">
                            @foreach ($akunTampil as $a)
                                <th class="px-1.5 py-1.5 text-right font-semibold border-b border-l border-gray-200 dark:border-gray-700 text-green-700 dark:text-green-400">Masuk</th>
                                <th class="px-1.5 py-1.5 text-right font-semibold border-b border-gray-200 dark:border-gray-700 text-red-700 dark:text-red-400">Keluar</th>
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @forelse ($hasil['rows'] as $r)
                        @php $pindah = ! empty($r['pindah']); @endphp
                        <tr class="{{ $loop->odd ? 'rkd-odd' : 'rkd-even' }}" @if ($pindah) style="font-style:italic;" @endif>
                            <td class="px-3 py-2 text-xs whitespace-nowrap border-b border-gray-100 dark:border-gray-800">{{ \Carbon\Carbon::parse($r['tgl'])->format('d-m-y') }}</td>
                            <td class="px-3 py-2 break-words leading-snug border-b border-gray-100 dark:border-gray-800">{{ $r['ket'] }}@if ($pindah) <span class="text-[10px] not-italic font-semibold text-gray-500">(tidak dihitung masuk/keluar)</span>@endif</td>
                            @foreach ($akunTampil as $k => $a)
                                @php $c = $r['kolom'][$k] ?? null; @endphp
                                @if ($pasang)
                                    <td class="px-1.5 py-2 text-right tabular-nums whitespace-nowrap border-b border-l border-gray-100 dark:border-gray-800 font-medium {{ $pindah ? 'text-gray-500 dark:text-gray-400' : 'text-green-700 dark:text-green-400' }}">{{ $c && $c['masuk'] ? $rp($c['masuk']) : '' }}</td>
                                    <td class="px-1.5 py-2 text-right tabular-nums whitespace-nowrap border-b border-gray-100 dark:border-gray-800 font-medium {{ $pindah ? 'text-gray-500 dark:text-gray-400' : 'text-red-700 dark:text-red-400' }}">{{ $c && $c['keluar'] ? $rp($c['keluar']) : '' }}</td>
                                @else
                                    <td class="px-2 py-2 text-right tabular-nums whitespace-nowrap border-b border-l border-gray-100 dark:border-gray-800 font-medium">
                                        @if ($c && $c['masuk'])<div class="text-green-700 dark:text-green-400">{{ $rp($c['masuk']) }}</div>@endif
                                        @if ($c && $c['keluar'])<div class="text-red-700 dark:text-red-400">-{{ $rp($c['keluar']) }}</div>@endif
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ 2 + ($pasang ? $nA * 2 : $nA) }}" class="px-3 py-6 text-center text-gray-500">Tidak ada transaksi pada kas/bank terpilih.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white">
                    <tr>
                        <td colspan="2" class="px-3 py-2.5 border-t-2 border-gray-300 dark:border-gray-600">TOTAL</td>
                        @foreach ($akunTampil as $a)
                            @if ($pasang)
                                <td class="px-1.5 py-2.5 text-right tabular-nums whitespace-nowrap border-t-2 border-l border-gray-300 dark:border-gray-600">{{ $a['masuk'] ? $rp($a['masuk']) : '-' }}</td>
                                <td class="px-1.5 py-2.5 text-right tabular-nums whitespace-nowrap border-t-2 border-gray-300 dark:border-gray-600">{{ $a['keluar'] ? $rp($a['keluar']) : '-' }}</td>
                            @else
                                <td class="px-2 py-2.5 text-right tabular-nums whitespace-nowrap border-t-2 border-l border-gray-300 dark:border-gray-600">
                                    <div class="text-green-700 dark:text-green-400">{{ $a['masuk'] ? $rp($a['masuk']) : '-' }}</div>
                                    <div class="text-red-700 dark:text-red-400">{{ $a['keluar'] ? '-'.$rp($a['keluar']) : '-' }}</div>
                                </td>
                            @endif
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif

        {{-- Rincian transaksi: HP (satu kartu per transaksi) --}}
        <div class="rkd-mobile {{ $tabel ? '' : 'rkd-always' }} rounded-xl border border-gray-200 dark:border-gray-700 px-3">
            @forelse ($hasil['rows'] as $r)
                <div class="rkd-item">
                    <div class="text-[11px] text-gray-500">{{ $tglId($r['tgl']) }}</div>
                    <div class="text-sm leading-snug text-gray-900 dark:text-gray-100 break-words">{{ $r['ket'] }}@if (! empty($r['pindah'])) <span class="text-[10px] font-semibold text-gray-500">(tidak dihitung masuk/keluar)</span>@endif</div>
                    <div class="mt-1 space-y-0.5">
                        @foreach ($r['kolom'] as $k => $c)
                            @if ($c['masuk'])
                                <div class="flex justify-between text-xs"><span class="text-gray-600 dark:text-gray-400">{{ $akunTampil[$k]['nama'] }} &middot; masuk</span><span class="tabular-nums font-semibold text-green-700 dark:text-green-400">{{ $rp($c['masuk']) }}</span></div>
                            @endif
                            @if ($c['keluar'])
                                <div class="flex justify-between text-xs"><span class="text-gray-600 dark:text-gray-400">{{ $akunTampil[$k]['nama'] }} &middot; keluar</span><span class="tabular-nums font-semibold text-red-700 dark:text-red-400">{{ $rp($c['keluar']) }}</span></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-sm text-gray-500">Tidak ada transaksi pada kas/bank terpilih.</div>
            @endforelse
        </div>
    @endif
</div>
