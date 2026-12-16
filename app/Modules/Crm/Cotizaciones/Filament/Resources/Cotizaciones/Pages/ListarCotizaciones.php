<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Filament\Resources\Cotizaciones\Pages;

use App\Modules\Crm\Cotizaciones\Filament\Resources\Cotizaciones\CotizacionResource;
use App\Modules\Crm\Cotizaciones\Filament\SelectoresCotizacion;
use App\Modules\Crm\Cotizaciones\Models\Cotizacion;
use App\Modules\Crm\Cotizaciones\Services\FiltrosCotizaciones;
use App\Modules\Crm\Cotizaciones\Services\PortadaCotizaciones;
use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Erp\Presupuestos\Filament\Resources\Presupuestos\Pages\VerPresupuesto;
use App\Modules\Erp\Presupuestos\Services\PresupuestosService;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Portada\Facetas;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Throwable;

/**
 * La portada de Cotizaciones (observación 20.4), con el patrón de la portada de Proyectos: a la izquierda las casillas
 * con su cantidad («Solo mías», Revisar, Estado, Cliente o entidad, Ejecutivo); arriba el buscador, «Agrupar» y
 * «Ordenar»; tarjetas en dos columnas, una por cotización con su versión vigente. Tocar una tarjeta abre el panel de la
 * derecha (`?ver=`) con sus versiones, el presupuesto del que sale, «Abrir versión vigente» y «Nueva versión». Todo
 * queda en la URL. Los enlaces de antes siguen sirviendo: `?aviso=por-vencer` marca «Revisar» y `?carpeta=` pasa a su
 * filtro (cuenta: el cliente; oportunidad o número: el buscador). Lo calcula `PortadaCotizaciones`.
 */
final class ListarCotizaciones extends Page
{
    use FilaDeArranque;
    use PaginaDeTarjetas; // MV-191: ocho tarjetas por página, con el pie común (`?pagina=`).

    private const POR_PAGINA = 8;

    protected static string $resource = CotizacionResource::class;

    protected static ?string $title = 'Cotizaciones';

    protected string $view = 'cotizaciones::portada.index';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    #[Url(as: 'mias', except: false)]
    public bool $mias = false;

    /** @var list<string> */
    #[Url(as: 'revisar', except: [])]
    public array $revisar = [];

    /** @var list<string> MV-179: al entrar, lo vivo (borrador y enviada); lo demás, marcándolo. */
    #[Url(as: 'estado', except: PortadaCotizaciones::ESTADOS_VIVOS)]
    public array $estados = PortadaCotizaciones::ESTADOS_VIVOS;

    /** @var list<int|string> MV-179: el filtro «Periodo», por año. */
    #[Url(as: 'periodo', except: [])]
    public array $periodos = [];

    /** @var list<int|string> */
    #[Url(as: 'cliente', except: [])]
    public array $clientes = [];

    /** @var list<int|string> */
    #[Url(as: 'ejecutivo', except: [])]
    public array $ejecutivos = [];

    #[Url(as: 'agrupar', except: 'sin')]
    public string $agrupar = 'sin';

    #[Url(as: 'orden', except: 'recientes')]
    public string $orden = 'recientes';

    /** La cotización (su versión vigente) abierta en el panel; nula, cerrado. */
    #[Url(as: 'ver', except: null)]
    public ?int $ver = null;

    /** Enlaces de antes: `?aviso=` y `?carpeta=` se traducen al abrir y se quitan de la URL. */
    #[Url(as: 'aviso', except: null)]
    public ?string $aviso = null;

    #[Url(as: 'carpeta', except: null)]
    public ?string $carpeta = null;

    /** La oportunidad que traía la carpeta: «Nueva cotización» la trae elegida. */
    #[Locked]
    public ?int $oportunidadElegida = null;

    public function mount(): void
    {
        if (in_array($this->aviso, PortadaCotizaciones::AVISOS, true) && ! in_array($this->aviso, $this->revisar, true)) {
            $this->revisar[] = $this->aviso;
        }

        [$tipo, $valor] = array_pad(explode(':', (string) $this->carpeta, 2), 2, '');

        match (true) {
            $tipo === 'cuenta' && ctype_digit($valor) => $this->clientes = [(int) $valor],
            $tipo === 'oportunidad' && ctype_digit($valor) => $this->desdeOportunidad((int) $valor),
            $tipo === 'numero' && preg_match('/^[A-Z0-9 ·-]{1,40}$/u', $valor) === 1 => $this->buscar = $valor,
            default => null,
        };

        // MV-179: un enlace a un cliente, una oportunidad o un número trae todas sus cotizaciones, no solo las vivas.
        if ($this->carpeta !== null && $this->estados === PortadaCotizaciones::ESTADOS_VIVOS) {
            $this->estados = [];
        }

        $this->aviso = null;
        $this->carpeta = null;
        $this->updatedRevisar();
    }

    /** MV-179: «Vencidas» de «Revisar» suma su estado, que no está entre los vivos de la entrada. */
    public function updatedRevisar(): void
    {
        if (in_array('vencidas', $this->revisar, true) && $this->estados !== [] && ! in_array('vencida', $this->estados, true)) {
            $this->estados[] = 'vencida';
        }
    }

    public function abrir(int $cotizacionId): void
    {
        $this->ver = $cotizacionId;
    }

    public function cerrar(): void
    {
        $anterior = $this->ver;
        $this->ver = null;

        if ($anterior !== null) {
            $this->js('document.querySelector('.json_encode('[data-tarjeta="'.$anterior.'"]').')?.focus()');
        }
    }

    public function quitarFiltros(): void
    {
        $this->volverAPagina1();
        $this->reset('buscar', 'mias', 'revisar', 'estados', 'clientes', 'ejecutivos', 'periodos');
    }

    public function filtros(): FiltrosCotizaciones
    {
        return new FiltrosCotizaciones(
            texto: $this->buscar,
            mias: $this->mias,
            revisar: array_values(array_intersect(array_map(strval(...), $this->revisar), array_keys(PortadaCotizaciones::REVISAR))),
            estados: array_values(array_intersect(array_map(strval(...), $this->estados), array_keys(PortadaCotizaciones::ESTADOS))),
            clientes: array_map(intval(...), $this->clientes),
            ejecutivos: array_map(intval(...), $this->ejecutivos),
            periodos: array_map(intval(...), $this->periodos),
        );
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $portada = app(PortadaCotizaciones::class);
        $usuarioId = CotizacionResource::usuario()?->id;
        $filtros = $this->filtros();
        $fichas = $portada->fichas();
        $filtradas = Facetas::filtrar($fichas, $portada->predicados($filtros, $usuarioId));
        $opciones = $portada->opciones($fichas, $filtros, $usuarioId);
        $n = count($filtradas);

        $paginadas = $this->paginarSecciones(array_map(fn (array $s): array => [
            'titulo' => $s['titulo'],
            'tarjetas' => array_map(PortadaCotizaciones::tarjeta(...), $s['fichas']),
        ], $portada->secciones($filtradas, $this->orden, $this->agrupar)), self::POR_PAGINA, 'cotizaciones');

        return [
            'portada' => [
                'solo' => ['propiedad' => 'mias', 'etiqueta' => 'Solo mías', 'cantidad' => $opciones['mias']],
                'grupos' => [
                    ['propiedad' => 'revisar', 'titulo' => 'Revisar', 'opciones' => $opciones['revisar']],
                    ['propiedad' => 'estados', 'titulo' => 'Estado', 'opciones' => $opciones['estados']],
                    ['propiedad' => 'clientes', 'titulo' => 'Cliente o entidad', 'opciones' => $opciones['clientes'], 'limite' => 4],
                    ['propiedad' => 'ejecutivos', 'titulo' => 'Ejecutivo', 'opciones' => $opciones['ejecutivos']],
                    ['propiedad' => 'periodos', 'titulo' => 'Periodo', 'opciones' => $opciones['periodos']],
                ],
                'buscador' => 'Buscar por código, oportunidad o cliente…',
                'agrupaciones' => PortadaCotizaciones::AGRUPAR,
                'ordenes' => PortadaCotizaciones::ORDENES,
                'resumen' => $n.' '.($n === 1 ? 'cotización' : 'cotizaciones').' · la versión vigente de cada una',
                'secciones' => $paginadas['secciones'],
                'pie' => $paginadas['pie'],
                'conFiltros' => $this->buscar !== '' || $this->mias || $this->revisar !== [] || $this->estados !== PortadaCotizaciones::ESTADOS_VIVOS || $this->periodos !== [] || $this->clientes !== [] || $this->ejecutivos !== [],
                'vacio' => $fichas === [] ? 'Todavía no hay cotizaciones' : 'Ninguna cotización cumple los filtros',
                'abierta' => $this->ver,
                'panel' => $this->ver === null ? null : $this->panel($this->ver),
            ],
            'cambios' => array_map(fn (array $c): array => [
                ...$c,
                'url' => $c['cotizacion_id'] === null ? null : VerCotizacion::getUrl(['record' => $c['cotizacion_id']]),
            ], $portada->ultimosCambios()),
        ];
    }

    /** @return list<Action> */
    protected function getHeaderActions(): array
    {
        return [
            AccionFilament::desde('crm.cotizaciones.crear', alTerminar: function (mixed $cotizacion): void {
                Notification::make()->success()->title('Cotización creada, en borrador.')->send();

                if ($cotizacion instanceof Cotizacion) {
                    $this->redirect(VerCotizacion::getUrl(['record' => $cotizacion->id]), navigate: true);
                }
            }, controles: [
                'oportunidad_id' => fn () => SelectoresCotizacion::oportunidad(),
                'contacto_id' => fn () => SelectoresCotizacion::contacto(),
            ])
                ->name('nueva')->label('Nueva cotización')->icon('heroicon-o-plus')->slideOver()
                ->fillForm(fn (): array => ['oportunidad_id' => $this->oportunidadElegida]),
        ];
    }

    /** «Nueva versión» del panel: sale de la última versión de la cotización abierta (la misma acción que su ficha). */
    public function nuevaVersionAction(): Action
    {
        return AccionFilament::desde('crm.cotizaciones.nueva-version-cotizacion', fn (): array => ['cotizacion_id' => $this->panel((int) $this->ver)['salidaVersionNueva'] ?? 0], function (mixed $nueva): void {
            if ($nueva instanceof Cotizacion) {
                Notification::make()->success()->title("Versión {$nueva->numero_version} creada, en borrador.")->send();
                $this->redirect(VerCotizacion::getUrl(['record' => $nueva]), navigate: true);
            }
        })->name('nuevaVersion')->label('Nueva versión')->icon('heroicon-o-document-duplicate')->color('gray')->slideOver();
    }

    /**
     * El panel de la cotización abierta, listo para la vista; nulo si ya no existe.
     *
     * @return array<string, mixed>|null
     */
    private function panel(int $cotizacionId): ?array
    {
        $datos = once(fn (): ?array => app(PortadaCotizaciones::class)->panel($cotizacionId));

        if ($datos === null) {
            return null;
        }

        $f = $datos['ficha'];
        $tarjeta = PortadaCotizaciones::tarjeta($f);
        $vinculo = ['texto' => 'Armada con líneas libres, sin presupuesto enlazado.', 'enlace' => null];

        if ($f['presupuestoId'] !== null) {
            try {
                $p = app(PresupuestosService::class)->resumen((int) $f['presupuestoId']);
                $vinculo = ['texto' => 'Sale del presupuesto', 'enlace' => ['texto' => PortadaCotizaciones::corto($p->numero)." v{$p->numeroVersion}", 'url' => VerPresupuesto::getUrl(['record' => $p->id])]];
            } catch (Throwable) {
                // El presupuesto ya no está: el recuadro dice lo de las líneas.
            }
        }

        return [
            'id' => $f['id'],
            'arriba' => $tarjeta['arriba'],
            'nombre' => $f['oportunidadNombre'],
            'cliente' => $f['cliente'],
            'responsable' => 'Ejecutivo: '.$f['ejecutivo'],
            'monto' => $tarjeta['monto'],
            'chip' => $tarjeta['chip'],
            'nota' => $tarjeta['nota'],
            'desglose' => [],
            'versiones' => array_map(fn (array $v): array => [
                'etiqueta' => "v{$v['version']} · {$v['estado']}",
                'fecha' => $v['fecha']?->format('d/m/Y'),
                'monto' => $f['moneda'].' '.number_format((float) $v['total'], 2),
                'motivo' => $v['motivo'],
                'vigente' => $v['vigente'],
                'url' => VerCotizacion::getUrl(['record' => $v['id']]),
            ], $datos['versiones']),
            'vinculo' => $vinculo,
            'abrir' => ['texto' => 'Abrir versión vigente', 'url' => VerCotizacion::getUrl(['record' => $f['id']])],
            'nuevaVersion' => $datos['salidaVersionNueva'] !== null,
        ];
    }

    /** `?carpeta=oportunidad:34`: el buscador con su número, y «Nueva cotización» la trae elegida. */
    private function desdeOportunidad(int $oportunidadId): void
    {
        try {
            $this->buscar = app(OportunidadesService::class)->resumen($oportunidadId)->numero;
            $this->oportunidadElegida = $oportunidadId;
        } catch (ModelNotFoundException) {
            // Una oportunidad que ya no está: la portada abre sin filtro.
        }
    }
}
