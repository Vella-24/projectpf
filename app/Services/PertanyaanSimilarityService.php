<?php

namespace App\Services;

use App\Models\Pertanyaan;

class PertanyaanSimilarityService
{
    public function findSimilar(
        string $judul,
        string $targetUnit,
        ?int $ignoreId = null,
        float $threshold = 70.0
    ): ?array {
        $cleanInput = $this->normalize($judul);
        if (mb_strlen($cleanInput, 'UTF-8') < 5) {
            return null;
        }

        $query = Pertanyaan::select('id', 'judul_pertanyaan', 'fakultas')
            ->where(function ($builder) use ($targetUnit) {
                $builder->where('fakultas', $targetUnit)
                    ->orWhere('fakultas', 'umum')
                    ->orWhereNull('fakultas');
            });

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $highestScore = 0;
        $topMatch = null;

        foreach ($query->get() as $item) {
            $cleanTarget = $this->normalize($item->judul_pertanyaan);
            if ($cleanTarget === '') {
                continue;
            }

            $first = mb_substr($cleanInput, 0, 255, 'UTF-8');
            $second = mb_substr($cleanTarget, 0, 255, 'UTF-8');
            $maxLength = max(strlen($first), strlen($second));
            if ($maxLength === 0) {
                continue;
            }

            $score = max(
                (1 - (levenshtein($first, $second) / $maxLength)) * 100,
                $this->similarityPercentage($first, $second)
            );

            if ($score >= $threshold && $score > $highestScore) {
                $highestScore = $score;
                $topMatch = [
                    'id' => $item->id,
                    'judul_pertanyaan' => $item->judul_pertanyaan,
                    'fakultas' => $item->fakultas ?? 'umum',
                    'kemiripan' => (int) round($score),
                ];
            }
        }

        return $topMatch;
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private function similarityPercentage(string $first, string $second): float
    {
        similar_text($first, $second, $percentage);

        return $percentage;
    }
}
