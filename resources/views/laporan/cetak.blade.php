<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul_halaman }} - {{ config('app.name') }}</title>
    <style>
        /* F4/Folio = 215 x 330 mm, A4 = 210 x 297 mm; laporan inventaris selalu lanskap */
        @page { size: {{ $kertas === 'A4' ? '297mm 210mm' : '330mm 215mm' }}; margin: 10mm 8mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #000; margin: 0; }
        .toolbar { position: sticky; top: 0; background: #1f2937; color: #fff; padding: 8px 16px; display: flex; gap: 8px; align-items: center; z-index: 10; }
        .toolbar a, .toolbar button { background: #fff; color: #111; border: 0; padding: 6px 12px; border-radius: 4px; font-size: 10pt; text-decoration: none; cursor: pointer; }
        .toolbar .judul { margin-right: auto; font-weight: bold; }
        .dokumen { padding: 12px 16px; }
        .dokumen + .dokumen { break-before: page; page-break-before: always; }
        .kop { text-align: center; font-weight: bold; }
        .kop .pemerintah { font-size: 11pt; }
        .kop .judul { font-size: 13pt; margin-top: 2px; }
        .identitas { margin: 10px 0; border-collapse: collapse; }
        .identitas td { padding: 1px 6px 1px 0; }
        .judul-tabel { font-weight: bold; margin: 12px 0 4px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #000; padding: 2px 4px; vertical-align: top; }
        table.data thead th { background: #e5e7eb; text-align: center; vertical-align: middle; font-weight: bold; }
        table.data thead tr.nomor-kolom th { font-weight: normal; font-style: italic; font-size: 7pt; padding: 0 2px; }
        table.data thead { display: table-header-group; }
        table.data tr { break-inside: avoid; page-break-inside: avoid; }
        table.data tfoot td { font-weight: bold; }
        .tengah { text-align: center; }
        .kanan { text-align: right; white-space: nowrap; }
        .catatan { font-style: italic; font-size: 8pt; margin-top: 6px; }
        .ttd { display: flex; justify-content: space-between; margin-top: 18px; break-inside: avoid; page-break-inside: avoid; }
        .ttd > div { text-align: center; min-width: 200px; }
        .ttd > div:only-child { margin-left: auto; }
        .ttd .ruang { height: 55px; }
        .ttd .nama { font-weight: bold; text-decoration: underline; }
        @media print {
            .toolbar { display: none; }
            .dokumen { padding: 0; }
            table.data thead th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span class="judul">{{ $judul_halaman }} &middot; kertas {{ $kertas }} lanskap</span>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <a href="{{ $url_excel }}">Unduh Excel</a>
        <a href="{{ route('laporan.index') }}">Kembali</a>
    </div>

    @forelse ($dokumen as $dok)
        <div class="dokumen">
            <div class="kop">
                <div class="pemerintah">{{ $dok->kop() }}</div>
                <div class="judul">{{ $dok->judul }}</div>
            </div>

            @if ($dok->identitas)
                <table class="identitas">
                    @foreach ($dok->identitas as $label => $nilai)
                        <tr><td>{{ $label }}</td><td>: {{ $nilai }}</td></tr>
                    @endforeach
                </table>
            @endif

            @foreach ($dok->tabel as $tabel)
                @if ($tabel->judul)
                    <div class="judul-tabel">{{ $tabel->judul }}</div>
                @endif
                @php
                    $kelas = fn (int $i) => match ($tabel->kolom[$i]['format'] ?? 'teks') {
                        \App\Laporan\Tabel::UANG, \App\Laporan\Tabel::ANGKA => 'kanan',
                        \App\Laporan\Tabel::TENGAH => 'tengah',
                        default => '',
                    };
                    $tampil = function ($nilai, int $i) use ($tabel) {
                        if ($nilai === null || $nilai === '') {
                            return '';
                        }
                        return match ($tabel->kolom[$i]['format'] ?? 'teks') {
                            \App\Laporan\Tabel::UANG => number_format((float) $nilai, 2, ',', '.'),
                            \App\Laporan\Tabel::ANGKA => number_format((float) $nilai, 0, ',', '.'),
                            default => $nilai,
                        };
                    };
                @endphp
                <table class="data">
                    <thead>
                        @foreach ($tabel->header as $barisHeader)
                            <tr>
                                @foreach ($barisHeader as $sel)
                                    <th colspan="{{ $sel['colspan'] }}" rowspan="{{ $sel['rowspan'] }}">{{ $sel['teks'] }}</th>
                                @endforeach
                            </tr>
                        @endforeach
                        @if ($tabel->nomorKolom)
                            <tr class="nomor-kolom">
                                @for ($i = 1; $i <= $tabel->jumlahKolom(); $i++)
                                    <th>{{ $i }}</th>
                                @endfor
                            </tr>
                        @endif
                    </thead>
                    <tbody>
                        @forelse ($tabel->baris as $baris)
                            <tr>
                                @foreach ($baris as $i => $nilai)
                                    <td class="{{ $kelas($i) }}">{{ $tampil($nilai, $i) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ $tabel->jumlahKolom() }}" class="tengah">Tidak ada data.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($tabel->total !== null)
                        <tfoot>
                            <tr>
                                <td colspan="{{ $tabel->lebarLabelTotal() }}" class="tengah">{{ $tabel->total[0] }}</td>
                                @foreach (array_slice($tabel->total, $tabel->lebarLabelTotal(), null, true) as $i => $nilai)
                                    <td class="{{ $kelas($i) }}">{{ $tampil($nilai, $i) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @endforeach

            @if ($dok->catatan)
                <div class="catatan">{{ $dok->catatan }}</div>
            @endif

            @if ($dok->tandaTangan)
                <div class="ttd">
                    @foreach ($dok->tandaTangan as $ttd)
                        <div>
                            <div>{!! e($ttd['atas']) ?: '&nbsp;' !!}</div>
                            <div>{{ $ttd['jabatan'] }}</div>
                            <div class="ruang"></div>
                            <div class="nama">{{ $ttd['nama'] ?? '(..................................)' }}</div>
                            <div>NIP. {{ $ttd['nip'] }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="dokumen">Tidak ada data untuk filter yang dipilih.</div>
    @endforelse
</body>
</html>
