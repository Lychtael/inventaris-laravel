<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Sensus Aset</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <h3>Sensus / Inventarisasi Fisik</h3>
                    <hr class="my-3">

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <a href="{{ route('sensus.create') }}" class="btn btn-success mb-3">Mulai Sensus Baru</a>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Cakupan</th>
                                    <th>Periode</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daftar_sensus as $s)
                                    <tr>
                                        <td>{{ $s->nama }}</td>
                                        <td>{{ $s->cakupan }}</td>
                                        <td>
                                            {{ $s->tanggal_mulai->format('d/m/Y') }}
                                            s/d {{ $s->tanggal_selesai?->format('d/m/Y') ?? '...' }}
                                        </td>
                                        <td>
                                            @if ($s->isBerjalan())
                                                <span class="badge bg-primary">Berjalan</span>
                                            @else
                                                <span class="badge bg-secondary">Selesai</span>
                                                @if ($s->diterapkan_pada)
                                                    <span class="badge bg-success">Diterapkan</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('sensus.show', $s) }}" class="btn btn-sm btn-info">Buka</a>
                                            @if ($s->isBerjalan())
                                                <form action="{{ route('sensus.destroy', $s) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Hapus sesi sensus ini beserta semua catatannya?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted">Belum ada sensus.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
