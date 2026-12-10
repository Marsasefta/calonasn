<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Tips &amp; Trik CAT | CalonASN.id</title>
    <style>
        .tip-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            border-radius: 16px;
        }
        .tip-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px -8px rgba(15, 23, 42, 0.12) !important;
        }
        .category-pill {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    @include('partials.navbar')
    @include('partials.navbar-student')

    <div class="db-content">
        <div class="container py-3 py-md-4 mb-4">
            {{-- Header --}}
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h1 class="h2 fw-bold text-dark mb-0">Tips &amp; Trik CAT</h1>
                        <span class="badge {{ $hasPremium ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-dark border border-warning-subtle' }} rounded-pill px-2.5 py-1">
                            {{ $hasPremium ? '⚡ Premium Aktif' : 'Preview Gratis' }}
                        </span>
                    </div>
                    <p class="text-muted mb-0">Belajar lebih cerdas. Menjawab lebih cepat. <span class="text-primary fw-semibold">CAT Quick Mastery</span></p>
                </div>
                @if (!$hasPremium)
                    <a href="{{ route('user.pilih-paket') }}" class="btn btn-primary rounded-pill fw-bold px-4">
                        <i class="fe fe-zap me-1"></i> Buka Semua Trik Premium
                    </a>
                @endif
            </div>

            {{-- Progress Bar --}}
            @php
                $progressPct = $totalPublished > 0 ? round(($masteredCount / $totalPublished) * 100) : 0;
            @endphp
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center small mb-2">
                        <span class="fw-bold text-dark">{{ $masteredCount }}/{{ $totalPublished }} trik dikuasai</span>
                        <span class="text-muted fw-semibold">{{ $progressPct }}%</span>
                    </div>
                    <div class="progress rounded-pill" style="height: 8px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $progressPct }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Pencarian & Filter --}}
            <form method="GET" action="{{ route('tips.index') }}" class="mb-3">
                <input type="hidden" name="category" value="{{ $category }}">
                <div class="row g-2">
                    <div class="col-12 col-md-8">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fe fe-search text-muted"></i></span>
                            <input type="search" name="q" value="{{ $search }}" class="form-control border-start-0"
                                   placeholder="Cari trik, rumus, jenis soal...">
                            <button class="btn btn-dark" type="submit">Cari</button>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <select name="sort" class="form-select" onchange="this.form.submit()">
                            <option value="urut" {{ $sort === 'urut' ? 'selected' : '' }}>Urutkan: Rekomendasi</option>
                            <option value="terbaru" {{ $sort === 'terbaru' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                        </select>
                    </div>
                </div>
            </form>

            {{-- Category Pills --}}
            <div class="d-flex gap-2 overflow-auto pb-2 mb-4">
                @foreach (array_merge(['Semua'], $categories) as $cat)
                    <a href="{{ route('tips.index', ['category' => $cat, 'q' => $search, 'sort' => $sort]) }}"
                       class="btn btn-sm rounded-pill px-3 category-pill {{ $category === $cat ? 'btn-primary fw-bold' : 'btn-outline-secondary bg-white' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>

            {{-- Rekomendasi Nyata --}}
            @if ($recommendedTip && $search === '' && $category === 'Semua')
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%); border: 1px solid rgba(37, 99, 235, 0.2) !important;">
                    <div class="card-body p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <span class="badge bg-primary text-white rounded-pill mb-2">Rekomendasi untuk kamu</span>
                            <h5 class="fw-bold text-dark mb-1">{{ $recommendedTip->title }}</h5>
                            <p class="text-muted small mb-0">
                                {{ $recommendedTip->category }} · {{ $recommendedTip->subcategory ?? $recommendedTip->difficulty }} · {{ $recommendedTip->estimated_duration_seconds }} detik
                            </p>
                        </div>
                        <a href="{{ route('tips.show', $recommendedTip->slug) }}" class="btn btn-primary rounded-pill px-4 fw-bold">
                            Pelajari Sekarang <i class="fe fe-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            @endif

            {{-- Grid Daftar Trik --}}
            <div class="row g-3">
                @forelse ($tips as $tip)
                    @php
                        $isUnlocked = $tip->isFree() || $hasPremium;
                        $status = $progressMap->get($tip->id);
                    @endphp
                    <div class="col-12 col-md-6 col-xl-4 d-flex">
                        <div class="card w-100 border-0 shadow-sm tip-card bg-white">
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <span class="badge bg-light text-dark border small fw-semibold">
                                        {{ $tip->category }} · {{ $tip->estimated_duration_seconds }} detik
                                    </span>
                                    @if ($status === 'dikuasai')
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1 small fw-bold">
                                            <i class="fe fe-check me-1"></i> Dikuasai
                                        </span>
                                    @elseif ($tip->isFree())
                                        <span class="badge bg-info-subtle text-info rounded-pill px-2.5 py-1 small fw-bold">
                                            Gratis
                                        </span>
                                    @elseif (!$isUnlocked)
                                        <span class="badge bg-warning-subtle text-dark rounded-pill px-2.5 py-1 small fw-bold">
                                            <i class="fe fe-lock me-1"></i> Premium
                                        </span>
                                    @endif
                                </div>

                                <h5 class="fw-bold text-dark mb-2">{{ $tip->title }}</h5>
                                <p class="text-muted small mb-4">{{ $tip->preview_summary }}</p>

                                <div class="mt-auto">
                                    <a href="{{ route('tips.show', $tip->slug) }}"
                                       class="btn {{ $isUnlocked ? 'btn-outline-primary' : 'btn-outline-secondary' }} rounded-pill w-100 fw-semibold py-2">
                                        @if ($isUnlocked)
                                            Pelajari trik <i class="fe fe-arrow-right ms-1"></i>
                                        @else
                                            <i class="fe fe-lock me-1"></i> Lihat Preview
                                        @endif
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                            <i class="fe fe-search fs-1 text-muted mb-3"></i>
                            <h5 class="fw-bold text-dark">Belum ada trik yang cocok</h5>
                            <p class="text-muted small mb-3">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
                            <div>
                                <a href="{{ route('tips.index') }}" class="btn btn-outline-primary rounded-pill px-4">Reset Filter</a>
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    @include('partials.scripts')
</body>
</html>
