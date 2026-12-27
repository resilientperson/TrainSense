<?php

namespace App\Services;

use App\Models\CoachingRecommendation;
use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\Carbon;

class FuzzyCoachService
{
    public const LEVEL_RANGES = [
        'Pemula' => [600, 1200],
        'Menengah' => [1200, 1800],
        'Lanjut' => [1800, 2600],
    ];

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
     * Evaluasi murni Fuzzy Logic Metode Tsukamoto (Pure PHP, tanpa ketergantungan DB).
     */
    public function evaluate(
        float $acuteLoad7d,
        float $acwr,
        float $fatigueIndex,
        string $level = 'Menengah',
        array $safetyFlags = [],
        ?string $lastSport = null,
    ): array {
        [$lo, $hi] = $this->getLevelRange($level);

        $evalAcwr = max(0.4, min(2.0, $acwr));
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
        $activeRules = [];
        $ruleId = 0;

        for ($i = 0; $i < 3; $i++) {
            for ($j = 0; $j < 3; $j++) {
                for ($k = 0; $k < 3; $k++) {
                    $ruleId++;
                    $out = self::RULES[$i][$j][$k];
                    $alpha = min($muLoad[$i], $muAcwr[$j], $muFatigue[$k]);

                    if ($alpha <= 0) {
                        continue;
                    }

                    $z = $this->inverseOutput($out, $alpha);

                    $activeRules[] = [
                        'id' => $ruleId,
                        'code' => 'R' . $ruleId,
                        'load_set' => self::LOAD_NAMES[$i],
                        'acwr_set' => self::ACWR_NAMES[$j],
                        'fatigue_set' => self::FATIGUE_NAMES[$k],
                        'output' => $out,
                        'output_name' => self::OUTPUT_META[$out]['name'],
                        'alpha' => round($alpha, 6),
                        'z' => round($z, 4),
                        'alpha_z' => round($alpha * $z, 6),
                    ];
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
        $zone = $this->zoneFromScore($readinessScore);

        // Aturan pengaman (Safety Guardrails)
        $acwrDanger = $acwr > 1.50;
        $poorSleepStreak = (bool) ($safetyFlags['poor_sleep_streak'] ?? false);
        $heavyStreak = (bool) ($safetyFlags['heavy_rpe_streak'] ?? false);
        $safetyTriggered = $acwrDanger || $poorSleepStreak || $heavyStreak;

        $originalZone = $zone;
        if ($safetyTriggered && in_array($zone, ['NORMAL', 'INTENSIF'], true)) {
            $zone = $acwrDanger ? 'ISTIRAHAT' : 'EASY';
        }

        $prescription = $this->buildPrescription(
            $zone,
            (int) round($acuteLoad7d),
            $acwr,
            $acwrDanger,
            $poorSleepStreak,
            $heavyStreak,
            $lastSport
        );

        usort($activeRules, fn (array $a, array $b) => $b['alpha'] <=> $a['alpha']);

        return [
            'inputs' => [
                'acute_load_7d' => (int) round($acuteLoad7d),
                'acwr' => round($acwr, 2),
                'fatigue_index' => round($fatigueIndex, 1),
                'level' => $level,
                'level_range' => [$lo, $hi],
            ],
            'mu' => [
                'load' => array_map(fn ($v) => round($v, 4), $muLoad),
                'acwr' => array_map(fn ($v) => round($v, 4), $muAcwr),
                'fatigue' => array_map(fn ($v) => round($v, 4), $muFatigue),
            ],
            'active_rules' => $activeRules,
            'active_count' => count($activeRules),
            'numerator' => round($numerator, 4),
            'denominator' => round($denominator, 4),
            'readiness_score' => $readinessScore,
            'zone' => $zone,
            'original_zone' => $originalZone,
            'safety_flags' => [
                'acwr_status' => $acwr > 1.50 ? 'danger' : ($acwr > 1.30 ? 'warn' : 'safe'),
                'acwr_label' => $acwr > 1.50 ? 'Bahaya (>1.50)' : ($acwr > 1.30 ? 'Waspada (1.31–1.50)' : 'Aman'),
                'poor_sleep_streak' => $poorSleepStreak,
                'heavy_rpe_streak' => $heavyStreak,
                'override_applied' => $originalZone !== $zone,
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
        $start7d = $date->copy()->subDays(6);
        $start28d = $date->copy()->subDays(27);

        $logs28d = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->whereDate('workout_date', '>=', $start28d->toDateString())
            ->whereDate('workout_date', '<=', $date->toDateString())
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->get();

        $logs7d = $logs28d->filter(
            fn (WorkoutLog $log) => $log->workout_date->greaterThanOrEqualTo($start7d)
        )->values();

        $acuteLoad7d = (int) $logs7d->sum('session_load');
        $totalLoad28d = (int) $logs28d->sum('session_load');
        $chronicLoad28d = $totalLoad28d > 0 ? round($totalLoad28d / 4, 2) : 0.0;

        [$lo, $hi] = $this->getLevelRange($user->level ?? 'Menengah');
        $fallbackChronic = ($lo + $hi) / 2;

        if ($acuteLoad7d === 0 && $chronicLoad28d <= 0) {
            $acwr = 0.80;
        } else {
            $denom = $chronicLoad28d > 0 ? $chronicLoad28d : $fallbackChronic;
            $acwr = round($acuteLoad7d / $denom, 2);
        }

        // Hitung Indeks Kelelahan dari sesi terbaru dalam 7 hari
        /** @var WorkoutLog|null $latestLog */
        $latestLog = $logs7d->first();
        $prefs = $user->preferences;
        $useSleepFactor = (bool) ($prefs['sleep_factor'] ?? true);

        if (! $latestLog) {
            $fatigueIndex = 2.0;
        } elseif ($useSleepFactor) {
            $fatigueIndex = round(
                (0.75 * $latestLog->rpe) + (0.25 * (10 - $latestLog->sleep_quality)),
                1
            );
        } else {
            $fatigueIndex = round((float) $latestLog->rpe, 1);
        }

        // Cek aturan pengaman histori (2 sesi tidur buruk <= 4, atau 3 sesi berat RPE >= 8)
        $recent2 = $logs7d->take(2);
        $poorSleepStreak = $recent2->count() === 2
            && $recent2->every(fn (WorkoutLog $l) => $l->sleep_quality <= 4);

        $recent3 = $logs7d->take(3);
        $heavyRpeStreak = $recent3->count() === 3
            && $recent3->every(fn (WorkoutLog $l) => $l->rpe >= 8);

        $result = $this->evaluate(
            $acuteLoad7d,
            $acwr,
            $fatigueIndex,
            $user->level ?? 'Menengah',
            [
                'poor_sleep_streak' => $poorSleepStreak,
                'heavy_rpe_streak' => $heavyRpeStreak,
            ],
            $latestLog?->sport_type
        );

        $payload = [
            'acute_load_7d' => $acuteLoad7d,
            'chronic_load_28d' => $chronicLoad28d,
            'acwr' => $acwr,
            'fatigue_index' => $fatigueIndex,
            'readiness_score' => $result['readiness_score'],
            'zone' => $result['zone'],
            'prescription_text' => $result['prescription_text'],
            'fuzzy_trace_json' => $result,
        ];

        $existing = CoachingRecommendation::query()
            ->where('user_id', $user->id)
            ->whereDate('rec_date', $date->toDateString())
            ->first();

        if ($existing) {
            $existing->update($payload);
            $existing->refresh();

            return $existing;
        }

        return CoachingRecommendation::create(array_merge([
            'user_id' => $user->id,
            'rec_date' => $date->toDateString(),
        ], $payload));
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
            'S' => 38.0 + 30.5 * $alpha,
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

    private function buildPrescription(
        string $zone,
        int $acuteLoad7d,
        float $acwr,
        bool $acwrDanger,
        bool $poorSleepStreak,
        bool $heavyStreak,
        ?string $lastSport = null,
    ): string {
        $fmtLoad = number_format($acuteLoad7d, 0, ',', '.');
        $fmtAcwr = number_format($acwr, 2, '.', '');
        $sportLead = $lastSport ? "Pasca sesi {$lastSport} terakhir, " : '';

        if ($acwrDanger) {
            return "{$sportLead}lonjakan beban terlalu tinggi terdeteksi (rasio {$fmtAcwr}, beban 7 hari {$fmtLoad} AU). Ambil istirahat total besok, prioritaskan tidur 8 jam, hidrasi, dan peregangan ringan untuk mencegah cedera.";
        }

        if ($poorSleepStreak) {
            return "{$sportLead}kualitas tidur kurang baik dalam 2 sesi terakhir (beban 7 hari {$fmtLoad} AU). Turunkan intensitas menjadi pemulihan aktif 20–25 menit dengan usaha ringan (skala 1–4) dan fokus memperbaiki tidur.";
        }

        if ($heavyStreak) {
            return "{$sportLead}tercatat 3 sesi latihan berat beruntun. Besok jadwalkan pemulihan aktif 25 menit seperti jalan santai atau peregangan ringan (skala 1–4) agar otot pulih optimal.";
        }

        return match ($zone) {
            'ISTIRAHAT' => "{$sportLead}tubuh butuh pemulihan penuh (beban 7 hari {$fmtLoad} AU, rasio {$fmtAcwr}). Hindari latihan berat, prioritaskan tidur 8 jam, hidrasi, dan peregangan ringan bila perlu.",
            'EASY' => "{$sportLead}beban 7 hari cukup padat ({$fmtLoad} AU). Besok lakukan pemulihan aktif 25–30 menit seperti jalan santai atau stretching dengan usaha ringan (skala 1–4).",
            'NORMAL' => "{$sportLead}kondisi tubuh stabil (beban 7 hari {$fmtLoad} AU). Cocok untuk sesi latihan normal 45–60 menit dengan usaha sedang (skala 5–7). Tetap jaga pemanasan.",
            'INTENSIF' => "{$sportLead}kesiapan tubuh tinggi (beban 7 hari {$fmtLoad} AU). Cocok untuk sesi interval atau latihan intensif (skala 8) selama beban mingguan tetap terkendali.",
            default => "Pertahankan pola latihan seimbang dengan pemanasan dan pemulihan yang cukup.",
        };
    }
}
