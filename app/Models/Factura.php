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
            $blob = mb_strtolower(json_encode($dc, JSON_UNESCAPED_UNICODE));
            if (str_contains($blob, 'propina')
                || str_contains($blob, 'servicio voluntario')
                || str_contains($blob, 'serv.voluntario')) {
                return true;
            }
        }

        return false;
    }
}

