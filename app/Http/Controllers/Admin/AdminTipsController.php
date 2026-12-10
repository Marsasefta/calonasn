<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tip;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminTipsController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $query = Tip::query()->orderBy('sort_order')->orderByDesc('id');

        if ($status !== 'all' && in_array($status, Tip::STATUSES, true)) {
            $query->where('status', $status);
        }

        $tips = $query->get();

        return view('admin.tips-trik.index', compact('tips', 'status'));
    }

    public function create()
    {
        return view('admin.tips-trik.form', ['tip' => new Tip()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateTip($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        if ($data['status'] === 'published') {
            $data['published_at'] = now();
            $data['reviewer_id'] = auth()->id();
            $data['reviewed_at'] = now();
        }

        Tip::create($data);

        return redirect()->route('admin.tips.index')->with('success', 'Tips & Trik berhasil ditambahkan.');
    }

    public function edit(Tip $tip)
    {
        return view('admin.tips-trik.form', compact('tip'));
    }

    public function update(Request $request, Tip $tip)
    {
        $data = $this->validateTip($request);
        if ($data['status'] === 'published' && !$tip->published_at) {
            $data['published_at'] = now();
            $data['reviewer_id'] = auth()->id();
            $data['reviewed_at'] = now();
        }

        $tip->update($data);

        return redirect()->route('admin.tips.index')->with('success', 'Tips & Trik berhasil diperbarui.');
    }

    public function togglePublish(Tip $tip)
    {
        $nextStatus = $tip->status === 'published' ? 'draft' : 'published';
        $tip->update([
            'status' => $nextStatus,
            'published_at' => $nextStatus === 'published' ? ($tip->published_at ?? now()) : $tip->published_at,
            'reviewer_id' => $nextStatus === 'published' ? auth()->id() : $tip->reviewer_id,
            'reviewed_at' => $nextStatus === 'published' ? now() : $tip->reviewed_at,
        ]);

        return back()->with('success', 'Status publikasi diperbarui.');
    }

    public function destroy(Tip $tip)
    {
        $tip->delete();

        return back()->with('success', 'Tips & Trik dihapus.');
    }

    private function validateTip(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:' . implode(',', Tip::CATEGORIES)],
            'subcategory' => ['nullable', 'string', 'max:80'],
            'exam_type' => ['required', 'in:CPNS,PPPK,Keduanya'],
            'difficulty' => ['required', 'in:Dasar,Menengah,HOTS'],
            'content_type' => ['required', 'string', 'max:40'],
            'key_takeaway' => ['required', 'string'],
            'preview_summary' => ['required', 'string', 'max:255'],
            'formula' => ['nullable', 'string', 'max:255'],
            'example_question' => ['nullable', 'string'],
            'usual_way' => ['nullable', 'string'],
            'fast_way' => ['nullable', 'string'],
            'applicability' => ['nullable', 'string'],
            'anti_trap' => ['nullable', 'string'],
            'challenge_question' => ['required', 'string'],
            'challenge_options' => ['required', 'string'], // 1 opsi per baris
            'challenge_correct' => ['required', 'string', 'max:255'],
            'challenge_feedback' => ['nullable', 'string'],
            'estimated_duration_seconds' => ['required', 'integer', 'min:15', 'max:600'],
            'access_level' => ['required', 'in:free,premium'],
            'status' => ['required', 'in:' . implode(',', Tip::STATUSES)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $options = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $validated['challenge_options']))));

        return [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'subcategory' => $validated['subcategory'] ?? null,
            'exam_type' => $validated['exam_type'],
            'difficulty' => $validated['difficulty'],
            'content_type' => $validated['content_type'],
            'key_takeaway' => $validated['key_takeaway'],
            'preview_summary' => $validated['preview_summary'],
            'content_blocks' => array_filter([
                'formula' => $validated['formula'] ?? null,
                'example_question' => $validated['example_question'] ?? null,
                'usual_way' => $validated['usual_way'] ?? null,
                'fast_way' => $validated['fast_way'] ?? null,
            ]),
            'applicability' => $validated['applicability'] ?? null,
            'anti_trap' => $validated['anti_trap'] ?? null,
            'quick_challenge' => [
                'question' => $validated['challenge_question'],
                'options' => $options,
                'correct_option' => trim($validated['challenge_correct']),
                'feedback' => $validated['challenge_feedback'] ?? 'Benar!',
            ],
            'estimated_duration_seconds' => (int) $validated['estimated_duration_seconds'],
            'access_level' => $validated['access_level'],
            'status' => $validated['status'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 2;
        while (Tip::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
