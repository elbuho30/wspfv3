<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contrapartida extends Model
{
    use HasFactory;

    public const CUENTA_CONTABLE_LONGITUD_MINIMA = 6;

    protected $table = 'contrapartidas';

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

    public static function normalizeCuentaContable(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }
        $digits = preg_replace('/\D/', '', $trimmed) ?? '';
        if ($digits === '') {
            return $trimmed;
        }
        if (strlen($digits) < self::CUENTA_CONTABLE_LONGITUD_MINIMA) {
            return str_pad($digits, self::CUENTA_CONTABLE_LONGITUD_MINIMA, '0', STR_PAD_LEFT);
        }

        return $digits;
    }

    public function getCuentaContableAttribute($value): ?string
    {
        return static::normalizeCuentaContable($value);
    }

    public function setCuentaContableAttribute(?string $value): void
    {
        $normalized = static::normalizeCuentaContable($value);
        $this->attributes['cuenta_contable'] = $normalized;
    }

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

