<?php

namespace EtienneScherrer\Traffic\Filament\Pages;

use BackedEnum;
use Carbon\CarbonImmutable;
use EtienneScherrer\Traffic\Filament\TrafficPlugin;
use EtienneScherrer\Traffic\Filament\Widgets\TopPagesTable;
use EtienneScherrer\Traffic\Filament\Widgets\TrafficChart;
use EtienneScherrer\Traffic\Traffic;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Throwable;
use UnitEnum;

/**
 * Cookie-free visitor statistics. Apps extend it to add their own sections: override
 * defaultPeriod() for another starting period, and replace $view with one that renders
 * getFiltersForm() and their sections. The chart and the top pages are header and footer
 * widgets, so they stay on a replaced view.
 */
class Statistics extends Page
{
    use HasFiltersForm;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'statistics';

    protected string $view = 'traffic::filament.pages.statistics';

    /** The longest period the page shows, ending today at the latest. */
    public const int MAX_YEARS = 3;

    public static function canAccess(): bool
    {
        return TrafficPlugin::get()->isAuthorized(Filament::auth()->user());
    }

    public static function getNavigationLabel(): string
    {
        return __('traffic::traffic.title');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return TrafficPlugin::get()->getNavigationGroup();
    }

    public function getTitle(): string|Htmlable
    {
        return __('traffic::traffic.title');
    }

    /**
     * The last 30 days, today included.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public static function defaultPeriod(): array
    {
        $today = Traffic::today()->startOfDay();

        return [$today->subDays(29), $today];
    }

    /**
     * The period the filters ask for. Their data is unvalidated, so anything unreadable falls back to the default.
     *
     * @param  array<string, mixed>|null  $filters
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public static function periodFrom(?array $filters): array
    {
        [$defaultFrom, $defaultUntil] = static::defaultPeriod();

        $from = static::parseDate($filters['from'] ?? null) ?? $defaultFrom;
        $until = static::parseDate($filters['until'] ?? null) ?? $defaultUntil;

        if ($from->isAfter($until)) {
            [$from, $until] = [$until, $from];
        }

        // A year typed as 0002 into a live date input would otherwise build a series of 740,000 days.
        $until = $until->min(Traffic::today()->startOfDay());
        $from = $from->max($until->subYears(static::MAX_YEARS))->min($until);

        return [$from, $until];
    }

    /**
     * The host the filters ask for, only if it had visits in the period, so an arbitrary value never reaches a query.
     *
     * @param  array<string, mixed>|null  $filters
     */
    public static function hostFrom(?array $filters): ?string
    {
        $host = $filters['host'] ?? null;

        if (! is_string($host) || $host === '') {
            return null;
        }

        return in_array($host, Traffic::hosts(...static::periodFrom($filters)), true) ? $host : null;
    }

    protected static function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, config('traffic.timezone'))->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Each visit starts from the default period rather than the one last looked at.
     */
    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public function period(): array
    {
        return static::periodFrom($this->filters);
    }

    public function host(): ?string
    {
        return static::hostFrom($this->filters);
    }

    /**
     * @return list<string>
     */
    public function hosts(): array
    {
        return Traffic::hosts(...$this->period());
    }

    public function showsHosts(): bool
    {
        return count($this->hosts()) > 1;
    }

    public function filtersForm(Schema $schema): Schema
    {
        [$from, $until] = static::defaultPeriod();
        $today = Traffic::today()->startOfDay();

        return $schema
            ->columns(['default' => 2, 'md' => 4])
            ->components([
                DatePicker::make('from')
                    ->label(__('traffic::traffic.from'))
                    ->default($from->toDateString())
                    ->minDate($today->subYears(static::MAX_YEARS)->toDateString())
                    ->maxDate($today->toDateString()),
                DatePicker::make('until')
                    ->label(__('traffic::traffic.until'))
                    ->default($until->toDateString())
                    ->maxDate($today->toDateString()),
                Select::make('host')
                    ->label(__('traffic::traffic.host'))
                    ->placeholder(__('traffic::traffic.all_hosts'))
                    ->options(fn (): array => array_combine($this->hosts(), $this->hosts()))
                    ->visible(fn (): bool => $this->showsHosts()),
            ]);
    }

    protected function getHeaderWidgets(): array
    {
        return [TrafficChart::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    protected function getFooterWidgets(): array
    {
        return [TopPagesTable::class];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
