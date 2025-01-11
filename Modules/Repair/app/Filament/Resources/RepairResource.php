<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Resources\RepairResource\Pages;
use Modules\Repair\Models\Repair;

class RepairResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static ?string $label = 'Ремонт';
    protected static ?string $pluralLabel = 'Ремонты';

    protected static ?string $slug = 'repairs';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Ремонт';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),

                Action::make('sumbit')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('info')
                    ->label('')
                    ->form([
                        TextInput::make('counter_from')
                            ->default(fn($record) => $record->counter_from)
                            ->label('Показание счётчика')
                            ->required(),

                        TextInput::make('result')
                            ->default(fn($record) => $record->result)
                            ->label('Результат')
                            ->required(),

                        Select::make('status')
                            ->default(fn($record) => $record->status)
                            ->label('Статус')
                            ->options(RepairStatusesEnum::getAllAsOptions())
                            ->required(),

                        DatePicker::make('verification_date')
                            ->default(fn($record) => $record->verification_date)
                            ->native(false)
                            ->default(Carbon::today())
                            ->label('Дата проверки')
                            ->required(),
                    ])
                    ->action(function (array $data, $record) {
                        $record->update([
                            'counter_from' => data_get($data, 'counter_from'),
                            'result' => data_get($data, 'result'),
                            'status' => data_get($data, 'status'),
                            'verification_date' => data_get($data, 'verification_date'),
                        ]);
                        Notification::make()
                            ->title('Data saved successfully!')
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListRepairs::route('/'),
            'create' => Pages\CreateRepair::route('/create'),
            'edit' => Pages\EditRepair::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}
