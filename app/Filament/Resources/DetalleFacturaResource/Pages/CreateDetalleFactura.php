<?php

namespace App\Filament\Resources\DetalleFacturaResource\Pages;

use App\Filament\Resources\DetalleFacturaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDetalleFactura extends CreateRecord
{
    protected static string $resource = DetalleFacturaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}






























