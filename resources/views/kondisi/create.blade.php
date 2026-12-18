<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $judul ?? 'Tambah Kondisi Baru' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">

                    <h3>Formulir Kondisi Baru</h3>
                    <hr class="my-3">

                    <form action="{{ route('kondisi.store') }}" method="POST">
                        @csrf
                        @include('kondisi._form')

                        <hr class="my-3">
                        <div class="d-flex justify-content-end">
                            <a href="{{ route('kondisi.index') }}" class="btn btn-secondary me-2">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Kondisi</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>