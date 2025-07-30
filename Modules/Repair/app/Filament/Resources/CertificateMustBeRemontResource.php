<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Repair\Filament\Resources\CertificateMustBeRemontResource\Pages\ManageCertificateMustBeRemont;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Filament\Pages\CertificatePage;
use Modules\Repair\Filament\Resources\CertificateMustBeRemontResource\Pages;
use Modules\Repair\Models\Certificate;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Repair;
use ZipArchive;

class CertificateMustBeRemontResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static ?string $slug = 'certificate-must-be-remont';

    protected static ?int $navigationSort = 4;

    protected static ?string $label = 'Требуется оформление';
    protected static ?string $pluralLabel = 'Требуется оформление';

    protected static string | \UnitEnum | null $navigationGroup = 'Сертификат';
    protected static ?string $navigationLabel = 'Требуется оформление';


    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-check';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('contract.number')
                    ->label('Договор')
                    ->sortable()
                    ->searchable(),


                TextColumn::make('receipt_date')
                    ->label('Дата приема')
                    ->sortable()
                    ->date(),

                TextColumn::make('contract.contragent.name')
                    ->label('Абонент')
                    ->description(function ($record) {
                        return $record->contract?->contragent?->phone;
                    })
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('device.factory_number')
                    ->label('Счетчик')
                    ->description(function ($record) {
                        return $record->device->model->name;
                    })
                    ->sortable()
                    ->searchable(),

                TextColumn::make('defect')
                    ->wrap()
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Неисправности и деффекты'),

                TextColumn::make('results')
                    ->getStateUsing(function ($record) {
                        $selectedServices = $record->usedServices()->with('service')->get()->pluck('service.name')->toArray();

                        $selectedParts = $record->usedParts()->with('part')->get()->pluck('part.name')->toArray();

                        return array_merge($selectedServices, $selectedParts);
                    })
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Результат'),

                TextColumn::make('counter_from')
                    ->label('Показания счётчика')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('payment')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Плата за услугу')
                    ->sortable()
                    ->alignRight()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                //diagnostics_payment
                TextColumn::make('payments_sum_amount')
                    ->sum(['payments' => function ($query) {
                        $query->where('for_diagnostics', true);
                    }], 'amount')
                    ->label('Диагностика')
                    ->alignCenter()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('debt')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->label('Долг')
                    ->alignRight()
                    ->numeric(decimalPlaces: 0, thousandsSeparator: ' '),

                TextColumn::make('comment')
                    ->label('Комментарий')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->wrap(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Скачать')
                    ->color('primary')
                    ->button()
                    ->action(function ($record) {
                        if (!$record->contract || $record->contract->documents->isEmpty()) {
                            Notification::make()
                                ->title('Fayllar topilmadi!')
                                ->danger()
                                ->send();
                            return;
                        }

                        $zipFileName = 'documents_' . now()->timestamp . '.zip';
                        $zipFilePath = storage_path('app/' . $zipFileName);

                        $zip = new ZipArchive();
                        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                            Notification::make()
                                ->title('ZIP yaratib bo‘lmadi!')
                                ->danger()
                                ->send();
                            return;
                        }

                        $addedFiles = 0;
                        foreach ($record->contract->documents as $document) {
                            if (file_exists($document->file)) {
                                $zip->addFile($document->file, basename($document->file));
                                $addedFiles++;
                            }
                        }

                        $zip->close();

                        if ($addedFiles === 0) {
                            Notification::make()
                                ->title('ZIP bo‘sh, hech qanday fayl qo‘shilmadi!')
                                ->danger()
                                ->send();
                            return;
                        }

                        return Response::download($zipFilePath)->deleteFileAfterSend(true);
                    }),

                Action::make('calculation')
                    ->icon('heroicon-o-calculator')
                    ->color(function ($record) {
                        return $record->seal_number ? 'gray' : 'info';
                    })
                    ->button()
                    ->label('Калькуляция')
                    ->url(fn($record) => CertificatePage::getUrl(['repair_id' => $record->id])),

                Action::make('certificate')
                    ->color('info')
                    ->button()
                    ->icon('heroicon-o-link')
                    ->label('')
                    ->action(function (Repair $record, $data) {
                        $record->update([
                            'certificate_url' => $data['certificate_url'],
                            'certified_at' => Carbon::now(),
                            'certified_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Успешно завершен')
                            ->success()
                            ->send();
                    })
                    ->schema([
                        TextInput::make('certificate_url')
                            ->default(fn(Repair $record) => $record->certificate_url)
                            ->label('Ссылка на сертификат')
                            ->required(),

                        Placeholder::make('Сертификат')
                            ->visible(fn(Repair $record) => $record->certificate_url)
                            ->content(function ($record) {
                                return new HtmlString("<a href='$record->certificate_url' target='_blank' style='color: #497adb; font-weight: bold;'>Открыть сертификат</a>");
                            })
                    ]),

                Action::make('sumbit')
                    ->icon('tni-certificate-o')
                    ->color('success')
                    ->visible(function ($record) {
                        return $record->seal_number;
                    })
                    ->button()
                    ->label('Подготовка сертификата')
                    ->url('http://uzsert.uz/comparator/devices')
                    ->openUrlInNewTab(),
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
            'index' => ManageCertificateMustBeRemont::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNotNull('repaired_at')
            ->where(function (Builder $query) {
                $query->where('status', '!=', RepairStatusesEnum::UNFIXABLE)
                    ->orWhereNull('status');
            })
            ->whereNull('certified_at')
            ->whereNull('issued_at')
            ->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['contragent', 'contract']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['contragent.name', 'contract.number'];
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
