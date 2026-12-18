<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProvedoresResource\Pages;
use App\Filament\Resources\ProvedoresResource\RelationManagers;
use App\Models\Provedores;
use App\Models\Departamento;
use App\Models\Ciudad;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Enums\FiltersLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\ReplicateAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use Illuminate\Support\Collection;

class ProvedoresResource extends Resource
{
    protected static ?string $model = Provedores::class;

    protected static ?string $modelLabel = 'Proveedor';
    protected static ?string $navigationGroup = 'Gestión Comercial';
    protected static ?string $navigationIcon = 'feathericon-truck';
    protected static ?string $navigationLabel = 'Proveedores';
    protected static ?int $navigationSort = 2;
    protected static ?string $pluralModelLabel = 'Proveedores';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('estado', '=', 1)->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::where('estado', '=', '1')->count() < 1
            ? 'warning'
            : 'green';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Datos Personales')
                    ->description('Datos personales del proveedor')
                    ->schema([
                        Forms\Components\TextInput::make('nro_documento')
                            ->label('Nro. Documento')
                            ->numeric()
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('nombres')
                            ->required()
                            ->maxLength(255),
                    ])->columnSpan(2)
                    ->columns([
                        'md' => 2,
                        'lg' => 3,
                        'xl' => 3,
                    ])
                    ->collapsible(),
                Forms\Components\Section::make('Datos Contacto')
                    ->description('Datos de contacto')
                    ->schema([
                        Forms\Components\TextInput::make('celular')
                            ->tel()
                            ->required()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(100),
                    ])->columnSpan(1)->columns(2),
                Forms\Components\Section::make('Datos Ubicación')
                    ->description('Datos de ubicación')
                    ->schema([
                        Forms\Components\TextInput::make('direccion')
                            ->label('Dirección')
                            ->maxLength(255)
                            ->columnSpan(2),
                        Forms\Components\Select::make('departamento')
                            ->label('Departamento')
                            ->options(Departamento::query()->pluck('nombre', 'id'))
                            ->live()
                            ->afterStateHydrated(function (Set $set, Get $get, $record) {
                                if ($record && $record->ciudad_id) {
                                    $ciudad = Ciudad::find($record->ciudad_id);
                                    if ($ciudad) {
                                        $set('departamento', $ciudad->departamento_id);
                                    }
                                }
                            })
                            ->afterStateUpdated(fn (Set $set) => $set('ciudad_id', null))
                            ->dehydrated(false)
                            ->searchable(),
                        Forms\Components\Select::make('ciudad_id')
                            ->label('Ciudad')
                            ->options(fn (Get $get): Collection => Ciudad::query()
                                ->where('departamento_id', $get('departamento'))
                                ->pluck('nombre', 'id'))
                            ->searchable()
                            ->required(),
                    ])->columns(3),
                Forms\Components\Section::make('Cliente Asociado')
                    ->description('Cliente al que pertenece este proveedor')
                    ->schema([
                        Forms\Components\Select::make('cliente_id')
                            ->label('Cliente')
                            ->relationship('cliente', 'nombres')
                            ->searchable()
                            ->preload()
                            ->placeholder('Seleccionar cliente...'),
                    ])->columnSpan(1),
                Forms\Components\Toggle::make('estado')
                    ->required()
                    ->default(1),
                Forms\Components\Hidden::make('user_id')
                    ->default(Auth()->user()->id)
                    ->required(),
            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nro_documento')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('nombres')
                    ->searchable(),
                Tables\Columns\TextColumn::make('celular')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('direccion')
                    ->label('Dirección')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ciudad.departamento.nombre')
                    ->label('Departamento')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('ciudad.nombre')
                    ->label('Ciudad')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('cliente.nombres')
                    ->label('Cliente Asociado')
                    ->sortable()
                    ->searchable()
                    ->placeholder('Sin cliente')
                    ->badge()
                    ->color('info'),
                Tables\Columns\ToggleColumn::make('estado'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->sortable()
                    ->searchable()
                    ->toggleable()
                    ->extraAttributes(['class' => 'bg-gray-200']),
            ])
            ->filters([
                SelectFilter::make('cliente_id')
                    ->relationship('cliente', 'nombres')
                    ->label('Cliente Asociado')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ciudad_id')
                    ->relationship('ciudad', 'nombre')
                    ->label('Ciudad')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('estado')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
                SelectFilter::make('user_id')
                    ->relationship('user', 'name')
                    ->label('Usuario')
                    ->searchable()
                    ->preload(),
            ])
            ->persistFiltersInSession()
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    ReplicateAction::make()
                        ->label('Clonar')
                        ->successNotificationTitle('Registro clonado'),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                ])->color('info')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->tooltip('Acciones')
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    ExportBulkAction::make()->label('Exportar a Excel'),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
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
            'index' => Pages\ListProvedores::route('/'),
            'create' => Pages\CreateProvedores::route('/create'),
            'view' => Pages\ViewProvedores::route('/{record}'),
            'edit' => Pages\EditProvedores::route('/{record}/edit'),
        ];
    }
}
