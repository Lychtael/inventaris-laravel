<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Mutasi Aset</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h3>Riwayat Mutasi Aset</h3>
                    <p class="text-muted small mb-2">
                        Penambahan tercatat otomatis saat aset ditambahkan lewat form. Penghapusan, reklasifikasi, dan koreksi nilai
                        dicatat dari halaman detail aset (tombol Mutasi).
                    </p>
                    <hr class="my-3">

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif

                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                        <form method="GET" class="d-flex gap-2">
                            <select name="jenis" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua jenis</option>
                                @foreach (\App\Models\MutasiBarang::DAFTAR_JENIS as $kunci => $nama)
                                    <option value="{{ $kunci }}" @selected(($filter['jenis'] ?? '') === $kunci)>{{ $nama }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="tahun" class="form-control" style="max-width: 110px" placeholder="Tahun" value="{{ $filter['tahun'] ?? '' }}">
                            <input type="text" name="q" class="form-control" placeholder="Nama, kode, no. SK" value="{{ $filter['q'] ?? '' }}">
                            <button class="btn btn-outline-primary">Cari</button>
                        </form>
                        <a href="{{ route('laporan.index', ['jenis' => 'mutasi']) }}" class="btn btn-outline-secondary">Cetak Laporan Mutasi</a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Aset</th>
                                    <th>Uraian</th>
                                    <th>No. SK / Dokumen</th>
                                    <th>Keterangan</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($mutasi as $m)
                                    <tr>
                                        <td class="text-nowrap">{{ $m->tanggal->format('d/m/Y') }}</td>
                                        <td>
                                            <span class="badge {{ match ($m->jenis) { 'penambahan' => 'bg-success', 'penghapusan' => 'bg-danger', 'reklasifikasi' => 'bg-info text-dark', default => 'bg-warning text-dark' } }}">
                                                {{ $m->nama_jenis }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($m->barang && ! $m->barang->trashed())
                                                <a href="{{ route('barang.show', $m->barang) }}">{{ $m->barang->nama_barang }}</a>
                                            @else
                                                {{ $m->barang->nama_barang ?? '-' }} <small class="text-muted">(sudah dihapus)</small>
                                            @endif
                                            <br><small class="text-muted">{{ $m->barang?->kode_barang }} / {{ $m->barang?->register }}</small>
                                        </td>
                                        <td>{{ $m->uraian }}</td>
                                        <td>{{ $m->nomor_dokumen ?? '-' }}</td>
                                        <td>{{ $m->keterangan }}</td>
                                        <td>{{ $m->user->name ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">Belum ada mutasi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $mutasi->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
