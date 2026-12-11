<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;

/** Observaciones 19.7: una regla de las familias del catálogo impidió la operación; el mensaje se muestra tal cual. */
final class FamiliaRechazada extends ErrorDeNegocio {}
