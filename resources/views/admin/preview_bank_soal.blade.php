<!doctype html>
<html lang="id">
<head>
    @include('partials.head')
    <title>Pratinjau Pembahasan Soal - CalonASN.id</title>
    @include('partials.question-review-styles')
</head>
<body>
    <div id="db-wrapper">
        @include('partials.navbar-vertical')

        <div id="page-content">
            @include('partials.dashboard-header')

            <main class="container-fluid p-3 p-md-4">
                <div class="pembahasan-shell">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h1 class="h2 mb-1">Pratinjau Pembahasan Soal</h1>
                            <p class="text-muted mb-0">{{ $question->tryout?->title ?? 'Tanpa tryout' }} · ID soal {{ $question->id }}</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.list-bank-soal') }}" class="btn btn-outline-secondary">Daftar Bank Soal</a>
                            <a href="{{ route('admin.edit-bank-soal', $question) }}" class="btn btn-primary">Edit Soal</a>
                        </div>
                    </div>

                    <p class="text-muted">Tampilan pembahasan peserta saat soal belum dijawab.</p>
                    @if ($question->options->isEmpty())
                        <div class="alert alert-warning">Soal ini belum memiliki opsi jawaban.</div>
                    @endif

                    @php
                        $catName = $question->category?->name ?? 'Umum';
                        $catKey = strtoupper(trim($catName));
                    @endphp

                    @include('partials.question-review-card', [
                        'q' => $question,
                        'item' => compact('catName', 'catKey'),
                        'nomor' => 1,
                        'dijawab' => null,
                        'isTkp' => str_contains($catKey, 'TKP'),
                        'kunciId' => $question->options->sortByDesc('point')->first()?->id,
                        'isBenar' => false,
                        'statusKey' => 'unanswered',
                        'cardBorderClass' => 'border-secondary',
                    ])
                </div>
            </main>
        </div>
    </div>

    @include('partials.scripts')
    <script>
        document.querySelectorAll('.question-card-item img').forEach(function (image) {
            function showImageError() {
                const warning = document.createElement('p');
                warning.className = 'text-danger small mb-0';
                warning.textContent = image.alt + ' gagal dimuat.';
                image.insertAdjacentElement('afterend', warning);
            }

            if (image.complete && image.naturalWidth === 0) {
                showImageError();
            } else {
                image.addEventListener('error', showImageError, { once: true });
            }
        });
    </script>
</body>
</html>
