<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContrapartidaResource\Pages;
use App\Models\Contrapartida;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContrapartidaResource extends Resource
{
    protected static ?string $model = Contrapartida::class;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Contrapartidas';

    protected static ?string $modelLabel = 'Contrapartida';

    protected static ?string $pluralModelLabel = 'Contrapartidas';

    protected static ?string $navigationGroup = 'Configuración Contable';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información de la Contrapartida')
                    ->description('Configuración de cuentas crédito para el cruce contable')
                    ->icon('heroicon-o-scale')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('cliente_id')
                            ->label('Cliente')
                            ->relationship('cliente', 'nombres')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('descripcion')
                            ->label('Descripción')
                            ->placeholder('Ej: Cuenta por pagar, Banco')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('cuenta_contable')
                            ->label('Cuenta Contable (Crédito)')
                            ->placeholder('Ej: 052680')
                            ->required()
                            ->maxLength(20)
                            ->inputMode('numeric')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set) {
                                $normalized = Contrapartida::normalizeCuentaContable($state);
                                if ($normalized !== null && $normalized !== $state) {
                                    $set('cuenta_contable', $normalized);
                                }
                            })
                            ->helperText('Si la cuenta tiene menos de 6 dígitos, se completan con ceros a la izquierda al salir del campo (ej. 52680 → 052680).'),
                        Forms\Components\TextInput::make('porcentaje')
                            ->label('Porcentaje (%)')
                            ->numeric()
                            ->suffix('%')
                            ->default(0),
                        Forms\Components\Toggle::make('estado')
                            ->label('Activo')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cliente.nombres')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->limit(25),
                Tables\Columns\TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('cuenta_contable')
                    ->label('Cuenta Contable')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('porcentaje')
                    ->label('Porcentaje')
                    ->suffix('%')
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('estado')
                    ->label('Estado')
                    ->boolean(),
            ])
            ->defaultSort('cliente_id')
            ->filters([
                Tables\Filters\SelectFilter::make('cliente_id')
                    ->label('Cliente')
                    ->relationship('cliente', 'nombres')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ])->color('info')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->tooltip('Acciones'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No hay contrapartidas configuradas')
            ->emptyStateDescription('Configura las cuentas crédito para el cruce contable')
            ->emptyStateIcon('heroicon-o-scale');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContrapartidas::route('/'),
            'create' => Pages\CreateContrapartida::route('/create'),
            'edit' => Pages\EditContrapartida::route('/{record}/edit'),
        ];
    }
}

