<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Scan Aset</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div id="area-kamera" class="mb-3" hidden>
                        <video id="kamera" class="w-100 rounded border" playsinline muted></video>
                        <p class="small text-muted mt-1">Arahkan kamera ke QR label aset.</p>
                    </div>
                    <div id="tanpa-kamera" class="alert alert-info small">
                        Scan langsung tidak tersedia di browser ini (perlu Chrome di Android dan alamat HTTPS).
                        Gunakan aplikasi kamera HP untuk scan QR label: tautannya langsung membuka halaman aset.
                    </div>
                    <button type="button" id="mulai-scan" class="btn btn-primary mb-3" hidden>Mulai Scan dengan Kamera</button>

                    <form action="{{ route('scan.cari') }}" method="GET">
                        <label for="q" class="form-label">Atau ketik kode barang / register</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="q" name="q" value="{{ old('q') }}" placeholder="1.3.2.05.002.006.002 / 000001" required>
                            <button type="submit" class="btn btn-outline-primary">Buka</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // BarcodeDetector bawaan browser (Chrome Android); tanpa pustaka tambahan
                if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) return;

                const tombol = document.getElementById('mulai-scan');
                tombol.hidden = false;
                document.getElementById('tanpa-kamera').hidden = true;

                tombol.addEventListener('click', async function () {
                    const video = document.getElementById('kamera');
                    const detektor = new BarcodeDetector({ formats: ['qr_code'] });
                    try {
                        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    } catch (e) {
                        alert('Kamera tidak bisa dibuka: ' + e.message);
                        return;
                    }
                    document.getElementById('area-kamera').hidden = false;
                    tombol.hidden = true;
                    await video.play();

                    const pindai = async () => {
                        try {
                            const hasil = await detektor.detect(video);
                            if (hasil.length) {
                                video.srcObject.getTracks().forEach(t => t.stop());
                                window.location = @json(route('scan.cari')) + '?q=' + encodeURIComponent(hasil[0].rawValue);
                                return;
                            }
                        } catch (e) { /* bingkai belum siap */ }
                        requestAnimationFrame(pindai);
                    };
                    pindai();
                });
            });
        </script>
    @endpush
</x-app-layout>
