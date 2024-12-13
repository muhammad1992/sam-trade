<?php

namespace Modules\Repair\Filament\Resources;

use App\Filament\Resources\DevicePartResource\Pages;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Models\DevicePart;

class DevicePartResource extends Resource
{
    protected static ?string $model = DevicePart::class;

    protected static ?string $slug = 'device-parts';

    protected static ?string $navigationGroup = 'Карточка';

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Части устройства';
    protected static ?string $label = 'Часть устройства';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'name')
                    ->required(),

                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                TextInput::make('title_uz')
                    ->label('Название уз'),

                TextInput::make('title_ru')
                    ->label('Название ру'),

                TextInput::make('description_uz')
                    ->label('Описание уз'),

                TextInput::make('description_ru')
                    ->label('Описание ру'),

                Toggle::make('status')
                    ->label('Статус')
                    ->required(),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?DevicePart $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?DevicePart $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')
                    ->wrap()
                    ->searchable()
                    ->label('Категория')
                    ->sortable(),

                TextColumn::make('name')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title_uz')
                    ->searchable()
                    ->label('Название уз')
                    ->wrap(),

                TextColumn::make('title_ru')
                    ->label('Название ру')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('description_uz')
                    ->label('Описание уз')
                    ->searchable(),

                TextColumn::make('description_ru')
                    ->label('Описание ру')
                    ->searchable(),

                IconColumn::make('status')
                    ->boolean()
                    ->label('Статус'),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \Modules\Repair\Filament\Resources\DevicePartResource\Pages\ListDeviceParts::route('/'),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['category']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'category.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->category) {
            $details['Category'] = $record->category->name;
        }

        return $details;
    }
}
