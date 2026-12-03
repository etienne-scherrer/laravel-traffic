<?php

namespace EtienneScherrer\Traffic\Filament\Widgets;

use EtienneScherrer\Traffic\Filament\TrafficPlugin;
use EtienneScherrer\Traffic\Traffic;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

/**
 * The ten most visited pages of the period and host chosen on the statistics page.
 */
class TopPagesTable extends TableWidget
{
    use InteractsWithPageFilters;

    // Only for the statistics page, never on the dashboard
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return TrafficPlugin::get()->isAuthorized(Filament::auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('traffic::traffic.top_pages'))
            ->records(fn (): array => $this->topPages())
            ->columns([
                // Wrapping broke a path at every slash on a phone, where the table scrolls sideways anyway.
                TextColumn::make('path')
                    ->label(__('traffic::traffic.page'))
                    ->limit(40)
                    ->tooltip(fn (TextColumn $column, string $state): ?string => mb_strlen($state) > $column->getCharacterLimit() ? $state : null),
                TextColumn::make('host')
                    ->label(__('traffic::traffic.host'))
                    ->visible(fn (): bool => $this->showsHosts()),
                TextColumn::make('views')
                    ->label(__('traffic::traffic.views'))
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('visitors')
                    ->label(__('traffic::traffic.visitors_daily_sum'))
                    ->numeric()
                    ->alignEnd(),
            ])
            ->paginated(false)
            ->emptyStateHeading(__('traffic::traffic.empty'));
    }

    /**
     * @return array<string, array{host: string, path: string, views: int, visitors: int}>
     */
    protected function topPages(): array
    {
        $page = TrafficPlugin::get()->getPage();

        return Traffic::topPages(...$page::periodFrom($this->pageFilters), host: $page::hostFrom($this->pageFilters))
            ->mapWithKeys(fn (object $row): array => [sha1($row->host.'|'.$row->path) => (array) $row])
            ->all();
    }

    protected function showsHosts(): bool
    {
        return count(Traffic::hosts(...TrafficPlugin::get()->getPage()::periodFrom($this->pageFilters))) > 1;
    }
}
