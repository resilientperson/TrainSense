<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today('Asia/Jakarta');

        $user = User::updateOrCreate(
            ['email' => 'raka.pratama@mail.com'],
            [
                'name' => 'Raka Pratama',
                'password' => Hash::make('password'),
                'level' => 'Menengah',
                'dob' => '1999-04-12',
                'sex' => 'L',
                'weight_kg' => 68.0,
                'height_cm' => 172,
                'rhr' => 62,
                'sports_json' => ['Lari', 'Gym', 'Sepeda', 'Futsal'],
                'weekly_target' => 4,
                'goal' => 'Persiapan lomba 10K',
                'preferences_json' => [
                    'remind' => true,
                    'remind_time' => '20:00',
                    'acwr_alert' => true,
                    'weekly_summary' => false,
                    'sleep_factor' => true,
                ],
                'onboarding_completed' => true,
            ]
        );

        // Bersihkan log lama agar seeder bersifat idempoten
        $user->workoutLogs()->delete();
        $user->coachingRecommendations()->delete();

        // 14 sesi realistis selama 28 hari terakhir (umur data = 27 + 1 = 28 hari):
        // - 4 sesi dalam 7 hari terakhir = 360 + 420 + 300 + 480 = 1.560 AU
        // - 10 sesi hari ke-8 s/d ke-28 = 3.315 AU
        // - Total 28 hari = 4.875 AU => chronic = 1.218,75 AU => ACWR = 1.28
        // - Sesi terbaru: 40 mnt, RPE 9, Tidur 6 => Kelelahan = 0.6*9 + 0.4*(10-6) = 7.0 => Skor Kesiapan = 48.9 (ZONA EASY)
        $sessions = [
            // 7 hari terakhir (1.560 AU)
            ['days_ago' => 0,  'sport' => 'Lari',   'dur' => 40, 'rpe' => 9, 'sleep' => 6, 'notes' => 'Tempo run 8 km di lintasan, betis kanan sedikit kencang'],
            ['days_ago' => 1,  'sport' => 'Gym',    'dur' => 60, 'rpe' => 7, 'sleep' => 7, 'notes' => 'Latihan kekuatan kaki & core: squat, lunges, plank'],
            ['days_ago' => 3,  'sport' => 'Sepeda', 'dur' => 50, 'rpe' => 6, 'sleep' => 8, 'notes' => 'Gowes pagi zona aerobik rute datar 20 km'],
            ['days_ago' => 5,  'sport' => 'Futsal', 'dur' => 60, 'rpe' => 8, 'sleep' => 7, 'notes' => 'Sparring malam bareng tim kantor, intensitas tinggi'],

            // Minggu ke-2 s/d ke-4 (3.315 AU)
            ['days_ago' => 7,  'sport' => 'Lari',   'dur' => 40, 'rpe' => 6, 'sleep' => 7, 'notes' => 'Easy run 6 km untuk jaga ritme mingguan'],
            ['days_ago' => 9,  'sport' => 'Gym',    'dur' => 55, 'rpe' => 7, 'sleep' => 8, 'notes' => 'Upper body & stabilitas bahu'],
            ['days_ago' => 11, 'sport' => 'Sepeda', 'dur' => 70, 'rpe' => 5, 'sleep' => 7, 'notes' => 'Endurance ride akhir pekan santai'],
            ['days_ago' => 13, 'sport' => 'Lari',   'dur' => 45, 'rpe' => 7, 'sleep' => 6, 'notes' => 'Interval 6x400m istirahat 90 detik'],
            ['days_ago' => 15, 'sport' => 'Futsal', 'dur' => 60, 'rpe' => 8, 'sleep' => 6, 'notes' => 'Pertandingan 2x30 menit tempo cepat'],
            ['days_ago' => 17, 'sport' => 'Gym',    'dur' => 50, 'rpe' => 6, 'sleep' => 8, 'notes' => 'Full body maintenance dan mobilitas pinggul'],
            ['days_ago' => 19, 'sport' => 'Lari',   'dur' => 50, 'rpe' => 7, 'sleep' => 7, 'notes' => 'Progression run 8 km'],
            ['days_ago' => 21, 'sport' => 'Sepeda', 'dur' => 60, 'rpe' => 6, 'sleep' => 8, 'notes' => 'Latihan cadence 85-90 rpm'],
            ['days_ago' => 23, 'sport' => 'Gym',    'dur' => 45, 'rpe' => 7, 'sleep' => 7, 'notes' => 'Strength circuit lower body'],
            ['days_ago' => 27, 'sport' => 'Lari',   'dur' => 44, 'rpe' => 5, 'sleep' => 8, 'notes' => 'Jogging pemulihan sore di taman'],
        ];

        foreach ($sessions as $item) {
            WorkoutLog::create([
                'user_id' => $user->id,
                'workout_date' => $today->copy()->subDays($item['days_ago'])->toDateString(),
                'sport_type' => $item['sport'],
                'duration_min' => $item['dur'],
                'rpe' => $item['rpe'],
                'sleep_quality' => $item['sleep'],
                'notes' => $item['notes'],
            ]);
        }

        app(FuzzyCoachService::class)->recalculateForUser($user, $today);
    }
}
