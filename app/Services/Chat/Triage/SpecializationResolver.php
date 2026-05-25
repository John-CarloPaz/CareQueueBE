<?php

namespace App\Services\Chat\Triage;

use App\Models\Specialization;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class SpecializationResolver
{
    /**
     * Resolve a specialization by human name using:
     * 1) alias mapping (config)
     * 2) case-insensitive exact match
     * 3) LIKE match (substring), with light normalization
     */
    public function resolveByName(string $name): ?Specialization
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $aliases = (array) config('carequeue.triage.specialty_name_aliases', []);
        $aliasKey = $this->normalizeKey($name);

        $aliased = $name;
        foreach ($aliases as $from => $to) {
            if ($this->normalizeKey((string) $from) === $aliasKey) {
                $aliased = trim((string) $to);
                break;
            }
        }

        $candidates = array_values(array_unique(array_filter([
            $name,
            $aliased,
            $this->stripCommonPrefixes($name),
            $this->stripCommonPrefixes($aliased),
        ], fn ($v) => is_string($v) && trim($v) !== '')));

        foreach ($candidates as $candidate) {
            $spec = Specialization::query()
                ->whereRaw('LOWER(name) = ?', [Str::lower($candidate)])
                ->first();

            if ($spec) {
                return $spec;
            }
        }

        foreach ($candidates as $candidate) {
            $needle = trim($candidate);
            if ($needle === '') {
                continue;
            }

            // Avoid super-short LIKE needles like "GP".
            if (mb_strlen($needle) < 3) {
                continue;
            }

            $needle = $this->stripCommonPrefixes($needle);
            $needle = trim($needle);
            if ($needle === '' || mb_strlen($needle) < 3) {
                continue;
            }

            $likeNeedles = array_values(array_unique(array_filter([
                $needle,
                $this->toLikeRoot($needle),
            ], fn ($v) => is_string($v) && $v !== '')));

            foreach ($likeNeedles as $ln) {
                if (mb_strlen($ln) < 3) {
                    continue;
                }

                $like = '%' . str_replace(['%', '_'], ['', ''], $ln) . '%';

                $spec = Specialization::query()
                    ->whereRaw('LOWER(name) like ?', [Str::lower($like)])
                    ->orderByRaw('length(name) asc')
                    ->first();

                if ($spec) {
                    return $spec;
                }
            }
        }

        return null;
    }

    public function resolveIdByName(string $name): ?int
    {
        return $this->resolveByName($name)?->id;
    }

    /**
     * @param array<int, string> $names
     * @return array<string, Specialization>
     */
    public function resolveMany(array $names): array
    {
        $resolved = [];
        foreach (Arr::wrap($names) as $name) {
            $name = (string) $name;
            $spec = $this->resolveByName($name);
            if ($spec) {
                $resolved[$name] = $spec;
            }
        }
        return $resolved;
    }

    private function normalizeKey(string $value): string
    {
        $value = Str::lower($value);
        $value = preg_replace('/[^a-z0-9]+/i', '', $value) ?? '';
        return $value;
    }

    private function stripCommonPrefixes(string $value): string
    {
        $v = Str::of($value)->lower()->trim();

        // Common data prefixes seen in specializations.
        foreach (['im -', 'im-', 'im ', 'internal medicine -', 'adult ', 'pedia ', 'pediatrics -'] as $prefix) {
            if ($v->startsWith($prefix)) {
                $v = $v->substr(strlen($prefix))->trim();
                break;
            }
        }

        return $v->toString();
    }

    private function toLikeRoot(string $value): string
    {
        $v = Str::of($value)->lower()->trim();

        // Basic stemming to handle common variants like cardiology/cardiologist.
        foreach (['ologist', 'ology', 'iatrist', 'iatry'] as $suffix) {
            if ($v->endsWith($suffix) && $v->length() > strlen($suffix) + 2) {
                return $v->substr(0, -1 * strlen($suffix))->toString();
            }
        }

        return $v->toString();
    }
}
