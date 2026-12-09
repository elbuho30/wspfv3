<?php

namespace App\Filament\Resources\ContrapartidaResource\Pages;

use App\Filament\Resources\ContrapartidaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListContrapartidas extends ListRecords
{
    protected static string $resource = ContrapartidaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

