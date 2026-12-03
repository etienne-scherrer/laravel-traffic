<?php

namespace EtienneScherrer\Traffic\Tests\Fixtures;

use EtienneScherrer\Traffic\Filament\Pages\Statistics;
use EtienneScherrer\Traffic\Traffic;

class LongerStatistics extends Statistics
{
    public static function defaultPeriod(): array
    {
        $today = Traffic::today()->startOfDay();

        return [$today->subDays(89), $today];
    }
}
