<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Masa Manfaat Aset</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h3>Masa Manfaat per Kode Barang</h3>
                    <p class="text-muted small">
                        Dasar penyusutan garis lurus. Setiap aset memakai awalan kode terpanjang yang cocok
                        (mis. <code>1.3.2.10</code> mengalahkan <code>1.3.2</code>). Isi <strong>0</strong> untuk aset yang tidak disusutkan.
                        Nilai awal mengikuti pola umum Permendagri 1/2019; <strong>sesuaikan dengan Perkada penyusutan daerah Anda.</strong>
                    </p>
                    <p class="text-muted small">
                        Aset yang kodenya tidak cocok (mis. kode lama) memakai cadangan per KIB:
                        @foreach ($cadangan_kib as $kib => $tahun) KIB {{ $kib }} = {{ $tahun }} th@if (! $loop->last), @endif @endforeach
                        (ubah di <code>config/inventaris.php</code>).
                    </p>

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                    @endif

                    <form id="form-ubah" action="{{ route('masa-manfaat.update') }}" method="POST">
                        @csrf @method('PUT')
                    </form>

                    <table class="table table-sm table-bordered align-middle">
                        <thead>
                            <tr><th style="width: 160px">Awalan Kode</th><th>Uraian</th><th style="width: 130px">Masa (tahun)</th><th style="width: 80px"></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($daftar as $item)
                                <tr>
                                    <td><code>{{ $item->kode_awalan }}</code></td>
                                    <td><input form="form-ubah" type="text" name="baris[{{ $item->id }}][uraian]" class="form-control form-control-sm" value="{{ $item->uraian }}" required></td>
                                    <td><input form="form-ubah" type="number" name="baris[{{ $item->id }}][tahun]" class="form-control form-control-sm" value="{{ $item->tahun }}" min="0" max="100" required></td>
                                    <td>
                                        <form action="{{ route('masa-manfaat.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus {{ $item->kode_awalan }}?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button form="form-ubah" class="btn btn-primary mb-4">Simpan Perubahan</button>

                    <h5>Tambah Awalan Kode</h5>
                    <form action="{{ route('masa-manfaat.store') }}" method="POST" class="row g-2">
                        @csrf
                        <div class="col-md-3"><input type="text" name="kode_awalan" class="form-control" placeholder="mis. 1.3.2.05.001" value="{{ old('kode_awalan') }}" required></div>
                        <div class="col-md-5"><input type="text" name="uraian" class="form-control" placeholder="Uraian" value="{{ old('uraian') }}" required></div>
                        <div class="col-md-2"><input type="number" name="tahun" class="form-control" placeholder="Tahun" min="0" max="100" value="{{ old('tahun') }}" required></div>
                        <div class="col-md-2"><button class="btn btn-success w-100">Tambah</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
