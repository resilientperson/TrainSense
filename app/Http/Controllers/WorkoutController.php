<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkoutRequest;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        $initialPreview = $fuzzy->previewWorkoutForUser($user, [
            'sport_type' => old('sport_type', 'Lari'),
            'workout_date' => old('workout_date', $today->toDateString()),
            'duration_min' => (int) old('duration_min', 45),
            'rpe' => (int) old('rpe', 7),
            'sleep_quality' => (int) old('sleep_quality', 7),
        ], $today);

        return view('workouts.create', [
            'user' => $user,
            'sportTypes' => WorkoutLog::SPORT_TYPES,
            'weekSessions' => $weekSessions,
            'base7d' => $base7d,
            'initialPreview' => $initialPreview,
            'todayIso' => $today->toDateString(),
            'weekRangeLabel' => $start7d->copy()->locale('id')->translatedFormat('j') . '–' . $today->copy()->locale('id')->translatedFormat('j M Y'),
        ]);
    }

    public function preview(Request $request, FuzzyCoachService $fuzzy): JsonResponse
    {
        $today = Carbon::today('Asia/Jakarta');

        $data = $request->validate([
            'sport_type' => ['required', Rule::in(WorkoutLog::SPORT_TYPES)],
            'workout_date' => ['required', 'date', 'before_or_equal:' . $today->toDateString()],
            'duration_min' => ['required', 'integer', 'min:5', 'max:300'],
            'rpe' => ['required', 'integer', 'min:1', 'max:10'],
            'sleep_quality' => ['required', 'integer', 'min:1', 'max:10'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $excludeId = isset($data['exclude_id']) ? (int) $data['exclude_id'] : null;

        return response()->json(
            $fuzzy->previewWorkoutForUser($user, $data, $today, $excludeId)
        );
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
            ->with('toast', "Sesi {$workout->sport_type} {$workout->duration_min} mnt tersimpan · {$fmtLoad} poin");
    }

    public function edit(Request $request, WorkoutLog $workout, FuzzyCoachService $fuzzy): View
    {
        if ($workout->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin mengubah sesi ini.');
        }

        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');

        $initialPreview = $fuzzy->previewWorkoutForUser($user, [
            'sport_type' => old('sport_type', $workout->sport_type),
            'workout_date' => old('workout_date', $workout->workout_date->toDateString()),
            'duration_min' => (int) old('duration_min', $workout->duration_min),
            'rpe' => (int) old('rpe', $workout->rpe),
            'sleep_quality' => (int) old('sleep_quality', $workout->sleep_quality),
        ], $today, $workout->id);

        return view('workouts.edit', [
            'user' => $user,
            'workout' => $workout,
            'sportTypes' => WorkoutLog::SPORT_TYPES,
            'initialPreview' => $initialPreview,
            'todayIso' => $today->toDateString(),
        ]);
    }

    public function update(StoreWorkoutRequest $request, WorkoutLog $workout, FuzzyCoachService $fuzzy): RedirectResponse
    {
        if ($workout->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin mengubah sesi ini.');
        }

        $data = $request->validated();
        $workout->update([
            'workout_date' => $data['workout_date'],
            'sport_type' => $data['sport_type'],
            'duration_min' => $data['duration_min'],
            'rpe' => $data['rpe'],
            'sleep_quality' => $data['sleep_quality'],
            'notes' => $data['notes'] ?? null,
        ]);

        $fuzzy->recalculateForUser($request->user());

        $fmtLoad = number_format($workout->session_load, 0, ',', '.');

        return redirect()->route('dashboard')
            ->with('toast', "Sesi {$workout->sport_type} diperbarui ({$fmtLoad} poin) dan kesiapan dihitung ulang.");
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
