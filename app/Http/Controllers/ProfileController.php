<?php

namespace App\Http\Controllers;

use App\Services\SupabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(
        private readonly SupabaseService $supabaseService,
    ) {}

    public function show(Request $request): View
    {
        return view('profile.show', [
            'user' => $request->user(),
        ]);
    }

    public function uploadFace(Request $request): RedirectResponse
    {
        $request->validate([
            'face_image' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $oldPath = $user->user_face;

        try {
            $newPath = $this->supabaseService->uploadFaceImage($user->id, $request->file('face_image'));
            $this->supabaseService->updateUserFace($user->id, $newPath);

            if ($oldPath !== null) {
                try {
                    $this->supabaseService->deleteFaceImage($oldPath);
                } catch (Throwable) {
                    // Non-fatal cleanup failure
                }
            }

            return back()->with('status', 'Your face photo has been saved to Supabase!');
        } catch (Throwable $e) {
            return back()->withErrors(['face_image' => $e->getMessage()]);
        }
    }

    public function deleteFace(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->user_face === null) {
            return back();
        }

        try {
            $oldPath = $user->user_face;
            $this->supabaseService->updateUserFace($user->id, null);

            try {
                $this->supabaseService->deleteFaceImage($oldPath);
            } catch (Throwable) {
                // Non-fatal cleanup failure
            }

            return back()->with('status', 'Reference face removed.');
        } catch (Throwable $e) {
            return back()->withErrors(['face_image' => $e->getMessage()]);
        }
    }

    public function faceImage(Request $request): Response
    {
        $user = $request->user();

        if (!$user || !$user->hasFace()) {
            abort(404);
        }

        $file = $this->supabaseService->downloadFaceImage($user->user_face);

        return response($file['bytes'], 200)
            ->header('Content-Type', $file['mime_type'])
            ->header('Cache-Control', 'private, max-age=300');
    }
}