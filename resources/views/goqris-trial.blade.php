<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Uji pembayaran GoQRIS</title>
</head>
<body>
<main class="container py-5" style="max-width: 36rem">
    <h1>Uji pembayaran GoQRIS</h1>
    <p>QR ini menggunakan GoPay Merchant. Konfirmasi pembayaran di aplikasi akan memotong saldo.</p>
    @if (!$trial)
        <form method="post" action="{{ route('goqris-trial.create') }}">
            @csrf
            <label for="amount" class="form-label">Nominal uji (rupiah)</label>
            <input id="amount" name="amount" class="form-control mb-2" type="number" min="1" max="100000"
                step="1" value="{{ old('amount', 13131) }}" required>
            @error('amount')
                <p class="text-danger">{{ $message }}</p>
            @enderror
            <button class="btn btn-primary">Buat QR uji</button>
        </form>
    @else
        <p>Referensi <code>{{ $trial->id }}</code></p>
        @if ($trial->status === 'rejected')
            <p>GoQRIS menolak pembuatan invoice. HTTP {{ session('goqris_http', '-') }}. Jika 428, aktifkan callback di dashboard GoQRIS.</p>
        @elseif ($trial->status === 'unknown')
            <p>Hasil pembuatan invoice belum pasti. Periksa referensi ini di GoQRIS sebelum membuat invoice lain.</p>
        @else
            <p>Nominal akhir <strong>Rp{{ number_format($trial->total, 0, ',', '.') }}</strong></p>
            <p id="payment-status" role="status" class="alert {{ $trial->status === 'paid' ? 'alert-success' : 'alert-warning' }}">
                {{ $trial->status === 'paid' ? 'Pembayaran berhasil. GoQRIS sudah mengonfirmasi pembayaran ini.' : 'Menunggu pembayaran' }}
            </p>
            @if ($trial->status === 'pending')
                <canvas id="trial-qr" aria-label="Kode QRIS untuk pembayaran"></canvas>
                <script src="{{ asset('js/qrcode.min.js') }}"></script>
                <script>
                    const qr = document.getElementById('trial-qr');
                    const label = document.getElementById('payment-status');
                    const expiry = Date.parse(@json(\Illuminate\Support\Carbon::parse($trial->expires_at, 'UTC')->toIso8601String()));
                    if (Date.now() < expiry) {
                        QRCode.toCanvas(qr, @json($trial->qr), {width: 240}, error => {
                            if (error) {
                                qr.hidden = true;
                                label.textContent = 'QR gagal ditampilkan. Muat ulang halaman.';
                            }
                        });
                    } else {
                        qr.hidden = true;
                    }
                    let timer;
                    let request;
                    let stopped = false;

                    async function check() {
                        if (Date.now() >= expiry) {
                            qr.hidden = true;
                            label.textContent = 'QR kedaluwarsa. Jika sudah bayar, tunggu konfirmasi.';
                        }
                        request = new AbortController();
                        const timeout = setTimeout(() => request.abort(), 5000);
                        try {
                            const response = await fetch(@json(route('goqris-trial.status', $trial->id)), {
                                headers: {Accept: 'application/json'}, cache: 'no-store', signal: request.signal
                            });
                            if (response.ok && (await response.json()).status === 'paid') {
                                stopped = true;
                                qr.hidden = true;
                                label.classList.replace('alert-warning', 'alert-success');
                                label.textContent = 'Pembayaran berhasil. GoQRIS sudah mengonfirmasi pembayaran ini.';
                            }
                        } catch {
                            // Status pembayaran tetap mengikuti hasil dari server.
                        } finally {
                            clearTimeout(timeout);
                            if (!stopped) timer = setTimeout(check, 3000);
                        }
                    }

                    addEventListener('pagehide', () => {
                        stopped = true;
                        clearTimeout(timer);
                        request?.abort();
                    });
                    addEventListener('pageshow', event => {
                        if (event.persisted) location.reload();
                    });
                    check();
                </script>
            @endif
        @endif
        @if (auth()->user()->isAdmin())
            <a href="{{ route('goqris-trial.show') }}">Kembali ke halaman uji</a>
        @endif
    @endif
</main>
</body>
</html>
