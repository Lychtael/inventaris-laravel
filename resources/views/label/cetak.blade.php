<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Aset - {{ config('app.name') }}</title>
    <style>
        /* Potret, 2 kolom seperti sheet LABEL / A4 / F4 di Excel */
        @page { size: {{ $kertas === 'F4' ? '215mm 330mm' : '210mm 297mm' }}; margin: 8mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; color: #000; }
        .toolbar { position: sticky; top: 0; background: #1f2937; color: #fff; padding: 8px 16px; display: flex; gap: 8px; align-items: center; z-index: 10; }
        .toolbar .judul { margin-right: auto; font-weight: bold; }
        .toolbar button, .toolbar a { background: #fff; color: #111; border: 0; padding: 6px 12px; border-radius: 4px; font-size: 10pt; text-decoration: none; cursor: pointer; }
        .lembar { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; padding: 4mm; }
        .label { border: 1px solid #000; height: 34mm; display: flex; gap: 2mm; padding: 2mm; break-inside: avoid; page-break-inside: avoid; overflow: hidden; }
        .qr { width: 29mm; height: 29mm; flex: none; }
        .qr svg { width: 100%; height: 100%; }
        .isi { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: space-between; }
        .instansi { font-size: 6.5pt; font-weight: bold; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; border-bottom: 1px solid #000; padding-bottom: 0.5mm; }
        .nama { font-size: 8pt; font-weight: bold; line-height: 1.15; max-height: 2.3em; overflow: hidden; }
        .kotak { display: flex; flex-wrap: nowrap; }
        .kotak span { border: 1px solid #000; margin-left: -1px; padding: 0 1mm; font-size: 7.5pt; text-align: center; min-width: 4.5mm; }
        .kotak span.akhir { font-weight: bold; margin-left: 1mm; }
        .keterangan { font-size: 6pt; color: #333; }
        @media print { .toolbar { display: none; } .lembar { padding: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="judul">{{ $barang->count() }} label &middot; kertas {{ $kertas }} potret</span>
        @if ($barang->isNotEmpty())
            <button type="button" onclick="window.print()">Cetak</button>
            <form method="POST" action="{{ route('label.tandai') }}" onsubmit="return confirm('Tandai {{ $barang->count() }} aset ini sudah dilabel?')">
                @csrf
                @foreach ($barang as $b)
                    <input type="hidden" name="ids[]" value="{{ $b->id }}">
                @endforeach
                <button type="submit">Tandai Sudah Dilabel</button>
            </form>
        @endif
        <a href="{{ route('label.index') }}">Kembali</a>
    </div>

    <div class="lembar">
        @forelse ($barang as $b)
            @php
                $kodeLokasi = array_filter(explode('.', (string) $b->dinas?->kode_lokasi), 'strlen');
                $kodeBarang = array_filter(explode('.', (string) $b->kode_barang), 'strlen');
            @endphp
            <div class="label">
                <div class="qr" data-qr="{{ $b->urlLabel() }}"></div>
                <div class="isi">
                    <div class="instansi">{{ config('inventaris.pemerintah') }} &middot; {{ $b->dinas->nama_dinas ?? '' }}</div>
                    <div class="nama">{{ $b->nama_barang }}@if ($b->merk_type) / {{ $b->merk_type }}@endif</div>
                    <div class="kotak" title="Kode lokasi dan tahun perolehan">
                        @forelse ($kodeLokasi as $segmen)
                            <span>{{ $segmen }}</span>
                        @empty
                            <span>kode lokasi belum diisi</span>
                        @endforelse
                        <span class="akhir">{{ $b->tahun_pembelian ?? '-' }}</span>
                    </div>
                    <div class="kotak" title="Kode barang dan register">
                        @forelse ($kodeBarang as $segmen)
                            <span>{{ $segmen }}</span>
                        @empty
                            <span>tanpa kode</span>
                        @endforelse
                        <span class="akhir">{{ $b->register ?? '-' }}</span>
                    </div>
                    <div class="keterangan">{{ $b->lokasi->nama_lokasi ?? '' }}</div>
                </div>
            </div>
        @empty
            <p>Tidak ada aset sesuai filter.</p>
        @endforelse
    </div>

    {{-- Pembuat QR di browser (tanpa dependensi server) --}}
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
    <script>
        document.querySelectorAll('.qr[data-qr]').forEach(function (el) {
            if (typeof qrcode === 'undefined') {
                el.textContent = 'QR gagal dimuat (perlu internet)';
                el.style.fontSize = '6pt';
                return;
            }
            const qr = qrcode(0, 'M');
            qr.addData(el.dataset.qr);
            qr.make();
            el.innerHTML = qr.createSvgTag({ cellSize: 2, margin: 0, scalable: true });
        });
    </script>
</body>
</html>
