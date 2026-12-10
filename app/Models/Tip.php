<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tip extends Model
{
    use HasFactory;

    public const CATEGORIES = ['TWK', 'TIU', 'TKP', 'Strategi CAT'];
    public const STATUSES = ['draft', 'in_review', 'published', 'archived'];

    protected $fillable = [
        'slug',
        'title',
        'exam_type',
        'category',
        'subcategory',
        'tags',
        'difficulty',
        'content_type',
        'key_takeaway',
        'preview_summary',
        'content_blocks',
        'applicability',
        'anti_trap',
        'quick_challenge',
        'estimated_duration_seconds',
        'access_level',
        'status',
        'exam_year',
        'regulation_reference',
        'sort_order',
        'reviewer_id',
        'reviewed_at',
        'published_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'content_blocks' => 'array',
        'quick_challenge' => 'array',
        'reviewed_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function isFree(): bool
    {
        return $this->access_level === 'free';
    }

    /**
     * DTO aman untuk preview/locked state: tidak pernah membocorkan isi penuh atau kunci jawaban.
     */
    public function toTeaserDto(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'exam_type' => $this->exam_type,
            'category' => $this->category,
            'subcategory' => $this->subcategory,
            'difficulty' => $this->difficulty,
            'content_type' => $this->content_type,
            'preview_summary' => $this->preview_summary,
            'estimated_duration_seconds' => $this->estimated_duration_seconds,
            'access_level' => $this->access_level,
        ];
    }

    public function progressForUser(?int $userId)
    {
        if (!$userId) {
            return null;
        }

        return $this->hasOne(UserTipProgress::class)->where('user_id', $userId)->first();
    }
}
