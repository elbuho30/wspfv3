<?php

namespace App\Filament\Resources\ContrapartidaResource\Pages;

use App\Filament\Resources\ContrapartidaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateContrapartida extends CreateRecord
{
    protected static string $resource = ContrapartidaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

