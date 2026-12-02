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
            </main>
        </div>
    </div>
    @include('partials.scripts')
</body>
</html>
