@if ($preview)
    <section class="card border rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <h2 class="h5 mb-3">Contoh soal dan pembahasan {{ $preview['kategori'] }}</h2>
            <p>{{ trim(html_entity_decode(strip_tags($preview['pertanyaan']))) }}</p>
            <details class="border rounded-3 p-3">
                <summary class="fw-semibold text-primary">Lihat jawaban dan pembahasan</summary>
                <p class="mt-3 mb-2"><strong>Jawaban:</strong> {{ trim(html_entity_decode(strip_tags($preview['kunci']))) }}</p>
                <p class="mb-0" style="white-space: pre-line">{{ trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br />', '</li>'], "\n", $preview['pembahasan'])))) }}</p>
            </details>
        </div>
    </section>
@endif
