<?php

namespace App\Http\Controllers;

use App\Services\SupabaseService;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function showForm()
    {
        if (session()->has('supabase_access_token')) {
            return redirect()->route('game.index');
        }

        return view('login');
    }

    public function submitForm(Request $request, SupabaseService $supabase)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $result = $supabase->signInWithPassword($validated['email'], $validated['password']);

        if (! $result['success']) {
            $errorCode = $result['error_code'] ?? '';
            $message = $result['message'] ?? 'Invalid login credentials.';

            if ($errorCode === 'email_not_confirmed' || str_contains(strtolower($message), 'not confirmed')) {
                return back()
                    ->withInput()
                    ->withErrors(['email' => 'Please confirm your registration via the link sent to your email before logging in.']);
            }

            return back()
                ->withInput()
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        $data = $result['data'];
        $user = $data['user'];

        if (empty($user['email_confirmed_at'])) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Please confirm your registration via the link sent to your email before logging in.']);
        }

        $username = $user['user_metadata']['username'] ?? explode('@', $user['email'])[0];
        $player = $supabase->ensurePlayerExists($user['id'], $username, $data['access_token']);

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

    public function logout(Request $request, SupabaseService $supabase)
    {
        $token = $request->session()->get('supabase_access_token');
        if ($token) {
            $supabase->signOut($token);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login.form')
            ->with('success', 'You have been logged out.');
    }
}