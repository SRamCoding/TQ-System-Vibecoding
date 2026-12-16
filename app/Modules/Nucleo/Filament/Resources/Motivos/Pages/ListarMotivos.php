<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Resources\Motivos\Pages;

use App\Modules\Nucleo\Filament\Pages\Catalogos;
use App\Modules\Nucleo\Filament\Resources\Motivos\MotivoResource;
use Filament\Resources\Pages\ListRecords;

/** MV-226: los motivos son cajas de Directorio › Listas; la dirección de antes lleva ahí. */
final class ListarMotivos extends ListRecords
{
    protected static string $resource = MotivoResource::class;

    protected static ?string $title = 'Motivos';

    public function mount(): void
    {
        $this->redirect(Catalogos::getUrl());
    }
}
