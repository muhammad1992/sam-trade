<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\EditExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $slug = 'expenses';

    protected static ?string $label = 'Расход';

    protected static ?string $pluralLabel = 'Расход';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Касса';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Расход';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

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

                SpatieMediaLibraryFileUpload::make('attachments')
                    ->label('Файлы')
                    ->collection(Expense::ATTACHMENTS_COLLECTION)
                    ->disk(fn (): string => config('cash.expense_attachments_disk'))
                    ->visibility('private')
                    ->multiple()
                    ->maxFiles(Expense::MAX_ATTACHMENTS)
                    ->maxSize(Expense::MAX_ATTACHMENT_SIZE_KB)
                    ->acceptedFileTypes(Expense::ATTACHMENT_MIME_TYPES)
                    ->preserveFilenames()
                    ->openable()
                    ->downloadable()
                    ->columnSpanFull(),

                Select::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name'),

                Select::make('cashbox_id')
                    ->label('Касса')
                    ->default(fn (): ?int => Cashbox::query()->active()->min('id'))
                    ->relationship('cashbox', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->active())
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
                    ->label('Сумма')
                    ->alignRight()
                    ->formatStateUsing(function ($state, Expense $record) {
                        $decimals = $record->currency_id === Currency::USD_ID ? 2 : 0;

                        return number_format((float) $state, $decimals, '.', ' ');
                    }),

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

                TextColumn::make('media_count')
                    ->label('Файлы')
                    ->counts(['media' => fn (Builder $query): Builder => $query->where('collection_name', Expense::ATTACHMENTS_COLLECTION)])
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? (string) $state : '')
                    ->icon(fn (int $state): ?string => $state > 0 ? 'heroicon-o-paper-clip' : null)
                    ->alignCenter(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(fn ($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpenses::route('/'),
            'create' => CreateExpense::route('/create'),
            'edit' => EditExpense::route('/{record}/edit'),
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
