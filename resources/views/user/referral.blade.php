<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Referral &amp; Bonus - CalonASN.id</title>
    <style>
        .referral-hero {
            background: radial-gradient(ellipse at top right, #225dc0, transparent 68%), #10254b;
            color: #fff;
        }
        .referral-step {
            width: 2.75rem;
            height: 2.75rem;
        }
    </style>
</head>
<body>
    @include('partials.navbar')
    @include('partials.navbar-student')

    @php
        $target = \App\Services\ReferralProgram::PURCHASES_PER_REWARD;
        $reward = \App\Services\ReferralProgram::REWARD_AMOUNT;
        $bonus = intdiv($available, $target) * $reward;
        $progress = $available % $target;
        $formatMoney = fn ($amount) => 'Rp' . number_format($amount, 0, ',', '.');
        $link = $code ? route('referral.follow', $code) : null;
        $shareText = 'Yuk latihan CAT CPNS di CalonASN! Daftar dan pilih paket tryout lewat link saya: ' . $link;
    @endphp
    <main class="db-content">
        <div class="container py-4" style="max-width: 1080px;">
            @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            <section class="referral-hero rounded-4 p-4 p-md-5 mb-4 shadow-sm">
                <p class="text-white fw-semibold mb-2"><i class="fe fe-gift me-2" aria-hidden="true"></i>Referral &amp; Bonus</p>
                <h1 class="text-white display-5 fw-bold">Ajak {{ $target }} teman beli paket, dapat bonus {{ $formatMoney($reward) }}</h1>
                <p class="text-white mb-2">Pilih bonus dalam bentuk pulsa atau saldo e-wallet.</p>
                <p class="text-white mb-4">Bagikan link pribadimu. Setiap kelipatan {{ $target }} teman baru yang daftar lewat link dan berhasil bayar Paket Premium menghasilkan bonus baru.</p>
                @if ($eligible)
                    <label for="referral-link" class="form-label text-white">Link referral kamu</label>
                    <div class="d-flex flex-wrap gap-2">
                        <input class="form-control flex-grow-1" style="width: min(100%, 22rem);" id="referral-link" readonly value="{{ $link }}">
                        <button type="button" class="btn btn-light" id="copy-referral-link">Salin Link</button>
                        <a class="btn btn-success" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">Bagikan ke WhatsApp</a>
                    </div>
                    <span id="referral-copy-status" class="small d-block mt-2" role="status"></span>
                @endif
            </section>

            <div class="row g-3 mb-4">
                @foreach (['Teman Mendaftar' => $total, 'Sudah Beli Paket' => $paid, 'Menunggu Pembelian' => $total - $paid] as $label => $count)
                    <div class="col-12 col-sm-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="text-muted">{{ $label }}</div>
                                <div class="fs-2 fw-bold">{{ $count }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <section class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h4 mb-3">Daftar Referral Saya</h2>
                    @if ($referrals->isEmpty())
                        <p class="text-muted mb-0">Belum ada teman yang mendaftar lewat link referral kamu.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead><tr><th>Nama</th><th>Tanggal Daftar</th><th>Status Pembelian</th></tr></thead>
                                <tbody>
                                    @foreach ($referrals as $friend)
                                        <tr>
                                            <td>{{ $friend->name }}</td>
                                            <td>{{ $friend->created_at?->format('d/m/Y') ?? '–' }}</td>
                                            <td>
                                                <span class="badge {{ $friend->has_paid_package ? 'bg-success' : 'bg-secondary' }}">
                                                    {{ $friend->has_paid_package ? 'Sudah Beli Paket' : 'Menunggu Pembelian' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        {{ $referrals->links('pagination::bootstrap-5') }}
                    @endif
                </div>
            </section>

            @if ($eligible)
                <div class="row g-3 mb-4">
                    <div class="col-lg-6">
                        <section class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h2 class="h4">Bonus Berikutnya</h2>
                                <p>{{ $progress }} dari {{ $target }} pembelian. Ajak {{ $target - $progress }} teman lagi untuk bonus {{ $formatMoney($reward) }} berikutnya.</p>
                                <div class="d-flex flex-wrap gap-2" aria-hidden="true">
                                    @for ($step = 1; $step <= $target; $step++)
                                        <span class="referral-step rounded-circle d-inline-flex align-items-center justify-content-center fw-bold {{ $step <= $progress ? 'bg-primary text-white' : 'border text-muted' }}">
                                            {{ $step <= $progress ? '✓' : $step }}
                                        </span>
                                    @endfor
                                </div>
                            </div>
                        </section>
                    </div>
                    <div class="col-lg-6">
                        <section class="card h-100 border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h2 class="h4">Bonus Siap Diklaim</h2>
                                <p class="display-6 fw-bold text-primary mb-2">{{ $formatMoney($bonus) }}</p>
                                @if ($bonus > 0)
                                    <form action="{{ route('referral.claim') }}" method="POST">
                                        @csrf
                                        <label for="payout_method" class="form-label">Metode pencairan</label>
                                        <select id="payout_method" name="payout_method" class="form-select mb-2 @error('payout_method') is-invalid @enderror" required>
                                            @foreach (\App\Models\ReferralClaim::PAYOUT_METHODS as $method => $label)
                                                <option value="{{ $method }}" @selected(old('payout_method', 'pulsa') === $method)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('payout_method')
                                            <p class="text-danger small mb-2" role="alert">{{ $message }}</p>
                                        @enderror
                                        <label for="phone" class="form-label">Nomor HP tujuan sesuai metode yang dipilih</label>
                                        <div class="d-flex flex-wrap gap-2">
                                            <input class="form-control flex-grow-1 @error('phone') is-invalid @enderror" style="width: min(100%, 13rem);" id="phone" name="phone" type="tel" autocomplete="tel" maxlength="16" required placeholder="081234567890" value="{{ old('phone', auth()->user()->phone) }}">
                                            <button class="btn btn-primary" type="submit">Klaim Bonus</button>
                                        </div>
                                    </form>
                                @else
                                    <p class="text-muted mb-0">Bonus tersedia setelah {{ $target }} pembelian referral terkumpul.</p>
                                @endif
                                @error('phone')
                                    <p class="text-danger small mt-2 mb-0" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </section>
                    </div>
                </div>
            @endif

            @if ($eligible || $claims->total())
                <section class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3">Riwayat Klaim</h2>
                        @if ($claims->isEmpty())
                            <p class="text-muted mb-0">Belum ada pengajuan bonus.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead><tr><th>Tanggal</th><th>Metode</th><th>Nomor Tujuan</th><th>Nominal</th><th>Status</th></tr></thead>
                                    <tbody>
                                        @foreach ($claims as $claim)
                                            <tr>
                                                <td>{{ $claim->created_at->format('d/m/Y H:i') }}</td>
                                                <td>{{ \App\Models\ReferralClaim::PAYOUT_METHODS[$claim->payout_method] }}</td>
                                                <td>{{ $claim->phone }}</td>
                                                <td>{{ $formatMoney($claim->amount) }}</td>
                                                <td>{{ \App\Models\ReferralClaim::LABELS[$claim->status] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            {{ $claims->links('pagination::bootstrap-5') }}
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </main>
    @include('partials.scripts')
    <script src="/build/assets/js/vendors/navbar-nav.js"></script>
    @if ($eligible)
        <script>
            document.getElementById('copy-referral-link').addEventListener('click', async function () {
                const link = document.getElementById('referral-link');
                const status = document.getElementById('referral-copy-status');
                try {
                    await navigator.clipboard.writeText(link.value);
                    status.textContent = 'Link berhasil disalin.';
                } catch {
                    link.select();
                    status.textContent = 'Link sudah dipilih. Salin dari kolom di atas.';
                }
            });
        </script>
    @endif
</body>
</html>
