<?php

namespace EtienneScherrer\Traffic\Filament\Widgets;

use Carbon\CarbonImmutable;
use EtienneScherrer\Traffic\Filament\TrafficPlugin;
use EtienneScherrer\Traffic\Traffic;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Visitors and page views per day, for the period chosen on the statistics page.
 */
class TrafficChart extends ChartWidget
{
    use InteractsWithPageFilters;

    // Only for the statistics page, never on the dashboard
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return TrafficPlugin::get()->isAuthorized(Filament::auth()->user());
    }

    public function getHeading(): string
    {
        return __('traffic::traffic.chart_heading');
    }

    protected function getData(): array
    {
        $page = TrafficPlugin::get()->getPage();
        [$from, $until] = $page::periodFrom($this->pageFilters);

        $days = Traffic::days($from, $until, $page::hostFrom($this->pageFilters));

        $visitorsColor = self::shade('primary', 600);
        $viewsColor = self::shade('gray', 500);

        return [
            'datasets' => [
                [
                    'label' => __('traffic::traffic.visitors'),
                    'data' => $days->pluck('visitors')->values()->all(),
                    'borderColor' => $visitorsColor,
                    'backgroundColor' => $visitorsColor,
                ],
                [
                    'label' => __('traffic::traffic.views'),
                    'data' => $days->pluck('views')->values()->all(),
                    'borderColor' => $viewsColor,
                    'backgroundColor' => $viewsColor,
                ],
            ],
            'labels' => $days->keys()
                ->map(fn (string $date): string => CarbonImmutable::parse($date)->format('d.m.'))
                ->values()
                ->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * Views and visitors are counts, so the axis never shows a half visitor.
     *
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ];
    }

    /**
     * Filament keeps its palette in OKLCH, which Chart.js cannot parse, so the panel's shade is handed over as RGB.
     */
    private static function shade(string $color, int $shade): ?string
    {
        $value = FilamentColor::getColor($color)[$shade] ?? null;

        return is_string($value) ? Color::convertToRgb($value) : null;
    }
}
