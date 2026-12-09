<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleFactura extends Model
{
    use HasFactory;

    protected $table = 'detalle_factura';

    protected $fillable = [
        'factura_id',
        'producto',
        'cantidad',
        'precio_unitario',
        'descuento',
        'subtotal',
        'iva',
        'cuenta_contable',
        'concepto_id',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'precio_unitario' => 'decimal:4',
        'descuento' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
    ];

    public function factura()
    {
        return $this->belongsTo(Factura::class);
    }

    public function concepto()
    {
        return $this->belongsTo(Concepto::class);
    }
}






























