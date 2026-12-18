<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Kelola User' }}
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

                    <div class="d-flex justify-content-start mb-3">
                        <a href="{{ route('users.create') }}" class="btn btn-success me-2">Tambah User Baru</a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Peran</th>
                                    <th>Dinas</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $item)
                                <tr class="{{ $item->aktif ? '' : 'text-muted' }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $item->name }} @if ($item->is(auth()->user())) <small>(Anda)</small> @endif</td>
                                    <td>{{ $item->email }}</td>
                                    <td>{{ $item->peran->nama_peran ?? '-' }}</td>
                                    <td>{{ $item->isAdmin() ? 'Semua' : ($item->dinas->nama_dinas ?? 'Semua') }}</td>
                                    <td>
                                        <span class="badge {{ $item->aktif ? 'bg-success' : 'bg-secondary' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('users.edit', $item->id) }}" class="btn btn-sm btn-warning">Edit</a>
                                        @if ($item->aktif && ! $item->is(auth()->user()))
                                            <form action="{{ route('users.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Nonaktifkan user ini? User tidak akan bisa login.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Nonaktifkan</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center">Belum ada user.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
