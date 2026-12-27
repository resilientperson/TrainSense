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
        $acwrReady = (bool) ($trace['inputs']['acwr_ready'] ?? true);

        $initialResult = $fuzzy->evaluate(
            (float) $rec->acute_load_7d,
            (float) $rec->acwr,
            (float) $rec->fatigue_index,
            $level,
            ['acwr_ready' => $acwrReady],
            null,
            $levelRange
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
        ]);

        /** @var User $user */
        $user = $request->user();
        $level = $user->level ?? 'Menengah';
        $levelRange = $fuzzy->getEffectiveRangeForUser($user);

        $result = $fuzzy->evaluate(
            (float) $data['acute_load_7d'],
            (float) $data['acwr'],
            (float) $data['fatigue_index'],
            $level,
            [],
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
                'S' => ['name' => 'Sedang', 'points' => [[0, 0], [38, 0], [68.5, 1], [100, 1]]],
                'T' => ['name' => 'Tinggi', 'points' => [[0, 0], [60, 0], [95, 1], [100, 1]]],
            ],
        ];
    }
}
