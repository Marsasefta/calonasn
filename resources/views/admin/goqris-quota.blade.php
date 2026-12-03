<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Kuota GoQRIS - CalonASN.id</title>
</head>
<body>
    <div id="db-wrapper">
        @include('partials.navbar-vertical')
        <div id="page-content">
            @include('partials.dashboard-header')
            <main class="container-fluid p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <h1 class="h2 mb-0">Kuota GoQRIS</h1>
                    <a href="{{ route('admin.goqris.quota') }}" class="btn btn-outline-primary">Muat Ulang</a>
                </div>
                @if ($quota)
                    <div class="row g-3 mb-3">
                        @foreach (['Terpakai Hari Ini' => $quota['usage'], 'Batas Harian' => $quota['limit'], 'Sisa Kuota' => $quota['remaining']] as $label => $value)
                            <div class="col-md-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body">
                                        <h2 class="h6 text-muted">{{ $label }}</h2>
                                        <p class="h2 mb-0">{{ number_format($value, 0, ',', '.') }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <dl class="row mb-0">
                                <dt class="col-sm-3">Paket GoQRIS</dt>
                                <dd class="col-sm-9">{{ $quota['plan'] }}</dd>
                                <dt class="col-sm-3">Reset Kuota</dt>
                                <dd class="col-sm-9 mb-0">{{ $quota['reset'] }}</dd>
                            </dl>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning" role="alert">{{ $quotaError }}</div>
                @endif
            </main>
        </div>
    </div>
    @include('partials.scripts')
</body>
</html>
