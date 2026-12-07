<?php

namespace App\Http\Controllers;

use App\Models\ReferralClaim;
use App\Models\User;
use App\Services\ReferralProgram;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReferralController extends Controller
{
    public function follow(Request $request, string $code)
    {
        if ($request->user()) {
            return redirect()->route('referral.index');
        }

        $referrer = ReferralProgram::resolveReferrer($code);
        if (!$referrer) {
            return redirect()->route('register')->withErrors(['referral_code' => 'Link referral sudah tidak aktif.']);
        }

        $request->session()->put('referral_code', $this->ensureCode($referrer));

        return redirect()->route('register');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $eligible = ReferralProgram::canRefer($user);
        $code = $eligible ? $this->ensureCode($user) : null;
        $total = ReferralProgram::referrals($user)->count();
        $paid = ReferralProgram::paidReferrals($user)->count();
        $available = ReferralProgram::paidReferrals($user)->whereNull('referral_claim_id')->count();
        $referrals = ReferralProgram::referrals($user)
            ->select(['id', 'name', 'created_at'])
            ->withExists(['transactions as has_paid_package' => ReferralProgram::paidPackages(...)])
            ->latest('id')->paginate(10, ['*'], 'referral_page')->withQueryString();
        $claims = ReferralClaim::where('user_id', $user->id)
            ->latest('id')->paginate(10, ['*'], 'claim_page')->withQueryString();

        return view('user.referral', compact('eligible', 'code', 'total', 'paid', 'available', 'referrals', 'claims'));
    }

    private function ensureCode(User $user): string
    {
        if ($user->short_referral_code) {
            return strtoupper($user->short_referral_code);
        }

        $alphabet = 'abcdefghjklmnpqrstuvwxyz23456789';
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($user, $alphabet) {
                    $owner = User::lockForUpdate()->findOrFail($user->id);
                    if (!$owner->short_referral_code) {
                        $code = '';
                        for ($index = 0; $index < 5; $index++) {
                            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                        }

                        $owner->short_referral_code = $code;
                        $owner->save();
                    }

                    return strtoupper($owner->short_referral_code);
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 5) {
                    throw $exception;
                }
            }
        }
    }

    public function claim(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/\A(?:\+?62|0)8[0-9]{7,11}\z/'],
            'payout_method' => ['sometimes', 'required', 'string', Rule::in(array_keys(ReferralClaim::PAYOUT_METHODS))],
        ], [
            'phone.regex' => 'Masukkan nomor seluler Indonesia yang valid, misalnya 081234567890.',
            'payout_method.in' => 'Pilih metode pencairan yang tersedia.',
        ]);

        $createdClaim = DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless(ReferralProgram::canRefer($user), 403);
            $ids = ReferralProgram::paidReferrals($user)->whereNull('referral_claim_id')
                ->orderBy('id')->lockForUpdate()->pluck('id');
            $groups = intdiv($ids->count(), ReferralProgram::PURCHASES_PER_REWARD);
            if ($groups === 0) {
                throw ValidationException::withMessages(['phone' => 'Perlu lima pembeli referral yang belum diklaim.']);
            }

            $count = $groups * ReferralProgram::PURCHASES_PER_REWARD;
            $claim = ReferralClaim::create([
                'user_id' => $user->id,
                'phone' => preg_replace('/\A(?:\+?62|0)/', '0', $data['phone']),
                'payout_method' => $data['payout_method'] ?? 'pulsa',
                'referral_count' => $count,
                'amount' => $groups * ReferralProgram::REWARD_AMOUNT,
            ]);
            User::whereKey($ids->take($count)->all())->update(['referral_claim_id' => $claim->id]);

            return $claim->load('user');
        }, 3);

        try {
            \Illuminate\Support\Facades\Notification::route('mail', ['fenthalari@gmail.com', 'marsasefta02@gmail.com'])
                ->notify(new \App\Notifications\AdminReferralClaimNotification($createdClaim));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal mengirim email AdminReferralClaimNotification', [
                'claim_id' => $createdClaim->id,
                'error' => $e->getMessage(),
            ]);
        }

        \App\Services\TelegramNotifier::notifyReferralClaim($createdClaim);

        return redirect()->route('referral.index')->with('success', 'Klaim bonus diajukan. Pantau statusnya di bawah.');
    }

    public function adminIndex()
    {
        $claims = ReferralClaim::with('user')->orderByRaw("CASE WHEN status IN ('pending', 'processing') THEN 0 ELSE 1 END")
            ->latest('id')->paginate(20);

        $referrerIds = User::whereNotNull('referred_by')
            ->where('role', '!=', 'admin')
            ->distinct()
            ->pluck('referred_by');

        $referrers = User::whereIn('id', $referrerIds)
            ->get(['id', 'name', 'email', 'short_referral_code', 'referral_code'])
            ->map(function (User $referrer) {
                $referrer->total_referrals = ReferralProgram::referrals($referrer)->count();
                $referrer->paid_referrals = ReferralProgram::paidReferrals($referrer)->count();
                $referrer->unclaimed_referrals = ReferralProgram::paidReferrals($referrer)
                    ->whereNull('referral_claim_id')
                    ->count();
                $referrer->referred_friends = ReferralProgram::referrals($referrer)
                    ->with(['transactions' => function ($q) {
                        $q->whereRaw("LOWER(status) = 'success'")->with('tryout:id,title');
                    }])
                    ->withExists(['transactions as has_paid' => ReferralProgram::paidPackages(...)])
                    ->latest('id')
                    ->get(['id', 'name', 'email', 'created_at'])
                    ->map(fn (User $friend) => [
                        'name' => $friend->name,
                        'email' => $friend->email,
                        'joined_at' => $friend->created_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                        'has_paid' => (bool) $friend->has_paid,
                        'package' => $friend->transactions->pluck('tryout.title')->filter()->unique()->implode(', ') ?: '-',
                    ])
                    ->values();
                return $referrer;
            })
            ->sortByDesc('paid_referrals')
            ->sortByDesc('total_referrals')
            ->values();

        return view('admin.referral_claims', compact('claims', 'referrers'));
    }

    public function update(Request $request, ReferralClaim $claim)
    {
        $status = $request->validate(['status' => ['required', 'in:processing,sent,cancelled']])['status'];

        DB::transaction(function () use ($claim, $status) {
            $owner = $claim->user_id ? User::lockForUpdate()->find($claim->user_id) : null;
            $claim = ReferralClaim::lockForUpdate()->findOrFail($claim->id);
            if (!in_array($status, ReferralClaim::TRANSITIONS[$claim->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Status klaim sudah berubah. Muat ulang halaman.']);
            }
            if ($status === 'processing' && (
                !$owner || !ReferralProgram::canRefer($owner) ||
                ReferralProgram::paidReferrals($owner)->where('referral_claim_id', $claim->id)->count() !== $claim->referral_count
            )) {
                throw ValidationException::withMessages(['status' => 'Pembayaran paket untuk klaim ini sudah tidak memenuhi syarat.']);
            }
            if ($status === 'cancelled') {
                User::where('referral_claim_id', $claim->id)->update(['referral_claim_id' => null]);
            }
            $claim->update(['status' => $status]);
        }, 3);

        return back()->with('success', 'Status klaim diperbarui.');
    }
}
