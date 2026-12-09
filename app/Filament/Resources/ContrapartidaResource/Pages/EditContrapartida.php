<?php

namespace App\Filament\Resources\ContrapartidaResource\Pages;

use App\Filament\Resources\ContrapartidaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditContrapartida extends EditRecord
{
    protected static string $resource = ContrapartidaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}

