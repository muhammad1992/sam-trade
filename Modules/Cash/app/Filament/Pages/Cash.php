<?php

namespace Modules\Cash\Filament\Pages;

use Filament\Pages\Page;

class Cash extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'cash::filament.pages.cash';

//    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'cash-vue';

    protected static ?string $title = 'Касса';

    protected static ?string $navigationGroup = 'Касса';

//    protected ?string $heading = '';
}
