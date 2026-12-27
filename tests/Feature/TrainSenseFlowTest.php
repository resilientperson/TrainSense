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
}
