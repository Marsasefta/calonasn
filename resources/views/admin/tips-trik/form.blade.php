<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>{{ $tip->exists ? 'Edit' : 'Tambah' }} Tips &amp; Trik | Admin CalonASN</title>
</head>
<body>
    <div id="db-wrapper">
        @include('partials.navbar-vertical')
        <main id="page-content">
            @include('partials.dashboard-header')
            <section class="container-fluid p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h2 fw-bold mb-0">{{ $tip->exists ? 'Edit' : 'Tambah' }} Tips &amp; Trik</h1>
                    <a href="{{ route('admin.tips.index') }}" class="btn btn-outline-secondary">Kembali</a>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php
                    $blocks = $tip->content_blocks ?? [];
                    $challenge = $tip->quick_challenge ?? [];
                @endphp

                <form method="POST" action="{{ $tip->exists ? route('admin.tips.update', $tip) : route('admin.tips.store') }}" class="card shadow-sm">
                    @csrf
                    @if ($tip->exists)
                        @method('PUT')
                    @endif
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Judul Trik</label>
                                <input type="text" name="title" class="form-control" value="{{ old('title', $tip->title) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Kategori</label>
                                <select name="category" class="form-select" required>
                                    @foreach (\App\Models\Tip::CATEGORIES as $cat)
                                        <option value="{{ $cat }}" {{ old('category', $tip->category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Subkategori</label>
                                <input type="text" name="subcategory" class="form-control" value="{{ old('subcategory', $tip->subcategory) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Jenis Ujian</label>
                                <select name="exam_type" class="form-select">
                                    @foreach (['CPNS', 'PPPK', 'Keduanya'] as $et)
                                        <option value="{{ $et }}" {{ old('exam_type', $tip->exam_type ?? 'CPNS') === $et ? 'selected' : '' }}>{{ $et }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Kesulitan</label>
                                <select name="difficulty" class="form-select">
                                    @foreach (['Dasar', 'Menengah', 'HOTS'] as $diff)
                                        <option value="{{ $diff }}" {{ old('difficulty', $tip->difficulty ?? 'Dasar') === $diff ? 'selected' : '' }}>{{ $diff }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Durasi (detik)</label>
                                <input type="number" name="estimated_duration_seconds" class="form-control" value="{{ old('estimated_duration_seconds', $tip->estimated_duration_seconds ?? 60) }}" min="15" max="600" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tipe Konten</label>
                                <select name="content_type" class="form-select">
                                    @foreach (['formula', 'comparison', 'keyword_highlight', 'decision_tree', 'cheat_sheet', 'visual_pattern', 'anti_trap'] as $ct)
                                        <option value="{{ $ct }}" {{ old('content_type', $tip->content_type ?? 'formula') === $ct ? 'selected' : '' }}>{{ $ct }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Akses</label>
                                <select name="access_level" class="form-select">
                                    <option value="free" {{ old('access_level', $tip->access_level) === 'free' ? 'selected' : '' }}>Gratis (Preview)</option>
                                    <option value="premium" {{ old('access_level', $tip->access_level ?? 'premium') === 'premium' ? 'selected' : '' }}>Premium</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select">
                                    @foreach (\App\Models\Tip::STATUSES as $st)
                                        <option value="{{ $st }}" {{ old('status', $tip->status ?? 'draft') === $st ? 'selected' : '' }}>{{ strtoupper($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Urutan</label>
                                <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $tip->sort_order ?? 0) }}" min="0">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Ringkasan Preview (1 kalimat manfaat)</label>
                                <input type="text" name="preview_summary" class="form-control" value="{{ old('preview_summary', $tip->preview_summary) }}" maxlength="255" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Inti Trik (5-10 detik)</label>
                                <textarea name="key_takeaway" class="form-control" rows="2" required>{{ old('key_takeaway', $tip->key_takeaway) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Rumus / Formula (opsional)</label>
                                <input type="text" name="formula" class="form-control" value="{{ old('formula', $blocks['formula'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Contoh Soal (opsional)</label>
                                <input type="text" name="example_question" class="form-control" value="{{ old('example_question', $blocks['example_question'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Cara Biasa (opsional)</label>
                                <textarea name="usual_way" class="form-control" rows="2">{{ old('usual_way', $blocks['usual_way'] ?? '') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Trik Cepat (opsional)</label>
                                <textarea name="fast_way" class="form-control" rows="2">{{ old('fast_way', $blocks['fast_way'] ?? '') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Anti-Jebakan (opsional)</label>
                                <textarea name="anti_trap" class="form-control" rows="2">{{ old('anti_trap', $tip->anti_trap) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Syarat Penggunaan (opsional)</label>
                                <textarea name="applicability" class="form-control" rows="2">{{ old('applicability', $tip->applicability) }}</textarea>
                            </div>

                            <hr class="my-2">
                            <h5 class="fw-bold mb-0">Quick Challenge</h5>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Pertanyaan Challenge</label>
                                <textarea name="challenge_question" class="form-control" rows="2" required>{{ old('challenge_question', $challenge['question'] ?? '') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Opsi Jawaban (1 opsi per baris)</label>
                                <textarea name="challenge_options" class="form-control" rows="4" required>{{ old('challenge_options', implode("\n", $challenge['options'] ?? [])) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Jawaban Benar (harus persis sama dengan salah satu opsi)</label>
                                <input type="text" name="challenge_correct" class="form-control mb-2" value="{{ old('challenge_correct', $challenge['correct_option'] ?? '') }}" required>
                                <label class="form-label fw-semibold">Feedback Jawaban Benar</label>
                                <textarea name="challenge_feedback" class="form-control" rows="2">{{ old('challenge_feedback', $challenge['feedback'] ?? '') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white p-3 text-end">
                        <button type="submit" class="btn btn-primary px-4">Simpan</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
    @include('partials.scripts')
</body>
</html>
