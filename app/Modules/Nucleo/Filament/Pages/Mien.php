<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Pages;

use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Clima\CieloDeSede;
use App\Modules\Nucleo\Filament\Concerns\ResuelvePendientesMien;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\RegistroTableroMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/**
 * «Mien» (plan 1.4l; observación 14.1, MV-126, lienzo `docs/vibe/pedidos/lienzos/mien/mien.html`): la mesa de trabajo de
 * la mañana. Cabecera con el saludo, por dónde empezar y el anillo de lo resuelto hoy; la línea del día con la agenda;
 * «Para hoy» con todo lo pendiente de la persona (RegistroPendientesMien), agrupado por urgencia; «Cómo va lo tuyo»
 * con las cuatro cifras de su rol y su «De dónde sale»; y «A vigilar».
 */
final class Mien extends Page
{
    use ResuelvePendientesMien;
    use TieneDeDondeSale;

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

    /** Lo que hace el trait al resolver: las filas ya no entran animadas. */
    protected function alResolver(): void
    {
        $this->entrada = false;
    }

    /** MV-131: desde Mien, lo que lleva a otra pantalla se abre en otra pestaña; Mien queda abierto. */
    protected function abrirDestino(string $url): void
    {
        $this->js('window.open('.json_encode($url).", '_blank')");
    }

    private function usuario(): User
    {
        /** @var User $u */
        $u = Filament::auth()->user();

        return $u;
    }

    public function mount(): void
    {
        $tablero = app(RegistroTableroMien::class);
        $rol = request()->query('rol');
        if (is_string($rol)) {
            $tablero->recordarRol($this->usuario(), $rol);
        }
        $this->rol = $tablero->rolDe($this->usuario());
        // Desde el globo de Mien: clic en una cifra abre Mien con su «De dónde sale».
        $cifra = request()->query('cifra');
        if (is_string($cifra) && $cifra !== '') {
            $this->defaultAction = 'deDondeSale';
            $this->defaultActionArguments = ['clave' => $cifra];
        }
    }

    public function elegirRol(string $rol): void
    {
        if (app(RegistroTableroMien::class)->recordarRol($this->usuario(), $rol)) {
            $this->rol = $rol;
        }
        $this->entrada = false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $u = $this->usuario();
        $registro = app(RegistroPendientesMien::class);
        $tablero = app(RegistroTableroMien::class);
        ['pendientes' => $pendientes, 'resueltos' => $resueltos] = $registro->hoy($u);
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
            'agenda' => $tablero->agendaDe($u), 'ahora' => $ahora, 'cielo' => CieloDeSede::de($u),
            'roles' => $roles, 'cifras' => $this->rol === null ? [] : $tablero->cifrasDe($u, $this->rol),
            'vigilar' => $tablero->vigilarDe($u), 'fuentes' => count($registro->catalogo()), 'revisado' => $ahora->format('H:i'),
        ];
    }

    /** MV-136: marcar una cita de hoy como hecha desde «Tu día» (su círculo se llena en el navegador). */
    public function marcarCita(int $id): void
    {
        $this->entrada = false;
        app(RegistroTableroMien::class)->cumplirCita($this->usuario(), $id);
    }

    /** Clic en una cifra: de dónde sale (MV-146: la nube única de la app, con la cuenta, lo que la forma y el alcance). */
    protected function desglose(array $arguments): ?array
    {
        $c = collect($this->rol === null ? [] : app(RegistroTableroMien::class)->cifrasDe($this->usuario(), $this->rol))->firstWhere('clave', $arguments['clave'] ?? '');
        if ($c === null) {
            return null;
        }
        // MV-153: una cifra que ya tiene su nube propia (el mismo cálculo de su pantalla) la usa tal cual.
        $d = isset($c['panel']['nube']) && $c['panel']['nube'] instanceof \Closure ? ($c['panel']['nube'])() : null;
        $d ??= Desglose::desdePanel($c['panel'], (string) $c['valor']);
        $d['alcance'] = [app(RegistroTableroMien::class)->rolesDe($this->usuario())[$this->rol] ?? '', ...$d['alcance']];

        return $d;
    }
}
