<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Filament\Resources\Presupuestos\Pages;

use App\Modules\Crm\Cotizaciones\Filament\Resources\Cotizaciones\Pages\ListarCotizaciones;
use App\Modules\Crm\Cotizaciones\Filament\Resources\Cotizaciones\Pages\VerCotizacion;
use App\Modules\Erp\Presupuestos\Filament\Montos;
use App\Modules\Erp\Presupuestos\Filament\Resources\Presupuestos\PresupuestoResource;
use App\Modules\Erp\Presupuestos\Models\Presupuesto;
use App\Modules\Erp\Presupuestos\Services\FiltrosPresupuestos;
use App\Modules\Erp\Presupuestos\Services\PortadaPresupuestos;
use App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\Pages\VerProyecto;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Portada\Facetas;
use App\Modules\Nucleo\Seguridad\GrupoSensible;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Url;

/**
 * La portada de Presupuestos (observación 20.4), con el patrón de la portada de Proyectos: a la izquierda las casillas
 * con su cantidad («Solo los míos», Revisar, Estado, Vínculo, Cliente o entidad, Elaborado por); arriba el buscador,
 * «Agrupar» y «Ordenar»; tarjetas en dos columnas, una por presupuesto con su versión vigente. Tocar una tarjeta abre el
 * panel de la derecha (`?ver=`) con cómo se forma el total, sus versiones, a qué está ligado, «Abrir presupuesto» y
 * «Nueva versión». Todo queda en la URL. Siguen sirviendo `?aviso=sin-producto` (marca «Revisar») y `?panel=insumos`
 * (el catálogo de insumos, encima de la lista). Lo calcula `PortadaPresupuestos`.
 */
final class ListarPresupuestos extends Page
{
    use FilaDeArranque;
    use PaginaDeTarjetas; // MV-191: ocho tarjetas por página, con el pie común (`?pagina=`).

    private const POR_PAGINA = 8;

    /** Los paneles que se abren encima de la lista. */
    public const array PANELES = ['insumos'];

    protected static string $resource = PresupuestoResource::class;

    protected static ?string $title = 'Presupuestos';

    protected string $view = 'presupuestos::portada.index';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    #[Url(as: 'mios', except: false)]
    public bool $mios = false;

    /** @var list<string> */
    #[Url(as: 'revisar', except: [])]
    public array $revisar = [];

    /** @var list<string> MV-179: al entrar, lo vivo (borrador, ofertado y vigente); lo demás, marcándolo. */
    #[Url(as: 'estado', except: PortadaPresupuestos::ESTADOS_VIVOS)]
    public array $estados = PortadaPresupuestos::ESTADOS_VIVOS;

    /** @var list<int|string> MV-179: el filtro «Periodo», por año. */
    #[Url(as: 'periodo', except: [])]
    public array $periodos = [];

    /** @var list<string> */
    #[Url(as: 'vinculo', except: [])]
    public array $vinculos = [];

    /** @var list<int|string> */
    #[Url(as: 'cliente', except: [])]
    public array $clientes = [];

    /** @var list<int|string> */
    #[Url(as: 'autor', except: [])]
    public array $autores = [];

    #[Url(as: 'agrupar', except: 'sin')]
    public string $agrupar = 'sin';

    #[Url(as: 'orden', except: 'recientes')]
    public string $orden = 'recientes';

    /** El presupuesto (su versión vigente) abierto en el panel; nulo, cerrado. */
    #[Url(as: 'ver', except: null)]
    public ?int $ver = null;

    #[Url(except: null)]
    public ?string $panel = null;

    /** Enlace de antes: `?aviso=sin-producto` marca «Revisar» al abrir y se quita de la URL. */
    #[Url(as: 'aviso', except: null)]
    public ?string $aviso = null;

    public function mount(): void
    {
        if (! in_array($this->panel, self::PANELES, true)) {
            $this->panel = null;
        }

        if (in_array($this->aviso, PortadaPresupuestos::AVISOS, true) && ! in_array($this->aviso, $this->revisar, true)) {
            $this->revisar[] = $this->aviso;
        }

        $this->aviso = null;
    }

    public function abrir(int $presupuestoId): void
    {
        $this->panel = null;
        $this->ver = $presupuestoId;
    }

    public function cerrar(): void
    {
        $anterior = $this->ver;
        $this->ver = null;

        if ($anterior !== null) {
            $this->js('document.querySelector('.json_encode('[data-tarjeta="'.$anterior.'"]').')?.focus()');
        }
    }

    public function abrirPanel(string $panel): void
    {
        $this->ver = null;
        $this->panel = in_array($panel, self::PANELES, true) ? $panel : null;
    }

    public function cerrarPanel(): void
    {
        $this->panel = null;
    }

    public function quitarFiltros(): void
    {
        $this->volverAPagina1();
        $this->reset('buscar', 'mios', 'revisar', 'estados', 'vinculos', 'clientes', 'autores', 'periodos');
    }

    public function filtros(): FiltrosPresupuestos
    {
        return new FiltrosPresupuestos(
            texto: $this->buscar,
            mios: $this->mios,
            revisar: array_values(array_intersect(array_map(strval(...), $this->revisar), PortadaPresupuestos::AVISOS)),
            estados: array_values(array_intersect(array_map(strval(...), $this->estados), array_keys(PortadaPresupuestos::ESTADOS))),
            vinculos: array_values(array_intersect(array_map(strval(...), $this->vinculos), array_keys(PortadaPresupuestos::VINCULOS))),
            clientes: array_map(intval(...), $this->clientes),
            autores: array_map(intval(...), $this->autores),
            periodos: array_map(intval(...), $this->periodos),
        );
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $portada = app(PortadaPresupuestos::class);
        $usuarioId = PresupuestoResource::usuario()?->id;
        $filtros = $this->filtros();
        $fichas = $portada->fichas();
        $filtradas = Facetas::filtrar($fichas, $portada->predicados($filtros, $usuarioId));
        $opciones = $portada->opciones($fichas, $filtros, $usuarioId);
        $n = count($filtradas);

        $paginadas = $this->paginarSecciones(array_map(fn (array $s): array => [
            'titulo' => $s['titulo'],
            'tarjetas' => array_map(PortadaPresupuestos::tarjeta(...), $s['fichas']),
        ], $portada->secciones($filtradas, $this->orden, $this->agrupar)), self::POR_PAGINA, 'presupuestos');

        return [
            'portada' => [
                'solo' => ['propiedad' => 'mios', 'etiqueta' => 'Solo los míos', 'cantidad' => $opciones['mios']],
                'grupos' => [
                    ['propiedad' => 'revisar', 'titulo' => 'Revisar', 'opciones' => $opciones['revisar']],
                    ['propiedad' => 'estados', 'titulo' => 'Estado', 'opciones' => $opciones['estados']],
                    ['propiedad' => 'vinculos', 'titulo' => 'Vínculo', 'opciones' => $opciones['vinculos']],
                    ['propiedad' => 'clientes', 'titulo' => 'Cliente o entidad', 'opciones' => $opciones['clientes'], 'limite' => 4],
                    ['propiedad' => 'autores', 'titulo' => 'Elaborado por', 'opciones' => $opciones['autores']],
                    ['propiedad' => 'periodos', 'titulo' => 'Periodo', 'opciones' => $opciones['periodos']],
                ],
                'buscador' => 'Buscar por número, nombre, oportunidad o proyecto…',
                'agrupaciones' => PortadaPresupuestos::AGRUPAR,
                'ordenes' => PortadaPresupuestos::ORDENES,
                'resumen' => $n.' '.($n === 1 ? 'presupuesto' : 'presupuestos').' · la versión vigente de cada uno',
                'secciones' => $paginadas['secciones'],
                'pie' => $paginadas['pie'],
                'conFiltros' => $this->buscar !== '' || $this->mios || $this->revisar !== [] || $this->estados !== PortadaPresupuestos::ESTADOS_VIVOS || $this->periodos !== [] || $this->vinculos !== [] || $this->clientes !== [] || $this->autores !== [],
                'vacio' => $fichas === [] ? 'Todavía no hay presupuestos' : 'Ningún presupuesto cumple los filtros',
                'abierta' => $this->ver,
                'panel' => $this->ver === null ? null : $this->panelDe($this->ver),
            ],
            'panel' => $this->panel,
            'cambios' => array_map(fn (array $c): array => [
                ...$c,
                'url' => $c['presupuesto_id'] === null ? null : VerPresupuesto::getUrl(['record' => $c['presupuesto_id']]),
            ], $portada->ultimosCambios()),
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            AccionFilament::desde('erp.presupuestos.crear-presupuesto', alTerminar: function (mixed $presupuesto): void {
                Notification::make()->success()->title('Presupuesto creado.')->send();

                if ($presupuesto instanceof Presupuesto) {
                    $this->redirect(VerPresupuesto::getUrl(['record' => $presupuesto->id]), navigate: true);
                }
            }, ocultos: fn (): array => ['oportunidad_id'], controles: ['moneda_id' => fn () => PresupuestoResource::selectorMoneda()])
                ->name('nuevo')->label('Nuevo presupuesto')->icon('heroicon-o-plus')->slideOver()
                ->fillForm(fn (): array => PresupuestoResource::valoresIniciales()),
            Action::make('insumos')->label('Insumos')->icon('heroicon-o-cube')->color('gray')
                ->action(fn () => $this->abrirPanel('insumos')),
        ];
    }

    /** «Nueva versión» del panel: la misma acción que la ficha del presupuesto, desde su versión vigente. */
    public function nuevaVersionAction(): Action
    {
        return AccionFilament::desde('erp.presupuestos.nueva-version-presupuesto', fn (): array => ['presupuesto_id' => $this->panelDe((int) $this->ver)['salida'] ?? 0], function (mixed $nueva): void {
            if ($nueva instanceof Presupuesto) {
                Notification::make()->success()->title("Versión {$nueva->numero_version} creada, en borrador.")->send();
                $this->redirect(VerPresupuesto::getUrl(['record' => $nueva]), navigate: true);
            }
        })->name('nuevaVersion')->label('Nueva versión')->icon('heroicon-o-document-duplicate')->color('gray')
            ->requiresConfirmation()->modalDescription('Copia todo a una versión nueva en borrador; la de ahora sigue como está hasta que la nueva se oferte o se traiga al proyecto.');
    }

    /**
     * El panel del presupuesto abierto, listo para la vista; nulo si ya no existe.
     *
     * @return array<string, mixed>|null
     */
    private function panelDe(int $presupuestoId): ?array
    {
        $datos = once(fn (): ?array => app(PortadaPresupuestos::class)->panel($presupuestoId));

        if ($datos === null) {
            return null;
        }

        $f = $datos['ficha'];
        $m = $datos['montos'];
        $tarjeta = PortadaPresupuestos::tarjeta($f);
        $dinero = fn (string $monto, GrupoSensible $grupo = GrupoSensible::Costos): string => Montos::visibles($grupo) ? $f['moneda'].' '.Montos::texto($monto) : '—';
        $pct = fn (string $p): string => rtrim(rtrim($p, '0'), '.').' %';

        $vinculo = match (true) {
            $f['cotizacion'] !== null => ['texto' => 'Se ofertó en', 'enlace' => ['texto' => $f['cotizacion']['etiqueta'], 'url' => VerCotizacion::getUrl(['record' => $f['cotizacion']['id']])]],
            $f['proyectoId'] !== null && $f['estado'] === 'vigente' => ['texto' => 'Es la meta de', 'enlace' => ['texto' => $f['proyectoCodigo'], 'url' => VerProyecto::getUrl(['record' => $f['proyectoId']])]],
            $f['proyectoId'] !== null => ['texto' => 'Del proyecto', 'enlace' => ['texto' => $f['proyectoCodigo'], 'url' => VerProyecto::getUrl(['record' => $f['proyectoId']])]],
            $f['oportunidadId'] !== null => ['texto' => 'Aún sin cotizar ·', 'enlace' => ['texto' => 'Crear cotización', 'url' => ListarCotizaciones::getUrl(['carpeta' => 'oportunidad:'.$f['oportunidadId'], 'action' => 'nueva'])]],
            default => ['texto' => 'Presupuesto interno, sin oportunidad ni proyecto.', 'enlace' => null],
        };

        return [
            'id' => $f['id'],
            'arriba' => $tarjeta['arriba'],
            'nombre' => $f['nombre'],
            'cliente' => $f['cliente'],
            'responsable' => 'Elaborado por '.$f['autor'],
            'monto' => $tarjeta['monto'],
            'chip' => $tarjeta['chip'],
            'nota' => $tarjeta['nota'],
            'desglose' => [
                ['etiqueta' => 'Costo directo', 'monto' => $dinero($m['costo_directo'])],
                ['etiqueta' => 'Gastos generales ('.$pct($m['gastos_generales_pct']).')', 'monto' => $dinero($m['gastos_generales'])],
                ['etiqueta' => 'Utilidad ('.(Montos::visibles(GrupoSensible::Margen) ? $pct($m['utilidad_pct']) : '—').')', 'monto' => $dinero($m['utilidad'], GrupoSensible::Margen)],
                ['etiqueta' => 'IGV ('.$pct($m['igv_pct']).')', 'monto' => $f['moneda'].' '.Montos::texto($m['igv'])],
                ['etiqueta' => 'Total con IGV', 'monto' => $f['moneda'].' '.Montos::texto($m['total']), 'total' => true],
            ],
            'versiones' => array_map(fn (array $v): array => [
                'etiqueta' => "v{$v['version']} · {$v['estado']}",
                'fecha' => $v['fecha']?->format('d/m/Y'),
                'monto' => $f['moneda'].' '.Montos::texto($v['total']),
                'motivo' => null,
                'vigente' => $v['vigente'],
                'url' => VerPresupuesto::getUrl(['record' => $v['id']]),
            ], $datos['versiones']),
            'vinculo' => $vinculo,
            'abrir' => ['texto' => 'Abrir presupuesto', 'url' => VerPresupuesto::getUrl(['record' => $f['id']])],
            'nuevaVersion' => $datos['salidaVersionNueva'] !== null,
            'salida' => $datos['salidaVersionNueva'],
        ];
    }
}
