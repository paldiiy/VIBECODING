<?php

namespace App\Services;

use App\Enums\Priority;
use App\Models\SlaPolicy;
use Carbon\CarbonInterface;

class SlaService
{
    /**
     * Hitung batas waktu respons dan penyelesaian berdasarkan kebijakan SLA.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public function dueDates(Priority $priority, CarbonInterface $base): array
    {
        $policy = SlaPolicy::query()->where('priority', $priority->value)->first();

        $responseHours = $policy?->response_hours ?? $priority->defaultHours()['response'];
        $resolutionHours = $policy?->resolution_hours ?? $priority->defaultHours()['resolution'];

        return [
            $base->copy()->addHours($responseHours),
            $base->copy()->addHours($resolutionHours),
        ];
    }

    public function responseHours(Priority $priority): int
    {
        return SlaPolicy::query()->where('priority', $priority->value)->value('response_hours')
            ?? $priority->defaultHours()['response'];
    }

    public function resolutionHours(Priority $priority): int
    {
        return SlaPolicy::query()->where('priority', $priority->value)->value('resolution_hours')
            ?? $priority->defaultHours()['resolution'];
    }
}
