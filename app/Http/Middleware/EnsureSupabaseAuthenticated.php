<?php

namespace App\Http\Middleware;

use App\Services\SupabaseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupabaseAuthenticated
{
    public function __construct(protected SupabaseService $supabase)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('supabase_access_token') || ! $request->session()->has('supabase_user')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login.form');
        }

        $expiresAt = (int) $request->session()->get('supabase_expires_at', 0);

        if (time() >= ($expiresAt - 60)) {
            $refreshToken = (string) $request->session()->get('supabase_refresh_token', '');
            $refreshed = $this->supabase->refreshSession($refreshToken);

            if (! $refreshed['success']) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Session expired.'], 401);
                }

                return redirect()->route('login.form')
                    ->withErrors(['email' => 'Your session has expired. Please log in again.']);
            }

            $data = $refreshed['data'];
            $request->session()->put('supabase_access_token', $data['access_token']);
            $request->session()->put('supabase_refresh_token', $data['refresh_token']);
            $request->session()->put('supabase_expires_at', time() + (int) ($data['expires_in'] ?? 3600));
        }

        return $next($request);
    }
}