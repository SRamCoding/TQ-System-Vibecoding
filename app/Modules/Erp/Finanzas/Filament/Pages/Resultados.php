<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use BackedEnum;
use Filament\Actions\Action;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * La pregunta del sistema: ¿cuánto se ganó realmente en cada proyecto? (t5-finanzas; observación 16.2.2, MV-140, con
 * el margen en dos tiempos de MV-141). Arriba las cifras del año; chips de vista (por proyecto, tipo de negocio,
 * entidad o año) y de filtro (van a perder, bajo o sobre la meta, en ejecución, cerrados); tarjetas de proyecto con su
 * margen «hoy → al terminar»; clic: el panel «Del margen presupuestado al real».
 */
final class Resultados extends Base
{
    protected static ?string $slug = 'resultados';

    protected static ?string $title = '¿Cuánto se ganó?';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected string $view = 'finanzas::resultados.pantalla';

    #[Url(except: 'proyecto')]
    public string $vista = 'proyecto';

    #[Url(except: '')]
    public string $filtro = '';

    /** Clic en una barra de grupo: «tipo:Software», «entidad:Privado», «anio:2025». */
    #[Url(except: '')]
    public string $grupo = '';

    /** @var list<array<string, mixed>>|null */
    private ?array $proyectos = null;

    /** @return list<array<string, mixed>> */
    private function proyectos(): array
    {
        return $this->proyectos ??= app(ResultadosGerencia::class)->proyectos();
    }

    public function verVista(string $vista): void
    {
        $this->vista = in_array($vista, ['proyecto', 'tipo', 'entidad', 'anio'], true) ? $vista : 'proyecto';
    }

    public function filtrar(string $filtro): void
    {
        $this->filtro = $this->filtro === $filtro ? '' : $filtro;
    }

    public function elegirGrupo(string $campo, string $valor): void
    {
        $this->grupo = $campo.':'.$valor;
        $this->vista = 'proyecto';
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $s = app(ResultadosGerencia::class);
        $anio = ResultadosGerencia::anio();
        $todos = $this->proyectos();
        $meta = $s->metaMargen($anio);
        $filtros = ['pierden' => fn (array $p): bool => $p['pierde'], 'bajo' => fn (array $p): bool => $p['bajo'], 'sobre' => fn (array $p): bool => $p['sobre'],
            'marcha' => fn (array $p): bool => $p['estado'] === 'en_marcha', 'cerrados' => fn (array $p): bool => $p['estado'] === 'terminado'];
        $visibles = $todos;
        if ($this->grupo !== '' && str_contains($this->grupo, ':')) {
            [$campo, $valor] = explode(':', $this->grupo, 2);
            $visibles = array_values(array_filter($visibles, fn (array $p): bool => (string) ($p[$campo] ?? '') === $valor));
        }
        $cuentas = array_map(fn (\Closure $f): int => count(array_filter($visibles, $f)), $filtros);
        if (isset($filtros[$this->filtro])) {
            $visibles = array_values(array_filter($visibles, $filtros[$this->filtro]));
        }

        return [
            'anio' => $anio, 'meta' => $meta, 'delAnio' => $s->delAnio($anio, $todos), 'proyectos' => $visibles, 'cuentas' => $cuentas,
            'grupos' => in_array($this->vista, ['tipo', 'entidad', 'anio'], true) ? $s->porGrupo($todos, $this->vista, $meta) : [],
        ];
    }

    /** Clic en una tarjeta: «Del margen presupuestado al real». */
    public function panelAction(): Action
    {
        return Action::make('panel')->slideOver()->modalWidth('xl')
            ->modalHeading(fn (array $arguments): string => (string) (collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0))['codigo'] ?? 'Proyecto'))
            ->modalDescription(fn (array $arguments): string => Str::limit((string) (collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0))['nombre'] ?? ''), 90))
            ->modalContent(function (array $arguments) {
                $p = collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0));
                if ($p === null) {
                    return new HtmlString('<p>Ese proyecto ya no está.</p>');
                }

                return view('finanzas::resultados.panel', ['p' => $p, 'c' => app(ResultadosGerencia::class)->causas($p['id'], $p['margen']), 'meta' => app(ResultadosGerencia::class)->metaMargen(ResultadosGerencia::anio())]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    /** Las cifras de arriba: de dónde sale cada una. */
    public function deDondeSaleAction(): Action
    {
        return Action::make('deDondeSale')->slideOver()->modalWidth('2xl')->modalHeading('De dónde sale')
            ->modalContent(fn (array $arguments) => view('finanzas::resultados.de-donde-sale', ['clave' => (string) ($arguments['clave'] ?? ''), 'a' => app(ResultadosGerencia::class)->delAnio(ResultadosGerencia::anio(), $this->proyectos()), 'anio' => ResultadosGerencia::anio()]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
