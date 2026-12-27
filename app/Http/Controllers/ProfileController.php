<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request, FuzzyCoachService $fuzzy): View
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');

        $rec = $fuzzy->getCurrentRecommendation($user, $today);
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
            'rhr' => $data['rhr'] ?? null,
            'level' => $data['level'],
            'sports_json' => array_values($data['sports']),
            'weekly_target' => $data['weekly_target'],
            'goal' => $data['goal'],
            'preferences_json' => [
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
            fputcsv($out, ['Tanggal', 'Olahraga', 'Durasi (mnt)', 'Intensitas', 'Tidur', 'Beban (poin)', 'Catatan']);

            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->workout_date->toDateString(),
                    $this->sanitizeCsvCell($log->sport_type),
                    $log->duration_min,
                    $log->rpe,
                    $log->sleep_quality,
                    $log->session_load,
                    $this->sanitizeCsvCell($log->notes ?? ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah CSV formula injection (=, +, -, @, tab, CR) saat dibuka di spreadsheet.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $trimmed = ltrim($value, " \t\r\n");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        if (in_array($value[0], ["\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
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

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return redirect()->route('profile.edit')
            ->with('toast', 'Kata sandi berhasil diperbarui.');
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        $request->validateWithBag('accountDelete', [
            'delete_password' => ['required', 'current_password:web'],
            'confirm_delete' => ['required', 'in:HAPUS AKUN'],
        ], [
            'delete_password.required' => 'Masukkan kata sandi untuk konfirmasi penghapusan akun.',
            'delete_password.current_password' => 'Kata sandi tidak sesuai.',
            'confirm_delete.required' => 'Ketik HAPUS AKUN untuk konfirmasi.',
            'confirm_delete.in' => 'Ketik HAPUS AKUN secara persis untuk konfirmasi.',
        ]);

        /** @var User $user */
        $user = $request->user();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $user->delete();

        return redirect()->route('landing')
            ->with('toast', 'Akun beserta seluruh data latihanmu telah dihapus permanen.');
    }
}
