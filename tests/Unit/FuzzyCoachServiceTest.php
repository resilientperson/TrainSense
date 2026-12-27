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
}
