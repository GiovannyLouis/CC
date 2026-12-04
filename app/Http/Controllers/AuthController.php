<?php

namespace App\Http\Controllers;

use App\Services\SupabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly SupabaseService $supabaseService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        try {
            if (Auth::attempt($credentials)) {
                $request->session()->regenerate();
                return redirect()->intended(route('face-blur.index'));
            }

            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        } catch (Throwable $e) {
            return back()
                ->withErrors(['email' => 'Login error: ' . $e->getMessage()])
                ->onlyInput('email');
        }
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:2', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $email = strtolower(trim($validated['email']));

        try {
            if ($this->supabaseService->findUserByEmail($email) !== null) {
                return back()
                    ->withErrors(['email' => 'This email is already registered.'])
                    ->withInput($request->only('username', 'email'));
            }

            $user = $this->supabaseService->createUser(
                email: $email,
                username: $validated['username'],
                hashedPassword: Hash::make($validated['password']),
            );

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('profile.show')
                ->with('status', 'Account created! Upload your reference face below for Smart Auto-Blur.');
        } catch (Throwable $e) {
            return back()
                ->withErrors(['email' => $e->getMessage()])
                ->withInput($request->only('username', 'email'));
        }
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}