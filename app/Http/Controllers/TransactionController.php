<?php

namespace App\Http\Controllers;

use App\Models\PromoCode; // Pastikan model PromoCode di-import di paling atas
use App\Services\PaymentProofVerifierService;
use App\Services\QrisService;
use App\Notifications\AdminPaymentNotification;
use App\Notifications\PaymentSuccessNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Models\Transaction;
use App\Models\Tryout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;


class TransactionController extends Controller
{
    public function checkout(Request $request, $id = null)
    {
        // 1. Prioritas Utama: Jika ada ID (Contoh: /checkout/3)
        if ($id) {
            // findOrFail akan otomatis menampilkan halaman 404 
            // jika user sengaja mengubah URL ke ID yang tidak ada di database
            $tryout = Tryout::findOrFail($id);
        } 
        // 2. Jika tidak ada ID, cek query string (Contoh: /checkout?package=tryout-pdf)
        elseif ($request->has('package')) {
            $package = $request->query('package');

            if ($package === 'tryout-pdf') {
                $tryout = Tryout::findOrFail(2);
            } elseif ($package === 'upgrade') { // Opsional: jika kamu mau akses ID 3 via ?package=upgrade
                $tryout = Tryout::findOrFail(3);
            } else {
                $tryout = Tryout::findOrFail(1);
            }
        } 
        // 3. Jika nyasar tanpa parameter
        else {
            $tryout = Tryout::findOrFail(1); 
        }

        // Jika tryout ditemukan, lempar ke view
        $promo24h = Auth::user()?->newMemberPromo();

        \App\Services\ConversionFunnel::record('checkout_opened', Auth::id());

        $pendingTx = $this->openCheckoutInvoices(Auth::id(), $tryout->id)->first();
        if ($pendingTx && ($pendingTx->payment_proof || $pendingTx->status === 'verifying')) {
            return redirect()->route('payment.qris', $pendingTx->invoice_number);
        }

        $quoteKey = $this->checkoutCodeKey(Auth::id(), $tryout->id);
        $uniqueCode = $request->session()->get($quoteKey) ?? $pendingTx?->unique_code ?? random_int(1, 199);
        $request->session()->put($quoteKey, $uniqueCode);

        return view('user.payment.checkout', compact('tryout', 'promo24h', 'uniqueCode'));
    }

    private function openCheckoutInvoices(int $userId, int $tryoutId)
    {
        return Transaction::where('user_id', $userId)->where('tryout_id', $tryoutId)
            ->whereIn('status', ['pending', 'verifying'])
            ->where(fn ($query) => $query->where('status', 'verifying')
                ->orWhereNotNull('payment_proof')->orWhereNull('expired_at')->orWhere('expired_at', '>=', now()))
            ->latest('id');
    }

    private function checkoutCodeKey(int $userId, int $tryoutId): string
    {
        return "checkout.unique_codes.$userId.$tryoutId";
    }

    public function process(Request $request)
    {
        $data = $request->validate([
            'tryout_id' => ['required', 'integer', 'exists:tryouts,id'],
            'promo_code_id' => ['nullable', 'integer'],
            'quoted_total' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            return Cache::lock('checkout.qris-invoice', 15)->block(5, fn () =>
                DB::transaction(fn () => $this->saveCheckoutInvoice($request, $data))
            );
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return redirect()->route('checkout', $data['tryout_id'])
                ->with('error', 'Tagihan sedang diproses. Coba lagi sebentar.');
        }
    }

    private function saveCheckoutInvoice(Request $request, array $data)
    {
        $userId = Auth::id();
        $tryout = Tryout::findOrFail($data['tryout_id']);
        $tryoutId = $tryout->id;
        $amount = (int) ($tryout->price ?? 50000);

        Transaction::deleteExpiredPendingPaymentsForUser($userId);
        $pendingTx = $this->openCheckoutInvoices($userId, $tryoutId)->lockForUpdate()->first();
        if ($pendingTx && ($pendingTx->payment_proof || $pendingTx->status === 'verifying')) {
            return redirect()->route('payment.qris', $pendingTx->invoice_number);
        }

        $promo = ($tryoutId !== 3 && isset($data['promo_code_id']))
            ? PromoCode::whereKey($data['promo_code_id'])->where('status', 'aktif')->first()
            : null;
        $discount = (int) ($promo?->discount_amount ?? 0);
        $net = max(0, $amount - $discount);

        $quoteKey = $this->checkoutCodeKey($userId, $tryoutId);
        $quotedCode = $request->session()->get($quoteKey);
        $uniqueCode = $quotedCode ?? $pendingTx?->unique_code ?? random_int(1, 199);
        $otherTotals = Transaction::whereIn('status', ['pending', 'verifying'])
            ->where(fn ($query) => $query->where('status', 'verifying')
                ->orWhereNotNull('payment_proof')->orWhereNull('expired_at')->orWhere('expired_at', '>=', now()))
            ->when($pendingTx, fn ($query) => $query->whereKeyNot($pendingTx->id))
            ->whereBetween('total_amount', [$net + 1, $net + 499])
            ->pluck('total_amount')->map(fn ($total) => (int) $total)->all();

        if (in_array($net + $uniqueCode, $otherTotals, true)) {
            $available = array_diff(range($net + 1, $net + 499), $otherTotals);
            if (!$available) {
                return redirect()->route('checkout', $tryoutId)
                    ->with('error', 'Nominal pembayaran sedang penuh. Coba lagi sebentar.');
            }
            $uniqueCode = $available[array_rand($available)] - $net;
        }

        $total = $net + $uniqueCode;
        if (isset($data['quoted_total']) && ($quotedCode === null || $total !== (int) $data['quoted_total'])) {
            $request->session()->put($quoteKey, $uniqueCode);

            return redirect()->route('checkout', $tryoutId)
                ->with('checkout_promo_code', $promo?->code)
                ->with('error', 'Total pembayaran berubah. Periksa rincian terbaru sebelum melanjutkan.');
        }

        $invoiceNumber = $pendingTx?->invoice_number ?? 'INV-' . date('Ymd') . '-' . strtoupper(str()->random(5));
        $invoice = [
            'invoice_number' => $invoiceNumber,
            'amount' => $amount,
            'promo_code_id' => $promo?->id,
            'discount_amount' => $discount,
            'unique_code' => $uniqueCode,
            'total_amount' => $total,
            'payment_method' => 'qris',
        ];

        if ($pendingTx) {
            $pendingTx->update($invoice);
        } else {
            Transaction::create($invoice + [
                'user_id' => $userId,
                'tryout_id' => $tryoutId,
                'order_id' => $invoiceNumber,
                'status' => 'pending',
                'expired_at' => now()->addHour(),
            ]);
        }

        $request->session()->put($quoteKey, $uniqueCode);

        return redirect()->route('payment.qris', $invoiceNumber);
    }

    // Menampilkan Halaman QRIS & Form Upload
    public function qris($invoice_number)
    {
        $transaction = Transaction::where('invoice_number', $invoice_number)
                        ->where('user_id', Auth::id())
                        ->firstOrFail();

        if ($transaction->isExpiredPending()) {
            $transaction->delete();

            return redirect()->route('checkout', $transaction->tryout_id)
                ->with('error', 'Tagihan sudah kedaluwarsa dan dihapus. Silakan buat pesanan baru.');
        }

        if ($transaction->status == 'paid' || $transaction->status == 'success' || $transaction->status == 'failed') {
            return redirect()->route('riwayat')->with('error', 'Tagihan tidak valid atau sudah selesai.');
        }

        $dynamicQrisPayload = QrisService::generateDynamicPayload((int) $transaction->total_amount);

        return view('user.payment.qris', compact('transaction', 'dynamicQrisPayload'));
    }

    // Memproses Upload Bukti Pembayaran (Auto-ACC via AI Vision jika valid, fallback ke antrean admin)
    public function uploadProof(Request $request, $invoice_number)
    {
        $request->validate([
                'payment_proof' => 'required|image|mimes:jpeg,png,jpg|max:15360', // 15MB
            ], [
                'payment_proof.max' => 'Ukuran file bukti transfer terlalu besar, maksimal adalah 15MB.',
                'payment_proof.image' => 'File harus berupa gambar.',
                'payment_proof.mimes' => 'Format gambar harus JPG, JPEG, atau PNG.',
        ]);

        $transaction = Transaction::where('invoice_number', $invoice_number)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $pendingUrl = route('payment.pending', ['invoice' => $invoice_number]);
        if ($transaction->payment_proof) {
            return redirect($pendingUrl);
        }
        abort_unless($transaction->status === 'pending', 404);

        $path = null;
        try {
            $path = $request->file('payment_proof')->store('bukti_transfer', 'public');
            if (!$path) {
                throw new \RuntimeException('Bukti pembayaran gagal disimpan.');
            }

            $saved = DB::transaction(function () use ($transaction, $path) {
                $current = Transaction::lockForUpdate()->findOrFail($transaction->id);
                if ($current->status !== 'pending' || $current->payment_proof) {
                    return false;
                }

                return $current->update(['payment_proof' => $path]);
            });
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['payment_proof' => 'Bukti belum berhasil disimpan. Silakan unggah ulang pada tagihan ini.']);
        }

        if (!$saved) {
            Storage::disk('public')->delete($path);
            return redirect($pendingUrl);
        }

        $transactionId = $transaction->id;
        dispatch(static function () use ($transactionId, $path) {
            app(self::class)->verifyStoredProof($transactionId, $path);
        })->afterResponse();

        return redirect($pendingUrl)
            ->with('success', 'Bukti pembayaran sudah diterima. Tidak perlu bayar atau unggah ulang.');
    }

    private function verifyStoredProof(int $transactionId, string $path): void
    {
        $transaction = Transaction::with(['user', 'tryout'])->find($transactionId);
        if (!$transaction || $transaction->status !== 'pending' || $transaction->payment_proof !== $path) {
            return;
        }

        try {
            $file = new UploadedFile(Storage::disk('public')->path($path), basename($path), null, null, true);
            $verification = app(PaymentProofVerifierService::class)->verify($transaction, $file);
        } catch (\Throwable $exception) {
            report($exception);
            $verification = [
                'auto_approve' => false,
                'proof_hash' => null,
                'proof_reference' => null,
                'ai_verification_status' => 'api_error',
                'ai_notes' => 'Verifikasi otomatis gagal. Bukti tersedia untuk pemeriksaan admin.',
            ];
        }

        $updated = DB::transaction(function () use ($transaction, $path, $verification) {
            $current = Transaction::lockForUpdate()->find($transaction->id);
            if (!$current || $current->status !== 'pending' || $current->payment_proof !== $path) {
                return false;
            }

            $current->fill([
                'proof_hash' => $verification['proof_hash'],
                'proof_reference' => $verification['proof_reference'],
                'ai_verification_status' => $verification['ai_verification_status'],
                'ai_notes' => $verification['ai_notes'],
            ]);

            if ($verification['auto_approve']) {
                $current->fill(['status' => 'success', 'verified_by' => 'ai', 'verified_at' => now()]);
                $current->user?->update(['is_premium' => true]);
            }

            $current->save();
            return true;
        });

        if (!$updated) {
            return;
        }

        $transaction->refresh();
        if ($verification['auto_approve'] && $transaction->user) {
            try {
                $transaction->user->notify(new PaymentSuccessNotification($transaction));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $adminEmails = ['fenthalari@gmail.com'];
        if (app()->environment('production')) {
            $adminEmails[] = 'marsasefta02@gmail.com';
        }

        try {
            Notification::route('mail', $adminEmails)
                ->notify(new AdminPaymentNotification($transaction));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function success(Request $request)
    {
        $transaction = Transaction::where('user_id', Auth::id())
                        ->whereIn('status', ['success', 'paid'])
                        ->when($request->filled('invoice'), fn ($query) => $query->where('invoice_number', $request->string('invoice')->toString()))
                        ->latest()
                        ->first();

        return view('user.payment.payment-success', compact('transaction'));
    }

    public function pending(Request $request)
    {
        Transaction::deleteExpiredPendingPaymentsForUser(auth()->id());

        $transaction = Transaction::where('user_id', auth()->id())
            ->when($request->filled('invoice'), fn ($query) => $query->where('invoice_number', $request->string('invoice')->toString()))
            ->latest()
            ->first();

        if ($transaction && in_array($transaction->status, ['success', 'paid'], true)) {
            return redirect()->route('payment.success', ['invoice' => $transaction->invoice_number]);
        }

        return view('user.payment.payment-pending', compact('transaction'));
    }

    public function history()
    {
        $userId = Auth::id();

        Transaction::deleteExpiredPendingPaymentsForUser($userId);

        $transactions = Transaction::with('tryout')
                            ->where('user_id', $userId)
                            ->orderBy('created_at', 'desc')
                            ->get();

        $totalCount = $transactions->count();
        $successCount = $transactions->filter(function ($t) {
            return in_array(strtolower(trim((string) $t->status)), ['success', 'paid'], true);
        })->count();
        $pendingCount = $transactions->filter(function ($t) {
            return strtolower(trim((string) $t->status)) === 'pending';
        })->count();

        return view('user.riwayat_transaksi.riwayat', compact(
            'transactions',
            'totalCount',
            'successCount',
            'pendingCount'
        ));
    }

    public function invoice($invoice_number)
    {
        // Cari menggunakan klon ganda agar order_id lama maupun invoice_number baru tetap bisa mencetak invoice
        $transaction = Transaction::where('user_id', Auth::id())
                        ->where(function($query) use ($invoice_number) {
                            $query->where('invoice_number', $invoice_number)
                                  ->orWhere('order_id', $invoice_number);
                        })
                        ->firstOrFail();

        if ($transaction->isExpiredPending()) {
            $transaction->delete();
            return redirect()->route('riwayat')->with('error', 'Invoice sudah kedaluwarsa dan dihapus.');
        }

        return view('user.riwayat_transaksi.invoice', compact('transaction'));
    }

    public function destroy($id)
    {
        $transaction = Transaction::where('id', $id)
                        ->where('user_id', Auth::id())
                        ->firstOrFail();

        $statusClean = strtolower(trim((string) $transaction->status));
        if ($statusClean !== 'pending' || !empty($transaction->payment_proof)) {
            return redirect()
                ->route('riwayat')
                ->with('error', 'Transaksi yang sudah dibayar atau sedang diverifikasi tidak dapat dibatalkan.');
        }

        $transaction->delete();

        return redirect()->route('riwayat')->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function checkStatus(Request $request)
    {
        // Ambil transaksi terakhir milik user yang sedang login
        $transaction = \App\Models\Transaction::where('user_id', auth()->id())
                        ->when($request->filled('invoice'), fn ($query) => $query->where('invoice_number', $request->string('invoice')->toString()))
                        ->latest()
                        ->first();

        Transaction::deleteExpiredPendingPaymentsForUser(auth()->id());

        if ($transaction) {
            return response()->json([
                'status' => $transaction->status // Mengembalikan 'pending', 'success', atau 'failed'
            ]);
        }

        return response()->json(['status' => 'not_found'], 404);
    }

    public function checkPromo(Request $request)
    {
        $request->validate([
            'code' => 'required|string'
        ]);

        // Cari promo, abaikan huruf besar/kecil (strtoupper), dan WAJIB bersatus 'aktif'
        $promo = PromoCode::where('code', strtoupper($request->code))
                        ->where('status', 'aktif') // <--- INI KUNCI PERBAIKANNYA
                        ->first();

        // Jika kode tidak ada atau statusnya bukan 'aktif'
        if (!$promo) {
            return response()->json([
                'success' => false,
                'message' => 'Kode promo tidak valid atau sudah kadaluarsa.'
            ]);
        }

        // Jika sukses
        return response()->json([
            'success' => true,
            'promo_id' => $promo->id,
            'discount_amount' => $promo->discount_amount,
            'message' => 'Kode promo berhasil diterapkan!'
        ]);
    }

    public function pilihPaket()
    {
        $user = auth()->user();
        \App\Services\ConversionFunnel::record('packages_viewed', $user->id);
        $preview = DemoController::preview(DemoController::getDemoQuestions());

        // 1. Cek status kepemilikan paket (Case-insensitive)
        $hasPaket1 = Transaction::where('user_id', $user->id)->where('tryout_id', 1)->whereRaw('LOWER(status) = ?', ['success'])->exists();
        $hasPaket3 = Transaction::where('user_id', $user->id)->where('tryout_id', 3)->whereRaw('LOWER(status) = ?', ['success'])->exists();
        $hasPaketLengkap = Transaction::where('user_id', $user->id)->where('tryout_id', 2)->whereRaw('LOWER(status) = ?', ['success'])->exists();

        // User dianggap sudah punya Paket Lengkap jika beli langsung (ID 2), hasil upgrade (ID 1 + 3), atau akun is_premium
        $isLengkap = $hasPaketLengkap || ($hasPaket1 && $hasPaket3) || ($user && $user->is_premium);

        // 2. Ambil Data Judul Paket dari Database
        // Menggunakan path lengkap \App\Models\Tryout untuk berjaga-jaga jika kamu belum menambahkan 'use App\Models\Tryout;' di atas
        $tryoutMandiri = Tryout::find(1);
        $tryoutLengkap = Tryout::find(2);
        $promo24h = $user?->newMemberPromo();

        // 3. Lempar semua variabel ke view
        return view('user.payment.pilih-paket', compact(
            'hasPaket1', 
            'isLengkap', 
            'tryoutMandiri', 
            'tryoutLengkap',
            'promo24h',
            'preview'
        ));
    }
}
