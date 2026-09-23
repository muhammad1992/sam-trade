<?php

namespace Modules\Cash\Filament\Resources\CashboxCategories;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Cash\Filament\Resources\CashboxCategories\Pages\ManageCashboxCategories;
use Modules\Cash\Models\CashboxCategory;

class CashboxCategoryResource extends Resource
{
    protected static ?string $model = CashboxCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'cashbox-categories';

    protected static ?string $label = 'Категория касс';

    protected static ?string $pluralLabel = 'Категории касс';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название категории')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Название категории')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cashboxes_count')
                    ->label('Кассы')
                    ->counts('cashboxes')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading('Редактировать категорию'),
                DeleteAction::make()
                    ->disabled(fn (CashboxCategory $record): bool => (int) $record->getAttribute('cashboxes_count') > 0)
                    ->tooltip(fn (CashboxCategory $record): ?string => (int) $record->getAttribute('cashboxes_count') > 0
                        ? 'Сначала уберите кассы из этой категории.'
                        : null),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCashboxCategories::route('/'),
        ];
    }
}
