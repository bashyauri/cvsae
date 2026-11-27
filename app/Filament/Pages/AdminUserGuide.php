<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class AdminUserGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Admin User Guide';

    protected static ?string $title = 'CVSAE Admin User Guide';

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.pages.admin-user-guide';
}
