<?php

namespace Tests\Unit;

use App\Services\FuzzyCoachService;
use PHPUnit\Framework\TestCase;

class FuzzyCoachServiceTest extends TestCase
{
    private FuzzyCoachService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FuzzyCoachService();
    }

    public function test_reference_case_matches_ui_exact_score_48_9(): void
    {
        $res = $this->service->evaluate(1560, 1.28, 7.0, 'Menengah');

        $this->assertSame(48.9, $res['readiness_score']);
        $this->assertSame('EASY', $res['zone']);
        $this->assertSame(4, $res['active_count']);

        $codes = array_column($res['active_rules'], 'code');
        sort($codes);
        $this->assertSame(['R14', 'R15', 'R17', 'R18'], $codes);
    }

    public function test_zones_cover_istirahat_easy_normal_and_intensif(): void
    {
        $rest = $this->service->evaluate(2600, 1.65, 9.2, 'Menengah');
        $this->assertSame('ISTIRAHAT', $rest['zone']);
        $this->assertLessThan(35.0, $rest['readiness_score']);

        $easy = $this->service->evaluate(1560, 1.28, 7.0, 'Menengah');
        $this->assertSame('EASY', $easy['zone']);

        $normal = $this->service->evaluate(1200, 1.02, 4.0, 'Menengah');
        $this->assertSame('NORMAL', $normal['zone']);
        $this->assertGreaterThanOrEqual(60.0, $normal['readiness_score']);
        $this->assertLessThan(80.0, $normal['readiness_score']);

        $intensif = $this->service->evaluate(700, 0.85, 2.0, 'Menengah');
        $this->assertSame('INTENSIF', $intensif['zone']);
        $this->assertGreaterThanOrEqual(80.0, $intensif['readiness_score']);
    }

    public function test_level_scaling_adjusts_membership_and_score(): void
    {
        // Pada beban 1.560 AU, ACWR 1.05, Kelelahan 4.5:
        // Pemula (600-1200) menganggap 1560 cukup tinggi, sedangkan Lanjut (1800-2600) menganggapnya ringan.
        $pemula = $this->service->evaluate(1560, 1.05, 4.5, 'Pemula');
        $lanjut = $this->service->evaluate(1560, 1.05, 4.5, 'Lanjut');

        $this->assertGreaterThan($pemula['readiness_score'], $lanjut['readiness_score']);
    }

    public function test_safety_guardrail_flags_high_acwr(): void
    {
        $res = $this->service->evaluate(1500, 1.62, 3.0, 'Menengah');

        $this->assertSame('danger', $res['safety_flags']['acwr_status']);
        $this->assertSame('ISTIRAHAT', $res['zone']);
        $this->assertTrue($res['safety_flags']['override_applied']);
        $this->assertNotNull($res['safety_flags']['override_reason']);
        // Skor fuzzy asli tetap dipertahankan (tidak diubah menjadi 0)
        $this->assertGreaterThan(35.0, $res['readiness_score']);
    }

    public function test_safety_guardrail_never_upgrades_istirahat_to_easy(): void
    {
        $res = $this->service->evaluate(2600, 1.40, 9.5, 'Menengah', [
            'poor_sleep_streak' => true,
            'heavy_rpe_streak' => true,
        ]);

        $this->assertSame('ISTIRAHAT', $res['original_zone']);
        $this->assertSame('ISTIRAHAT', $res['zone']);
        $this->assertFalse($res['safety_flags']['override_applied']);
    }

    public function test_insufficient_data_uses_neutral_acwr_and_warns_above_level_max(): void
    {
        // Beban normal 210 AU pada data < 21 hari tidak boleh bahaya
        $safeNew = $this->service->evaluate(210, 1.90, 5.0, 'Pemula', [
            'acwr_ready' => false,
            'data_age_days' => 1,
        ]);
        $this->assertFalse($safeNew['safety_flags']['acwr_ready']);
        $this->assertNotSame('danger', $safeNew['safety_flags']['acwr_status']);
        $this->assertNotSame('ISTIRAHAT', $safeNew['zone']);

        // Beban melebihi batas atas level Pemula (1200 AU) saat data < 21 hari memicu peringatan batas level
        $overLimit = $this->service->evaluate(1350, 1.0, 5.0, 'Pemula', [
            'acwr_ready' => false,
            'data_age_days' => 5,
        ]);
        $this->assertTrue($overLimit['safety_flags']['over_level_limit']);
        $this->assertSame('warn', $overLimit['safety_flags']['acwr_status']);
    }

    public function test_safety_guardrail_downgrades_zone_on_poor_sleep_and_heavy_streak(): void
    {
        // Kondisi normal biasanya menghasilkan NORMAL, tetapi tidur buruk 2 sesi menurunkan ke EASY
        $sleepGuard = $this->service->evaluate(1200, 1.02, 4.0, 'Menengah', [
            'poor_sleep_streak' => true,
        ], 'Lari');

        $this->assertTrue($sleepGuard['safety_flags']['poor_sleep_streak']);
        $this->assertTrue($sleepGuard['safety_flags']['override_applied']);
        $this->assertSame('EASY', $sleepGuard['zone']);
        $this->assertStringContainsString('Lari', $sleepGuard['prescription_text']);

        // 3 sesi berat beruntun menurunkan zona ke EASY
        $heavyGuard = $this->service->evaluate(1200, 1.02, 4.0, 'Menengah', [
            'heavy_rpe_streak' => true,
        ], 'Gym');

        $this->assertTrue($heavyGuard['safety_flags']['heavy_rpe_streak']);
        $this->assertTrue($heavyGuard['safety_flags']['override_applied']);
        $this->assertSame('EASY', $heavyGuard['zone']);
        $this->assertStringContainsString('Gym', $heavyGuard['prescription_text']);
    }

    public function test_adaptive_range_shifts_up_or_down_max_20_percent_with_fixed_width_after_28_days(): void
    {
        // Data < 28 hari: tidak berubah
        $young = $this->service->computeAdaptiveRange('Menengah', 2400, 27);
        $this->assertFalse($young['adapted']);
        $this->assertSame(1200, $young['lo']);
        $this->assertSame(1800, $young['hi']);

        // Data >= 28 hari, chronic di dalam rentang [1200, 1800]: tidak berubah
        $inside = $this->service->computeAdaptiveRange('Menengah', 1500, 28);
        $this->assertFalse($inside['adapted']);
        $this->assertSame(1200, $inside['lo']);
        $this->assertSame(1800, $inside['hi']);

        // Data >= 28 hari, chronic di atas rentang (2500 > 1800): geser maks +20% (2160), lebar tetap 600 => [1560, 2160]
        $above = $this->service->computeAdaptiveRange('Menengah', 2500, 30);
        $this->assertTrue($above['adapted']);
        $this->assertSame(2160, $above['hi']);
        $this->assertSame(1560, $above['lo']);
        $this->assertSame(600, $above['hi'] - $above['lo']);

        // Data >= 28 hari, chronic di bawah rentang (700 < 1200): geser maks -20% (960), lebar tetap 600 => [960, 1560]
        $below = $this->service->computeAdaptiveRange('Menengah', 700, 30);
        $this->assertTrue($below['adapted']);
        $this->assertSame(960, $below['lo']);
        $this->assertSame(1560, $below['hi']);
        $this->assertSame(600, $below['hi'] - $below['lo']);
    }

    public function test_prescription_includes_last_sport_goal_and_weekly_target(): void
    {
        $res = $this->service->evaluate(
            1200,
            1.02,
            4.0,
            'Menengah',
            [],
            'Sepeda',
            null,
            ['goal' => 'Persiapan lomba 10K', 'weekly_target' => 4, 'sessions_7d' => 3]
        );

        $this->assertStringContainsString('Sepeda', $res['prescription_text']);
        $this->assertStringContainsString('Persiapan lomba 10K', $res['prescription_text']);
        $this->assertStringContainsString('Tersisa 1 sesi lagi', $res['prescription_text']);
    }

    public function test_score_does_not_increase_when_fatigue_rises_from_5_to_5_5(): void
    {
        $at5 = $this->service->evaluate(1500, 1.0, 5.0, 'Menengah');
        $at55 = $this->service->evaluate(1500, 1.0, 5.5, 'Menengah');

        $this->assertLessThanOrEqual($at5['readiness_score'], $at55['readiness_score']);
    }

    public function test_over_level_limit_lowers_normal_zone_and_preserves_istirahat_prescription(): void
    {
        // Beban > 1200 pada Pemula (< 21 hari) dengan lelah rendah -> zona diturunkan maksimal ke EASY
        $over = $this->service->evaluate(1300, 1.0, 2.0, 'Pemula', [
            'acwr_ready' => false,
            'data_age_days' => 5,
        ]);
        $this->assertTrue($over['safety_flags']['over_level_limit']);
        $this->assertSame('EASY', $over['zone']);

        // Jika zona sudah ISTIRAHAT, saran tetap Istirahat (tidak kontradiktif menyarankan sesi ringan)
        $rest = $this->service->evaluate(2000, 1.0, 9.5, 'Pemula', [
            'acwr_ready' => false,
            'data_age_days' => 5,
        ]);
        $this->assertSame('ISTIRAHAT', $rest['zone']);
        $this->assertStringContainsString('pemulihan penuh', strtolower($rest['prescription_text']));
    }
}
