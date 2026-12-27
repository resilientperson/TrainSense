<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingRequest;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\FuzzyCoachService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->onboarding_completed) {
            return redirect()->route('dashboard');
        }

        return view('onboarding.index', [
            'user' => $user,
            'sportTypes' => WorkoutLog::SPORT_TYPES,
        ]);
    }

    public function store(OnboardingRequest $request, FuzzyCoachService $fuzzy): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'dob' => $data['dob'],
            'sex' => $data['sex'],
            'weight_kg' => $data['weight_kg'],
            'height_cm' => $data['height_cm'],
            'rhr' => $data['rhr'] ?? null,
            'level' => $data['level'],
            'sports_json' => array_values($data['sports']),
            'weekly_target' => $data['weekly_target'],
            'goal' => $data['goal'],
            'preferences_json' => $user->preferences,
            'onboarding_completed' => true,
        ]);

        $fuzzy->recalculateForUser($user);

        return redirect()->route('dashboard')
            ->with('toast', 'Profil awal tersimpan! TrainSense siap memantau latihanmu.');
    }
}
