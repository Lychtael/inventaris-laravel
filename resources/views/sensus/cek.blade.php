<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Catat Sensus</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <p class="text-muted mb-1">{{ $sensus->nama }}</p>
                    <h4>{{ $barang->nama_barang }}</h4>
                    <p>
                        {{ $barang->kode_barang }} / {{ $barang->register }} &middot; {{ $barang->merk_type }}<br>
                        Lokasi buku: {{ $barang->lokasi->nama_lokasi ?? '-' }} &middot; Kondisi buku: {{ $barang->kondisi->label ?? '-' }}
                        &middot; Pengguna: {{ $barang->pengguna->nama ?? '-' }}
                    </p>
                    @if ($detail)
                        <div class="alert alert-info py-2">
                            Sudah dicatat <strong>{{ $detail->hasil === 'ditemukan' ? 'ditemukan' : 'tidak ditemukan' }}</strong>
                            pada {{ $detail->dicek_pada?->format('d/m/Y H:i') }}. Menyimpan lagi akan memperbarui catatan.
                        </div>
                    @endif

                    @if ($sensus->isBerjalan())
                        @include('sensus._form_catat', ['kembali' => route('sensus.show', $sensus)])
                    @else
                        <div class="alert alert-secondary">Sensus ini sudah selesai.</div>
                    @endif

                    <a href="{{ route('sensus.show', $sensus) }}" class="btn btn-link mt-3 px-0">&larr; Kembali ke daftar sensus</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
