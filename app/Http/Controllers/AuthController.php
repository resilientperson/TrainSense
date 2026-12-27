<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = $request->user();
        if (! $user->onboarding_completed) {
            return redirect()->route('onboarding.show');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function loginDemo(Request $request): RedirectResponse
    {
        $demo = User::where('email', 'raka.pratama@mail.com')->first();

        if (! $demo) {
            app(DemoUserSeeder::class)->run();
            $demo = User::where('email', 'raka.pratama@mail.com')->firstOrFail();
        }

        Auth::login($demo, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('toast', 'Masuk sebagai akun demo Raka Pratama.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => trim($request->validated('name')),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'level' => 'Menengah',
            'preferences_json' => User::DEFAULT_PREFERENCES,
            'onboarding_completed' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('onboarding.show')
            ->with('toast', 'Akun berhasil dibuat. Lengkapi profil awalmu.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')
            ->with('toast', 'Kamu telah keluar dari TrainSense.');
    }
}
