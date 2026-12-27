<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FuzzyCoachService $fuzzy): View
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');

        $recommendation = $user->latestRecommendation;
        if (! $recommendation) {
            $recommendation = $fuzzy->recalculateForUser($user, $today);
        }

        $start7d = $today->copy()->subDays(6);
        $logs7d = $user->workoutLogs()
            ->whereDate('workout_date', '>=', $start7d->toDateString())
            ->whereDate('workout_date', '<=', $today->toDateString())
            ->get()
            ->groupBy(fn ($log) => $log->workout_date->toDateString());

        $dayMap = [
            0 => 'Min',
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
        ];

        $weekBars = [];
        $maxVal = 0;
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $key = $d->toDateString();
            $val = isset($logs7d[$key]) ? (int) $logs7d[$key]->sum('session_load') : 0;
            if ($val > $maxVal) {
                $maxVal = $val;
            }
            $weekBars[] = [
                'day' => $dayMap[$d->dayOfWeek],
                'value' => $val,
                'today' => $i === 0,
                'date' => $key,
            ];
        }

        $chartMax = max(600, (int) (ceil($maxVal / 200) * 200));

        $sessions = $user->workoutLogs()
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->paginate(4)
            ->withQueryString();

        $latestLog = $user->workoutLogs()
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->first();

        $levelRange = $fuzzy->getLevelRange($user->level ?? 'Menengah');
        $safety = $recommendation->fuzzy_trace_json['safety_flags'] ?? [
            'acwr_status' => $recommendation->acwr > 1.5 ? 'danger' : ($recommendation->acwr > 1.3 ? 'warn' : 'safe'),
            'acwr_label' => $recommendation->acwr > 1.5 ? 'Bahaya (>1.50)' : ($recommendation->acwr > 1.3 ? 'Waspada' : 'Aman'),
            'poor_sleep_streak' => false,
            'heavy_rpe_streak' => false,
            'override_applied' => false,
        ];

        return view('dashboard.index', [
            'user' => $user,
            'rec' => $recommendation,
            'weekBars' => $weekBars,
            'chartMax' => $chartMax,
            'sessions' => $sessions,
            'latestLog' => $latestLog,
            'levelRange' => $levelRange,
            'safety' => $safety,
            'todayLabel' => $today->copy()->locale('id')->translatedFormat('l, j F Y'),
            'tomorrowLabel' => $today->copy()->addDay()->locale('id')->translatedFormat('l, j F Y'),
            'weekRangeLabel' => $start7d->copy()->locale('id')->translatedFormat('j') . '–' . $today->copy()->locale('id')->translatedFormat('j M Y'),
            'todayIso' => $today->toDateString(),
        ]);
    }
}
