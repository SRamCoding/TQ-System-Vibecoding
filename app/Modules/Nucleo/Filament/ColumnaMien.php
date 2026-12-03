<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use App\Modules\Nucleo\Filament\Concerns\ResuelvePendientesMien;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Observación 15.5 (MV-135): Mien anclado. Una columna a la derecha de toda la app (≈320 px, se ensancha arrastrando el
 * borde) con lo de hoy como lista de tareas: el anillo, «3 de 7 hechos» y los pendientes uno debajo del otro, por
 * urgencia y en páginas de 5, cada uno con su casilla. Se marca sola cuando el pendiente se resuelve en su módulo y a
 * mano con la casilla. Queda anclada al cambiar de módulo y al recargar hasta que la persona la desancla; se pliega a
 * una tira con el número y el anillo. Bajo 1200 px es un panel que se abre desde la estrella.
 */
final class ColumnaMien extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use ResuelvePendientesMien;

    public bool $anclado = false;

    public bool $plegado = false;

    public int $ancho = 320;

    /** Los pendientes del dibujo anterior: lo que llega nuevo destella; lo que se fue, se tacha. @var list<string> */
    public array $antes = [];

    public function mount(): void
    {
        $p = self::preferencias($this->usuario());
        $this->anclado = $p['anclado'];
        $this->plegado = $p['plegado'];
        $this->ancho = $p['ancho'];
    }

    /** @return array{anclado: bool, plegado: bool, ancho: int} */
    public static function preferencias(User $u): array
    {
        $p = (array) Cache::get('mien.columna.'.$u->id, []);

        return ['anclado' => (bool) ($p['anclado'] ?? false), 'plegado' => (bool) ($p['plegado'] ?? false), 'ancho' => max(280, min(560, (int) ($p['ancho'] ?? 320)))];
    }

    private function guardar(): void
    {
        Cache::forever('mien.columna.'.$this->usuario()->id, ['anclado' => $this->anclado, 'plegado' => $this->plegado, 'ancho' => $this->ancho]);
    }

    private function usuario(): User
    {
        /** @var User $u */
        $u = auth()->user();

        return $u;
    }

    #[On('tq-mien-anclar')]
    public function anclar(): void
    {
        $this->anclado = true;
        $this->plegado = false;
        $this->antes = [];
        $this->guardar();
        $this->js("window.tqColumnaMien?.aplicar(true, false, {$this->ancho})");
    }

    public function desanclar(): void
    {
        $this->anclado = false;
        $this->guardar();
        $this->js('window.tqColumnaMien?.aplicar(false, false, 0)');
    }

    public function plegar(bool $plegado): void
    {
        $this->plegado = $plegado;
        $this->guardar();
        $this->js('window.tqColumnaMien?.aplicar(true, '.($plegado ? 'true' : 'false').", {$this->ancho})");
    }

    public function guardarAncho(int $ancho): void
    {
        $this->ancho = max(280, min(560, $ancho));
        $this->guardar();
    }

    /** A mano: algo resuelto fuera del sistema (una llamada). Desmarcar lo devuelve en el momento. */
    public function marcar(string $id, bool $hecho): void
    {
        app(RegistroPendientesMien::class)->marcar($this->usuario(), $id, $hecho);
    }

    public function render(): View
    {
        if (! $this->anclado) {
            return view('nucleo::filament.columna-mien', ['grupos' => [], 'hoy' => null]);
        }
        $hoy = app(RegistroPendientesMien::class)->hoy($this->usuario());
        $ids = array_column($hoy['pendientes'], 'id');
        $nuevos = $this->antes === [] ? [] : array_diff($ids, $this->antes);
        $recien = array_intersect(array_column($hoy['hechos'], 'id'), $this->antes);
        $this->antes = $ids;

        $grupos = [];
        foreach (TipoPendiente::URGENCIAS as $urg => $titulo) {
            $items = array_values(array_filter($hoy['pendientes'], fn (array $p): bool => $p['urgencia'] === $urg));
            if ($items !== []) {
                // Lo nuevo entra arriba de su grupo.
                usort($items, fn (array $a, array $b): int => (int) in_array($b['id'], $nuevos, true) <=> (int) in_array($a['id'], $nuevos, true));
                $grupos[] = ['clave' => $urg, 'titulo' => $titulo, 'items' => $items];
            }
        }
        $total = $hoy['resueltos'] + count($hoy['pendientes']) - count($hoy['marcados']);

        return view('nucleo::filament.columna-mien', [
            'hoy' => $hoy, 'grupos' => $grupos, 'nuevos' => $nuevos, 'recien' => $recien,
            'hechos' => $hoy['resueltos'], 'todos' => $total,
        ]);
    }
}
