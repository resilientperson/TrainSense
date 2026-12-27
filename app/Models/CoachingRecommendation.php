<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'rec_date',
    'acute_load_7d',
    'chronic_load_28d',
    'acwr',
    'fatigue_index',
    'readiness_score',
    'zone',
    'prescription_text',
    'fuzzy_trace_json',
])]
class CoachingRecommendation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rec_date' => 'date',
            'acute_load_7d' => 'integer',
            'chronic_load_28d' => 'float',
            'acwr' => 'float',
            'fatigue_index' => 'float',
            'readiness_score' => 'float',
            'fuzzy_trace_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getZoneBadgeClassAttribute(): string
    {
        return match ($this->zone) {
            'ISTIRAHAT' => 'badge-danger',
            'EASY' => 'badge-warn',
            'NORMAL' => 'badge-safe',
            'INTENSIF' => 'badge-primary',
            default => 'badge-safe',
        };
    }

    public function getZoneLabelAttribute(): string
    {
        return match ($this->zone) {
            'ISTIRAHAT' => 'ZONA ISTIRAHAT',
            'EASY' => 'ZONA EASY',
            'NORMAL' => 'ZONA NORMAL',
            'INTENSIF' => 'ZONA INTENSIF',
            default => 'ZONA NORMAL',
        };
    }
}
