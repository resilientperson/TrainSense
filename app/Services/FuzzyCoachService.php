<?php

namespace App\Services;

use App\Models\CoachingRecommendation;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FuzzyCoachService
{
    public const LEVEL_RANGES = [
        'Pemula' => [600, 1200],
        'Menengah' => [1200, 1800],
        'Lanjut' => [1800, 2600],
    ];

    public const MIN_DATA_DAYS_FOR_ACWR = 21;
    public const NEUTRAL_ACWR = 1.0;

    /**
     * 27 aturan IF-THEN: RULES[beban][acwr][kelelahan]
     * Indeks: 0 = Rendah, 1 = Menengah/Aman/Sedang, 2 = Tinggi
     * Output: R = Rendah, S = Sedang, T = Tinggi
     */
    public const RULES = [
        ['TTS', 'TSS', 'SSR'],
        ['TSR', 'TSR', 'SRR'],
        ['SSR', 'SRR', 'RRR'],
    ];

    public const LOAD_NAMES = ['Rendah', 'Menengah', 'Tinggi'];
    public const ACWR_NAMES = ['Rendah', 'Aman', 'Tinggi'];
    public const FATIGUE_NAMES = ['Rendah', 'Sedang', 'Tinggi'];

    public const OUTPUT_META = [
        'R' => ['name' => 'Rendah', 'badge' => 'danger'],
        'S' => ['name' => 'Sedang', 'badge' => 'warn'],
        'T' => ['name' => 'Tinggi', 'badge' => 'safe'],
    ];

    private const ZONE_RANK = [
        'ISTIRAHAT' => 0,
        'EASY' => 1,
        'NORMAL' => 2,
        'INTENSIF' => 3,
    ];

    /**
     * Rentang normal beban mingguan [lo, hi] berdasarkan level kebugaran user.
     *
     * @return array{0: int, 1: int}
     */
    public function getLevelRange(string $level): array
    {
        return self::LEVEL_RANGES[$level] ?? self::LEVEL_RANGES['Menengah'];
    }

    /**
     * Hitung rentang beban adaptif (setelah umur data >= 28 hari).
     * Jika chronic di luar rentang level, geser rentang mengikuti chronic maksimal 20% dari batas level,
     * dengan lebar rentang tetap. Jika di dalam rentang, tidak diubah.
     *
     * @return array{lo: int, hi: int, adapted: bool, weekly_load_target: int, fuzzy_max_load: int}
     */
    public function computeAdaptiveRange(string $level, float $chronicLoad28d, int $dataAgeDays): array
    {
        [$baseLo, $baseHi] = $this->getLevelRange($level);
        $width = $baseHi - $baseLo;

        $lo = $baseLo;
        $hi = $baseHi;
        $adapted = false;

        if ($dataAgeDays >= 28 && $chronicLoad28d > 0) {
            if ($chronicLoad28d > $baseHi) {
                $hi = (int) round(min($chronicLoad28d, $baseHi * 1.20));
                $lo = $hi - $width;
                $adapted = true;
            } elseif ($chronicLoad28d < $baseLo) {
                $lo = (int) round(max($chronicLoad28d, $baseLo * 0.80));
                $hi = $lo + $width;
                $adapted = true;
            }
        }

        return [
            'lo' => $lo,
            'hi' => $hi,
            'adapted' => $adapted,
            'weekly_load_target' => (int) round(($lo + $hi) / 2),
            'fuzzy_max_load' => $hi,
        ];
    }

    /**
     * Ambil rentang beban aktif user (memakai fuzzy_max_load jika sudah disesuaikan).
     *
     * @return array{0: int, 1: int}
     */
    public function getEffectiveRangeForUser(User $user): array
    {
        [$baseLo, $baseHi] = $this->getLevelRange($user->level ?? 'Menengah');
        $width = $baseHi - $baseLo;

        if ($user->fuzzy_max_load && $user->fuzzy_max_load > $width) {
            return [$user->fuzzy_max_load - $width, (int) $user->fuzzy_max_load];
        }

        return [$baseLo, $baseHi];
    }

    /**
     * Ambil rekomendasi terbaru milik user untuk hari ini (Asia/Jakarta).
     * Otomatis hitung ulang jika belum ada atau rec_date bukan hari ini.
     */
    public function getCurrentRecommendation(User $user, ?Carbon $refDate = null): CoachingRecommendation
    {
        $today = ($refDate ? $refDate->copy() : Carbon::today('Asia/Jakarta'))->startOfDay();
        $rec = $user->latestRecommendation;

        if (! $rec || $rec->rec_date->toDateString() !== $today->toDateString()) {
            return $this->recalculateForUser($user, $today);
        }

        return $rec;
    }

    /**
     * Evaluasi murni Fuzzy Logic Metode Tsukamoto (Pure PHP, tanpa ketergantungan DB).
     */
    public function evaluate(
        float $acuteLoad7d,
        float $acwr,
        float $fatigueIndex,
        string $level = 'Menengah',
        array $safetyFlags = [],
        ?string $lastSport = null,
        ?array $customRange = null,
        array $context = [],
    ): array {
        [$lo, $hi] = $customRange ?? $this->getLevelRange($level);

        $acwrReady = (bool) ($safetyFlags['acwr_ready'] ?? true);
        $dataAgeDays = isset($safetyFlags['data_age_days']) ? (int) $safetyFlags['data_age_days'] : self::MIN_DATA_DAYS_FOR_ACWR;
        $noData = (bool) ($safetyFlags['no_data'] ?? false);
        $longBreak = (bool) ($safetyFlags['long_break'] ?? false);
        $daysSinceLast = isset($safetyFlags['days_since_last']) ? (int) $safetyFlags['days_since_last'] : null;

        $effectiveAcwr = $acwrReady ? $acwr : self::NEUTRAL_ACWR;
        $evalAcwr = max(0.4, min(2.0, $effectiveAcwr));
        $evalFatigue = max(0.0, min(10.0, $fatigueIndex));
        $evalLoad = max(0.0, $acuteLoad7d);

        // Langkah 1: Fuzzifikasi
        $muLoad = [
            $this->down($evalLoad, $lo - 400, $lo + 200),
            $this->trap($evalLoad, $lo - 300, $lo, $hi, $hi + 300),
            $this->up($evalLoad, $hi, $hi + 600),
        ];

        $muAcwr = [
            $this->down($evalAcwr, 0.6, 0.9),
            $this->trap($evalAcwr, 0.7, 0.8, 1.2, 1.4),
            $this->up($evalAcwr, 1.2, 1.5),
        ];

        $muFatigue = [
            $this->down($evalFatigue, 3.0, 5.0),
            $this->tri($evalFatigue, 3.0, 5.5, 8.0),
            $this->up($evalFatigue, 6.0, 9.0),
        ];

        // Langkah 2: Inferensi (27 aturan IF-THEN dengan operator MIN)
        $allRules = [];
        $activeRules = [];
        $ruleId = 0;

        for ($i = 0; $i < 3; $i++) {
            for ($j = 0; $j < 3; $j++) {
                for ($k = 0; $k < 3; $k++) {
                    $ruleId++;
                    $out = self::RULES[$i][$j][$k];
                    $alpha = min($muLoad[$i], $muAcwr[$j], $muFatigue[$k]);
                    $z = $alpha > 0 ? $this->inverseOutput($out, $alpha) : null;

                    $rule = [
                        'id' => $ruleId,
                        'code' => 'R' . $ruleId,
                        'i' => $i,
                        'j' => $j,
                        'k' => $k,
                        'load_set' => self::LOAD_NAMES[$i],
                        'acwr_set' => self::ACWR_NAMES[$j],
                        'fatigue_set' => self::FATIGUE_NAMES[$k],
                        'output' => $out,
                        'output_name' => self::OUTPUT_META[$out]['name'],
                        'alpha' => round($alpha, 6),
                        'z' => $z !== null ? round($z, 4) : null,
                        'alpha_z' => $z !== null ? round($alpha * $z, 6) : null,
                    ];

                    $allRules[] = $rule;
                    if ($alpha > 0) {
                        $activeRules[] = $rule;
                    }
                }
            }
        }

        // Langkah 3: Defuzzifikasi (Weighted Average)
        $numerator = 0.0;
        $denominator = 0.0;
        foreach ($activeRules as $rule) {
            $numerator += $rule['alpha'] * $rule['z'];
            $denominator += $rule['alpha'];
        }

        $rawScore = $denominator > 0 ? ($numerator / $denominator) : 0.0;
        $readinessScore = round($rawScore, 1);

        // Mapping zona awal dari skor z*
        $originalZone = $this->zoneFromScore($readinessScore);
        $zone = $originalZone;

        // Aturan pengaman (Safety Guardrails) — hanya boleh MENURUNKAN zona, tidak pernah menaikkan
        $acwrDanger = $acwrReady && $acwr > 1.50;
        $overLevelLimit = ! $acwrReady && $acuteLoad7d > $hi;
        $poorSleepStreak = (bool) ($safetyFlags['poor_sleep_streak'] ?? false);
        $heavyStreak = (bool) ($safetyFlags['heavy_rpe_streak'] ?? false);

        $overrideReasons = [];
        if ($noData) {
            $readinessScore = 0.0;
            $zone = 'EASY';
            $overrideReasons[] = 'Belum ada riwayat sesi latihan untuk menilai kesiapan tubuh.';
        } else {
            if ($acwrDanger) {
                $zone = $this->lowerZone($zone, 'ISTIRAHAT');
                $overrideReasons[] = 'Rasio beban melebihi batas bahaya (> 1.50), sehingga zona diturunkan ke Istirahat.';
            }
            if ($longBreak) {
                $zone = $this->lowerZone($zone, 'EASY');
                $daysLabel = $daysSinceLast !== null ? "{$daysSinceLast} hari" : 'lebih dari 14 hari';
                $overrideReasons[] = "Sudah jeda latihan selama {$daysLabel}; mulai kembali secara bertahap dengan sesi ringan.";
            }
            if ($overLevelLimit) {
                $zone = $this->lowerZone($zone, 'EASY');
                $fmtMax = number_format($hi, 0, ',', '.');
                $overrideReasons[] = "Beban 7 hari melebihi batas atas level ({$fmtMax} poin) saat riwayat masih di bawah 21 hari, zona dibatasi paling tinggi Easy.";
            }
            if ($poorSleepStreak) {
                $zone = $this->lowerZone($zone, 'EASY');
                $overrideReasons[] = 'Kualitas tidur kurang baik (≤ 4) selama 2 hari kalender berturut-turut, zona dibatasi paling tinggi Easy.';
            }
            if ($heavyStreak) {
                $zone = $this->lowerZone($zone, 'EASY');
                $overrideReasons[] = 'Latihan berat (intensitas ≥ 8) selama 3 hari kalender berturut-turut, zona dibatasi paling tinggi Easy.';
            }
        }

        $overrideApplied = ! $noData && $originalZone !== $zone;
        $overrideReason = $overrideApplied ? implode(' ', $overrideReasons) : null;

        if (! $acwrReady) {
            $acwrStatus = $overLevelLimit ? 'warn' : 'info';
            $acwrLabel = $overLevelLimit ? 'Melebihi batas level' : 'Data belum cukup';
        } else {
            $acwrStatus = $acwr > 1.50 ? 'danger' : ($acwr > 1.30 ? 'warn' : 'safe');
            $acwrLabel = $acwr > 1.50 ? 'Bahaya (>1.50)' : ($acwr > 1.30 ? 'Waspada (1.31–1.50)' : 'Aman');
        }

        $prescription = $noData
            ? 'Belum cukup data untuk menghitung kesiapan tubuh. Mulailah dengan sesi latihan ringan hingga sedang dan catat hasilnya di sini.'
            : $this->buildPrescription(
                $zone,
                (int) round($acuteLoad7d),
                $acwr,
                $acwrReady,
                $acwrDanger,
                $overLevelLimit,
                $hi,
                $poorSleepStreak,
                $heavyStreak,
                $lastSport,
                $context['goal'] ?? null,
                isset($context['weekly_target']) ? (int) $context['weekly_target'] : null,
                isset($context['sessions_7d']) ? (int) $context['sessions_7d'] : null,
                $longBreak,
                $daysSinceLast
            );

        usort($activeRules, fn (array $a, array $b) => $b['alpha'] <=> $a['alpha']);

        return [
            'inputs' => [
                'acute_load_7d' => (int) round($acuteLoad7d),
                'acwr' => round($effectiveAcwr, 2),
                'acwr_ready' => $acwrReady,
                'data_age_days' => $dataAgeDays,
                'no_data' => $noData,
                'days_since_last' => $daysSinceLast,
                'fatigue_index' => round($fatigueIndex, 1),
                'level' => $level,
                'level_range' => [$lo, $hi],
            ],
            'mu' => [
                'load' => array_map(fn ($v) => round($v, 4), $muLoad),
                'acwr' => array_map(fn ($v) => round($v, 4), $muAcwr),
                'fatigue' => array_map(fn ($v) => round($v, 4), $muFatigue),
            ],
            'all_rules' => $allRules,
            'active_rules' => $activeRules,
            'active_count' => count($activeRules),
            'numerator' => round($numerator, 4),
            'denominator' => round($denominator, 4),
            'readiness_score' => $readinessScore,
            'zone' => $zone,
            'zone_label' => $noData ? 'BELUM CUKUP DATA' : $this->zoneLabel($zone),
            'zone_badge' => $noData ? 'badge-primary' : $this->zoneBadge($zone),
            'original_zone' => $originalZone,
            'original_zone_label' => $this->zoneLabel($originalZone),
            'safety_flags' => [
                'no_data' => $noData,
                'long_break' => $longBreak,
                'acwr_ready' => $acwrReady,
                'acwr_status' => $acwrStatus,
                'acwr_label' => $acwrLabel,
                'over_level_limit' => $overLevelLimit,
                'poor_sleep_streak' => $poorSleepStreak,
                'heavy_rpe_streak' => $heavyStreak,
                'override_applied' => $overrideApplied,
                'override_reason' => $overrideReason,
            ],
            'prescription_text' => $prescription,
        ];
    }

    /**
     * Hitung ulang metrik & rekomendasi Fuzzy dari seluruh workout_logs milik user,
     * lalu simpan snapshot terbaru ke tabel coaching_recommendations.
     */
    public function recalculateForUser(User $user, ?Carbon $refDate = null): CoachingRecommendation
    {
        $date = ($refDate ? $refDate->copy() : Carbon::today('Asia/Jakarta'))->startOfDay();
        $computed = $this->computeMetricsFromLogs($user, $date);

        // Simpan penyesuaian rentang otomatis ke profil user
        $user->updateQuietly([
            'weekly_load_target' => $computed['range']['weekly_load_target'],
            'fuzzy_max_load' => $computed['range']['fuzzy_max_load'],
        ]);

        $now = now();
        $dateStr = $date->toDateString();

        CoachingRecommendation::upsert(
            [[
                'user_id' => $user->id,
                'rec_date' => $dateStr,
                'acute_load_7d' => $computed['acute_load_7d'],
                'chronic_load_28d' => $computed['chronic_load_28d'],
                'acwr' => $computed['acwr'],
                'fatigue_index' => $computed['fatigue_index'],
                'readiness_score' => $computed['result']['readiness_score'],
                'zone' => $computed['result']['zone'],
                'prescription_text' => $computed['result']['prescription_text'],
                'fuzzy_trace_json' => json_encode($computed['result'], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['user_id', 'rec_date'],
            [
                'acute_load_7d',
                'chronic_load_28d',
                'acwr',
                'fatigue_index',
                'readiness_score',
                'zone',
                'prescription_text',
                'fuzzy_trace_json',
                'updated_at',
            ]
        );

        return CoachingRecommendation::query()
            ->where('user_id', $user->id)
            ->whereDate('rec_date', $dateStr)
            ->firstOrFail();
    }

    /**
     * Pratinjau dampak sesi baru (tanpa menyimpan ke database),
     * memakai 100% logika agregasi dan fuzzy yang sama dengan recalculateForUser().
     */
    public function previewWorkoutForUser(
        User $user,
        array $candidate,
        ?Carbon $refDate = null,
        ?int $excludeWorkoutId = null,
    ): array {
        $date = ($refDate ? $refDate->copy() : Carbon::today('Asia/Jakarta'))->startOfDay();
        $before = $this->computeMetricsFromLogs($user, $date);

        $virtualLog = new WorkoutLog([
            'user_id' => $user->id,
            'workout_date' => $candidate['workout_date'],
            'sport_type' => $candidate['sport_type'],
            'duration_min' => (int) $candidate['duration_min'],
            'rpe' => (int) $candidate['rpe'],
            'sleep_quality' => (int) $candidate['sleep_quality'],
            'session_load' => (int) $candidate['duration_min'] * (int) $candidate['rpe'],
        ]);
        $virtualLog->id = $excludeWorkoutId ?? PHP_INT_MAX;

        $after = $this->computeMetricsFromLogs($user, $date, $virtualLog, $excludeWorkoutId);

        return [
            'session_load' => (int) $virtualLog->session_load,
            'acute_load_7d' => $after['acute_load_7d'],
            'delta_7d' => $after['acute_load_7d'] - $before['acute_load_7d'],
            'chronic_load_28d' => $after['chronic_load_28d'],
            'acwr' => $after['acwr'],
            'acwr_ready' => $after['acwr_ready'],
            'data_age_days' => $after['data_age_days'],
            'fatigue_index' => $after['fatigue_index'],
            'readiness_score' => $after['result']['readiness_score'],
            'zone' => $after['result']['zone'],
            'zone_label' => $after['result']['zone_label'],
            'zone_badge' => $after['result']['zone_badge'],
            'safety_flags' => $after['result']['safety_flags'],
            'prescription_text' => $after['result']['prescription_text'],
        ];
    }

    /**
     * Agregasi metrik dari workout_logs (opsional menyertakan 1 sesi virtual untuk pratinjau).
     */
    private function computeMetricsFromLogs(
        User $user,
        Carbon $date,
        ?WorkoutLog $extraLog = null,
        ?int $excludeWorkoutId = null,
    ): array {
        $start7d = $date->copy()->subDays(6);
        $start28d = $date->copy()->subDays(27);

        // Cari tanggal sesi pertama milik user (<= $date) untuk umur data
        $earliestQuery = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('workout_date', '<=', $date->toDateString());
        if ($excludeWorkoutId !== null) {
            $earliestQuery->where('id', '!=', $excludeWorkoutId);
        }
        $earliestDateStr = $earliestQuery->min('workout_date');

        $earliestDate = $earliestDateStr ? Carbon::parse($earliestDateStr, 'Asia/Jakarta')->startOfDay() : null;
        if ($extraLog && $extraLog->workout_date->lessThanOrEqualTo($date)) {
            $extraDate = $extraLog->workout_date->copy()->startOfDay();
            if (! $earliestDate || $extraDate->lessThan($earliestDate)) {
                $earliestDate = $extraDate;
            }
        }

        // Cari tanggal sesi terakhir milik user (<= $date) untuk deteksi tanpa data & libur panjang
        $latestAnyQuery = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('workout_date', '<=', $date->toDateString());
        if ($excludeWorkoutId !== null) {
            $latestAnyQuery->where('id', '!=', $excludeWorkoutId);
        }
        $latestAnyDateStr = $latestAnyQuery->max('workout_date');
        $latestAnyDate = $latestAnyDateStr ? Carbon::parse($latestAnyDateStr, 'Asia/Jakarta')->startOfDay() : null;
        if ($extraLog && $extraLog->workout_date->lessThanOrEqualTo($date)) {
            $extraDate = $extraLog->workout_date->copy()->startOfDay();
            if (! $latestAnyDate || $extraDate->greaterThan($latestAnyDate)) {
                $latestAnyDate = $extraDate;
            }
        }

        $noData = $latestAnyDate === null;
        $daysSinceLast = $latestAnyDate ? (int) $latestAnyDate->diffInDays($date) : null;
        $longBreak = ! $noData && $daysSinceLast >= 14;

        $dataAgeDays = $earliestDate ? ((int) $earliestDate->diffInDays($date) + 1) : 0;
        $acwrReady = $dataAgeDays >= self::MIN_DATA_DAYS_FOR_ACWR;

        /** @var Collection<int, WorkoutLog> $logs28d */
        $logsQuery = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('workout_date', '>=', $start28d->toDateString())
            ->whereDate('workout_date', '<=', $date->toDateString());
        if ($excludeWorkoutId !== null) {
            $logsQuery->where('id', '!=', $excludeWorkoutId);
        }
        $logs28d = $logsQuery
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->get();

        if (
            $extraLog
            && $extraLog->workout_date->greaterThanOrEqualTo($start28d)
            && $extraLog->workout_date->lessThanOrEqualTo($date)
        ) {
            $logs28d = $logs28d->push($extraLog)->sort(function (WorkoutLog $a, WorkoutLog $b): int {
                $cmp = $b->workout_date->toDateString() <=> $a->workout_date->toDateString();

                return $cmp !== 0 ? $cmp : ($b->id <=> $a->id);
            })->values();
        }

        $logs7d = $logs28d->filter(
            fn (WorkoutLog $log) => $log->workout_date->greaterThanOrEqualTo($start7d)
        )->values();

        $acuteLoad7d = (int) $logs7d->sum('session_load');
        $totalLoad28d = (int) $logs28d->sum('session_load');

        if ($acwrReady) {
            $weeks = min($dataAgeDays, 28) / 7;
            $chronicLoad28d = $totalLoad28d > 0 ? round($totalLoad28d / $weeks, 2) : 0.0;
            $acwr = $chronicLoad28d > 0 ? round($acuteLoad7d / $chronicLoad28d, 2) : self::NEUTRAL_ACWR;
        } else {
            $chronicLoad28d = 0.0;
            $acwr = self::NEUTRAL_ACWR;
        }

        // Hitung Indeks Kelelahan: rata-rata RPE berbobot durasi pada hari latihan terakhir
        // + peluruhan istirahat (-1.0 per hari jeda, minimal 2.0)
        /** @var WorkoutLog|null $latestLog */
        $latestLog = $logs7d->first();
        $prefs = $user->preferences;
        $useSleepFactor = (bool) ($prefs['sleep_factor'] ?? true);

        if (! $latestLog) {
            $fatigueIndex = 2.0;
        } else {
            $latestDayStr = $latestLog->workout_date->toDateString();
            $latestDayLogs = $logs7d->filter(
                fn (WorkoutLog $l) => $l->workout_date->toDateString() === $latestDayStr
            );

            $totalDur = max(1, (int) $latestDayLogs->sum('duration_min'));
            $weightedRpe = $latestDayLogs->sum(
                fn (WorkoutLog $l) => $l->duration_min * $l->rpe
            ) / $totalDur;
            $dailySleep = (float) $latestDayLogs->min('sleep_quality');

            $baseFatigue = $useSleepFactor
                ? (0.6 * $weightedRpe) + (0.4 * (10 - $dailySleep))
                : $weightedRpe;

            $restDays = (int) $latestLog->workout_date->copy()->startOfDay()->diffInDays($date);
            $fatigueIndex = max(2.0, round($baseFatigue - ($restDays * 1.0), 1));
        }

        // Aturan pengaman berbasis HARI KALENDER berturut-turut (hanya aktif jika berakhir hari ini atau kemarin)
        $poorSleepStreak = $this->hasConsecutiveCalendarDays(
            $logs7d,
            2,
            $date,
            fn (Collection $dayLogs) => (int) $dayLogs->min('sleep_quality') <= 4
        );

        $heavyRpeStreak = $this->hasConsecutiveCalendarDays(
            $logs7d,
            3,
            $date,
            fn (Collection $dayLogs) => (int) $dayLogs->max('rpe') >= 8
        );

        $level = $user->level ?? 'Menengah';
        $range = $this->computeAdaptiveRange($level, $chronicLoad28d, $dataAgeDays);

        $result = $this->evaluate(
            $acuteLoad7d,
            $acwr,
            $fatigueIndex,
            $level,
            [
                'no_data' => $noData,
                'long_break' => $longBreak,
                'days_since_last' => $daysSinceLast,
                'acwr_ready' => $acwrReady,
                'data_age_days' => $dataAgeDays,
                'poor_sleep_streak' => $poorSleepStreak,
                'heavy_rpe_streak' => $heavyRpeStreak,
            ],
            $latestLog?->sport_type,
            [$range['lo'], $range['hi']],
            [
                'goal' => $user->goal,
                'weekly_target' => $user->weekly_target,
                'sessions_7d' => $logs7d->count(),
            ]
        );
        $result['inputs']['range_adapted'] = $range['adapted'];

        return [
            'acute_load_7d' => $acuteLoad7d,
            'chronic_load_28d' => $chronicLoad28d,
            'acwr' => $acwr,
            'acwr_ready' => $acwrReady,
            'data_age_days' => $dataAgeDays,
            'fatigue_index' => $fatigueIndex,
            'range' => $range,
            'result' => $result,
        ];
    }

    /**
     * Cek apakah terdapat N hari kalender berturut-turut yang masih aktif
     * (berakhir pada hari ini atau kemarin) dan memenuhi kondisi tertentu.
     */
    private function hasConsecutiveCalendarDays(Collection $logs, int $days, Carbon $refDate, callable $predicate): bool
    {
        if ($logs->isEmpty()) {
            return false;
        }

        $byDate = $logs->groupBy(fn (WorkoutLog $log) => $log->workout_date->toDateString());
        /** @var WorkoutLog $latest */
        $latest = $logs->first();
        $anchor = $latest->workout_date->copy()->startOfDay();

        // Jika sudah istirahat >= 2 hari penuh, rentetan lama dianggap sudah berakhir
        if ($anchor->lessThan($refDate->copy()->subDay())) {
            return false;
        }

        for ($offset = 0; $offset < $days; $offset++) {
            $key = $anchor->copy()->subDays($offset)->toDateString();
            if (! $byDate->has($key) || ! $predicate($byDate->get($key))) {
                return false;
            }
        }

        return true;
    }

    private function lowerZone(string $current, string $cap): string
    {
        $curRank = self::ZONE_RANK[$current] ?? 2;
        $capRank = self::ZONE_RANK[$cap] ?? 2;

        return $curRank > $capRank ? $cap : $current;
    }

    private function down(float $x, float $a, float $b): float
    {
        if ($x <= $a) {
            return 1.0;
        }
        if ($x >= $b) {
            return 0.0;
        }

        return ($b - $x) / ($b - $a);
    }

    private function up(float $x, float $a, float $b): float
    {
        if ($x <= $a) {
            return 0.0;
        }
        if ($x >= $b) {
            return 1.0;
        }

        return ($x - $a) / ($b - $a);
    }

    private function trap(float $x, float $a, float $b, float $c, float $d): float
    {
        return max(0.0, min(($x - $a) / ($b - $a), 1.0, ($d - $x) / ($d - $c)));
    }

    private function tri(float $x, float $a, float $b, float $c): float
    {
        return max(0.0, min(($x - $a) / ($b - $a), ($c - $x) / ($c - $b)));
    }

    private function inverseOutput(string $out, float $alpha): float
    {
        return match ($out) {
            'R' => 60.0 - 40.0 * $alpha,
            'S' => 55.0 - 12.0 * $alpha,
            'T' => 60.0 + 35.0 * $alpha,
            default => 50.0,
        };
    }

    private function zoneFromScore(float $score): string
    {
        if ($score < 35.0) {
            return 'ISTIRAHAT';
        }
        if ($score < 60.0) {
            return 'EASY';
        }
        if ($score < 80.0) {
            return 'NORMAL';
        }

        return 'INTENSIF';
    }

    private function zoneLabel(string $zone): string
    {
        return match ($zone) {
            'ISTIRAHAT' => 'ZONA ISTIRAHAT',
            'EASY' => 'ZONA EASY',
            'NORMAL' => 'ZONA NORMAL',
            'INTENSIF' => 'ZONA INTENSIF',
            default => 'ZONA NORMAL',
        };
    }

    private function zoneBadge(string $zone): string
    {
        return match ($zone) {
            'ISTIRAHAT' => 'badge-danger',
            'EASY' => 'badge-warn',
            'NORMAL' => 'badge-safe',
            'INTENSIF' => 'badge-primary',
            default => 'badge-safe',
        };
    }

    private function buildPrescription(
        string $zone,
        int $acuteLoad7d,
        float $acwr,
        bool $acwrReady,
        bool $acwrDanger,
        bool $overLevelLimit,
        int $levelMax,
        bool $poorSleepStreak,
        bool $heavyStreak,
        ?string $lastSport = null,
        ?string $goal = null,
        ?int $weeklyTarget = null,
        ?int $sessions7d = null,
        bool $longBreak = false,
        ?int $daysSinceLast = null,
    ): string {
        $fmtLoad = number_format($acuteLoad7d, 0, ',', '.');
        $fmtAcwr = number_format($acwr, 2, '.', '');
        $fmtMax = number_format($levelMax, 0, ',', '.');
        $sportLead = $lastSport ? "Pasca sesi {$lastSport} terakhir, " : '';

        if ($longBreak) {
            $daysLabel = $daysSinceLast !== null ? "{$daysSinceLast} hari" : 'lebih dari 14 hari';

            return "Kamu sudah jeda latihan selama {$daysLabel}. Mulai kembali secara bertahap dengan sesi ringan 20–30 menit (skala 1–4) agar tubuh beradaptasi dengan nyaman.";
        }

        $targetTail = '';
        if ($weeklyTarget && $sessions7d !== null) {
            if ($sessions7d >= $weeklyTarget) {
                $targetTail = " Target mingguan ({$sessions7d}/{$weeklyTarget} sesi) sudah tercapai, manfaatkan untuk pemulihan.";
            } else {
                $sisa = $weeklyTarget - $sessions7d;
                $targetTail = " Tersisa {$sisa} sesi lagi untuk mencapai target {$weeklyTarget} sesi minggu ini.";
            }
        }

        $goalTail = $goal ? " Tetap selaraskan dengan tujuanmu: {$goal}." : '';

        if ($acwrDanger) {
            return "{$sportLead}lonjakan beban terlalu tinggi terdeteksi (rasio {$fmtAcwr}, beban 7 hari {$fmtLoad} poin). Ambil istirahat total besok, prioritaskan tidur 8 jam, hidrasi, dan peregangan ringan.";
        }

        if ($poorSleepStreak) {
            return "{$sportLead}kualitas tidur kurang baik dalam 2 hari berturut-turut (beban 7 hari {$fmtLoad} poin). Turunkan intensitas menjadi pemulihan aktif 20–25 menit dengan usaha ringan (skala 1–4) dan fokus memperbaiki tidur.";
        }

        if ($heavyStreak) {
            return "{$sportLead}tercatat latihan berat selama 3 hari berturut-turut. Besok jadwalkan pemulihan aktif 25 menit seperti jalan santai atau peregangan ringan (skala 1–4) agar otot pulih optimal.";
        }

        if ($overLevelLimit && $zone !== 'ISTIRAHAT') {
            return "{$sportLead}beban 7 hari ({$fmtLoad} poin) sudah melewati batas atas levelmu ({$fmtMax} poin). Karena riwayat latihan masih di bawah 21 hari, jaga tempo dengan sesi ringan besok.{$targetTail}";
        }

        return match ($zone) {
            'ISTIRAHAT' => "{$sportLead}tubuh butuh pemulihan penuh (beban 7 hari {$fmtLoad} poin" . ($acwrReady ? ", rasio {$fmtAcwr}" : '') . "). Hindari latihan berat, prioritaskan tidur 8 jam dan hidrasi.{$targetTail}",
            'EASY' => "{$sportLead}beban 7 hari cukup padat ({$fmtLoad} poin). Besok lakukan pemulihan aktif 25–30 menit seperti jalan santai atau stretching dengan usaha ringan (skala 1–4).{$targetTail}{$goalTail}",
            'NORMAL' => "{$sportLead}kondisi tubuh stabil (beban 7 hari {$fmtLoad} poin). Cocok untuk sesi latihan normal 45–60 menit dengan usaha sedang (skala 5–7).{$targetTail}{$goalTail}",
            'INTENSIF' => "{$sportLead}kesiapan tubuh tinggi (beban 7 hari {$fmtLoad} poin). Cocok untuk sesi interval atau latihan intensif (skala 8) selama beban mingguan tetap terkendali.{$targetTail}{$goalTail}",
            default => "Pertahankan pola latihan seimbang dengan pemanasan dan pemulihan yang cukup.{$goalTail}",
        };
    }
}
