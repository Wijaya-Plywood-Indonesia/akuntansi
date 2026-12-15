@php
    $rp = fn ($v) => number_format($v, 0, ',', '.');
    $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('d-m-y') : '';
    $tot = $hasil['total'];
    $judul = $mode === 'belum'
        ? 'Belum lunas per '.$akhir->format('d-m-Y')
        : ucfirst($kata).' '.$mulai->format('d-m-Y').' s/d '.$akhir->format('d-m-Y');
    $td = 'px-1.5 py-1.5 border-b border-gray-100 dark:border-gray-800 break-words';
    $strip = fn ($v) => $v > 0.5 || $v < -0.5 ? $rp($v) : '-';
    // Klik sel -> nota (lampiran + isi jurnal) terbuka di tab baru, halaman ini tidak berpindah.
    $notaUrl = fn ($e) => $e && filled($e['nota'] ?? null) ? ($linkNota[mb_strtolower(trim($e['nota']))] ?? '') : '';
    $bisaDetail = (bool) auth()->user()?->hasRole('super_admin');
@endphp

<div x-data="{
        detail: false,
        init() { try { this.detail = {{ $bisaDetail ? 'true' : 'false' }} && localStorage.getItem('rkd_detail_pasangan') === '1'; } catch (e) {} },
        toggle() { this.detail = !this.detail; try { localStorage.setItem('rkd_detail_pasangan', this.detail ? '1' : '0'); } catch (e) {} }
    }" style="display:flex;flex-direction:column;gap:1.25rem;">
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
    <style>
        .rkd-klik { cursor: pointer; }
        .rkd-klik:hover > td { filter: brightness(0.94); }
        .rkd-belum > td { background-color: #fef9c3 !important; }
        :is(.dark) .rkd-belum > td { background-color: rgba(245, 158, 11, 0.16) !important; }
    </style>

    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $judulSheet }} &middot; {{ $judul }}</h2>
        <div class="flex items-center gap-2">
            @if ($bisaDetail)
                <button type="button" x-on:click="toggle()" title="Tampilkan Nama Akun & Nama di sisi pelunasan (untuk cek pasangan)"
                    style="padding:0.3rem 0.8rem;" class="rkd-pill rounded-full text-xs font-medium"
                    :class="detail ? 'rkd-pill-on' : ''" x-text="detail ? 'Detail pasangan: tampil' : 'Detail pasangan'"></button>
            @endif
            @foreach (['periode' => 'Sesuai tanggal', 'belum' => 'Semua belum lunas'] as $m => $label)
                <button type="button" wire:click="setMode('{{ $m }}')"
                    style="padding:0.3rem 0.8rem;" class="rkd-pill {{ $mode === $m ? 'rkd-pill-on' : '' }} rounded-full text-xs font-medium">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); align-items: start;">
        <div class="rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total {{ $kata }}</div>
            <div class="mt-1 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">Rp {{ $rp($tot['piutang']) }}</div>
            <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">{{ $tot['nota'] }} nota</div>
        </div>
        <div class="rounded-xl bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-green-700 dark:text-green-400">Pelunasan</div>
            <div class="mt-1 text-2xl font-bold tabular-nums text-green-700 dark:text-green-400">Rp {{ $rp($tot['pelunasan']) }}</div>
            <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">{{ $mode === 'belum' ? 'sampai '.$akhir->format('d-m-Y') : 'dari nota pada rentang ini' }}</div>
        </div>
        <div class="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Sisa {{ $kata }}</div>
            <div class="mt-1 text-2xl font-bold tabular-nums text-amber-700 dark:text-amber-400">Rp {{ $rp($tot['sisa']) }}</div>
            <div class="mt-2 text-xs text-gray-600 dark:text-gray-400">{{ $tot['nota_belum'] }} nota belum lunas</div>
        </div>
    </div>

    @if (empty($hasil['grup']))
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-8 text-center text-sm text-gray-500">
            Tidak ada {{ $kata }} pada pilihan ini.
        </div>
    @else
        {{-- Desktop: kiri = piutang, kanan = pelunasan, paling kanan = sisa --}}
        <div class="rkd-desktop rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <table class="w-full table-fixed border-collapse text-xs leading-tight">
                <colgroup>
                    <col style="width:9%"><col style="width:4.5%"><col style="width:3%"><col style="width:7.5%"><col style="width:12.5%"><col style="width:6%"><col style="width:7.5%">
                    <col style="width:1%"><col x-show="detail" style="width:9%"><col style="width:4.5%"><col style="width:3%"><col x-show="detail" style="width:10%"><col style="width:7.5%"><col style="width:7.5%"><col style="width:7.5%">
                </colgroup>
                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-semibold uppercase">
                    <tr>
                        <th colspan="7" class="px-2 py-1.5 text-center border-b border-gray-200 dark:border-gray-700">{{ ucfirst($kata) }}</th>
                        <th rowspan="2" class="rkd-gap"></th>
                        <th :colspan="detail ? 7 : 5" class="px-2 py-1.5 text-center border-b border-gray-200 dark:border-gray-700 text-green-700 dark:text-green-400">Pelunasan</th>
                    </tr>
                    <tr class="text-[11px]">
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Nama Akun</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Tgl</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">No</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">No. SJ</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Nama</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Keterangan</th>
                        <th class="px-1.5 py-1.5 text-right border-b border-gray-200 dark:border-gray-700">Total</th>
                        <th x-show="detail" class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Nama Akun</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Tgl</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">No</th>
                        <th x-show="detail" class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Nama</th>
                        <th class="px-1.5 py-1.5 text-left border-b border-gray-200 dark:border-gray-700">Keterangan</th>
                        <th class="px-1.5 py-1.5 text-right border-b border-gray-200 dark:border-gray-700 text-green-700 dark:text-green-400">Pelunasan</th>
                        <th class="px-1.5 py-1.5 text-right border-b border-gray-200 dark:border-gray-700">Sisa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hasil['grup'] as $g)
                        @php $kelas = $g['belum'] ? 'rkd-belum' : ($loop->odd ? 'rkd-odd' : 'rkd-even'); @endphp
                        @foreach ($g['rows'] as $r)
                            @php $d = $r['debit']; $k = $r['kredit']; @endphp
                            @php $kelasBaris = ($perBaris ?? false) ? (abs($r['sisa']) >= 1 ? 'rkd-belum' : ($loop->parent->odd ? 'rkd-odd' : 'rkd-even')) : $kelas; @endphp
                            <tr class="{{ $kelasBaris }} align-top {{ ($notaUrl($d) || $notaUrl($k)) ? 'rkd-klik' : '' }}" data-kiri="{{ $notaUrl($d) }}" data-kanan="{{ $notaUrl($k) }}" @if ($notaUrl($d) || $notaUrl($k)) title="Klik baris untuk lihat detail nota (tab baru)" @endif
                                onclick="var t=event.target.closest('td');if(!t)return;var kiri=t.compareDocumentPosition(this.querySelector('.rkd-gap'))&4;var u=kiri?this.dataset.kiri:this.dataset.kanan;u=u||this.dataset.kiri||this.dataset.kanan;if(u)window.open(u,'_blank');">
                                <td class="{{ $td }}">{{ $d['akun'] ?? '' }}</td>
                                <td class="{{ $td }}">{{ $d ? $tgl($d['tgl']) : '' }}</td>
                                <td class="{{ $td }}">{{ $d['no'] ?? '' }}</td>
                                <td class="{{ $td }} font-semibold">{{ $d['nota'] ?? '' }}</td>
                                <td class="{{ $td }}">{{ $d['nama'] ?? '' }}</td>
                                <td class="{{ $td }} text-gray-600 dark:text-gray-400">{{ $d['ket'] ?? '' }}</td>
                                <td class="{{ $td }} text-right tabular-nums">{{ $d ? $rp($d['nilai']) : '' }}</td>
                                <td class="rkd-gap"></td>
                                <td x-show="detail" class="{{ $td }}">{{ $k['akun'] ?? '' }}</td>
                                <td class="{{ $td }}">{{ $k ? $tgl($k['tgl']) : '' }}</td>
                                <td class="{{ $td }}">{{ $k['no'] ?? '' }}</td>
                                <td x-show="detail" class="{{ $td }}">{{ $k['nama'] ?? '' }}</td>
                                <td class="{{ $td }} text-gray-600 dark:text-gray-400">{{ $k['ket'] ?? '' }}</td>
                                <td class="{{ $td }} text-right tabular-nums text-green-700 dark:text-green-400">{{ $k ? $rp($k['nilai']) : '' }}</td>
                                <td class="{{ $td }} text-right tabular-nums font-bold {{ abs($r['sisa']) >= 1 ? 'text-amber-700 dark:text-amber-300' : '' }}">{{ $strip($r['sisa']) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white">
                    <tr>
                        <td colspan="6" class="px-2 py-2 border-t-2 border-gray-300 dark:border-gray-600 text-sm">TOTAL</td>
                        <td class="px-1.5 py-2 text-right tabular-nums border-t-2 border-gray-300 dark:border-gray-600">{{ $rp($tot['piutang']) }}</td>
                        <td class="rkd-gap"></td>
                        <td :colspan="detail ? 5 : 3" class="border-t-2 border-gray-300 dark:border-gray-600"></td>
                        <td class="px-1.5 py-2 text-right tabular-nums border-t-2 border-gray-300 dark:border-gray-600">{{ $rp($tot['pelunasan']) }}</td>
                        <td class="px-1.5 py-2 text-right tabular-nums border-t-2 border-gray-300 dark:border-gray-600">{{ $strip($tot['sisa']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- HP: satu kartu per nota --}}
        <div class="rkd-mobile rounded-xl border border-gray-200 dark:border-gray-700 px-3">
            @foreach ($hasil['grup'] as $g)
                <div class="rkd-item text-gray-900 dark:text-gray-100" style="{{ $g['belum'] ? 'background-color: rgba(250, 204, 21, 0.15);' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-sm font-semibold">{{ $g['nota'] }}</div>
                            <div class="text-xs">{{ $g['nama'] }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[11px] text-gray-500">Sisa</div>
                            <div class="text-sm font-bold tabular-nums {{ $g['belum'] ? 'text-amber-700 dark:text-amber-300' : '' }}">{{ $strip($g['sisa']) }}</div>
                        </div>
                    </div>
                    <div class="mt-1 space-y-0.5 text-xs">
                        @foreach ($g['rows'] as $r)
                            @if ($r['debit'])
                                <div class="flex justify-between gap-2"><span class="text-gray-600 dark:text-gray-400">{{ ucfirst($kata) }} {{ $tgl($r['debit']['tgl']) }}</span><span class="tabular-nums">{{ $rp($r['debit']['nilai']) }}</span></div>
                            @endif
                            @if ($r['kredit'])
                                <div class="flex justify-between gap-2"><span class="text-gray-600 dark:text-gray-400">Lunas {{ $tgl($r['kredit']['tgl']) }} {{ $r['kredit']['ket'] ?? '' }}</span><span class="tabular-nums text-green-700 dark:text-green-400">{{ $rp($r['kredit']['nilai']) }}</span></div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
