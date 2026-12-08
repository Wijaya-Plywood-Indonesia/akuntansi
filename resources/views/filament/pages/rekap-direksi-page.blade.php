<x-filament-panels::page>
    @php
        $sheets = $this->getSheets();
        $currentKey = array_key_exists($activeSheet, $sheets) ? $activeSheet : 'rekap-kas';
        $currentSheet = $sheets[$currentKey];
    @endphp

    <div class="space-y-4" x-data x-init="$nextTick(() => { try { if (typeof $store.theme !== 'undefined' && $store.theme !== 'light') { $store.theme = 'light'; } } catch (e) {} try { if (window.Alpine.store('sidebar').isOpen) { window.Alpine.store('sidebar').close(); } } catch (e) {} })">
        {{-- Rentang tanggal global (berlaku untuk semua tab) --}}
        <div class="flex flex-wrap items-center justify-center gap-2">
            <button type="button" wire:click="geser(-1)" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800" title="Sebelumnya">&larr;</button>
            <label style="position:relative;display:inline-block;cursor:pointer;" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                <span class="block px-3 py-1.5 text-sm font-medium text-center text-gray-900 dark:text-gray-100">{{ \Carbon\Carbon::parse($dari)->format('d-m-Y') }} &#128197;</span>
                <input type="date" wire:model.live="dari" onclick="try { this.showPicker(); } catch (e) {}" style="position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;">
            </label>
            <span class="text-sm text-gray-500">s/d</span>
            <label style="position:relative;display:inline-block;cursor:pointer;" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                <span class="block px-3 py-1.5 text-sm font-medium text-center text-gray-900 dark:text-gray-100">{{ \Carbon\Carbon::parse($sampai)->format('d-m-Y') }} &#128197;</span>
                <input type="date" wire:model.live="sampai" onclick="try { this.showPicker(); } catch (e) {}" style="position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;">
            </label>
            <button type="button" wire:click="geser(1)" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800" title="Berikutnya">&rarr;</button>
            <button type="button" wire:click="setHariIni" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800">Hari ini</button>
            <button type="button" wire:click="setBulanIni" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800">Bulan ini</button>
        </div>

        {{-- Sheet Tabs Navigation (Excel-style multiple sheets) --}}
        <div class="overflow-x-auto border-b border-gray-200 dark:border-gray-700">
            <nav class="flex space-x-1 min-w-max" aria-label="Sheets">
                @foreach ($sheets as $key => $sheet)
                    @php
                        $isActive = $key === $currentKey;
                    @endphp
                    <button
                        type="button"
                        wire:click="setActiveSheet('{{ $key }}')"
                        @class([
                            'px-4 py-2.5 text-sm font-medium rounded-t-lg border border-b-0 transition-colors whitespace-nowrap',
                            'bg-white dark:bg-gray-900 text-primary-600 dark:text-primary-400 border-gray-200 dark:border-gray-700 shadow-sm' => $isActive,
                            'bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-400 border-transparent hover:text-gray-800 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800' => ! $isActive,
                        ])
                    >
                        {{ $sheet['label'] }}
                    </button>
                @endforeach
            </nav>
        </div>

        {{-- Active Sheet Content --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm">
            @livewire($currentSheet['component'], in_array($currentKey, ['rekap-kas', 'rekap-penjualan', 'piutang-sj', 'piutang-ina', 'piutang-dyson', 'piutang-mjf', 'piutang-bk-bm', 'hutang']) ? ['dari' => $dari, 'sampai' => $sampai] : [], key('rekap-direksi-sheet-' . $currentKey))
        </div>
    </div>
</x-filament-panels::page>
