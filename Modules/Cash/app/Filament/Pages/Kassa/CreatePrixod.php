<?php

namespace Modules\Cash\Filament\Pages\Kassa;

use App\Models\Appeal;
use Carbon\Carbon;
use Filament\Pages\Page;

class CreatePrixod extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'cash::filament.pages.create-prixod';
    protected static bool $shouldRegisterNavigation = false;

    public $summa = 0;
    public $valyutaSelect = false;
    public $date = '';
    public $note = '';

    public function mount()
    {
        $this->date = date('d.m.Y');
//        $this->branches = $this->appeal->contragent->contragentBranches;

    }

}
