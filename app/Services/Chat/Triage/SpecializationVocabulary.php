<?php

namespace App\Services\Chat\Triage;

use App\Models\Specialization;
use Illuminate\Support\Facades\Cache;

class SpecializationVocabulary
{
    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return Cache::remember(
            key: 'carequeue:specializations:names',
            ttl: now()->addMinutes(10),
            callback: fn () => Specialization::query()->orderBy('name')->pluck('name')->values()->all(),
        );
    }
}
