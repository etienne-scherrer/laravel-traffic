<?php

namespace EtienneScherrer\Traffic\Tests\Fixtures;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

/**
 * Kept apart from User so the suite without Filament can still load User.
 */
class PanelUser extends User implements FilamentUser
{
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
