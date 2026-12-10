<?php

namespace App\Http\Controllers;

use App\Models\Tip;
use App\Models\TipAttempt;
use App\Models\UserTipProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TipsTrikController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $hasPremium = $user->hasPremiumTipsAccess();

        $category = $request->query('category', 'Semua');
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'urut');

        $query = Tip::published();

        if ($category !== 'Semua' && in_array($category, Tip::CATEGORIES, true)) {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('preview_summary', 'like', "%{$search}%")
                  ->orWhere('subcategory', 'like', "%{$search}%");
            });
        }

        if ($sort === 'terbaru') {
            $query->orderByDesc('published_at')->orderByDesc('id');
        } else {
            $query->orderBy('sort_order')->orderBy('id');
        }

        $tips = $query->get();

        $totalPublished = Tip::published()->count();
        $progressMap = UserTipProgress::where('user_id', $user->id)
            ->pluck('status', 'tip_id');

        $masteredCount = $progressMap->filter(fn ($s) => $s === 'dikuasai')->count();

        // Rekomendasi nyata: trik gratis/premium pertama yang belum dikuasai
        $recommendedTip = Tip::published()
            ->when(!$hasPremium, fn ($q) => $q->where('access_level', 'free'))
            ->whereNotIn('id', $progressMap->filter(fn ($s) => $s === 'dikuasai')->keys())
            ->orderBy('sort_order')
            ->first() ?? Tip::published()->orderBy('sort_order')->first();

        $this->logEvent('tips_catalog_view', $user->id, null, [
            'category' => $category,
            'has_premium' => $hasPremium,
        ]);

        return view('user.tips-trik.index', [
            'tips' => $tips,
            'hasPremium' => $hasPremium,
            'category' => $category,
            'search' => $search,
            'sort' => $sort,
            'categories' => Tip::CATEGORIES,
            'totalPublished' => $totalPublished,
            'masteredCount' => $masteredCount,
            'progressMap' => $progressMap,
            'recommendedTip' => $recommendedTip,
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $user = $request->user();
        $tip = Tip::published()->where('slug', $slug)->firstOrFail();

        $hasPremium = $user->hasPremiumTipsAccess();
        $canAccess = $tip->isFree() || $hasPremium;

        $orderedIds = Tip::published()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $currentIndex = array_search($tip->id, $orderedIds, true);
        $prevTip = ($currentIndex !== false && $currentIndex > 0)
            ? Tip::find($orderedIds[$currentIndex - 1])
            : null;
        $nextTip = ($currentIndex !== false && $currentIndex < count($orderedIds) - 1)
            ? Tip::find($orderedIds[$currentIndex + 1])
            : null;

        if (!$canAccess) {
            $this->logEvent('tip_locked_view', $user->id, $tip->id);

            return view('user.tips-trik.show', [
                'isLocked' => true,
                'teaser' => $tip->toTeaserDto(),
                'tip' => null,
                'progress' => null,
                'prevTip' => $prevTip?->toTeaserDto(),
                'nextTip' => $nextTip?->toTeaserDto(),
                'hasPremium' => $hasPremium,
            ]);
        }

        // Catat progres sedang dipelajari
        $progress = UserTipProgress::firstOrCreate(
            ['user_id' => $user->id, 'tip_id' => $tip->id],
            [
                'status' => 'sedang_dipelajari',
                'first_viewed_at' => now(),
                'last_activity_at' => now(),
            ]
        );
        if (!$progress->wasRecentlyCreated) {
            $progress->update(['last_activity_at' => now()]);
        }

        $this->logEvent($tip->isFree() ? 'tip_preview_view' : 'tip_detail_view', $user->id, $tip->id);

        // Jangan kirim kunci jawaban ke view sebelum user submit
        $challengePublic = null;
        if (!empty($tip->quick_challenge)) {
            $challengePublic = [
                'question' => $tip->quick_challenge['question'] ?? '',
                'options' => $tip->quick_challenge['options'] ?? [],
            ];
        }

        return view('user.tips-trik.show', [
            'isLocked' => false,
            'teaser' => $tip->toTeaserDto(),
            'tip' => $tip,
            'challengePublic' => $challengePublic,
            'progress' => $progress,
            'prevTip' => $prevTip?->toTeaserDto(),
            'nextTip' => $nextTip?->toTeaserDto(),
            'hasPremium' => $hasPremium,
        ]);
    }

    public function submitChallenge(Request $request, string $slug)
    {
        $user = $request->user();
        $tip = Tip::published()->where('slug', $slug)->firstOrFail();

        if (!$tip->isFree() && !$user->hasPremiumTipsAccess()) {
            return response()->json(['message' => 'Akses Premium diperlukan.'], 403);
        }

        $validated = $request->validate([
            'selected_option' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $challenge = $tip->quick_challenge ?? [];
        $correctOption = (string) ($challenge['correct_option'] ?? '');
        $isCorrect = $correctOption !== '' && trim($validated['selected_option']) === trim($correctOption);

        $idempotencyKey = $validated['idempotency_key'] ?? null;
        if ($idempotencyKey) {
            $existing = TipAttempt::where('idempotency_key', $idempotencyKey)
                ->where('user_id', $user->id)
                ->first();
            if ($existing) {
                return response()->json([
                    'is_correct' => $existing->is_correct,
                    'feedback' => $challenge['feedback'] ?? ($existing->is_correct ? 'Jawaban benar!' : 'Belum tepat, coba lagi.'),
                    'status' => $existing->is_correct ? 'dikuasai' : 'selesai',
                ]);
            }
        }

        TipAttempt::create([
            'user_id' => $user->id,
            'tip_id' => $tip->id,
            'selected_option' => $validated['selected_option'],
            'is_correct' => $isCorrect,
            'idempotency_key' => $idempotencyKey,
            'submitted_at' => now(),
        ]);

        $newStatus = $isCorrect ? 'dikuasai' : 'selesai';
        $progress = UserTipProgress::firstOrNew([
            'user_id' => $user->id,
            'tip_id' => $tip->id,
        ]);

        if ($progress->status !== 'dikuasai') {
            $progress->status = $newStatus;
        }
        $progress->first_viewed_at ??= now();
        $progress->completed_at ??= now();
        if ($isCorrect) {
            $progress->mastered_at ??= now();
        }
        $progress->last_activity_at = now();
        $progress->save();

        $this->logEvent('tip_challenge_submitted', $user->id, $tip->id, ['is_correct' => $isCorrect]);

        return response()->json([
            'is_correct' => $isCorrect,
            'feedback' => $isCorrect
                ? ($challenge['feedback'] ?? 'Benar! Konsep trik ini sudah kamu kuasai.')
                : 'Belum tepat. Perhatikan kembali inti trik dan bagian anti-jebakan, lalu coba lagi.',
            'status' => $progress->status,
        ]);
    }

    private function logEvent(string $eventName, ?int $userId, ?int $tipId = null, array $meta = []): void
    {
        try {
            DB::table('tip_analytics_events')->insert([
                'user_id' => $userId,
                'tip_id' => $tipId,
                'event_name' => $eventName,
                'meta' => empty($meta) ? null : json_encode($meta),
                'occurred_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Jangan gagalkan flow utama jika analytics gagal
        }
    }
}
