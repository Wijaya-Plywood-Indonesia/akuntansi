<x-filament::page>
    <style>
        .sm-wrap { border: 1px solid rgba(128,128,128,.28); border-radius: .75rem; overflow: hidden; background: #fff; }
        .dark .sm-wrap { background: #111827; border-color: rgba(255,255,255,.12); }
        .sm-scroll { max-height: 72vh; overflow-y: auto; overflow-x: hidden; }
        .sm-table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: .8rem; }
        .sm-table th { position: sticky; top: 0; z-index: 2; background: #f3f4f6; color: #374151; text-align: left; padding: .55rem .75rem; font-size: .68rem; text-transform: uppercase; letter-spacing: .04em; border-bottom: 1px solid rgba(128,128,128,.3); cursor: pointer; user-select: none; white-space: nowrap; }
        .dark .sm-table th { background: #1f2937; color: #e5e7eb; }
        .sm-table td { padding: .5rem .75rem; border-bottom: 1px solid rgba(128,128,128,.14); vertical-align: middle; }
        .sm-table tbody tr:nth-child(even) td { background: rgba(128,128,128,.06); }
        .sm-table tbody tr:hover td { background: rgba(99,102,241,.10); }
        .sm-num { text-align: right; font-variant-numeric: tabular-nums; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; white-space: nowrap; }
        .sm-nama { font-weight: 600; overflow-wrap: anywhere; }
        .sm-muted { color: #6b7280; }
        .dark .sm-muted { color: #9ca3af; }
        .sm-ok { color: #059669; } .dark .sm-ok { color: #34d399; }
        .sm-no { color: #e11d48; } .dark .sm-no { color: #fb7185; }
        .sm-m3 { color: #d97706; } .dark .sm-m3 { color: #fbbf24; }
        .sm-input, .sm-select { border: 1px solid rgba(128,128,128,.4); border-radius: .6rem; padding: .55rem .8rem; font-size: .9rem; background: #fff; color: #111827; outline: none; }
        .dark .sm-input, .dark .sm-select { background: #0b1220; color: #f3f4f6; border-color: rgba(255,255,255,.2); }
        .sm-input:focus, .sm-select:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.2); }
        .sm-tab { padding: .4rem .8rem; border-radius: .5rem; font-size: .78rem; font-weight: 600; border: 1px solid rgba(128,128,128,.3); background: transparent; color: inherit; cursor: pointer; }
        .sm-tab-on { background: #4f46e5; color: #fff; border-color: #4f46e5; }
        .sm-btn { padding: .5rem 1rem; border-radius: .6rem; font-size: .8rem; font-weight: 600; border: 1px solid rgba(128,128,128,.4); background: transparent; color: inherit; cursor: pointer; }
        @media (max-width: 768px) {
            .sm-hide-sm { display: none; }
            .sm-table td, .sm-table th { padding: .45rem .5rem; }
        }
    </style>

    <div class="space-y-3"
        x-data="{
            search: '',
            status: 'available',
            kategori: 'all',
            sortBy: 'nama',
            sortDir: 1,
            limit: 100,
            items: @js($barangs->map(fn($barang) => [
                'id' => $barang->id,
                'nama' => $barang->nama_barang,
                'satuan' => $barang->satuan?->nama_satuan ?? 'pcs',
                'akun' => $barang->subAnakAkun?->kode_sub_anak_akun ?? '',
                'kategori' => $barang->kategori?->nama_kategori ?? 'Tanpa Kategori',
                'qty' => (float) ($stok[$barang->id]->stok ?? 0.0),
                'm3' => (float) ($stok[$barang->id]->m3 ?? 0.0),
            ])->values()),
            kategoriList: @js($kategoris->push('Tanpa Kategori')->unique()->sort()->values()),
            norm(t) {
                return String(t || '').toLowerCase().replace(/[×*]/g, 'x').replace(/,/g, '.').replace(/[^a-z0-9.]+/g, ' ').trim();
            },
            init() {
                this.items.forEach(i => {
                    i.h = this.norm(i.nama + ' ' + i.akun + ' ' + i.kategori);
                    i.hc = i.h.replace(/[ .]/g, '');
                });
                this.$nextTick(() => this.$refs.cari && this.$refs.cari.focus());
                this.$watch('search', () => this.limit = 100);
                this.$watch('status', () => this.limit = 100);
                this.$watch('kategori', () => this.limit = 100);
            },
            get hasil() {
                const tokens = this.norm(this.search).split(' ').filter(Boolean);
                let r = this.items.filter(i => {
                    if (this.status === 'available' && !(i.qty > 0 || i.m3 > 0)) return false;
                    if (this.status === 'empty' && (i.qty > 0 || i.m3 > 0)) return false;
                    if (this.kategori !== 'all' && i.kategori !== this.kategori) return false;
                    // Kata 1 huruf (mis. s pada core s) harus cocok sebagai kata utuh,
                    // bukan huruf di dalam kata lain (Basah mengandung s).
                    return tokens.every(t => t.length === 1
                        ? (' ' + i.h + ' ').includes(' ' + t + ' ')
                        : (i.h.includes(t) || i.hc.includes(t.replace(/[ .]/g, ''))));
                });
                const k = this.sortBy, d = this.sortDir;
                r = r.slice().sort((a, b) => {
                    const x = a[k], y = b[k];
                    if (typeof x === 'number') return (x - y) * d;
                    return String(x).localeCompare(String(y), 'id', { numeric: true }) * d;
                });
                return r;
            },
            get tampil() { return this.hasil.slice(0, this.limit); },
            urut(k) {
                if (this.sortBy === k) { this.sortDir = -this.sortDir; } else { this.sortBy = k; this.sortDir = (k === 'qty' || k === 'm3') ? -1 : 1; }
            },
            panah(k) { return this.sortBy === k ? (this.sortDir === 1 ? ' ▲' : ' ▼') : ''; },
            cnt(s) {
                return this.items.filter(i => s === 'all' ? true : (s === 'available' ? (i.qty > 0 || i.m3 > 0) : !(i.qty > 0 || i.m3 > 0))).length;
            },
            fmt(v) { return Number(v).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 }); },
            reset() { this.search = ''; this.kategori = 'all'; this.status = 'available'; this.$refs.cari.focus(); }
        }">

        {{-- Pencarian + filter --}}
        <div class="flex flex-wrap items-center gap-2">
            <input x-ref="cari" type="search" x-model.debounce.150ms="search" class="sm-input" style="flex:1 1 280px; min-width:0;"
                placeholder="Cari barang... contoh: 12m uty, veneer core 1.8, 1404.2" autocomplete="off">
            <select x-model="kategori" class="sm-select">
                <option value="all">Semua kategori</option>
                <template x-for="k in kategoriList" :key="k"><option :value="k" x-text="k"></option></template>
            </select>
            <button type="button" class="sm-btn" @click="reset()">Reset</button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap gap-1.5">
                <button type="button" class="sm-tab" :class="status === 'available' ? 'sm-tab-on' : ''" @click="status = 'available'">Tersedia <span x-text="'(' + cnt('available') + ')'"></span></button>
                <button type="button" class="sm-tab" :class="status === 'empty' ? 'sm-tab-on' : ''" @click="status = 'empty'">Habis <span x-text="'(' + cnt('empty') + ')'"></span></button>
                <button type="button" class="sm-tab" :class="status === 'all' ? 'sm-tab-on' : ''" @click="status = 'all'">Semua <span x-text="'(' + cnt('all') + ')'"></span></button>
            </div>
            <div class="text-xs sm-muted">
                <span x-text="hasil.length.toLocaleString('id-ID')"></span> barang ditemukan
                <template x-if="hasil.length > limit"><span> &middot; menampilkan <span x-text="limit"></span> teratas</span></template>
            </div>
        </div>

        {{-- Daftar --}}
        <div class="sm-wrap">
            <div class="sm-scroll">
                <table class="sm-table">
                    <colgroup>
                        <col>
                        <col class="sm-hide-sm" style="width:16%">
                        <col class="sm-hide-sm" style="width:9%">
                        <col style="width:17%">
                        <col style="width:14%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th @click="urut('nama')">Nama barang<span x-text="panah('nama')"></span></th>
                            <th class="sm-hide-sm" @click="urut('kategori')">Kategori<span x-text="panah('kategori')"></span></th>
                            <th class="sm-hide-sm" @click="urut('akun')">Akun<span x-text="panah('akun')"></span></th>
                            <th style="text-align:right" @click="urut('qty')">Stok<span x-text="panah('qty')"></span></th>
                            <th style="text-align:right" @click="urut('m3')">m³<span x-text="panah('m3')"></span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="i in tampil" :key="i.id">
                            <tr>
                                <td class="sm-nama" x-text="i.nama"></td>
                                <td class="sm-hide-sm sm-muted" x-text="i.kategori"></td>
                                <td class="sm-hide-sm sm-muted" style="font-family:ui-monospace,monospace;font-size:.72rem" x-text="i.akun"></td>
                                <td class="sm-num" :class="i.qty > 0 ? 'sm-ok' : 'sm-no'" style="font-weight:700">
                                    <span x-text="fmt(i.qty)"></span> <span class="sm-muted" style="font-size:.65rem;font-weight:600;text-transform:uppercase" x-text="i.satuan"></span>
                                </td>
                                <td class="sm-num sm-m3" x-text="i.m3 != 0 ? fmt(i.m3) : ''"></td>
                            </tr>
                        </template>
                        <tr x-show="hasil.length === 0">
                            <td colspan="5" style="text-align:center;padding:2rem" class="sm-muted">Tidak ada barang yang cocok. Coba kata kunci lain, atau ubah filter Tersedia/Habis/Kategori.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="hasil.length > limit" class="text-center">
            <button type="button" class="sm-btn" @click="limit += 200">Tampilkan 200 lagi</button>
        </div>
    </div>
</x-filament::page>