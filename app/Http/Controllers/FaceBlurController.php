<?php

namespace App\Http\Controllers;

use App\Models\DetectedFace;
use App\Services\GeminiFaceService;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class FaceBlurController extends Controller
{
    public function __construct(
        private readonly GeminiFaceService $geminiFaceService,
        private readonly SupabaseService $supabaseService,
    ) {}

    public function index(): View
    {
        return view('face-blur.index');
    }

    public function detect(Request $request): JsonResponse
    {
        @set_time_limit(120);

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
        ]);

        try {
            $user = $request->user();
            $referenceFace = null;

            if ($user && $user->hasFace()) {
                $cacheKey = 'user_face_bytes:' . sha1($user->user_face);
                $referenceFace = Cache::store('file')->remember(
                    $cacheKey,
                    now()->addMinutes(15),
                    fn () => $this->supabaseService->downloadFaceImage($user->user_face)
                );
            }

            $faces = $this->geminiFaceService->detectFaces(
                image: $request->file('image'),
                referenceFace: $referenceFace,
            );

            return response()->json([
                'faces' => array_map(
                    static fn (DetectedFace $face): array => $face->toArray(),
                    $faces
                ),
                'total' => count($faces),
                'used_reference_face' => $referenceFace !== null,
            ]);
        } catch (Throwable $e) {
            Log::error('Face detection error', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}