<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkoutLog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainSenseFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_accessible(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('TrainSense');
    }

    public function test_register_redirects_to_onboarding_and_blocks_dashboard_until_complete(): void
    {
        $register = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $register->assertRedirect(route('onboarding.show'));
        $this->assertAuthenticated();

        // Sebelum onboarding selesai, /dashboard harus redirect ke /onboarding
        $this->get('/dashboard')->assertRedirect(route('onboarding.show'));

        // Lengkapi onboarding
        $onboarding = $this->post('/onboarding', [
            'dob' => '1998-06-15',
            'sex' => 'L',
            'weight_kg' => 70,
            'height_cm' => 175,
            'rhr' => 60,
            'level' => 'Menengah',
            'sports' => ['Lari', 'Gym'],
            'weekly_target' => 4,
            'goal' => 'Menjaga kebugaran',
        ]);

        $onboarding->assertRedirect(route('dashboard'));
        $this->assertTrue(auth()->user()->fresh()->onboarding_completed);
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Pelatih AI');
    }

    public function test_demo_login_seeds_raka_and_displays_48_9_score(): void
    {
        $response = $this->post('/login/demo');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('Raka Pratama');
        $dashboard->assertSee('48.9');
        $dashboard->assertSee('ZONA EASY');
        $dashboard->assertSee('1.560');
    }

    public function test_workout_store_and_delete_auto_recalculates_recommendation(): void
    {
        $this->post('/login/demo');
        $user = auth()->user();

        $initialScore = $user->latestRecommendation->readiness_score;
        $this->assertSame(48.9, $initialScore);

        $store = $this->post('/catat-latihan', [
            'sport_type' => 'Lari',
            'workout_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'duration_min' => 60,
            'rpe' => 9,
            'sleep_quality' => 5,
            'notes' => 'Sesi uji tambah beban',
        ]);

        $store->assertRedirect(route('workouts.create'));
        $newWorkout = WorkoutLog::where('notes', 'Sesi uji tambah beban')->firstOrFail();
        $this->assertSame(540, $newWorkout->session_load);

        $afterAdd = $user->latestRecommendation()->first();
        $this->assertSame(2100, $afterAdd->acute_load_7d);
        $this->assertNotEquals($initialScore, $afterAdd->readiness_score);

        // Hapus sesi baru -> kembali ke 1.560 AU dan 48.9
        $delete = $this->delete(route('workouts.destroy', $newWorkout));
        $delete->assertRedirect();

        $afterDelete = $user->latestRecommendation()->first();
        $this->assertSame(1560, $afterDelete->acute_load_7d);
        $this->assertSame(48.9, $afterDelete->readiness_score);
    }

    public function test_user_cannot_delete_another_users_workout(): void
    {
        $this->post('/login/demo');
        $rakaWorkout = WorkoutLog::firstOrFail();

        $other = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Pemula',
        ]);

        $this->actingAs($other)
            ->delete(route('workouts.destroy', $rakaWorkout))
            ->assertForbidden();
    }

    public function test_fuzzy_simulation_profile_update_csv_export_and_reset(): void
    {
        $this->post('/login/demo');
        $user = auth()->user();

        // Halaman Analisis & Simulasi
        $this->get('/simulasi-fuzzy')
            ->assertOk()
            ->assertSee('Analisis &amp; Simulasi Latihan', false)
            ->assertSee('48.9');

        // Ubah level menjadi Pemula -> recalculate
        $this->put('/profil', [
            'name' => 'Raka Pratama',
            'email' => 'raka.pratama@mail.com',
            'dob' => '1999-04-12',
            'sex' => 'L',
            'weight_kg' => 68,
            'height_cm' => 172,
            'rhr' => 62,
            'level' => 'Pemula',
            'sports' => ['Lari', 'Gym'],
            'weekly_target' => 3,
            'goal' => 'Menjaga kebugaran',
            'remind_time' => '20:00',
            'remind' => '1',
            'acwr_alert' => '1',
            'sleep_factor' => '1',
        ])->assertRedirect(route('profile.edit'));

        $this->assertSame('Pemula', $user->fresh()->level);

        // Ekspor CSV
        $csv = $this->get('/profil/ekspor-csv');
        $csv->assertOk();
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Atur Ulang Data
        $this->delete('/profil/reset-data', ['confirm_text' => 'HAPUS'])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame(0, $user->workoutLogs()->count());
        $this->assertSame(0, $user->latestRecommendation()->first()->acute_load_7d);
    }

    public function test_poor_sleep_two_consecutive_sessions_triggers_safety_guardrail(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);

        $today = Carbon::today('Asia/Jakarta');

        $this->actingAs($user)->post('/catat-latihan', [
            'sport_type' => 'Lari',
            'workout_date' => $today->copy()->subDay()->toDateString(),
            'duration_min' => 30,
            'rpe' => 5,
            'sleep_quality' => 3,
        ])->assertRedirect(route('workouts.create'));

        $this->actingAs($user)->post('/catat-latihan', [
            'sport_type' => 'Gym',
            'workout_date' => $today->toDateString(),
            'duration_min' => 30,
            'rpe' => 5,
            'sleep_quality' => 4,
        ])->assertRedirect(route('workouts.create'));

        $rec = $user->latestRecommendation()->first();
        $this->assertTrue($rec->fuzzy_trace_json['safety_flags']['poor_sleep_streak']);
        $this->assertStringContainsString('Gym', $rec->prescription_text);
        $this->assertStringContainsString('tidur', strtolower($rec->prescription_text));
    }

    public function test_new_account_with_single_210_au_session_is_not_danger_and_shows_data_belum_cukup(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Pemula',
        ]);

        $this->actingAs($user)->post('/catat-latihan', [
            'sport_type' => 'Lari',
            'workout_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'duration_min' => 30,
            'rpe' => 7,
            'sleep_quality' => 7,
        ])->assertRedirect(route('workouts.create'));

        $rec = $user->latestRecommendation()->first();
        $this->assertSame(210, $rec->acute_load_7d);
        $this->assertFalse($rec->fuzzy_trace_json['safety_flags']['acwr_ready']);
        $this->assertNotSame('danger', $rec->fuzzy_trace_json['safety_flags']['acwr_status']);
        $this->assertNotSame('ISTIRAHAT', $rec->zone);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Data belum cukup');
    }

    public function test_chronic_uses_actual_weeks_when_data_age_between_21_and_27_days(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);
        $today = Carbon::today('Asia/Jakarta');

        // Sesi pertama 20 hari lalu => umur data = 21 hari => weeks = 21/7 = 3.0
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->copy()->subDays(20)->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 60,
            'rpe' => 5,
            'sleep_quality' => 8,
        ]); // 300 AU

        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->toDateString(),
            'sport_type' => 'Gym',
            'duration_min' => 60,
            'rpe' => 5,
            'sleep_quality' => 8,
        ]); // 300 AU

        $rec = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);

        $this->assertTrue($rec->fuzzy_trace_json['safety_flags']['acwr_ready']);
        $this->assertSame(21, $rec->fuzzy_trace_json['inputs']['data_age_days']);
        // total 28d = 600 AU, weeks = 3.0 => chronic = 200.0, acute = 300 => ACWR = 1.50
        $this->assertSame(200.0, $rec->chronic_load_28d);
        $this->assertSame(1.5, $rec->acwr);
    }

    public function test_calendar_day_streaks_require_distinct_consecutive_days(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);
        $today = Carbon::today('Asia/Jakarta');

        // 2 sesi tidur buruk di hari yang SAMA tidak boleh memicu 2-hari berturut-turut
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 20,
            'rpe' => 4,
            'sleep_quality' => 3,
        ]);
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->toDateString(),
            'sport_type' => 'Gym',
            'duration_min' => 20,
            'rpe' => 4,
            'sleep_quality' => 3,
        ]);

        $recSameDay = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);
        $this->assertFalse($recSameDay->fuzzy_trace_json['safety_flags']['poor_sleep_streak']);

        // 3 hari kalender berturut-turut dengan RPE >= 8 memicu heavy_rpe_streak
        $user->workoutLogs()->delete();
        foreach ([2, 1, 0] as $d) {
            WorkoutLog::create([
                'user_id' => $user->id,
                'workout_date' => $today->copy()->subDays($d)->toDateString(),
                'sport_type' => 'Lari',
                'duration_min' => 30,
                'rpe' => 8,
                'sleep_quality' => 8,
            ]);
        }

        $recHeavy = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);
        $this->assertTrue($recHeavy->fuzzy_trace_json['safety_flags']['heavy_rpe_streak']);
        $this->assertContains($recHeavy->zone, ['ISTIRAHAT', 'EASY']);
    }

    public function test_fatigue_formula_matches_blueprint_0_6_rpe_plus_0_4_sleep_deficit(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);
        $today = Carbon::today('Asia/Jakarta');

        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 40,
            'rpe' => 8,
            'sleep_quality' => 5,
        ]);

        $rec = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);
        // 0.6 * 8 + 0.4 * (10 - 5) = 4.8 + 2.0 = 6.8
        $this->assertSame(6.8, $rec->fatigue_index);
    }

    public function test_stale_recommendation_recalculates_on_dashboard_fuzzy_and_profile(): void
    {
        $this->post('/login/demo');
        $user = auth()->user();
        $todayStr = Carbon::today('Asia/Jakarta')->toDateString();
        $yesterdayStr = Carbon::today('Asia/Jakarta')->subDay()->toDateString();

        // Jadikan rec_date kemarin
        $user->coachingRecommendations()->update(['rec_date' => $yesterdayStr]);
        $this->assertSame($yesterdayStr, $user->latestRecommendation()->first()->rec_date->toDateString());

        // Buka /dashboard -> otomatis hitung ulang untuk hari ini
        $this->get('/dashboard')->assertOk();
        $this->assertSame($todayStr, $user->latestRecommendation()->first()->rec_date->toDateString());

        // Ulangi untuk /simulasi-fuzzy
        $user->coachingRecommendations()->delete();
        $user->coachingRecommendations()->create([
            'rec_date' => $yesterdayStr,
            'acute_load_7d' => 100,
            'chronic_load_28d' => 100,
            'acwr' => 1.0,
            'fatigue_index' => 2.0,
            'readiness_score' => 80.0,
            'zone' => 'INTENSIF',
            'prescription_text' => 'lama',
        ]);
        $this->get('/simulasi-fuzzy')->assertOk();
        $this->assertSame($todayStr, $user->latestRecommendation()->first()->rec_date->toDateString());

        // Ulangi untuk /profil
        $user->coachingRecommendations()->whereDate('rec_date', $todayStr)->delete();
        $this->get('/profil')->assertOk();
        $this->assertSame($todayStr, $user->latestRecommendation()->first()->rec_date->toDateString());
    }

    public function test_server_preview_matches_saved_result_for_today_and_past_dates(): void
    {
        $this->post('/login/demo');
        $user = auth()->user();
        $today = Carbon::today('Asia/Jakarta');

        // 1) Tanggal lampau (10 hari lalu) -> tidak mengubah acute_load_7d
        $pastPayload = [
            'sport_type' => 'Sepeda',
            'workout_date' => $today->copy()->subDays(10)->toDateString(),
            'duration_min' => 50,
            'rpe' => 6,
            'sleep_quality' => 8,
        ];
        $pastPreview = $this->postJson(route('workouts.preview'), $pastPayload)->assertOk()->json();
        $this->assertSame(0, $pastPreview['delta_7d']);

        $this->post(route('workouts.store'), $pastPayload)->assertRedirect(route('workouts.create'));
        $afterPast = $user->latestRecommendation()->first();

        $this->assertSame($pastPreview['acute_load_7d'], $afterPast->acute_load_7d);
        $this->assertSame((float) $pastPreview['acwr'], (float) $afterPast->acwr);
        $this->assertSame((float) $pastPreview['readiness_score'], (float) $afterPast->readiness_score);
        $this->assertSame($pastPreview['zone'], $afterPast->zone);

        // 2) Tanggal hari ini -> pratinjau harus persis sama dengan hasil tersimpan
        $todayPayload = [
            'sport_type' => 'Gym',
            'workout_date' => $today->toDateString(),
            'duration_min' => 40,
            'rpe' => 7,
            'sleep_quality' => 7,
        ];
        $todayPreview = $this->postJson(route('workouts.preview'), $todayPayload)->assertOk()->json();

        $this->post(route('workouts.store'), $todayPayload)->assertRedirect(route('workouts.create'));
        $afterToday = $user->latestRecommendation()->first();

        $this->assertSame($todayPreview['acute_load_7d'], $afterToday->acute_load_7d);
        $this->assertSame((float) $todayPreview['acwr'], (float) $afterToday->acwr);
        $this->assertSame((float) $todayPreview['fatigue_index'], (float) $afterToday->fatigue_index);
        $this->assertSame((float) $todayPreview['readiness_score'], (float) $afterToday->readiness_score);
        $this->assertSame($todayPreview['zone'], $afterToday->zone);
    }

    public function test_simulation_endpoint_returns_exact_48_9_and_27_rules(): void
    {
        $this->post('/login/demo');

        $res = $this->postJson(route('fuzzy.simulate'), [
            'acute_load_7d' => 1560,
            'acwr' => 1.28,
            'fatigue_index' => 7.0,
        ])->assertOk()->json();

        $this->assertSame(48.9, (float) $res['readiness_score']);
        $this->assertSame('EASY', $res['zone']);
        $this->assertCount(27, $res['all_rules']);
        $this->assertSame(4, $res['active_count']);
    }

    public function test_lainnya_sport_and_edit_workout_with_ownership_check(): void
    {
        $this->post('/login/demo');
        $user = auth()->user();
        $today = Carbon::today('Asia/Jakarta');

        // Catat olahraga "Lainnya"
        $this->post('/catat-latihan', [
            'sport_type' => 'Lainnya',
            'workout_date' => $today->toDateString(),
            'duration_min' => 30,
            'rpe' => 5,
            'sleep_quality' => 8,
            'notes' => 'Bulu tangkis sore',
        ])->assertRedirect(route('workouts.create'));

        $workout = WorkoutLog::where('sport_type', 'Lainnya')->firstOrFail();
        $this->assertSame(150, $workout->session_load);

        // Buka form edit & update sesi
        $this->get(route('workouts.edit', $workout))->assertOk()->assertSee('Edit Sesi Latihan');
        $this->put(route('workouts.update', $workout), [
            'sport_type' => 'Lainnya',
            'workout_date' => $today->toDateString(),
            'duration_min' => 50,
            'rpe' => 6,
            'sleep_quality' => 8,
            'notes' => 'Bulu tangkis 50 menit',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(300, $workout->fresh()->session_load);

        // User lain tidak boleh edit sesi ini (403)
        $other = User::factory()->create(['onboarding_completed' => true, 'level' => 'Pemula']);
        $this->actingAs($other)->get(route('workouts.edit', $workout))->assertForbidden();
        $this->actingAs($other)->put(route('workouts.update', $workout), [
            'sport_type' => 'Lari',
            'workout_date' => $today->toDateString(),
            'duration_min' => 20,
            'rpe' => 4,
            'sleep_quality' => 7,
        ])->assertForbidden();
    }

    public function test_dashboard_renders_chartjs_and_persists_adaptive_load_columns(): void
    {
        $this->post('/login/demo');
        $user = auth()->user()->fresh();

        $this->assertSame(1500, $user->weekly_load_target);
        $this->assertSame(1800, $user->fuzzy_max_load);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('loadTrendChart')
            ->assertSee('chart.umd.min.js')
            ->assertSee('history-cards');
    }

    public function test_onboarding_has_empty_defaults_optional_rhr_and_hides_dashboard_button(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => false,
        ]);

        // Navbar tidak menampilkan "Buka Dashboard" saat onboarding belum selesai
        $this->actingAs($user)->get('/onboarding')
            ->assertOk()
            ->assertDontSee('Buka Dashboard')
            ->assertDontSee('value="2000-01-15"', false);

        // Submit onboarding tanpa detak jantung istirahat (rhr opsional)
        $this->actingAs($user)->post('/onboarding', [
            'dob' => '2001-05-10',
            'sex' => 'P',
            'weight_kg' => 55,
            'height_cm' => 162,
            'rhr' => '',
            'level' => 'Pemula',
            'sports' => ['Lari'],
            'weekly_target' => 3,
            'goal' => 'Menjaga kebugaran',
        ])->assertRedirect(route('dashboard'));

        $this->assertNull($user->fresh()->rhr);
    }

    public function test_profile_hides_non_functional_toggles_and_fuzzy_details_collapsed_by_default(): void
    {
        $this->post('/login/demo');

        $this->get('/profil')
            ->assertOk()
            ->assertDontSee('Pengingat catat latihan')
            ->assertDontSee('Ringkasan mingguan')
            ->assertSee('Selalu Aktif');

        $this->get('/simulasi-fuzzy')
            ->assertOk()
            ->assertSee('Lihat perhitungan')
            ->assertSee('id="calcDetails" hidden', false);
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'throttle@example.com',
            'password' => 'secret123',
            'onboarding_completed' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'throttle@example.com',
                'password' => 'salah-password',
            ])->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 harus dibatasi oleh RateLimiter
        $res = $this->post('/login', [
            'email' => 'throttle@example.com',
            'password' => 'salah-password',
        ]);
        $res->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('email'));
    }

    public function test_forgot_and_reset_password_flow_works(): void
    {
        $user = User::factory()->create([
            'email' => 'lupa@example.com',
            'password' => 'oldpassword123',
            'onboarding_completed' => true,
        ]);

        $this->get(route('password.request'))->assertOk()->assertSee('Lupa Kata Sandi');
        $this->post(route('password.email'), ['email' => 'lupa@example.com'])
            ->assertSessionHas('status');

        $token = \Illuminate\Support\Facades\Password::createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => 'lupa@example.com']))
            ->assertOk()
            ->assertSee('Buat Kata Sandi Baru');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'lupa@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'lupa@example.com',
            'password' => 'newpassword123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_demo_login_respects_demo_login_enabled_config(): void
    {
        config(['app.demo_login_enabled' => false]);

        $this->get('/login')->assertOk()->assertDontSee('Akun Demo');
        $this->post('/login/demo')->assertForbidden();
    }

    public function test_csv_export_prevents_formula_injection(): void
    {
        $user = User::factory()->create(['onboarding_completed' => true, 'level' => 'Menengah']);
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => Carbon::today('Asia/Jakarta')->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 30,
            'rpe' => 6,
            'sleep_quality' => 7,
            'notes' => '=CMD|"/C calc"!A0',
        ]);

        $res = $this->actingAs($user)->get('/profil/ekspor-csv');
        $res->assertOk();
        $content = $res->streamedContent();
        $this->assertStringContainsString("'=CMD", $content);
    }

    public function test_new_user_with_zero_sessions_shows_belum_cukup_data_not_intensif(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Pemula',
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum cukup data')
            ->assertDontSee('ZONA INTENSIF');

        $rec = $user->latestRecommendation()->first();
        $this->assertTrue($rec->fuzzy_trace_json['safety_flags']['no_data']);
        $this->assertSame('EASY', $rec->zone);
    }

    public function test_long_break_over_14_days_caps_zone_to_easy(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Pemula',
        ]);
        $today = Carbon::today('Asia/Jakarta');

        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->copy()->subDays(25)->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 30,
            'rpe' => 6,
            'sleep_quality' => 7,
        ]);

        $rec = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);
        $this->assertTrue($rec->fuzzy_trace_json['safety_flags']['long_break']);
        $this->assertSame('EASY', $rec->zone);
        $this->assertStringContainsString('25 hari', $rec->prescription_text);
    }

    public function test_daily_duration_weighted_fatigue_and_rest_day_decay(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);
        $today = Carbon::today('Asia/Jakarta');
        $service = app(\App\Services\FuzzyCoachService::class);

        // Lari 90 mnt RPE 10 + jalan 10 mnt RPE 1 di hari sama (tidur 7)
        // weightedRpe = (900 + 10) / 100 = 9.1 => fatigue = 0.6*9.1 + 0.4*3 = 6.66 => 6.7
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 90,
            'rpe' => 10,
            'sleep_quality' => 7,
        ]);
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->toDateString(),
            'sport_type' => 'Lainnya',
            'duration_min' => 10,
            'rpe' => 1,
            'sleep_quality' => 7,
        ]);

        $recSameDay = $service->recalculateForUser($user, $today);
        $this->assertSame(6.7, $recSameDay->fatigue_index);

        // Setelah istirahat 6 hari penuh, kelelahan meluruh (tidak tetap tinggi)
        $user->workoutLogs()->delete();
        WorkoutLog::create([
            'user_id' => $user->id,
            'workout_date' => $today->copy()->subDays(6)->toDateString(),
            'sport_type' => 'Lari',
            'duration_min' => 60,
            'rpe' => 9,
            'sleep_quality' => 5,
        ]); // base = 0.6*9 + 0.4*5 = 7.4; rest 6 hari => max(2.0, 7.4 - 6.0) = 2.0

        $recAfterRest = $service->recalculateForUser($user, $today);
        $this->assertSame(2.0, $recAfterRest->fatigue_index);
    }

    public function test_recalculate_upsert_is_idempotent_and_decimal_height_accepted(): void
    {
        $user = User::factory()->create(['onboarding_completed' => false]);

        // Tinggi badan desimal 165.5 diterima tanpa error validation.integer
        $this->actingAs($user)->post('/onboarding', [
            'dob' => '2000-03-15',
            'sex' => 'P',
            'weight_kg' => 54.5,
            'height_cm' => 165.5,
            'rhr' => '',
            'level' => 'Pemula',
            'sports' => ['Lari'],
            'weekly_target' => 3,
            'goal' => 'Menjaga kebugaran',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(165.5, $user->fresh()->height_cm);

        // Panggil recalculate berkali-kali pada hari sama -> tetap 1 row tanpa error duplicate
        $service = app(\App\Services\FuzzyCoachService::class);
        $service->recalculateForUser($user);
        $service->recalculateForUser($user);
        $this->assertSame(1, $user->coachingRecommendations()->count());
    }

    public function test_forgot_password_does_not_leak_unregistered_email(): void
    {
        $res = $this->post(route('password.email'), [
            'email' => 'tidak.terdaftar@example.com',
        ]);

        $res->assertSessionHas('status');
        $res->assertSessionDoesntHaveErrors();
        $this->assertStringNotContainsString('laravel.log', (string) session('status'));
    }

    public function test_old_heavy_streak_expires_after_4_rest_days(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);
        $today = Carbon::today('Asia/Jakarta');

        // 3 hari berat pada 6, 5, 4 hari lalu -> sudah istirahat 4 hari penuh
        foreach ([6, 5, 4] as $d) {
            WorkoutLog::create([
                'user_id' => $user->id,
                'workout_date' => $today->copy()->subDays($d)->toDateString(),
                'sport_type' => 'Lari',
                'duration_min' => 40,
                'rpe' => 8,
                'sleep_quality' => 7,
            ]);
        }

        $rec = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);
        $this->assertFalse($rec->fuzzy_trace_json['safety_flags']['heavy_rpe_streak']);
    }

    public function test_simulator_inherits_current_user_guardrails_on_initial_load(): void
    {
        $user = User::factory()->create([
            'onboarding_completed' => true,
            'level' => 'Menengah',
        ]);
        $today = Carbon::today('Asia/Jakarta');

        // Buat 2 hari tidur buruk berturut-turut sehingga pengaman menurunkan zona ke EASY
        foreach ([1, 0] as $d) {
            WorkoutLog::create([
                'user_id' => $user->id,
                'workout_date' => $today->copy()->subDays($d)->toDateString(),
                'sport_type' => 'Lari',
                'duration_min' => 25,
                'rpe' => 4,
                'sleep_quality' => 3,
            ]);
        }

        $rec = app(\App\Services\FuzzyCoachService::class)->recalculateForUser($user, $today);
        $this->assertSame('EASY', $rec->zone);

        $simPage = $this->actingAs($user)->get('/simulasi-fuzzy');
        $simPage->assertOk();
        $simPage->assertSee('ZONA EASY');
    }

    public function test_dashboard_sport_filter_acwr_meter_and_compact_pagination(): void
    {
        $this->post('/login/demo');

        // Dashboard menampilkan meteran ACWR & paginasi 10 sesi (14 sesi -> 2 halaman)
        $dash = $this->get('/dashboard');
        $dash->assertOk();
        $dash->assertSee('acwr-track');
        $dash->assertSee('Menampilkan 1–10 dari 14 sesi');

        // Filter olahraga Futsal
        $filtered = $this->get('/dashboard?sport=Futsal');
        $filtered->assertOk();
        $filtered->assertSee('Futsal');
        $filtered->assertSee('Menampilkan 1–2 dari 2 sesi');

        // Catat latihan memakai label "Rasio lonjakan beban" & mobile sticky preview
        $this->get('/catat-latihan')
            ->assertOk()
            ->assertSee('Rasio lonjakan beban')
            ->assertDontSee('Rasio risiko cedera')
            ->assertSee('mobile-sticky-preview');
    }

    public function test_account_security_email_requires_password_change_password_and_delete_account(): void
    {
        $user = User::factory()->create([
            'email' => 'akun@example.com',
            'password' => 'password123',
            'onboarding_completed' => true,
            'level' => 'Menengah',
            'dob' => '1999-01-01',
            'sex' => 'L',
            'weight_kg' => 68,
            'height_cm' => 172,
            'sports_json' => ['Lari'],
            'weekly_target' => 4,
            'goal' => 'Menjaga kebugaran',
        ]);

        // Ganti email tanpa kata sandi saat ini ditolak
        $this->actingAs($user)->put('/profil', [
            'name' => $user->name,
            'email' => 'baru@example.com',
            'dob' => '1999-01-01',
            'sex' => 'L',
            'weight_kg' => 68,
            'height_cm' => 172,
            'level' => 'Menengah',
            'sports' => ['Lari'],
            'weekly_target' => 4,
            'goal' => 'Menjaga kebugaran',
        ])->assertSessionHasErrors('current_password');

        // Ganti kata sandi berhasil
        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertRedirect(route('profile.edit'));

        // Hapus akun permanen berhasil
        $this->actingAs($user)->delete(route('profile.destroy'), [
            'delete_password' => 'newpass1234',
            'confirm_delete' => 'HAPUS AKUN',
        ])->assertRedirect(route('landing'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_registration_rate_limit_and_local_chartjs_asset(): void
    {
        $this->assertFileExists(public_path('js/chart.umd.min.js'));

        $this->post('/login/demo');
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('/js/chart.umd.min.js')
            ->assertDontSee('cdn.jsdelivr.net');

        $this->post('/logout');

        // 5 pendaftaran berhasil, ke-6 dibatasi RateLimiter
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/register', [
                'name' => "User {$i}",
                'email' => "reg{$i}@example.com",
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect(route('onboarding.show'));
            $this->post('/logout');
        }

        $blocked = $this->post('/register', [
            'name' => 'User 6',
            'email' => 'reg6@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $blocked->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak pendaftaran', session('errors')->first('email'));
    }

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $res = $this->get('/');
        $res->assertOk();
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $res->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $res->assertHeaderMissing('Strict-Transport-Security');

        // Saat diakses melalui HTTPS, HSTS wajib dikirim
        $httpsRes = $this->get('https://localhost/');
        $httpsRes->assertOk();
        $httpsRes->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_custom_indonesian_error_pages_render_for_404_and_403(): void
    {
        $this->get('/halaman-tidak-ditemukan-xyz')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda');

        config(['app.demo_login_enabled' => false]);
        $this->post('/login/demo')
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }
}
