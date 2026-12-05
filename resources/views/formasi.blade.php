@extends('layouts.landing')

@section('title', 'Daftar Formasi CPNS | CalonASN')

@section('content')
    <main class="container py-5">
        <div class="rounded-4 p-4 p-md-5 mb-4 text-white shadow-sm" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #0ea5e9 100%);">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <span class="badge bg-white text-primary fw-bold rounded-pill px-3 py-1 mb-2">INFO FORMASI CASN</span>
                    <h1 class="display-6 fw-bold text-white mb-2">Daftar Formasi CPNS</h1>
                    <p class="text-white-50 mb-0">
                        Cari jabatan, instansi, lokasi penempatan, atau jurusan pendidikan yang sesuai. Pantau pengumuman resmi di
                        <a href="https://sscasn.bkn.go.id/daftar-formasi/" target="_blank" rel="noopener" class="text-white fw-semibold text-decoration-underline">SSCASN BKN</a>.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('demo.cat') }}" class="btn btn-warning fw-bold rounded-pill px-4 py-2 text-dark shadow-sm">
                        <i class="fe fe-play-circle me-1"></i> Coba Simulasi CAT Gratis
                    </a>
                </div>
            </div>
        </div>

        @if ($catalog)
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3 p-md-4">
                    <form action="{{ route('formasi.index') }}" method="GET">
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-white border-end-0"><i class="fe fe-search text-muted"></i></span>
                            <input type="search" class="form-control border-start-0" id="formasi-search" name="q" maxlength="150"
                                value="{{ $query }}" placeholder="Cari jabatan atau lokasi, mis. Analis, Bandung">
                        </div>

                        <div class="row g-2 g-md-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label for="filter-instansi" class="form-label small fw-semibold text-muted mb-1">Instansi</label>
                                <select id="filter-instansi" name="instansi" class="form-select">
                                    <option value="">Semua instansi</option>
                                    @foreach ($instansiOptions as $optInstansi)
                                        <option value="{{ $optInstansi }}" {{ $instansi === $optInstansi ? 'selected' : '' }}>
                                            {{ $optInstansi }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="filter-jurusan" class="form-label small fw-semibold text-muted mb-1">Jurusan</label>
                                <input type="text" id="filter-jurusan" name="jurusan" list="jurusan-options" class="form-control" maxlength="150"
                                    value="{{ $jurusan }}" placeholder="Ketik atau pilih, mis. S-1 MANAJEMEN">
                                <datalist id="jurusan-options">
                                    @foreach ($jurusanOptions as $optJurusan)
                                        <option value="{{ $optJurusan }}">
                                    @endforeach
                                </datalist>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="filter-lokasi" class="form-label small fw-semibold text-muted mb-1">Domisili (provinsi)</label>
                                <select id="filter-lokasi" name="lokasi" class="form-select">
                                    <option value="">Semua daerah</option>
                                    @foreach ($provinsiOptions as $optProvinsi)
                                        <option value="{{ $optProvinsi }}" {{ $lokasi === $optProvinsi ? 'selected' : '' }}>
                                            {{ $optProvinsi }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="filter-jenjang" class="form-label small fw-semibold text-muted mb-1">Jenjang</label>
                                <select id="filter-jenjang" name="jenjang" class="form-select">
                                    <option value="">Semua jenjang</option>
                                    <option value="SLTA" {{ $jenjang === 'SLTA' ? 'selected' : '' }}>SLTA / SMA / SMK</option>
                                    <option value="D-III" {{ $jenjang === 'D-III' ? 'selected' : '' }}>D-III</option>
                                    <option value="D-IV" {{ $jenjang === 'D-IV' ? 'selected' : '' }}>D-IV</option>
                                    <option value="S-1" {{ $jenjang === 'S-1' ? 'selected' : '' }}>S-1</option>
                                    <option value="S-2" {{ $jenjang === 'S-2' ? 'selected' : '' }}>S-2</option>
                                    <option value="S-3" {{ $jenjang === 'S-3' ? 'selected' : '' }}>S-3</option>
                                    <option value="PROFESI" {{ $jenjang === 'PROFESI' ? 'selected' : '' }}>Profesi</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="filter-jenis" class="form-label small fw-semibold text-muted mb-1">Jenis formasi</label>
                                <select id="filter-jenis" name="jenis_formasi" class="form-select">
                                    <option value="">Semua jenis</option>
                                    @foreach ($jenisOptions as $optJenis)
                                        <option value="{{ $optJenis }}" {{ $jenisFormasi === $optJenis ? 'selected' : '' }}>
                                            {{ $optJenis }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="filter-sort" class="form-label small fw-semibold text-muted mb-1">Urutkan</label>
                                <select id="filter-sort" name="sort" class="form-select">
                                    <option value="kuota_desc" {{ $sort === 'kuota_desc' ? 'selected' : '' }}>Kebutuhan terbanyak</option>
                                    <option value="kuota_asc" {{ $sort === 'kuota_asc' ? 'selected' : '' }}>Kebutuhan tersedikit</option>
                                    <option value="jabatan_asc" {{ $sort === 'jabatan_asc' ? 'selected' : '' }}>Jabatan (A-Z)</option>
                                    <option value="instansi_asc" {{ $sort === 'instansi_asc' ? 'selected' : '' }}>Instansi (A-Z)</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                            <span class="text-muted small">
                                Menampilkan <strong class="text-dark">{{ number_format($formasiList->total(), 0, ',', '.') }}</strong> formasi
                                @if (!empty($activeFilters))
                                    (terfilter)
                                @endif
                            </span>
                            <div class="d-flex align-items-center gap-2">
                                @if (!empty($activeFilters))
                                    <a href="{{ route('formasi.index') }}" class="btn btn-link text-decoration-none text-muted fw-semibold px-2">Reset filter</a>
                                @endif
                                <button class="btn btn-primary px-4 fw-semibold rounded-pill text-nowrap" type="submit">
                                    <i class="fe fe-search me-1"></i> Cari Formasi
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="row g-3">
            @forelse ($formasiList as $formasi)
                @php
                    $pendidikanList = $formasi['kualifikasi_pendidikan'] ?? [];
                    $previewPendidikan = array_slice($pendidikanList, 0, 5);
                    $sisaPendidikan = array_slice($pendidikanList, 5);
                @endphp
                <div class="col-12 col-lg-6">
                    <article class="card h-100 border shadow-sm rounded-4">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 mb-2">
                                        {{ $formasi['jenis_formasi'] ?: 'Umum' }}
                                    </span>
                                    <h2 class="h5 fw-bold mb-1">{{ $formasi['jabatan'] }}</h2>
                                    <p class="text-muted small mb-0 fw-semibold">{{ $formasi['instansi'] }}</p>
                                </div>
                                <div class="bg-light border rounded-3 px-3 py-2 text-center flex-shrink-0">
                                    <div class="fs-4 fw-bolder text-primary lh-1">{{ number_format($formasi['jumlah_kebutuhan'], 0, ',', '.') }}</div>
                                    <div class="small text-muted" style="font-size: 0.72rem;">Kuota</div>
                                </div>
                            </div>

                            <div class="mb-3 small">
                                <div class="text-muted fw-semibold mb-1"><i class="fe fe-map-pin me-1"></i> Penempatan</div>
                                <div class="text-dark">{{ $formasi['lokasi_penempatan'] ?: 'Belum tercantum' }}</div>
                            </div>

                            <div class="mt-auto">
                                <div class="text-muted small fw-semibold mb-2"><i class="fe fe-book-open me-1"></i> Kualifikasi Pendidikan</div>
                                @if (!empty($previewPendidikan))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($previewPendidikan as $pendidikan)
                                            <span class="badge bg-light text-dark border fw-normal">{{ $pendidikan }}</span>
                                        @endforeach
                                    </div>
                                    @if (!empty($sisaPendidikan))
                                        <details class="mt-2">
                                            <summary class="small text-primary fw-semibold" style="cursor: pointer;">
                                                +{{ count($sisaPendidikan) }} jurusan lainnya
                                            </summary>
                                            <div class="d-flex flex-wrap gap-1 mt-2">
                                                @foreach ($sisaPendidikan as $pendidikan)
                                                    <span class="badge bg-light text-dark border fw-normal">{{ $pendidikan }}</span>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                @else
                                    <span class="text-muted small">Belum tercantum</span>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                        <p class="text-muted mb-0">{{ $catalog ? 'Tidak ada formasi yang cocok dengan pencarian Anda.' : 'Katalog formasi belum tersedia.' }}</p>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $formasiList->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </main>
@endsection
