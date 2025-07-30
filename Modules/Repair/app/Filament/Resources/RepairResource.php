<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Repair\Filament\Resources\RepairResource\Pages\ListRepairs;
use Modules\Repair\Filament\Resources\RepairResource\Pages\CreateRepair;
use Modules\Repair\Filament\Resources\RepairResource\Pages\EditRepair;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Ремонт';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),

                Action::make('sumbit')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('info')
                    ->label('')
                    ->schema([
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

                        DatePicker::make('repaired_at')
                            ->default(fn($record) => $record->repaired_at)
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
                            'repaired_at' => data_get($data, 'repaired_at'),
                        ]);
                        Notification::make()
                            ->title('Data saved successfully!')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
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
            'index' => ListRepairs::route('/'),
            'create' => CreateRepair::route('/create'),
            'edit' => EditRepair::route('/{record}/edit'),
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
