<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Schemas;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(true)
                    ->inline(false)
                    ->required(),

                TextInput::make('phone')
                    ->label('Телефон')
                    ->tel(),

                TextInput::make('email')
                    ->label('Email')
                    ->email(),

                TagsInput::make('inn')
                    ->label('ИНН')
                    ->placeholder('Введите ИНН и нажмите Enter')
                    ->nestedRecursiveRules(['string']),

                Textarea::make('address')
                    ->label('Адрес')
                    ->rows(3),

                Textarea::make('note')
                    ->label('Заметка')
                    ->rows(3),
            ]);
    }
}
