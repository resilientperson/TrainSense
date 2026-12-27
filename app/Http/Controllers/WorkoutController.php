<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkoutRequest;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkoutController extends Controller
{
    public function create(Request $request, FuzzyCoachService $fuzzy): View
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');
        $start7d = $today->copy()->subDays(6);
        $start28d = $today->copy()->subDays(27);

        $weekSessions = $user->workoutLogs()
            ->whereDate('workout_date', '>=', $start7d->toDateString())
            ->whereDate('workout_date', '<=', $today->toDateString())
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->get();

        $base7d = (int) $weekSessions->sum('session_load');
        $total28d = (int) $user->workoutLogs()
            ->whereDate('workout_date', '>=', $start28d->toDateString())
            ->whereDate('workout_date', '<=', $today->toDateString())
            ->sum('session_load');

        [$lo, $hi] = $fuzzy->getLevelRange($user->level ?? 'Menengah');
        $chronic28d = $total28d > 0 ? round($total28d / 4, 2) : (($lo + $hi) / 2);

        return view('workouts.create', [
            'user' => $user,
            'sportTypes' => WorkoutLog::SPORT_TYPES,
            'weekSessions' => $weekSessions,
            'base7d' => $base7d,
            'chronic28d' => $chronic28d,
            'todayIso' => $today->toDateString(),
            'weekRangeLabel' => $start7d->copy()->locale('id')->translatedFormat('j') . '–' . $today->copy()->locale('id')->translatedFormat('j M Y'),
        ]);
    }

    public function store(StoreWorkoutRequest $request, FuzzyCoachService $fuzzy): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $workout = $user->workoutLogs()->create([
            'workout_date' => $data['workout_date'],
            'sport_type' => $data['sport_type'],
            'duration_min' => $data['duration_min'],
            'rpe' => $data['rpe'],
            'sleep_quality' => $data['sleep_quality'],
            'notes' => $data['notes'] ?? null,
        ]);

        $fuzzy->recalculateForUser($user);

        $fmtLoad = number_format($workout->session_load, 0, ',', '.');

        return redirect()->route('workouts.create')
            ->with('new_workout_id', $workout->id)
            ->with('toast', "Sesi {$workout->sport_type} {$workout->duration_min} mnt tersimpan · {$fmtLoad} AU");
    }

    public function destroy(Request $request, WorkoutLog $workout, FuzzyCoachService $fuzzy): RedirectResponse
    {
        if ($workout->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin menghapus sesi ini.');
        }

        $label = "{$workout->sport_type} (" . $workout->workout_date->locale('id')->translatedFormat('j M Y') . ')';
        $workout->delete();

        $fuzzy->recalculateForUser($request->user());

        return back()->with('toast', "Sesi {$label} dihapus dan kesiapan dihitung ulang.");
    }
}
