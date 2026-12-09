<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Konversi | Admin CalonASN</title>
</head>
<body>
    <div id="db-wrapper">
        @include('partials.navbar-vertical')

        <main id="page-content">
            @include('partials.dashboard-header')

            <section class="container-fluid p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h1 class="h2 fw-bold mb-1">Konversi pendaftar</h1>
                        <p class="text-muted mb-0">
                            @if ($period === 'cohort_7d')
                                Aktivitas dalam 7 hari pertama setelah daftar (pendaftar yang sudah diamati minimal 7 hari).
                            @elseif ($period === 'today')
                                Aktivitas pendaftar yang mendaftar hari ini.
                            @elseif ($period === 'last_7d')
                                Aktivitas pendaftar dalam 7 hari terakhir.
                            @else
                                Seluruh pendaftar sejak pelacakan aktif.
                            @endif
                        </p>
                    </div>
                    <div class="btn-group" role="group" aria-label="Filter periode">
                        @php
                            $periods = [
                                'cohort_7d' => 'Cohort 7 Hari',
                                'today' => 'Hari Ini',
                                'last_7d' => '7 Hari Terakhir',
                                'all' => 'Semua Waktu',
                            ];
                        @endphp
                        @foreach ($periods as $key => $label)
                            <a href="{{ route('admin.conversion.index', ['period' => $key]) }}"
                               class="btn btn-sm {{ $period === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h2 class="h5 mb-1">Demo publik</h2>
                            <p class="text-muted small mb-0">Total sesi browser anonim sejak pelacakan demo publik aktif.</p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-4">
                            <div>Mulai demo <strong class="ms-1">{{ number_format($publicDemoStarted, 0, ',', '.') }}</strong></div>
                            <div>Selesai demo <strong class="ms-1">{{ number_format($publicDemoFinished, 0, ',', '.') }}</strong></div>
                            <span class="badge bg-primary-subtle text-primary px-3 py-2">Rasio selesai: {{ $publicDemoRate }}</span>
                        </div>
                    </div>
                </div>

                @if ($total === 0)
                    <div class="alert alert-info">Belum ada data pendaftar pada periode ini.</div>
                @endif

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Tahap</th>
                                    <th scope="col" class="text-end">Pengguna unik</th>
                                    <th scope="col" style="min-width: 220px;">% pendaftar</th>
                                    <th scope="col" class="text-end">Dari tahap sebelumnya</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <th scope="row">{{ $row['label'] }}</th>
                                        <td class="text-end fw-semibold">{{ number_format($row['count'], 0, ',', '.') }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 8px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, $row['pct_num']) }}%"></div>
                                                </div>
                                                <span class="text-end small fw-semibold" style="min-width: 48px;">{{ $row['pct_total'] }}</span>
                                            </div>
                                        </td>
                                        <td class="text-end text-muted">{{ $row['pct_prev'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
    @include('partials.scripts')
</body>
</html>
