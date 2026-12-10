<!doctype html>
<html lang="en">

<head>
    @include('partials.head')

    <title>Upgrade Paket Premium</title>
</head>

<body>
    <!-- Page Content -->
    @include('partials.navbar')
    <!-- Sidebar -->
    @include('partials.navbar-student')

    <div class="db-content">
        <div class="container mb-4">
            <div class="row mb-5">
                <div class="col-12">
                    <h1 class="h2 mb-0">Checkout Pembayaran</h1>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-md-8 offset-md-2">
                    @php
                        $isUpgradePackage = (int) ($tryout->id ?? 1) === 3;
                        $promo24h = $isUpgradePackage ? null : ($promo24h ?? (auth()->check() ? auth()->user()->newMemberPromo() : null));
                        $originalPrice = (int) ($tryout->price ?? 50000);
                        $autoPromoId = $promo24h['promo_id'] ?? '';
                        $autoDiscount = $promo24h ? min($originalPrice, (int) ($promo24h['discount_amount'] ?? 0)) : 0;
                        $initialTotal = max(0, $originalPrice - $autoDiscount) + $uniqueCode;
                    @endphp

                    @if (!$isUpgradePackage)
                        @include('partials.promo-24h-banner', ['showCta' => false, 'compact' => true, 'promo24h' => $promo24h])
                    @endif

                    <div class="card mb-4 shadow-sm border-0">
                        <div class="card-body d-flex justify-content-between align-items-center py-4">
                            <div>
                                <h4 class="text-dark mb-1">{{ $tryout->title ?? 'Paket Tryout CPNS' }}</h4>
                                <span class="text-muted small">Akses penuh ke semua simulasi CAT.</span>
                            </div>
                            <div class="text-end">
                                <span class="text-muted small d-block">Harga Paket</span>
                                <h3 class="fw-bold mb-0 text-dark" id="display-original-price"
                                    data-price="{{ $tryout->price ?? 50000 }}">
                                    Rp {{ number_format($tryout->price ?? 50000, 0, ',', '.') }}
                                </h3>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4 shadow-sm border-0">
                        <div class="card-header bg-white pt-4 pb-0 border-bottom-0">
                            <h3 class="mb-0">Rincian Pembayaran</h3>
                        </div>
                        <div class="card-body py-4">
                            @if (session('error'))
                                <div class="alert alert-warning" role="alert">{{ session('error') }}</div>
                            @endif
                            @if (session('checkout_notice'))
                                <div class="alert alert-info" role="status">{{ session('checkout_notice') }}</div>
                            @endif

                            @if (!$isUpgradePackage)
                                @if (!$isUpgradePackage)
                                    <div class="mb-4 p-3 bg-light rounded border">
                                        <label class="form-label fw-bold">Punya Kode Promo?</label>
                                        <div class="input-group">
                                            <input type="text" id="promo_code_input" class="form-control text-uppercase"
                                                placeholder="Masukkan kode promo..." value="{{ session('checkout_promo_code', $promo24h['code'] ?? '') }}">
                                            <button class="btn btn-dark" type="button" id="btn-apply-promo">Terapkan</button>
                                        </div>
                                        <small id="promo-message" class="d-block mt-2 fw-bold">
                                            @if ($promo24h)
                                                <span class="text-success"><i class="fe fe-check-circle"></i> Promo pendaftar baru {{ $promo24h['code'] }} diterapkan otomatis!</span>
                                            @endif
                                        </small>
                                    </div>
                                @endif
                            @endif

                            <div class="mb-4 px-2">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal:</span>
                                    <span class="fw-bold">Rp
                                        {{ number_format($originalPrice, 0, ',', '.') }}</span>
                                </div>

                                <div class="d-flex justify-content-between mb-2 text-success {{ $autoDiscount > 0 ? '' : 'd-none' }}" id="discount-row">
                                    <span>Potongan Promo:</span>
                                    <span class="fw-bold" id="discount-amount">- Rp {{ number_format($autoDiscount, 0, ',', '.') }}</span>
                                </div>

                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Kode Unik <small class="text-muted">(verifikasi otomatis)</small>:</span>
                                    <span class="fw-bold">+ Rp {{ number_format($uniqueCode, 0, ',', '.') }}</span>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-between fs-4">
                                    <span class="fw-bold">Total Bayar:</span>
                                    <span class="fw-bold text-primary" id="total-price">
                                        Rp {{ number_format($initialTotal, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            <h5 class="mb-3 fw-bold mt-4">Metode Pembayaran</h5>
                            <div class="border rounded p-3 mb-4 d-flex align-items-center bg-light">
                                <i class="bi bi-qr-code-scan text-success fs-2 me-3"></i>
                                <div>
                                    <h5 class="mb-0 fw-bold">QRIS (Semua Pembayaran)</h5>
                                    <small class="text-muted">Mendukung GoPay, OVO, Dana, LinkAja, ShopeePay, dan
                                        M-Banking.</small>
                                </div>
                            </div>

                            @if (($tryout->id ?? 1) == 1)
                                <div class="alert alert-primary border border-primary border-opacity-25 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                                    <div class="small">
                                        <strong class="d-block text-primary"><i class="bi bi-stars me-1"></i>Mau Tryout Unlimited + Full Materi?</strong>
                                        <span class="text-muted">Coba berkali-kali sepuasnya &amp; buka semua bab TWK, TIU, TKP.</span>
                                    </div>
                                    <a href="{{ route('checkout', 2) }}" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold">
                                        Pindah ke Paket Lengkap <i class="fe fe-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            @endif

                            <form action="{{ route('checkout.automatic') }}" method="POST">
                                @csrf
                                <input type="hidden" name="tryout_id" value="{{ $tryout->id ?? 1 }}">

                                <input type="hidden" name="promo_code_id" id="hidden_promo_id" value="{{ $autoPromoId }}">
                                <input type="hidden" name="quoted_total" id="quoted-total" value="{{ $initialTotal }}">

                                <div class="d-grid mt-4">
                                    <button type="submit" id="continue-payment" class="btn btn-primary btn-lg py-3 fw-bold">
                                        Bayar Sekarang via QRIS <i class="fe fe-arrow-right ms-2"></i>
                                    </button>
                                </div>
                                <p class="text-center text-muted small mt-3 mb-0">
                                    <i class="bi bi-shield-lock-fill text-success me-1"></i>
                                    Pembayaran aman via QRIS &bull; Akses langsung aktif otomatis
                                </p>
                            </form>

                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Scroll top -->
    @include('partials.btn-scroll-top')
    <!-- Scripts -->
    @include('partials.scripts')
    <script src="/build/assets/js/vendors/tnsSlider.js"></script>
    <script src="/build/assets/js/vendors/chart.js"></script>
    <script src="/build/assets/js/vendors/navbar-nav.js"></script>


    <script>
        document.getElementById('btn-apply-promo')?.addEventListener('click', function() {
            let codeInput = document.getElementById('promo_code_input');
            let code = codeInput.value.trim();
            let messageEl = document.getElementById('promo-message');
            // Ambil harga asli dari atribut data-price yang kita siapkan di atas
            let originalPrice = parseInt(document.getElementById('display-original-price').getAttribute(
                'data-price'));

            if (code === '') {
                messageEl.innerHTML =
                    '<span class="text-danger"><i class="fe fe-alert-circle"></i> Masukkan kode promo terlebih dahulu!</span>';
                return;
            }

            messageEl.innerHTML =
                '<span class="text-info"><i class="fe fe-loader"></i> Sedang mengecek kode...</span>';
            this.disabled = true;
            const continueButton = document.getElementById('continue-payment');
            continueButton.disabled = true;

            // Pastikan route ini sesuai dengan yang kamu buat di web.php
            fetch('{{ route('transaction.checkPromo') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        code: code
                    })
                })
                .then(response => response.json())
                .then(data => {
                    let btnApply = document.getElementById('btn-apply-promo');

                    if (data.success) {
                        // Tampilkan sukses
                        messageEl.innerHTML = '<span class="text-success"><i class="fe fe-check-circle"></i> ' +
                            data.message + '</span>';

                        // Munculkan baris diskon
                        document.getElementById('discount-row').classList.remove('d-none');

                        // KODE BARU
                        let discountBulat = parseInt(data.discount_amount); // Paksa hilangkan koma desimal

                        document.getElementById('discount-amount').innerText = '- Rp ' + discountBulat
                            .toLocaleString('id-ID');

                        const total = Math.max(0, originalPrice - discountBulat) + @json((int) $uniqueCode);
                        document.getElementById('quoted-total').value = total;
                        document.getElementById('total-price').innerText = 'Rp ' + total.toLocaleString(
                            'id-ID');

                        // Masukkan ID promo ke hidden input form
                        document.getElementById('hidden_promo_id').value = data.promo_id;

                        // Kunci inputan agar tidak bisa diubah lagi
                        codeInput.setAttribute('readonly', true);
                        btnApply.innerText = 'Diterapkan';
                    } else {
                        // Tampilkan error
                        messageEl.innerHTML = '<span class="text-danger"><i class="fe fe-x-circle"></i> ' + data
                            .message + '</span>';
                        document.getElementById('hidden_promo_id').value = '';
                        btnApply.disabled = false;
                    }
                })
                .catch(error => {
                    messageEl.innerHTML =
                        '<span class="text-danger"><i class="fe fe-alert-triangle"></i> Terjadi kesalahan sistem. Coba lagi nanti.</span>';
                    document.getElementById('btn-apply-promo').disabled = false;
                })
                .finally(() => {
                    continueButton.disabled = false;
                });
        });

        @if (session('checkout_promo_code'))
            document.getElementById('btn-apply-promo').click();
        @endif

        if (typeof fbq === 'function') {
            fbq('track', 'InitiateCheckout', {
                content_name: @json($tryout->title ?? 'Paket Tryout CPNS'),
                content_ids: [@json((string) ($tryout->id ?? ''))],
                content_type: 'product',
                value: {{ (int) ($tryout->price ?? 50000) }},
                currency: 'IDR'
            });
        }
    </script>
</body>

</html>
