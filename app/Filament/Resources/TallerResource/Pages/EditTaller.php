<?php

namespace App\Filament\Resources\TallerResource\Pages;

use App\Filament\Resources\TallerResource;
use App\Filament\Pages\TarjetaPromocional;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTaller extends EditRecord
{
    protected static string $resource = TallerResource::class;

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
