<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Repair;

class MustBeRemontResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static ?string $slug = 'must-be-remont';

    protected static ?int $navigationSort = 2;

    protected static ?string $label = 'Надо Сделать';
    protected static ?string $pluralLabel = 'Надо Сделать';


    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract.number')
                    ->label('Договор')
                    ->searchable(),

                TextColumn::make('receipt_date')
                    ->label('Дата приема')
                    ->date(),

                TextColumn::make('contract.contragent.name')
                    ->label('Mijoz')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('device.factory_number')
                    ->label('Счетчик')
                    ->description(function ($record) {
                        return $record->device->model->name;
                    })
                    ->searchable(),

                TextColumn::make('defect')
                ->label('Неисправности и деффекты'),

            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                Action::make('sumbit')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('info')
                    ->label('Ремонт')
                    ->form([
                        TextInput::make('counter_from')
                            ->label('Показание счётчика')
                            ->required(),

                        TextInput::make('result')
                            ->label('Результат')
                            ->required(),

                        Select::make('status')
                            ->label('Статус')
                            ->options(RepairStatusesEnum::getAllAsOptions())
                            ->required(),

                        DatePicker::make('verification_date')
                            ->native(false)
                            ->default(Carbon::today())
                            ->label('Дата проверки')
                            ->required(),
                    ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMustBeRemont::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['contragent', 'company']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['contragent.name', 'company.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->contragent) {
            $details['Contragent'] = $record->contragent->name;
        }

        if ($record->company) {
            $details['Company'] = $record->company->name;
        }

        return $details;
    }
}
