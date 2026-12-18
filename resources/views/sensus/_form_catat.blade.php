{{--
    Form catat hasil sensus untuk satu aset.
    Variabel: $sensus, $barang, $detail (boleh null), $kondisi_list, $lokasi_list, $kembali (url)
--}}
<form action="{{ route('sensus.catat', [$sensus, $barang]) }}" method="POST">
    @csrf
    <input type="hidden" name="kembali" value="{{ $kembali }}">
    <div class="row g-2">
        <div class="col-md-4">
            <label class="form-label small mb-0" for="id_kondisi_{{ $sensus->id }}">Kondisi ditemukan</label>
            <select class="form-select form-select-sm" name="id_kondisi" id="id_kondisi_{{ $sensus->id }}">
                <option value="">Sesuai buku ({{ $barang->kondisi->label ?? '-' }})</option>
                @foreach ($kondisi_list as $k)
                    <option value="{{ $k->id }}" @selected($detail?->id_kondisi == $k->id)>{{ $k->label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label small mb-0" for="id_lokasi_{{ $sensus->id }}">Lokasi ditemukan</label>
            <select class="form-select form-select-sm" name="id_lokasi" id="id_lokasi_{{ $sensus->id }}">
                <option value="">Sesuai buku ({{ $barang->lokasi->nama_lokasi ?? 'belum ada' }})</option>
                @foreach ($lokasi_list as $l)
                    <option value="{{ $l->id }}" @selected($detail?->id_lokasi == $l->id)>{{ $l->nama_lokasi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <div class="form-check">
                <input type="hidden" name="label_terpasang" value="0">
                <input class="form-check-input" type="checkbox" name="label_terpasang" value="1" id="label_{{ $sensus->id }}"
                       @checked($detail?->label_terpasang ?? $barang->sudah_label)>
                <label class="form-check-label small" for="label_{{ $sensus->id }}">Label terpasang</label>
            </div>
        </div>
        <div class="col-12">
            <input type="text" class="form-control form-control-sm" name="catatan" maxlength="255"
                   value="{{ $detail?->catatan }}" placeholder="Catatan (opsional), mis. layar retak, dipakai di ruang rapat">
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" name="hasil" value="ditemukan" class="btn btn-success">Ditemukan</button>
            <button type="submit" name="hasil" value="tidak_ditemukan" class="btn btn-outline-danger">Tidak Ditemukan</button>
        </div>
    </div>
</form>
