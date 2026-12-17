<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Notifications\Notification;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\DetalleFactura;
use App\Models\Concepto;
use App\Models\Impuesto;
use App\Models\Contrapartida;
use App\Exports\CruceContableExport;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Attributes\Computed;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class CruceContable extends Page implements HasForms
{
    use InteractsWithForms;
    use HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static string $view = 'filament.pages.cruce-contable';

    protected static ?string $navigationLabel = 'Cruce Contable';

    protected static ?string $title = 'Cruce Contable';

    protected static ?string $navigationGroup = 'Configuración Contable';

    protected static ?int $navigationSort = 3;

    public ?int $cliente_id = null;
    public array $facturasSeleccionadas = [];
    public array $datosFacturas = [];
    public array $resumenCruce = [];
    public array $contrapartidas = [];
    public array $contrapartidasSeleccionadas = [];
    public array $valoresContrapartidas = [];
    public array $cuentasManuales = [];
    public string $nuevaCuentaDescripcion = '';
    public string $nuevaCuentaCodigo = '';
    public float $nuevaCuentaValor = 0;
    public string $cuentaIvaManual = '';
    public string $cuentaIncManual = '';
    public string $cuentaPropinaManual = '';
    public string $valorPropinaManual = '';
    public float $totalDebitos = 0;
    public float $totalCreditos = 0;
    public float $balance = 0;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Seleccionar Cliente')
                    ->description('Selecciona un cliente para ver sus facturas')
                    ->icon('heroicon-o-user')
                    ->schema([
                        Select::make('cliente_id')
                            ->label('Cliente')
                            ->options(Cliente::where('estado', true)->pluck('nombres', 'id'))
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                $this->cliente_id = $state;
                                $this->facturasSeleccionadas = [];
                                $this->datosFacturas = [];
                                $this->resumenCruce = [];
                                $this->contrapartidas = [];
                                $this->contrapartidasSeleccionadas = [];
                                $this->valoresContrapartidas = [];
                                $this->cuentasManuales = [];
                                $this->nuevaCuentaDescripcion = '';
                                $this->nuevaCuentaCodigo = '';
                                $this->nuevaCuentaValor = 0;
                                $this->cuentaIvaManual = '';
                                $this->cuentaIncManual = '';
                                $this->cuentaPropinaManual = '';
                                $this->valorPropinaManual = '';
                                $this->totalDebitos = 0;
                                $this->totalCreditos = 0;
                                $this->balance = 0;
                                $this->cargarFacturasCliente();
                                $this->cargarContrapartidas();
                            }),
                    ]),
            ]);
    }

    public function cargarFacturasCliente(): void
    {
        if (!$this->cliente_id) {
            $this->datosFacturas = [];
            return;
        }

        $facturas = Factura::where('cliente_id', $this->cliente_id)
            ->where('estado', true)
            ->with(['detalles', 'proveedor'])
            ->orderBy('fecha_emision', 'desc')
            ->get();

        $this->datosFacturas = $facturas->map(function ($factura) {
            return [
                'id' => $factura->id,
                'numero' => $factura->numero,
                'fecha' => $factura->fecha_emision?->format('d/m/Y') ?? '-',
                'proveedor' => $factura->proveedor?->nombres ?? 'Sin proveedor',
                'valor_base' => $factura->valor_base,
                'valor_iva' => $factura->valor_iva,
                'otros_impuestos' => $factura->otros_impuestos,
                'valor_total' => $factura->valor_total,
            ];
        })->toArray();
    }

    public function toggleFactura(int $facturaId): void
    {
        if (in_array($facturaId, $this->facturasSeleccionadas)) {
            $this->facturasSeleccionadas = array_values(array_filter(
                $this->facturasSeleccionadas,
                fn($id) => $id !== $facturaId
            ));
        } else {
            $this->facturasSeleccionadas[] = $facturaId;
        }

        $this->calcularResumenCruce();
    }

    public function calcularResumenCruce(): void
    {
        if (empty($this->facturasSeleccionadas)) {
            $this->resumenCruce = [];
            return;
        }

        $conceptosPorCuenta = [];
        $totalIva = 0;
        $totalInc = 0;
        $totalPropinaAutocalculado = 0;
        $totalGeneral = 0;
        $muestraEntradaPropinaManual = false;

        $impuestoIva = Impuesto::where('cliente_id', $this->cliente_id)
            ->where('descripcion', 'LIKE', '%IVA%')
            ->first();
        $impuestoInc = Impuesto::where('cliente_id', $this->cliente_id)
            ->where('descripcion', 'LIKE', '%INC%')
            ->first();
        $impuestoPropina = Impuesto::where('cliente_id', $this->cliente_id)
            ->where('descripcion', 'LIKE', '%PROPINA%')
            ->first();

        foreach ($this->facturasSeleccionadas as $facturaId) {
            $factura = Factura::with('detalles')->find($facturaId);
            
            if (!$factura) continue;

            $totalIva += $factura->valor_iva;
            $totalInc += $factura->otros_impuestos;
            $totalGeneral += $factura->valor_total;

            foreach ($factura->detalles as $detalle) {
                $nombreProductoNormalizado = mb_strtolower(trim($detalle->producto));
                
                $concepto = Concepto::where('cliente_id', $this->cliente_id)
                    ->whereRaw('LOWER(TRIM(nombre)) = ?', [$nombreProductoNormalizado])
                    ->first();

                $esServicioVoluntario = $concepto?->es_servicio_voluntario ?? false;
                $parecePropina = Factura::nombreProductoParecePropina($detalle->producto);

                if ($esServicioVoluntario || $parecePropina) {
                    continue;
                }

                $cuentaContable = $detalle->cuenta_contable;
                if (empty($cuentaContable) || $cuentaContable === 'Sin configurar') {
                    $cuentaContable = $concepto?->cuenta_contable ?? 'Sin configurar';
                }
                
                $claveConcepto = $cuentaContable . "\0" . $nombreProductoNormalizado;

                if (!isset($conceptosPorCuenta[$claveConcepto])) {
                    $conceptosPorCuenta[$claveConcepto] = [
                        'cuenta_contable' => $cuentaContable,
                        'producto' => $detalle->producto,
                        'subtotal' => 0,
                        'iva' => 0,
                        'cantidad' => 0,
                        'es_servicio_voluntario' => false,
                    ];
                }

                $conceptosPorCuenta[$claveConcepto]['subtotal'] += $detalle->subtotal;
                $conceptosPorCuenta[$claveConcepto]['iva'] += $detalle->iva;
                $conceptosPorCuenta[$claveConcepto]['cantidad'] += $detalle->cantidad;
            }

            $propinaFactura = $factura->propinaParaCruce($this->cliente_id);
            $totalPropinaAutocalculado += $propinaFactura;
            if ($factura->indicaPropinaEnDocumento($this->cliente_id) && $propinaFactura < 0.01) {
                $muestraEntradaPropinaManual = true;
            }
        }

        $conceptos = array_values(array_map(
            fn (array $datos) => [
                'producto' => $datos['producto'],
                'cuenta_contable' => $datos['cuenta_contable'],
                'subtotal' => $datos['subtotal'],
                'iva' => $datos['iva'],
                'cantidad' => $datos['cantidad'],
                'es_servicio_voluntario' => $datos['es_servicio_voluntario'],
            ],
            $conceptosPorCuenta
        ));

        $cuentaIva = $impuestoIva?->cuenta_contable ?? null;
        if (!$cuentaIva && !empty($this->cuentaIvaManual)) {
            $cuentaIva = $this->cuentaIvaManual;
        }

        $cuentaInc = $impuestoInc?->cuenta_contable ?? null;
        if (!$cuentaInc && !empty($this->cuentaIncManual)) {
            $cuentaInc = $this->cuentaIncManual;
        }
 
        $cuentaPropina = $impuestoPropina?->cuenta_contable ?? null;
        if (!$cuentaPropina && !empty($this->cuentaPropinaManual)) {
            $cuentaPropina = $this->cuentaPropinaManual;
        }

        $manualPropina = $this->parsearValorMonetario($this->valorPropinaManual);
        $valorPropinaFinal = $totalPropinaAutocalculado >= 0.01 ? $totalPropinaAutocalculado : $manualPropina;
        $mostrarEntradaManual = $muestraEntradaPropinaManual && $totalPropinaAutocalculado < 0.01;

        $this->resumenCruce = [
            'conceptos' => $conceptos,
            'impuestos' => [
                'iva' => [
                    'descripcion' => 'IVA',
                    'cuenta' => $cuentaIva,
                    'cuenta_configurada' => $impuestoIva?->cuenta_contable ?? null,
                    'valor' => $totalIva,
                ],
                'inc' => [
                    'descripcion' => 'INC',
                    'cuenta' => $cuentaInc,
                    'cuenta_configurada' => $impuestoInc?->cuenta_contable ?? null,
                    'valor' => $totalInc,
                ],
                'propina' => [
                    'descripcion' => 'PROPINA',
                    'cuenta' => $cuentaPropina,
                    'cuenta_configurada' => $impuestoPropina?->cuenta_contable ?? null,
                    'valor' => $valorPropinaFinal,
                    'valor_automatico' => $totalPropinaAutocalculado,
                    'mostrar_entrada_manual' => $mostrarEntradaManual,
                ],
            ],
            'total_general' => $totalGeneral,
            'cuenta_cruce' => $totalGeneral,
        ];

        $this->calcularBalance();
    }

    public function getClienteNombre(): string
    {
        if (!$this->cliente_id) {
            return '';
        }
        
        return Cliente::find($this->cliente_id)?->nombres ?? '';
    }

    public function cargarContrapartidas(): void
    {
        if (!$this->cliente_id) {
            $this->contrapartidas = [];
            return;
        }

        $this->contrapartidas = Contrapartida::where('cliente_id', $this->cliente_id)
            ->where('estado', true)
            ->get()
            ->map(function ($contrapartida) {
                return [
                    'id' => $contrapartida->id,
                    'descripcion' => $contrapartida->descripcion,
                    'cuenta_contable' => $contrapartida->cuenta_contable,
                    'porcentaje' => $contrapartida->porcentaje,
                ];
            })
            ->toArray();

        // Inicializar valores en cero para cada contrapartida
        foreach ($this->contrapartidas as $contrapartida) {
            $this->valoresContrapartidas[$contrapartida['id']] = '';
        }
    }

    public function updated($name): void
    {
        if (str_starts_with($name, 'valoresContrapartidas.')) {
            $this->calcularBalance();

            return;
        }
        if ($name === 'valorPropinaManual') {
            $this->calcularResumenCruce();
        }
    }

    public function toggleContrapartida(int $contrapartidaId): void
    {
        if (in_array($contrapartidaId, $this->contrapartidasSeleccionadas)) {
            $this->contrapartidasSeleccionadas = array_values(array_filter(
                $this->contrapartidasSeleccionadas,
                fn($id) => $id !== $contrapartidaId
            ));
            // Limpiar el valor al deseleccionar
            $this->valoresContrapartidas[$contrapartidaId] = '';
        } else {
            $this->contrapartidasSeleccionadas[] = $contrapartidaId;
            $this->valoresContrapartidas[$contrapartidaId] ??= '';
        }

        $this->calcularBalance();
    }

    protected function parsearValorMonetario($valor): float
    {
        if ($valor === null || $valor === '') {
            return 0.0;
        }

        if (is_numeric($valor)) {
            return (float) $valor;
        }

        if (is_string($valor)) {
            $valor = trim($valor);
            if ($valor === '') {
                return 0.0;
            }
            $valor = str_replace(['$', ' '], '', $valor);
            
            if (preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,2})?$/', $valor)) {
                $valor = str_replace('.', '', $valor);
                $valor = str_replace(',', '.', $valor);
            } elseif (preg_match('/^\d{1,3}(,\d{3})*(\.\d{1,2})?$/', $valor)) {
                $valor = str_replace(',', '', $valor);
            } else {
                $valor = str_replace(',', '.', $valor);
            }
            
            return (float) $valor;
        }
        
        return 0.0;
    }

    public function calcularBalance(): void
    {
        // Total Débitos = cuenta cruce (total de facturas seleccionadas)
        $this->totalDebitos = $this->resumenCruce['cuenta_cruce'] ?? 0;
        
        // Total Créditos = suma solo de contrapartidas SELECCIONADAS
        $totalContrapartidas = 0;
        foreach ($this->contrapartidasSeleccionadas as $id) {
            $totalContrapartidas += $this->parsearValorMonetario($this->valoresContrapartidas[$id] ?? '');
        }
        $this->totalCreditos = $totalContrapartidas;
        
        // Balance = Débitos - Créditos (debe ser 0 para que esté cuadrado)
        $this->balance = $this->totalDebitos - $this->totalCreditos;
    }

    public function getEstadoBalance(): string
    {
        if (abs($this->balance) < 0.01) {
            return 'cuadrado';
        } elseif ($this->balance > 0) {
            return 'falta_credito';
        } else {
            return 'exceso_credito';
        }
    }

    public function agregarCuentaManual(): void
    {
        if (empty($this->nuevaCuentaDescripcion) || empty($this->nuevaCuentaCodigo)) {
            Notification::make()
                ->title('Error')
                ->body('Debes ingresar la descripción y el código de la cuenta')
                ->danger()
                ->send();
            return;
        }

        $id = 'manual_' . uniqid();
        
        $this->cuentasManuales[$id] = [
            'id' => $id,
            'descripcion' => $this->nuevaCuentaDescripcion,
            'cuenta_contable' => $this->nuevaCuentaCodigo,
            'valor' => floatval($this->nuevaCuentaValor),
        ];

        // Limpiar campos
        $this->nuevaCuentaDescripcion = '';
        $this->nuevaCuentaCodigo = '';
        $this->nuevaCuentaValor = 0;

        $this->calcularBalance();

        Notification::make()
            ->title('Cuenta agregada')
            ->body('La cuenta contable se agregó correctamente')
            ->success()
            ->send();
    }

    public function eliminarCuentaManual(string $id): void
    {
        unset($this->cuentasManuales[$id]);
        $this->calcularBalance();
    }

    public function actualizarCuentaManual(string $id, $valor): void
    {
        if (isset($this->cuentasManuales[$id])) {
            $this->cuentasManuales[$id]['valor'] = floatval($valor);
            $this->calcularBalance();
        }
    }

    public function actualizarCuentaIva($cuenta): void
    {
        $this->cuentaIvaManual = $cuenta;
        $this->calcularResumenCruce();
    }

    public function actualizarCuentaInc($cuenta): void
    {
        $this->cuentaIncManual = $cuenta;
        $this->calcularResumenCruce();
    }

    public function actualizarCuentaPropina($cuenta): void
    {
        $this->cuentaPropinaManual = $cuenta;
        $this->calcularResumenCruce();
    }

    /**
     * Líneas del débito con valor pero sin cuenta contable.
     */
    protected function lineasSinCuenta(): array
    {
        $faltantes = [];

        foreach ($this->resumenCruce['conceptos'] ?? [] as $concepto) {
            $cuenta = $concepto['cuenta_contable'] ?? null;
            if ((empty($cuenta) || $cuenta === 'Sin configurar') && (float) ($concepto['subtotal'] ?? 0) > 0) {
                $faltantes[] = 'Producto: ' . $concepto['producto'];
            }
        }

        foreach (['iva' => 'IVA', 'inc' => 'INC', 'propina' => 'Propina / servicio voluntario'] as $clave => $nombre) {
            $impuesto = $this->resumenCruce['impuestos'][$clave] ?? [];
            if (empty($impuesto['cuenta']) && (float) ($impuesto['valor'] ?? 0) > 0) {
                $faltantes[] = $nombre;
            }
        }

        return $faltantes;
    }

    public function exportarExcel()
    {
        if (empty($this->resumenCruce) || empty($this->facturasSeleccionadas)) {
            Notification::make()
                ->title('Error')
                ->body('No hay datos para exportar. Selecciona facturas primero.')
                ->danger()
                ->send();
            return;
        }

        // El Excel omite las líneas sin cuenta contable, así que saldría
        // descuadrado aunque la pantalla diga "cuadrado": se avisa antes.
        $faltantes = $this->lineasSinCuenta();
        if (!empty($faltantes)) {
            Notification::make()
                ->title('Faltan cuentas contables')
                ->body("Configura la cuenta de estas líneas antes de exportar, o el Excel quedará descuadrado:\n• " . implode("\n• ", $faltantes))
                ->warning()
                ->persistent()
                ->send();
            return;
        }

        $cliente = Cliente::find($this->cliente_id);
        $nombreArchivo = 'cruce_contable_' . ($cliente?->nombres ?? 'sin_cliente') . '_' . now()->format('Y-m-d_His') . '.xlsx';
        $nombreArchivo = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $nombreArchivo);

        $valoresContrapartidasNumericos = [];
        foreach ($this->valoresContrapartidas as $id => $v) {
            $valoresContrapartidasNumericos[$id] = $this->parsearValorMonetario($v);
        }

        return Excel::download(
            new CruceContableExport(
                $this->resumenCruce,
                $this->facturasSeleccionadas,
                $this->contrapartidasSeleccionadas,
                $valoresContrapartidasNumericos,
                $this->contrapartidas,
                $this->cliente_id,
                $this->cuentaIvaManual,
                $this->cuentaIncManual,
                $this->cuentaPropinaManual
            ),
            $nombreArchivo
        );
    }
}
