<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Concerns;

use App\Modules\Nucleo\Mien\AccionMien;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use RuntimeException;
use Throwable;

/**
 * Resolver un pendiente ahí mismo (MV-126): lo comparten Mien y su columna anclada (observación 15.5, MV-135). Lo que
 * no pide nada (aprobar un gasto, firmar) se hace con un clic; lo que pide datos (programar un pago) abre la ventana
 * chica «resolver». La clase que lo usa da `usuario()` y puede cambiar `alResolver()` y `abrirDestino()`.
 */
trait ResuelvePendientesMien
{
    protected function alResolver(): void {}

    /** Un aviso que se «resuelve» leyéndolo: a dónde lleva. */
    protected function abrirDestino(string $url): void
    {
        $this->redirect($url, navigate: true);
    }

    /** El pendiente con ese id, si todavía le toca a la persona. */
    protected function pendiente(string $id): ?array
    {
        return collect(app(RegistroPendientesMien::class)->pendientesDe($this->usuario()))->firstWhere('id', $id);
    }

    /** Resolver un pendiente que no pide nada (aprobar un gasto, firmar): ahí mismo, sin ventana. */
    public function resolverYa(string $id): void
    {
        $this->alResolver();
        $p = $this->pendiente($id);
        $accion = $p === null || $p['mien'] === null ? null : app(RegistroPendientesMien::class)->accion((string) $p['mien']['accion']);
        if ($accion === null) {
            return;
        }
        if (($accion->formulario)($p['mien']['args']) !== []) {
            $this->mountAction('resolver', ['id' => $id]);

            return;
        }
        $this->ejecutar($accion, $p['mien']['args'], []);
        if ($p['mien']['accion'] === 'nucleo.leer-aviso') {
            $this->abrirDestino((string) $p['mien']['args']['url']);
        }
    }

    protected function ejecutar(AccionMien $accion, array $args, array $data): void
    {
        if ($accion->permiso !== null && ! $this->usuario()->can($accion->permiso)) {
            Notification::make()->danger()->title('No tienes permiso para hacerlo aquí.')->send();

            return;
        }
        try {
            ($accion->hacer)($args, $data);
            if ($accion->exito !== '') {
                Notification::make()->success()->title($accion->exito)->send();
            }
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()->danger()->title('No se pudo: '.mb_substr($e->getMessage(), 0, 120))->send();
        }
    }

    /** Resolver un pendiente que pide datos (programar un pago: fecha y cuenta), en una ventana chica. */
    public function resolverAction(): Action
    {
        $def = function (array $arguments): array {
            $p = $this->pendiente((string) ($arguments['id'] ?? ''));

            return [$p, $p === null || $p['mien'] === null ? null : app(RegistroPendientesMien::class)->accion((string) $p['mien']['accion'])];
        };

        return Action::make('resolver')->modalWidth('md')
            ->modalHeading(fn (array $arguments): string => ($def($arguments)[1]?->titulo ?? 'Resolver'))
            ->modalDescription(fn (array $arguments): string => (string) ($def($arguments)[0]['detalle'] ?? 'Ya no está pendiente.'))
            ->schema(fn (array $arguments): array => ($a = $def($arguments)) && $a[1] !== null ? ($a[1]->formulario)($a[0]['mien']['args']) : [])
            ->action(function (array $arguments, array $data) use ($def): void {
                [$p, $accion] = $def($arguments);
                if ($accion !== null) {
                    $this->ejecutar($accion, $p['mien']['args'], $data);
                }
                $this->alResolver();
            });
    }
}
