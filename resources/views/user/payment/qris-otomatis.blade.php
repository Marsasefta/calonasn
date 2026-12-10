<!doctype html>
<html lang="en">

<head>
    @include('partials.head')
    <title>Selesaikan Pembayaran | CalonASN.id</title>
    <style>
        body {
            background-color: #f8fafc;
        }

        .payment-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            background: #ffffff;
            transition: transform 0.3s ease;
        }

        .payment-card:hover {
            transform: translateY(-5px);
        }

        .gradient-header {
            background: linear-gradient(135deg, #4f46e5 0%, #0ea5e9 100%);
            color: white;
            padding: 2.5rem 2rem 4rem;
            text-align: center;
        }

        .timer-badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 700;
            letter-spacing: 1px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: inline-block;
        }

        .qr-wrapper {
            background: white;
            padding: 1.5rem;
            border-radius: 24px;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.1);
            display: inline-block;
            max-width: 100%;
            margin: -3.5rem auto 2rem;
            border: 4px solid #f8fafc;
            position: relative;
            z-index: 10;
        }

        .qr-wrapper img,
        .qr-wrapper canvas {
            max-width: 220px;
            width: 100%;
            height: auto;
            border-radius: 12px;
        }

        .upload-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            background: #f8fafc;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }

        .upload-zone:hover {
            border-color: #4f46e5;
            background: #f1f5f9;
        }

        .upload-zone input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .btn-glow {
            background: linear-gradient(135deg, #4f46e5, #0ea5e9);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 14px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.3);
        }

        .btn-glow:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.4);
            color: white;
        }

        .price-tag {
            font-size: clamp(2rem, 7vw, 2.8rem);
            font-weight: 800;
            background: linear-gradient(135deg, #0f172a, #334155);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>

<body>
    @php
        $expiresAt = $trial?->expires_at ? \Illuminate\Support\Carbon::parse($trial->expires_at, 'UTC') : null;
        $hasActiveQris = $trial?->status === 'pending' && $expiresAt?->isFuture();
        $showQris = !$trial || $hasActiveQris;
        $displayTotal = $hasActiveQris ? $trial->total : $transaction->total_amount;
        $qrPayload = $hasActiveQris ? $trial->qr : 'CalonASN PRATINJAU | ' . $transaction->invoice_number;
        $httpStatus = $trial ? session('goqris_order_http.' . $trial->id) : null;
        $providerError = $trial ? session('goqris_order_error.' . $trial->id) : null;
        $quotaExhausted = $trial?->status === 'rejected' && (int) $httpStatus === 403
            && str_contains(strtolower((string) $providerError), 'kuota harian tercapai');
        $canSwitchToManual = $trial?->status === 'rejected' && $trial?->checkout_purchase;
    @endphp
    @include('partials.navbar')
    @include('partials.navbar-student')

    <div class="db-content">
        <div class="container py-3 py-md-4">
        <div class="row justify-content-center">
            <div class="col-lg-7 col-md-10">

                @if (session('info'))
                    <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4">
                        <i class="fe fe-info me-2"></i> {{ session('info') }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
                        <i class="fe fe-check-circle me-2"></i> {{ session('success') }}
                    </div>
                @endif

                <div class="payment-card mb-4">

                    @if ($showQris)
                        <!-- HEADER GRADIENT -->
                        <div class="gradient-header">
                            <h2 class="fw-bold mb-2 text-white">Selesaikan Pembayaran</h2>
                            <p class="text-white-50 mb-4 px-3">Pindai kode QRIS di bawah ini menggunakan aplikasi
                                E-Wallet atau Mobile Banking Anda.</p>

                            <div class="timer-badge">
                                @if ($hasActiveQris)
                                    <i class="fe fe-clock me-1"></i> Sisa Waktu: <span id="countdown">Menghitung...</span>
                                @else
                                    Pratinjau QR · Buat tagihan sebelum membayar
                                @endif
                            </div>
                        </div>

                        <!-- BODY QR & UPLOAD -->
                        <div class="card-body px-4 px-md-5 text-center pb-5">
                            <div class="qr-wrapper">
                                <div class="mb-2">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fw-bold" style="font-size: 0.72rem;">
                                        <i class="fe fe-check-circle me-1"></i> {{ $hasActiveQris ? 'Nominal Otomatis Terisi' : 'QR Pratinjau' }}
                                    </span>
                                    <div class="fw-bold text-dark mt-1" style="font-size: 0.85rem;">
                                        CALONASN.ID, DIGITAL &amp; KREATIF
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                        NMID: ID1026520438148
                                    </small>
                                </div>

                                <canvas id="dynamic-qris-canvas" class="d-none mx-auto"></canvas>

                                <div class="mt-3 d-grid">
                                    <button type="button" id="btn-download-qris"
                                        class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                                        <i class="fe fe-download me-1"></i> Download QRIS
                                    </button>
                                </div>
                                <small class="d-block text-muted mt-2" style="font-size: 0.78rem;">
                                    Bayar pakai 1 HP? Download QRIS lalu pilih gambar dari galeri di E-Wallet / M-Banking.
                                </small>
                            </div>

                            <div class="mb-4 mt-2">
                                <p class="text-muted small text-uppercase fw-bold tracking-wider mb-1">Total Pembayaran
                                </p>
                                <h1 class="price-tag mb-2 lh-1">Rp
                                    {{ number_format($displayTotal, 0, ',', '.') }}</h1>

                                @if ($transaction->discount_amount > 0)
                                    <div class="badge bg-success text-white mt-3 px-3 py-2 rounded-pill shadow-sm">
                                        <i class="fe fe-gift me-1"></i> Promo Terpakai: Hemat Rp
                                        {{ number_format($transaction->discount_amount, 0, ',', '.') }}
                                    </div>
                                @endif

                            </div>

                            @if ($hasActiveQris)
                                <div class="alert alert-light border rounded-4 p-3 text-start small mb-3">
                                    <div class="d-flex align-items-center gap-2 mb-1 fw-bold text-primary">
                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                        <span>Menunggu Pembayaran Otomatis</span>
                                    </div>
                                    <p class="text-muted mb-2">
                                        Setelah menyelesaikan pembayaran QRIS di e-Wallet atau m-Banking, halaman ini akan otomatis berpindah ke halaman sukses.
                                    </p>
                                    <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold">
                                        <i class="fe fe-refresh-cw me-1"></i> Saya Sudah Bayar / Cek Status
                                    </a>
                                </div>
                            @endif

                            @unless ($hasActiveQris)
                                @if (session('goqris_error'))
                                    <p class="alert alert-warning">{{ session('goqris_error') }}</p>
                                @endif
                                @if (isset($checkoutUrl))
                                    <a class="btn btn-primary" href="{{ $checkoutUrl }}">Kembali ke Checkout</a>
                                @else
                                    <form method="POST" action="{{ route('payment.qris-trial.create', $transaction->invoice_number) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">Buat QRIS Otomatis</button>
                                    </form>
                                @endif
                            @endunless
                        </div>
                    @else
                        <div class="gradient-header">
                            <h2 class="fw-bold mb-2 text-white">Pembayaran QRIS Otomatis</h2>
                        </div>
                        <div class="card-body p-4 text-center">
                            @if ($trial?->status === 'paid')
                                <p class="alert alert-success mb-0">Pembayaran berhasil diverifikasi oleh GoQRIS.</p>
                            @elseif ($trial?->status === 'unknown')
                                <p class="alert alert-warning">Status tagihan belum terkonfirmasi. Hubungi admin sebelum mencoba membayar lagi.</p>
                                <a class="btn btn-outline-primary" href="{{ url()->current() }}">Cek Status</a>
                            @else
                                @if ($trial)
                                    <p class="alert alert-warning">
                                        @if ($trial->status === 'rejected')
                                            Pembayaran otomatis sedang tidak tersedia. Kamu bisa melanjutkan dengan QRIS manual.
                                        @else
                                            QR sudah kedaluwarsa. Jika belum bayar, buat tagihan baru. Jika sudah bayar, hubungi admin lewat WhatsApp sebelum mencoba lagi.
                                        @endif
                                    </p>
                                @endif
                                @if (session('goqris_error'))
                                    <p class="alert alert-warning">{{ session('goqris_error') }}</p>
                                @endif
                                @if ($quotaExhausted)
                                    <div class="qr-wrapper mb-3">
                                        <h3 class="h6 fw-bold">QRIS Pembayaran Manual</h3>
                                        <img src="{{ asset('image/qris.jpeg') }}" alt="QRIS statis CalonASN" class="img-fluid">
                                    </div>
                                @endif
                                @if ($canSwitchToManual)
                                    <p class="text-muted small">Gunakan nominal yang tertera di tagihan manual sebelum transfer.</p>
                                    <form method="POST" action="{{ route('payment.qris-trial.manual', $trial->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">Lanjut ke Pembayaran Manual</button>
                                    </form>
                                @elseif ($trial?->status === 'rejected')
                                    <a class="btn btn-primary" href="{{ $checkoutUrl ?? route('checkout', $transaction->tryout_id) }}">Lanjut ke Pembayaran Manual</a>
                                @elseif ($trial?->status === 'pending' && $trial->checkout_purchase)
                                    <form method="POST" action="{{ route('payment.qris-trial.renew', $trial->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">Buat Tagihan Baru</button>
                                    </form>
                                @elseif (isset($checkoutUrl))
                                    <a class="btn btn-primary" href="{{ $checkoutUrl }}">Kembali ke Checkout</a>
                                @else
                                    <form method="POST" action="{{ route('payment.qris-trial.create', $transaction->invoice_number) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">Buat QRIS Otomatis</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>

                <div class="text-center mb-4">
                    <p class="text-muted mb-2">Sudah bayar tapi status belum berhasil, atau ada kendala pembayaran?</p>
                    <a class="btn btn-outline-success rounded-pill px-4"
                        href="https://wa.me/6285113655806?text={{ rawurlencode('Halo Admin CalonASN, saya butuh bantuan pembayaran QRIS. Nomor invoice: ' . $transaction->invoice_number . '. Kendala: ') }}"
                        target="_blank" rel="noopener">
                        Hubungi Admin via WhatsApp
                    </a>
                </div>

                <div class="text-center mt-3 opacity-75">
                    <span class="text-muted small fw-medium">Transaksi Aman & Terverifikasi</span>
                </div>
            </div>
        </div>
        </div>
    </div>

    @if ($showQris)
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            const dynamicQrisPayload = @json($qrPayload);
            const qrisCanvas = document.getElementById('dynamic-qris-canvas');
            let isDynamicQrReady = false;

            if (typeof QRCode !== 'undefined' && dynamicQrisPayload && qrisCanvas) {
                QRCode.toCanvas(qrisCanvas, dynamicQrisPayload, {
                    width: 240,
                    margin: 2,
                    errorCorrectionLevel: 'M',
                    color: {
                        dark: '#0f172a',
                        light: '#ffffff'
                    }
                }, function(error) {
                    if (!error) {
                        isDynamicQrReady = true;
                        qrisCanvas.classList.remove('d-none');
                    }
                });
            }

            @php
                $dynamicQrisFilename = 'QRIS_' . $transaction->invoice_number . '.png';
                $formattedTotalLabel = 'Total: Rp ' . number_format($displayTotal, 0, ',', '.');
                $invoiceLabel = 'Invoice: ' . $transaction->invoice_number;
            @endphp

            const btnDownloadQris = document.getElementById('btn-download-qris');
            if (btnDownloadQris) {
                btnDownloadQris.addEventListener('click', function() {
                    if (!isDynamicQrReady || !qrisCanvas) {
                        return;
                    }

                    // Buat kartu PNG rapi (Nama Merchant + QR Dinamis + Total Nominal)
                    const cardCanvas = document.createElement('canvas');
                    cardCanvas.width = 420;
                    cardCanvas.height = 510;
                    const ctx = cardCanvas.getContext('2d');

                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, cardCanvas.width, cardCanvas.height);

                    ctx.fillStyle = '#1e40af';
                    ctx.fillRect(0, 0, cardCanvas.width, 76);

                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 20px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText('QRIS CALONASN.ID', cardCanvas.width / 2, 34);
                    ctx.font = '13px sans-serif';
                    ctx.fillText('CALONASN.ID, DIGITAL & KREATIF', cardCanvas.width / 2, 56);

                    ctx.drawImage(qrisCanvas, (cardCanvas.width - 300) / 2, 98, 300, 300);

                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 24px sans-serif';
                    ctx.fillText(@json($formattedTotalLabel), cardCanvas.width / 2, 434);

                    ctx.fillStyle = '#64748b';
                    ctx.font = '13px sans-serif';
                    ctx.fillText(@json($invoiceLabel), cardCanvas.width / 2, 462);
                    ctx.fillText('Nominal otomatis terisi saat scan', cardCanvas.width / 2, 484);

                    const link = document.createElement('a');
                    link.href = cardCanvas.toDataURL('image/png');
                    link.download = @json($dynamicQrisFilename);
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                });
            }

            @if ($hasActiveQris)
            const expiredDate = new Date(@json($expiresAt->toIso8601String())).getTime();
            const timer = setInterval(function() {
                const now = new Date().getTime();
                const distance = expiredDate - now;

                if (distance < 0) {
                    clearInterval(timer);
                    document.getElementById("countdown").innerHTML = "WAKTU HABIS";
                    window.location.reload();
                    return;
                }

                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                document.getElementById("countdown").innerHTML =
                    (days > 0 ? days + ' hari ' : '') +
                    String(hours).padStart(2, '0') + ":" +
                    String(minutes).padStart(2, '0') + ":" +
                    String(seconds).padStart(2, '0');
            }, 1000);
            @endif
        </script>
    @endif
    @if ($trial?->status === 'pending')
        <script>
            let statusTimer;
            let checkingStatus = false;
            let stopStatusCheck = false;

            async function checkPaymentStatus() {
                if (stopStatusCheck || checkingStatus || document.hidden) return;
                clearTimeout(statusTimer);
                checkingStatus = true;
                const request = new AbortController();
                const timeout = setTimeout(() => request.abort(), 5000);
                try {
                    const response = await fetch(@json(route('goqris-trial.status', $trial->id)), {
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                        signal: request.signal
                    });
                    if ([401, 403, 404, 419].includes(response.status)) stopStatusCheck = true;
                    if (response.ok && (await response.json()).status === 'paid') {
                        stopStatusCheck = true;
                        window.location.replace(@json(route('payment.qris-trial.success', $trial->id)));
                    }
                } catch {
                    // Gangguan jaringan tidak mengubah status pembayaran.
                } finally {
                    clearTimeout(timeout);
                    checkingStatus = false;
                    if (!stopStatusCheck && !document.hidden) statusTimer = setTimeout(checkPaymentStatus, 3000);
                }
            }

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) clearTimeout(statusTimer);
                else checkPaymentStatus();
            });
            window.addEventListener('pageshow', checkPaymentStatus);
            checkPaymentStatus();
        </script>
    @endif

    @include('partials.scripts')
</body>

</html>
