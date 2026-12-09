<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Cliente extends Model
{
    use HasFactory;
    protected $table = 'clientes';
    protected $guarded = ['id'];
    protected $casts = [
        'estado' => 'boolean',
    ];
    protected $hidden = [
        'created_at','updated_at'
    ];

    protected function nroDocumento(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => self::normalizarNit($value),
        );
    }

    public static function normalizarNit(string $nit): string
    {
        $nit = preg_replace('/[^0-9-]/', '', $nit);
        if (str_contains($nit, '-')) {
            $nit = explode('-', $nit)[0];
        }
        return $nit;
    }

    public static function existeNit(string $nit, ?int $exceptId = null): bool
    {
        $nitNormalizado = self::normalizarNit($nit);
        $query = self::where('nro_documento', $nitNormalizado);
        if ($exceptId) {
            $query->where('id', '!=', $exceptId);
        }
        return $query->exists();
    }

    public static function findByNit(string $nit): ?self
    {
        $nitNormalizado = self::normalizarNit($nit);
        return self::where('nro_documento', $nitNormalizado)->first();
    }

    public function conceptos()
    {
        return $this->hasMany(Concepto::class);
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class);
    }

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
