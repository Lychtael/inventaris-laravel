{{-- Rincian nilai lama -> baru satu entri log (audit trail) --}}
@if ($l->nilai_lama || $l->nilai_baru)
    <details class="mt-1">
        <summary class="small text-primary" style="cursor: pointer">Rincian perubahan ({{ count($l->rincian_perubahan) }} kolom)</summary>
        <table class="table table-sm table-bordered mb-0 mt-1 small">
            <tbody>
                @foreach ($l->rincian_perubahan as [$kolom, $lama, $baru])
                    <tr>
                        <th class="fw-normal text-muted">{{ \App\Models\LogAktivitas::namaKolom($kolom) }}</th>
                        <td class="text-decoration-line-through text-danger">{{ \App\Models\LogAktivitas::tampilkanNilai($kolom, $lama) }}</td>
                        <td class="text-success">{{ \App\Models\LogAktivitas::tampilkanNilai($kolom, $baru) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
@endif
