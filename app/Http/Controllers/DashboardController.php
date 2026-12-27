<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkoutLog;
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

        $recommendation = $fuzzy->getCurrentRecommendation($user, $today);

        $start7d = $today->copy()->subDays(6);
        $rawLogs7d = $user->workoutLogs()
            ->whereDate('workout_date', '>=', $start7d->toDateString())
            ->whereDate('workout_date', '<=', $today->toDateString())
            ->get();
        $sessionsCount7d = $rawLogs7d->count();
        $logs7d = $rawLogs7d->groupBy(fn ($log) => $log->workout_date->toDateString());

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

        // Tren 28 hari terakhir (dikelompokkan per 7 hari = 4 minggu)
        $start28d = $today->copy()->subDays(27);
        $logs28d = $user->workoutLogs()
            ->whereDate('workout_date', '>=', $start28d->toDateString())
            ->whereDate('workout_date', '<=', $today->toDateString())
            ->get();

        $monthBars = [];
        $maxWeekVal = 0;
        for ($w = 3; $w >= 0; $w--) {
            $wEnd = $today->copy()->subDays($w * 7);
            $wStart = $wEnd->copy()->subDays(6);
            $val = (int) $logs28d->filter(
                fn ($l) => $l->workout_date->between($wStart, $wEnd)
            )->sum('session_load');
            if ($val > $maxWeekVal) {
                $maxWeekVal = $val;
            }
            $monthBars[] = [
                'label' => $w === 0 ? 'Minggu Ini' : $wStart->copy()->locale('id')->translatedFormat('j M'),
                'value' => $val,
                'current' => $w === 0,
            ];
        }
        $monthChartMax = max(2000, (int) (ceil($maxWeekVal / 500) * 500));

        $selectedSport = $request->query('sport');
        if (! in_array($selectedSport, WorkoutLog::SPORT_TYPES, true)) {
            $selectedSport = null;
        }

        $sessionsQuery = $user->workoutLogs()
            ->orderByDesc('workout_date')
            ->orderByDesc('id');
        if ($selectedSport) {
            $sessionsQuery->where('sport_type', $selectedSport);
        }

        $sessions = $sessionsQuery
            ->paginate(10)
            ->withQueryString();

        $latestLog = $user->workoutLogs()
            ->orderByDesc('workout_date')
            ->orderByDesc('id')
            ->first();

        $levelRange = $fuzzy->getEffectiveRangeForUser($user);
        $safety = $recommendation->fuzzy_trace_json['safety_flags'] ?? [
            'acwr_status' => $recommendation->acwr > 1.5 ? 'danger' : ($recommendation->acwr > 1.3 ? 'warn' : 'safe'),
            'acwr_label' => $recommendation->acwr > 1.5 ? 'Bahaya (>1.50)' : ($recommendation->acwr > 1.3 ? 'Waspada' : 'Aman'),
            'poor_sleep_streak' => false,
            'heavy_rpe_streak' => false,
            'override_applied' => false,
        ];

        $hour = Carbon::now('Asia/Jakarta')->hour;
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $firstName = explode(' ', trim($user->name ?: 'Atlet'))[0];

        return view('dashboard.index', [
            'user' => $user,
            'greeting' => $greeting,
            'firstName' => $firstName,
            'sessionsCount7d' => $sessionsCount7d,
            'weeklyTarget' => (int) ($user->weekly_target ?: 4),
            'rec' => $recommendation,
            'weekBars' => $weekBars,
            'chartMax' => $chartMax,
            'monthBars' => $monthBars,
            'monthChartMax' => $monthChartMax,
            'monthRangeLabel' => $start28d->copy()->locale('id')->translatedFormat('j M') . '–' . $today->copy()->locale('id')->translatedFormat('j M Y'),
            'sessions' => $sessions,
            'sportTypes' => WorkoutLog::SPORT_TYPES,
            'selectedSport' => $selectedSport,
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
