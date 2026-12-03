<?php

namespace App\Services;

use App\Models\DetectedFace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiFaceService
{
    private string $apiKey;
    private string $model;
    private string $thinkingLevel;
    private int $minConfidence;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gemini.api_key', '');
        $this->model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $this->thinkingLevel = strtoupper((string) config('services.gemini.thinking_level', 'MEDIUM'));
        $this->minConfidence = max(1, min(100, (int) config('services.gemini.user_match_confidence', 90)));
    }

    /**
     * @param  array{bytes: string, mime_type: string}|null  $referenceFace
     * @return DetectedFace[]
     */
    public function detectFaces(UploadedFile $image, ?array $referenceFace = null): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('Gemini API key is missing. Set GEMINI_API_KEY in your .env file.');
        }

        $rawBytes = file_get_contents($image->getRealPath());
        if ($rawBytes === false) {
            throw new RuntimeException('Unable to read uploaded image file.');
        }

        $base64Target = base64_encode($rawBytes);
        $targetMime = $image->getMimeType() ?: 'image/jpeg';
        $hasReference = $referenceFace !== null;

        $faces = $this->requestFaceBoxes($base64Target, $targetMime, $referenceFace, strictCorrection: false);

        // If Gemini accidentally slipped into upper-body/torso detection, run one corrective retry
        if ($this->hasTorsoProportionedBoxes($faces)) {
            $retryFaces = $this->requestFaceBoxes($base64Target, $targetMime, $referenceFace, strictCorrection: true);
            if (!empty($retryFaces) && $this->scoreTightness($retryFaces) <= $this->scoreTightness($faces)) {
                return $retryFaces;
            }
        }

        return $faces;
    }

    /**
     * @param  array{bytes: string, mime_type: string}|null  $referenceFace
     * @return DetectedFace[]
     */
    private function requestFaceBoxes(
        string $base64Target,
        string $targetMime,
        ?array $referenceFace,
        bool $strictCorrection,
    ): array {
        $hasReference = $referenceFace !== null;

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            $this->model
        );

        $boxConstraint = 'CRITICAL BOUNDING BOX RULE: Every "box_2d" MUST tightly surround ONLY the human face/head '
            . '(from top of forehead/hairline down to bottom of chin, and left ear to right ear). '
            . 'STRICTLY EXCLUDE neck, collar, shirt, hands, shoulders, arms, and torso. '
            . 'Even on close-up selfies, ymax MUST stop right at the chin—typical face boxes have height roughly 1.0x to 1.45x width.';

        if ($strictCorrection) {
            $boxConstraint .= ' CORRECTION: Do NOT return tall person/torso boxes. Shrink every box strictly to the head/face only (forehead to chin).';
        }

        if ($hasReference) {
            $parts = [
                [
                    'text' => 'IMAGE 1 (REFERENCE FACE ONLY — used solely to identify which face should stay unblurred):',
                ],
                [
                    'inline_data' => [
                        'mime_type' => $referenceFace['mime_type'],
                        'data' => base64_encode($referenceFace['bytes']),
                    ],
                ],
                [
                    'text' => 'IMAGE 2 (TARGET PHOTO — detect tight face boxes ONLY in this image):',
                ],
                [
                    'inline_data' => [
                        'mime_type' => $targetMime,
                        'data' => $base64Target,
                    ],
                ],
                [
                    'text' => 'Detect every human FACE visible in IMAGE 2 (foreground, background, side-profile, partially occluded). '
                        . 'Do NOT return boxes from IMAGE 1. '
                        . $boxConstraint . ' '
                        . 'IMPORTANT: The person from IMAGE 1 may NOT be in IMAGE 2 at all—do NOT force a match. '
                        . 'For each detected face in IMAGE 2, return: '
                        . '1) "box_2d": [ymin, xmin, ymax, xmax] normalized 0-1000 around the FACE ONLY (not body). '
                        . '2) "user_match_confidence": integer 0-100 confidence that this face matches the face in IMAGE 1 '
                        . '(90-100 ONLY when clearly the same individual; 70-89 if uncertain/blurry/similar; 0-69 for different people). '
                        . '3) "is_user": true only if user_match_confidence >= 90, else false. '
                        . '4) "label": "You" if user_match_confidence >= 90, else "face_1", "face_2", etc.',
                ],
            ];
        } else {
            $parts = [
                [
                    'inline_data' => [
                        'mime_type' => $targetMime,
                        'data' => $base64Target,
                    ],
                ],
                [
                    'text' => 'Detect every human FACE visible in this image (foreground, background, side-profile, partially occluded). '
                        . $boxConstraint . ' '
                        . 'Return a JSON object with a "faces" array containing "box_2d" [ymin, xmin, ymax, xmax] (0-1000, FACE ONLY), '
                        . '"user_match_confidence": 0, "is_user": false, and "label" like "face_1", "face_2".',
                ],
            ];
        }

        $generationConfig = [
            'temperature' => 0.0,
            'responseMimeType' => 'application/json',
            'responseSchema' => [
                'type' => 'OBJECT',
                'properties' => [
                    'faces' => [
                        'type' => 'ARRAY',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'box_2d' => [
                                    'type' => 'ARRAY',
                                    'items' => ['type' => 'INTEGER'],
                                    'description' => 'Tight face-only box [ymin, xmin, ymax, xmax] (0-1000) from forehead/hairline to chin, ear to ear. Must NOT include neck, shirt, shoulders, or torso.',
                                ],
                                'user_match_confidence' => [
                                    'type' => 'INTEGER',
                                    'description' => '0-100 confidence that this face belongs to the exact same person as IMAGE 1.',
                                ],
                                'is_user' => [
                                    'type' => 'BOOLEAN',
                                    'description' => 'True only if user_match_confidence >= 90.',
                                ],
                                'label' => [
                                    'type' => 'STRING',
                                    'description' => 'Label such as You, face_1, face_2.',
                                ],
                            ],
                            'required' => ['box_2d', 'user_match_confidence', 'is_user', 'label'],
                        ],
                    ],
                ],
                'required' => ['faces'],
            ],
        ];

        if (str_contains($this->model, 'gemini-3')) {
            $generationConfig['thinkingConfig'] = [
                'thinkingLevel' => $strictCorrection ? 'MEDIUM' : $this->thinkingLevel,
            ];
        } elseif (str_contains($this->model, 'gemini-2.5-flash')) {
            $generationConfig['thinkingConfig'] = [
                'thinkingBudget' => $strictCorrection ? 1024 : 512,
            ];
        }

        $response = Http::connectTimeout(10)
            ->timeout(45)
            ->withOptions([
                'version' => '1.1',
                'force_ip_resolve' => 'v4',
            ])
            ->withHeaders([
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $this->apiKey,
            ])
            ->post($endpoint, [
                'contents' => [['parts' => $parts]],
                'generationConfig' => $generationConfig,
            ]);

        if ($response->failed()) {
            $apiError = $response->json('error.message')
                ?? ('Gemini API failed with HTTP ' . $response->status());

            throw new RuntimeException($apiError);
        }

        $responseParts = $response->json('candidates.0.content.parts', []);

        if (empty($responseParts)) {
            $reason = $response->json('candidates.0.finishReason')
                ?? $response->json('promptFeedback.blockReason')
                ?? 'No response candidates returned';

            throw new RuntimeException('Gemini returned no usable output: ' . $reason);
        }

        $jsonText = '';
        foreach ($responseParts as $part) {
            if (($part['thought'] ?? false) === true) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $jsonText .= $part['text'];
            }
        }

        $jsonText = trim($jsonText);
        $jsonText = preg_replace('/^```(?:json)?\s*/i', '', $jsonText) ?? $jsonText;
        $jsonText = preg_replace('/\s*```$/', '', $jsonText) ?? $jsonText;

        $decoded = json_decode($jsonText, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new RuntimeException('Gemini returned invalid JSON for bounding boxes.');
        }

        $rawFaces = $decoded['faces'] ?? (array_is_list($decoded) ? $decoded : []);

        $detectedFaces = [];
        foreach ($rawFaces as $item) {
            if (!is_array($item)) {
                continue;
            }
            $face = DetectedFace::fromGeminiItem(
                item: $item,
                index: count($detectedFaces),
                hasReferenceFace: $hasReference,
                minConfidence: $this->minConfidence,
            );
            if ($face !== null) {
                $detectedFaces[] = $face;
            }
        }

        return $detectedFaces;
    }

    /**
     * Detect if any box looks like a tall upper-body/torso box rather than a face box.
     *
     * @param  DetectedFace[]  $faces
     */
    private function hasTorsoProportionedBoxes(array $faces): bool
    {
        foreach ($faces as $face) {
            $w = $face->xmax - $face->xmin;
            $h = $face->ymax - $face->ymin;

            if ($w > 40 && $h > ($w * 1.65)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lower score = tighter, more face-like aspect ratios.
     *
     * @param  DetectedFace[]  $faces
     */
    private function scoreTightness(array $faces): float
    {
        $penalty = 0.0;
        foreach ($faces as $face) {
            $w = max(1, $face->xmax - $face->xmin);
            $h = max(1, $face->ymax - $face->ymin);
            $ratio = $h / $w;
            if ($ratio > 1.55) {
                $penalty += ($ratio - 1.55);
            }
        }

        return $penalty;
    }
}