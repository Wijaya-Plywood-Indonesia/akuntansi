<x-filament-panels::page>

    {{-- Flatpickr Styles & Custom Amber Theme --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_orange.css">

    <style>
        [x-cloak] {
            display: none !important;
        }

        .flatpickr-calendar {
            border-radius: 12px !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
            border: 1px solid #e5e7eb !important;
            z-index: 9999 !important;
        }

        .dark .flatpickr-calendar {
            background: #111827 !important;
            border-color: #374151 !important;
            color: #fff !important;
        }

        .no-transition * {
            transition: none !important;
            animation: none !important;
        }

        .custom-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scroll::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 6px;
        }

        .dark .custom-scroll::-webkit-scrollbar-thumb {
            background: #374151;
        }

        @keyframes blink {

            0%,
            80%,
            100% {
                opacity: 0.15;
                transform: scale(0.8);
            }

            40% {
                opacity: 1;
                transform: scale(1.2);
            }
        }

        .loading-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #d97706;
            animation: blink 1.4s infinite ease-in-out;
        }

        .loading-dot:nth-child(1) {
            animation-delay: 0s;
        }

        .loading-dot:nth-child(2) {
            animation-delay: 0.2s;
        }

        .loading-dot:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes shimmer {
            0% {
                background-position: -600px 0;
            }

            100% {
                background-position: 600px 0;
            }
        }

        .skeleton-row td {
            background: linear-gradient(90deg, #f3f4f6 25%, #e5e7eb 50%, #f3f4f6 75%);
            background-size: 600px 100%;
            animation: shimmer 1.5s infinite linear;
            border-radius: 6px;
            height: 20px;
        }

        .dark .skeleton-row td {
            background: linear-gradient(90deg, #1f2937 25%, #374151 50%, #1f2937 75%);
            background-size: 600px 100%;
        }

        @keyframes fadeInRow {
            from {
                opacity: 0;
                transform: translateY(6px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .row-fadein {
            animation: fadeInRow 0.25s ease-out forwards;
        }

        .filter-badge {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border: 1px solid #f59e0b;
            color: #92400e;
        }

        .dark .filter-badge {
            background: linear-gradient(135deg, #451a03, #78350f);
            border-color: #b45309;
            color: #fcd34d;
        }

        .table-body-scroll {
            max-height: 700px;
            overflow-y: auto;
            overflow-x: auto;
        }

        .table-body-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .table-body-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .table-body-scroll::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 6px;
        }

        .dark .table-body-scroll::-webkit-scrollbar-thumb {
            background: #374151;
        }

        .table-body-scroll thead {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        #toast-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 12px;
            pointer-events: none;
        }

        .toast {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px 20px;
            border-radius: 12px;
            border-left: 4px solid;
            min-width: 300px;
            max-width: 380px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            pointer-events: all;
            animation: toastIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .toast.hide {
            animation: toastOut 0.2s ease-in forwards;
        }

        .toast-success {
            background: #111827;
            border-color: #10b981;
            color: #d1fae5;
        }

        .toast-error {
            background: #111827;
            border-color: #ef4444;
            color: #fee2e2;
        }

        .toast-info {
            background: #111827;
            border-color: #d97706;
            color: #fef3c7;
        }

        .toast-icon {
            flex-shrink: 0;
            width: 20px;
            height: 20px;
            margin-top: 1px;
        }

        .toast-body {
            flex: 1;
        }

        .toast-title {
            font-size: 11px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            line-height: 1.3;
        }

        .toast-msg {
            font-size: 12px;
            font-weight: 500;
            opacity: 0.8;
            margin-top: 3px;
            line-height: 1.4;
        }

        @keyframes toastIn {
            from {
                opacity: 0;
                transform: translateX(24px) scale(0.95);
            }

            to {
                opacity: 1;
                transform: translateX(0) scale(1);
            }
        }

        @keyframes toastOut {
            from {
                opacity: 1;
                transform: translateX(0) scale(1);
            }

            to {
                opacity: 0;
                transform: translateX(24px) scale(0.95);
            }
        }

        .bulk-bar {
            position: sticky;
            top: 0;
            z-index: 30;
            animation: fadeInRow 0.2s ease-out forwards;
        }

        .row-checkbox {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            border: 2px solid #d1d5db;
            cursor: pointer;
            accent-color: #d97706;
        }

        .row-selected td {
            background-color: rgba(217, 119, 6, 0.08) !important;
        }

        /* ── Konsep B: form satu kesatuan, section dipisah garis, input lebih rounded ── */
        .concept-b-card {
            border-radius: 20px !important;
            box-shadow: none !important;
        }

        .concept-b-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 1.1rem 1.5rem;
            background: transparent !important;
            color: inherit !important;
        }

        .concept-b-header .concept-b-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #f59e0b;
            flex-shrink: 0;
        }

        .concept-b-header h2 {
            font-size: 14px;
            font-weight: 500;
            letter-spacing: normal;
            text-transform: none;
            color: #f5f5f5;
        }

        .dark .concept-b-header h2 {
            color: #f5f5f5;
        }

        .concept-b-header h2 {
            color: #18181b;
        }

        .concept-b-section {
            padding: 1.25rem 1.5rem;
            border-top: 1px solid rgba(0, 0, 0, 0.06);
        }

        .dark .concept-b-section {
            border-top: 1px solid rgba(255, 255, 255, 0.06);
        }

        .concept-b-section:first-of-type {
            border-top: none;
        }

        .concept-b-card input[type="text"],
        .concept-b-card select,
        .concept-b-card .concept-b-box {
            border-radius: 14px !important;
            box-shadow: none !important;
        }

        .concept-b-card .concept-b-btn-ghost {
            background: transparent !important;
            border-radius: 14px !important;
            box-shadow: none !important;
        }

        .concept-b-card .concept-b-btn-solid {
            border-radius: 14px !important;
            box-shadow: none !important;
        }
    </style>

    {{-- Form Input Utama --}}
    <div class="w-full mx-auto no-transition" x-cloak x-data="{
        tgl: @entangle('tgl'),
        jurnal: @entangle('jurnal'),
        no_dokumen: @entangle('no_dokumen'),
        melunasi_id: @entangle('melunasi_id'),
        melunasiOpsi: [],
        _tmMelunasi: null,
        no_akun: @entangle('no_akun'),
        nama_akun: @entangle('nama_akun'),
        id_barang: @entangle('id_barang'),
        showBarangPicker: @entangle('showBarangPicker'),
        barangOptions: @entangle('barangOptions'),
        id_pembeli: @entangle('id_pembeli'),
        pihakTipe: @entangle('pihakTipe'),
        showPembeliPicker: @entangle('showPembeliPicker'),
        pembeliOptions: @entangle('pembeliOptions'),
        nama: @entangle('nama'),
        mm: @entangle('mm'),
        keterangan: @entangle('keterangan'),
        hit_kbk: @entangle('hit_kbk'),
        banyak: @entangle('banyak'),
        m3: @entangle('m3'),
        harga_display: '',
        banyak_display: '',
        map: @entangle('map'),
        searchTerm: '',
        isDropdownOpen: false,
        accounts: @js($accounts ?? []),
        items: @entangle('items'),
        total: @entangle('total'),
        total_display: '',
        barangSearchTerm: '',
        isBarangDropdownOpen: false,
        pembeliSearchTerm: '',
        isPembeliDropdownOpen: false,
    
        get filteredAccounts() {
            if (this.searchTerm === '') return this.accounts;
            return this.accounts.filter(acc =>
                acc.no.toLowerCase().includes(this.searchTerm.toLowerCase()) ||
                acc.nama.toLowerCase().includes(this.searchTerm.toLowerCase())
            );
        },
        selectAccount(acc) {
            this.no_akun = acc.no;
            this.nama_akun = acc.nama;
            this.searchTerm = acc.no;
            this.isDropdownOpen = false;
            $wire.syncBarangPickerForAkun(acc.no);
            $wire.syncPembeliPickerForAkun(acc.no);
        },
        get showBarangPickerSafe() {
            return this.showBarangPicker && Array.isArray(this.barangOptions) && this.barangOptions.length > 0;
        },
        get filteredBarangOptions() {
            if (!Array.isArray(this.barangOptions)) return [];
            if (this.barangSearchTerm === '') return this.barangOptions;
            return this.barangOptions.filter(opt =>
                (opt.nama ?? '').toLowerCase().includes(this.barangSearchTerm.toLowerCase())
            );
        },
        selectBarang(opt) {
            this.id_barang = opt.id;
            this.barangSearchTerm = opt.nama;
            this.isBarangDropdownOpen = false;
        },
        clearBarang() {
            this.id_barang = '';
            this.barangSearchTerm = '';
            this.isBarangDropdownOpen = false;
        },
        get showPembeliPickerSafe() {
            return this.showPembeliPicker && Array.isArray(this.pembeliOptions) && this.pembeliOptions.length > 0;
        },
        get filteredPembeliOptions() {
            if (!Array.isArray(this.pembeliOptions)) return [];
            if (this.pembeliSearchTerm === '') return this.pembeliOptions;
            return this.pembeliOptions.filter(opt =>
                (opt.nama ?? '').toLowerCase().includes(this.pembeliSearchTerm.toLowerCase())
            );
        },
        selectPembeli(opt) {
            this.id_pembeli = opt.id;
            this.pembeliSearchTerm = opt.nama;
            this.isPembeliDropdownOpen = false;
        },
        clearPembeli() {
            this.id_pembeli = '';
            this.pembeliSearchTerm = '';
            this.isPembeliDropdownOpen = false;
        },
        namaPelunasan() {
            const n = (this.nama || '').trim();
            if (n) return n;
            return this.id_pembeli ? (this.pembeliSearchTerm || '').trim() : '';
        },
        muatMelunasi() {
            clearTimeout(this._tmMelunasi);
            this._tmMelunasi = setTimeout(async () => {
                const n = this.namaPelunasan();
                if (!this.no_akun || !n || !this.map) { this.melunasiOpsi = []; this.melunasi_id = null; return; }
                try {
                    this.melunasiOpsi = await $wire.opsiMelunasi(this.no_akun, n, this.map, false);
                } catch (e) { this.melunasiOpsi = []; }
                if (!this.melunasiOpsi.some(o => String(o.id) === String(this.melunasi_id))) { this.melunasi_id = null; }
            }, 500);
        },
        clearAccount() {
            this.melunasiOpsi = [];
            this.melunasi_id = null;
            this.no_akun = '';
            this.nama_akun = '';
            this.searchTerm = '';
            this.isDropdownOpen = false;
            this.id_barang = '';
            this.showBarangPicker = false;
            this.barangOptions = [];
            this.barangSearchTerm = '';
            this.id_pembeli = '';
            this.showPembeliPicker = false;
            this.pembeliOptions = [];
            this.pembeliSearchTerm = '';
            $wire.syncBarangPickerForAkun('');
            $wire.syncPembeliPickerForAkun('');
        },
        formatRupiah(val) {
            if (val === null || val === undefined || val === '') return '';
            let str = val.toString();
            let neg = str.trim().startsWith('-');
            let parts = str.replace('-', '').split('.');
            let intPart = parts[0].replace(/[^0-9]/g, '');
            let decPart = parts.length > 1 ? parts[1] : '';
            let formatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            if (decPart !== '') {
                formatted = formatted + ',' + decPart;
            }
            return (neg ? '-' : '') + formatted;
        },
        formatTotal(val) {
            if (val === null || val === undefined || val === '') return '0';
            let num = parseFloat(val.toString());
            if (isNaN(num)) return '0';
    
            let parts = num.toFixed(2).split('.');
            let intPart = parts[0];
            let decPart = parts[1];
    
            let formatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    
            if (decPart && decPart !== '00') {
                formatted = formatted + ',' + decPart;
            }
    
            return formatted;
        },
        formatHargaInput(inputVal) {
            let str = inputVal.toString();
            let sign = str.trim().startsWith('-') ? '-' : '';
            let hasKoma = str.includes(',');
            let parts = str.split(',');
    
            let intPart = parts[0].replace(/[^0-9]/g, '');
            let intFormatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    
            if (hasKoma) {
                let decPart = (parts[1] || '').replace(/[^0-9]/g, '').substring(0, 2);
                return sign + intFormatted + ',' + decPart;
            }
    
            return sign + intFormatted;
        },
        formatBanyakInput(inputVal) {
            let str = inputVal.toString();
            let sign = str.trim().startsWith('-') ? '-' : '';
            let komaIndex = str.lastIndexOf(',');
            let hasKoma = komaIndex !== -1;
    
            if (hasKoma) {
                let intPart = str.substring(0, komaIndex).replace(/[^0-9]/g, '');
                let decPart = str.substring(komaIndex + 1).replace(/[^0-9]/g, '').substring(0, 4);
                return sign + intPart + ',' + decPart;
            }
    
            return sign + str.replace(/[^0-9]/g, '');
        },
        parseInputID(val) {
            if (val === null || val === undefined || val === '') return '';
            let str = val.toString().trim();
            str = str.replace(/\./g, '').replace(',', '.');
            if (isNaN(parseFloat(str))) return '';
            return str;
        },
        initFlatpickr() {
            flatpickr(this.$refs.dateInput, {
                dateFormat: 'Y-m-d',
                defaultDate: this.tgl,
                onChange: (selectedDates, dateStr) => { this.tgl = dateStr; }
            });
        },
        get totalDebit() {
            return this.items.reduce((acc, curr) =>
                curr.map.toLowerCase() === 'd' ? acc + parseFloat(curr.total) : acc, 0);
        },
        get totalKredit() {
            return this.items.reduce((acc, curr) =>
                curr.map.toLowerCase() === 'k' ? acc + parseFloat(curr.total) : acc, 0);
        },
        get isBalanced() {
            return Math.abs(this.totalDebit - this.totalKredit) < 0.01 && this.items.length > 0;
        },
        {{-- Urutan tampilan draft: DEBIT dulu semua, baru KREDIT. Index asli (i)
             tetap disimpan supaya tombol edit/hapus menunjuk item yang benar. --}}
        get sortedItems() {
            const rank = r => (String(r.map).toLowerCase() === 'd' ? 0 : 1);
            return this.items
                .map((row, i) => ({ row, i }))
                .sort((a, b) => rank(a.row) - rank(b.row) || a.i - b.i);
        }
    }" x-init="$watch('nama', () => muatMelunasi()); $watch('id_pembeli', () => muatMelunasi()); $watch('no_akun', () => muatMelunasi()); $watch('map', () => muatMelunasi()); initFlatpickr();
    
    $watch('$wire.harga', value => {
        if (document.activeElement === $refs.hargaInput) return;
        harga_display = formatRupiah(value);
    });
    $watch('$wire.banyak', value => {
        if (document.activeElement === $refs.banyakInput) return;
        if (value === '' || value === null || value === undefined) {
            banyak_display = '';
            return;
        }
        let str = value.toString();
        banyak_display = str.includes('.') ?
            str.replace('.', ',') :
            str;
    });
    $watch('no_akun', value => {
        if (!value) { searchTerm = ''; } else if (searchTerm !== value) { searchTerm = value; }
    });
    $watch('$wire.total', value => {
        if (document.activeElement === $refs.totalInput) return;
        total_display = formatRupiah(value);
    });
    $watch('barangOptions', () => {
        barangSearchTerm = '';
    });
    $watch('id_barang', value => {
        if (!value) { barangSearchTerm = ''; return; }
        const found = (barangOptions || []).find(o => o.id == value);
        if (found) barangSearchTerm = found.nama;
    });
    $watch('pembeliOptions', () => {
        pembeliSearchTerm = '';
    });
    $watch('id_pembeli', value => {
        if (!value) { pembeliSearchTerm = ''; return; }
        const found = (pembeliOptions || []).find(o => o.id == value);
        if (found) pembeliSearchTerm = found.nama;
    });
    
    const saveLocal = (key, val) => {
        localStorage.setItem('jurnal_draft_' + key, val ?? '');
    };
    
    const clearLocal = () => {
        const keys = ['no_dokumen', 'no_akun', 'nama_akun', 'nama', 'mm', 'keterangan', 'hit_kbk', 'm3', 'map', 'harga_display', 'banyak_display', 'total_display'];
        keys.forEach(key => localStorage.removeItem('jurnal_draft_' + key));
    };
    
    $watch('no_dokumen', value => { saveLocal('no_dokumen', value); });
    $watch('nama', value => { saveLocal('nama', value); });
    $watch('mm', value => { saveLocal('mm', value); });
    $watch('keterangan', value => { saveLocal('keterangan', value); });
    $watch('hit_kbk', value => { saveLocal('hit_kbk', value); });
    $watch('m3', value => { saveLocal('m3', value); });
    $watch('map', value => { saveLocal('map', value); });
    $watch('harga_display', value => { saveLocal('harga_display', value); });
    $watch('banyak_display', value => { saveLocal('banyak_display', value); });
    $watch('total_display', value => { saveLocal('total_display', value); });
    
    $nextTick(() => {
        const localHarga = localStorage.getItem('jurnal_draft_harga_display');
        if (localHarga !== null) {
            harga_display = localHarga;
            $wire.set('harga', parseInputID(localHarga));
        } else {
            harga_display = formatRupiah($wire.harga ?? '');
        }
    
        const localBanyak = localStorage.getItem('jurnal_draft_banyak_display');
        if (localBanyak !== null) {
            banyak_display = localBanyak;
            $wire.set('banyak', parseInputID(localBanyak));
        } else {
            banyak_display = $wire.banyak !== '' && $wire.banyak !== null ?
                $wire.banyak.toString().replace('.', ',') :
                '';
        }
    
        const localTotal = localStorage.getItem('jurnal_draft_total_display');
        if (localTotal !== null) {
            total_display = localTotal;
            $wire.set('total', parseInputID(localTotal));
        } else {
            total_display = formatRupiah($wire.total ?? '');
        }
    
        const localHitKbk = localStorage.getItem('jurnal_draft_hit_kbk');
        if (localHitKbk !== null) {
            hit_kbk = localHitKbk;
            $wire.set('hit_kbk', localHitKbk);
        }
    
        const localM3 = localStorage.getItem('jurnal_draft_m3');
        if (localM3 !== null) {
            m3 = localM3;
            $wire.set('m3', localM3);
        }
    
        const localMap = localStorage.getItem('jurnal_draft_map');
        if (localMap !== null) {
            map = localMap;
            $wire.set('map', localMap);
        }
    
        const localNoDokumen = localStorage.getItem('jurnal_draft_no_dokumen');
        if (localNoDokumen !== null) {
            no_dokumen = localNoDokumen;
            $wire.set('no_dokumen', localNoDokumen);
        }
    
        const localNama = localStorage.getItem('jurnal_draft_nama');
        if (localNama !== null) {
            nama = localNama;
            $wire.set('nama', localNama);
        }
    
        const localMm = localStorage.getItem('jurnal_draft_mm');
        if (localMm !== null) {
            mm = localMm;
            $wire.set('mm', localMm);
        }
    
        const localKeterangan = localStorage.getItem('jurnal_draft_keterangan');
        if (localKeterangan !== null) {
            keterangan = localKeterangan;
            $wire.set('keterangan', localKeterangan);
        }
    });
    
    $wire.on('toast', ({ type, title, msg }) => {
        window.showToast(type, title, msg ?? '');
    });
    
    $wire.on('form-reset', () => {
        if (document.activeElement) {
            document.activeElement.blur();
        }
        clearLocal();
        setTimeout(() => {
            harga_display = formatRupiah($wire.harga ?? '');
            banyak_display = $wire.banyak !== '' && $wire.banyak !== null ?
                $wire.banyak.toString().replace('.', ',') :
                '';
            total_display = formatRupiah($wire.total ?? '');
            hit_kbk = $wire.hit_kbk ?? '';
            m3 = $wire.m3 ?? '';
            map = $wire.map ?? 'd';
            barangSearchTerm = '';
        }, 50);
    });">

        {{-- Form Input Utama --}}
        <div
            class="concept-b-card bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 overflow-hidden mb-6">
            <div class="bg-amber-600 dark:bg-amber-700 px-6 py-4 text-white">
                <h2
                    class="text-sm font-bold tracking-tight flex items-center gap-2 uppercase tracking-widest leading-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Masukkan detail transaksi
                </h2>
            </div>

            <form wire:submit.prevent="addItem">
                @csrf

                <div class="concept-b-section grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tanggal
                            Transaksi</label>
                        <input type="text" x-ref="dateInput" readonly
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 cursor-pointer shadow-sm">
                    </div>
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">No.
                            Jurnal</label>
                        {{-- No. Jurnal bisa diedit manual. Disimpan ke server saat selesai mengetik (change/blur). --}}
                        <input type="text" inputmode="numeric" :value="jurnal"
                            @change="$wire.set('jurnal', $event.target.value.replace(/\D/g, ''))"
                            title="No. Jurnal bisa diubah manual. Jika nomor sudah dipakai, baris akan ditambahkan ke jurnal tersebut."
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-bold text-gray-800 dark:text-gray-200 shadow-sm focus:border-amber-400">

                        @php
                            $lampiranAktifSaatIni = \App\Models\JurnalLampiran::where('jurnal', $this->nomorInternalForm())->first();
                            $jmlLampiranAktifSaatIni = count($lampiranAktifSaatIni->paths ?? []);
                        @endphp
                        <button type="button" wire:click="mountAction('lampiran', { jurnal: {{ $this->nomorInternalForm() }}, no: {{ (int) $jurnal }} })"
                            class="w-full mt-1 flex items-center justify-center gap-1.5 px-3 py-1.5 text-[11px] font-bold rounded-lg transition-colors
                                @if ($jmlLampiranAktifSaatIni > 0) text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 hover:bg-emerald-100 dark:hover:bg-emerald-900/40
                                @else
                                    text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/40 @endif">
                            @if ($jmlLampiranAktifSaatIni > 0)
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                {{ $jmlLampiranAktifSaatIni }} Foto Sudah Dilampirkan &mdash; Lihat/Ubah
                            @else
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                Lampirkan Foto Nota untuk Jurnal Ini
                            @endif
                        </button>
                    </div>
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">No.
                            Dokumen</label>
                        <input type="text" x-model="no_dokumen" placeholder="Masukkan no. dokumen..."
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 placeholder:text-sm shadow-sm">
                    </div>
                </div>

                <div class="concept-b-section grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    <div class="space-y-1.5 relative" @click.away="isDropdownOpen = false">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nomor
                            Akun</label>
                        <div class="relative flex items-center">
                            <input type="text" x-model="searchTerm" @focus="isDropdownOpen = true"
                                placeholder="Ketik no/nama..."
                                class="w-full px-3.5 py-2.5 bg-white dark:bg-gray-800 border border-amber-300 dark:border-amber-900 rounded-lg font-bold text-amber-700 dark:text-amber-500 outline-none pr-10 focus:ring-1 focus:ring-amber-500 placeholder:text-sm shadow-sm">
                            <button type="button" x-show="searchTerm.length > 0 || no_akun" @click="clearAccount()"
                                class="absolute right-3 text-gray-400 hover:text-rose-500 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <div x-show="isDropdownOpen" x-cloak
                            class="absolute z-50 w-full mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-60 overflow-y-auto p-1.5 custom-scroll">
                            <template x-for="acc in filteredAccounts" :key="acc.no">
                                <button type="button" @click="selectAccount(acc)"
                                    class="w-full text-left px-3.5 py-2.5 hover:bg-amber-50 dark:hover:bg-amber-900/40 rounded-md flex flex-col group transition-none">
                                    <span class="text-sm text-gray-500 dark:text-gray-300 font-medium"
                                        x-text="acc.nama"></span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200 text-sm group-hover:text-amber-700"
                                        x-text="acc.no"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nama
                            Akun</label>
                        <div class="concept-b-box px-3.5 py-2.5 bg-gray-100 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-lg text-gray-600 dark:text-gray-300 font-bold text-sm min-h-[42px] flex items-center shadow-sm"
                            x-text="nama_akun || 'Pilih akun...'"></div>
                    </div>

                    <div class="relative h-[68px]">
                        <div x-show="!showBarangPickerSafe"
                            x-transition:enter="transition ease-out duration-300 delay-100"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                            class="space-y-1.5 absolute inset-0 w-full">
                            <label
                                class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nama</label>
                            <input type="text" x-model="nama" placeholder="Masukkan nama..."
                                class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 placeholder:text-sm shadow-sm">
                        </div>

                        <div x-show="showBarangPickerSafe" style="display: none;"
                            x-transition:enter="transition ease-out duration-300 delay-100"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                            class="space-y-1.5 absolute inset-0 w-full" @click.away="isBarangDropdownOpen = false">
                            <div class="flex items-center gap-1 mb-1">
                                <span
                                    class="text-[11px] font-bold text-amber-600 dark:text-amber-500 uppercase tracking-wider">Pilih
                                    Barang</span>
                                <span class="text-rose-500 text-[11px]">*</span>
                            </div>
                            <div class="relative">
                                <input type="text" x-model="barangSearchTerm" @focus="isBarangDropdownOpen = true"
                                    placeholder="Cari barang..."
                                    class="w-full px-3.5 py-2.5 pr-10 text-sm bg-amber-50 dark:bg-gray-800 border border-amber-300 dark:border-amber-900 rounded-lg font-medium text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-amber-500 cursor-pointer shadow-sm">
                                <button type="button" x-show="barangSearchTerm.length > 0 || id_barang"
                                    @click="clearBarang()"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-rose-500 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                                <div x-show="isBarangDropdownOpen" x-cloak
                                    class="absolute z-50 w-full mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-52 overflow-y-auto p-1.5 custom-scroll">
                                    <template x-if="filteredBarangOptions.length === 0">
                                        <div class="px-3 py-2 text-xs text-gray-400 italic">Tidak ditemukan</div>
                                    </template>
                                    <template x-for="opt in filteredBarangOptions" :key="opt.id">
                                        <button type="button" @click="selectBarang(opt)"
                                            class="w-full text-left px-3.5 py-2.5 hover:bg-amber-50 dark:hover:bg-amber-900/40 rounded-md text-sm font-medium text-gray-800 dark:text-gray-200 transition-none"
                                            x-text="opt.nama"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Picker Pembeli, muncul kalau akun ditandai Buku Pembantu = Piutang ── --}}
                <div x-show="showPembeliPickerSafe" style="display: none;"
                    x-transition:enter="transition ease-out duration-300 delay-100"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0" class="concept-b-section mt-2"
                    @click.away="isPembeliDropdownOpen = false">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-1 mb-1">
                            <span
                                class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Pilih
                                <span x-text="pihakTipe === 'campuran' ? 'Supplier / Pembeli' : (pihakTipe === 'utang' ? 'Supplier (Utang)' : 'Pembeli (Piutang)')"></span></span>
                            <span class="text-rose-500 text-[11px]">*</span>
                        </div>
                        <div class="relative">
                            <input type="text" x-model="pembeliSearchTerm" @focus="isPembeliDropdownOpen = true"
                                :placeholder="pihakTipe === 'campuran' ? 'Cari supplier / pembeli...' : (pihakTipe === 'utang' ? 'Cari supplier...' : 'Cari pembeli...')"
                                class="w-full px-3.5 py-2.5 pr-10 text-sm bg-indigo-50 dark:bg-gray-800 border border-indigo-300 dark:border-indigo-900 rounded-lg font-medium text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-indigo-500 cursor-pointer shadow-sm">
                            <button type="button" x-show="pembeliSearchTerm.length > 0 || id_pembeli"
                                @click="clearPembeli()"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-rose-500 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                            <div x-show="isPembeliDropdownOpen" x-cloak
                                class="absolute z-50 w-full mt-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-xl max-h-52 overflow-y-auto p-1.5 custom-scroll">
                                <template x-if="filteredPembeliOptions.length === 0">
                                    <div class="px-3 py-2 text-xs text-gray-400 italic">Tidak ditemukan</div>
                                </template>
                                <template x-for="opt in filteredPembeliOptions" :key="opt.id">
                                    <button type="button" @click="selectPembeli(opt)"
                                        class="w-full text-left px-3.5 py-2.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 rounded-md text-sm font-medium text-gray-800 dark:text-gray-200 transition-none"
                                        x-text="opt.nama"></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── Pelunasan: pilih piutang/hutang yang dilunasi (opsional; hanya akun piutang/hutang BK BM) ── --}}
                <div x-show="melunasiOpsi.length > 0" style="display: none;" x-on:muat-melunasi.window="muatMelunasi()" class="concept-b-section mt-2">
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">
                            Melunasi yang mana? <span class="normal-case font-medium text-gray-500">(boleh dikosongkan)</span>
                        </label>
                        <select x-model="melunasi_id"
                            class="w-full px-3.5 py-2.5 text-sm bg-emerald-50 dark:bg-gray-800 border border-emerald-300 dark:border-emerald-900 rounded-lg font-medium text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-emerald-500 shadow-sm">
                            <option value="">— Tidak dipilih (dipasangkan otomatis) —</option>
                            <template x-for="o in melunasiOpsi" :key="o.id">
                                <option :value="o.id" x-text="o.label" :selected="String(o.id) === String(melunasi_id)"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="concept-b-section grid grid-cols-1 gap-6 transition-all duration-500 ease-in-out"
                    :class="showBarangPickerSafe ? 'md:grid-cols-3' : 'md:grid-cols-2'">
                    <div x-show="showBarangPickerSafe" style="display: none;"
                        x-transition:enter="transition ease-out duration-500 delay-200"
                        x-transition:enter-start="opacity-0 -translate-x-4"
                        x-transition:enter-end="opacity-100 translate-x-0"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 translate-x-0"
                        x-transition:leave-end="opacity-0 -translate-x-4" class="space-y-1.5 origin-left">
                        <label class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Nama
                        </label>
                        <input type="text" x-model="nama" placeholder="Masukkan nama..."
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 placeholder:text-sm shadow-sm">
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">MM / Ukuran / Jenis</label>
                        <input type="text" inputmode="text" x-model="mm" placeholder="Contoh: 18, 4 dim, ban belakang fuso"
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 placeholder:text-sm shadow-sm">
                    </div>
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Keterangan
                            Transaksi</label>
                        <input type="text" x-model="keterangan" placeholder="Masukkan detail..."
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 focus:border-amber-500 placeholder:text-sm shadow-sm">
                    </div>
                </div>

                <div class="concept-b-section grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Hit
                            KBK <span class="text-amber-500">*</span></label>
                        <select x-model="hit_kbk" @change="$wire.set('hit_kbk', hit_kbk)"
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg outline-none font-medium text-gray-800 dark:text-gray-200 cursor-pointer shadow-sm"
                            style="background-image:url('data:image/svg+xml,%3csvg xmlns=\'http://www.w3.org/2000/svg\' fill=\'none\' viewBox=\'0 0 20 20\'%3e%3cpath stroke=\'%236b7280\' stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'1.5\' d=\'M6 8l4 4 4-4\'/%3e%3c/svg%3e');background-position:right 12px center;background-repeat:no-repeat;background-size:16px;padding-right:36px;-webkit-appearance:none">
                            <option value="">-- Tidak ada --</option>
                            <option value="b">Banyak</option>
                            <option value="m">Kubikasi</option>
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Kuantitas
                            (Banyak)</label>
                        <input type="text" inputmode="decimal" x-ref="banyakInput" :value="banyak_display"
                            @input="
                                const el = $event.target;
                                const cursorPos = el.selectionStart;
                                const oldLen    = el.value.length;

                                const formatted = formatBanyakInput(el.value);
                                banyak_display  = formatted;
                                el.value        = formatted;

                                const newLen    = formatted.length;
                                const newPos    = cursorPos + (newLen - oldLen);
                                el.setSelectionRange(newPos, newPos);

                                const parsed = parseInputID(formatted);
                                $wire.set('banyak', parsed === '' ? '' : parsed);
                            "
                            @blur="
                                if (banyak_display !== '') {
                                    let num = parseFloat(parseInputID(banyak_display));
                                    banyak_display = isNaN(num) ? '' : (Number.isInteger(num) ? num.toString() : banyak_display);
                                }
                            "
                            placeholder="0 atau 1,5 (boleh minus)"
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg font-bold text-gray-500 dark:text-gray-300 tabular-nums shadow-sm">
                        <button type="button"
                            @click="
                                let h = parseFloat(parseInputID(harga_display));
                                let t = parseFloat(parseInputID(total_display));
                                if (!isNaN(h) && h != 0 && !isNaN(t)) {
                                    let res = t / h;
                                    banyak_display = res.toString().replace('.', ',');
                                    $wire.set('banyak', res);
                                } else {
                                    window.showToast('error', 'Gagal', 'Harga dan Total harus diisi & tidak boleh 0.');
                                }
                            "
                            class="mt-1 w-full py-1 bg-transparent text-amber-600 dark:text-amber-500 hover:text-amber-700 dark:hover:text-amber-400 font-bold text-[9.5px] uppercase tracking-wider flex items-center justify-start gap-1.5 pl-0.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-500" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Cari Kuantitas
                        </button>
                    </div>
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Kubikasi
                            (M3)</label>
                        <input type="text" inputmode="decimal" x-model="m3" placeholder="0,0000"
                            @blur="
                                if (m3 !== '') {
                                    let num = parseFloat(m3.toString().replace(',', '.'));
                                    m3 = isNaN(num) ? '' : parseFloat(num.toFixed(6)).toString().replace('.', ',');
                                    $wire.set('m3', m3);
                                }
                            "
                            class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg font-bold text-gray-500 dark:text-gray-300 shadow-sm">
                        <button type="button"
                            @click="
                                let h = parseFloat(parseInputID(harga_display));
                                let t = parseFloat(parseInputID(total_display));
                                if (!isNaN(h) && h != 0 && !isNaN(t)) {
                                    let res = t / h;
                                    m3 = parseFloat(res.toFixed(6)).toString().replace('.', ',');
                                    $wire.set('m3', m3);
                                } else {
                                    window.showToast('error', 'Gagal', 'Harga dan Total harus diisi & tidak boleh 0.');
                                }
                            "
                            class="mt-1 w-full py-1 bg-transparent text-amber-600 dark:text-amber-500 hover:text-amber-700 dark:hover:text-amber-400 font-bold text-[9.5px] uppercase tracking-wider flex items-center justify-start gap-1.5 pl-0.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-500" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Cari Kubikasi
                        </button>
                    </div>
                </div>

                <div class="concept-b-section grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
                    <div class="space-y-1.5">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">Harga</label>
                        <div class="relative">
                            <span
                                class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-xs">Rp</span>
                            <input type="text" inputmode="decimal" x-ref="hargaInput" :value="harga_display"
                                @input="
                                    const el = $event.target;
                                    const cursorPos = el.selectionStart;
                                    const oldLen   = el.value.length;

                                    const formatted = formatHargaInput(el.value);
                                    harga_display   = formatted;
                                    el.value        = formatted;

                                    const newLen    = formatted.length;
                                    const newPos    = cursorPos + (newLen - oldLen);
                                    el.setSelectionRange(newPos, newPos);

                                    const parsed = parseInputID(formatted);
                                    $wire.set('harga', parsed === '' ? '' : parsed);
                                "
                                @blur="
                                    const parsed = parseInputID(harga_display);
                                    $wire.set('harga', parsed === '' ? '' : parsed);
                                    harga_display = formatRupiah(parsed === '' ? '' : parsed);
                                "
                                placeholder=" 0"
                                class="w-full pl-10 pr-3.5 py-2.5 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg font-bold text-gray-500 dark:text-gray-300 tabular-nums shadow-sm">
                        </div>
                        <button type="button"
                            @click="
                                let t = parseFloat(parseInputID(total_display));
                                let divisor = 0;
                                let label = '';
                                if (hit_kbk === 'm') {
                                    divisor = parseFloat(m3.toString().replace(',', '.'));
                                    label = 'Kubikasi';
                                } else {
                                    divisor = parseFloat(parseInputID(banyak_display));
                                    label = 'Kuantitas';
                                }
                                if (!isNaN(t) && !isNaN(divisor) && divisor != 0) {
                                    let res = t / divisor;
                                    harga_display = formatRupiah(res);
                                    $wire.set('harga', res);
                                } else {
                                    window.showToast('error', 'Gagal', 'Total dan Kuantitas/Kubikasi harus diisi & tidak boleh 0.');
                                }
                            "
                            class="mt-1 w-full py-1 bg-transparent text-amber-600 dark:text-amber-500 hover:text-amber-700 dark:hover:text-amber-400 font-bold text-[9.5px] uppercase tracking-wider flex items-center justify-start gap-1.5 pl-0.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-500" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Cari Harga
                        </button>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Total
                        </label>
                        <div class="relative">
                            <span
                                class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-xs">Rp</span>
                            <input type="text" inputmode="decimal" x-ref="totalInput" :value="total_display"
                                @input="
                                    const el = $event.target;
                                    const cursorPos = el.selectionStart;
                                    const oldLen = el.value.length;

                                    const formatted = formatHargaInput(el.value);
                                    total_display = formatted;
                                    el.value = formatted;

                                    const newLen = formatted.length;
                                    const newPos = cursorPos + (newLen - oldLen);
                                    el.setSelectionRange(newPos, newPos);

                                    const parsed = parseInputID(formatted);
                                    $wire.set('total', parsed === '' ? '' : parsed);
                                "
                                @blur="
                                    const parsed = parseInputID(total_display);
                                    $wire.set('total', parsed === '' ? '' : parsed);
                                    total_display = formatRupiah(parsed === '' ? '' : parsed);
                                "
                                placeholder="0"
                                class="w-full pl-10 pr-3.5 py-2.5 bg-amber-50/50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800 rounded-lg font-bold text-amber-600 dark:text-amber-400 tabular-nums outline-none focus:border-amber-400 shadow-sm">
                        </div>
                        <button type="button"
                            @click="
                                let h = parseFloat(parseInputID(harga_display));
                                let multiplier = 0;
                                let label = '';
                                if (hit_kbk === 'm') {
                                    multiplier = parseFloat(m3.toString().replace(',', '.'));
                                    label = 'Kubikasi';
                                } else {
                                    multiplier = parseFloat(parseInputID(banyak_display));
                                    label = 'Kuantitas';
                                }
                                if (hit_kbk === '') {
                                    if (!isNaN(h)) {
                                        total_display = harga_display;
                                        $wire.set('total', h);
                                    } else {
                                        window.showToast('error', 'Gagal', 'Harga harus diisi.');
                                    }
                                } else if (!isNaN(h) && !isNaN(multiplier) && multiplier != 0) {
                                    let res = multiplier * h;
                                    total_display = formatRupiah(res);
                                    $wire.set('total', res);
                                } else {
                                    window.showToast('error', 'Gagal', 'Harga dan Kuantitas/Kubikasi harus diisi & tidak boleh 0.');
                                }
                            "
                            class="mt-1 w-full py-1 bg-transparent text-amber-600 dark:text-amber-500 hover:text-amber-700 dark:hover:text-amber-400 font-bold text-[9.5px] uppercase tracking-wider flex items-center justify-start gap-1.5 pl-0.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-500" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Cari Total
                        </button>
                    </div>
                    <div class="space-y-3 pt-1">
                        <label
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-300 uppercase tracking-wider block text-center">Tipe
                            Mutasi</label>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" @click="map = 'd'"
                                :class="map === 'd' ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm' :
                                    'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400'"
                                class="py-2.5 rounded-lg border font-black text-xs tracking-widest transition-none shadow-xs">DEBIT</button>
                            <button type="button" @click="map = 'k'"
                                :class="map === 'k' ? 'bg-rose-600 border-rose-600 text-white shadow-sm' :
                                    'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400'"
                                class="py-2.5 rounded-lg border font-black text-xs tracking-widest transition-none shadow-xs">KREDIT</button>
                        </div>
                        {{-- Placeholder tak terlihat: menyamakan tinggi kolom ini dengan kolom
                             Harga/Total yang memiliki baris tombol "Cari ..." di bawah input,
                             supaya baris DEBIT/KREDIT sejajar dengan input Harga & Total. --}}
                        <div class="invisible mt-1 w-full py-1 text-[9.5px] select-none" aria-hidden="true">
                            placeholder</div>
                    </div>
                </div>

                <div class="concept-b-section flex items-center justify-end gap-3">
                    <button type="button"
                        @click="
                            if (document.activeElement && typeof document.activeElement.blur === 'function') {
                                document.activeElement.blur();
                            }
                            setTimeout(() => { $wire.call('resetForm'); }, 50);
                        "
                        class="concept-b-btn-ghost px-5 py-2.5 border border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 font-medium text-[11px] hover:bg-gray-50 dark:hover:bg-gray-800 transition-none">Batal</button>

                    <button type="button"
                        x-on:click="
                            async function() {
                                if (document.activeElement && typeof document.activeElement.blur === 'function') {
                                    document.activeElement.blur();
                                }
                                await new Promise(resolve => setTimeout(resolve, 50));
                                
                                let rawHarga  = parseInputID(harga_display);
                                let rawBanyak = parseInputID(banyak_display);
                                let rawTotal  = parseInputID(total_display);
                                let rawM3     = m3.toString().replace(',', '.');
                                
                                await $wire.call('addItem', 
                                    rawHarga  === '' ? '' : rawHarga,
                                    rawBanyak === '' ? '' : rawBanyak,
                                    rawM3     === '' ? '' : rawM3,
                                    rawTotal  === '' ? '' : rawTotal
                                );
                            }()
                        "
                        class="concept-b-btn-solid px-8 py-2.5 bg-amber-500 hover:bg-amber-600 text-[#1c1305] font-semibold text-[11px] transition-none flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4v16m8-8H4" />
                        </svg>
                        Masukkan Draft
                    </button>
                </div>
            </form>
        </div>

        {{-- TABLE DRAFT --}}
        <div class="space-y-4 mb-10" x-show="items.length > 0" x-cloak>
            <div
                class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 lg:p-5 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4 w-full">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-full bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="flex flex-col">
                        <span
                            class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest">Draft
                            Jurnal</span>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-200"><span
                                x-text="items.length"></span> Item</span>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center gap-4 xl:gap-5 border-t sm:border-t-0 sm:border-l border-gray-100 dark:border-gray-800 pt-3 sm:pt-0 sm:pl-5 w-full sm:w-auto justify-between sm:justify-end">
                    <div class="flex items-center gap-4">
                        <div class="flex flex-col items-end">
                            <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Total
                                Debit</span>
                            <span class="text-emerald-500 font-black text-sm tabular-nums"
                                x-text="'Rp ' + formatTotal(totalDebit)"></span>
                        </div>
                        <div class="w-px h-6 bg-gray-200 dark:bg-gray-700 hidden sm:block"></div>
                        <div class="flex flex-col items-end">
                            <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Total
                                Kredit</span>
                            <span class="text-rose-500 font-black text-sm tabular-nums"
                                x-text="'Rp ' + formatTotal(totalKredit)"></span>
                        </div>
                    </div>

                    <div>
                        <template x-if="isBalanced">
                            <div
                                class="flex items-center gap-2 px-3.5 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg whitespace-nowrap shadow-xs">
                                <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                <span
                                    class="text-[10px] font-black text-green-600 dark:text-green-400 uppercase tracking-[0.2em]">Balanced</span>
                            </div>
                        </template>
                        <template x-if="!isBalanced">
                            <div class="flex flex-col items-end gap-1">
                                <div
                                    class="flex items-center gap-1.5 px-3 py-1 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg whitespace-nowrap shadow-xs">
                                    <div class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></div>
                                    <span
                                        class="text-[9px] font-black text-red-600 dark:text-red-400 uppercase tracking-[0.2em]">Unbalanced</span>
                                </div>
                                <span class="text-[9px] text-amber-600 dark:text-amber-400 font-bold whitespace-nowrap"
                                    x-text="'Selisih: Rp ' + formatTotal(Math.abs(totalDebit - totalKredit))"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div
                class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="grid gap-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/60 px-5 py-3"
                    style="grid-template-columns: 1fr 120px 70px 110px 130px 60px 190px">
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Akun & Keterangan</div>
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest">No. Dokumen</div>
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Qty</div>
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">M3</div>
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest text-right pr-2">Harga
                    </div>
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Tipe</div>
                    <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest text-center pr-1">Debit
                        / Kredit</div>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    {{-- Ditampilkan lewat sortedItems (debit dulu, baru kredit).
                         `row` & `i` di-alias dari entry supaya isi baris di bawah tidak berubah,
                         dan `i` tetap index ASLI di array items (dipakai edit/hapus). --}}
                    <template x-for="entry in sortedItems" :key="entry.i">
                        <template x-if="entry.row && entry.row.no_akun && entry.row.nama_akun">
                            <div x-data="{ get row() { return entry.row }, get i() { return entry.i } }"
                                class="grid gap-4 px-5 py-3.5 hover:bg-gray-50 dark:hover:bg-gray-800/40 items-center group transition-colors"
                                style="grid-template-columns: 1fr 120px 70px 110px 130px 60px 190px">

                                <div class="min-w-0 pr-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700 text-[10px] font-black text-gray-400 tracking-wider shrink-0"
                                            x-text="'#' + row.jurnal"></span>
                                        <span class="font-mono font-black text-amber-600 dark:text-amber-500 text-sm"
                                            x-text="row.no_akun"></span>
                                        <span class="font-bold text-gray-800 dark:text-gray-100 text-sm truncate"
                                            x-text="row.nama_akun"></span>
                                    </div>
                                    <div x-show="row.nama_barang" class="mt-1">
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-900/20 text-[10px] font-black text-blue-600 dark:text-blue-400 tracking-wider">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                            <span x-text="row.nama_barang"></span>
                                        </span>
                                    </div>
                                    <div
                                        class="mt-1.5 flex items-center gap-2 text-sm text-gray-400 dark:text-gray-500">
                                        <span x-show="row.nama" x-text="row.nama"
                                            class="font-medium text-gray-500 dark:text-gray-400 shrink-0"></span>
                                        <span x-show="row.nama && row.keterangan"
                                            class="text-gray-300 dark:text-gray-600">·</span>
                                        <span x-show="row.keterangan" x-text="row.keterangan"
                                            class="truncate text-gray-400 dark:text-gray-500 text-xs"></span>
                                    </div>
                                    <div x-show="row.mm" class="mt-1">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-900/20 text-[10px] font-black text-amber-600 dark:text-amber-400 tracking-wider">
                                            <span x-text="/^\d+([.,]\d+)?$/.test(String(row.mm).trim()) ? row.mm + ' mm' : row.mm"></span>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-start pt-0.5 shrink-0">
                                    <span class="text-xs font-bold text-gray-400 dark:text-gray-500 tabular-nums"
                                        x-text="row.no_dokumen || '-'"></span>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="text-sm font-bold text-gray-500 dark:text-gray-400 tabular-nums"
                                        x-text="(row.banyak !== null && row.banyak !== undefined && row.banyak !== '' && row.banyak != 0) ? formatTotal(row.banyak) : '-'">
                                    </span>
                                </div>

                                <div class="text-right shrink-0">
                                    <span class="text-sm font-bold text-gray-500 dark:text-gray-400 tabular-nums"
                                        x-text="(row.m3 !== null && row.m3 !== undefined && row.m3 !== '' && parseFloat(row.m3) != 0) ? parseFloat(parseFloat(row.m3).toFixed(6)).toString().replace('.', ',') : '-'">
                                    </span>
                                </div>

                                <div class="text-right pr-2 shrink-0">
                                    <span class="text-sm font-bold text-gray-500 dark:text-gray-400 tabular-nums"
                                        x-text="formatTotal(row.harga)"></span>
                                </div>

                                <div class="flex justify-center shrink-0">
                                    <span
                                        :class="row.map.toLowerCase() === 'd' ?
                                            'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400' :
                                            'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-400'"
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-md text-[11px] font-black uppercase shadow-xs"
                                        x-text="row.map.toLowerCase() === 'd' ? 'D' : 'K'">
                                    </span>
                                </div>

                                <div class="flex items-center justify-end gap-2 shrink-0">
                                    <div :class="row.map.toLowerCase() === 'd' ? 'text-emerald-500' : 'text-rose-500'"
                                        class="font-black text-sm tabular-nums whitespace-nowrap"
                                        x-text="'Rp ' + formatTotal(row.total)">
                                    </div>
                                    <button type="button" @click="$wire.mountAction('editDraft', { index: i })"
                                        class="p-1.5 text-amber-600/80 hover:text-amber-600 dark:text-amber-500/80 dark:hover:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-900/30 rounded-md transition-colors shrink-0"
                                        title="Edit Item">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>
                                    <button type="button" @click="$wire.removeItem(i)"
                                        class="p-1.5 text-rose-600/80 hover:text-rose-600 dark:text-rose-500/80 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/30 rounded-md transition-colors shrink-0"
                                        title="Hapus Item">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </template>
                </div>

                <div
                    class="p-4 bg-gray-50/50 dark:bg-gray-800/40 border-t border-gray-200 dark:border-gray-800 flex justify-end">
                    <button type="button" wire:click="saveJurnal" :disabled="!isBalanced"
                        :class="isBalanced ? 'bg-amber-600 text-white hover:bg-amber-700 shadow-sm cursor-pointer' :
                            'bg-gray-200 dark:bg-gray-800 text-gray-400 cursor-not-allowed border-transparent shadow-none'"
                        class="px-8 py-2.5 rounded-lg font-black text-[10px] uppercase tracking-[.2em] transition-none">
                        Posting Jurnal
                    </button>
                </div>
            </div>
        </div>

        {{-- TABLE HISTORY JURNAL UMUM + BULK DELETE --}}
        <div id="jurnal-umum-history" class="space-y-4" x-data="{
            isFiltering: false,
            fpDari: null,
            fpSampai: null,
            filterDari: @entangle('filterTglDariInput'),
            filterSampai: @entangle('filterTglSampaiInput'),
            activeFilterDari: @entangle('filterTglDari'),
            activeFilterSampai: @entangle('filterTglSampai'),
            hasMorePages: @entangle('hasMorePages'),
            selectedIds: @entangle('selectedIds'),
            selectAll: @entangle('selectAll'),
            showConfirm: false,
            modeLengkap: window.innerWidth < 768,
            modeLengkapTouched: false,
            previewImages: [],
            previewJurnal: null,
            zoom: 1,
            openPreview(jurnal, urls) {
                this.previewJurnal = jurnal;
                this.previewImages = urls || [];
                this.zoom = 1;
                this.lockPageScroll(true);
                this.$nextTick(() => { if (this.$refs.zoomScroller) { this.$refs.zoomScroller.scrollTop = 0; this.$refs.zoomScroller.scrollLeft = 0; } });
            },
            lockPageScroll(lock) {
                document.documentElement.style.overflow = lock ? 'hidden' : '';
                document.body.style.overflow = lock ? 'hidden' : '';
            },
            closePreview() {
                this.previewImages = [];
                this.previewJurnal = null;
                this.zoom = 1;
                this.lockPageScroll(false);
            },
            // ---- ZOOM berpusat di titik kursor/jari + drag untuk geser + pinch di HP ----
            dragging: false,
            dragStart: null,
            pinchStartDist: null,
            pinchStartZoom: 1,
            applyZoom(newZoom, clientX, clientY) {
                newZoom = Math.min(6, Math.max(0.5, +newZoom.toFixed(3)));
                if (newZoom === this.zoom) return;
                const sc = this.$refs.zoomScroller;
                const inner = this.$refs.zoomInner;
                if (!sc || !inner) { this.zoom = newZoom; return; }
                const sRect = sc.getBoundingClientRect();
                if (clientX == null) clientX = sRect.left + sRect.width / 2;
                if (clientY == null) clientY = sRect.top + sRect.height / 2;
                const iRect = inner.getBoundingClientRect();
                const px = clientX - iRect.left;
                const py = clientY - iRect.top;
                const ratio = newZoom / this.zoom;
                this.zoom = newZoom;
                this.$nextTick(() => {
                    sc.scrollLeft += px * (ratio - 1);
                    sc.scrollTop += py * (ratio - 1);
                });
            },
            zoomIn() { this.applyZoom(this.zoom * 1.25); },
            zoomOut() { this.applyZoom(this.zoom / 1.25); },
            zoomReset() { this.applyZoom(1); },
            onWheelZoom(e) {
                if (!e.ctrlKey && !e.metaKey) return;
                e.preventDefault();
                this.applyZoom(e.deltaY < 0 ? this.zoom * 1.15 : this.zoom / 1.15, e.clientX, e.clientY);
            },
            onDblClickZoom(e) {
                this.applyZoom(this.zoom >= 2 ? 1 : 3, e.clientX, e.clientY);
            },
            startDrag(e) {
                if (this.zoom <= 1 || e.button !== 0) return;
                const sc = this.$refs.zoomScroller;
                this.dragging = true;
                this.dragStart = { x: e.clientX, y: e.clientY, left: sc.scrollLeft, top: sc.scrollTop };
            },
            moveDrag(e) {
                if (!this.dragging) return;
                const sc = this.$refs.zoomScroller;
                sc.scrollLeft = this.dragStart.left - (e.clientX - this.dragStart.x);
                sc.scrollTop = this.dragStart.top - (e.clientY - this.dragStart.y);
            },
            endDrag() { this.dragging = false; },
            touchDist(t) {
                return Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
            },
            onTouchStart(e) {
                if (e.touches.length === 2) {
                    this.pinchStartDist = this.touchDist(e.touches);
                    this.pinchStartZoom = this.zoom;
                }
            },
            onTouchMove(e) {
                if (e.touches.length === 2 && this.pinchStartDist) {
                    e.preventDefault();
                    const cx = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                    const cy = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                    this.applyZoom(this.pinchStartZoom * (this.touchDist(e.touches) / this.pinchStartDist), cx, cy);
                }
            },
            onTouchEnd(e) {
                if (e.touches.length < 2) this.pinchStartDist = null;
            },
        
            get visibleIds() {
                return Array.from(document.querySelectorAll('[data-row-id]'))
                    .map(el => parseInt(el.dataset.rowId));
            },
            toggleSelectAll() {
                if (this.selectAll) {
                    this.$wire.toggleSelectAll([]);
                } else {
                    this.$wire.toggleSelectAll(this.visibleIds);
                }
            },
            toggleRow(id) {
                this.$wire.toggleSelected(id);
            },
            isSelected(id) {
                return this.selectedIds.includes(id);
            },
            confirmBulkDelete() {
                if (this.selectedIds.length === 0) return;
                this.showConfirm = true;
            },
            cancelBulkDelete() {
                this.showConfirm = false;
            },
            doBulkDelete() {
                this.showConfirm = false;
                this.$wire.bulkDelete();
            },
            get hasActiveFilter() {
                return this.activeFilterDari !== '' || this.activeFilterSampai !== '';
            },
            formatDateDisplay(val) {
                if (!val) return '';
                const [y, m, d] = val.split('-');
                return d + '-' + m + '-' + y;
            },
            async applyFilter() {
                this.isFiltering = true;
                await this.$wire.applyFilter();
                this.isFiltering = false;
            },
            async resetFilter() {
                this.isFiltering = true;
                if (this.fpDari) this.fpDari.clear();
                if (this.fpSampai) this.fpSampai.clear();
                this.filterDari = '';
                this.filterSampai = '';
                await this.$wire.resetFilter();
                this.isFiltering = false;
            },
            initFilterDatepickers() {
                this.fpDari = flatpickr(this.$refs.filterDariInput, {
                    dateFormat: 'Y-m-d',
                    onChange: (selectedDates, dateStr) => { this.filterDari = dateStr; }
                });
                this.fpSampai = flatpickr(this.$refs.filterSampaiInput, {
                    dateFormat: 'Y-m-d',
                    onChange: (selectedDates, dateStr) => { this.filterSampai = dateStr; }
                });
            },
            initInfiniteScroll() {
                const setup = (sentinelRef, scrollRootRef) => {
                    const sentinel = this.$refs[sentinelRef];
                    const scrollRoot = this.$refs[scrollRootRef];
                    if (!sentinel || !scrollRoot) return;
        
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting && this.hasMorePages && !this.isFiltering) {
                                this.$wire.loadMore();
                            }
                        });
                    }, { root: scrollRoot, rootMargin: '100px' });
        
                    observer.observe(sentinel);
                };
        
                setup('scrollSentinelRingkas', 'tableScrollBodyRingkas');
                setup('scrollSentinelLengkap', 'tableScrollBodyLengkap');
            },
            initResponsiveModeSwitch() {
                window.addEventListener('resize', () => {
                    clearTimeout(window.__jurnalResizeTimer);
                    window.__jurnalResizeTimer = setTimeout(() => {
                        if (!this.modeLengkapTouched) {
                            this.modeLengkap = window.innerWidth < 768;
                        }
                    }, 200);
                });
            }
        }" x-init="initFilterDatepickers();
        initInfiniteScroll();
        initResponsiveModeSwitch();
        $wire.on('bulk-delete-done', () => { showConfirm = false; });
        @if($modeJurnalTunggal)
        $nextTick(() => {
            document.getElementById('riwayat-jurnal')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        @endif">

            {{-- MODAL PREVIEW FOTO LAMPIRAN (klik thumbnail di kolom Foto): semua foto, scroll vertikal, bisa zoom --}}
            <div x-show="previewImages.length" x-cloak x-transition.opacity @keydown.escape.window="closePreview()"
                class="bg-black/70 backdrop-blur-sm"
                style="position:fixed; top:0; right:0; bottom:0; left:0; z-index:9999; padding:1rem;"
                @click.self="closePreview()">
                <div
                    class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl"
                    style="width:100%; max-width:1152px; height:calc(100vh - 2rem); margin:0 auto; display:flex; flex-direction:column; overflow:hidden;">
                    <div
                        style="flex-shrink:0;" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-sm font-black text-gray-800 dark:text-gray-100">
                            Foto Lampiran
                            <span x-show="previewJurnal" class="text-gray-400 font-semibold">&mdash; Jurnal #<span x-text="previewJurnal"></span></span>
                            <span class="ml-1 text-xs font-bold text-gray-400">(<span x-text="previewImages.length"></span> foto)</span>
                        </h3>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="zoomOut()" title="Perkecil"
                                class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700 font-black">&minus;</button>
                            <button type="button" @click="zoomReset()" title="Reset zoom"
                                class="min-w-[3.5rem] h-8 px-2 text-xs font-bold rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700"
                                x-text="Math.round(zoom * 100) + '%'"></button>
                            <button type="button" @click="zoomIn()" title="Perbesar"
                                class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-700 font-black">+</button>
                            <button type="button" @click="closePreview()"
                                class="ml-2 p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Area scroll: semua foto ditumpuk ke bawah. Zoom berpusat di kursor/jari, drag untuk geser --}}
                    <div x-ref="zoomScroller"
                        class="bg-gray-50 dark:bg-gray-950"
                        style="flex:1 1 0%; min-height:0; overflow:auto; overscroll-behavior:contain; padding:1rem;"
                        :class="zoom > 1 ? (dragging ? 'cursor-grabbing' : 'cursor-grab') : ''"
                        @wheel="onWheelZoom($event)"
                        @mousedown="startDrag($event)"
                        @mousemove.window="moveDrag($event)"
                        @mouseup.window="endDrag()"
                        @touchstart.passive="onTouchStart($event)"
                        @touchmove="onTouchMove($event)"
                        @touchend="onTouchEnd($event)">
                        <div x-ref="zoomInner" class="space-y-4 select-none" :style="'width:' + (zoom * 100) + '%; min-width:100%'">
                            <template x-for="(url, i) in previewImages" :key="url">
                                <div>
                                    <div class="text-[10px] font-bold text-gray-400 mb-1"
                                        x-text="'Foto ' + (i + 1) + ' dari ' + previewImages.length"></div>
                                    <img :src="url" :alt="'Foto lampiran ' + (i + 1)"
                                        @dblclick="onDblClickZoom($event)"
                                        class="w-full h-auto rounded-lg border border-gray-200 dark:border-gray-800 select-none"
                                        :class="zoom > 1 ? '' : 'cursor-zoom-in'"
                                        draggable="false">
                                </div>
                            </template>
                        </div>
                    </div>

                    <div style="flex-shrink:0;" class="px-4 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                        <span class="text-[10px] text-gray-400 hidden sm:block">Zoom: tombol +/&minus;, Ctrl + scroll, klik 2x, atau cubit (HP). Saat zoom, drag untuk geser</span>
                        <button type="button" @click="closePreview()"
                            class="px-4 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-lg transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>

            {{-- MODAL KONFIRMASI BULK DELETE --}}
            <div x-show="showConfirm" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm">
                <div
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl shadow-2xl p-8 max-w-sm w-full mx-4">
                    <div class="flex items-center gap-3 mb-4">
                        <div
                            class="w-10 h-10 rounded-full bg-red-50 dark:bg-red-900/20 flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-black text-sm text-gray-800 dark:text-gray-100 uppercase tracking-wider">
                                Hapus Transaksi?</h3>
                            <p class="text-xs text-gray-400 mt-0.5">Tindakan ini tidak dapat dibatalkan.</p>
                        </div>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
                        Anda akan menghapus <span class="font-black text-red-500" x-text="selectedIds.length"></span>
                        transaksi secara permanen dari database.
                    </p>
                    <div class="flex gap-3 justify-end">
                        <button @click="cancelBulkDelete()"
                            class="px-5 py-2.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-gray-600 dark:text-gray-300 rounded-lg font-bold text-[10px] uppercase tracking-widest hover:bg-gray-50 transition-none shadow-xs">Batal</button>
                        <button @click="doBulkDelete()"
                            class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg font-black text-[10px] uppercase tracking-widest transition-none flex items-center gap-2 shadow-sm"
                            wire:loading.attr="disabled" wire:target="bulkDelete">
                            <span wire:loading wire:target="bulkDelete" class="flex gap-1">
                                <span class="loading-dot" style="background:#fff"></span>
                                <span class="loading-dot" style="background:#fff"></span>
                                <span class="loading-dot" style="background:#fff"></span>
                            </span>
                            <span wire:loading.remove wire:target="bulkDelete">Ya, Hapus Semua</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Header + Filter Bar --}}
            <div id="riwayat-jurnal" class="flex flex-col gap-3 px-1">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h2 class="text-sm font-black uppercase tracking-widest text-gray-500">Jurnal Umum</h2>
                    </div>
                    <div x-show="hasActiveFilter" x-cloak
                        class="filter-badge px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest flex items-center gap-2 shadow-xs">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M3 4h18M7 8h10M11 12h2" />
                        </svg>
                        <span
                            x-text="'Filter: ' + (activeFilterDari ? formatDateDisplay(activeFilterDari) : '...') + ' → ' + (activeFilterSampai ? formatDateDisplay(activeFilterSampai) : '...')"></span>
                    </div>
                </div>

                @if ($modeJurnalTunggal)
                    <div
                        class="flex items-center justify-between gap-3 px-4 py-3 bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800 rounded-xl">
                        <div class="flex items-center gap-2 text-sky-600 dark:text-sky-400 text-xs font-bold">
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 110 20A10 10 0 0112 2z" />
                            </svg>
                            Menampilkan hanya Nomor Jurnal #{{ $nomorJurnalTampil ?? $nomorJurnalDitampilkan }} (dari Rekap Arus Kas)
                        </div>
                        <button type="button" wire:click="tampilkanSemuaJurnal"
                            class="px-4 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-[10px] font-black uppercase tracking-widest transition-none whitespace-nowrap">
                            Tampilkan Semua Jurnal
                        </button>
                    </div>
                @endif

                @if ($modeTidakBalance)
                    <div
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl">
                        <div class="text-red-700 dark:text-red-300 text-xs font-bold space-y-1">
                            <div>
                                Menampilkan {{ count($jurnalTidakBalance) }} nomor jurnal yang tidak balance
                                (baris berwarna merah):
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($jurnalTidakBalance as $noJurnal => $selisihJurnal)
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white dark:bg-gray-900 border border-red-200 dark:border-red-800 font-black">
                                        #{{ $noJurnal }}
                                        <span class="font-semibold">
                                            {{ $selisihJurnal > 0 ? 'debit lebih besar' : 'kredit lebih besar' }}
                                            Rp {{ number_format(abs($selisihJurnal), 2, ',', '.') }}
                                        </span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <button type="button" wire:click="tampilkanSemuaJurnal"
                            class="px-4 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-[10px] font-black uppercase tracking-widest transition-none whitespace-nowrap">
                            Tampilkan Semua Jurnal
                        </button>
                    </div>
                @endif

                <div
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-4 lg:p-5 shadow-sm flex flex-col xl:flex-row items-center justify-between gap-4 w-full">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative w-full sm:w-64">
                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text" wire:model.live.debounce.400ms="search"
                                placeholder="Cari nama akun, nama, keterangan, no. akun/dokumen, no. jurnal..."
                                class="w-full pl-9 pr-8 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg text-xs font-medium text-gray-700 dark:text-gray-200 outline-none focus:border-amber-400 shadow-xs">
                            <button type="button" wire:click="$set('search', '')" wire:loading.remove
                                wire:target="search" x-show="$wire.search.length > 0" x-cloak
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-rose-500">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <div class="flex items-center gap-2 mr-1">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span
                                class="text-[11px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Filter:</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="text" x-ref="filterDariInput" readonly placeholder="Dari Tanggal..."
                                class="px-3.5 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg text-xs font-bold text-gray-700 dark:text-gray-200 cursor-pointer w-32 outline-none focus:border-amber-400 shadow-xs">
                            <span class="text-gray-300 dark:text-gray-600 font-black">→</span>
                            <input type="text" x-ref="filterSampaiInput" readonly placeholder="Sampai Tanggal..."
                                class="px-3.5 py-2 bg-gray-50 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg text-xs font-bold text-gray-700 dark:text-gray-200 cursor-pointer w-32 outline-none focus:border-amber-400 shadow-xs">
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="applyFilter()" :disabled="isFiltering"
                                class="flex items-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-black text-[10px] uppercase tracking-widest transition-none shadow-sm disabled:opacity-60 disabled:cursor-wait">
                                <span x-show="isFiltering" class="flex items-center gap-1">
                                    <span class="loading-dot"></span><span class="loading-dot"></span><span
                                        class="loading-dot"></span>
                                </span>
                                <span x-show="!isFiltering" class="flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    Apply
                                </span>
                            </button>
                            <button type="button" @click="resetFilter()"
                                x-show="hasActiveFilter || filterDari || filterSampai" :disabled="isFiltering"
                                class="flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 text-gray-500 dark:text-gray-400 hover:text-rose-500 hover:border-rose-300 rounded-lg font-black text-[10px] uppercase tracking-widest transition-none disabled:opacity-60 shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Reset
                            </button>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-4 xl:gap-5 border-t xl:border-t-0 xl:border-l border-gray-100 dark:border-gray-800 pt-3 xl:pt-0 xl:pl-5 w-full xl:w-auto justify-between xl:justify-end">
                        <div class="flex items-center gap-4">
                            <div class="flex flex-col items-end">
                                <span
                                    class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Total
                                    Debit</span>
                                <span class="text-emerald-500 font-black text-sm tabular-nums">Rp
                                    {{ number_format($totalDebitDB, 0, ',', '.') }}</span>
                            </div>
                            <div class="w-px h-6 bg-gray-200 dark:bg-gray-700 hidden sm:block"></div>
                            <div class="flex flex-col items-end">
                                <span
                                    class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-0.5">Total
                                    Kredit</span>
                                <span class="text-rose-500 font-black text-sm tabular-nums">Rp
                                    {{ number_format($totalKreditDB, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div>
                            @if ($isHistoryBalanced)
                                <div
                                    class="flex items-center gap-2 px-3.5 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg whitespace-nowrap shadow-xs">
                                    <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span
                                        class="text-[10px] font-black text-green-600 dark:text-green-400 uppercase tracking-[0.2em]">Balanced</span>
                                </div>
                            @else
                                <div class="flex flex-col items-end gap-1">
                                    <div
                                        class="flex items-center gap-1.5 px-3 py-1 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg whitespace-nowrap shadow-xs">
                                        <div class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></div>
                                        <span
                                            class="text-[9px] font-black text-red-600 dark:text-red-400 uppercase tracking-[0.2em]">Unbalanced</span>
                                    </div>
                                    @if (! $modeTidakBalance)
                                        <button type="button" wire:click="tampilkanJurnalTidakBalance"
                                            title="Klik untuk menampilkan jurnal yang menyebabkan selisih"
                                            class="inline-flex items-center gap-1 text-[10px] text-red-600 dark:text-red-400 font-black whitespace-nowrap underline decoration-dotted underline-offset-2 hover:text-red-700 cursor-pointer">
                                            Selisih: Rp {{ number_format($selisihDB, $selisihDB < 1 ? 2 : 0, ',', '.') }}
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                    d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                    @else
                                        <span
                                            class="text-[9px] text-amber-600 dark:text-amber-400 font-bold whitespace-nowrap">Selisih:
                                            Rp {{ number_format($selisihDB, $selisihDB < 1 ? 2 : 0, ',', '.') }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- BULK ACTION BAR --}}
                <div x-show="selectedIds.length > 0" x-cloak
                    class="bulk-bar bg-rose-600 dark:bg-rose-700 rounded-xl px-5 py-3 flex items-center justify-between shadow-lg">
                    <div class="flex items-center gap-3">
                        <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span class="text-white font-black text-[11px] uppercase tracking-widest">
                            <span x-text="selectedIds.length"></span> transaksi dipilih
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <button
                            @click="selectedIds = []; selectAll = false; $wire.set('selectedIds', []); $wire.set('selectAll', false);"
                            class="px-4 py-1.5 bg-white/10 hover:bg-white/20 text-white rounded-lg font-bold text-[10px] uppercase tracking-widest transition-none border border-white/20 shadow-xs">Batalkan</button>
                        <button @click="confirmBulkDelete()"
                            class="px-5 py-1.5 bg-white text-rose-600 hover:bg-rose-50 rounded-lg font-black text-[10px] uppercase tracking-widest transition-none flex items-center gap-2 shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Hapus yang Dipilih
                        </button>
                    </div>
                </div>
            </div>

            {{-- Tabel History: toggle antara Ringkas (grid) dan Lengkap (tabel 17 kolom) --}}
            <div class="space-y-2">

                <div class="flex justify-end">
                    <div
                        class="inline-flex items-center bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-lg p-1 shadow-xs">
                        <button type="button" @click="modeLengkap = false; modeLengkapTouched = true"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-md text-[10px] font-black uppercase tracking-widest transition-none"
                            :class="!modeLengkap ? 'bg-amber-600 text-white' : 'text-gray-500 dark:text-gray-400'">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h7" />
                            </svg>
                            Ringkas
                        </button>
                        <button type="button" @click="modeLengkap = true; modeLengkapTouched = true"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-md text-[10px] font-black uppercase tracking-widest transition-none"
                            :class="modeLengkap ? 'bg-amber-600 text-white' : 'text-gray-500 dark:text-gray-400'">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 10h18M3 14h18M3 6h18M3 18h18" />
                            </svg>
                            Lengkap (Semua Kolom)
                        </button>
                    </div>
                </div>

                {{-- ═══════════════ MODE RINGKAS (grid desktop / card mobile) ═══════════════ --}}
                <div x-show="!modeLengkap" x-cloak
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm overflow-hidden custom-scroll">
                    <div class="table-body-scroll" x-ref="tableScrollBodyRingkas">

                        {{-- Header hanya tampil di desktop (md ke atas) --}}
                        <div class="hidden md:grid gap-3 border-b border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-800/80 backdrop-blur-md sticky top-0 z-10 px-4 py-3.5"
                            style="grid-template-columns: 32px 1fr 44px 90px 70px 150px 120px 120px 70px">
                            <div>
                                <input type="checkbox" class="row-checkbox" :checked="selectAll"
                                    @change="toggleSelectAll()" title="Pilih semua">
                            </div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Akun & Detail
                            </div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest text-center">
                                Foto</div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Tanggal</div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest text-center">
                                Jurnal</div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest text-right">
                                Kuantitas / Harga</div>
                            <div class="text-[10px] font-black text-green-600 uppercase tracking-widest text-right">
                                Debit (Rp)</div>
                            <div class="text-[10px] font-black text-rose-600 uppercase tracking-widest text-right">
                                Kredit (Rp)</div>
                            <div class="text-[10px] font-black text-gray-500 uppercase tracking-widest text-center">
                                Aksi</div>
                        </div>

                        {{-- Toolbar pilih-semua khusus mobile (karena header grid disembunyikan) --}}
                        <div
                            class="md:hidden flex items-center gap-2 px-4 py-2.5 border-b border-gray-200 dark:border-gray-800 bg-gray-50/80 dark:bg-gray-800/80">
                            <input type="checkbox" class="row-checkbox" :checked="selectAll"
                                @change="toggleSelectAll()">
                            <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Pilih
                                Semua</span>
                        </div>

                        {{-- Skeleton loading --}}
                        <template x-if="isFiltering">
                            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-for="n in 8" :key="n">
                                    <div>
                                        {{-- skeleton desktop --}}
                                        <div class="hidden md:grid gap-3 px-4 py-4 items-center skeleton-row"
                                            style="grid-template-columns: 32px 1fr 44px 90px 70px 150px 120px 120px 70px">
                                            <div></div>
                                            <div class="h-3 rounded w-3/4 bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-8 w-8 rounded bg-gray-200 dark:bg-gray-700 mx-auto"></div>
                                            <div class="h-3 rounded w-16 bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-8 mx-auto bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-full bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-full bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-full bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-8 mx-auto bg-gray-200 dark:bg-gray-700"></div>
                                        </div>
                                        {{-- skeleton mobile --}}
                                        <div class="md:hidden p-4 space-y-2 skeleton-row">
                                            <div class="h-3 rounded w-2/3 bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-1/3 bg-gray-200 dark:bg-gray-700"></div>
                                            <div class="h-3 rounded w-1/2 bg-gray-200 dark:bg-gray-700"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <div class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($historyJurnals as $index => $hj)
                                @php
                                    $totalRow = $hj->total;
                                    $isDebit = in_array(strtolower($hj->map), ['d', 'debit']);
                                @endphp

                                {{-- ══ BARIS DESKTOP (grid) ══ --}}
                                <div data-row-id="{{ $hj->id }}"
                                    :class="isSelected({{ $hj->id }}) ? 'row-selected' : ''"
                                    class="hidden md:grid gap-3 px-4 py-3.5 items-start hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-colors row-fadein @if ($modeJurnalTunggal && (string) $hj->jurnal === (string) $nomorJurnalDitampilkan) !bg-amber-50 dark:!bg-amber-900/20 @endif @if (isset($jurnalTidakBalance[(int) $hj->jurnal])) !bg-red-50 dark:!bg-red-900/20 border-l-4 border-red-500 @endif"
                                    style="grid-template-columns: 32px 1fr 44px 90px 70px 150px 120px 120px 70px; animation-delay: {{ min($index * 0.02, 0.4) }}s">

                                    <div class="pt-0.5">
                                        <input type="checkbox" class="row-checkbox"
                                            :checked="isSelected({{ $hj->id }})"
                                            @change="toggleRow({{ $hj->id }})">
                                    </div>

                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span
                                                class="font-mono font-black text-amber-600 dark:text-amber-500 text-xs">{{ $hj->no_akun }}</span>
                                            <span
                                                class="font-bold text-gray-900 dark:text-gray-100 text-sm truncate">{{ $hj->nama_akun }}</span>
                                            @if ($hj->nama_barang)
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-900/20 text-[9px] font-black text-blue-700 dark:text-blue-400">{{ $hj->nama_barang }}</span>
                                            @endif
                                            @if (in_array($hj->no_akun, $piutangAkunCodes ?? []) && $hj->nama)
                                                <span
                                                    class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-violet-50 dark:bg-violet-900/20 text-[9px] font-black text-violet-700 dark:text-violet-400"
                                                    title="Buku pembantu: atas nama pihak ini">
                                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                    </svg>
                                                    {{ $hj->nama }}
                                                </span>
                                            @endif
                                            @if ($hj->mm)
                                                <span
                                                    class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-900/20 text-[9px] font-black text-amber-700 dark:text-amber-400">{{ is_numeric($hj->mm) ? $hj->mm . ' mm' : $hj->mm }}</span>
                                            @endif
                                        </div>
                                        <div
                                            class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300 mt-0.5">
                                            @php $sudahJadiBadgePiutang = in_array($hj->no_akun, $piutangAkunCodes ?? []) && $hj->nama; @endphp
                                            @if ($hj->nama && !$sudahJadiBadgePiutang)
                                                <span class="font-semibold shrink-0">{{ $hj->nama }}</span>
                                                @if ($hj->keterangan)
                                                    <span class="text-gray-400">&middot;</span>
                                                @endif
                                            @endif
                                            @if ($hj->keterangan)
                                                <span class="truncate"
                                                    title="{{ $hj->keterangan }}">{{ $hj->keterangan }}</span>
                                            @endif
                                            {{-- No. Dokumen sengaja tidak ditampilkan di mode Ringkas, lihat di mode Lengkap --}}
                                        </div>
                                    </div>

                                    <div class="pt-0.5">
                                        @php $thumbPathRingkas = $lampiranThumbs[(int) $hj->jurnal] ?? null; @endphp
                                        @if ($thumbPathRingkas)
                                            @php $urlLampiranRingkas = Illuminate\Support\Facades\Storage::disk('public')->url($thumbPathRingkas); @endphp
                                            <button type="button"
                                                @click='openPreview({{ (int) $hj->jurnal }}, @json($lampiranUrls[(int) $hj->jurnal] ?? [], JSON_HEX_APOS | JSON_HEX_AMP))'
                                                title="Klik untuk lihat foto lampiran"
                                                class="w-8 h-8 mx-auto rounded border border-gray-200 dark:border-gray-700 overflow-hidden block">
                                                <img src="{{ $urlLampiranRingkas }}"
                                                    alt="Lampiran jurnal {{ $hj->jurnal }}"
                                                    onerror="this.closest('button').style.display='none'"
                                                    class="w-full h-full object-cover">
                                            </button>
                                        @else
                                            <span class="block text-center text-gray-300 dark:text-gray-600">-</span>
                                        @endif
                                    </div>

                                    <div
                                        class="text-xs font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap pt-0.5">
                                        {{ $hj->tgl->format('d-m-Y') }}
                                    </div>

                                    <div class="text-center pt-0.5">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700 text-[10px] font-black text-gray-600 dark:text-gray-300">#{{ $hj->no_jurnal_tampil ?? $hj->jurnal }}</span>
                                    </div>

                                    <div class="text-right text-xs pt-0.5">
                                        @if ($hj->hit_kbk === 'b' && $hj->banyak !== null && $hj->banyak !== '')
                                            <div class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">
                                                {{ $hj->banyak == intval($hj->banyak) ? number_format($hj->banyak, 0, ',', '.') : number_format($hj->banyak, 2, ',', '.') }}×
                                                {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                            </div>
                                        @elseif($hj->hit_kbk === 'm' && (float) $hj->m3 != 0)
                                            <div class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">
                                                {{ rtrim(rtrim(number_format((float) $hj->m3, 6, ',', '.'), '0'), ',') }}m³×
                                                {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                            </div>
                                        @else
                                            <div class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">
                                                Rp
                                                {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                            </div>
                                        @endif
                                    </div>

                                    <div
                                        class="text-right font-bold whitespace-nowrap pt-0.5 {{ $isDebit ? 'text-emerald-600' : 'text-gray-300 dark:text-gray-700' }}">
                                        {{ $isDebit ? ($totalRow == intval($totalRow) ? number_format($totalRow, 0, ',', '.') : number_format($totalRow, 2, ',', '.')) : '0' }}
                                    </div>

                                    <div
                                        class="text-right font-bold whitespace-nowrap pt-0.5 {{ !$isDebit ? 'text-rose-600' : 'text-gray-300 dark:text-gray-700' }}">
                                        {{ !$isDebit ? ($totalRow == intval($totalRow) ? number_format($totalRow, 0, ',', '.') : number_format($totalRow, 2, ',', '.')) : '0' }}
                                    </div>

                                    <div class="flex items-center justify-center gap-1 pt-0.5">
                                        @if (auth()->user()?->hasRole('super_admin'))
                                            <button type="button"
                                                wire:click="mountAction('editHistory', { id: {{ $hj->id }} })"
                                                class="p-1.5 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/40 rounded-md transition-colors"
                                                title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            <button type="button"
                                                wire:click="mountAction('deleteHistory', { id: {{ $hj->id }} })"
                                                class="p-1.5 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/40 rounded-md transition-colors"
                                                title="Hapus">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        @else
                                            <span class="text-gray-300 dark:text-gray-700 text-xs">-</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- ══ KARTU MOBILE ══ --}}
                                <div data-row-id="{{ $hj->id }}"
                                    :class="isSelected({{ $hj->id }}) ? 'row-selected' : ''"
                                    class="md:hidden p-4 hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-colors row-fadein @if ($modeJurnalTunggal && (string) $hj->jurnal === (string) $nomorJurnalDitampilkan) !bg-amber-50 dark:!bg-amber-900/20 @endif @if (isset($jurnalTidakBalance[(int) $hj->jurnal])) !bg-red-50 dark:!bg-red-900/20 border-l-4 border-red-500 @endif"
                                    style="animation-delay: {{ min($index * 0.02, 0.4) }}s">

                                    <div class="flex items-start gap-3">
                                        <input type="checkbox" class="row-checkbox mt-1 shrink-0"
                                            :checked="isSelected({{ $hj->id }})"
                                            @change="toggleRow({{ $hj->id }})">

                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span
                                                            class="font-mono font-black text-amber-600 dark:text-amber-500 text-xs">{{ $hj->no_akun }}</span>
                                                        <span
                                                            class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-gray-100 dark:bg-gray-700 text-[9px] font-black text-gray-600 dark:text-gray-300">#{{ $hj->no_jurnal_tampil ?? $hj->jurnal }}</span>
                                                    </div>
                                                    <div
                                                        class="font-bold text-gray-900 dark:text-gray-100 text-sm mt-0.5">
                                                        {{ $hj->nama_akun }}</div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    {{-- Mendukung nilai MINUS (koreksi/retur): debit minus tampil
                                                         tanpa tanda '+', kredit minus tampil dengan tanda '+'. --}}
                                                    @if ($isDebit)
                                                        <div
                                                            class="text-emerald-600 font-black text-sm tabular-nums whitespace-nowrap">
                                                            {{ $totalRow < 0 ? '' : '+' }}{{ $totalRow == intval($totalRow) ? number_format($totalRow, 0, ',', '.') : number_format($totalRow, 2, ',', '.') }}
                                                        </div>
                                                    @else
                                                        <div
                                                            class="text-rose-600 font-black text-sm tabular-nums whitespace-nowrap">
                                                            {{ $totalRow < 0 ? '+' : '-' }}{{ number_format(abs($totalRow), $totalRow == intval($totalRow) ? 0 : 2, ',', '.') }}
                                                        </div>
                                                    @endif
                                                    <div
                                                        class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-0.5">
                                                        {{ $hj->tgl->format('d-m-Y') }}</div>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                                @if ($hj->nama_barang)
                                                    <span
                                                        class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-900/20 text-[9px] font-black text-blue-700 dark:text-blue-400">{{ $hj->nama_barang }}</span>
                                                @endif
                                                @if (in_array($hj->no_akun, $piutangAkunCodes ?? []) && $hj->nama)
                                                    <span
                                                        class="inline-flex items-center px-1.5 py-0.5 rounded bg-violet-50 dark:bg-violet-900/20 text-[9px] font-black text-violet-700 dark:text-violet-400">{{ $hj->nama }}</span>
                                                @endif
                                                @if ($hj->mm)
                                                    <span
                                                        class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-900/20 text-[9px] font-black text-amber-700 dark:text-amber-400">{{ is_numeric($hj->mm) ? $hj->mm . ' mm' : $hj->mm }}</span>
                                                @endif
                                            </div>

                                            @php $sudahJadiBadgePiutangCard = in_array($hj->no_akun, $piutangAkunCodes ?? []) && $hj->nama; @endphp
                                            @if (($hj->nama && !$sudahJadiBadgePiutangCard) || $hj->keterangan)
                                                <div
                                                    class="text-xs text-gray-600 dark:text-gray-300 mt-1 leading-snug">
                                                    @if ($hj->nama && !$sudahJadiBadgePiutangCard)
                                                        <span class="font-semibold">{{ $hj->nama }}</span>
                                                    @endif
                                                    @if ($hj->nama && !$sudahJadiBadgePiutangCard && $hj->keterangan)
                                                        &middot;
                                                    @endif
                                                    @if ($hj->keterangan)
                                                        <span
                                                            class="text-gray-400 dark:text-gray-500">{{ $hj->keterangan }}</span>
                                                    @endif
                                                </div>
                                            @endif

                                            <div
                                                class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mt-1.5 tabular-nums">
                                                @if ($hj->hit_kbk === 'b' && $hj->banyak !== null && $hj->banyak !== '')
                                                    {{ $hj->banyak == intval($hj->banyak) ? number_format($hj->banyak, 0, ',', '.') : number_format($hj->banyak, 2, ',', '.') }}×
                                                    {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                                @elseif($hj->hit_kbk === 'm' && (float) $hj->m3 != 0)
                                                    {{ rtrim(rtrim(number_format((float) $hj->m3, 6, ',', '.'), '0'), ',') }}m³×
                                                    {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                                @else
                                                    Rp
                                                    {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                                @endif
                                            </div>

                                            @if (auth()->user()?->hasRole('super_admin'))
                                                <div class="flex items-center gap-2 mt-2.5">
                                                    <button type="button"
                                                        wire:click="mountAction('editHistory', { id: {{ $hj->id }} })"
                                                        class="flex items-center gap-1 px-2.5 py-1 text-amber-600 bg-amber-50 dark:bg-amber-900/30 rounded-md text-[10px] font-black uppercase tracking-wider">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                        Edit
                                                    </button>
                                                    <button type="button"
                                                        wire:click="mountAction('deleteHistory', { id: {{ $hj->id }} })"
                                                        class="flex items-center gap-1 px-2.5 py-1 text-rose-600 bg-rose-50 dark:bg-rose-900/30 rounded-md text-[10px] font-black uppercase tracking-wider">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                        Hapus
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3 text-gray-400">
                                        <svg class="w-10 h-10 opacity-30" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-xs italic font-medium">
                                            {{ $filterTglDari || $filterTglSampai ? 'Tidak ada data untuk rentang tanggal yang dipilih.' : 'Belum ada riwayat transaksi yang diposting.' }}
                                        </span>
                                    </div>
                                </div>
                            @endforelse
                        </div>

                        @if ($historyJurnals->count() > 0)
                            <div
                                class="bg-gray-50/80 dark:bg-gray-800/80 border-t-2 border-gray-200 dark:border-gray-700">
                                {{-- Total desktop --}}
                                <div class="hidden md:grid gap-3 px-4 py-4"
                                    style="grid-template-columns: 32px 1fr 44px 90px 70px 150px 120px 120px 70px">
                                    <div></div>
                                    <div></div>
                                    <div class="text-[10px] font-black text-gray-600 uppercase tracking-widest text-right"
                                        style="grid-column: span 4;">Total Akumulasi</div>
                                    <div class="text-right text-emerald-600 text-sm font-black whitespace-nowrap">
                                        Rp {{ number_format($totalDebitDB, 0, ',', '.') }}
                                    </div>
                                    <div class="text-right text-rose-600 text-sm font-black whitespace-nowrap">
                                        Rp {{ number_format($totalKreditDB, 0, ',', '.') }}
                                    </div>
                                    <div></div>
                                </div>
                                {{-- Total mobile --}}
                                <div class="md:hidden flex items-center justify-between px-4 py-3">
                                    <span class="text-[10px] font-black text-gray-600 uppercase tracking-widest">Total
                                        Akumulasi</span>
                                    <div class="text-right">
                                        <div class="text-emerald-600 text-xs font-black whitespace-nowrap">D: Rp
                                            {{ number_format($totalDebitDB, 0, ',', '.') }}</div>
                                        <div class="text-rose-600 text-xs font-black whitespace-nowrap">K: Rp
                                            {{ number_format($totalKreditDB, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div x-ref="scrollSentinelRingkas" class="h-1"></div>
                    </div>
                </div>

                {{-- ═══════════════ MODE LENGKAP (tabel asli, semua 17 kolom, geser) ═══════════════ --}}
                <div x-show="modeLengkap" x-cloak
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-sm overflow-hidden custom-scroll">
                    <div class="table-body-scroll" x-ref="tableScrollBodyLengkap">
                        <table class="w-full text-left text-sm border-collapse"
                            style="table-layout: auto; min-width: max-content;">
                            <thead
                                class="bg-gray-50/80 dark:bg-gray-800/80 backdrop-blur-md border-b border-gray-200 dark:border-gray-800 sticky top-0 z-10">
                                <tr
                                    class="text-[10px] font-bold text-gray-600 dark:text-gray-300 uppercase tracking-widest whitespace-nowrap">
                                    <th class="px-4 py-4">
                                        <input type="checkbox" class="row-checkbox" :checked="selectAll"
                                            @change="toggleSelectAll()" title="Pilih semua">
                                    </th>
                                    <th class="px-4 py-4">Nama Akun</th>
                                    <th class="px-4 py-4">Barang</th>
                                    <th class="px-4 py-4">Tanggal</th>
                                    <th class="px-4 py-4 text-center">No. Jurnal</th>
                                    <th class="px-4 py-4">No Akun</th>
                                    <th class="px-4 py-4">No. Dokumen</th>
                                    <th class="px-4 py-4 text-center">Foto</th>
                                    <th class="px-4 py-4 text-center">MM</th>
                                    <th class="px-4 py-4">Nama</th>
                                    <th class="px-4 py-4">Diposting Oleh</th>
                                    <th class="px-4 py-4 min-w-[240px]">Keterangan</th>
                                    <th class="px-4 py-4 text-center">Hit KBK</th>
                                    <th class="px-4 py-4 text-right">Kuantitas</th>
                                    <th class="px-4 py-4 text-right">M3</th>
                                    <th class="px-4 py-4 text-right">Harga</th>
                                    <th class="px-4 py-4 text-right text-green-600 bg-green-50/10 font-black">Debit
                                        (Rp)</th>
                                    <th class="px-4 py-4 text-right text-rose-600 bg-rose-50/10 font-black">Kredit (Rp)
                                    </th>
                                    <th class="px-4 py-4 text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-if="isFiltering">
                                    <template x-for="n in 8" :key="n">
                                        <tr class="skeleton-row">
                                            <td class="px-4 py-5"></td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-20 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-24 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-16 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-28 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-12 mx-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-36 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-6 mx-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-20 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-10 mx-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-10 ml-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-12 ml-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-16 ml-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-20 ml-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-20 ml-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-8 mx-auto bg-gray-200 dark:bg-gray-700">
                                                </div>
                                            </td>
                                            <td class="px-4 py-5">
                                                <div class="h-3 rounded w-16 bg-gray-200 dark:bg-gray-700"></div>
                                            </td>
                                            <td class="px-4 py-5"></td>
                                        </tr>
                                    </template>
                                </template>

                                @forelse($historyJurnals as $index => $hj)
                                    @php $totalRow = $hj->total; @endphp

                                    <tr data-row-id="{{ $hj->id }}"
                                        :class="isSelected({{ $hj->id }}) ? 'row-selected' : ''"
                                        class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40 align-top transition-colors row-fadein @if ($modeJurnalTunggal && (string) $hj->jurnal === (string) $nomorJurnalDitampilkan) !bg-amber-50 dark:!bg-amber-900/20 @endif @if (isset($jurnalTidakBalance[(int) $hj->jurnal])) !bg-red-50 dark:!bg-red-900/20 border-l-4 border-red-500 @endif"
                                        style="animation-delay: {{ min($index * 0.02, 0.4) }}s">

                                        <td class="px-4 py-4 text-center">
                                            <input type="checkbox" class="row-checkbox"
                                                :checked="isSelected({{ $hj->id }})"
                                                @change="toggleRow({{ $hj->id }})">
                                        </td>

                                        <td
                                            class="px-4 py-4 font-bold text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                            {{ $hj->nama_akun }}</td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if ($hj->nama_barang)
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-900/20 text-[10px] font-black text-blue-700 dark:text-blue-400 tracking-wider">
                                                    {{ $hj->nama_barang }}
                                                </span>
                                            @else
                                                <span class="text-gray-300 dark:text-gray-600">-</span>
                                            @endif
                                        </td>
                                        <td
                                            class="px-4 py-4 text-gray-800 dark:text-gray-200 font-medium whitespace-nowrap">
                                            {{ $hj->tgl->format('d-m-Y') }}</td>
                                        <td class="px-4 py-4 text-center text-gray-700 dark:text-gray-300 font-medium">
                                            {{ $hj->no_jurnal_tampil ?? $hj->jurnal }}</td>
                                        <td
                                            class="px-4 py-4 font-mono font-bold text-amber-600 dark:text-amber-500 whitespace-nowrap">
                                            {{ $hj->no_akun }}</td>
                                        <td
                                            class="px-4 py-4 text-gray-800 dark:text-gray-200 font-medium whitespace-nowrap">
                                            {{ $hj->no_dokumen ?? '-' }}</td>

                                        <td class="px-4 py-4 text-center">
                                            @php $thumbPath = $lampiranThumbs[(int) $hj->jurnal] ?? null; @endphp
                                            @if ($thumbPath)
                                                @php $urlLampiran = Illuminate\Support\Facades\Storage::disk('public')->url($thumbPath); @endphp
                                                <button type="button" @click='openPreview({{ (int) $hj->jurnal }}, @json($lampiranUrls[(int) $hj->jurnal] ?? [], JSON_HEX_APOS | JSON_HEX_AMP))'
                                                    title="Klik untuk lihat foto lampiran"
                                                    class="w-8 h-8 mx-auto rounded border border-gray-200 dark:border-gray-700 overflow-hidden block">
                                                    <img src="{{ $urlLampiran }}"
                                                        alt="Lampiran jurnal {{ $hj->jurnal }}"
                                                        onerror="this.closest('button').style.display='none'"
                                                        class="w-full h-full object-cover">
                                                </button>
                                            @else
                                                <span class="text-gray-300 dark:text-gray-600">-</span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-4 text-center font-bold text-gray-800 dark:text-gray-200">
                                            {{ $hj->mm ?? '-' }}</td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if ($hj->nama && in_array($hj->no_akun, $piutangAkunCodes ?? []))
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-violet-50 dark:bg-violet-900/20 text-[10px] font-black text-violet-700 dark:text-violet-400 tracking-wider"
                                                    title="Buku pembantu: atas nama pihak ini">
                                                    {{ $hj->nama }}
                                                </span>
                                            @else
                                                <span
                                                    class="text-gray-800 dark:text-gray-200 font-medium">{{ $hj->nama ?? '-' }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 whitespace-nowrap">
                                            @if ($hj->nama_pemosting)
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-sky-50 dark:bg-sky-900/20 text-[10px] font-black text-sky-700 dark:text-sky-400 tracking-wider"
                                                    title="Diposting oleh {{ $hj->nama_pemosting }}">
                                                    {{ $hj->nama_pemosting }}
                                                </span>
                                            @else
                                                <span class="text-gray-300 dark:text-gray-600">-</span>
                                            @endif
                                        </td>
                                        <td
                                            class="px-4 py-4 text-[12px] leading-relaxed text-gray-800 dark:text-gray-200 break-words whitespace-normal max-w-[300px]">
                                            {{ $hj->keterangan }}</td>
                                        <td
                                            class="px-4 py-4 text-center text-gray-700 dark:text-gray-300 font-bold lowercase tracking-wider">
                                            {{ $hj->hit_kbk ?? '-' }}</td>
                                        <td
                                            class="px-4 py-4 text-right font-medium text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                            {{ $hj->banyak !== null && $hj->banyak !== '' ? ($hj->banyak == intval($hj->banyak) ? number_format($hj->banyak, 0, ',', '.') : number_format($hj->banyak, 2, ',', '.')) : '-' }}
                                        </td>
                                        <td
                                            class="px-4 py-4 text-right font-medium text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                            {{ (float) $hj->m3 != 0 ? rtrim(rtrim(number_format((float) $hj->m3, 6, ',', '.'), '0'), ',') : '-' }}
                                        </td>
                                        <td
                                            class="px-4 py-4 text-right text-gray-800 dark:text-gray-200 font-mono whitespace-nowrap">
                                            {{ $hj->harga == intval($hj->harga) ? number_format($hj->harga, 0, ',', '.') : number_format($hj->harga, 2, ',', '.') }}
                                        </td>

                                        <td
                                            class="px-4 py-4 text-right font-bold text-emerald-600 bg-emerald-50/5 whitespace-nowrap">
                                            @if (in_array(strtolower($hj->map), ['d', 'debit']))
                                                {{ $totalRow == intval($totalRow) ? number_format($totalRow, 0, ',', '.') : number_format($totalRow, 2, ',', '.') }}
                                            @else
                                                0
                                            @endif
                                        </td>

                                        <td
                                            class="px-4 py-4 text-right font-bold text-rose-600 bg-rose-50/5 whitespace-nowrap">
                                            @if (in_array(strtolower($hj->map), ['k', 'kredit']))
                                                {{ $totalRow == intval($totalRow) ? number_format($totalRow, 0, ',', '.') : number_format($totalRow, 2, ',', '.') }}
                                            @else
                                                0
                                            @endif
                                        </td>

                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center gap-1">
                                                @php $jmlLampiran = $lampiranCounts[(int) $hj->jurnal] ?? 0; @endphp

                                                <button type="button"
                                                    wire:click="mountAction('lampiran', { jurnal: {{ $hj->jurnal }}, no: {{ $hj->no_jurnal_tampil ?? $hj->jurnal }} })"
                                                    class="relative p-1.5 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/40 rounded-md transition-colors"
                                                    title="Lampiran (foto nota/bukti) untuk No. Jurnal {{ $hj->no_jurnal_tampil ?? $hj->jurnal }}">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                                    </svg>
                                                    @if ($jmlLampiran > 0)
                                                        <span
                                                            class="absolute -top-1 -right-1 flex items-center justify-center w-3.5 h-3.5 text-[9px] font-black text-white bg-blue-600 rounded-full">
                                                            {{ $jmlLampiran }}
                                                        </span>
                                                    @endif
                                                </button>

                                                @if (auth()->user()?->hasRole('super_admin'))
                                                    <button type="button"
                                                        wire:click="mountAction('editHistory', { id: {{ $hj->id }} })"
                                                        class="p-1.5 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/40 rounded-md transition-colors"
                                                        title="Edit">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </button>
                                                    <button type="button"
                                                        wire:click="mountAction('deleteHistory', { id: {{ $hj->id }} })"
                                                        class="p-1.5 text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/40 rounded-md transition-colors"
                                                        title="Hapus">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="18" class="px-6 py-16 text-center">
                                            <div class="flex flex-col items-center gap-3 text-gray-400">
                                                <svg class="w-10 h-10 opacity-30" fill="none"
                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="1.5"
                                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                                <span class="text-xs italic font-medium">
                                                    {{ $filterTglDari || $filterTglSampai ? 'Tidak ada data untuk rentang tanggal yang dipilih.' : 'Belum ada riwayat transaksi yang diposting.' }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>

                            <tfoot
                                class="bg-gray-50/80 dark:bg-gray-800/80 border-t-2 border-gray-200 dark:border-gray-700 font-black text-[10px] uppercase">
                                <tr>
                                    <td colspan="15"
                                        class="px-4 py-5 text-right text-gray-600 tracking-widest uppercase">Total
                                        Akumulasi</td>
                                    <td
                                        class="px-4 py-5 text-right text-emerald-600 bg-emerald-50/10 text-base font-black whitespace-nowrap">
                                        {{ number_format($totalDebitDB, 0, ',', '.') }}
                                    </td>
                                    <td
                                        class="px-4 py-5 text-right text-rose-600 bg-rose-50/10 text-base font-black whitespace-nowrap">
                                        {{ number_format($totalKreditDB, 0, ',', '.') }}
                                    </td>
                                    <td></td>
                                </tr>
                                <tr class="border-t border-gray-200 dark:border-gray-700">
                                    <td colspan="18" class="px-4 py-3">
                                        @if ($isHistoryBalanced)
                                            <div class="flex items-center justify-end gap-2">
                                                <div
                                                    class="flex items-center gap-2 px-4 py-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg shadow-xs">
                                                    <svg class="w-3.5 h-3.5 text-green-600" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    <span
                                                        class="text-[10px] font-black text-green-700 dark:text-green-400 uppercase tracking-[0.2em]">Jurnal
                                                        Balanced</span>
                                                    <span
                                                        class="text-[10px] text-green-600 font-medium normal-case tracking-normal">—
                                                        Debit = Kredit</span>
                                                </div>
                                            </div>
                                        @else
                                            <div class="flex items-center justify-end gap-3">
                                                <div
                                                    class="flex items-center gap-2 px-4 py-2 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg shadow-xs">
                                                    <div class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></div>
                                                    <span
                                                        class="text-[10px] font-black text-red-700 dark:text-red-400 uppercase tracking-[0.2em]">Jurnal
                                                        Unbalanced</span>
                                                </div>
                                                <div
                                                    class="flex items-center gap-1.5 px-4 py-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg shadow-xs">
                                                    <svg class="w-3 h-3 text-amber-600" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <span
                                                        class="text-[10px] text-amber-700 dark:text-amber-400 font-bold normal-case tracking-normal whitespace-nowrap">Selisih:
                                                        Rp {{ number_format($selisihDB, $selisihDB < 1 ? 2 : 0, ',', '.') }}</span>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            </tfoot>
                        </table>

                        <div x-ref="scrollSentinelLengkap" class="h-1"></div>
                    </div>
                </div>

                {{-- Indikator loading / habis data (berlaku untuk kedua mode) --}}
                <div wire:loading wire:target="loadMore"
                    style="position: sticky; bottom: 0; left: 0; right: 0; z-index: 20; pointer-events: none;"
                    class="flex items-center justify-center py-4 bg-white/80 dark:bg-gray-900/80 backdrop-blur-sm border-t border-amber-100 dark:border-amber-900/40">
                    <div
                        class="flex items-center gap-3 px-5 py-2.5 bg-white dark:bg-gray-800 border border-amber-200 dark:border-amber-800 rounded-full shadow-md">
                        <svg class="w-4 h-4 text-amber-500 animate-spin flex-shrink-0" viewBox="0 0 24 24"
                            fill="none">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"
                                stroke-dasharray="31.4" stroke-dashoffset="10" opacity="0.25" />
                            <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3"
                                stroke-linecap="round" />
                        </svg>
                        <span
                            class="text-[10px] font-black text-gray-700 dark:text-gray-300 uppercase tracking-[0.2em]">Memuat
                            data jurnal</span>
                        <span class="text-[10px] font-black text-amber-600 dark:text-amber-400">+50 baris</span>
                    </div>
                </div>

                @if (!$hasMorePages && $historyJurnals->count() > 0)
                    <div class="flex items-center justify-center gap-3 py-3">
                        <div
                            class="flex-1 max-w-[60px] h-px bg-gradient-to-r from-transparent to-gray-200 dark:to-gray-700">
                        </div>
                        <div class="flex items-center gap-2 text-gray-400">
                            <div
                                class="w-4 h-4 rounded-full bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 flex items-center justify-center">
                                <svg class="w-2.5 h-2.5 text-green-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <polyline stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        points="20 6 9 17 4 12" />
                                </svg>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-[0.3em]">Semua data sudah
                                dimuat</span>
                        </div>
                        <div
                            class="flex-1 max-w-[60px] h-px bg-gradient-to-l from-transparent to-gray-200 dark:to-gray-700">
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <x-filament-actions::modals />
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <div id="toast-container"></div>

    <script>
        window.showToast = function(type, title, msg, duration) {
            if (duration === undefined) duration = 3500;
            var container = document.getElementById('toast-container');
            if (!container) return;

            var svgNS = 'http://www.w3.org/2000/svg';
            var svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('class', 'toast-icon');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('viewBox', '0 0 24 24');

            var path = document.createElementNS(svgNS, 'path');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');

            if (type === 'success') {
                path.setAttribute('stroke-width', '2.5');
                path.setAttribute('d', 'M5 13l4 4L19 7');
            } else if (type === 'error') {
                path.setAttribute('stroke-width', '2.5');
                path.setAttribute('d', 'M6 18L18 6M6 6l12 12');
            } else {
                path.setAttribute('stroke-width', '2');
                path.setAttribute('d', 'M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 110 20A10 10 0 0112 2z');
            }
            svg.appendChild(path);

            var body = document.createElement('div');
            body.className = 'toast-body';

            var titleEl = document.createElement('div');
            titleEl.className = 'toast-title';
            titleEl.textContent = title;
            body.appendChild(titleEl);

            if (msg) {
                var msgEl = document.createElement('div');
                msgEl.className = 'toast-msg';
                msgEl.textContent = msg;
                body.appendChild(msgEl);
            }

            var el = document.createElement('div');
            el.className = 'toast toast-' + type;
            el.appendChild(svg);
            el.appendChild(body);

            container.appendChild(el);

            setTimeout(function() {
                el.classList.add('hide');
                el.addEventListener('animationend', function() {
                    el.remove();
                });
            }, duration);
        };
    </script>
</x-filament-panels::page>