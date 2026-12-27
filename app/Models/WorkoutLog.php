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
 * @property Carbon $workout_date
 * @property string $sport_type
 * @property int $duration_min
 * @property int $rpe
 * @property int $sleep_quality
 * @property int $session_load
 * @property string|null $notes
 */
#[Fillable([
    'user_id',
    'workout_date',
    'sport_type',
    'duration_min',
    'rpe',
    'sleep_quality',
    'session_load',
    'notes',
])]
class WorkoutLog extends Model
{
    use HasFactory;

    public const SPORT_TYPES = ['Lari', 'Gym', 'Sepeda', 'Renang', 'Futsal', 'Lainnya'];

    protected function casts(): array
    {
        return [
            'workout_date' => 'date',
            'duration_min' => 'integer',
            'rpe' => 'integer',
            'sleep_quality' => 'integer',
            'session_load' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WorkoutLog $log): void {
            $log->session_load = (int) $log->duration_min * (int) $log->rpe;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
