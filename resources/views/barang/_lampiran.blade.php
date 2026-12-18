{{-- Foto aset dan dokumen pendukung --}}
<h6 class="mt-4">Foto &amp; Dokumen</h6>
@php
    $foto = $barang->lampiran->filter->gambar;
    $dokumen = $barang->lampiran->reject->gambar;
@endphp

@if ($foto->isNotEmpty())
    <div class="d-flex flex-wrap gap-2 mb-2">
        @foreach ($foto as $f)
            <figure class="m-0 text-center" style="width: 150px">
                <a href="{{ route('lampiran.show', $f) }}" target="_blank">
                    <img src="{{ route('lampiran.show', $f) }}" alt="{{ $f->nama_asli }}" loading="lazy"
                         class="img-thumbnail" style="width: 150px; height: 112px; object-fit: cover">
                </a>
                <figcaption class="small text-muted text-truncate" title="{{ $f->keterangan ?? $f->nama_asli }}">
                    {{ $f->nama_jenis }}{{ $f->keterangan ? ': ' . $f->keterangan : '' }}
                </figcaption>
                <form action="{{ route('lampiran.destroy', $f) }}" method="POST" onsubmit="return confirm('Hapus foto ini?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-link btn-sm text-danger p-0">hapus</button>
                </form>
            </figure>
        @endforeach
    </div>
@endif

@if ($dokumen->isNotEmpty())
    <table class="table table-sm table-bordered w-auto">
        <thead><tr><th>Jenis</th><th>Berkas</th><th>Ukuran</th><th>Keterangan</th><th>Diunggah</th><th></th></tr></thead>
        <tbody>
            @foreach ($dokumen as $d)
                <tr>
                    <td>{{ $d->nama_jenis }}</td>
                    <td><a href="{{ route('lampiran.show', $d) }}" target="_blank">{{ $d->nama_asli }}</a></td>
                    <td class="text-nowrap">{{ $d->ukuran_terbaca }}</td>
                    <td>{{ $d->keterangan }}</td>
                    <td class="small">{{ $d->created_at->format('d/m/Y') }} &middot; {{ $d->user->name ?? '-' }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('lampiran.show', [$d, 'unduh' => 1]) }}" class="btn btn-sm btn-outline-secondary">Unduh</a>
                        <form action="{{ route('lampiran.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus dokumen ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($barang->lampiran->isEmpty())
    <p class="text-muted small">Belum ada foto atau dokumen.</p>
@endif

@unless ($barang->trashed())
    <form action="{{ route('lampiran.store', $barang) }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end mb-2">
        @csrf
        <div class="col-md-3">
            <label class="form-label small mb-0" for="lampiran-jenis">Jenis</label>
            <select name="jenis" id="lampiran-jenis" class="form-select form-select-sm">
                @foreach (\App\Models\LampiranBarang::DAFTAR_JENIS as $kunci => $nama)
                    <option value="{{ $kunci }}">{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-0" for="lampiran-berkas">Berkas (JPG/PNG/WEBP/PDF, maks. 10 MB)</label>
            <input type="file" name="berkas[]" id="lampiran-berkas" class="form-control form-control-sm" multiple required
                   accept=".jpg,.jpeg,.png,.webp,.pdf,image/*">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-0" for="lampiran-ket">Keterangan</label>
            <input type="text" name="keterangan" id="lampiran-ket" class="form-control form-control-sm" maxlength="255">
        </div>
        <div class="col-md-2">
            <button class="btn btn-sm btn-primary w-100">Unggah</button>
        </div>
        @error('berkas') <div class="col-12 text-danger small">{{ $message }}</div> @enderror
        @error('berkas.*') <div class="col-12 text-danger small">{{ $message }}</div> @enderror
    </form>
@endunless
