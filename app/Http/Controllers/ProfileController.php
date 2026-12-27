<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request, FuzzyCoachService $fuzzy): View
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');

        $rec = $user->latestRecommendation ?? $fuzzy->recalculateForUser($user, $today);
        $totalSessions = $user->workoutLogs()->count();

        return view('profile.edit', [
            'user' => $user,
            'acuteLoad7d' => (int) $rec->acute_load_7d,
            'totalSessions' => $totalSessions,
            'sportTypes' => WorkoutLog::SPORT_TYPES,
            'prefs' => $user->preferences,
        ]);
    }

    public function update(UpdateProfileRequest $request, FuzzyCoachService $fuzzy): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'name' => trim($data['name']),
            'email' => $data['email'],
            'dob' => $data['dob'],
            'sex' => $data['sex'],
            'weight_kg' => $data['weight_kg'],
            'height_cm' => $data['height_cm'],
            'rhr' => $data['rhr'],
            'level' => $data['level'],
            'sports_json' => array_values($data['sports']),
            'weekly_target' => $data['weekly_target'],
            'goal' => $data['goal'],
            'preferences_json' => [
                'remind' => $request->boolean('remind'),
                'remind_time' => $data['remind_time'] ?? '20:00',
                'acwr_alert' => $request->boolean('acwr_alert'),
                'weekly_summary' => $request->boolean('weekly_summary'),
                'sleep_factor' => $request->boolean('sleep_factor'),
            ],
        ]);

        $fuzzy->recalculateForUser($user);

        return redirect()->route('profile.edit')
            ->with('toast', 'Profil disimpan. Skor kesiapan telah dihitung ulang.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $logs = $user->workoutLogs()
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->get();

        $filename = 'trainsense-riwayat-latihan.csv';

        return response()->streamDownload(function () use ($logs): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Olahraga', 'Durasi (mnt)', 'RPE', 'Tidur', 'Beban (AU)', 'Catatan']);

            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->workout_date->toDateString(),
                    $log->sport_type,
                    $log->duration_min,
                    $log->rpe,
                    $log->sleep_quality,
                    $log->session_load,
                    $log->notes ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function resetData(Request $request, FuzzyCoachService $fuzzy): RedirectResponse
    {
        if (trim((string) $request->input('confirm_text')) !== 'HAPUS') {
            return back()->with('toast', 'Konfirmasi tidak sesuai. Ketik HAPUS untuk mengatur ulang data.');
        }

        /** @var User $user */
        $user = $request->user();
        $user->workoutLogs()->delete();
        $user->coachingRecommendations()->delete();

        $fuzzy->recalculateForUser($user);

        return redirect()->route('profile.edit')
            ->with('toast', 'Semua data latihan telah dihapus. Skor kesiapan dihitung ulang dari nol.');
    }
}
