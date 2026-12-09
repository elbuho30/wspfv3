<?php

namespace App\Filament\Resources\ConceptoResource\Pages;

use App\Filament\Resources\ConceptoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateConcepto extends CreateRecord
{
    protected static string $resource = ConceptoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}





























