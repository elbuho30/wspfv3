<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Provedores extends Model
{
    use HasFactory;

    protected $fillable = [
        'nro_documento',
        'nombres',
        'apellidos',
        'celular',
        'email',
        'direccion',
        'ciudad_id',
        'estado',
        'user_id',
        'cliente_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at'
    ];

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación con el cliente asociado a este proveedor
     */
    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Relación con las facturas de este proveedor
     */
    public function facturas()
    {
        return $this->hasMany(Factura::class, 'proveedor_id');
    }
}
