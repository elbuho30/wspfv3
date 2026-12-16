<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ImpuestoResource\Pages;
use App\Models\Impuesto;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ImpuestoResource extends Resource
{
    protected static ?string $model = Impuesto::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationLabel = 'Impuestos';

    protected static ?string $modelLabel = 'Impuesto';

    protected static ?string $pluralModelLabel = 'Impuestos';

    protected static ?string $navigationGroup = 'Configuración Contable';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Impuesto')
                    ->description('Configuración del impuesto y su cuenta contable por cliente')
                    ->icon('heroicon-o-receipt-percent')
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
                            ->placeholder('Ej: IVA, INC')
                            ->required()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('cuenta_contable')
                            ->label('Cuenta Contable')
                            ->placeholder('Ej: 6101')
                            ->required()
                            ->maxLength(20),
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
                    ->color('info'),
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
            ->emptyStateHeading('No hay impuestos configurados')
            ->emptyStateDescription('Configura los impuestos como IVA, INC, etc.')
            ->emptyStateIcon('heroicon-o-receipt-percent');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListImpuestos::route('/'),
            'create' => Pages\CreateImpuesto::route('/create'),
            'edit' => Pages\EditImpuesto::route('/{record}/edit'),
        ];
    }
}

