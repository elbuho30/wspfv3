<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Concepto extends Model
{
    use HasFactory;

    protected $table = 'conceptos';

    protected $fillable = [
        'nombre',
        'cuenta_contable',
        'es_servicio_voluntario',
        'cliente_id',
        'factura_id',
        'estado',
    ];

    protected $casts = [
        'estado' => 'boolean',
        'es_servicio_voluntario' => 'boolean',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class);
    }

    public function detalles()
    {
        return $this->hasMany(DetalleFactura::class);
    }

    public static function buscarCuentaContablePorProducto(string $nombreProducto, int $clienteId): ?string
    {
        $nombreNormalizado = self::normalizarNombreProducto($nombreProducto);
        
        $concepto = self::where('cliente_id', $clienteId)
            ->whereNotNull('cuenta_contable')
            ->where('cuenta_contable', '!=', '')
            ->get()
            ->first(function ($concepto) use ($nombreNormalizado) {
                return self::normalizarNombreProducto($concepto->nombre) === $nombreNormalizado;
            });
        
        return $concepto?->cuenta_contable;
    }

    public static function normalizarNombreProducto(string $nombre): string
    {
        $nombre = mb_strtolower(trim($nombre));
        $nombre = preg_replace('/\s+/', ' ', $nombre);
        return $nombre;
    }
}





























