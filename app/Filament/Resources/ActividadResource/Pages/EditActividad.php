<?php

namespace App\Filament\Resources\ActividadResource\Pages;

use App\Filament\Resources\ActividadResource;
use App\Filament\Pages\TarjetaPromocional;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditActividad extends EditRecord
{
    protected static string $resource = ActividadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('tarjeta')
                ->label('Crear tarjeta')
                ->icon('heroicon-o-qr-code')
                ->color('gray')
                ->url(fn () => TarjetaPromocional::urlPara($this->getRecord())),
            Actions\DeleteAction::make(),
        ];
    }
}
