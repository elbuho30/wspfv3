<?php

namespace App\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use ShuvroRoy\FilamentSpatieLaravelHealth\Pages\HealthCheckResults as BaseHealthCheckResults;

/**
 * Página de salud del plugin, con permiso de Shield (page_HealthCheckResults)
 * para que solo la vean los roles que lo tengan.
 */
class HealthCheckResults extends BaseHealthCheckResults
{
    use HasPageShield;
}
