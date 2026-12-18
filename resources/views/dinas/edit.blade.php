<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Edit Dinas' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>Formulir Edit Dinas</h3>
                    <hr class="my-3">

                    <form action="{{ route('dinas.update', $dinas->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-3">
                            <label for="nama_dinas" class="form-label">Nama Dinas</label>
                            <input type="text" class="form-control @error('nama_dinas') is-invalid @enderror" 
                                   id="nama_dinas" name="nama_dinas" value="{{ old('nama_dinas', $dinas->nama_dinas) }}" required>
                            @error('nama_dinas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="kode_lokasi" class="form-label">Nomor Kode Lokasi (opsional)</label>
                            <input type="text" class="form-control @error('kode_lokasi') is-invalid @enderror"
                                   id="kode_lokasi" name="kode_lokasi" value="{{ old('kode_lokasi', $dinas->kode_lokasi) }}" placeholder="mis. 12.01.10.01.21.02.01.01">
                            @error('kode_lokasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Dicetak tersegmen di label aset dan di identitas laporan KIB.</div>
                        </div>

                        <hr class="my-3">
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('dinas.index') }}" class="btn btn-secondary me-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Update Dinas</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>