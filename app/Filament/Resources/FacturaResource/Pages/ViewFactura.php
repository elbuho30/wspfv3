<?php

namespace App\Filament\Resources\FacturaResource\Pages;

use App\Filament\Resources\FacturaResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewFactura extends ViewRecord
{
    protected static string $resource = FacturaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('validar_dian')
                ->label('Validar en DIAN')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('success')
                ->url(fn () => $this->record->url_validacion ?? ($this->record->cufe ? 'https://catalogo-vpfe.dian.gov.co/document/searchqr?documentkey=' . $this->record->cufe : null))
                ->openUrlInNewTab()
                ->visible(fn () => $this->record->cufe || $this->record->url_validacion),
            Actions\EditAction::make(),
        ];
    }
}








