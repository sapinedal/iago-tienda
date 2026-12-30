<?php

namespace App\Filament\Resources\Usuarios;

use App\Filament\Support\Campos;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;

class UsuarioResource extends Resource
{
    private const ROLES = ['admin' => 'Administrador', 'vendedor' => 'Vendedor'];

    protected static ?string $model = User::class;

    protected static ?string $slug = 'usuarios';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'usuario';

    public static function form(Schema $schema): Schema
    {
        $propio = fn (?User $record) => $record?->is(auth()->user()) ?? false;

        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(120),
            TextInput::make('email')->label('Correo')->email()->required()->maxLength(190)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Contraseña')->password()->revealable()->rule(Password::default())
                ->required(fn (string $operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Vacía: conserva la actual.' : 'Mínimo 10 caracteres.'),
            Select::make('rol')->options(self::ROLES)->required()->default('vendedor')->disabled($propio)
                ->helperText('Vendedor: gestiona pedidos y consulta el catálogo, los cupones y las estadísticas.'),
            Toggle::make('activo')->default(true)->disabled($propio)->helperText('Apagado: no puede entrar al panel.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->description(fn (User $record) => $record->email),
                TextColumn::make('rol')->badge()->formatStateUsing(fn ($state) => self::ROLES[$state] ?? $state),
                IconColumn::make('doble_verificacion')->label('Doble verificación')->boolean()->state(fn (User $record) => filled($record->getAppAuthenticationSecret())),
                Campos::icono('activo'),
            ])
            ->recordActions([
                Action::make('quitar_verificacion')->label('Quitar doble verificación')->icon(Heroicon::OutlinedLockOpen)->color('gray')
                    ->visible(fn (User $record) => filled($record->getAppAuthenticationSecret()) && ! $record->is(auth()->user()))
                    ->authorize('update')->requiresConfirmation()
                    ->modalDescription('Úsalo si la persona perdió su celular. Podrá entrar solo con su contraseña hasta que la active de nuevo.')
                    ->action(function (User $record) {
                        $record->saveAppAuthenticationSecret(null);
                        $record->saveAppAuthenticationRecoveryCodes(null);
                    }),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsuarios::route('/'),
            'create' => Pages\CreateUsuario::route('/crear'),
            'edit' => Pages\EditUsuario::route('/{record}/editar'),
        ];
    }
}
