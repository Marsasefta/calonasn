<article id="soal-{{ $nomor }}"
    data-status="{{ $statusKey }}"
    data-cat="{{ $item['catKey'] }}"
    class="card shadow-sm mb-4 border-0 rounded-4 border-start border-4 {{ $cardBorderClass }} question-card-item">
    <div class="card-body p-3 p-sm-4">

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-primary rounded-pill px-3 py-1">{{ $item['catName'] }}</span>
                <span class="fw-bold">Soal Ke-{{ $nomor }}</span>
            </div>
            <div>
                @if (!$dijawab)
                    <span class="badge bg-secondary rounded-pill px-3 py-1">Tidak Dijawab</span>
                @elseif ($isTkp)
                    <span class="badge {{ $poinUser >= 5 ? 'bg-success' : 'bg-primary' }} rounded-pill px-3 py-1">
                        Skor: {{ $poinUser }} Poin
                    </span>
                @elseif ($isBenar)
                    <span class="badge bg-success rounded-pill px-3 py-1">
                        <i class="fe fe-check me-1"></i> Benar
                    </span>
                @else
                    <span class="badge bg-danger rounded-pill px-3 py-1">
                        <i class="fe fe-x me-1"></i> Salah
                    </span>
                @endif
            </div>
        </div>

        @if ($q->question_text)
            <div class="question-body fw-medium mb-3">{!! nl2br(e($q->question_text)) !!}</div>
        @endif

        @if ($q->question_image)
            <div class="mb-3 text-center">
                <img src="{{ asset('storage/' . $q->question_image) }}"
                    class="img-fluid rounded-3 shadow-sm border"
                    alt="Gambar Soal {{ $nomor }}"
                    loading="lazy" decoding="async"
                    style="max-height: 280px;">
            </div>
        @endif

        <div class="mb-3">
            @foreach ($q->options as $optIndex => $opt)
                @php
                    $optBoxClass = 'opt-box';
                    $rightBadges = '';
                    $strikeWrong = false;

                    if ($isTkp) {
                        $isMaxOpt = (int) $opt->point === 5;
                        $isPicked = $opt->id == $dijawab;

                        if ($isPicked && $isMaxOpt) {
                            $optBoxClass .= ' opt-box-correct';
                        } elseif ($isPicked) {
                            $optBoxClass .= ' opt-box-tkp-selected';
                        } elseif ($isMaxOpt) {
                            $optBoxClass .= ' opt-box-correct';
                        }

                        if ($isPicked) {
                            $rightBadges .= '<span class="badge bg-primary rounded-pill me-1">Pilihanmu</span>';
                        }
                        $ptBadgeClass = $isMaxOpt ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary-emphasis border';
                        $rightBadges .= '<span class="badge ' . $ptBadgeClass . ' rounded-pill">Poin: ' . (int) $opt->point . '</span>';
                    } else {
                        if ($kunciId !== null && $opt->id == $kunciId) {
                            $optBoxClass .= ' opt-box-correct';
                            $rightBadges = $opt->id == $dijawab
                                ? '<span class="badge bg-success rounded-pill"><i class="fe fe-check me-1"></i>Jawabanmu (Benar)</span>'
                                : '<span class="badge bg-success rounded-pill"><i class="fe fe-check me-1"></i>Kunci</span>';
                        } elseif ($opt->id == $dijawab && !$isBenar) {
                            $optBoxClass .= ' opt-box-wrong';
                            $strikeWrong = true;
                            $rightBadges = '<span class="badge bg-danger rounded-pill"><i class="fe fe-x me-1"></i>Jawabanmu</span>';
                        }
                    }
                @endphp

                <div class="{{ $optBoxClass }} d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-2">
                    <div class="d-flex align-items-start gap-2 min-w-0 flex-grow-1">
                        <span class="fw-bold flex-shrink-0">{{ chr(65 + $optIndex) }}.</span>
                        <div class="min-w-0 flex-grow-1">
                            @if ($opt->option_text)
                                <div class="lh-base {{ $strikeWrong ? 'text-decoration-line-through' : '' }}">
                                    {!! nl2br(e($opt->option_text)) !!}
                                </div>
                            @endif

                            @if ($opt->option_image)
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $opt->option_image) }}"
                                        class="img-fluid rounded border bg-white p-1"
                                        alt="Opsi {{ chr(65 + $optIndex) }}"
                                        loading="lazy" decoding="async"
                                        style="max-height: 120px;">
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($rightBadges !== '')
                        <div class="d-flex align-items-center gap-1 flex-shrink-0 align-self-end align-self-sm-center">
                            {!! $rightBadges !!}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="discussion-box">
            <div class="fw-bold mb-1">
                <i class="fe fe-info me-1"></i> Pembahasan:
            </div>
            <div>
                @if (!empty(trim((string) $q->discussion)))
                    {!! nl2br(e($q->discussion)) !!}
                @else
                    <span class="fst-italic opacity-75">Belum ada pembahasan untuk soal ini.</span>
                @endif
            </div>
        </div>

    </div>
</article>
