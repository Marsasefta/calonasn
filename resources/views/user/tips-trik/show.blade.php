<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>{{ $teaser['title'] }} | Tips &amp; Trik CalonASN.id</title>
    <style>
        .challenge-option {
            min-height: 46px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .challenge-option:hover {
            background-color: #f8fafc;
            border-color: #3b82f6 !important;
        }
    </style>
</head>
<body>
    @include('partials.navbar')
    @include('partials.navbar-student')

    <div class="db-content">
        <div class="container py-3 py-md-4 mb-5">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    {{-- Top Nav --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <a href="{{ route('tips.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <i class="fe fe-arrow-left me-1"></i> Kembali
                        </a>
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                            {{ $teaser['category'] }} {{ $teaser['subcategory'] ? '/ ' . $teaser['subcategory'] : '' }}
                        </span>
                    </div>

                    {{-- Judul & Meta --}}
                    <h1 class="h2 fw-bold text-dark mb-1">{{ $teaser['title'] }}</h1>
                    <p class="text-muted small mb-4">
                        {{ $teaser['estimated_duration_seconds'] }} detik &bull; {{ $teaser['difficulty'] }} &bull; {{ $teaser['exam_type'] }}
                    </p>

                    @if ($isLocked)
                        {{-- TEASER TERKUNCI UNTUK USER GRATIS --}}
                        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center bg-white mb-4">
                            <div class="mb-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning" style="width: 64px; height: 64px;">
                                    <i class="fe fe-lock fs-2"></i>
                                </span>
                            </div>
                            <h4 class="fw-bold text-dark mb-2">Trik Khusus Member Premium</h4>
                            <p class="text-muted mb-4">{{ $teaser['preview_summary'] }}</p>
                            <div class="d-grid gap-2 col-md-8 mx-auto">
                                <a href="{{ route('user.pilih-paket') }}" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm">
                                    <i class="fe fe-zap me-1"></i> Buka Semua Trik Premium
                                </a>
                                <span class="small text-muted">Jangan hanya berlatih soal. Kuasai cara cepatnya.</span>
                            </div>
                        </div>
                    @else
                        @php $blocks = $tip->content_blocks ?? []; @endphp

                        {{-- 1. INTI TRIK (5-10 DETIK PERTAMA) --}}
                        <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);">
                            <div class="card-body p-4 text-white">
                                <span class="badge bg-white text-primary rounded-pill px-2.5 py-1 fw-bold small mb-2">INTI TRIK</span>
                                @if (!empty($blocks['formula']))
                                    <div class="fs-3 fw-bolder font-monospace mb-2">{{ $blocks['formula'] }}</div>
                                @endif
                                <p class="fs-5 fw-medium mb-0">{{ $tip->key_takeaway }}</p>
                            </div>
                        </div>

                        {{-- 2. CONTOH & PERBANDINGAN / VISUAL --}}
                        @if (!empty($blocks['example_question']))
                            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                                <div class="card-body p-4">
                                    <h6 class="text-uppercase text-muted small fw-bold mb-2">Contoh Soal</h6>
                                    <p class="fw-semibold text-dark fs-5 mb-3">{{ $blocks['example_question'] }}</p>

                                    @if (!empty($blocks['visual_svg']))
                                        <div class="p-3 bg-light rounded-3 border mb-3 text-center overflow-auto">
                                            {!! $blocks['visual_svg'] !!}
                                        </div>
                                    @endif

                                    @if (!empty($blocks['usual_way']) || !empty($blocks['fast_way']))
                                        <div class="row g-3">
                                            @if (!empty($blocks['usual_way']))
                                                <div class="col-12 col-md-6">
                                                    <div class="p-3 rounded-3 bg-light border h-100">
                                                        <div class="small fw-bold text-muted mb-1">Cara Biasa</div>
                                                        <div class="text-dark small">{{ $blocks['usual_way'] }}</div>
                                                    </div>
                                                </div>
                                            @endif
                                            @if (!empty($blocks['fast_way']))
                                                <div class="col-12 col-md-6">
                                                    <div class="p-3 rounded-3 border border-success bg-success-subtle h-100">
                                                        <div class="small fw-bold text-success mb-1">⚡ Trik Cepat</div>
                                                        <div class="text-dark fw-semibold small">{{ $blocks['fast_way'] }}</div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if (!empty($blocks['highlights']))
                                        <div class="row g-2 mt-1">
                                            @foreach ($blocks['highlights'] as $hl)
                                                <div class="col-12 col-sm-6">
                                                    <div class="p-2.5 rounded-3 bg-light border h-100">
                                                        <div class="fw-bold text-primary small">{{ $hl['label'] ?? '' }}</div>
                                                        <div class="text-muted small">{{ $hl['desc'] ?? '' }}</div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if (!empty($blocks['steps']))
                                        <div class="d-flex flex-column gap-2 mt-2">
                                            @foreach ($blocks['steps'] as $step)
                                                <div class="p-2.5 rounded-3 bg-light border small fw-medium text-dark">{{ $step }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- 3. SYARAT & ANTI-JEBAKAN --}}
                        @if ($tip->applicability || $tip->anti_trap)
                            <div class="alert alert-warning border-warning-subtle rounded-4 p-3 p-md-4 mb-4">
                                @if ($tip->anti_trap)
                                    <div class="fw-bold text-dark mb-1"><i class="fe fe-alert-triangle text-warning me-1"></i> Anti-Jebakan</div>
                                    <p class="small text-dark mb-2">{{ $tip->anti_trap }}</p>
                                @endif
                                @if ($tip->applicability)
                                    <div class="small text-muted mb-0"><strong>Syarat:</strong> {{ $tip->applicability }}</div>
                                @endif
                            </div>
                        @endif

                        {{-- 4. QUICK CHALLENGE --}}
                        @if (!empty($challengePublic))
                            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-bold">QUICK CHALLENGE</span>
                                        <span id="progress-badge" class="badge {{ ($progress->status ?? '') === 'dikuasai' ? 'bg-success text-white' : 'bg-secondary-subtle text-dark border' }} rounded-pill">
                                            {{ ($progress->status ?? '') === 'dikuasai' ? '✓ Dikuasai' : 'Uji Pemahaman' }}
                                        </span>
                                    </div>
                                    <p class="fw-bold text-dark fs-5 mb-3">{{ $challengePublic['question'] }}</p>

                                    <form id="quickChallengeForm">
                                        <div class="d-flex flex-column gap-2 mb-3">
                                            @foreach ($challengePublic['options'] as $idx => $opt)
                                                <label class="border rounded-3 p-3 d-flex align-items-center gap-3 challenge-option">
                                                    <input type="radio" name="selected_option" value="{{ $opt }}" class="form-check-input mt-0" required>
                                                    <span class="text-dark fw-medium">{{ $opt }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <button type="submit" id="btnCheckAnswer" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                                            Periksa Jawaban
                                        </button>
                                    </form>

                                    <div id="challengeFeedback" class="alert mt-3 mb-0 d-none"></div>
                                </div>
                            </div>
                        @endif
                    @endif

                    {{-- 5. NAVIGASI SEBELUMNYA / BERIKUTNYA --}}
                    <div class="d-flex justify-content-between align-items-center gap-2 mt-4">
                        @if ($prevTip)
                            <a href="{{ route('tips.show', $prevTip['slug']) }}" class="btn btn-outline-secondary rounded-pill px-3">
                                <i class="fe fe-arrow-left me-1"></i> Trik Sebelumnya
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($nextTip)
                            <a href="{{ route('tips.show', $nextTip['slug']) }}" class="btn btn-outline-primary rounded-pill px-3">
                                Trik Berikutnya <i class="fe fe-arrow-right ms-1"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.scripts')
    @if (!$isLocked && !empty($challengePublic))
        <script>
            document.getElementById('quickChallengeForm')?.addEventListener('submit', function(e) {
                e.preventDefault();
                const selected = this.querySelector('input[name="selected_option"]:checked');
                if (!selected) return;

                const btn = document.getElementById('btnCheckAnswer');
                const feedbackEl = document.getElementById('challengeFeedback');
                btn.disabled = true;

                const idempotencyKey = 'tip_{{ $tip->id }}_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);

                fetch("{{ route('tips.challenge', $teaser['slug']) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        selected_option: selected.value,
                        idempotency_key: idempotencyKey
                    })
                })
                .then(async r => {
                    const data = await r.json();
                    if (!r.ok) {
                        throw new Error(data.message || 'Gagal memeriksa jawaban.');
                    }
                    return data;
                })
                .then(data => {
                    feedbackEl.classList.remove('d-none', 'alert-success', 'alert-danger');
                    feedbackEl.classList.add(data.is_correct ? 'alert-success' : 'alert-danger');
                    feedbackEl.innerHTML = '<strong>' + (data.is_correct ? 'Benar! ' : 'Belum tepat. ') + '</strong>' + (data.feedback || '');

                    if (data.status === 'dikuasai') {
                        const badge = document.getElementById('progress-badge');
                        badge.className = 'badge bg-success text-white rounded-pill';
                        badge.textContent = '✓ Dikuasai';
                    }
                })
                .catch(() => {
                    feedbackEl.classList.remove('d-none', 'alert-success');
                    feedbackEl.classList.add('alert-danger');
                    feedbackEl.textContent = 'Gagal memeriksa jawaban. Silakan coba lagi.';
                })
                .finally(() => {
                    btn.disabled = false;
                });
            });
        </script>
    @endif
</body>
</html>
