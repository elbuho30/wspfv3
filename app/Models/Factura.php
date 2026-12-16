<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class Factura extends Model
{
    use HasFactory;

    protected $table = 'facturas';

    protected $fillable = [
        'numero',
        'fecha_emision',
        'hora_emision',
        'fecha_vencimiento',
        'valor_base',
        'valor_iva',
        'otros_impuestos',
        'valor_total',
        'cufe',
        'url_validacion',
        'nit_facturador',
        'doc_adquirente',
        'forma_pago',
        'moneda',
        'productos',
        'datos_completos',
        'archivo_pdf',
        'proveedor_id',
        'cliente_id',
        'user_id',
        'estado',
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'valor_base' => 'decimal:2',
        'valor_iva' => 'decimal:2',
        'otros_impuestos' => 'decimal:2',
        'valor_total' => 'decimal:2',
        'productos' => 'array',
        'datos_completos' => 'array',
        'estado' => 'boolean',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    /**
     * Relación con el proveedor (emisor de la factura)
     */
    public function proveedor()
    {
        return $this->belongsTo(Provedores::class, 'proveedor_id');
    }

    /**
     * Relación con el cliente (adquirente)
     */
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Relación con el usuario que registró la factura
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function detalles()
    {
        return $this->hasMany(DetalleFactura::class);
    }

    public function conceptos()
    {
        return $this->hasMany(Concepto::class);
    }

    public static function parsearMontoEscalar(mixed $valor): float
    {
        if ($valor === null || $valor === '') {
            return 0.0;
        }
        if (is_numeric($valor)) {
            return (float) $valor;
        }
        if (is_string($valor)) {
            $v = preg_replace('/[^0-9,.]/', '', $valor);
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);

            return (float) $v;
        }

        return 0.0;
    }

    /**
     * Devuelve los subtotales de las líneas SIN impuesto, o null si no hay
     * que cambiar nada.
     *
     * La IA a veces entrega el subtotal de cada producto con el impuesto
     * incluido (p. ej. INC de restaurantes). El cruce contable suma el
     * impuesto aparte, así que las líneas deben ir sin impuesto.
     *
     * Regla: se compara la suma de las líneas con el subtotal oficial de la
     * factura ($valorBase, ValFac del QR):
     *  - si ya coincide, no se cambia nada;
     *  - si coincide al quitar el impuesto de cada línea, se quita;
     *  - si coincide con base + impuestos de la factura y las líneas no traen
     *    su impuesto, se reparte de forma proporcional;
     *  - si no cuadra de ninguna forma, no se toca (null).
     * Las líneas de propina no cuentan en la comparación ni se modifican.
     *
     * @param  array<int|string, array{subtotal: float, impuesto?: float|null, propina?: bool}>  $lineas
     * @return array<int|string, float>|null
     */
    public static function subtotalesSinImpuesto(array $lineas, float $valorBase, float $impuestosFactura = 0): ?array
    {
        if ($valorBase <= 0 || empty($lineas)) {
            return null;
        }

        $tolerancia = max(1.0, $valorBase * 0.0005);
        $sumaSubtotales = 0.0;
        $sumaImpuestos = 0.0;
        $todasTraenImpuesto = true;

        foreach ($lineas as $linea) {
            if (!empty($linea['propina'])) {
                continue;
            }
            $sumaSubtotales += (float) $linea['subtotal'];
            if (isset($linea['impuesto']) && $linea['impuesto'] !== null) {
                $sumaImpuestos += (float) $linea['impuesto'];
            } else {
                $todasTraenImpuesto = false;
            }
        }

        if (abs($sumaSubtotales - $valorBase) <= $tolerancia) {
            return null;
        }

        $resultado = [];

        if ($todasTraenImpuesto && $sumaImpuestos > 0
            && abs($sumaSubtotales - $sumaImpuestos - $valorBase) <= $tolerancia) {
            foreach ($lineas as $clave => $linea) {
                $resultado[$clave] = !empty($linea['propina'])
                    ? (float) $linea['subtotal']
                    : round((float) $linea['subtotal'] - (float) ($linea['impuesto'] ?? 0), 2);
            }
            return $resultado;
        }

        if ($impuestosFactura > 0 && $sumaSubtotales > 0
            && abs($sumaSubtotales - ($valorBase + $impuestosFactura)) <= $tolerancia) {
            $factor = $valorBase / $sumaSubtotales;
            foreach ($lineas as $clave => $linea) {
                $resultado[$clave] = !empty($linea['propina'])
                    ? (float) $linea['subtotal']
                    : round((float) $linea['subtotal'] * $factor, 2);
            }
            return $resultado;
        }

        return null;
    }

    /**
     * Enlace de validación en la DIAN. Con CUFE se arma la consulta oficial,
     * porque url_validacion suele traer la página del proveedor tecnológico.
     */
    public function urlValidacionDian(): ?string
    {
        if (!empty($this->cufe)) {
            return 'https://catalogo-vpfe.dian.gov.co/document/searchqr?documentkey=' . urlencode(trim($this->cufe));
        }

        return $this->url_validacion ?: null;
    }

    public static function nombreProductoParecePropina(string $nombre): bool
    {
        $n = mb_strtolower(trim($nombre));

        return (bool) preg_match(
            '/\b(propina|servicio\s*voluntario|serv\.\s*voluntario|serv\s*voluntario|(^|\s)tip(\s|$))\b/iu',
            $n
        );
    }

    public function obtenerPropinaDesdeDatosCompletos(): float
    {
        $dc = $this->datos_completos;
        if (! is_array($dc)) {
            return 0.0;
        }
        $max = 0.0;
        foreach (
            [
                data_get($dc, 'factura.totales.propina'),
                data_get($dc, 'totales.propina'),
                data_get($dc, 'factura.propina'),
            ] as $candidato
        ) {
            $max = max($max, static::parsearMontoEscalar($candidato));
        }

        return $max;
    }

    public function sumarPropinaDesdeDetalles(?int $clienteId): float
    {
        $total = 0.0;
        foreach ($this->detalles as $detalle) {
            $nombreProductoNormalizado = mb_strtolower(trim($detalle->producto));
            $concepto = null;
            if ($clienteId) {
                $concepto = Concepto::where('cliente_id', $clienteId)
                    ->whereRaw('LOWER(TRIM(nombre)) = ?', [$nombreProductoNormalizado])
                    ->first();
            }
            $esServicioVoluntario = $concepto?->es_servicio_voluntario ?? false;
            if ($esServicioVoluntario || static::nombreProductoParecePropina($detalle->producto)) {
                $total += (float) $detalle->subtotal;
            }
        }

        return $total;
    }

    public function propinaParaCruce(?int $clienteId): float
    {
        return max(
            $this->sumarPropinaDesdeDetalles($clienteId),
            $this->obtenerPropinaDesdeDatosCompletos()
        );
    }

    public function indicaPropinaEnDocumento(?int $clienteId): bool
    {
        if ($this->obtenerPropinaDesdeDatosCompletos() > 0.009) {
            return true;
        }
        foreach ($this->detalles as $detalle) {
            if (static::nombreProductoParecePropina($detalle->producto)) {
                return true;
            }
        }
        $dc = $this->datos_completos;
        if (is_array($dc)) {
            // Solo los valores de texto: el JSON de la IA siempre trae la clave
            // "propina" (aunque valga 0), y buscarla en las claves daba el aviso
            // en todas las facturas.
            $mencionaPropina = false;
            array_walk_recursive($dc, function ($valor) use (&$mencionaPropina) {
                if (! $mencionaPropina && is_string($valor)) {
                    $texto = mb_strtolower($valor);
                    $mencionaPropina = str_contains($texto, 'propina')
                        || str_contains($texto, 'servicio voluntario')
                        || str_contains($texto, 'serv.voluntario');
                }
            });
            if ($mencionaPropina) {
                return true;
            }
        }

        return false;
    }
}

