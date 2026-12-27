<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FuzzyCoachService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FuzzySimulationController extends Controller
{
    public function index(Request $request, FuzzyCoachService $fuzzy): View
    {
        /** @var User $user */
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta');

        $rec = $user->latestRecommendation ?? $fuzzy->recalculateForUser($user, $today);
        $levelRange = $fuzzy->getLevelRange($user->level ?? 'Menengah');

        return view('fuzzy.index', [
            'user' => $user,
            'rec' => $rec,
            'levelRange' => $levelRange,
        ]);
    }
}
