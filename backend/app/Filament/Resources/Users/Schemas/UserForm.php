<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account Information')
                    ->schema([
                        TextInput::make('name')
                            ->required(),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context) => $context === 'create')
                            ->placeholder(fn (string $context) => $context === 'edit' ? 'Leave blank to keep current password' : ''),
                        DateTimePicker::make('email_verified_at')
                            ->label('Email Verified At'),
                    ])
                    ->columns(2),

                Section::make('Roles & Permissions')
                    ->schema([
                        Select::make('roles')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload()
                            ->searchable()
                            ->helperText('Assign roles to user'),
                        CheckboxList::make('permissions')
                            ->label('Direct Permissions (override role permissions)')
                            ->options(Permission::pluck('name', 'id'))
                            ->columns(3)
                            ->gridDirection('row')
                            ->bulkToggleable()
                            ->searchable()
                            ->helperText('These permissions are added directly to the user, beyond their role permissions')
                            ->afterStateHydrated(function (CheckboxList $component, $state, $record) {
                                if ($record) {
                                    // Get all permissions from roles
                                    $rolePermissions = $record->getPermissionsViaRoles()->pluck('id')->toArray();
                                    // Get direct permissions
                                    $directPermissions = $record->permissions->pluck('id')->toArray();
                                    // Combine both
                                    $allPermissions = array_unique(array_merge($rolePermissions, $directPermissions));
                                    $component->state($allPermissions);
                                }
                            })
                            ->dehydrated(fn ($state, $record) => $record ? array_diff($state ?? [], $record->getPermissionsViaRoles()->pluck('id')->toArray()) : $state),
                    ]),
            ]);
    }
}
