<?php

namespace App\Filament\Resources\Productos\RelationManagers;

use App\Filament\Support\Campos;
use App\Models\Variante;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class VariantesRelationManager extends RelationManager
{
    protected static string $relationship = 'variantes';

    protected static ?string $title = 'Precios y existencias';

    protected static ?string $modelLabel = 'combinación';

    protected static ?string $pluralModelLabel = 'combinaciones';

    private function opcion(): string
    {
        return $this->getOwnerRecord()->nombre_opcion ?: 'Opción';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('material')->required()->maxLength(60)->datalist(['Oro 18k', 'Plata 925'])
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, $get) => $rule
                    ->where('producto_id', $this->getOwnerRecord()->id)->where('opcion', trim((string) $get('opcion'))))
                ->validationMessages(['unique' => 'Esa combinación ya existe.']),
            TextInput::make('opcion')->label($this->opcion())->maxLength(60),
            Campos::pesos('precio')->helperText('Vacío muestra "Precio a consultar".'),
            Campos::pesos('precio_anterior')->label('Precio anterior')->gt('precio')->helperText('Aparece tachado. Úsalo solo si de verdad se vendió a ese precio.'),
            TextInput::make('existencias')->numeric()->integer()->minValue(0)->maxValue(99999)->helperText('Vacío: se hace por encargo, sin límite.'),
            Toggle::make('activa')->default(true)->inline(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('Precio y existencias se editan aquí mismo, en la tabla.')
            ->reorderable('orden')->defaultSort('orden')->paginated(false)
            ->columns([
                TextColumn::make('material'),
                TextColumn::make('opcion')->label($this->opcion())->placeholder('—'),
                TextInputColumn::make('precio')->label('Precio (COP)')->prefix('$')->inputMode('numeric')->mask(Campos::mascaraPesos())->placeholder('A consultar')
                    ->rules(['nullable', function (string $attribute, mixed $value, Closure $fail) {
                        if (leerPesos((string) $value) === null) {
                            $fail('Escribe un precio en pesos, sin decimales. Ejemplo: 440.000.');
                        }
                    }])
                    ->updateStateUsing(function (Variante $record, mixed $state) {
                        $record->update(['precio' => filled($state) ? leerPesos((string) $state) : null]);

                        return $record->precio;
                    }),
                TextInputColumn::make('existencias')->type('number')->rules(['nullable', 'integer', 'min:0', 'max:99999'])->placeholder('Sin límite'),
                ToggleColumn::make('activa'),
            ])
            ->headerActions([
                Action::make('generar')->label('Crear varias a la vez')->icon(Heroicon::OutlinedSquaresPlus)
                    ->schema([
                        Repeater::make('materiales')->minItems(1)->defaultItems(1)->columns(3)->addActionLabel('Agregar material')->schema([
                            TextInput::make('material')->required()->maxLength(60)->distinct()->datalist(['Oro 18k', 'Plata 925']),
                            Campos::pesos('precio')->placeholder('A consultar'),
                            TextInput::make('existencias')->numeric()->integer()->minValue(0)->maxValue(99999)->placeholder('Sin límite'),
                        ]),
                        TagsInput::make('opciones')->label($this->opcion())->placeholder('Escribe y pulsa Enter')->nestedRecursiveRules(['max:60'])
                            ->helperText('Se crea una combinación por cada material y cada valor. Las que ya existen no cambian.'),
                    ])
                    ->action(function (array $data) {
                        $dueno = $this->getOwnerRecord();
                        $orden = (int) $dueno->variantes()->max('orden');
                        $nuevas = 0;
                        foreach ($data['materiales'] as $m) {
                            foreach ($data['opciones'] ?: [''] as $opcion) {
                                $v = $dueno->variantes()->firstOrCreate(
                                    ['material' => trim($m['material']), 'opcion' => trim($opcion)],
                                    ['precio' => $m['precio'], 'existencias' => $m['existencias'], 'orden' => ++$orden],
                                );
                                $nuevas += (int) $v->wasRecentlyCreated;
                            }
                        }
                        Notification::make()->success()->title("Combinaciones creadas: {$nuevas}")->send();
                    }),
                CreateAction::make()->label('Agregar una'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
