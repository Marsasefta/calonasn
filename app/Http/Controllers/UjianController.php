<?php

namespace App\Http\Controllers;

use App\Http\Controllers\UjianController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use App\Models\Question;
use App\Models\Category;
use App\Models\Tryout;
use App\Models\Transaction;
use App\Models\ExamSession;
use App\Models\ExamAnswer;

class UjianController extends Controller
{

    /**
     * Ambil soal acak dengan memprioritaskan soal yang belum pernah dikerjakan user,
     * lalu melengkapi sisa kuota dari soal lama jika stok soal baru tidak mencukupi.
     */
    private function pickPrioritizedQuestions(int $categoryId, int $limit, array $seenQuestionIds, ?bool $hasImage = null)
    {
        if ($limit <= 0 || $categoryId <= 0) {
            return collect();
        }

        $baseQuery = Question::with(['options', 'category'])->where('category_id', $categoryId);

        if ($hasImage === true) {
            $baseQuery->whereNotNull('question_image')->where('question_image', '!=', '');
        } elseif ($hasImage === false) {
            $baseQuery->where(function ($query) {
                $query->whereNull('question_image')->orWhere('question_image', '');
            });
        }

        $unseen = (clone $baseQuery)
            ->when(!empty($seenQuestionIds), fn ($query) => $query->whereNotIn('id', $seenQuestionIds))
            ->inRandomOrder()
            ->limit($limit)
            ->get();

        $remaining = $limit - $unseen->count();
        if ($remaining <= 0) {
            return $unseen;
        }

        $pickedIds = $unseen->pluck('id')->all();
        $fallback = (clone $baseQuery)
            ->when(!empty($pickedIds), fn ($query) => $query->whereNotIn('id', $pickedIds))
            ->inRandomOrder()
            ->limit($remaining)
            ->get();

        return $unseen->merge($fallback);
    }

    /**
     * Acak urutan opsi A-E secara deterministik per sesi ujian agar konsisten saat refresh
     * namun berbeda di setiap sesi tryout baru.
     */
    private function shuffleOptionsForSession($questions, int $sessionId): void
    {
        foreach ($questions as $question) {
            if ($question->relationLoaded('options')) {
                $shuffled = $question->options
                    ->sortBy(fn ($option) => md5($sessionId . ':' . $question->id . ':' . $option->id))
                    ->values();
                $question->setRelation('options', $shuffled);
            }
        }
    }

    // Logika Inti Lock & Unlock (Mendukung Multi-Paket & Retry Ujian)
    public function checkUserAccess($tryoutId)
    {
        $userId = auth()->id();
        $user = auth()->user();

        // 1. Ambil transaksi sukses terbaru untuk MASING-MASING ID paket
        // Menggunakan LOWER agar aman dari salah ketik 'Success' atau 'success' di database
        $trx1 = Transaction::where('user_id', $userId)->where('tryout_id', 1)->whereRaw('LOWER(status) = ?', ['success'])->latest()->first();
        $trx2 = Transaction::where('user_id', $userId)->where('tryout_id', 2)->whereRaw('LOWER(status) = ?', ['success'])->latest()->first();
        $trx3 = Transaction::where('user_id', $userId)->where('tryout_id', 3)->whereRaw('LOWER(status) = ?', ['success'])->latest()->first();

        // Cek status Paket Lengkap (Beli Paket 2 langsung, atau Upgrade Paket 1 + Paket 3, atau manual is_premium)
        $isUnlimited = $trx2 || ($trx1 && $trx3) || ($user && $user->is_premium);

        // JIKA USER MEMILIKI PAKET 2 (LENGKAP/UNLIMITED):
        // Akses untuk Tryout 1 sepuasnya tanpa batas dan tidak pernah terkunci
        if ($tryoutId == 1 && $isUnlimited) {
            return [
                'status' => 'unlocked',
                'is_unlimited' => true,
                'message' => 'Akses Unlimited (Paket Lengkap) aktif.'
            ];
        }

        $hasAccess = false;
        $lastTransactionTime = null;

        // 2. Tentukan Hak Akses & Ambil Waktu Pembelian Terakhir (Untuk Paket Mandiri / Non-Unlimited)
        if ($tryoutId == 1) {
            if ($trx1) {
                $hasAccess = true;
                $lastTransactionTime = $trx1->updated_at;
            }
        } elseif ($tryoutId == 2) {
            if ($isUnlimited) {
                return [
                    'status' => 'unlocked',
                    'is_unlimited' => true,
                    'message' => 'Akses Paket Lengkap aktif.'
                ];
            }
        }

        // Jika setelah dicek ternyata tidak punya akses sama sekali
        if (!$hasAccess) {
            return [
                'status' => 'locked',
                'is_unlimited' => false,
                'message' => 'Silakan miliki paket yang sesuai terlebih dahulu.'
            ];
        }

        // 3. Cari sesi ujian terbaru yang SUDAH SELESAI (berdasarkan tryout yang mau diakses)
        $lastFinishedSession = ExamSession::where('user_id', $userId)
            ->where('tryout_id', $tryoutId)
            ->whereNotNull('end_time') // Harus yang sudah ada waktu selesainya
            ->latest()
            ->first();

        // --- LOGIKA KUNCI (RETRY EXAM UNTUK PAKET MANDIRI / NON-UNLIMITED) ---
        // Jika belum pernah selesai ujian ini sama sekali, akses TERBUKA.
        if (!$lastFinishedSession) {
            return [
                'status' => 'unlocked',
                'is_unlimited' => false,
            ];
        }

        // Jika waktu pembelian paket (yang valid) LEBIH BARU daripada waktu selesai ujian terakhir, 
        // berarti dia sudah "Beli Lagi", maka akses TERBUKA.
        if ($lastTransactionTime > $lastFinishedSession->end_time) {
            return [
                'status' => 'unlocked',
                'is_unlimited' => false,
            ];
        }

        // Selain itu, akses TERKUNCI (Berarti kuota transaksi sudah "dipakai" / hangus).
        return [
            'status' => 'locked',
            'is_unlimited' => false,
            'message' => 'Sesi ujian telah selesai. Beli lagi paket ini untuk mencoba ulang.'
        ];
    }

    // Halaman "Gerbang" sebelum masuk ke soal
    public function persiapan($id)
    {
        $tryout = Tryout::findOrFail($id);
        $access = $this->checkUserAccess($id);

        $tryoutMandiri = Tryout::find(1);
        $tryoutLengkap = Tryout::find(2);
        $tryoutUpgrade = Tryout::find(3);
        $promo24h = auth()->user()?->newMemberPromo();

        return view('user.ujian.persiapan', compact(
            'tryout',
            'access',
            'tryoutMandiri',
            'tryoutLengkap',
            'tryoutUpgrade',
            'promo24h'
        ));
    }

    public function mulai($id)
    {
        $tryout = Tryout::findOrFail($id);
        $userId = auth()->id();

        // Key Redis sesuai Blueprint
        $redisTimerKey = "timer:user_{$userId}:tryout_{$id}";
        $redisAnswersKey = "temp_answers:user_{$userId}:tryout_{$id}";
        $redisRaguKey = "temp_ragu:user_{$userId}:tryout_{$id}";
        $redisSequenceKey = "sequence:user_{$userId}:tryout_{$id}";

        // 1. Cek Sesi Ujian di MariaDB
        $session = ExamSession::where('user_id', $userId)
                    ->where('tryout_id', $id)
                    ->whereNull('end_time')
                    ->first();

        $questionSequence = [];

        if (!$session) {
            // --- PROSES MEMBERSIHKAN DATA LAMA (CLEAN UP) ---
            Redis::del($redisTimerKey);
            Redis::del($redisAnswersKey);
            Redis::del($redisRaguKey);
            Redis::del($redisSequenceKey);

            // --- SESI BARU: GENERATE SOAL ACAK SESUAI BKN ---
            
            // Ambil ID soal yang pernah dikerjakan user pada sesi-sesi sebelumnya
            $seenQuestionIds = ExamAnswer::whereIn(
                'exam_session_id',
                ExamSession::where('user_id', $userId)->select('id')
            )->distinct()->pluck('question_id')->all();

            // Ambil ID Kategori (Pastikan penamaan di database sesuai)
            $catTwk = (int) Category::where('name', 'TWK')->value('id');
            $catTiu = (int) Category::where('name', 'TIU')->value('id');
            $catTkp = (int) Category::where('name', 'TKP')->value('id');

            // Tarik Soal Acak TWK (30) & TKP (45) dengan prioritas soal yang belum pernah dikerjakan
            $twkQuestions = $this->pickPrioritizedQuestions($catTwk, 30, $seenQuestionIds);
            $tkpQuestions = $this->pickPrioritizedQuestions($catTkp, 45, $seenQuestionIds);

            // ==========================================
            // LOGIKA KHUSUS TIU (MAX 5 GAMBAR)
            // ==========================================
            
            // Tahap 1: Tarik Soal Gambar TIU (Maksimal 5, prioritas belum pernah dikerjakan)
            $tiuImageQuestions = $this->pickPrioritizedQuestions($catTiu, 5, $seenQuestionIds, true);

            // Tahap 2: Hitung kekurangan kuota untuk pas 35 soal
            $imageCount = $tiuImageQuestions->count();
            $textNeeded = 35 - $imageCount;

            // Tahap 3: Tarik Soal Teks TIU murni sesuai sisa kuota (prioritas belum pernah dikerjakan)
            $tiuTextQuestions = $this->pickPrioritizedQuestions($catTiu, $textNeeded, $seenQuestionIds, false);

            // Tahap 4: Gabungkan gambar & teks, lalu ACAK ULANG (shuffle) agar posisinya natural
            $tiuQuestions = $tiuImageQuestions->merge($tiuTextQuestions)->shuffle();
            
            // ==========================================

            // Gabungkan Semua Kategori (TWK -> TIU -> TKP)
            $allQuestions = $twkQuestions->merge($tiuQuestions)->merge($tkpQuestions);
            $questionSequence = $allQuestions->pluck('id')->toArray();
            $questions = $allQuestions; 

            // Buat Sesi di MariaDB
            $session = ExamSession::create([
                'user_id' => $userId,
                'tryout_id' => $id,
                'start_time' => now(),
            ]);

            // Simpan urutan di Redis agar tidak teracak jika user refresh browser (TTL 24 jam agar tetap aman jika waktu habis saat tab ditutup)
            Redis::set($redisSequenceKey, json_encode($questionSequence));
            Redis::expire($redisSequenceKey, 86400);

            $durationInSeconds = $this->calculateRemainingSeconds($session, $tryout);

        } else {
            // --- LANJUTKAN SESI LAMA (WAKTU TETAP BERJALAN BERDASARKAN start_time SERVER) ---
            $durationInSeconds = $this->calculateRemainingSeconds($session, $tryout);
            if ($durationInSeconds <= 0) {
                $this->finalizeExamSession($session, $tryout);

                return redirect()->route('ujian.hasil', $session->id)
                    ->with('info', 'Waktu ujian telah habis. Jawaban tersimpan Anda telah dinilai otomatis.');
            }

            $sequenceJson = Redis::get($redisSequenceKey);
            $questionSequence = json_decode($sequenceJson, true);

            // --- PROTEKSI DATA HILANG ---
            if (empty($questionSequence)) {
                $session->delete();
                return redirect()->route('ujian.mulai', $id);
            }

            // Ambil data soal berdasarkan urutan yang sudah dikunci
            $questions = Question::with(['options', 'category']) 
                ->whereIn('id', $questionSequence)
                ->get()
                ->sortBy(function ($q) use ($questionSequence) {
                    return array_search($q->id, $questionSequence);
                })->values();
        }

        // Ambil state jawaban & ragu-ragu dari Redis; sisa waktu murni dari start_time server
        $tempAnswers = Redis::hgetAll($redisAnswersKey) ?? [];
        $tempRagu = Redis::hgetAll($redisRaguKey) ?? [];

        $this->shuffleOptionsForSession($questions, (int) $session->id);

        return view('user.ujian.ujian', compact('questions', 'durationInSeconds', 'tryout', 'tempAnswers', 'tempRagu'));
    }

    /**
     * Hitung sisa waktu ujian (detik) murni berdasarkan start_time di server (standar CAT BKN).
     */
    private function calculateRemainingSeconds(ExamSession $session, Tryout $tryout): int
    {
        $totalSeconds = max(60, ((int) ($tryout->duration_minutes ?? 100)) * 60);
        $startTime = $session->start_time ?? $session->created_at ?? now();
        $elapsed = max(0, (int) $startTime->diffInSeconds(now(), false));

        return max(0, $totalSeconds - $elapsed);
    }

    /**
     * Nilai jawaban & tutup sesi ujian secara permanen (dipakai oleh selesai() maupun auto-finalize saat waktu habis).
     */
    public function finalizeExamSession(ExamSession $session, Tryout $tryout, array $submittedAnswers = [], bool $writeFlashSession = true): ExamSession
    {
        $userId = $session->user_id;
        $tryoutId = $session->tryout_id;

        $jawabanUser = $submittedAnswers;
        if (empty($jawabanUser)) {
            $redisAnswersKey = "temp_answers:user_{$userId}:tryout_{$tryoutId}";
            $jawabanUser = Redis::hgetAll($redisAnswersKey) ?? [];
        }

        $redisSequenceKey = "sequence:user_{$userId}:tryout_{$tryoutId}";
        $sequenceJson = Redis::get($redisSequenceKey);
        $questionSequence = json_decode($sequenceJson, true);

        if (empty($questionSequence)) {
            $questionSequence = array_keys($jawabanUser);
        }

        $categories = Category::all()->keyBy('id');
        $skorPerKategori = [];
        $totalSkorKeseluruhan = 0;

        foreach ($categories as $catId => $catData) {
            $skorPerKategori[$catId] = [
                'name' => $catData->name,
                'skor' => 0,
                'passing_grade' => $catData->passing_grade_score ?? 0,
            ];
        }

        $examAnswersData = [];
        $questions = Question::whereIn('id', $questionSequence)->get()->keyBy('id');
        $optionIds = array_values($jawabanUser);
        $options = \App\Models\QuestionOption::whereIn('id', $optionIds)->get()->keyBy('id');

        foreach ($questionSequence as $qId) {
            $question = $questions->get($qId);
            $optId = $jawabanUser[$qId] ?? null;
            $option = $optId ? $options->get($optId) : null;

            $pointEarned = 0;

            if ($question) {
                if ($option) {
                    $pointEarned = $option->point;
                    if (isset($skorPerKategori[$question->category_id])) {
                        $skorPerKategori[$question->category_id]['skor'] += $pointEarned;
                    }
                }

                $totalSkorKeseluruhan += $pointEarned;

                $examAnswersData[] = [
                    'exam_session_id' => $session->id,
                    'question_id'     => $qId,
                    'option_id'       => $optId,
                    'score_earned'    => $pointEarned,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
            }
        }

        $lulus = true;
        foreach ($skorPerKategori as $hasilKategori) {
            if ($hasilKategori['skor'] < $hasilKategori['passing_grade']) {
                $lulus = false;
                break;
            }
        }

        if ($writeFlashSession) {
            session([
                'hasilUjian' => [
                    'skorPerKategori' => $skorPerKategori,
                    'total_score' => $totalSkorKeseluruhan,
                    'lulus' => $lulus,
                ],
            ]);
        }

        $twkId = $categories->where('name', 'TWK')->first()->id ?? null;
        $tiuId = $categories->where('name', 'TIU')->first()->id ?? null;
        $tkpId = $categories->where('name', 'TKP')->first()->id ?? null;

        $startTime = $session->start_time ?? $session->created_at ?? now();
        $maxEndTime = $startTime->copy()->addMinutes((int) ($tryout->duration_minutes ?? 100));
        $effectiveEndTime = now()->greaterThan($maxEndTime) ? $maxEndTime : now();

        $session->update([
            'end_time'    => $effectiveEndTime,
            'score_twk'   => $twkId ? $skorPerKategori[$twkId]['skor'] : 0,
            'score_tiu'   => $tiuId ? $skorPerKategori[$tiuId]['skor'] : 0,
            'score_tkp'   => $tkpId ? $skorPerKategori[$tkpId]['skor'] : 0,
            'total_score' => $totalSkorKeseluruhan,
        ]);

        if (count($examAnswersData) > 0) {
            \App\Models\ExamAnswer::insert($examAnswersData);
        }

        Redis::del("temp_answers:user_{$userId}:tryout_{$tryoutId}");
        Redis::del("temp_ragu:user_{$userId}:tryout_{$tryoutId}");
        Redis::del("timer:user_{$userId}:tryout_{$tryoutId}");
        Redis::del("sequence:user_{$userId}:tryout_{$tryoutId}");

        return $session;
    }

    /**
     * Tutup otomatis seluruh sesi ujian yang sudah melewati batas durasi (mis. > 100 menit) namun end_time masih NULL.
     */
    public function closeExpiredUnfinishedSessions(): int
    {
        $closedCount = 0;
        $unfinished = ExamSession::with('tryout')
            ->whereNull('end_time')
            ->get();

        foreach ($unfinished as $session) {
            $tryout = $session->tryout ?? Tryout::find($session->tryout_id);
            if (!$tryout) {
                continue;
            }
            if ($this->calculateRemainingSeconds($session, $tryout) <= 0) {
                $this->finalizeExamSession($session, $tryout, [], false);
                $closedCount++;
            }
        }

        return $closedCount;
    }

    public function selesai(Request $request, $id)
    {
        $userId = auth()->id();

        $session = ExamSession::where('user_id', $userId)
            ->where('tryout_id', $id)
            ->whereNull('end_time')
            ->latest()
            ->first();

        if (!$session) {
            return redirect()->route('ujian.hasil', $id);
        }

        $tryout = Tryout::findOrFail($id);
        $this->finalizeExamSession($session, $tryout, $request->input('jawaban', []));

        return redirect()->route('ujian.hasil', $session->id);
    }


    // FUNGSI HASIL (Mendukung ID Sesi Ujian maupun ID Tryout)
    public function hasil($id)
    {
        $userId = auth()->id();

        // 1. Cek apakah $id adalah ID ExamSession langsung
        $session = \App\Models\ExamSession::where('user_id', $userId)
            ->where('id', $id)
            ->whereNotNull('end_time')
            ->first();

        // 2. Jika bukan ID ExamSession, cari sesi terbaru berdasarkan tryout_id
        if (!$session) {
            $session = \App\Models\ExamSession::where('user_id', $userId)
                ->where('tryout_id', $id)
                ->whereNotNull('end_time')
                ->latest()
                ->first();
        }

        // 3. Jika sesi tidak ditemukan di database:
        if (!$session) {
            return redirect()->route('dashboard')->with('error', 'Riwayat sesi ujian tidak ditemukan.');
        }

        // 4. Susun data hasil per kategori langsung dari database (Permanen & Tidak bergantung pada flash session)
        $categories = \App\Models\Category::all()->keyBy('id');
        $twkId = $categories->where('name', 'TWK')->first()->id ?? 1;
        $tiuId = $categories->where('name', 'TIU')->first()->id ?? 2;
        $tkpId = $categories->where('name', 'TKP')->first()->id ?? 3;

        $scoreTwk = $session->score_twk ?? 0;
        $scoreTiu = $session->score_tiu ?? 0;
        $scoreTkp = $session->score_tkp ?? 0;
        $totalSkor = $session->total_score ?? ($scoreTwk + $scoreTiu + $scoreTkp);

        $hasilPerKategori = [
            $twkId => [
                'name' => 'TWK',
                'skor' => $scoreTwk,
                'passing_grade' => 65,
                'max_score' => 150,
            ],
            $tiuId => [
                'name' => 'TIU',
                'skor' => $scoreTiu,
                'passing_grade' => 80,
                'max_score' => 175,
            ],
            $tkpId => [
                'name' => 'TKP',
                'skor' => $scoreTkp,
                'passing_grade' => 166,
                'max_score' => 225,
            ],
        ];

        $lulus = ($scoreTwk >= 65 && $scoreTiu >= 80 && $scoreTkp >= 166);

        $access = $this->checkUserAccess($session->tryout_id);
        $user = auth()->user();
        $isUnlimited = !empty($access['is_unlimited']);
        $isPaketMandiri = ($user?->package_status === 'tryout');
        $hargaUpgrade = (int) (Tryout::find(3)->price ?? 29000);

        $totalParticipants = ExamSession::ranked()
            ->distinct('user_id')
            ->count('user_id');
        $sessionRank = $user?->is_hidden_from_ranking ? null : ExamSession::ranked()
            ->where('total_score', '>', $totalSkor)
            ->where('user_id', '!=', $userId)
            ->distinct('user_id')
            ->count('user_id') + 1;

        $existingFeedback = \App\Models\TryoutFeedback::where('user_id', $userId)->first();

        return view('user.ujian.ujian_hasil', [
            'id' => $session->id,
            'tryoutId' => $session->tryout_id,
            'hasilPerKategori' => $hasilPerKategori,
            'totalSkor' => $totalSkor,
            'lulus' => $lulus,
            'access' => $access,
            'isUnlimited' => $isUnlimited,
            'isPaketMandiri' => $isPaketMandiri,
            'hargaUpgrade' => $hargaUpgrade,
            'totalParticipants' => $totalParticipants,
            'sessionRank' => $sessionRank,
            'existingFeedback' => $existingFeedback,
        ]);
    }

    public function pembahasan($id)
    {
        $userId = auth()->id();

        // 1. Cek apakah $id ini adalah ID ExamSession langsung
        $sessionDb = \App\Models\ExamSession::where('user_id', $userId)
            ->where('id', $id)
            ->whereNotNull('end_time')
            ->first();

        // 2. Jika bukan ID ExamSession, cari sesi terbaru berdasarkan tryout_id
        if (!$sessionDb) {
            $sessionDb = \App\Models\ExamSession::where('user_id', $userId)
                ->where('tryout_id', $id)
                ->whereNotNull('end_time')
                ->latest()
                ->first();
        }

        if (!$sessionDb) {
            return redirect()->route('dashboard')->with('error', 'Sesi ujian untuk pembahasan tidak ditemukan.');
        }

        // 3. Ambil riwayat jawaban user dari database
        $examAnswers = \App\Models\ExamAnswer::where('exam_session_id', $sessionDb->id)
            ->orderBy('id', 'asc')
            ->get();
        
        // Ubah menjadi array [ID_Soal => ID_Opsi_Yang_Dipilih] agar mudah dibaca di Blade
        $jawabanUser = $examAnswers->pluck('option_id', 'question_id')->toArray();

        // 4. Ambil detail Soal, Opsi, dan Kategorinya
        $questionIds = $examAnswers->pluck('question_id')->toArray();
        
        if (empty($questionIds)) {
            $questions = \App\Models\Question::with(['options', 'category'])
                ->where('tryout_id', $sessionDb->tryout_id)
                ->orderBy('category_id', 'asc')
                ->orderBy('id', 'asc')
                ->take(110)
                ->get();
        } else {
            $questions = \App\Models\Question::with(['options', 'category'])
                ->whereIn('id', $questionIds)
                ->get()
                ->sortBy(function ($q) use ($questionIds) {
                    return array_search($q->id, $questionIds);
                })
                ->values();
        }

        return view('user.ujian.ujian_pembahasan', [
            'questions' => $questions,
            'jawabanUser' => $jawabanUser,
            'id' => $sessionDb->id
        ]);
    }    

    public function simpanJawabanTemp(Request $request)
    {
        $userId = auth()->id();
        $tryoutId = $request->tryout_id;
        $questionId = $request->question_id;
        $optionId = $request->option_id;

        $redisAnswersKey = "temp_answers:user_{$userId}:tryout_{$tryoutId}";
        
        // Simpan ke Redis Hash 
        Redis::hset($redisAnswersKey, $questionId, $optionId);

        return response()->json(['status' => 'success']);
    }

    public function updateTimer(Request $request)
    {
        $userId = auth()->id();
        $tryoutId = (int) $request->tryout_id;

        $session = ExamSession::where('user_id', $userId)
            ->where('tryout_id', $tryoutId)
            ->whereNull('end_time')
            ->latest()
            ->first();

        $tryout = Tryout::find($tryoutId);
        if (!$session || !$tryout) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $remainingSeconds = $this->calculateRemainingSeconds($session, $tryout);

        return response()->json([
            'status' => 'success',
            'remaining_seconds' => $remainingSeconds,
        ]);
    }

    public function simpanRaguTemp(Request $request)
    {
        $userId = auth()->id();
        $tryoutId = $request->tryout_id;
        $questionId = $request->question_id;
        $isRagu = $request->is_ragu;

        $redisRaguKey = "temp_ragu:user_{$userId}:tryout_{$tryoutId}";
        
        if ($isRagu) {
            // Jika dicentang, simpan angka 1 ke Redis
            \Illuminate\Support\Facades\Redis::hset($redisRaguKey, $questionId, 1);
        } else {
            // Jika hapus centang, hapus datanya dari Redis
            \Illuminate\Support\Facades\Redis::hdel($redisRaguKey, $questionId);
        }

        return response()->json(['status' => 'success']);
    }

    public function riwayatSertifikat()
    {
        $userId = auth()->id();

        // 1. Mengambil riwayat ujian yang sudah selesai (Diurutkan dari yang paling baru)
        $riwayatUjian = \App\Models\ExamSession::with('tryout')
            ->where('user_id', $userId)
            ->whereNotNull('end_time')
            ->latest() // Ini sama dengan orderBy('created_at', 'desc')
            ->get();

        // 2. Mencari ID sesi terbaru untuk masing-masing Tryout
        $sessionTerbaruPerTryout = $riwayatUjian->groupBy('tryout_id')
            ->map(function ($group) {
                return $group->first()->id; 
            })->toArray();

        // 3. Hitung Statistik Ringkasan Pengguna
        $totalTryout = $riwayatUjian->count();
        $skorTertinggi = $riwayatUjian->max('total_score') ?? 0;
        $totalLulus = $riwayatUjian->filter(function ($item) {
            return ($item->score_twk >= 65 && $item->score_tiu >= 80 && $item->score_tkp >= 166);
        })->count();

        $hasSubmittedFeedback = \App\Models\TryoutFeedback::where('user_id', $userId)->exists();

        // 4. Lempar variabel ke file View
        return view('user.riwayat_tryout.riwayat_ujian', compact(
            'riwayatUjian', 
            'sessionTerbaruPerTryout', 
            'totalTryout', 
            'skorTertinggi', 
            'totalLulus',
            'hasSubmittedFeedback'
        ));
    }

    public function sertifikat($id)
    {
        $userId = auth()->id();

        // 1. Ambil data sesi ujian berdasarkan ID sesi ujian & milik user aktif
        $session = \App\Models\ExamSession::where('user_id', $userId)
            ->where('id', $id)
            ->first();

        if (!$session) {
            return redirect()->route('sertifikat.riwayat')->with('error', 'Sesi ujian tidak ditemukan.');
        }

        // 2. Cek apakah memenuhi ambang batas (Passing Grade) resmi BKN untuk masing-masing kategori
        $twk = $session->score_twk ?? 0;
        $tiu = $session->score_tiu ?? 0;
        $tkp = $session->score_tkp ?? 0;
        $isLulus = ($twk >= 65 && $tiu >= 80 && $tkp >= 166);

        if (!$isLulus) {
            return redirect()->route('sertifikat.riwayat')->with('error', 'Sesi ujian ini belum memenuhi syarat kelulusan Passing Grade SKD BKN (TWK 65, TIU 80, TKP 166).');
        }

        // 3. Susun format skor & metadata untuk dilempar ke Blade Sertifikat
        $totalSkorReal = $session->total_score ?? ($twk + $tiu + $tkp);
        $skorFormat = [
            'TWK' => $twk,
            'TIU' => $tiu,
            'TKP' => $tkp,
            'TOTAL' => $totalSkorReal
        ];

        $tahun = $session->end_time ? $session->end_time->format('Y') : date('Y');
        $noSertifikat = 'CASN-' . $tahun . '/SKD/' . str_pad($session->id, 5, '0', STR_PAD_LEFT);

        return view('user.ujian.sertifikat', [
            'user' => auth()->user(),
            'session' => $session,
            'skor' => $skorFormat,
            'noSertifikat' => $noSertifikat,
            'token' => $session->certificate_token ?? strtolower(\Illuminate\Support\Str::random(10)),
            'tanggal' => $session->end_time ? $session->end_time->format('d F Y') : date('d F Y')
        ]);
    }

    /**
     * Halaman Publik Verifikasi Sertifikat Resmi (Akses Terbuka & Aman Menggunakan Token Acak Unik)
     */
    public function verifikasiSertifikat($identifier)
    {
        // 1. Cari berdasarkan certificate_token (random unguessable slug, e.g. dc750jiihh)
        $session = \App\Models\ExamSession::with(['user', 'tryout'])
            ->where('certificate_token', $identifier)
            ->first();

        // 2. Jika tidak ditemukan, coba cari berdasarkan format nomor registrasi resmi (CASN-2026/SKD/00022)
        if (!$session && preg_match('/(\d+)$/', $identifier, $matches)) {
            $session = \App\Models\ExamSession::with(['user', 'tryout'])->find(intval($matches[1]));
        }

        // 3. Fallback jika numeric ID
        if (!$session && is_numeric($identifier)) {
            $session = \App\Models\ExamSession::with(['user', 'tryout'])->find($identifier);
        }

        if (!$session) {
            return view('user.ujian.verifikasi', [
                'isValid' => false,
                'message' => 'Sertifikat tidak ditemukan atau kode verifikasi tidak valid di database CalonASN.id.'
            ]);
        }

        $twk = $session->score_twk ?? 0;
        $tiu = $session->score_tiu ?? 0;
        $tkp = $session->score_tkp ?? 0;
        $isLulus = ($twk >= 65 && $tiu >= 80 && $tkp >= 166);

        $tahun = $session->end_time ? $session->end_time->format('Y') : ($session->created_at ? $session->created_at->format('Y') : date('Y'));
        $noSertifikat = 'CASN-' . $tahun . '/SKD/' . str_pad($session->id, 5, '0', STR_PAD_LEFT);

        return view('user.ujian.verifikasi', [
            'isValid' => true,
            'isLulus' => $isLulus,
            'session' => $session,
            'user' => $session->user,
            'tryout' => $session->tryout,
            'noSertifikat' => $noSertifikat,
            'token' => $session->certificate_token,
            'skor' => [
                'TWK' => $twk,
                'TIU' => $tiu,
                'TKP' => $tkp,
                'TOTAL' => $session->total_score ?? ($twk + $tiu + $tkp)
            ],
            'tanggal' => $session->end_time ? $session->end_time->format('d F Y') : date('d F Y')
        ]);
    }
}
