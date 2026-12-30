<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPenjualan;
use App\Models\Pembeli;
use App\Models\Penjualan;
use App\Models\RekeningPerusahaan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PenjualanApiController extends Controller
{
    /**
     * Store atau update penjualan dari ERP.
     * Header: X-API-KEY
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Autentikasi API Key
        $expectedKey = (string) config('services.erp.key');
        $givenKey = (string) $request->header('X-API-KEY');

        if ($expectedKey === '' || !hash_equals($expectedKey, $givenKey)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid API Key',
            ], 401);
        }

        // 2. Validasi input
        $validated = $request->validate([
            'akuntansi_id' => 'nullable|integer',
            'no_nota' => 'required|string|max:100',
            'tanggal' => 'required|date',
            'nama_customer' => 'required|string|max:255',
            'alamat' => 'nullable|string',
            'npwp' => 'nullable|string|max:100',
            'telepon' => 'nullable|string|max:50',
            'metode_pembayaran' => 'required|string', // TUNAI, TRANSFER, COD, etc
            'jenis_transaksi' => 'nullable|string',   // BAYAR_DIMUKA, COD, DP
            'bank' => 'nullable|string|max:100',
            'no_rekening' => 'nullable|string|max:100',
            'kendaraan' => 'nullable|string|max:100',
            'plat_kendaraan' => 'nullable|string|max:100',
            'nama_sopir' => 'nullable|string|max:100',
            'sub_total' => 'nullable|numeric|min:0',
            'ppn_persen' => 'nullable|numeric|min:0',
            'ppn_nominal' => 'nullable|numeric|min:0',
            'ongkir' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'bayar' => 'nullable|numeric|min:0',
            'kembalian' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
            'keterangan_pembayaran' => 'nullable|string',
            'status_transaksi' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.nama_barang' => 'required|string',
            'items.*.kategori_barang' => 'nullable|string|max:50',
            'items.*.barang_id' => 'nullable|integer',
            'items.*.satuan' => 'nullable|string|max:50',
            'items.*.qty' => 'required|numeric|min:0',
            'items.*.m3' => 'nullable|numeric|min:0',
            'items.*.hitung_dari' => 'nullable|string', // qty | kubikasi
            'items.*.mm' => 'nullable|string|max:150',
            'items.*.harga_awal' => 'nullable|numeric|min:0',
            'items.*.harga_jual' => 'required|numeric|min:0',
            'items.*.potongan' => 'nullable|numeric|min:0',
            'items.*.subtotal' => 'required|numeric|min:0',
            'items.*.keterangan' => 'nullable|string',
        ]);

        try {
            $penjualan = DB::transaction(function () use ($validated) {
                // Cari atau buat master customer / pembeli
                $namaCustomer = trim($validated['nama_customer']);
                $pembeli = Pembeli::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($namaCustomer)])->first();

                if ($pembeli) {
                    $pembeliUpdated = false;
                    if (!empty($validated['alamat']) && (empty($pembeli->alamat) || $pembeli->alamat !== $validated['alamat'])) {
                        $pembeli->alamat = $validated['alamat'];
                        $pembeliUpdated = true;
                    }
                    if (!empty($validated['npwp']) && (empty($pembeli->npwp) || $pembeli->npwp !== $validated['npwp'])) {
                        $pembeli->npwp = $validated['npwp'];
                        $pembeliUpdated = true;
                    }
                    if (!empty($validated['telepon']) && (empty($pembeli->telepon) || $pembeli->telepon !== $validated['telepon'])) {
                        $pembeli->telepon = $validated['telepon'];
                        $pembeliUpdated = true;
                    }
                    if ($pembeliUpdated) {
                        $pembeli->save();
                    }
                } else {
                    $pembeli = Pembeli::create([
                        'nama' => $namaCustomer,
                        'alamat' => $validated['alamat'] ?? null,
                        'npwp' => $validated['npwp'] ?? null,
                        'telepon' => $validated['telepon'] ?? null,
                    ]);
                }

                // Rekening check jika transfer
                $bank = $validated['bank'] ?? null;
                $noRekening = $validated['no_rekening'] ?? null;
                if (!$bank && $noRekening) {
                    $rek = RekeningPerusahaan::where('no_rekening', $noRekening)->first();
                    $bank = $rek?->nama_bank;
                }

                $user = User::first();
                $userId = $user ? $user->id : 1;

                // Cek apakah penjualan sudah ada (prioritaskan akuntansi_id jika ada agar tidak duplikat saat no_nota di-rename)
                $penjualan = null;
                if (!empty($validated['akuntansi_id'])) {
                    $penjualan = Penjualan::find($validated['akuntansi_id']);
                }
                if (!$penjualan) {
                    $penjualan = Penjualan::where('no_nota', $validated['no_nota'])->first();
                }

                // Normalize metode_pembayaran: Akuntansi hanya mengenal TUNAI atau TRANSFER.
                // ERP bisa mengirim 'Tunai', 'Transfer', 'TUNAI', 'TRANSFER', atau nilai lain.
                $metode = strtoupper($validated['metode_pembayaran']);
                if (str_contains($metode, 'TRANSFER')) {
                    $metodeBayar = 'TRANSFER';
                } else {
                    // Tunai, Cek / Giro, atau apapun lain → TUNAI
                    $metodeBayar = 'TUNAI';
                }

                // Tentukan jenis_transaksi dari payload.
                // Semua penjualan dari ERP masuk sebagai COD (Piutang), sehingga:
                //   - bayar tetap 0 saat create; uang masuk via menu Pelunasan.
                //   - Untuk update (re-sync), jangan timpa bayar yang sudah ada.
                $jenisTransaksi = strtoupper($validated['jenis_transaksi'] ?? 'COD');
                $isCodOrDp = in_array($jenisTransaksi, ['COD', 'DP'], true);

                $dataHeader = [
                    'no_nota' => $validated['no_nota'],
                    'tanggal' => $validated['tanggal'],
                    'nama_customer' => $validated['nama_customer'],
                    'pembeli_id' => $pembeli->id,
                    'is_member' => false,
                    'alamat' => $validated['alamat'] ?? null,
                    'metode_pembayaran' => $metodeBayar,
                    'jenis_transaksi' => $jenisTransaksi,
                    'bank' => $bank,
                    'no_rekening' => $noRekening,
                    'kendaraan' => $validated['kendaraan'] ?? null,
                    'plat_kendaraan' => $validated['plat_kendaraan'] ?? null,
                    'nama_sopir' => $validated['nama_sopir'] ?? null,
                    'sub_total' => $validated['sub_total'] ?? $validated['total'],
                    'ppn_persen' => $validated['ppn_persen'] ?? 0,
                    'ppn_nominal' => $validated['ppn_nominal'] ?? 0,
                    'ongkir' => $validated['ongkir'] ?? 0,
                    'total' => $validated['total'],
                    // COD/DP: bayar hanya boleh berubah lewat menu Pelunasan, bukan dari sync.
                    // Untuk data baru, bayar = 0. Untuk update, pertahankan nilai bayar yang ada.
                    'bayar' => ($isCodOrDp && $penjualan)
                        ? (float) $penjualan->bayar
                        : ($isCodOrDp ? 0 : ($validated['bayar'] ?? 0)),
                    'kembalian' => $isCodOrDp ? 0 : ($validated['kembalian'] ?? 0),
                    'keterangan' => $validated['keterangan'] ?? null,
                    'keterangan_pembayaran' => $validated['keterangan_pembayaran'] ?? null,
                    'status_transaksi' => $validated['status_transaksi'] ?? 'BELUM DIBAYAR',
                    'user_id' => $penjualan ? $penjualan->user_id : $userId,
                    'validated_by' => null,
                ];

                if ($penjualan) {
                    // Re-sync: hanya update detail barang dan informasi total/pembayaran.
                    // Jangan timpa Informasi Nota (tanggal, no_nota, customer, alamat, keterangan)
                    // maupun validated_by dan status_transaksi yang sudah divalidasi.
                    unset(
                        $dataHeader['no_nota'],
                        $dataHeader['tanggal'],
                        $dataHeader['nama_customer'],
                        $dataHeader['pembeli_id'],
                        $dataHeader['is_member'],
                        $dataHeader['alamat'],
                        $dataHeader['keterangan'],
                        $dataHeader['validated_by']
                    );
                    if ($penjualan->validated_by) {
                        unset($dataHeader['status_transaksi']);
                    }
                    $penjualan->update($dataHeader);
                    // Hapus detail lama untuk digantikan detail baru
                    $penjualan->details()->delete();
                } else {
                    $penjualan = Penjualan::create($dataHeader);
                }

                // Simpan item detail
                foreach ($validated['items'] as $item) {
                    $barangId = $item['barang_id'] ?? null;

                    // Jika barang_id belum ada, cari via resolver barang
                    if (!$barangId && !empty($item['nama_barang'])) {
                        $barang = $this->resolveBarangByName(
                            $item['nama_barang'],
                            $item['kategori_barang'] ?? null
                        );
                        if ($barang) {
                            $barangId = $barang->id;
                        }
                    }

                    // Default hit_kbk adalah 'banyak' ('b') kecuali dipilih 'm3' ('m')
                    $hitKbk = $item['hit_kbk'] ?? (($item['hitung_dari'] ?? '') === 'm3' ? 'm' : 'b');
                    $hitungDari = ($hitKbk === 'm') ? 'm3' : 'qty';

                    DetailPenjualan::create([
                        'penjualan_id' => $penjualan->id,
                        'barang_id' => $barangId,
                        'kategori_barang' => $item['kategori_barang'] ?? null,
                        'nama_barang' => $item['nama_barang'],
                        'satuan' => $item['satuan'] ?? 'pcs',
                        'qty' => $item['qty'],
                        'kubikasi' => $item['m3'] ?? 0,
                        'hitung_dari' => $hitungDari,
                        'mm' => filled($item['mm'] ?? null) ? mb_substr(trim((string) $item['mm']), 0, 150) : null,
                        'harga_awal' => $item['harga_awal'] ?? $item['harga_jual'],
                        'harga_jual' => $item['harga_jual'],
                        'potongan' => $item['potongan'] ?? 0,
                        'subtotal' => $item['subtotal'],
                        'keterangan' => $item['keterangan'] ?? null,
                    ]);
                }

                return $penjualan;
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Penjualan berhasil disimpan di web Akuntansi',
                'data' => [
                    'id' => $penjualan->id,
                    'no_nota' => $penjualan->no_nota,
                    'total' => $penjualan->total,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('PenjualanApiController error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan penjualan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper untuk menyelesaikan nama_barang ke Model Barang berdasarkan kategori.
     */
    protected function resolveBarangByName(string $rawNama, ?string $kategoriBarang = null): ?Barang
    {
        $clean = trim(preg_replace('/\s+/', ' ', $rawNama));
        if ($clean === '') {
            return null;
        }

        $kategori = strtolower(trim((string) $kategoriBarang));

        // 1. Exact match
        $barang = Barang::where('nama_barang', $clean)->first();
        if ($barang) {
            return $barang;
        }

        // 1b. Log Core (contoh: "Log Core 130", "Log Core - 130 cm - Sengon", "logcore 260")
        $isLogCore = str_contains($kategori, 'log') || (bool) preg_match('/\blog\s*[_-]?\s*core\b/i', $clean);
        if ($isLogCore) {
            if (preg_match('/\b130\b/', $clean)) {
                $foundLogCore = Barang::where('nama_barang', 'logcore 130')
                    ->orWhere('kode_barang', 'logcore 130')
                    ->orWhere('nama_barang', 'like', '%logcore%130%')
                    ->first();
                if ($foundLogCore) {
                    return $foundLogCore;
                }
            }

            if (preg_match('/\b260\b/', $clean)) {
                $foundLogCore = Barang::where('nama_barang', 'logcore 260')
                    ->orWhere('kode_barang', 'logcore 260')
                    ->orWhere('nama_barang', 'like', '%logcore%260%')
                    ->first();
                if ($foundLogCore) {
                    return $foundLogCore;
                }
            }

            $fallbackLogCore = Barang::where('nama_barang', 'like', '%logcore%')->first();
            if ($fallbackLogCore) {
                return $fallbackLogCore;
            }
        }

        // 2. Plywood ERP (contoh: "Plywood - 18 mm - Meranti - KW BETTER" atau "18 mm KW BETTER")
        // Lewati jika kategori bukan plywood atau memiliki dimensi P x L x T (Veneer)
        $hasVeneerDim = (bool) preg_match('/\d+\s*(?:mm)?\s*x\s*\d+\s*(?:mm)?\s*x\s*\d+(?:\.\d+)?\s*(?:mm)?/i', $clean);
        $isVeneer = str_contains($kategori, 'veneer') || stripos($clean, 'veneer') !== false || $hasVeneerDim;
        $isPlywoodFormat = !$isVeneer && (
            str_contains($kategori, 'plywood')
            || stripos($clean, 'plywood') !== false
            || preg_match('/\b\d+(?:\.\d+)?\s*mm\b/i', $clean)
        );
        if ($isPlywoodFormat) {
            preg_match('/(\d+(?:\.\d+)?)\s*mm/i', $clean, $mThick);
            $tebal = $mThick[1] ?? '';

            $kodeKayu = 'm'; // default meranti
            if (stripos($clean, 'sengon') !== false) {
                $kodeKayu = 's';
            }

            $grade = '';
            if (stripos($clean, 'better') !== false) {
                $grade = 'better';
            } elseif (stripos($clean, 'uty') !== false || stripos($clean, 'utility') !== false) {
                $grade = 'uty';
            } elseif (stripos($clean, 'fm') !== false) {
                $grade = 'fm';
            } elseif (stripos($clean, 'pg') !== false) {
                $grade = 'pg';
            } elseif (preg_match('/\baj\b/i', $clean)) {
                $grade = 'aj';
            } elseif (preg_match('/(?:kw|grade)\s*([a-zA-Z0-9]+)/i', $clean, $mGr)) {
                $grade = strtolower($mGr[1]);
            }

            // Cek apakah ada penanda "lokal" / "local"
            $isLokal = (stripos($clean, 'lokal') !== false || stripos($clean, 'local') !== false);

            if ($tebal !== '' && $grade !== '') {
                // Pola target berdasarkan ada/tidaknya kata 'lokal'/'local'
                // Contoh: "9m better lokal" vs "9m better"
                if ($isLokal) {
                    $targetPattern = "{$tebal}{$kodeKayu} {$grade} lokal";
                    $fallbackPattern = "{$tebal}{$kodeKayu} {$grade}";
                } else {
                    $targetPattern = "{$tebal}{$kodeKayu} {$grade}";
                    $fallbackPattern = "{$tebal}{$kodeKayu} {$grade} lokal";
                }

                $foundPlywood = Barang::where('nama_barang', $targetPattern)
                    ->orWhere('nama_barang', 'like', "{$targetPattern}%")
                    ->orWhere('nama_barang', $fallbackPattern)
                    ->orWhere('nama_barang', 'like', "{$fallbackPattern}%")
                    ->orderByRaw("
                        CASE 
                            WHEN LOWER(nama_barang) = ? THEN 1
                            WHEN LOWER(nama_barang) LIKE ? THEN 2
                            WHEN LOWER(nama_barang) = ? THEN 3
                            WHEN LOWER(nama_barang) LIKE ? THEN 4
                            ELSE 5
                        END
                    ", [
                        strtolower($targetPattern),
                        strtolower($targetPattern) . '%',
                        strtolower($fallbackPattern),
                        strtolower($fallbackPattern) . '%',
                    ])
                    ->first();

                if ($foundPlywood) {
                    return $foundPlywood;
                }
            } elseif ($tebal !== '') {
                // Fallback berdasarkan tebal saja jika ada
                $foundByThick = Barang::where('nama_barang', 'like', "{$tebal}{$kodeKayu}%")
                    ->orWhere('nama_barang', 'like', "{$tebal}mm%")
                    ->first();
                if ($foundByThick) {
                    return $foundByThick;
                }
            }
        }

        // 3. Veneer ERP (contoh: "Veneer Jadi - 244mm x 122mm x 0.5mm - Sengon - KW 1")
        // atau format yang memiliki dimensi P x L x T
        if ($isVeneer) {
            $tipe = 'Jadi';
            if (stripos($clean, 'kering') !== false) {
                $tipe = 'Kering';
            } elseif (stripos($clean, 'basah') !== false) {
                $tipe = 'Basah';
            }

            // Ekstrak dimensi (panjang x lebar x tebal)
            preg_match('/(\d+)\s*(?:mm)?\s*x\s*(\d+)\s*(?:mm)?\s*x\s*(\d+(?:\.\d+)?)\s*(?:mm)?/i', $clean, $mDim);
            $p = $mDim[1] ?? '';
            $l = $mDim[2] ?? '';
            $t = $mDim[3] ?? '';

            // Kode Jenis Kayu di Akuntansi: S = Sengon, M = Meranti, WR = Waru, MH = Mahoni, J = Jabon
            $kodeKayu = 'S';
            if (stripos($clean, 'meranti') !== false) {
                $kodeKayu = 'M';
            } elseif (stripos($clean, 'waru') !== false) {
                $kodeKayu = 'WR';
            } elseif (stripos($clean, 'mahoni') !== false) {
                $kodeKayu = 'MH';
            } elseif (stripos($clean, 'jabon') !== false) {
                $kodeKayu = 'J';
            }

            // Ekstrak Grade: KW 1 -> grade 1, KW 2 -> grade 2, atau kode grade standalone (BTR, B2B, B1, AF, UTY)
            $gradeStr = '';
            if (preg_match('/(?:kw|grade)\s*([a-zA-Z0-9]+)/i', $clean, $mGrade)) {
                $gradeStr = $mGrade[1];
            } elseif (preg_match('/\b(BTR|B2B|B1|AF|UTY)\b/i', $clean, $mGrade)) {
                $gradeStr = strtoupper($mGrade[1]);
            }

            $qVeneer = Barang::query()
                ->where('nama_barang', 'like', "Veneer {$tipe}%");

            if ($p !== '' && $l !== '' && $t !== '') {
                $dimPattern = "{$p}x{$l}x{$t}mm";
                $qVeneer->where('nama_barang', 'like', "%{$dimPattern}%");
            }

            if ($kodeKayu !== '') {
                $qVeneer->where('nama_barang', 'like', "% {$kodeKayu} %");
            }

            if ($gradeStr !== '') {
                $qVeneer->where(function ($sub) use ($gradeStr) {
                    $sub->where('nama_barang', 'like', "%grade {$gradeStr}%")
                        ->orWhere('nama_barang', 'like', "% {$gradeStr}");
                });
            }

            $foundVeneer = $qVeneer->first();
            if ($foundVeneer) {
                return $foundVeneer;
            }

            // Fallback veneer jika dimensi tidak full cocok: cari dengan kata kunci fleksibel
            $fallbackVeneer = Barang::where('nama_barang', 'like', "Veneer {$tipe}%")
                ->when($t !== '', fn ($q) => $q->where('nama_barang', 'like', "%{$t}mm%"))
                ->when($gradeStr !== '', fn ($q) => $q->where(function ($sub) use ($gradeStr) {
                    $sub->where('nama_barang', 'like', "%grade {$gradeStr}%")
                        ->orWhere('nama_barang', 'like', "% {$gradeStr}");
                }))
                ->first();

            if ($fallbackVeneer) {
                return $fallbackVeneer;
            }
        }

        // 4. Like match biasa
        $barang = Barang::where('nama_barang', 'like', $clean)->first();
        if ($barang) {
            return $barang;
        }

        // 5. Loose word matching
        $loose = '%' . str_replace(' ', '%', $clean) . '%';
        $barang = Barang::where('nama_barang', 'like', $loose)->first();
        if ($barang) {
            return $barang;
        }

        // 6. Substring fallback
        return Barang::where('nama_barang', 'like', "%{$clean}%")->first();
    }
}