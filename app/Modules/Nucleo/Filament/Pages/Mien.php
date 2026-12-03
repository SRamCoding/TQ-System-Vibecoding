<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Pages;

use App\Modules\Nucleo\Mien\AccionMien;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\RegistroTableroMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use RuntimeException;
use Throwable;

/**
 * «Mien» (plan 1.4l; observación 14.1, MV-126, lienzo `docs/vibe/pedidos/lienzos/mien/mien.html`): la mesa de trabajo de
 * la mañana. Cabecera con el saludo, por dónde empezar y el anillo de lo resuelto hoy; la línea del día con la agenda;
 * «Para hoy» con todo lo pendiente de la persona (RegistroPendientesMien), agrupado por urgencia; «Cómo va lo tuyo»
 * con las cuatro cifras de su rol y su «De dónde sale»; y «A vigilar».
 */
final class Mien extends Page
{
    protected static ?string $slug = 'mien';

    protected static ?string $title = 'Mien';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    /** La barra de módulos se arma con las cajas: la de «Mien» la pone ahí. */
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'nucleo::filament.mien.mesa';

    /** El rol de «Cómo va lo tuyo» (se recuerda el último que eligió la persona). */
    public ?string $rol = null;

    /** Una sola vez por visita: las filas entran una tras otra y el anillo se llena. */
    public bool $entrada = true;

    public static function canAccess(): bool
    {
        return Filament::auth()->user() instanceof User;
    }

    public function getHeading(): string
    {
        return '';
    }

    private function usuario(): User
    {
        /** @var User $u */
        $u = Filament::auth()->user();

        return $u;
    }

    public function mount(): void
    {
        $roles = app(RegistroTableroMien::class)->rolesDe($this->usuario());
        $ultimo = Cache::get('mien.rol.'.$this->usuario()->id);
        $this->rol = is_string($ultimo) && isset($roles[$ultimo]) ? $ultimo : (array_key_first($roles) ?: null);
    }

    public function elegirRol(string $rol): void
    {
        if (isset(app(RegistroTableroMien::class)->rolesDe($this->usuario())[$rol])) {
            $this->rol = $rol;
            Cache::forever('mien.rol.'.$this->usuario()->id, $rol);
        }
        $this->entrada = false;
    }

    /**
     * Lo resuelto hoy: los pendientes que la persona tuvo hoy y ya no están (se resolvieron en su módulo, aquí o los
     * resolvió otra persona). Se recuerda por persona y día.
     *
     * @param  list<string>  $actuales
     */
    private function resueltosHoy(array $actuales): int
    {
        $clave = 'mien.vistos.'.$this->usuario()->id.'.'.Calendario::hoy();
        $vistos = array_values(array_unique([...(array) Cache::get($clave, []), ...$actuales]));
        Cache::put($clave, $vistos, now()->addDays(2));

        return count(array_diff($vistos, $actuales));
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $u = $this->usuario();
        $registro = app(RegistroPendientesMien::class);
        $tablero = app(RegistroTableroMien::class);
        $pendientes = $registro->pendientesDe($u);
        $resueltos = $this->resueltosHoy(array_column($pendientes, 'id'));
        $ahora = CarbonImmutable::now('America/Lima');
        $roles = $tablero->rolesDe($u);
        $primero = $pendientes[0] ?? null;
        $nombre = explode(' ', trim((string) (DB::table('parties')->where('id', $u->party_id)->value('nombres') ?: $u->name)))[0] ?: 'hola';

        $grupos = [];
        foreach (TipoPendiente::URGENCIAS as $urg => $titulo) {
            $deUrg = array_values(array_filter($pendientes, fn (array $p): bool => $p['urgencia'] === $urg));
            if ($deUrg === []) {
                continue;
            }
            $filas = [];
            foreach (collect($deUrg)->groupBy('grupo') as $grupo => $items) {
                $filas[] = count($items) >= 3 ? ['agrupada' => true, 'titulo' => $grupo, 'items' => $items->values()->all(), 'icono' => $items[0]['icono'], 'modulo' => $items[0]['modulo'], 'urgencia' => $urg]
                    : null;
                if (count($items) < 3) {
                    array_pop($filas);
                    foreach ($items as $i) {
                        $filas[] = [...$i, 'agrupada' => false];
                    }
                }
            }
            $grupos[] = ['clave' => $urg, 'titulo' => $titulo, 'n' => count($deUrg), 'filas' => $filas];
        }

        return [
            'fecha' => ucfirst($ahora->locale('es')->isoFormat('dddd D [de] MMMM')).' · '.$ahora->format('H:i'),
            'saludo' => ($ahora->hour < 12 ? 'Buenos días' : ($ahora->hour < 19 ? 'Buenas tardes' : 'Buenas noches')).', '.$nombre,
            'frase' => $primero === null ? null : ['n' => count($pendientes), 'que' => $primero['que'], 'porque' => $primero['desde'] ? 'lleva '.str_replace('hace ', '', TipoPendiente::hace($primero['desde'])).' esperando' : $primero['detalle']],
            'grupos' => $grupos, 'total' => count($pendientes), 'resueltos' => $resueltos,
            'agenda' => $tablero->agendaDe($u), 'ahora' => $ahora,
            'roles' => $roles, 'cifras' => $this->rol === null ? [] : $tablero->cifrasDe($u, $this->rol),
            'vigilar' => $tablero->vigilarDe($u), 'fuentes' => count($registro->catalogo()), 'revisado' => $ahora->format('H:i'),
        ];
    }

    /** El pendiente con ese id, si todavía le toca a la persona. */
    private function pendiente(string $id): ?array
    {
        return collect(app(RegistroPendientesMien::class)->pendientesDe($this->usuario()))->firstWhere('id', $id);
    }

    /** Resolver un pendiente que no pide nada (aprobar un gasto, firmar): ahí mismo, sin ventana. */
    public function resolverYa(string $id): void
    {
        $this->entrada = false;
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
            $this->redirect((string) $p['mien']['args']['url']);
        }
    }

    private function ejecutar(AccionMien $accion, array $args, array $data): void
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
                $this->entrada = false;
            });
    }

    /** Clic en una cifra: de dónde sale (la fórmula con los números de hoy y las filas que la forman). */
    public function deDondeSaleAction(): Action
    {
        return Action::make('deDondeSale')->slideOver()->modalWidth('2xl')
            ->modalHeading('De dónde sale')
            ->modalContent(function (array $arguments) {
                $c = collect($this->rol === null ? [] : app(RegistroTableroMien::class)->cifrasDe($this->usuario(), $this->rol))->firstWhere('clave', $arguments['clave'] ?? '');

                return $c === null ? new HtmlString('<p>Esa cifra ya no está.</p>') : view('nucleo::filament.mien.de-donde-sale', ['c' => $c, 'rol' => app(RegistroTableroMien::class)->rolesDe($this->usuario())[$this->rol] ?? '']);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
