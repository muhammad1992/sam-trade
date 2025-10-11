<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Trade\Models\Customer;
use Modules\Trade\Filament\Resources\CustomerResource\Pages;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $label = 'Клиент';
    protected static ?string $pluralLabel = 'Клиенты';

    protected static ?string $slug = 'customers';

    protected static string | \UnitEnum | null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Клиенты';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(true)
                    ->inline(false)
                    ->required(),

                TextInput::make('phone')
                    ->label('Телефон')
                    ->tel(),

                TextInput::make('email')
                    ->label('Email')
                    ->email(),

                Textarea::make('address')
                    ->label('Адрес')
                    ->rows(3),

                Textarea::make('note')
                    ->label('Заметка')
                    ->rows(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                TextColumn::make('address')
                    ->label('Адрес')
                    ->limit(30),

                TextColumn::make('note')
                    ->label('Заметка')
                    ->limit(30),

                ToggleColumn::make('status')
                    ->label('Актив')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name', 'asc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => Pages\ViewCustomer::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'success' : 'gray';
    }
}
