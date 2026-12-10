<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BankSoalController;
use App\Http\Controllers\CreateTryoutController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\UjianController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PromoCodeController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\TipsTrikController;
use App\Http\Controllers\Admin\AdminTipsController;

use App\Models\Post;
use App\Models\LearningCategory;
use App\Models\TryoutFeedback;

use App\Http\Controllers\UserTypeController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', function () {
    // 1. Ambil artikel (untuk blog)
    $latestPosts = Post::with('category')
                        ->where('status', 'published')
                        ->latest()
                        ->take(3)
                        ->get();

    // 2. Ambil kategori untuk etalase pembelajaran & statistik real social proof
    $categories = LearningCategory::withCount('materials')->get();
    $totalUsers = \App\Models\User::where('role', '!=', 'admin')->count();
    $totalQuestions = \App\Models\Question::count();
    $totalMaterials = \App\Models\LearningMaterial::count();
    $publishedFeedbacks = TryoutFeedback::with('user')
        ->where('is_published', true)
        ->latest()
        ->take(6)
        ->get();

    // 3. Kirim ke welcome.blade.php
    return view('welcome', compact('latestPosts', 'categories', 'totalUsers', 'totalQuestions', 'totalMaterials', 'publishedFeedbacks'));
});

// Di area publik (luar middleware admin)
Route::get('/formasi', App\Http\Controllers\FormasiController::class)->name('formasi.index');

Route::get('/blog', [App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');

Route::view('/demo-cat', 'demo')->name('demo.cat');
Route::get('/ref/{code}', [\App\Http\Controllers\ReferralController::class, 'follow'])
    ->whereAlphaNumeric('code')->name('referral.follow');
Route::post('/demo-cat/activity/{stage}', function (\Illuminate\Http\Request $request, string $stage) {
    \App\Services\ConversionFunnel::recordPublicDemo($request->session()->getId(), $stage === 'finished');

    return response()->noContent();
})->whereIn('stage', ['started', 'finished'])->middleware('throttle:12,1')->name('demo.cat.activity');
Route::view('/syarat-ketentuan', 'legal.terms')->name('legal.terms');
Route::view('/kebijakan-privasi', 'legal.privacy')->name('legal.privacy');

// Refresh CSRF token otomatis saat tab/HP aktif kembali setelah sleep
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
})->name('csrf.refresh');

// Route Redeem Tryout Gratis
Route::get('/redeem', [App\Http\Controllers\RedeemController::class, 'index'])->name('redeem.index');
Route::post('/redeem', [App\Http\Controllers\RedeemController::class, 'process'])->name('redeem.process');

// Route Publik Verifikasi Keaslian Sertifikat (Akses Terbuka & Aman Menggunakan Token Acak Unik)
Route::get('/v/{token}', [UjianController::class, 'verifikasiSertifikat'])->name('sertifikat.verifikasi.short');
Route::get('/sertifikat/{token}', [UjianController::class, 'verifikasiSertifikat'])->name('sertifikat.verifikasi.token');
Route::get('/verifikasi/{token}', [UjianController::class, 'verifikasiSertifikat'])->name('sertifikat.verifikasi');

// --- TAMBAHAN ROUTE GOOGLE AUTHENTICATION ---
Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');    
    Route::get('/referral', [\App\Http\Controllers\ReferralController::class, 'index'])->name('referral.index');
    Route::post('/referral/klaim', [\App\Http\Controllers\ReferralController::class, 'claim'])->name('referral.claim');

    
    // Rute halaman Pilih Paket
    Route::get('/pilih-paket', [TransactionController::class, 'pilihPaket'])->name('user.pilih-paket');

    // Transaksi dan pembayaran
    Route::get('/checkout/{id?}', [TransactionController::class, 'checkout'])->name('checkout');
    Route::post('/transaction/check-promo', [App\Http\Controllers\TransactionController::class, 'checkPromo'])->name('transaction.checkPromo');
    Route::post('/checkout/process', [TransactionController::class, 'process'])->name('checkout.process');
    // --- TAMBAHKAN DUA BARIS BARU INI ---
    Route::get('/payment/qris/{invoice_number}', [TransactionController::class, 'qris'])->name('payment.qris');
    Route::get('/payment/qris-ujicoba/{invoice_number}', fn (string $invoice_number) =>
        redirect()->route('payment.qris-trial', $invoice_number));
    Route::get('/payment/qris-otomatis/{invoice_number}', [\App\Http\Controllers\GoqrisTrialController::class, 'checkoutPreview'])->name('payment.qris-trial');
    Route::get('/payment/qris-otomatis/{id}/sukses', [\App\Http\Controllers\GoqrisTrialController::class, 'automaticSuccess'])
        ->whereUuid('id')->name('payment.qris-trial.success');
    Route::post('/payment/qris-otomatis/{id}/manual', [\App\Http\Controllers\GoqrisTrialController::class, 'switchToManual'])
        ->whereUuid('id')->middleware('throttle:6,1')->block(15, 15)->name('payment.qris-trial.manual');
    Route::post('/payment/qris-otomatis/{id}/perbarui', [\App\Http\Controllers\GoqrisTrialController::class, 'renewAutomaticCheckout'])
        ->whereUuid('id')->middleware('throttle:6,1')->block(15, 15)->name('payment.qris-trial.renew');
    Route::post('/payment/qris-otomatis/{invoice_number}', [\App\Http\Controllers\GoqrisTrialController::class, 'createCheckoutTrial'])
        ->middleware('throttle:3,1')->block(15, 15)->name('payment.qris-trial.create');
    Route::post('/checkout/otomatis', [\App\Http\Controllers\GoqrisTrialController::class, 'startAutomaticCheckout'])
        ->middleware('throttle:3,1')->block(15, 15)->name('checkout.automatic');
    Route::post('/payment/upload/{invoice_number}', [TransactionController::class, 'uploadProof'])->name('payment.upload');
    // -------------------------------------
    Route::get('/payment-pending', [TransactionController::class, 'pending'])->name('payment.pending');
    Route::get('/payment/check-status', [TransactionController::class, 'checkStatus'])->name('payment.check.status');
    Route::get('/payment-success', [TransactionController::class, 'success'])->name('payment.success');

    // Riwayat transaksi dan invoice
    Route::get('/riwayat', [TransactionController::class, 'history'])->name('riwayat');
    Route::get('/invoice/{order_id}', [TransactionController::class, 'invoice'])->name('invoice');
    Route::delete('/riwayat/{id}', [TransactionController::class, 'destroy'])->name('riwayat.destroy');

    // Halaman ranking
    Route::get('/ranking', [RankingController::class, 'index'])->name('ranking');

    // Tips & Trik (CAT Quick Mastery)
    Route::get('/tips-trik', [TipsTrikController::class, 'index'])->name('tips.index');
    Route::get('/tips-trik/{slug}', [TipsTrikController::class, 'show'])->name('tips.show');
    Route::post('/tips-trik/{slug}/challenge', [TipsTrikController::class, 'submitChallenge'])->name('tips.challenge');

    // Demo tryout
    Route::get('/demo', [DemoController::class, 'index'])->name('demo.index');
    Route::get('/demo/ujian', [DemoController::class, 'start'])->name('demo.ujian');
    Route::post('/demo/selesai', [DemoController::class, 'finish'])->name('demo.selesai');


    // Route Persiapan (Tidak pakai middleware karena ini pintu masuknya)
    Route::get('/ujian/persiapan/{id}', [UjianController::class, 'persiapan'])->name('ujian.persiapan');

    // Kelompokkan Route yang diproteksi Middleware Lock & Unlock
    Route::middleware(['auth', 'CheckUjianAccess'])->group(function () {
        Route::get('/ujian/mulai/{id}', [UjianController::class, 'mulai'])->name('ujian.mulai');
        Route::post('/ujian/selesai/{id}', [UjianController::class, 'selesai'])->name('ujian.selesai');
    });

    // Route Hasil & Pembahasan (Pakai ID agar tahu TO mana yang dilihat)
    Route::get('/ujian/hasil/{id}', [UjianController::class, 'hasil'])->name('ujian.hasil');
    Route::get('/ujian/pembahasan/{id}', [UjianController::class, 'pembahasan'])->name('ujian.pembahasan');

    Route::post('/ujian/simpan-jawaban-temp', [UjianController::class, 'simpanJawabanTemp'])->name('ujian.simpan_temp');
    Route::post('/ujian/update-timer', [UjianController::class, 'updateTimer'])->name('ujian.update_timer');
    Route::post('/ujian/simpan-ragu-temp', [UjianController::class, 'simpanRaguTemp'])->name('ujian.simpan_ragu');

    // Sertifikat & Riwayat
    Route::get('/ujian/sertifikat/{id}', [UjianController::class, 'sertifikat'])->name('ujian.sertifikat');
    Route::get('/riwayat-sertifikat', [UjianController::class, 'riwayatSertifikat'])->name('sertifikat.riwayat');
    Route::post('/ujian/feedback/{sessionId}', [App\Http\Controllers\FeedbackController::class, 'store'])->name('ujian.feedback.store');

    // Zona Refreshing (Mini Game Flappy ASN)
    Route::get('/zona-refreshing', [App\Http\Controllers\RefreshingGameController::class, 'index'])->name('game.index');
    Route::post('/zona-refreshing/trial', [App\Http\Controllers\RefreshingGameController::class, 'consumeTrial'])->name('game.trial');
    Route::post('/zona-refreshing/score', [App\Http\Controllers\RefreshingGameController::class, 'saveScore'])->name('game.score');

   
    // ==========================================
    // ROUTE MATERI BELAJAR
    // ==========================================

    // Halaman Lobby Kategori
    Route::get('/materi-belajar', [MateriController::class, 'index'])->name('materi.index');
    Route::post('/materi-belajar/toggle-progress/{id}', [MateriController::class, 'toggleProgress'])->name('materi.toggle-progress');
    Route::get('/materi-belajar/{categorySlug}/{materialSlug?}', [MateriController::class, 'show'])
        ->name('materi.show'); // Ini untuk akses awal (Lobby)

    Route::get('/materi-belajar/{categorySlug}/{materialSlug}', [MateriController::class, 'show'])
        ->name('materi.detail'); // Ini alias tambahan supaya error-nya hilang


    // Admin routes with /admin/ prefix and admin middleware
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/kuota-goqris', [\App\Http\Controllers\GoqrisQuotaController::class, 'index'])
            ->name('goqris.quota');
        Route::get('/referral', [\App\Http\Controllers\ReferralController::class, 'adminIndex'])->name('referral.index');
        Route::patch('/referral/{claim}', [\App\Http\Controllers\ReferralController::class, 'update'])->name('referral.update');
        Route::get('/', function () {
            return redirect()->route('admin.dashboard');
        });
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/konversi', function () {
            return view('admin.conversion', \App\Services\ConversionFunnel::report(request('period', 'cohort_7d')));
        })->name('conversion.index');

        // Admin CMS Tips & Trik
        Route::get('/tips-trik', [AdminTipsController::class, 'index'])->name('tips.index');
        Route::get('/tips-trik/create', [AdminTipsController::class, 'create'])->name('tips.create');
        Route::post('/tips-trik', [AdminTipsController::class, 'store'])->name('tips.store');
        Route::get('/tips-trik/{tip}/edit', [AdminTipsController::class, 'edit'])->name('tips.edit');
        Route::put('/tips-trik/{tip}', [AdminTipsController::class, 'update'])->name('tips.update');
        Route::patch('/tips-trik/{tip}/toggle-publish', [AdminTipsController::class, 'togglePublish'])->name('tips.toggle-publish');
        Route::delete('/tips-trik/{tip}', [AdminTipsController::class, 'destroy'])->name('tips.destroy');
        Route::get('/create-bank-soal', [BankSoalController::class, 'createBankSoal'])->name('create-bank-soal');
        Route::get('/list-bank-soal', [BankSoalController::class, 'listBankSoal'])->name('list-bank-soal');
        Route::get('/list-bank-soal/export', [BankSoalController::class, 'exportBankSoal'])->name('list-bank-soal.export');
        Route::get('/bank-soal/{question}/pratinjau', [BankSoalController::class, 'previewBankSoal'])->name('preview-bank-soal');
        Route::get('/edit-bank-soal/{id}', [BankSoalController::class, 'editBankSoal'])->name('edit-bank-soal');
        Route::put('/update-bank-soal/{id}', [BankSoalController::class, 'updateBankSoal'])->name('update-bank-soal');
        Route::delete('/delete-bank-soal/{id}', [BankSoalController::class, 'destroyBankSoal'])->name('delete-bank-soal');
        Route::get('/import-bank-soal', [BankSoalController::class, 'importForm'])->name('import-bank-soal');
        Route::get('/import-bank-soal/template', [BankSoalController::class, 'downloadTemplate'])->name('import-bank-soal.template');
        Route::post('/import-bank-soal-process', [BankSoalController::class, 'importBankSoal'])->name('import-bank-soal-process');
        Route::get('/create-tryout', [CreateTryoutController::class, 'createTryout'])->name('create-tryout');
        Route::post('/store-bank-soal', [BankSoalController::class, 'storeBankSoal'])->name('store-bank-soal');
        Route::post('/store-tryout', [CreateTryoutController::class, 'storeTryout'])->name('store-tryout');
        Route::put('/update-tryout/{id}', [CreateTryoutController::class, 'updateTryout'])->name('update-tryout');
        
        Route::get('/free-tryout', [App\Http\Controllers\Admin\FreeTryoutController::class, 'index'])->name('free-tryout.index');
        Route::post('/free-tryout', [App\Http\Controllers\Admin\FreeTryoutController::class, 'store'])->name('free-tryout.store');
        
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');

        Route::get('/users', [UserTypeController::class, 'userType'])->name('users.index');
        Route::post('/users', [UserTypeController::class, 'store'])->name('users.store');
        Route::get('/users/{id}/edit', [UserTypeController::class, 'edit'])->name('users.edit');
        Route::get('/users/{id}', [UserTypeController::class, 'show'])->name('users.show');
        Route::put('/users/{id}', [UserTypeController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [UserTypeController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{id}/toggle-premium', [UserTypeController::class, 'togglePremium'])->name('users.toggle-premium');
        Route::post('/users/{id}/reset-password', [UserTypeController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('/whatsapp-blast', [App\Http\Controllers\AdminWhatsappBlastController::class, 'index'])->name('whatsapp-blast.index');
        Route::post('/whatsapp-blast/send', [App\Http\Controllers\AdminWhatsappBlastController::class, 'send'])->name('whatsapp-blast.send');

        Route::get('/transactions', [App\Http\Controllers\AdminTransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions/{id}/status', [App\Http\Controllers\AdminTransactionController::class, 'updateStatus'])->name('transactions.update-status');
        Route::delete('/transactions/{id}', [App\Http\Controllers\AdminTransactionController::class, 'destroy'])->name('transactions.destroy');

        Route::get('/expenses', [App\Http\Controllers\AdminExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [App\Http\Controllers\AdminExpenseController::class, 'store'])->name('expenses.store');
        Route::put('/expenses/{id}', [App\Http\Controllers\AdminExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{id}', [App\Http\Controllers\AdminExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/reports', [App\Http\Controllers\AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [App\Http\Controllers\AdminReportController::class, 'export'])->name('reports.export');
        Route::delete('/reports/{id}', [App\Http\Controllers\AdminReportController::class, 'destroy'])->whereNumber('id')->name('reports.destroy');
        Route::post('/reports/{id}/toggle-hidden', [App\Http\Controllers\AdminReportController::class, 'toggleHidden'])->whereNumber('id')->name('reports.toggle-hidden');

        Route::get('/user_type', [UserTypeController::class, 'userType'])->name('user_type');
        Route::post('/users/{id}/update-role', [UserTypeController::class, 'updateRole'])->name('users.update-role');
        Route::post('/users/{id}/update-status', [UserTypeController::class, 'updateStatus'])->name('users.update-status');


        Route::get('/blog-categories', [App\Http\Controllers\BlogCategoryController::class, 'index'])->name('blog-categories.index');
        Route::post('/blog-categories', [App\Http\Controllers\BlogCategoryController::class, 'store'])->name('blog-categories.store');
        Route::put('/blog-categories/{id}', [App\Http\Controllers\BlogCategoryController::class, 'update'])->name('blog-categories.update');
        Route::delete('/blog-categories/{id}', [App\Http\Controllers\BlogCategoryController::class, 'destroy'])->name('blog-categories.destroy');

        
        // 1. Tampilan utama: Daftar semua artikel blog
        Route::get('/blog', [App\Http\Controllers\BlogController::class, 'adminIndex'])->name('blog.index');

        // 2. Create: Tampilan form menulis artikel baru
        Route::get('/blog/create', [App\Http\Controllers\BlogController::class, 'create'])->name('blog.create');

        // 3. Store: Proses menyimpan artikel baru ke database
        Route::post('/blog', [App\Http\Controllers\BlogController::class, 'store'])->name('blog.store');

        // 4. Edit: Tampilan form untuk mengubah isi artikel yang sudah ada
        Route::get('/blog/{id}/edit', [App\Http\Controllers\BlogController::class, 'edit'])->name('blog.edit');

        // 5. Update: Proses menyimpan perubahan artikel ke database
        Route::put('/blog/{id}', [App\Http\Controllers\BlogController::class, 'update'])->name('blog.update');

        // 6. Destroy: Proses menghapus artikel (akan masuk Trash karena pakai SoftDeletes)
        Route::delete('/blog/{id}', [App\Http\Controllers\BlogController::class, 'destroy'])->name('blog.destroy');   

        // Tambahkan ini di dalam grup Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () { ... })

        Route::get('/blog/{id}', [App\Http\Controllers\BlogController::class, 'showAdmin'])->name('blog.show');
        
        // Admin: Learning / Materi Pembelajaran (Lobby, bab, materi)
        Route::get('/learning', [App\Http\Controllers\Admin\LearningController::class, 'index'])->name('learning.index');
        Route::get('/learning/create', [App\Http\Controllers\Admin\LearningController::class, 'createCategory'])->name('learning.create');
        Route::post('/learning/store', [App\Http\Controllers\Admin\LearningController::class, 'storeCategory'])->name('learning.store');
        Route::post('/learning/upload-image', [App\Http\Controllers\Admin\LearningController::class, 'uploadImage'])->name('learning.upload-image');
        Route::get('/learning/{slug}', [App\Http\Controllers\Admin\LearningController::class, 'showCategory'])->name('learning.category.show');
        Route::get('/learning/{slug}/edit', [App\Http\Controllers\Admin\LearningController::class, 'editCategory'])->name('learning.category.edit');
        Route::put('/learning/{slug}/update', [App\Http\Controllers\Admin\LearningController::class, 'updateCategory'])->name('learning.category.update');
        Route::delete('/learning/{slug}/delete', [App\Http\Controllers\Admin\LearningController::class, 'destroyCategory'])->name('learning.category.destroy');
        Route::get('/learning/{slug}/create-chapter', [App\Http\Controllers\Admin\LearningController::class, 'createChapter'])->name('learning.chapter.create');
        Route::post('/learning/{slug}/store-chapter', [App\Http\Controllers\Admin\LearningController::class, 'storeChapter'])->name('learning.chapter.store');
        Route::get('/learning/{slug}/chapters/{chapter}/edit', [App\Http\Controllers\Admin\LearningController::class, 'editChapter'])->name('learning.chapter.edit');
        Route::put('/learning/{slug}/chapters/{chapter}/update', [App\Http\Controllers\Admin\LearningController::class, 'updateChapter'])->name('learning.chapter.update');
        Route::delete('/learning/{slug}/chapters/{chapter}/delete', [App\Http\Controllers\Admin\LearningController::class, 'destroyChapter'])->name('learning.chapter.destroy');
        Route::get('/learning/{slug}/chapters/{chapter}/create-material', [App\Http\Controllers\Admin\LearningController::class, 'createMaterial'])->name('learning.material.create');
        Route::post('/learning/{slug}/chapters/{chapter}/store-material', [App\Http\Controllers\Admin\LearningController::class, 'storeMaterial'])->name('learning.material.store');
        Route::get('/learning/{slug}/chapters/{chapter}/materials/{material}/edit', [App\Http\Controllers\Admin\LearningController::class, 'editMaterial'])->name('learning.material.edit');
        Route::put('/learning/{slug}/chapters/{chapter}/materials/{material}/update', [App\Http\Controllers\Admin\LearningController::class, 'updateMaterial'])->name('learning.material.update');
        Route::delete('/learning/{slug}/chapters/{chapter}/materials/{material}/delete', [App\Http\Controllers\Admin\LearningController::class, 'destroyMaterial'])->name('learning.material.destroy');
    

        Route::get('promo-codes', [PromoCodeController::class, 'index'])->name('promo.index');
        Route::post('promo-codes', [PromoCodeController::class, 'store'])->name('promo.store');
        Route::put('promo-codes/{id}', [PromoCodeController::class, 'update'])->name('promo.update');
        Route::delete('promo-codes/{id}', [PromoCodeController::class, 'destroy'])->name('promo.destroy');   

        Route::get('/feedback', [App\Http\Controllers\FeedbackController::class, 'adminIndex'])->name('feedback.index');
        Route::post('/feedback/{id}/toggle-publish', [App\Http\Controllers\FeedbackController::class, 'togglePublish'])->name('feedback.toggle-publish');
        Route::delete('/feedback/{id}', [App\Http\Controllers\FeedbackController::class, 'destroy'])->name('feedback.destroy');

        Route::get('/zona-refreshing', [App\Http\Controllers\AdminGameController::class, 'index'])->name('game.index');
        Route::delete('/zona-refreshing/reset-all', [App\Http\Controllers\AdminGameController::class, 'resetAll'])->name('game.reset-all');
        Route::delete('/zona-refreshing/{id}', [App\Http\Controllers\AdminGameController::class, 'destroy'])->whereNumber('id')->name('game.destroy');
       
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/update-phone', [ProfileController::class, 'updatePhone'])->name('profile.updatePhone');
});

require __DIR__.'/auth.php';

Route::middleware(['auth', 'admin'])->prefix('uji-qris-api')->group(function () {
    $controller = \App\Http\Controllers\GoqrisTrialController::class;
    Route::get('/', [$controller, 'show'])->name('goqris-trial.show');
    Route::post('/', [$controller, 'create'])->middleware('throttle:3,1')->name('goqris-trial.create');
});

Route::middleware('auth')->group(function () {
    $controller = \App\Http\Controllers\GoqrisTrialController::class;
    Route::get('/uji-qris-api/{id}/status', [$controller, 'status'])->name('goqris-trial.status');
    Route::get('/payment/qris-uji/{id}', [$controller, 'invoice'])->name('goqris-trial.invoice');
});

Route::post('/uji-qris-api/callback', [\App\Http\Controllers\GoqrisTrialController::class, 'callback'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
