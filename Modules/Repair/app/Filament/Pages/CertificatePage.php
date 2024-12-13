<?php

namespace Modules\Repair\Filament\Pages;

use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Concerns\InteractsWithInfolists;
use Filament\Infolists\Contracts\HasInfolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Repair\Models\Contract;


class CertificatePage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'repair::filament.repair.pages.certificate';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Hisob faktura yaratish';

    public $contract_id;
    public Contract|null $contract;

    public function mount()
    {
        $this->contract_id = request()->get('contract_id');

        $this->contract = Contract::find($this->contract_id);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('tin')
                    ->label('Пломбы')
                    ->required(),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        $query = Contract::query()
            ->with('appeal.contract');

        $query->select([
            'appeal_devices.*',
        ]);

        return $query;
    }
}
