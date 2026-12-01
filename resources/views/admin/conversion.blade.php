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
                <h1 class="h2 fw-bold mb-2">Konversi pendaftar</h1>
                <p class="text-muted mb-4">Aktivitas dalam tujuh hari pertama setelah daftar. Laporan mencakup pendaftar yang sudah diamati minimal tujuh hari.</p>

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h5">Demo publik</h2>
                        <p class="text-muted">Total sesi browser sejak pelacakan demo publik aktif.</p>
                        <p class="mb-0">
                            Mulai demo <strong>{{ number_format($publicDemoStarted, 0, ',', '.') }}</strong>
                            <span class="ms-3">Selesai demo <strong>{{ number_format($publicDemoFinished, 0, ',', '.') }}</strong></span>
                        </p>
                    </div>
                </div>

                @if ($total === 0)
                    <div class="alert alert-info">Laporan akan terisi setelah pendaftar yang tercatat sejak pelacakan aktif mencapai tujuh hari.</div>
                @endif

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Tahap</th>
                                    <th scope="col" class="text-end">Pengguna unik</th>
                                    <th scope="col" class="text-end">% pendaftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as [$label, $count, $percentage])
                                    <tr>
                                        <th scope="row">{{ $label }}</th>
                                        <td class="text-end">{{ number_format($count, 0, ',', '.') }}</td>
                                        <td class="text-end">{{ $percentage }}</td>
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
