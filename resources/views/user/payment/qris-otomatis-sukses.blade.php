<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Pembayaran QRIS Otomatis Berhasil | CalonASN.id</title>
</head>
<body>
    @include('partials.navbar')
    @include('partials.navbar-student')

    <main class="db-content">
        <div class="container py-4">
            <div class="card border-0 shadow-sm mx-auto" style="max-width: 720px;">
                <div class="card-body text-center p-4 p-md-5">
                    <i class="fe fe-check-circle text-success display-3" aria-hidden="true"></i>
                    <h1 class="h2 mt-3">Pembayaran Berhasil</h1>
                    @if ($purchase)
                        <p class="text-muted">Pembayaran Anda telah dikonfirmasi. <strong>{{ $purchase->tryout?->title ?? 'Paket Premium' }}</strong> kini aktif dan bisa diakses dari dashboard.</p>
                    @else
                        <p class="text-muted">Pembayaran uji coba telah dikonfirmasi.</p>
                    @endif
                    <p class="h3 text-success mb-4">Rp {{ number_format($trial->total, 0, ',', '.') }}</p>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-primary">Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
    </main>

    @include('partials.scripts')
    @if ($purchase?->status === 'success' && $purchase->verified_by === 'goqris' && $purchase->total_amount > 0)
        <script>
            (() => {
                if (typeof fbq !== 'function') return;

                const eventId = @json($purchase->invoice_number);
                const storageKey = 'meta-purchase:' + eventId;
                try {
                    if (localStorage.getItem(storageKey)) return;
                } catch {
                    // Browser dapat menonaktifkan penyimpanan lokal.
                }

                fbq('track', 'Purchase', {
                    content_name: @json($purchase->tryout?->title ?? 'Paket Tryout Premium'),
                    content_ids: [@json((string) $purchase->tryout_id)],
                    content_type: 'product',
                    value: {{ (int) $purchase->total_amount }},
                    currency: 'IDR'
                }, { eventID: eventId });

                try {
                    localStorage.setItem(storageKey, '1');
                } catch {
                    // Event tetap dapat dikirim saat penyimpanan lokal diblokir.
                }
            })();
        </script>
    @endif
</body>
</html>
