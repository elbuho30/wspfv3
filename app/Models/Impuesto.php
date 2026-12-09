<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Impuesto extends Model
{
    use HasFactory;

    protected $table = 'impuestos';

    protected $fillable = [
        'descripcion',
        'cuenta_contable',
        'cliente_id',
        'porcentaje',
        'estado',
    ];

    protected $casts = [
        'porcentaje' => 'decimal:2',
        'estado' => 'boolean',
    ];

    /**
     * Relación con el cliente
     */
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    protected $hidden = [
        'created_at',
        'updated_at',
    ];
}

