<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FuzzySimulationController extends Controller
{
    public function index(Request $request, FuzzyCoachService $fuzzy): View
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');

        $rec = $fuzzy->getCurrentRecommendation($user, $today);
        $level = $user->level ?? 'Menengah';
        $levelRange = $fuzzy->getEffectiveRangeForUser($user);
        $trace = $rec->fuzzy_trace_json ?? [];
        $currentFlags = $trace['safety_flags'] ?? [];
        $currentInputs = $trace['inputs'] ?? [];

        $initialResult = $fuzzy->evaluate(
            (float) $rec->acute_load_7d,
            (float) $rec->acwr,
            (float) $rec->fatigue_index,
            $level,
            [
                'no_data' => (bool) ($currentFlags['no_data'] ?? false),
                'long_break' => (bool) ($currentFlags['long_break'] ?? false),
                'days_since_last' => $currentInputs['days_since_last'] ?? null,
                'acwr_ready' => (bool) ($currentFlags['acwr_ready'] ?? true),
                'data_age_days' => $currentInputs['data_age_days'] ?? FuzzyCoachService::MIN_DATA_DAYS_FOR_ACWR,
                'poor_sleep_streak' => (bool) ($currentFlags['poor_sleep_streak'] ?? false),
                'heavy_rpe_streak' => (bool) ($currentFlags['heavy_rpe_streak'] ?? false),
            ],
            null,
            $levelRange,
            [
                'goal' => $user->goal,
                'weekly_target' => $user->weekly_target,
            ]
        );

        return view('fuzzy.index', [
            'user' => $user,
            'rec' => $rec,
            'levelRange' => $levelRange,
            'initialResult' => $initialResult,
            'curves' => $this->curveDefinitions($levelRange),
        ]);
    }

    public function simulate(Request $request, FuzzyCoachService $fuzzy): JsonResponse
    {
        $data = $request->validate([
            'acute_load_7d' => ['required', 'numeric', 'min:0', 'max:3000'],
            'acwr' => ['required', 'numeric', 'min:0.4', 'max:2.0'],
            'fatigue_index' => ['required', 'numeric', 'min:0', 'max:10'],
            'apply_current_guardrails' => ['nullable', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $level = $user->level ?? 'Menengah';
        $levelRange = $fuzzy->getEffectiveRangeForUser($user);

        $safetyFlags = [];
        if ($request->boolean('apply_current_guardrails')) {
            $rec = $fuzzy->getCurrentRecommendation($user, Carbon::today('Asia/Jakarta'));
            $trace = $rec->fuzzy_trace_json ?? [];
            $flags = $trace['safety_flags'] ?? [];
            $safetyFlags = [
                'poor_sleep_streak' => (bool) ($flags['poor_sleep_streak'] ?? false),
                'heavy_rpe_streak' => (bool) ($flags['heavy_rpe_streak'] ?? false),
                'long_break' => (bool) ($flags['long_break'] ?? false),
                'days_since_last' => $trace['inputs']['days_since_last'] ?? null,
            ];
        }

        $result = $fuzzy->evaluate(
            (float) $data['acute_load_7d'],
            (float) $data['acwr'],
            (float) $data['fatigue_index'],
            $level,
            $safetyFlags,
            null,
            $levelRange
        );

        return response()->json($result);
    }

    /**
     * Titik koordinat poligon fungsi keanggotaan dari server agar frontend hanya merender SVG.
     *
     * @param  array{0: int, 1: int}  $levelRange
     */
    private function curveDefinitions(array $levelRange): array
    {
        [$lo, $hi] = $levelRange;

        return [
            'load' => [
                'min' => 0,
                'max' => 3000,
                'ticks' => [0, 1000, 2000, 3000],
                'sets' => [
                    ['name' => 'Rendah', 'points' => [[0, 1], [max(0, $lo - 400), 1], [$lo + 200, 0], [3000, 0]]],
                    ['name' => 'Menengah', 'points' => [[0, 0], [max(0, $lo - 300), 0], [$lo, 1], [$hi, 1], [min(3000, $hi + 300), 0], [3000, 0]]],
                    ['name' => 'Tinggi', 'points' => [[0, 0], [$hi, 0], [min(3000, $hi + 600), 1], [3000, 1]]],
                ],
            ],
            'acwr' => [
                'min' => 0.4,
                'max' => 2.0,
                'ticks' => [0.4, 0.8, 1.2, 1.6, 2.0],
                'sets' => [
                    ['name' => 'Rendah', 'points' => [[0.4, 1], [0.6, 1], [0.9, 0], [2.0, 0]]],
                    ['name' => 'Aman', 'points' => [[0.4, 0], [0.7, 0], [0.8, 1], [1.2, 1], [1.4, 0], [2.0, 0]]],
                    ['name' => 'Tinggi', 'points' => [[0.4, 0], [1.2, 0], [1.5, 1], [2.0, 1]]],
                ],
            ],
            'fat' => [
                'min' => 0,
                'max' => 10,
                'ticks' => [0, 2.5, 5, 7.5, 10],
                'sets' => [
                    ['name' => 'Rendah', 'points' => [[0, 1], [3, 1], [5, 0], [10, 0]]],
                    ['name' => 'Sedang', 'points' => [[0, 0], [3, 0], [5.5, 1], [8, 0], [10, 0]]],
                    ['name' => 'Tinggi', 'points' => [[0, 0], [6, 0], [9, 1], [10, 1]]],
                ],
            ],
            'output' => [
                'R' => ['name' => 'Rendah', 'points' => [[0, 1], [20, 1], [60, 0], [100, 0]]],
                'S' => ['name' => 'Sedang', 'points' => [[0, 1], [43, 1], [55, 0], [100, 0]]],
                'T' => ['name' => 'Tinggi', 'points' => [[0, 0], [60, 0], [95, 1], [100, 1]]],
            ],
        ];
    }
}
