<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Daftar Nota Belum Lunas --}}
        <div class="lg:col-span-1 space-y-4">
            <x-filament::section>
                <x-slot name="heading">Nota Belum Lunas</x-slot>

                <div class="space-y-3">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nomor nota / supplier..."
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                    />

                    <div class="divide-y divide-gray-200 dark:divide-gray-800 max-h-[60vh] overflow-y-auto">
                        @forelse ($this->daftarNota as $nota)
                            @php
                                $sisa = app(\App\Services\PembelianPelunasanService::class)->sisaTagihan($nota);
                                $isSelected = $selectedNota?->id === $nota->id;
                            @endphp
                            <button
                                type="button"
                                wire:click="selectNota({{ $nota->id }})"
                                class="w-full text-left p-3 transition hover:bg-gray-50 dark:hover:bg-gray-800/50 {{ $isSelected ? 'bg-primary-50 dark:bg-primary-950/30 border-l-4 border-primary-500' : '' }}"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-sm text-gray-900 dark:text-white">{{ $nota->nomor_nota }}</span>
                                    <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($nota->tanggal)->format('d M Y') }}</span>
                                </div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">{{ $nota->supplier_name ?: '-' }}</div>
                                <div class="text-xs font-medium text-danger-600 dark:text-danger-400 mt-1">
                                    Sisa: Rp {{ number_format($sisa, 0, ',', '.') }}
                                </div>
                            </button>
                        @empty
                            <div class="py-6 text-center text-sm text-gray-500">
                                Tidak ada nota pembelian yang perlu dilunasi.
                            </div>
                        @endforelse
                    </div>
                </div>
            </x-filament::section>
        </div>

        {{-- Form Pelunasan --}}
        <div class="lg:col-span-2">
            @if ($selectedNota)
                @php
                    $service = app(\App\Services\PembelianPelunasanService::class);
                    $terbayar = $service->totalTerbayar($selectedNota);
                    $sisa = $service->sisaTagihan($selectedNota);
                @endphp
                <x-filament::section>
                    <x-slot name="heading">
                        Pelunasan: {{ $selectedNota->nomor_nota }} ({{ $selectedNota->supplier_name }})
                    </x-slot>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 p-4 rounded-lg bg-gray-50 dark:bg-gray-900/50">
                        <div>
                            <div class="text-xs text-gray-500">Grand Total</div>
                            <div class="text-base font-bold text-gray-900 dark:text-white">
                                Rp {{ number_format((float) $selectedNota->grand_total, 0, ',', '.') }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Sudah Dibayar</div>
                            <div class="text-base font-bold text-success-600 dark:text-success-400">
                                Rp {{ number_format($terbayar, 0, ',', '.') }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Sisa Tagihan</div>
                            <div class="text-base font-bold text-danger-600 dark:text-danger-400">
                                Rp {{ number_format($sisa, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    @if ($sisa > 0)
                        <form wire:submit="proses" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Metode Pembayaran</label>
                                <select
                                    wire:model.live="metode_pembayaran"
                                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                                >
                                    <option value="TUNAI">Tunai</option>
                                    <option value="TRANSFER">Transfer</option>
                                    <option value="TUNAI & TRANSFER">Tunai & Transfer</option>
                                </select>
                            </div>

                            @if ($metode_pembayaran === 'TRANSFER' || $metode_pembayaran === 'TUNAI & TRANSFER')
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Rekening Perusahaan</label>
                                    <select
                                        wire:model="rekening_perusahaan_id"
                                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                                    >
                                        <option value="">-- Pilih Rekening --</option>
                                        @foreach ($this->daftarRekening as $rek)
                                            <option value="{{ $rek->id }}">{{ $rek->nama_rekening }} ({{ $rek->no_rekening }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            @if ($metode_pembayaran === 'TUNAI & TRANSFER')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nominal Tunai</label>
                                        <input
                                            type="number"
                                            wire:model="nominal_tunai"
                                            min="0"
                                            step="1"
                                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nominal Transfer</label>
                                        <input
                                            type="number"
                                            wire:model="nominal_transfer"
                                            min="0"
                                            step="1"
                                            class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                                        />
                                    </div>
                                </div>
                            @else
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nominal Pelunasan</label>
                                    <input
                                        type="number"
                                        wire:model="nominal"
                                        min="1"
                                        max="{{ $sisa }}"
                                        step="1"
                                        class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                                    />
                                </div>
                            @endif

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan (Opsional)</label>
                                <textarea
                                    wire:model="keterangan"
                                    rows="2"
                                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm"
                                ></textarea>
                            </div>

                            <div class="flex justify-end">
                                <x-filament::button type="submit" color="primary">
                                    Simpan Pelunasan
                                </x-filament::button>
                            </div>
                        </form>
                    @else
                        <div class="p-4 rounded-lg bg-success-50 dark:bg-success-950/30 text-success-700 dark:text-success-300 text-sm font-medium">
                            Nota pembelian ini sudah lunas.
                        </div>
                    @endif
                </x-filament::section>
            @else
                <x-filament::section>
                    <div class="py-12 text-center text-sm text-gray-500">
                        Pilih nota pembelian dari daftar di sebelah kiri untuk melakukan pelunasan.
                    </div>
                </x-filament::section>
            @endif
        </div>
    </div>
</x-filament-panels::page>
