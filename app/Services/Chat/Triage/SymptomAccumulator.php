<?php

namespace App\Services\Chat\Triage;

use Illuminate\Support\Str;

class SymptomAccumulator
{
    /**
     * @param array<int, string> $existing
     * @param array<int, string> $incoming
     * @return array{symptoms: array<int, string>}
     */
    public function accumulate(array $existing, array $incoming): array
    {
        $synonyms = (array) config('carequeue.triage.symptom_synonyms', []);

        $normalize = function (string $s) use ($synonyms): ?string {
            $s = Str::of($s)->lower()->trim()->replaceMatches('/\s+/', ' ')->toString();
            if ($s === '') {
                return null;
            }

            foreach ($synonyms as $from => $to) {
                $from = Str::lower((string) $from);
                if ($from !== '' && $s === $from) {
                    $s = Str::lower((string) $to);
                    break;
                }
            }

            // Avoid very long phrases.
            if (mb_strlen($s) > 80) {
                $s = mb_substr($s, 0, 80);
            }

            return $s;
        };

        $all = [];
        foreach (array_merge($existing, $incoming) as $symptom) {
            $norm = $normalize((string) $symptom);
            if (! $norm) {
                continue;
            }
            $all[$norm] = true;
        }

        return ['symptoms' => array_keys($all)];
    }
}
