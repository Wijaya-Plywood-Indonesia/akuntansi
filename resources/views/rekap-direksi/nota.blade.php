<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nota jurnal {{ $no }}</title>
<style>
  :root { --bg:#f9fafb; --card:#fff; --tx:#111827; --mut:#6b7280; --line:#e5e7eb; --hd:#f3f4f6; }
  @media (prefers-color-scheme: dark) { :root { --bg:#0b0f19; --card:#111827; --tx:#f3f4f6; --mut:#9ca3af; --line:#1f2937; --hd:#1f2937; } }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--bg); color:var(--tx); font:14px/1.5 system-ui,sans-serif; padding:16px; }
  .wrap { max-width:960px; margin:0 auto; display:flex; flex-direction:column; gap:16px; }
  .card { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:16px; }
  h1 { font-size:18px; margin:0 0 4px; } h2 { font-size:15px; margin:0 0 10px; }
  .mut { color:var(--mut); }
  table { width:100%; border-collapse:collapse; }
  th,td { text-align:left; padding:6px 8px; border-bottom:1px solid var(--line); vertical-align:top; word-break:break-word; }
  th { background:var(--hd); font-size:12px; text-transform:uppercase; }
  .r { text-align:right; font-variant-numeric:tabular-nums; }
  .fotos { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:10px; }
  .fotos img { width:100%; border-radius:8px; border:1px solid var(--line); display:block; }
  button { padding:6px 14px; border-radius:8px; border:1px solid var(--line); background:var(--card); color:var(--tx); cursor:pointer; }
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
      <div>
        <h1>Nota · No. Jurnal {{ $no }}</h1>
        <div class="mut">{{ $baris->first()->tgl->format('d-m-Y') }} · {{ $baris->first()->{'no-dokumen'} ?? '' }}</div>
      </div>
      <button onclick="window.close()">Tutup</button>
    </div>
  </div>

  <div class="card">
    <h2>Foto nota</h2>
    @if (count($foto))
      <div class="fotos">
        @foreach ($foto as $u)
          <a href="{{ $u }}" target="_blank"><img src="{{ $u }}" alt="Foto nota" loading="lazy"></a>
        @endforeach
      </div>
    @else
      <div class="mut">Belum ada foto yang dilampirkan untuk jurnal ini.</div>
    @endif
  </div>

  <div class="card">
    <h2>Isi jurnal</h2>
    <div class="mut" style="margin-bottom:8px">Nota ini dicatat langsung lewat Jurnal Umum (bukan dari menu Pembelian/Penjualan), jadi rinciannya hanya berupa jurnal.</div>
    @if ($disaring)
      <div class="mut" style="margin-bottom:8px">Jurnal ini berisi {{ $total }} baris. Yang ditampilkan hanya baris atas nama yang sama ({{ $baris->count() }} baris). <a href="{{ request()->fullUrlWithQuery(['semua' => 1]) }}" style="color:inherit;text-decoration:underline">Tampilkan semua</a></div>
    @endif
    <table>
      <thead><tr><th>Akun</th><th>Nama</th><th>Keterangan</th><th>D/K</th><th class="r">Nilai</th></tr></thead>
      <tbody>
      @foreach ($baris as $b)
        @php
          $n = strtolower((string) $b->hit_kbk) === 'b' ? $b->banyak * $b->harga : (strtolower((string) $b->hit_kbk) === 'm' ? $b->m3 * $b->harga : $b->harga);
        @endphp
        <tr @if ($b->id === $tandai) style="outline:2px solid #f59e0b;outline-offset:-2px" @endif>
          <td>{{ $b->no_akun }} {{ $b->nama_akun }}</td>
          <td>{{ $b->nama }}</td>
          <td class="mut">{{ $b->keterangan }}</td>
          <td>{{ strtolower($b->map) === 'd' ? 'Debit' : 'Kredit' }}</td>
          <td class="r">{{ number_format($n, 0, ',', '.') }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @if ($lain->count())
  <div class="card">
    <h2>Jurnal lain dengan nota yang sama</h2>
    <table>
      <thead><tr><th>Tgl</th><th>No. Jurnal</th><th>Akun</th><th>Nama</th><th>Keterangan</th><th>D/K</th><th class="r">Nilai</th></tr></thead>
      <tbody>
      @foreach ($lain as $b)
        @php $n = strtolower((string) $b->hit_kbk) === 'b' ? $b->banyak * $b->harga : (strtolower((string) $b->hit_kbk) === 'm' ? $b->m3 * $b->harga : $b->harga); @endphp
        <tr>
          <td>{{ $b->tgl->format('d-m-y') }}</td>
          <td>{{ \App\Support\NomorJurnalBulanan::tampil($b->jurnal) }}</td>
          <td>{{ $b->no_akun }} {{ $b->nama_akun }}</td>
          <td>{{ $b->nama }}</td>
          <td class="mut">{{ $b->keterangan }}</td>
          <td>{{ strtolower($b->map) === 'd' ? 'Debit' : 'Kredit' }}</td>
          <td class="r">{{ number_format($n, 0, ',', '.') }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
</body>
</html>
