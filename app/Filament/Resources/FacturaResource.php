<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FacturaResource\Pages;
use App\Filament\Resources\FacturaResource\RelationManagers;
use App\Models\Factura;
use App\Models\Provedores;
use App\Models\Cliente;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class FacturaResource extends Resource
{
    protected static ?string $model = Factura::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Facturas';

    protected static ?string $modelLabel = 'Factura';

    protected static ?string $pluralModelLabel = 'Facturas';

    protected static ?string $navigationGroup = 'Gestión Comercial';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información de la Factura')
                    ->description('Datos principales de la factura electrónica')
                    ->icon('heroicon-o-document-text')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('numero')
                            ->label('Número de Factura')
                            ->required()
                            ->maxLength(255)
                            ->disabled(),
                        Forms\Components\DatePicker::make('fecha_emision')
                            ->label('Fecha de Emisión')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\TextInput::make('hora_emision')
                            ->label('Hora'),
                        Forms\Components\DatePicker::make('fecha_vencimiento')
                            ->label('Fecha de Vencimiento')
                            ->displayFormat('d/m/Y'),
                        Forms\Components\TextInput::make('forma_pago')
                            ->label('Forma de Pago'),
                        Forms\Components\TextInput::make('moneda')
                            ->default('COP'),
                    ]),

                Forms\Components\Section::make('Valores')
                    ->description('Montos de la factura')
                    ->icon('heroicon-o-currency-dollar')
                    ->columns(4)
                    ->schema([
                        Forms\Components\TextInput::make('valor_base')
                            ->label('Subtotal')
                            ->numeric()
                            ->prefix('$')
                            ->disabled(),
                        Forms\Components\TextInput::make('valor_iva')
                            ->label('IVA')
                            ->numeric()
                            ->prefix('$')
                            ->disabled(),
                        Forms\Components\TextInput::make('otros_impuestos')
                            ->label('Otros Impuestos')
                            ->numeric()
                            ->prefix('$')
                            ->disabled(),
                        Forms\Components\TextInput::make('valor_total')
                            ->label('Total')
                            ->numeric()
                            ->prefix('$')
                            ->disabled()
                            ->extraAttributes(['class' => 'font-bold']),
                    ]),

                Forms\Components\Section::make('CUFE y Validación DIAN')
                    ->description('Código único de factura electrónica')
                    ->icon('heroicon-o-qr-code')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('cufe')
                            ->label('CUFE')
                            ->disabled()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('url_validacion')
                            ->label('URL de Validación DIAN')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Productos')
                    ->description('Detalle completo de los productos de la factura')
                    ->icon('heroicon-o-shopping-cart')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Placeholder::make('productos_tabla')
                            ->label('')
                            ->content(function ($record) {
                                if (!$record || empty($record->productos)) {
                                    return 'Sin productos';
                                }
                                
                                $html = '<div class="overflow-x-auto">';
                                $html .= '<table class="w-full text-sm border-collapse border border-gray-300 dark:border-gray-600">';
                                $html .= '<thead>';
                                $html .= '<tr class="bg-primary-100 dark:bg-primary-900/50">';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-left font-semibold">Código</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-center font-semibold">Cant.</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-center font-semibold">Unidad</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-left font-semibold" style="min-width: 250px;">Descripción del Producto</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-right font-semibold">Precio Unit.</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-right font-semibold">Descuento</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-center font-semibold">Impuestos</th>';
                                $html .= '<th class="p-2 border border-gray-300 dark:border-gray-600 text-right font-semibold">Subtotal</th>';
                                $html .= '</tr></thead><tbody>';
                                
                                $totalSubtotal = 0;
                                $totalDescuento = 0;
                                $totalImpuestos = 0;
                                
                                foreach ($record->productos as $index => $producto) {
                                    $bgClass = $index % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-gray-50 dark:bg-gray-800';
                                    $html .= '<tr class="' . $bgClass . '">';
                                    
                                    // Código
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 font-mono text-xs">' . ($producto['codigo'] ?? '-') . '</td>';
                                    
                                    // Cantidad
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-center font-medium">' . ($producto['cantidad'] ?? '-') . '</td>';
                                    
                                    // Unidad de medida
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-center text-xs">' . ($producto['unidad_medida'] ?? '-') . '</td>';
                                    
                                    // Descripción del producto
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600">' . ($producto['producto'] ?? '-') . '</td>';
                                    
                                    // Precio unitario
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-right">$' . number_format($producto['precio_unitario'] ?? 0, 2, ',', '.') . '</td>';
                                    
                                    // Descuento
                                    $descuento = $producto['descuento'] ?? 0;
                                    $totalDescuento += $descuento;
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-right text-danger-600">';
                                    $html .= $descuento > 0 ? '-$' . number_format($descuento, 2, ',', '.') : '-';
                                    $html .= '</td>';
                                    
                                    // Impuestos (mostrar cada impuesto)
                                    $impuestos = $producto['impuestos'] ?? [];
                                    $impuestosHtml = '';
                                    $impuestoProducto = 0;
                                    if (!empty($impuestos)) {
                                        foreach ($impuestos as $impuesto) {
                                            $nombre = $impuesto['nombre'] ?? 'IMP';
                                            $porcentaje = $impuesto['porcentaje'] ?? 0;
                                            $monto = $impuesto['monto'] ?? 0;
                                            $impuestoProducto += $monto;
                                            $impuestosHtml .= '<div class="text-xs">';
                                            $impuestosHtml .= '<span class="font-medium text-success-600 dark:text-success-400">' . $nombre . '</span>';
                                            $impuestosHtml .= ' <span class="text-gray-500">(' . $porcentaje . '%)</span>';
                                            $impuestosHtml .= ' <span class="font-medium">$' . number_format($monto, 2, ',', '.') . '</span>';
                                            $impuestosHtml .= '</div>';
                                        }
                                    } else {
                                        $impuestosHtml = '<span class="text-gray-400">-</span>';
                                    }
                                    $totalImpuestos += $impuestoProducto;
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600">' . $impuestosHtml . '</td>';
                                    
                                    // Subtotal
                                    $subtotal = $producto['subtotal'] ?? 0;
                                    $totalSubtotal += $subtotal;
                                    $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-right font-semibold">$' . number_format($subtotal, 2, ',', '.') . '</td>';
                                    
                                    $html .= '</tr>';
                                }
                                
                                // Fila de totales
                                $html .= '<tr class="bg-primary-50 dark:bg-primary-900/30 font-bold">';
                                $html .= '<td colspan="5" class="p-2 border border-gray-300 dark:border-gray-600 text-right">TOTALES:</td>';
                                $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-right text-danger-600">';
                                $html .= $totalDescuento > 0 ? '-$' . number_format($totalDescuento, 2, ',', '.') : '-';
                                $html .= '</td>';
                                $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-right text-success-600">$' . number_format($totalImpuestos, 2, ',', '.') . '</td>';
                                $html .= '<td class="p-2 border border-gray-300 dark:border-gray-600 text-right text-primary-600 dark:text-primary-400">$' . number_format($totalSubtotal, 2, ',', '.') . '</td>';
                                $html .= '</tr>';
                                
                                $html .= '</tbody></table></div>';
                                
                                // Agregar resumen
                                $html .= '<div class="mt-4 p-3 bg-gray-100 dark:bg-gray-800 rounded-lg">';
                                $html .= '<div class="text-sm text-gray-600 dark:text-gray-400">';
                                $html .= '<span class="font-medium">Total de productos:</span> ' . count($record->productos);
                                $html .= '</div></div>';
                                
                                return new \Illuminate\Support\HtmlString($html);
                            }),
                    ]),

                Forms\Components\Section::make('Estado')
                    ->schema([
                        Forms\Components\Toggle::make('estado')
                            ->label('Activa')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('numero')
                    ->label('N° Factura')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Número copiado'),
                Tables\Columns\TextColumn::make('fecha_emision')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('proveedor.nombres')
                    ->label('Proveedor')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn ($record) => $record->proveedor?->nombres),
                Tables\Columns\TextColumn::make('cliente.nombres')
                    ->label('Cliente')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn ($record) => $record->cliente?->nombres),
                Tables\Columns\TextColumn::make('valor_total')
                    ->label('Total')
                    ->money('COP')
                    ->sortable()
                    ->alignEnd()
                    ->weight('bold')
                    ->color('success'),
                Tables\Columns\IconColumn::make('cufe')
                    ->label('CUFE')
                    ->icon(fn ($state) => $state ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle')
                    ->color(fn ($state) => $state ? 'success' : 'danger')
                    ->tooltip(fn ($record) => $record->cufe ? 'CUFE: ' . substr($record->cufe, 0, 20) . '...' : 'Sin CUFE'),
                Tables\Columns\IconColumn::make('estado')
                    ->label('Estado')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registrada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('proveedor_id')
                    ->label('Proveedor')
                    ->relationship('proveedor', 'nombres')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('cliente_id')
                    ->label('Cliente')
                    ->relationship('cliente', 'nombres')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('fecha_emision')
                    ->form([
                        Forms\Components\DatePicker::make('desde')
                            ->label('Desde'),
                        Forms\Components\DatePicker::make('hasta')
                            ->label('Hasta'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['desde'],
                                fn (Builder $query, $date): Builder => $query->whereDate('fecha_emision', '>=', $date),
                            )
                            ->when(
                                $data['hasta'],
                                fn (Builder $query, $date): Builder => $query->whereDate('fecha_emision', '<=', $date),
                            );
                    }),
                Tables\Filters\TernaryFilter::make('estado')
                    ->label('Estado')
                    ->placeholder('Todas')
                    ->trueLabel('Activas')
                    ->falseLabel('Inactivas'),
            ])
            ->actions([
                Tables\Actions\Action::make('validar_dian')
                    ->label('DIAN')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('success')
                    ->url(fn ($record) => $record->urlValidacionDian())
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => $record->cufe || $record->url_validacion),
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
            ->emptyStateHeading('No hay facturas registradas')
            ->emptyStateDescription('Las facturas se crean automáticamente desde el Escáner de Facturas')
            ->emptyStateIcon('heroicon-o-document-text')
            ->emptyStateActions([
                Tables\Actions\Action::make('ir_escaner')
                    ->label('Ir al Escáner de Facturas')
                    ->url(fn () => route('filament.admin.pages.lector-pdf'))
                    ->icon('heroicon-o-qr-code'),
            ]);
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
            'index' => Pages\ListFacturas::route('/'),
            'create' => Pages\CreateFactura::route('/create'),
            'view' => Pages\ViewFactura::route('/{record}'),
            'edit' => Pages\EditFactura::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }
}
