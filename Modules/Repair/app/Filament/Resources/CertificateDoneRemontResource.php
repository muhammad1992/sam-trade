<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\DatePicker;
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
use Modules\Repair\Filament\Pages\CertificatePage;
use Modules\Repair\Filament\Resources\CertificateDoneRemontResource\Pages;
use Modules\Repair\Models\Certificate;
use Modules\Repair\Models\Repair;

class CertificateDoneRemontResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static ?string $slug = 'certificate-done-remont';

    protected static ?int $navigationSort = 5;

    protected static ?string $label = 'Сертификаты: оформленные';
    protected static ?string $pluralLabel = 'Сертификаты: оформленные';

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
                    ->searchable()
                    ->wrap()
                    ->label('Неисправности и деффекты'),

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->searchable()
                    ->wrap(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                Action::make('sumbit')
                    ->icon('heroicon-o-pencil')
                    ->color('info')
                    ->label('Изменять')
                    ->url(function (Certificate $certificate) {
                        return CertificatePage::getUrl(['repair_id'=>$certificate->id]);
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
            'index' => Pages\ListCertificateDoneRemont::route('/'),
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
