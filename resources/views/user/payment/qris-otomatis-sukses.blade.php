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
</body>
</html>
