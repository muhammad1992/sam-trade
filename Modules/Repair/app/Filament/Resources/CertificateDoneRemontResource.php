<?php

namespace Modules\Repair\Filament\Resources;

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
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Pages\CertificatePage;
use Modules\Repair\Filament\Resources\CertificateDoneRemontResource\Pages;
use Modules\Repair\Models\Certificate;

class CertificateDoneRemontResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static ?string $slug = 'certificate-done-remont';

    protected static ?int $navigationSort = 5;

    protected static ?string $label = 'Готовые сертификаты';
    protected static ?string $pluralLabel = 'Готовые сертификаты';

    protected static ?string $navigationGroup = 'Сертификат';
    protected static ?string $navigationLabel = 'Готовые сертификаты';

//    protected static ?string $breadcrumb = 'Сертификаты';

    protected static ?string $navigationIcon = 'heroicon-s-document-check';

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
                    ->label('Абонент')
                    ->description(function ($record) {
                        return $record->contract?->contragent?->phone;
                    })
                    ->searchable()
                    ->wrap()
                    ->sortable(),

                TextColumn::make('device.factory_number')
                    ->label('Счетчик')
                    ->description(function ($record) {
                        return $record->device->model->name;
                    })
                    ->searchable(),

                TextColumn::make('defect')
                    ->wrap()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Неисправности и деффекты'),

                TextColumn::make('results')
                    ->getStateUsing(function ($record) {
                        $selectedServices = $record->usedServices()->with('service')->get()->pluck('service.name')->toArray();

                        $selectedParts = $record->usedParts()->with('part')->get()->pluck('part.name')->toArray();

                        return array_merge($selectedServices, $selectedParts);
                    })
                    ->wrap()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Результат'),

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->searchable()
                    ->toggleable()
                    ->wrap(),

                //paid
                TextColumn::make('payments_sum_amount')
                    ->sum('payments', 'amount')
                    ->label('Оплата, сум')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                //diagnostics_payment
                TextColumn::make('payments_sum_amount')
                    ->sum(['payments' => function ($query) {
                        $query->where('for_diagnostics', true);
                    }], 'amount')
                    ->label('Диагностика')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                //certified_at
                TextColumn::make('certified_at')
                    ->label('Сертифицировано')
                    ->since()
                    ->dateTooltip(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                Action::make('calculation')
                    ->icon('heroicon-o-calculator')
                    ->color('gray')
                    ->button()
                    ->label('Калькуляция')
                    ->url(fn($record) => CertificatePage::getUrl(['repair_id' => $record->id])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(function ($query) {
                $query->orderByDesc('certified_at');
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCertificateDoneRemont::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNotNull('certified_at')
            ->where(function (Builder $query) {
                $query->where('status', '!=', RepairStatusesEnum::UNFIXABLE)
                    ->orWhereNull('status');
            })
            ->withoutGlobalScope(SoftDeletingScope::class);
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
