<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Kelola Pegawai' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>{{ $judul }}</h3>
                    <hr class="my-3">

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between mb-3">
                        <a href="{{ route('pegawai.create') }}" class="btn btn-success">Tambah Pegawai</a>
                        <form action="{{ route('pegawai.index') }}" method="get" class="d-flex">
                            <input type="text" name="q" class="form-control me-2" value="{{ request('q') }}" placeholder="Cari nama, NIP, jabatan">
                            <button type="submit" class="btn btn-primary">Cari</button>
                        </form>
                    </div>


                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>NIP</th>
                                    <th>Jabatan</th>
                                    <th>Bidang</th>
                                    <th>Aset Dipakai</th>
                                    <th>Ruangan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pegawai as $item)
                                <tr class="{{ $item->aktif ? '' : 'text-muted' }}">
                                    <td>{{ $item->nama }}</td>
                                    <td>{{ $item->nip ?? '-' }}</td>
                                    <td>{{ $item->jabatan ?? '-' }}</td>
                                    <td>{{ $item->bidang->nama_bidang ?? '-' }}</td>
                                    <td>{{ $item->barang_count }}</td>
                                    <td>{{ $item->lokasi_count }}</td>
                                    <td><span class="badge {{ $item->aktif ? 'bg-success' : 'bg-secondary' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <a href="{{ route('pegawai.edit', $item->id) }}" class="btn btn-sm btn-warning">Edit</a>
                                        @if ($item->barang_count == 0 && $item->lokasi_count == 0)
                                            <form action="{{ route('pegawai.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus pegawai ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center">Belum ada data pegawai.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $pegawai->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
