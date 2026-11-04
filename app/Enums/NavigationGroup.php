<?php

namespace App\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum NavigationGroup: string implements HasIcon, HasLabel
{
    case INVENTORY = 'inventory';
    case SETTINGS = 'settings';

    public function getLabel(): string
    {
        return match ($this) {
            self::INVENTORY => 'Inventory',
            self::SETTINGS => 'Settings',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::INVENTORY => Heroicon::OutlinedSquares2x2,
            self::SETTINGS => Heroicon::OutlinedCog6Tooth,
        };
    }
}
