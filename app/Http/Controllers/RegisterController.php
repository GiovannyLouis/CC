<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationConfirmation;
use App\Services\SupabaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RegisterController extends Controller
{
    public function showForm()
    {
        if (session()->has('supabase_access_token')) {
            return redirect()->route('game.index');
        }

        return view('register');
    }

    public function submitForm(Request $request, SupabaseService $supabase)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[a-zA-Z0-9_]+$/'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'username.regex' => 'Username may only contain letters, numbers, and underscores.',
        ]);

        if ($supabase->isUsernameTaken($validated['username'])) {
            return back()
                ->withInput()
                ->withErrors(['username' => 'This username is already taken. Please choose another one.']);
        }

        $result = $supabase->createConfirmedUser(
            $validated['email'],
            $validated['password'],
            $validated['username']
        );

        if (! $result['success']) {
            return back()
                ->withInput()
                ->withErrors(['email' => $result['message']]);
        }

        $createdUser = $result['user'];

        // Send Purelymail notification email without blocking registration
        try {
            Mail::to($validated['email'])->send(new RegistrationConfirmation([
                'username' => $validated['username'],
                'email' => $validated['email'],
                'login_url' => route('login.form'),
            ]));
        } catch (\Throwable $e) {
            Log::warning('Purelymail registration notification failed: ' . $e->getMessage());
        }

        // Automatically sign the user in right after registration
        $loginResult = $supabase->signInWithPassword($validated['email'], $validated['password']);

        if ($loginResult['success']) {
            $data = $loginResult['data'];
            $user = $data['user'];
            $player = $supabase->ensurePlayerExists($user['id'], $validated['username'], $data['access_token']);

            $request->session()->regenerate();
            $request->session()->put('supabase_access_token', $data['access_token']);
            $request->session()->put('supabase_refresh_token', $data['refresh_token']);
            $request->session()->put('supabase_expires_at', time() + (int) ($data['expires_in'] ?? 3600));
            $request->session()->put('supabase_user', [
                'id' => $user['id'],
                'email' => $user['email'],
                'username' => $player['username'],
            ]);

            return redirect()->route('game.index');
        }

        // Fallback if immediate sign-in fails
        $supabase->ensurePlayerExists($createdUser['id'], $validated['username']);

        return redirect()->route('login.form')
            ->with('success', 'Registration completed! You can now log in.');
    }
}