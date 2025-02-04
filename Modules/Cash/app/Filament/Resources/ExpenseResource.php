<?php

namespace Modules\Cash\Filament\Resources;

use App\Filament\Resources\ExpenseResource\Pages;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Expense;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $slug = 'expenses';

    protected static ?string $label = 'Расходы';
    protected static ?string $pluralLabel = 'Расходы';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 6;
    protected static ?string $navigationLabel = 'Расходы';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),

                Select::make('currency_id')
                    ->label('Валюта')
                    ->relationship('currency', 'name')
                    ->required(),

                DatePicker::make('date')
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->required(),

                Textarea::make('note')
                    ->label('Примечание'),

                Select::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name'),

                Select::make('cashbox_id')
                    ->label('Касса')
                    ->default(Cashbox::min('id'))
                    ->relationship('cashbox', 'name')
                    ->required(),

//                Placeholder::make('created_at')
//                    ->label('Дата создания')
//                    ->content(fn(?Expense $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Дата последнего изменения')
//                    ->content(fn(?Expense $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date(),

                TextColumn::make('amount')
                    ->label('Сумма'),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Категория')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание'),

                TextColumn::make('cashbox.name')
                    ->label('Касса')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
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
            'index' => ExpenseResource\Pages\ListExpenses::route('/'),
            'create' => ExpenseResource\Pages\CreateExpense::route('/create'),
            'edit' => ExpenseResource\Pages\EditExpense::route('/{record}/edit'),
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
        return parent::getGlobalSearchEloquentQuery()->with(['category', 'cashbox', 'currency']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['category.name', 'cashbox.name', 'currency.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->category) {
            $details['Category'] = $record->category->name;
        }

        if ($record->cashbox) {
            $details['Cashbox'] = $record->cashbox->name;
        }

        if ($record->currency) {
            $details['Currency'] = $record->currency->name;
        }

        return $details;
    }
}
