<?php

namespace App\Exports;

use App\Models\Factura;
use App\Models\Cliente;
use App\Models\Concepto;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CruceContableExport implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected array $resumenCruce;
    protected array $facturasSeleccionadas;
    protected array $contrapartidasSeleccionadas;
    protected array $valoresContrapartidas;
    protected array $contrapartidas;
    protected ?int $clienteId;
    protected string $cuentaIvaManual;
    protected string $cuentaIncManual;
    protected string $cuentaPropinaManual;

    public function __construct(
        array $resumenCruce,
        array $facturasSeleccionadas,
        array $contrapartidasSeleccionadas,
        array $valoresContrapartidas,
        array $contrapartidas,
        ?int $clienteId,
        string $cuentaIvaManual = '',
        string $cuentaIncManual = '',
        string $cuentaPropinaManual = ''
    ) {
        $this->resumenCruce = $resumenCruce;
        $this->facturasSeleccionadas = $facturasSeleccionadas;
        $this->contrapartidasSeleccionadas = $contrapartidasSeleccionadas;
        $this->valoresContrapartidas = $valoresContrapartidas;
        $this->contrapartidas = $contrapartidas;
        $this->clienteId = $clienteId;
        $this->cuentaIvaManual = $cuentaIvaManual;
        $this->cuentaIncManual = $cuentaIncManual;
        $this->cuentaPropinaManual = $cuentaPropinaManual;
    }

    public function title(): string
    {
        return 'Cruce Contable';
    }

    public function headings(): array
    {
        return [
            'Tipo de comprobante',
            'Consecutivo',
            'Fecha de elaboración',
            'Sigla moneda',
            'Tasa de cambio',
            'Código cuenta contable',
            'Identificación tercero',
            'Sucursal',
            'Código pn',
            'Código de Acción',
            'Cantidad | Prefijo',
            'Consecutivo',
            'No. cuota',
            'Fecha vencimiento',
            'Código impuesto',
            'Código grupo activo fijo',
            'Código activo fijo',
            'Descripción',
            'Concepto',
            'Débito',
            'Crédito',
            'Observaciones',
            'Base gravable libre compras/ventas',
            'Base exenta',
            'Mes de cierre',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $consecutivo = 1;
        $tipoComprobante = 999;

        $idsFacturas = array_map('intval', array_values($this->facturasSeleccionadas));
        
        $facturas = Factura::with(['proveedor', 'detalles'])
            ->whereIn('id', $idsFacturas)
            ->get();

        $sumPropinaAuto = $facturas->sum(fn (Factura $f) => $f->propinaParaCruce($this->clienteId));
        $valorPropinaResumen = (float) ($this->resumenCruce['impuestos']['propina']['valor'] ?? 0);
        $propinaManualDistribuida = false;

        foreach ($facturas as $factura) {
            $nitTercero = $this->limpiarNit($factura->nit_facturador ?? $factura->proveedor?->nro_documento ?? '');
            $fechaEmision = $factura->fecha_emision?->format('d/m/Y') ?? now()->format('d/m/Y');
            $fechaVencimiento = $factura->fecha_vencimiento?->format('d/m/Y') ?? '';
            $mesEmision = $factura->fecha_emision?->format('m') ?? now()->format('m');
            $nroFactura = 'NRO FACT ' . $factura->numero;

            foreach ($factura->detalles as $detalle) {
                $nombreProductoNormalizado = mb_strtolower(trim($detalle->producto));
                
                $concepto = Concepto::where('cliente_id', $this->clienteId)
                    ->whereRaw('LOWER(TRIM(nombre)) = ?', [$nombreProductoNormalizado])
                    ->first();

                $esServicioVoluntario = $concepto?->es_servicio_voluntario ?? false;
                if ($esServicioVoluntario || Factura::nombreProductoParecePropina($detalle->producto)) {
                    continue;
                }

                $cuentaContable = $detalle->cuenta_contable;
                if (empty($cuentaContable) || $cuentaContable === 'Sin configurar') {
                    $cuentaContable = $concepto?->cuenta_contable ?? '';
                }
                
                $nombreConcepto = $detalle->producto;

                if (!empty($cuentaContable) && $cuentaContable !== 'Sin configurar') {
                    $rows[] = $this->crearFila(
                        $tipoComprobante,
                        $consecutivo,
                        $fechaEmision,
                        $cuentaContable,
                        $nitTercero,
                        1,
                        $fechaVencimiento,
                        $nroFactura,
                        $nombreConcepto,
                        $detalle->subtotal,
                        0,
                        $mesEmision
                    );
                }
            }

            $cuentaIva = $this->resumenCruce['impuestos']['iva']['cuenta'] ?? $this->cuentaIvaManual;
            if (!empty($cuentaIva) && $factura->valor_iva > 0) {
                $rows[] = $this->crearFila(
                    $tipoComprobante,
                    $consecutivo,
                    $fechaEmision,
                    $cuentaIva,
                    $nitTercero,
                    1,
                    $fechaVencimiento,
                    $nroFactura,
                    'CTA IVA',
                    $factura->valor_iva,
                    0,
                    $mesEmision
                );
            }

            $cuentaInc = $this->resumenCruce['impuestos']['inc']['cuenta'] ?? $this->cuentaIncManual;
            if (!empty($cuentaInc) && $factura->otros_impuestos > 0) {
                $rows[] = $this->crearFila(
                    $tipoComprobante,
                    $consecutivo,
                    $fechaEmision,
                    $cuentaInc,
                    $nitTercero,
                    1,
                    $fechaVencimiento,
                    $nroFactura,
                    'CTA INC',
                    $factura->otros_impuestos,
                    0,
                    $mesEmision
                );
            }

            $cuentaPropina = $this->resumenCruce['impuestos']['propina']['cuenta'] ?? $this->cuentaPropinaManual;
            $valorPropina = $factura->propinaParaCruce($this->clienteId);
            if ($valorPropina < 0.01 && ! $propinaManualDistribuida && $sumPropinaAuto < 0.01 && $valorPropinaResumen > 0.01) {
                $valorPropina = $valorPropinaResumen;
                $propinaManualDistribuida = true;
            }
            if (!empty($cuentaPropina) && $valorPropina > 0) {
                $rows[] = $this->crearFila(
                    $tipoComprobante,
                    $consecutivo,
                    $fechaEmision,
                    $cuentaPropina,
                    $nitTercero,
                    1,
                    $fechaVencimiento,
                    $nroFactura,
                    'PROPINA',
                    $valorPropina,
                    0,
                    $mesEmision
                );
            }
        }

        foreach ($this->contrapartidasSeleccionadas as $contrapartidaId) {
            $contrapartida = collect($this->contrapartidas)->firstWhere('id', $contrapartidaId);
            $valor = $this->valoresContrapartidas[$contrapartidaId] ?? 0;

            if ($contrapartida && $valor > 0) {
                $cliente = Cliente::find($this->clienteId);
                $nitCliente = $this->limpiarNit($cliente?->nro_documento ?? '');
                $primeraFactura = $facturas->first();
                $fechaContrapartida = $primeraFactura?->fecha_emision?->format('d/m/Y') ?? now()->format('d/m/Y');
                $mesContrapartida = $primeraFactura?->fecha_emision?->format('m') ?? now()->format('m');

                $rows[] = $this->crearFila(
                    $tipoComprobante,
                    $consecutivo,
                    $fechaContrapartida,
                    $contrapartida['cuenta_contable'],
                    $nitCliente,
                    1,
                    '',
                    '',
                    $contrapartida['descripcion'],
                    0,
                    $valor,
                    $mesContrapartida,
                    'Contrapartida - ' . $contrapartida['descripcion']
                );
            }
        }

        return $rows;
    }

    protected function crearFila(
        $tipoComprobante,
        $consecutivo,
        $fechaElaboracion,
        $cuentaContable,
        $nitTercero,
        $cantidad,
        $fechaVencimiento,
        $nroFactura,
        $nombreConcepto,
        $debito,
        $credito, 
        $mesCierre,
        $observaciones = ''
    ): array {
        return [
            $tipoComprobante,
            $consecutivo,
            $fechaElaboracion,
            'COP',
            '',
            $cuentaContable,
            $nitTercero,
            '',
            '',
            '',
            $cantidad,
            '',
            '',
            $fechaVencimiento,
            '',
            '',
            '',
            $nroFactura,
            $nombreConcepto,
            $debito > 0 ? number_format($debito, 2, ',', '.') : '',
            $credito > 0 ? number_format($credito, 2, ',', '.') : '',
            $observaciones,
            '',
            '',
            $mesCierre,
        ];
    }

    protected function limpiarNit(?string $nit): string
    {
        if (empty($nit)) {
            return '';
        }
        return preg_replace('/[^0-9]/', '', $nit);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFFF0000'],
                ],
            ],
        ];
    }
}
