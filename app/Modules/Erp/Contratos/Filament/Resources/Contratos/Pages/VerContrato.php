<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages;

use App\Modules\Erp\Contratos\Models\Contrato;

/**
 * Observación 22.2 (MV-194): la dirección propia de un contrato (`/contratos/{id}`): la lista de contratos con la ficha
 * completa ya abierta en la ventana al centro. Se comparte y se vuelve con «atrás»; al cerrar la ventana, la dirección
 * pasa a `/contratos`. Sus botones (activar, penalidad, adenda, garantía, hitos, culminar, liquidar, consorcio) están
 * en la hoja (`contratos::hoja-ficha`); las pestañas de antes (hitos, garantías, adendas, penalidades) son sus secciones.
 */
final class VerContrato extends ListarContratos
{
    public function mount(int|string|null $record = null): void
    {
        parent::mount();
        $id = (int) Contrato::query()->whereKey((int) $record)->value('id');

        if ($id > 0) {
            $this->abrirHojaAlCargar($id);
        }
    }
}
