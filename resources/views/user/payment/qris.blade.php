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

                    @if (empty($transaction->payment_proof))
                        <!-- HEADER GRADIENT -->
                        <div class="gradient-header">
                            <h2 class="fw-bold mb-2 text-white">Selesaikan Pembayaran</h2>
                            <p class="text-white-50 mb-4 px-3">Pindai kode QRIS di bawah ini menggunakan aplikasi
                                E-Wallet atau Mobile Banking Anda.</p>

                            <div class="timer-badge">
                                <i class="fe fe-clock me-1"></i> Sisa Waktu: <span id="countdown">Menghitung...</span>
                            </div>
                        </div>

                        <!-- BODY QR & UPLOAD -->
                        <div class="card-body px-4 px-md-5 text-center pb-5">
                            <div class="qr-wrapper">
                                <div class="mb-2">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fw-bold" style="font-size: 0.72rem;">
                                        <i class="fe fe-check-circle me-1"></i> Nominal Otomatis Terisi
                                    </span>
                                    <div class="fw-bold text-dark mt-1" style="font-size: 0.85rem;">
                                        CALONASN.ID, DIGITAL &amp; KREATIF
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                        NMID: ID1026520438148
                                    </small>
                                </div>

                                <canvas id="dynamic-qris-canvas" class="d-none mx-auto"></canvas>
                                <img id="qris-fallback-img" src="{{ asset('image/qris.jpeg') }}" alt="QRIS Payment">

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
                                    {{ number_format($transaction->total_amount, 0, ',', '.') }}</h1>

                                <div class="mb-2">
                                    <button type="button" id="btn-copy-amount"
                                        data-amount="{{ (int) $transaction->total_amount }}"
                                        class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                        <i class="fe fe-copy me-1"></i> Salin Nominal ({{ (int) $transaction->total_amount }})
                                    </button>
                                </div>

                                @if ($transaction->discount_amount > 0)
                                    <div class="badge bg-success text-white mt-3 px-3 py-2 rounded-pill shadow-sm">
                                        <i class="fe fe-gift me-1"></i> Promo Terpakai: Hemat Rp
                                        {{ number_format($transaction->discount_amount, 0, ',', '.') }}
                                    </div>
                                @endif

                                <p class="text-muted small mt-2 mb-0">
                                    Harga paket Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                                    · Kode unik +Rp {{ number_format($transaction->unique_code ?? 0, 0, ',', '.') }}
                                </p>

                                <p class="text-muted small mt-3 mb-0">No. Invoice: <strong
                                        class="text-dark">{{ $transaction->invoice_number }}</strong></p>
                            </div>

                            <hr class="my-4 border-light">

                            <h5 class="fw-bold text-dark mb-2">Konfirmasi Pembayaran</h5>
                            <p class="text-muted small mb-4">Sudah transfer? Wajib unggah bukti transfer/screenshot agar
                                Admin dapat segera memverifikasi pesanan Anda.</p>

                            @if ($errors->any())
                                <div class="alert alert-danger border-0 text-start small mb-4 rounded-3 shadow-sm">
                                    <ul class="mb-0 list-unstyled">
                                        @foreach ($errors->all() as $error)
                                            <li><i class="fe fe-alert-circle me-1"></i> {{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form action="{{ route('payment.upload', $transaction->invoice_number) }}" method="POST"
                                enctype="multipart/form-data" id="payment-upload-form">
                                @csrf
                                <div class="upload-zone mb-4" id="upload-zone">
                                    <input type="file" id="payment_proof" name="payment_proof"
                                        accept="image/jpeg,image/png,image/jpg" required
                                        onchange="previewFileName(this)">
                                    <i class="fe fe-upload-cloud fs-1 text-primary mb-2 d-block"></i>
                                    <h6 class="fw-bold mb-1">Klik atau Tarik File Bukti Transfer</h6>
                                    <p class="text-muted small mb-0" id="file-name">Format JPG, JPEG, PNG (Maks 15MB)
                                    </p>
                                </div>

                                <button type="submit" class="btn btn-glow w-100 d-flex align-items-center justify-content-center" id="btn-submit-proof">
                                    <span class="spinner-border spinner-border-sm me-2 d-none" id="upload-spinner" role="status" aria-hidden="true"></span>
                                    <span id="upload-btn-text">Kirim Bukti Pembayaran <i class="fe fe-arrow-right ms-2"></i></span>
                                </button>
                            </form>

                            <div id="upload-loading-overlay" class="d-none position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center" style="background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); z-index: 9999;">
                                <div class="bg-white rounded-4 shadow-lg p-4 text-center mx-3" style="max-width: 340px; width: 100%;">
                                    <div class="spinner-border text-primary mb-3" style="width: 2.75rem; height: 2.75rem;" role="status" aria-hidden="true"></div>
                                    <h5 class="fw-bold text-dark mb-1">Memverifikasi Pembayaran...</h5>
                                    <p class="text-muted small mb-0">Mohon tunggu sebentar, sistem sedang mengecek bukti transfer Anda. Jangan tutup halaman ini.</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- STATUS REVIEW -->
                        <div class="gradient-header py-5"
                            style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding-bottom: 3rem;">
                            <h2 class="fw-bold mb-2 text-white"><i class="fe fe-check-circle me-2"></i>Bukti Diterima
                            </h2>
                            <p class="text-white-50 mb-0">Pembayaran Anda sedang dalam proses verifikasi Admin</p>
                        </div>
                        <div class="card-body px-4 px-md-5 text-center pb-5">
                            <div class="qr-wrapper mt-0 mb-4"
                                style="border-radius: 16px; padding: 0.5rem; max-width: 250px;">
                                <img src="{{ asset('storage/' . $transaction->payment_proof) }}"
                                    alt="Bukti Transfer User" class="img-fluid rounded" style="object-fit: contain;">
                            </div>

                            <p class="text-muted small text-uppercase fw-bold tracking-wider mb-1">Total Tagihan</p>
                            <h2 class="fw-bold text-dark mb-4 lh-1">Rp
                                {{ number_format($transaction->total_amount, 0, ',', '.') }}</h2>

                            <div class="alert bg-light border-0 text-start small p-3 rounded-4 mb-4">
                                <strong><i class="fe fe-info me-1"></i> Mohon Bersabar</strong><br>
                                Admin sedang memverifikasi mutasi bank. Halaman ini akan berubah otomatis setelah
                                transaksi disetujui, atau Anda dapat mengecek status di Riwayat Transaksi.
                            </div>

                            <a href="{{ route('riwayat') }}"
                                class="btn btn-outline-primary w-100 py-3 rounded-pill fw-bold">
                                <i class="fe fe-clock me-2"></i> Cek Riwayat Transaksi
                            </a>
                        </div>
                    @endif
                </div>

                <div class="text-center mt-3 opacity-75">
                    <span class="text-muted small fw-medium">Transaksi Aman & Terverifikasi</span>
                </div>
            </div>
        </div>
        </div>
    </div>

    @if (empty($transaction->payment_proof))
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            const dynamicQrisPayload = @json($dynamicQrisPayload ?? '');
            const qrisCanvas = document.getElementById('dynamic-qris-canvas');
            const fallbackImg = document.getElementById('qris-fallback-img');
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
                        if (fallbackImg) {
                            fallbackImg.classList.add('d-none');
                        }
                    }
                });
            }

            @php
                $fallbackQrisUrl = asset('image/qris.jpeg');
                $fallbackQrisFilename = 'QRIS_' . $transaction->invoice_number . '.jpeg';
                $dynamicQrisFilename = 'QRIS_' . $transaction->invoice_number . '.png';
                $formattedTotalLabel = 'Total: Rp ' . number_format($transaction->total_amount, 0, ',', '.');
                $invoiceLabel = 'Invoice: ' . $transaction->invoice_number;
            @endphp

            const btnDownloadQris = document.getElementById('btn-download-qris');
            if (btnDownloadQris) {
                btnDownloadQris.addEventListener('click', function() {
                    if (!isDynamicQrReady || !qrisCanvas) {
                        const a = document.createElement('a');
                        a.href = @json($fallbackQrisUrl);
                        a.download = @json($fallbackQrisFilename);
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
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

            const btnCopyAmount = document.getElementById('btn-copy-amount');
            if (btnCopyAmount) {
                btnCopyAmount.addEventListener('click', function() {
                    const amount = this.getAttribute('data-amount');
                    const originalHtml = this.innerHTML;
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(amount).then(() => {
                            this.innerHTML = '<i class="fe fe-check me-1"></i> Nominal Tersalin!';
                            this.classList.remove('btn-outline-secondary');
                            this.classList.add('btn-success', 'text-white');
                            setTimeout(() => {
                                this.innerHTML = originalHtml;
                                this.classList.remove('btn-success', 'text-white');
                                this.classList.add('btn-outline-secondary');
                            }, 2000);
                        });
                    }
                });
            }

            const expiredDate = new Date("{{ $transaction->expired_at }}").getTime();
            const timer = setInterval(function() {
                const now = new Date().getTime();
                const distance = expiredDate - now;

                if (distance < 0) {
                    clearInterval(timer);
                    document.getElementById("countdown").innerHTML = "WAKTU HABIS";
                    setTimeout(() => window.location.reload(), 1500);
                    return;
                }

                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                document.getElementById("countdown").innerHTML =
                    String(hours).padStart(2, '0') + ":" +
                    String(minutes).padStart(2, '0') + ":" +
                    String(seconds).padStart(2, '0');
            }, 1000);

            function previewFileName(input) {
                const fileName = input.files[0] ? input.files[0].name : "Format JPG, JPEG, PNG (Maks 15MB)";
                const textElement = document.getElementById('file-name');
                textElement.innerHTML = `<strong class="text-primary">${fileName}</strong>`;
            }

            const paymentUploadForm = document.getElementById('payment-upload-form');
            if (paymentUploadForm) {
                paymentUploadForm.addEventListener('submit', function() {
                    const fileInput = document.getElementById('payment_proof');
                    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                        return;
                    }

                    const submitBtn = document.getElementById('btn-submit-proof');
                    const spinner = document.getElementById('upload-spinner');
                    const btnText = document.getElementById('upload-btn-text');
                    const overlay = document.getElementById('upload-loading-overlay');

                    if (submitBtn) submitBtn.disabled = true;
                    if (spinner) spinner.classList.remove('d-none');
                    if (btnText) btnText.textContent = 'Sedang Memverifikasi...';
                    if (overlay) {
                        overlay.classList.remove('d-none');
                        overlay.classList.add('d-flex');
                    }
                });
            }

            // Periksa status pembayaran yang tersimpan di CalonASN.
            setInterval(function() {
                fetch(@json(route('payment.check.status', ['invoice' => $transaction->invoice_number])), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.ok ? res.json() : null)
                .then(data => {
                    if (data && data.status === 'success') {
                        window.location.href = @json(route('payment.success'));
                    }
                })
                .catch(() => {});
            }, 4000);

            if (typeof fbq === 'function') {
                fbq('track', 'AddPaymentInfo', {
                    content_name: @json($transaction->tryout->title ?? 'Paket Tryout CPNS'),
                    content_ids: [@json((string) ($transaction->tryout_id ?? ''))],
                    content_type: 'product',
                    value: {{ (int) ($transaction->total_amount ?? $transaction->amount ?? 0) }},
                    currency: 'IDR'
                });
            }
        </script>
    @endif

    @include('partials.scripts')
</body>

</html>
