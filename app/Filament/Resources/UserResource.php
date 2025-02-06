<?php

namespace App\Filament\Resources;

use App\Enums\RolesEnum;
use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\Role;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $label = 'Пользователь';
    protected static ?string $pluralLabel = 'Пользователи';

//    protected static ?string $slug = 'users2';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Управление пользователями';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        $fields = [
            Forms\Components\TextInput::make('name')
                ->label('Имя')
                ->required()
                ->maxLength(255),

            Forms\Components\Select::make('roles')
                ->relationship('roles', 'name')
                ->options(function () {
                    $roles = Role::all()->pluck('name', 'id');

                    return $roles->map(function ($role) {
                        return RolesEnum::tryFrom($role)?->label();
                    });
                })
                ->required()
//                ->multiple()
                ->label('Роль'),

            Forms\Components\TextInput::make('username')
                ->label('Логин')
                ->required()
                ->maxLength(255),

            Forms\Components\TextInput::make('password')
                ->label('Пароль')
                ->password()
                ->required(fn(string $operation): bool => 'create' === $operation)
                ->maxLength(255)
                ->dehydrateStateUsing(static function ($state, $record) use ($form) {
                    return !empty($state)
                        ? Hash::make($state)
                        : $record->password;
                }),

            Forms\Components\TextInput::make('email')
                ->label('Электронная почта')
                ->email()
                ->maxLength(255),

//                Forms\Components\DateTimePicker::make('email_verified_at'),

            Forms\Components\Toggle::make('status')
                ->label('Актив')
                ->inline(false)
                ->required()
                ->default(User::STATUS_ACTIVE)
                ->onIcon('heroicon-o-check')
                ->offIcon('heroicon-o-x-mark')
                ->onColor('success')
                ->offColor('danger'),

        ];

//        if (config('filament-user.shield')) {
//            $rows[] =
//        }

        return $form
            ->schema($fields);
    }

    public static function table(Table $table): Table
    {
//        !config('filament-user.impersonate') ?: $table->actions([Impersonate::make('impersonate')]);

        return $table
            ->columns([

                Tables\Columns\TextColumn::make('name')
                    ->label('Имя')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('roles.name')
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(function ($state) {
                        if (str_contains($state, ', '))
                            $roles = explode(', ', $state);
                        else
                            $roles = [$state];
                        $res = array_map(function ($value) {
                            return RolesEnum::tryFrom($value)?->label();
                        }, $roles);

                        return implode(', ', $res);
                    })
                    ->searchable()
                    ->label('Роль')
                    ->sortable(),

//                Tables\Columns\TextColumn::make('username')
//                    ->label('Логин')
//                    ->searchable(),
//                Tables\Columns\TextColumn::make('email')
//                    ->label('Электронная почта')
//                    ->searchable(),
//                Tables\Columns\TextColumn::make('email_verified_at')
//                    ->dateTime()
//                    ->sortable(),
                Tables\Columns\IconColumn::make('status')
                    ->boolean()
                    ->label('Актив')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([

                Filter::make('filters')
                    ->form([
                        Forms\Components\Select::make('role_id')
                            ->label('Роль')
                            ->options(function () {
                                $roles = Role::all()->pluck('name', 'id');

                                return $roles->map(function ($role) {
                                    return RolesEnum::tryFrom($role)?->label();
                                });
                            }),

                        Forms\Components\Toggle::make('active')
                            ->inline(false)
                            ->label('Актив')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpan(2)
                    ->query(function ($query, $data) {

                        if ($data['role_id'])
                            $query->whereHas('roles', function ($query) use ($data) {
                                $query->where('id', $data['role_id']);
                            });

                        if ($data['active'])
                            $query->where('status', User::STATUS_ACTIVE);
                        else
                            $query->where('status', User::STATUS_INACTIVE);
                    })
            ], Tables\Enums\FiltersLayout::AboveContent)
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
//                \STS\FilamentImpersonate\Tables\Actions\Impersonate::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('director');
    }
}
