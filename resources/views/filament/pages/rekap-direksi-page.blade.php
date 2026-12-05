<x-filament-panels::page>
    @php
        $sheets = $this->getSheets();
        $currentKey = array_key_exists($activeSheet, $sheets) ? $activeSheet : 'rekap-kas';
        $currentSheet = $sheets[$currentKey];
    @endphp

    <div class="space-y-4">
        {{-- Tanggal global (berlaku untuk semua tab) --}}
        <div class="flex items-center justify-center gap-2">
            <button type="button" wire:click="geserTanggal(-1)" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800" title="Hari sebelumnya">&larr;</button>
            <input type="date" wire:model.live="tanggal" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-sm text-center font-medium">
            <button type="button" wire:click="geserTanggal(1)" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800" title="Hari berikutnya">&rarr;</button>
            <button type="button" wire:click="$set('tanggal', '{{ now()->format('Y-m-d') }}')" class="rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800">Hari ini</button>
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
            @livewire($currentSheet['component'], in_array($currentKey, ['rekap-kas', 'rekap-penjualan']) ? ['tanggal' => $tanggal] : [], key('rekap-direksi-sheet-' . $currentKey))
        </div>
    </div>
</x-filament-panels::page>
