<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $rec_date
 * @property int $acute_load_7d
 * @property float $chronic_load_28d
 * @property float $acwr
 * @property float $fatigue_index
 * @property float $readiness_score
 * @property string $zone
 * @property string $prescription_text
 * @property array<string, mixed>|null $fuzzy_trace_json
 * @property-read string $zone_badge_class
 * @property-read string $zone_label
 */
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
