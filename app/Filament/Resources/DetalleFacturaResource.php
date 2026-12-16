<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DetalleFacturaResource\Pages;
use App\Models\DetalleFactura;
use App\Models\Factura;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DetalleFacturaResource extends Resource
{
    protected static ?string $model = DetalleFactura::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Detalle Facturas';

    protected static ?string $modelLabel = 'Detalle de Factura';

    protected static ?string $pluralModelLabel = 'Detalles de Facturas';

    protected static ?string $navigationGroup = 'Gestión Comercial';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Detalle')
                    ->description('Datos del producto/servicio de la factura')
                    ->icon('heroicon-o-shopping-cart')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('factura_id')
                            ->label('Factura')
                            ->relationship('factura', 'numero')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('producto')
                            ->label('Producto/Servicio')
                            ->required()
                            ->maxLength(65535)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('cantidad')
                            ->label('Cantidad')
                            ->numeric()
                            ->default(1)
                            ->required()
                            ->minValue(1),
                        Forms\Components\TextInput::make('precio_unitario')
                            ->label('Precio Unitario')
                            ->numeric()
                            ->prefix('$')
                            ->required()
                            ->default(0),
                        Forms\Components\TextInput::make('descuento')
                            ->label('Descuento')
                            ->numeric()
                            ->prefix('$')
                            ->default(0),
                        Forms\Components\TextInput::make('iva')
                            ->label('IVA')
                            ->numeric()
                            ->prefix('$')
                            ->default(0),
                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix('$')
                            ->required()
                            ->default(0),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('factura.numero')
                    ->label('N° Factura')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary'),
                Tables\Columns\TextColumn::make('producto')
                    ->label('Producto/Servicio')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn ($record) => $record->producto)
                    ->wrap(),
                Tables\Columns\TextColumn::make('cantidad')
                    ->label('Cant.')
                    ->alignCenter()
                    ->sortable(),
                Tables\Columns\TextColumn::make('precio_unitario')
                    ->label('Precio Unit.')
                    ->money('COP')
                    ->alignEnd()
                    ->sortable(),
                Tables\Columns\TextColumn::make('descuento')
                    ->label('Descuento')
                    ->money('COP')
                    ->alignEnd()
                    ->color('danger')
                    ->sortable(),
                Tables\Columns\TextColumn::make('iva')
                    ->label('IVA')
                    ->money('COP')
                    ->alignEnd()
                    ->color('warning')
                    ->sortable(),
                Tables\Columns\TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->money('COP')
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('factura_id')
                    ->label('Factura')
                    ->relationship('factura', 'numero')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->label('Ver'),
                    Tables\Actions\EditAction::make()
                        ->label('Editar'),
                    Tables\Actions\DeleteAction::make()
                        ->label('Eliminar'),
                ])->color('info')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->tooltip('Acciones'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No hay detalles de facturas')
            ->emptyStateDescription('Los detalles se crean automáticamente al escanear facturas')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDetalleFacturas::route('/'),
            'create' => Pages\CreateDetalleFactura::route('/create'),
            'edit' => Pages\EditDetalleFactura::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }
}






























