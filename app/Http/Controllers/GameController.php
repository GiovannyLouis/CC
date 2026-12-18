<?php

namespace App\Http\Controllers;

use App\Services\SupabaseService;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index(SupabaseService $supabase)
    {
        $user = session('supabase_user');
        $accessToken = (string) session('supabase_access_token');

        $player = $supabase->ensurePlayerExists($user['id'], $user['username'], $accessToken);
        $leaderboard = $supabase->getTopLeaderboard(10);

        return view('index', [
            'user' => $user,
            'myClicks' => (int) ($player['clicks'] ?? 0),
            'leaderboard' => $leaderboard,
            'supabaseUrl' => config('services.supabase.url'),
            'supabaseAnonKey' => config('services.supabase.anon_key'),
        ]);
    }

    public function click(Request $request, SupabaseService $supabase)
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $amount = (int) ($validated['amount'] ?? 1);
        $accessToken = (string) $request->session()->get('supabase_access_token');

        $result = $supabase->incrementClick($accessToken, $amount);

        if (! $result['success'] && ! empty($result['unauthorized'])) {
            $refreshed = $supabase->refreshSession((string) $request->session()->get('supabase_refresh_token'));
            if ($refreshed['success']) {
                $data = $refreshed['data'];
                $request->session()->put('supabase_access_token', $data['access_token']);
                $request->session()->put('supabase_refresh_token', $data['refresh_token']);
                $request->session()->put('supabase_expires_at', time() + (int) ($data['expires_in'] ?? 3600));

                $result = $supabase->incrementClick($data['access_token'], $amount);
            } else {
                return response()->json(['message' => 'Session expired.'], 401);
            }
        }

        if (! $result['success']) {
            $status = ! empty($result['unauthorized']) ? 401 : 500;
            return response()->json([
                'message' => $result['message'] ?? 'Could not record click.',
            ], $status);
        }

        return response()->json([
            'clicks' => $result['clicks'],
        ]);
    }
}