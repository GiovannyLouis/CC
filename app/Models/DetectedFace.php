<?php

namespace App\Models;

class DetectedFace
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly int $ymin,
        public readonly int $xmin,
        public readonly int $ymax,
        public readonly int $xmax,
        public bool $blurred = true,
        public readonly bool $isUser = false,
        public readonly int $confidence = 0,
    ) {}

    public static function fromGeminiItem(
        array $item,
        int $index,
        bool $hasReferenceFace = false,
        int $minConfidence = 90,
    ): ?self {
        $box = $item['box_2d'] ?? null;

        if (!is_array($box) || count($box) !== 4) {
            return null;
        }

        foreach ($box as $coord) {
            if (!is_numeric($coord)) {
                return null;
            }
        }

        $clamp = static fn (mixed $value): int => max(0, min(1000, (int) round((float) $value)));

        $ymin = $clamp($box[0]);
        $xmin = $clamp($box[1]);
        $ymax = $clamp($box[2]);
        $xmax = $clamp($box[3]);

        if ($ymin > $ymax) {
            [$ymin, $ymax] = [$ymax, $ymin];
        }
        if ($xmin > $xmax) {
            [$xmin, $xmax] = [$xmax, $xmin];
        }

        if (($ymax - $ymin) < 2 || ($xmax - $xmin) < 2) {
            return null;
        }

        $confidence = $hasReferenceFace
            ? max(0, min(100, (int) round((float) ($item['user_match_confidence'] ?? 0))))
            : 0;

        // Strictly enforce the 90% threshold in PHP so uncertain matches stay blurred
        $isUser = $hasReferenceFace && $confidence >= $minConfidence;

        $rawLabel = trim((string) ($item['label'] ?? ''));
        $label = $isUser
            ? 'You'
            : ($rawLabel !== '' && strtolower($rawLabel) !== 'you' ? $rawLabel : 'face_' . ($index + 1));

        return new self(
            id: 'face_' . ($index + 1),
            label: $label,
            ymin: $ymin,
            xmin: $xmin,
            ymax: $ymax,
            xmax: $xmax,
            blurred: !$isUser,
            isUser: $isUser,
            confidence: $confidence,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'box' => [
                'ymin' => $this->ymin,
                'xmin' => $this->xmin,
                'ymax' => $this->ymax,
                'xmax' => $this->xmax,
            ],
            'blurred' => $this->blurred,
            'is_user' => $this->isUser,
            'confidence' => $this->confidence,
        ];
    }
}