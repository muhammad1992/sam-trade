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
use Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;
use Modules\Repair\Models\Contract;

class MustBeRemontResource extends Resource
{
    protected static ?string $model = Contract::class;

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
                TextColumn::make('number')->searchable(),

                TextColumn::make('date')
                    ->date(),

                TextColumn::make('contragent.name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('device_id')
                    ->searchable(),

                TextColumn::make('defect'),

                TextColumn::make('company.name')
                    ->searchable()
                    ->sortable(),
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
                        TextInput::make('number')
                            ->label('показание счётчика')
                            ->required(),
                        TextInput::make('number')
                            ->label('Результат')
                            ->required(),
                        Select::make('number')
                            ->label('Статус')
                            ->options([
                                1 => 'Изправлено',
                                2 => 'Неисправимо',
                                3 => 'Проверно',
                            ])
                            ->required(),
                        DatePicker::make('date')
                            ->native(false)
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
