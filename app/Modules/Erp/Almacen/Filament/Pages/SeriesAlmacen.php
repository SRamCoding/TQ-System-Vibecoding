<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Postventa\Services\PostventaService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Observación 10.1 (lienzo `almacen/Series.dc.html`, MV-108): buscar una serie desde cualquier lado y ver su historia
 * (comprada, recibida, despachada, instalada dónde y por quién, garantía hasta cuándo, tickets). Las series son las de
 * Postventa (no hay otras). Con `?proyecto=`, las instaladas en ese proyecto.
 */
final class SeriesAlmacen extends Page
{
    protected static ?string $slug = 'almacen/series';

    protected static ?string $title = 'Series';

    protected string $view = 'almacen::series';

    #[Url(as: 's', except: '')]
    public string $buscar = '';

    #[Url(as: 'proyecto')]
    public ?int $proyecto = null;

    public static function canAccess(): bool
    {
        return Compras::puede(AlmacenService::PERMISO_VER);
    }

    public function getHeading(): string
    {
        return '';
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $lista = app(AlmacenService::class)->buscarSeries($this->buscar, $this->proyecto);
        $una = count($lista) === 1 || ($this->buscar !== '' && collect($lista)->contains('serie', $this->buscar))
            ? (collect($lista)->firstWhere('serie', $this->buscar) ?? $lista[0]) : null;

        return ['lista' => $lista, 'una' => $una, 'historia' => $una === null ? [] : app(PostventaService::class)->historia((int) $una['id']),
            'proyectoNombre' => $this->proyecto === null ? null : DB::table('proyectos')->where('id', $this->proyecto)->value('nombre')];
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Almacén', url('/almacen')];
    }
}
