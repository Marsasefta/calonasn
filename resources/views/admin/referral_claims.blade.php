<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Klaim Bonus Referral - CalonASN.id</title>
</head>
<body>
    <div id="db-wrapper">
        @include('partials.navbar-vertical')
        <div id="page-content">
            @include('partials.dashboard-header')
            <main class="container-fluid p-4">
                <h1 class="h2 mb-3">Klaim Bonus Referral</h1>
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @error('status')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr><th>Pengajuan</th><th>Peserta</th><th>Metode</th><th>Nomor Tujuan</th><th>Pembeli</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($claims as $claim)
                                        <tr>
                                            <td>#{{ $claim->id }}<br><small>{{ $claim->created_at->format('d/m/Y H:i') }}</small></td>
                                            <td>{{ $claim->user?->name ?? 'Akun dihapus' }}<br><small class="text-muted">{{ $claim->user?->email }}</small></td>
                                            <td>{{ \App\Models\ReferralClaim::PAYOUT_METHODS[$claim->payout_method] }}</td>
                                            <td>{{ $claim->phone }}</td>
                                            <td>{{ $claim->referral_count }}</td>
                                            <td>Rp{{ number_format($claim->amount, 0, ',', '.') }}</td>
                                            <td>{{ \App\Models\ReferralClaim::LABELS[$claim->status] }}</td>
                                            <td>
                                                @if (isset(\App\Models\ReferralClaim::TRANSITIONS[$claim->status]))
                                                    <form action="{{ route('admin.referral.update', $claim) }}" method="POST" class="d-flex flex-wrap gap-2">
                                                        @csrf
                                                        @method('PATCH')
                                                        @if ($claim->status === 'pending')
                                                            <button type="submit" name="status" value="processing" class="btn btn-primary btn-sm">Proses</button>
                                                        @else
                                                            <button type="submit" name="status" value="sent" class="btn btn-success btn-sm" onclick="return confirm('Bonus sudah dikirim sesuai metode dan nomor tujuan?')">Tandai Sudah Dikirim</button>
                                                        @endif
                                                        <button type="submit" name="status" value="cancelled" class="btn btn-outline-danger btn-sm" onclick="return confirm('Batalkan klaim dan kembalikan kuota referral?')">Batalkan</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-muted text-center py-4">Belum ada pengajuan bonus.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $claims->links('pagination::bootstrap-5') }}
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="fw-bold mb-0">Peserta yang Sudah Dapat Referral</h5>
                                <small class="text-muted">Pantauan peserta yang sudah berhasil mengajak teman mendaftar</small>
                            </div>
                            <span class="badge bg-primary">{{ $referrers->count() }} Peserta</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Peserta</th>
                                        <th>Kode Referral</th>
                                        <th class="text-center">Teman Daftar</th>
                                        <th class="text-center">Sudah Beli</th>
                                        <th class="text-center">Belum Diklaim</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($referrers as $ref)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <div class="fw-semibold">{{ $ref->name }}</div>
                                                <small class="text-muted">{{ $ref->email }}</small>
                                            </td>
                                            <td><code>{{ strtoupper($ref->short_referral_code ?? $ref->referral_code ?? '-') }}</code></td>
                                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $ref->total_referrals }}</span></td>
                                            <td class="text-center"><span class="badge bg-success">{{ $ref->paid_referrals }}</span></td>
                                            <td class="text-center">
                                                <span class="badge {{ $ref->unclaimed_referrals >= 5 ? 'bg-warning text-dark' : 'bg-secondary' }}">
                                                    {{ $ref->unclaimed_referrals }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-muted text-center py-4">Belum ada peserta yang mendapatkan referral.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    @include('partials.scripts')
</body>
</html>
