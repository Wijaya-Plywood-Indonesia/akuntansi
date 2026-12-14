<?php

namespace App\Http\Controllers;

use App\Filament\Pages\RekapDireksiPage;
use App\Filament\Resources\Pembelians\PembeliansResource;
use App\Filament\Resources\Penjualans\PenjualanResource;
use App\Models\JurnalLampiran;
use App\Models\Pembelian;
use App\Models\Penjualan;
use Illuminate\Http\Request;
use App\Models\JurnalUmum;
use App\Support\NomorJurnalBulanan;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman nota (read-only) untuk klik baris di Rekap Direksi:
 * foto lampiran + isi jurnal untuk satu nomor jurnal internal.
 */
class RekapDireksiNotaController extends Controller
{
    public function show(Request $request, int $jurnal)
    {
        abort_unless(RekapDireksiPage::canAccess(), 403);

        // Utamakan halaman detail aslinya (Pembelian / Penjualan) berdasarkan nomor dokumen.
        $doc = trim((string) $request->query('doc'));
        if ($doc !== '') {
            $pembelian = Pembelian::whereRaw('LOWER(nomor_nota) = ?', [mb_strtolower($doc)])->first();
            if ($pembelian) {
                return redirect(PembeliansResource::getUrl('view', ['record' => $pembelian->getKey()]));
            }
            $penjualan = Penjualan::whereRaw('LOWER(no_nota) = ?', [mb_strtolower($doc)])->first();
            if ($penjualan) {
                return redirect(PenjualanResource::getUrl('view', ['record' => $penjualan->getKey()]));
            }
        }

        $baris = JurnalUmum::where('jurnal', $jurnal)->orderBy('id')->get();
        abort_if($baris->isEmpty(), 404, 'Jurnal tidak ditemukan');

        $foto = collect(JurnalLampiran::where('jurnal', $jurnal)->first()?->paths ?? [])
            ->map(fn ($p) => Storage::disk('public')->url($p))
            ->all();

        // Jurnal besar (banyak baris): tampilkan hanya baris milik nama yang sama dengan baris yang diklik.
        $total = $baris->count();
        $tandai = (int) $request->query('baris');
        $disaring = false;
        if ($tandai && ! $request->boolean('semua')) {
            $acuan = $baris->firstWhere('id', $tandai);
            if ($acuan && $total > 1) {
                $nm = mb_strtolower(trim((string) $acuan->nama));
                $sama = $baris->filter(fn ($b) => mb_strtolower(trim((string) $b->nama)) === $nm)->values();
                if ($sama->count() < $total) {
                    $baris = $sama;
                    $disaring = true;
                }
            }
        }

        // Jurnal lain dengan nomor dokumen yang sama (mis. jurnal pelunasannya), bukan dokumen umum.
        $lain = collect();
        $d = trim((string) ($doc ?? ''));
        if ($d !== '' && ! in_array(mb_strtolower($d), ['beban', 'hutang', 'piutang'], true)) {
            $lain = JurnalUmum::whereRaw('LOWER(`no-dokumen`) = ?', [mb_strtolower($d)])
                ->where('jurnal', '!=', $jurnal)->orderBy('tgl')->orderBy('id')->get();
        }

        return view('rekap-direksi.nota', [
            'lain' => $lain,
            'tandai' => $tandai,
            'disaring' => $disaring,
            'total' => $total,
            'no' => NomorJurnalBulanan::tampil($jurnal),
            'baris' => $baris,
            'foto' => $foto,
        ]);
    }
}
