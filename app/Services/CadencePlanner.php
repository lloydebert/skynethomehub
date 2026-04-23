<?php

namespace App\Services;

use App\Enums\CadenceType;
use App\Models\ChoreTemplate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class CadencePlanner
{
    /**
     * @return CarbonImmutable[]
     */
    public function datesFor(ChoreTemplate $template, CarbonInterface $windowStart, CarbonInterface $windowEnd): array
    {
        $start = CarbonImmutable::parse($windowStart)->startOfDay();
        $end = CarbonImmutable::parse($windowEnd)->startOfDay();

        $dates = [];

        for ($d = $start; $d->lte($end); $d = $d->addDay()) {
            if ($this->matches($template, $d)) {
                $dates[] = $d;
            }
        }

        return $dates;
    }

    private function matches(ChoreTemplate $template, CarbonImmutable $date): bool
    {
        return match ($template->cadence_type) {
            CadenceType::Daily => true,
            CadenceType::Weekdays => !$date->isWeekend(),
            CadenceType::Weekly => $this->matchesWeekly($template, $date),
            CadenceType::EveryNDays => $this->matchesEveryN($template, $date),
        };
    }

    private function matchesWeekly(ChoreTemplate $template, CarbonImmutable $date): bool
    {
        $target = strtolower($template->cadence_config['day_of_week'] ?? 'monday');
        return strtolower($date->format('l')) === $target;
    }

    private function matchesEveryN(ChoreTemplate $template, CarbonImmutable $date): bool
    {
        $n = max(1, (int) ($template->cadence_config['n'] ?? 1));
        $anchorStr = $template->cadence_config['anchor_date']
            ?? $template->created_at?->toDateString()
            ?? $date->toDateString();
        $anchor = CarbonImmutable::parse($anchorStr)->startOfDay();

        $diff = $anchor->diffInDays($date, absolute: false);
        if ($diff < 0) {
            return false; // date is before anchor
        }
        return (int) $diff % $n === 0;
    }
}
