<!doctype html>
<html lang="id">

<head>
    @include('partials.head')
    <title>Ruang Belajar SKD - CalonASN.id</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        .hover-lift {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }

        @media (hover: hover) {
            .hover-lift:hover {
                transform: translateY(-6px);
                box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, .14) !important;
            }
        }

        .materi-cat-desc {
            font-size: 0.96rem;
            line-height: 1.65;
        }

        .materi-cat-icon {
            width: 54px;
            height: 54px;
        }

        @media (min-width: 768px) {
            .materi-cat-icon {
                width: 60px;
                height: 60px;
            }
        }
    </style>
</head>

<body>
    @include('partials.navbar')
    @include('partials.navbar-student')

    <div class="db-content">
        <div class="container-fluid py-3 py-md-4">

            <div class="row mb-4">
                <div class="col-12 d-flex align-items-start align-items-sm-center gap-3">
                    <div class="bg-primary text-white rounded-3 p-2.5 shadow-sm flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor"
                            viewBox="0 0 16 16">
                            <path
                                d="M1 2.828c.885-.37 2.154-.769 3.388-.893 1.33-.134 2.458.063 3.112.752v9.746c-.935-.53-2.12-.603-3.213-.493-1.18.12-2.37.461-3.287.811zm7.5-.141c.654-.689 1.782-.886 3.112-.752 1.234.124 2.503.523 3.388.893v9.923c-.918-.35-2.107-.692-3.287-.81-1.094-.111-2.278-.039-3.213.492zM8 1.783C7.015.936 5.587.815 4.287.94c-1.514.153-3.042.672-3.994 1.105A.5.5 0 0 0 0 2.5v11a.5.5 0 0 0 .707.455c.882-.4 2.303-.881 3.68-1.02 1.409-.142 2.59.087 3.223.877a.5.5 0 0 0 .78 0c.633-.79 1.814-1.019 3.222-.877 1.378.139 2.8.62 3.681 1.02A.5.5 0 0 0 16 13.5v-11a.5.5 0 0 0-.293-.455c-.952-.433-2.48-.952-3.994-1.105C10.413.815 8.985.936 8 1.783" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h2 class="fw-bold text-dark mb-0 h3">Ruang Belajar SKD</h2>
                            @if ($hasFullAccess)
                                <span
                                    class="badge bg-success-soft text-success border border-success rounded-pill px-3 py-1 fw-bold small">
                                    <i class="bi bi-patch-check-fill me-1"></i> Modul Lengkap Aktif
                                </span>
                            @else
                                <span
                                    class="badge bg-primary-soft text-primary border border-primary rounded-pill px-3 py-1 fw-bold small">
                                    <i class="bi bi-book-half me-1"></i> Free Trial Modul
                                </span>
                            @endif
                        </div>
                        <p class="text-muted small fs-md-6 mb-0">
                            Pahami konsep dasar kisi-kisi resmi sebelum bertempur di simulasi Tryout CAT.
                        </p>
                    </div>
                </div>
            </div>

            @if (!$hasFullAccess)
                @include('partials.promo-24h-banner', ['showCta' => false, 'compact' => true, 'promo24h' => $promo24h ?? null])
            @endif

            <div class="row g-3 g-md-4">
                @foreach ($categories as $category)
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="card border-0 shadow-sm rounded-4 h-100 hover-lift">
                            <div class="card-body p-3 p-sm-4 d-flex flex-column">

                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="bg-{{ $category->color_theme }} text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm materi-cat-icon">
                                        <i class="{{ $category->icon }} fs-2"></i>
                                    </div>

                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-1.5 mb-1.5 flex-wrap">
                                            <span
                                                class="badge bg-{{ $category->color_theme }}-subtle text-{{ $category->color_theme }} fw-semibold border border-{{ $category->color_theme }}">
                                                {{ $category->materials_count }} Materi
                                            </span>
                                            @if ($hasFullAccess)
                                                <span
                                                    class="badge bg-success-soft text-success border border-success fw-semibold"
                                                    style="font-size: 0.72rem;">
                                                    <i class="bi bi-patch-check-fill me-1"></i> Full Akses
                                                </span>
                                            @else
                                                <span
                                                    class="badge bg-danger-soft text-danger border border-danger border-opacity-25 fw-semibold"
                                                    style="font-size: 0.72rem;">
                                                    <i class="bi bi-unlock-fill me-1"></i> {{ $category->free_count ?? 1 }} Gratis • {{ $category->locked_count ?? 0 }} Terkunci
                                                </span>
                                            @endif
                                        </div>
                                        <h4 class="fw-bold mb-0 h5 text-dark">{{ $category->name }}</h4>
                                    </div>
                                </div>

                                <p class="text-muted mb-3 flex-grow-1 materi-cat-desc">
                                    {{ $category->description }}
                                </p>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                                        <span class="small fw-semibold text-muted">Progres Membaca</span>
                                        <span
                                            class="small fw-bold text-{{ $category->color_theme }}">{{ $category->completed_count ?? 0 }}/{{ $category->materials_count }}
                                            Selesai ({{ $category->progress_percent ?? 0 }}%)</span>
                                    </div>
                                    <div class="progress rounded-pill" style="height: 7px;">
                                        <div class="progress-bar bg-{{ $category->color_theme }} rounded-pill" role="progressbar"
                                            style="width: {{ $category->progress_percent ?? 0 }}%;"
                                            aria-valuenow="{{ $category->progress_percent ?? 0 }}" aria-valuemin="0"
                                            aria-valuemax="100"></div>
                                    </div>
                                </div>

                                <div class="mt-auto">
                                    <a href="{{ route('materi.show', $category->slug) }}"
                                        class="btn btn-outline-{{ $category->color_theme }} w-100 rounded-pill fw-bold py-2 d-flex align-items-center justify-content-center">
                                        {{ ($category->completed_count ?? 0) > 0 ? 'Lanjutkan Belajar' : 'Mulai Belajar' }}
                                        <i class="bi bi-play-circle-fill ms-2 fs-5"></i>
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Kartu Khusus Tips & Trik CAT --}}
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%); border: 1px solid rgba(37, 99, 235, 0.2) !important;">
                        <div class="card-body p-3 p-md-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 48px; height: 48px;">
                                    <i class="fe fe-zap fs-4"></i>
                                </div>
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <h5 class="fw-bold text-dark mb-0">Tips &amp; Trik CAT (Quick Mastery)</h5>
                                        <span class="badge {{ $hasFullAccess ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' }} rounded-pill px-2.5 py-1 small fw-bold">
                                            {{ $hasFullAccess ? 'Premium Aktif' : '3 Preview Gratis' }}
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        Pelajari strategi cepat pengerjaan soal TWK, TIU, TKP, PPPK &amp; Strategi CAT lengkap dengan contoh perbandingan dan Quick Challenge.
                                    </p>
                                </div>
                            </div>
                            <a href="{{ route('tips.index') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold text-nowrap">
                                Buka Tips &amp; Trik <i class="fe fe-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            @if (!$hasFullAccess)
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card border-2 border-primary rounded-4 shadow-sm overflow-hidden">
                            <div class="card-body p-3 p-md-4 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                                            ⭐ AKSES PENUH + TRYOUT UNLIMITED
                                        </span>
                                        @if (!empty($promo24h) && empty($sudahBeliPaket1))
                                            <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.72rem;">
                                                Kupon {{ $promo24h['code'] }} Aktif
                                            </span>
                                        @endif
                                    </div>
                                    <h4 class="fw-bold text-dark mb-1 h5">
                                        Buka Semua {{ $totalLockedCount ?? 20 }} Materi Premium Kisi-Kisi SKD 2026
                                    </h4>
                                    <p class="text-muted small mb-0">
                                        Termasuk materi terbaru: <strong>Empat Konsensus Kebangsaan</strong>, <strong>Penalaran Matriks Figural</strong>, dan <strong>Adaptasi TIK &amp; Generative AI</strong> — plus <strong>Tryout CAT Unlimited</strong> sepuasnya.
                                    </p>
                                </div>
                                <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-3 flex-shrink-0">
                                    <div class="text-sm-end">
                                        @if (($upgradePriceNum ?? 54000) < ($upgradeNormalPriceNum ?? 54000))
                                            <span class="text-muted text-decoration-line-through small d-block">
                                                Rp {{ number_format($upgradeNormalPriceNum, 0, ',', '.') }}
                                            </span>
                                        @endif
                                        <span class="fs-3 fw-bolder text-primary lh-1">{{ $upgradePrice ?? 'Rp 54.000' }}</span>
                                        <span class="small text-muted d-block">sekali bayar selamanya</span>
                                    </div>
                                    <a href="{{ $upgradeRoute ?? route('checkout', 2) }}"
                                        class="btn btn-primary rounded-pill px-4 py-2.5 fw-bold shadow-sm text-nowrap hover-lift text-center">
                                        <i class="bi bi-unlock-fill me-1"></i>
                                        {{ !empty($sudahBeliPaket1) ? 'Upgrade Sekarang' : 'Buka Semua Materi' }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="row mt-4">
                <div class="col-12">
                    <div class="card border-0 rounded-4 shadow-sm border-start border-warning border-4">
                        <div
                            class="card-body p-3 p-md-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div class="d-flex align-items-start align-items-sm-center gap-3">
                                <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0"
                                    style="width: 44px; height: 44px;">
                                    <i class="bi bi-lightbulb-fill fs-5"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-1 text-dark">Tips Cepat Hafal! 💡</h5>
                                    <p class="mb-0 text-muted small">Membaca materi saja tidak cukup. Padukan dengan
                                        mengerjakan soal-soal HOTS agar insting menjawabmu tajam.</p>
                                </div>
                            </div>
                            <a href="{{ route('ujian.persiapan', 1) }}"
                                class="btn btn-warning text-dark fw-bold px-4 rounded-pill shadow-sm text-nowrap">
                                Kerjakan Tryout Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    @include('partials.btn-scroll-top')
    @include('partials.scripts')
    <script src="/build/assets/js/vendors/navbar-nav.js"></script>
</body>

</html>
