<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConceptoResource\Pages;
use App\Models\Concepto;
use App\Models\Cliente;
use App\Models\DetalleFactura;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ConceptoResource extends Resource
{
    protected static ?string $model = Concepto::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Conceptos';

    protected static ?string $modelLabel = 'Concepto';

    protected static ?string $pluralModelLabel = 'Conceptos';

    protected static ?string $navigationGroup = 'Configuración Contable';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Concepto')
                    ->description('Asocia un producto/servicio con su cuenta contable')
                    ->icon('heroicon-o-tag')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('cliente_id')
                            ->label('Cliente')
                            ->relationship('cliente', 'nombres')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('nombre')
                            ->label('Producto/Servicio')
                            ->options(function (Forms\Get $get) {
                                $clienteId = $get('cliente_id');
                                if (!$clienteId) {
                                    return [];
                                }
                                
                                // Obtener productos únicos de las facturas del cliente
                                return DetalleFactura::whereHas('factura', function ($query) use ($clienteId) {
                                    $query->where('cliente_id', $clienteId);
                                })
                                ->distinct()
                                ->pluck('producto', 'producto')
                                ->toArray();
                            })
                            ->searchable()
                            ->required()
                            ->helperText('Selecciona primero un cliente para ver sus productos'),
                        Forms\Components\TextInput::make('cuenta_contable')
                            ->label('Cuenta Contable')
                            ->placeholder('Ej: 51050101')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\Toggle::make('es_servicio_voluntario')
                            ->label('¿Es servicio voluntario (propina)?')
                            ->helperText('Marcar si este concepto corresponde a propina')
                            ->default(false),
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
                Tables\Columns\TextColumn::make('nombre')
                    ->label('Producto/Servicio')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->nombre),
                Tables\Columns\TextColumn::make('cuenta_contable')
                    ->label('Cuenta Contable')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('success'),
                Tables\Columns\IconColumn::make('es_servicio_voluntario')
                    ->label('Serv. Voluntario')
                    ->boolean()
                    ->trueIcon('heroicon-o-gift')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('purple')
                    ->falseColor('gray'),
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
                Tables\Filters\TernaryFilter::make('estado')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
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
            ->emptyStateHeading('No hay conceptos configurados')
            ->emptyStateDescription('Asocia productos/servicios con cuentas contables por cliente')
            ->emptyStateIcon('heroicon-o-tag');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConceptos::route('/'),
            'create' => Pages\CreateConcepto::route('/create'),
            'edit' => Pages\EditConcepto::route('/{record}/edit'),
        ];
    }
}





























