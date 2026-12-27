<?php

namespace App\Models;

use App\Notifications\ResetPasswordIdNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $level
 * @property Carbon|null $dob
 * @property string $sex
 * @property float|null $weight_kg
 * @property float|null $height_cm
 * @property int|null $rhr
 * @property array<int, string>|null $sports_json
 * @property int $weekly_target
 * @property int|null $weekly_load_target
 * @property int|null $fuzzy_max_load
 * @property string|null $goal
 * @property array<string, mixed>|null $preferences_json
 * @property bool $onboarding_completed
 * @property-read string $initials
 * @property-read int|null $age
 * @property-read float|null $bmi
 * @property-read array<string, mixed> $preferences
 */
#[Fillable([
    'name',
    'email',
    'password',
    'level',
    'dob',
    'sex',
    'weight_kg',
    'height_cm',
    'rhr',
    'sports_json',
    'weekly_target',
    'weekly_load_target',
    'fuzzy_max_load',
    'goal',
    'preferences_json',
    'onboarding_completed',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEFAULT_PREFERENCES = [
        'sleep_factor' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'dob' => 'date',
            'weight_kg' => 'float',
            'height_cm' => 'float',
            'rhr' => 'integer',
            'sports_json' => 'array',
            'weekly_target' => 'integer',
            'weekly_load_target' => 'integer',
            'fuzzy_max_load' => 'integer',
            'preferences_json' => 'array',
            'onboarding_completed' => 'boolean',
        ];
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function coachingRecommendations(): HasMany
    {
        return $this->hasMany(CoachingRecommendation::class);
    }

    public function latestRecommendation(): HasOne
    {
        return $this->hasOne(CoachingRecommendation::class)->latestOfMany('rec_date');
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name ?? '')) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $initials !== '' ? $initials : '?';
    }

    public function getAgeAttribute(): ?int
    {
        return $this->dob?->age;
    }

    public function getBmiAttribute(): ?float
    {
        if (! $this->weight_kg || ! $this->height_cm || $this->height_cm <= 0) {
            return null;
        }

        $heightM = $this->height_cm / 100;

        return round($this->weight_kg / ($heightM * $heightM), 1);
    }

    public function getPreferencesAttribute(): array
    {
        return array_merge(self::DEFAULT_PREFERENCES, $this->preferences_json ?? []);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordIdNotification($token));
    }
}
