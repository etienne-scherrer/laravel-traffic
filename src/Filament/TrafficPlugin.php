<?php

namespace EtienneScherrer\Traffic\Filament;

use Closure;
use EtienneScherrer\Traffic\Filament\Pages\Statistics;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\Factory;
use UnitEnum;

class TrafficPlugin implements Plugin
{
    protected ?Closure $authorize = null;

    protected string|UnitEnum|null $navigationGroup = null;

    /** @var class-string<Statistics> */
    protected string $page = Statistics::class;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static */
        return filament(app(static::class)->getId());
    }

    public function getId(): string
    {
        return 'traffic';
    }

    public function register(Panel $panel): void
    {
        // Here and not in the service provider: the views need Filament, and an app without it
        // would fail on them when the deploy caches every registered view
        $addViews = fn (Factory $view) => $view->addNamespace('traffic', __DIR__.'/../../resources/views');
        app()->afterResolving('view', $addViews);

        if (app()->resolved('view')) {
            $addViews(app('view'));
        }

        $panel->pages([$this->getPage()]);
    }

    public function boot(Panel $panel): void {}

    /**
     * Decides who sees the statistics, given the signed-in user. Without it nobody does.
     */
    public function authorize(Closure $callback): static
    {
        $this->authorize = $callback;

        return $this;
    }

    public function isAuthorized(?Authenticatable $user): bool
    {
        if ($user === null || $this->authorize === null) {
            return false;
        }

        return (bool) ($this->authorize)($user);
    }

    public function navigationGroup(string|UnitEnum|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->navigationGroup;
    }

    /**
     * @param  class-string<Statistics>  $page
     */
    public function page(string $page): static
    {
        $this->page = $page;

        return $this;
    }

    /**
     * @return class-string<Statistics>
     */
    public function getPage(): string
    {
        return $this->page;
    }
}
