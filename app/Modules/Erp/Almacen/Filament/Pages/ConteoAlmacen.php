<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Nucleo\Models\User;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use RuntimeException;

/**
 * Observación 10.1 (lienzo `almacen/Conteo.dc.html`, MV-108): el conteo físico de un almacén. Se anota lo contado (se
 * guarda avance), la diferencia sale en cantidad y en soles y cada diferencia pide motivo. «Cerrar y ajustar» ajusta el
 * stock; si el ajuste pasa el monto del parámetro, espera la aprobación de quien tiene el permiso (Mien).
 */
final class ConteoAlmacen extends Page
{
    protected static ?string $slug = 'almacen/conteo/{conteo}';

    protected static ?string $title = 'Conteo físico';

    protected string $view = 'almacen::conteo';

    public int $conteo;

    /** @var array<int, array{contado: ?string, motivo: ?string}> */
    public array $filas = [];

    public static function canAccess(): bool
    {
        return Compras::puede(AlmacenService::PERMISO_VER);
    }

    public function mount(int $conteo): void
    {
        $this->conteo = $conteo;

        foreach (app(AlmacenService::class)->conteo($conteo)['lineas'] as $l) {
            $this->filas[$l['id']] = ['contado' => $l['contado'] === null ? null : rtrim(rtrim((string) $l['contado'], '0'), '.'), 'motivo' => $l['motivo']];
        }
    }

    public function getHeading(): string
    {
        return '';
    }

    public function guardar(bool $avisar = true): void
    {
        abort_unless(Compras::puede('almacen.contar'), 403);

        foreach ($this->filas as $id => $f) {
            app(AlmacenService::class)->anotar((int) $id, is_numeric($f['contado'] ?? null) ? (string) $f['contado'] : null, $f['motivo'] ?? null);
        }

        if ($avisar) {
            Notification::make()->success()->title('Avance guardado.')->send();
        }
    }

    public function cerrar(): void
    {
        $this->guardar(false);
        $u = auth()->user();

        try {
            $r = app(AlmacenService::class)->cerrarConteo($this->conteo, $u instanceof User ? $u : throw new RuntimeException('Sin sesión.'));
            Notification::make()->success()->title($r === 'por_aprobar' ? 'El ajuste pasa el monto: espera la aprobación (Mien).' : 'Conteo cerrado: el stock quedó ajustado.')->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function aprobar(): void
    {
        abort_unless(Compras::puede('almacen.aprobar-ajuste'), 403);
        $u = auth()->user();

        try {
            app(AlmacenService::class)->aprobarConteo($this->conteo, $u instanceof User ? $u : throw new RuntimeException('Sin sesión.'));
            Notification::make()->success()->title('Ajuste aprobado: el stock quedó ajustado.')->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Almacén', url('/almacen')];
    }
}
