<?php

namespace App\Services\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;

trait CountsClicksPerDay
{
    /**
     * Clics por día entre dos fechas, incluidos los días sin ninguno.
     *
     * @return list<array{date: string, clicks: int}>
     */
    private function clicksPerDay(Builder $clicks, CarbonInterface $from, CarbonInterface $to): array
    {
        $perDay = $clicks
            ->selectRaw('DATE(clicked_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = [];
        for ($d = $from->copy(); $d->lte($to); $d = $d->addDay()) {
            $key = $d->toDateString();
            $days[] = ['date' => $key, 'clicks' => (int) ($perDay[$key] ?? 0)];
        }

        return $days;
    }
}
