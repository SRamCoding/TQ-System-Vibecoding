<?php

declare(strict_types=1);

namespace App\Modules\Crm\Oportunidades\Filament\Resources\Oportunidades\Pages;

use App\Modules\Crm\Campanias\Filament\Resources\Leads\LeadResource;
use App\Modules\Crm\Campanias\Services\LeadsService;
use App\Modules\Crm\Licitaciones\Filament\Resources\Licitaciones\LicitacionResource;
use App\Modules\Crm\Licitaciones\Services\LicitacionesService;
use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Filament\DecideLoPorCalificar;
use App\Modules\Crm\Oportunidades\Filament\DibujoDeLinea;
use App\Modules\Crm\Oportunidades\Filament\MuestraLaFicha;
use App\Modules\Crm\Oportunidades\Filament\MuestraLasVistas;
use App\Modules\Crm\Oportunidades\Filament\Resources\Oportunidades\OportunidadResource;
use App\Modules\Crm\Oportunidades\Filament\VistasDeOportunidades;
use App\Modules\Crm\Oportunidades\Models\Oportunidad;
use App\Modules\Crm\Oportunidades\OportunidadesServiceProvider;
use App\Modules\Crm\Oportunidades\Services\FiltrosOportunidades;
use App\Modules\Crm\Oportunidades\Services\FotoOportunidadService;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Nucleo\Filament\Paginacion;
use App\Modules\Nucleo\Models\LineaSolucion;
use App\Modules\Nucleo\Services\EstadoInterfazService;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * La vista «Tarjetas» de Oportunidades (plan 2.21d, D1 y D11; prototipo aprobado
 * `docs/diseno/fuentes/prototipos/oportunidades-portada-ficha.html`), con el lenguaje de la portada de Proyectos (2.61):
 * cada tarjeta lleva arriba la foto de referencia o el dibujo de su línea de solución, con la línea y la etapa encima;
 * el anillo con la probabilidad, código, nombre, entidad, monto y ponderado, días en la etapa contra su plazo y el
 * ejecutivo. **Sin la barra de etapas** (D1): la ficha la muestra completa. A la izquierda, los filtros con su cantidad
 * (Atención, Etapa, Ejecutivo, Línea de solución, Cliente); arriba, las pestañas de vista con el embudo, el buscador y
 * el orden. Tocar una tarjeta lleva a su ficha completa (pedido del desarrollador, 2026-11-16: sin el panel lateral).
 */
final class TarjetasOportunidades extends Page
{
    use DecideLoPorCalificar;
    use MuestraLaFicha;
    use MuestraLasVistas;
    use WithPagination;

    /** Observación 7.1: a menos de estos días, el plazo de la licitación va en ámbar (en coral solo si venció: observación 18.4). */
    public const int DIAS_URGENTE = 5;

    protected static string $resource = OportunidadResource::class;

    protected static ?string $title = 'Mis oportunidades';

    protected static ?string $breadcrumb = 'Tarjetas';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    /** @var list<string> */
    #[Url(as: 'atencion', except: [])]
    public array $atencion = [];

    /** @var list<string> */
    #[Url(as: 'etapa', except: [])]
    public array $etapas = [];

    /** @var list<int|string> */
    #[Url(as: 'ejecutivo', except: [])]
    public array $ejecutivos = [];

    /** @var list<int|string> */
    #[Url(as: 'linea', except: [])]
    public array $lineas = [];

    /** @var list<string> */
    #[Url(as: 'cliente', except: [])]
    public array $clientes = [];

    /** @var list<string> Observación 7.1: Privada · Licitación pública · Licitación privada. */
    #[Url(as: 'tipo', except: [])]
    public array $tipos = [];

    /** @var list<string> Observación 9.3: el canal del lead (Página web, WhatsApp…). */
    #[Url(as: 'origen', except: [])]
    public array $origenes = [];

    #[Url(as: 'orden', except: 'monto')]
    public string $orden = 'monto';

    public static function canAccess(array $parameters = []): bool
    {
        return OportunidadResource::usuarioPuede(OportunidadesServiceProvider::PERMISO_VER);
    }

    public static function vista(): string
    {
        return VistasDeOportunidades::TARJETAS;
    }

    /** @var list<string> Observación 8.3: los grupos de filtros abiertos (por persona). */
    public array $abiertos = self::ABIERTOS;

    public const array ABIERTOS = ['atencion', 'etapas'];

    public const string CLAVE_ABIERTOS = 'oportunidades.filtros_abiertos';

    /** Observación 8.3: abre o pliega un grupo de filtros y lo recuerda para la persona. */
    public function plegar(string $grupo): void
    {
        $this->abiertos = in_array($grupo, $this->abiertos, true) ? array_values(array_diff($this->abiertos, [$grupo])) : [...$this->abiertos, $grupo];
        app(EstadoInterfazService::class)->guardar((int) auth()->id(), self::CLAVE_ABIERTOS, $this->abiertos);
        // Observación 8.13: las demás pestañas de la persona pliegan o abren lo mismo.
        $this->dispatch('tq-filtros-abiertos-guardados', abiertos: $this->abiertos);
    }

    public function mount(): void
    {
        $this->abiertos = (array) app(EstadoInterfazService::class)->leer((int) auth()->id(), self::CLAVE_ABIERTOS, self::ABIERTOS);
        $this->calcularCifras();
        $this->abrirFichaDeLaDireccion();
    }

    public function updated(string $propiedad): void
    {
        $this->resetPage();
    }

    public function quitarFiltros(): void
    {
        $this->reset('buscar', 'atencion', 'etapas', 'ejecutivos', 'lineas', 'clientes', 'tipos', 'origenes');
        $this->resetPage();
    }

    public function filtros(): FiltrosOportunidades
    {
        return new FiltrosOportunidades(
            texto: $this->buscar,
            atencion: array_map(strval(...), $this->atencion),
            etapas: array_map(strval(...), $this->etapas),
            ejecutivos: array_map(intval(...), $this->ejecutivos),
            lineas: array_map(intval(...), $this->lineas),
            clientes: array_map(strval(...), $this->clientes),
            orden: array_key_exists($this->orden, FiltrosOportunidades::ORDENES) ? $this->orden : 'monto',
            tipos: array_values(array_intersect(array_map(strval(...), $this->tipos), array_keys(FiltrosOportunidades::TIPOS))),
            origenes: array_values(array_map(strval(...), $this->origenes)),
        );
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->cabeceraDeVistas(),
            View::make('oportunidades::tarjetas.pantalla')->viewData(fn (): array => $this->datosDeLaVista()),
            $this->fichaDeOportunidad(),
        ]);
    }

    /** @return array<string, mixed> */
    private function datosDeLaVista(): array
    {
        $portada = app(PortadaOportunidades::class);
        $filtros = $this->filtros();
        // Observación 7.1: las tarjetas por calificar van primero (son la primera etapa). MV-221: cuentan dentro de las 9.
        $porCalificar = $portada->porCalificar($filtros);
        usort($porCalificar, fn (array $a, array $b): int => [$a['fecha'] === null ? 1 : 0, $a['fecha']?->getTimestamp() ?? 0, $a['desde']->getTimestamp()] <=> [$b['fecha'] === null ? 1 : 0, $b['fecha']?->getTimestamp() ?? 0, $b['desde']->getTimestamp()]);
        $consulta = $portada->ordenarVitrina($portada->filtrarVitrina($filtros)->with(['estado', 'ejecutivo:id,name']), $filtros->orden);
        $leads = count($porCalificar);
        $total = $leads + (clone $consulta)->toBase()->getCountForPagination();
        $n = max(1, min((int) $this->getPage(), (int) ceil($total / Paginacion::TARJETAS)));
        $desde = ($n - 1) * Paginacion::TARJETAS;
        $porCalificar = array_slice($porCalificar, $desde, Paginacion::TARJETAS);
        $cabenEnLaPagina = Paginacion::TARJETAS - count($porCalificar);
        $oportunidades = $cabenEnLaPagina === 0 ? [] : $consulta->skip(max(0, $desde - $leads))->take($cabenEnLaPagina)->get()->all();
        $cuentas = OportunidadResource::cuentas(array_map(fn (Oportunidad $o): int => $o->cuenta_id, $oportunidades));
        $lineas = LineaSolucion::query()->whereKey(array_map(fn (Oportunidad $o): int => $o->linea_solucion_id, $oportunidades))->get(['id', 'codigo', 'nombre'])->keyBy('id');
        $licitaciones = $portada->licitaciones();

        // Observación 9.5 (1 y 6): el margen previsto de su cotización y la propuesta sin respuesta.
        $ids = array_map(fn (Oportunidad $o): int => $o->id, $oportunidades);
        $margenes = $portada->margenes($ids);
        $sinRespuesta = $portada->propuestasSinRespuesta($ids);
        $atencion = $portada->atencionDe($ids);

        return [
            'pie' => Paginacion::pie($n, $total, Paginacion::TARJETAS, 'oportunidades'),
            'porCalificar' => array_map(fn (array $t): array => [...$t, 'plazo' => self::plazo($t['hito']), 'montoTexto' => $t['monto'] === null ? null : 'S/ '.number_format((float) $t['monto'], 2)], $porCalificar),
            'puedeLeads' => LeadResource::puede(LeadsService::PERMISO_GESTIONAR),
            'puedeLicitaciones' => LicitacionResource::puede(LicitacionesService::PERMISO_GESTIONAR),
            'tarjetas' => array_map(fn (Oportunidad $o): array => [...self::tarjeta($o, $cuentas[$o->cuenta_id] ?? '—', $lineas->get($o->linea_solucion_id)), 'plazo' => in_array($o->estado->codigo, ['ganada', 'perdida'], true) ? null : self::plazo($licitaciones[$o->id]['hito'] ?? null), 'licitacion' => isset($licitaciones[$o->id]),
                'margen' => $o->estado->codigo === 'perdida' ? null : self::margen($margenes[$o->id] ?? null), 'sinRespuesta' => $sinRespuesta[$o->id] ?? null,
                'avisos' => self::avisos($o->id, $atencion, $o->estado->codigo === 'perdida' ? null : self::margen($margenes[$o->id] ?? null), $sinRespuesta[$o->id] ?? null)], $oportunidades),
            'opciones' => $portada->opcionesVitrina($filtros),
            'ordenes' => FiltrosOportunidades::ORDENES,
            'conFiltros' => $this->buscar !== '' || $this->atencion !== [] || $this->etapas !== [] || $this->ejecutivos !== [] || $this->lineas !== [] || $this->clientes !== [] || $this->tipos !== [],
            'fichaAbierta' => $this->ficha,
        ];
    }

    /**
     * Observación 7.1: el próximo plazo de la licitación, como se lee en la tarjeta («Presentación en 3 días»); ámbar a
     * menos de 5 días, coral si ya venció (observación 18.4).
     *
     * @param  array{etapa: string, fecha: CarbonImmutable, dias: int}|null  $hito
     * @return array{texto: string, urgente: bool, vencido: bool, titulo: string}|null
     */
    private static function plazo(?array $hito): ?array
    {
        if ($hito === null) {
            return null;
        }

        $d = $hito['dias'];
        $cuando = match (true) {
            $d < 0 => 'venció hace '.abs($d).(abs($d) === 1 ? ' día' : ' días'),
            $d === 0 => 'hoy',
            $d === 1 => 'mañana',
            default => "en {$d} días",
        };

        return ['texto' => "{$hito['etapa']} {$cuando}", 'urgente' => $d < self::DIAS_URGENTE, 'vencido' => $d < 0, 'titulo' => $hito['etapa'].': '.$hito['fecha']->format('d/m/Y')];
    }

    /**
     * Observación 9.5 (1): la etiqueta del margen: verde con soles y % si pasa el mínimo, «margen bajo» si no (ámbar si
     * es positivo, coral si es negativo: observación 18.4), gris «margen por calcular» sin cotización. Sin barrita.
     *
     * @param  array{porcentaje: ?string, monto: string, minimo: string, porAprobar: bool, cotizacion: string}|null  $m
     * @return array{texto: string, tono: string, titulo: string}
     */
    /**
     * MV-174: los avisos de la tarjeta para sus cintas, de más grave a menos (los textos, en `FiltrosOportunidades::AVISOS`).
     *
     * @param  array<string, list<int>>  $atencion
     * @param  ?array{tono: string}  $margen
     * @return list<array{texto: string, corto: string, tono: string}>
     */
    private static function avisos(int $id, array $atencion, ?array $margen, mixed $sinRespuesta): array
    {
        $claves = array_filter([
            'cierre-vencido' => in_array($id, $atencion['cierre-vencido'] ?? [], true),
            'margen-negativo' => ($margen['tono'] ?? null) === 'coral',
            'atascadas' => in_array($id, $atencion['atascadas'] ?? [], true),
            'margen-bajo' => ($margen['tono'] ?? null) === 'ambar',
            'sin-respuesta' => $sinRespuesta !== null,
        ]);

        return array_values(array_map(fn (string $c): array => ['texto' => FiltrosOportunidades::AVISOS[$c][0], 'corto' => FiltrosOportunidades::AVISOS[$c][1], 'tono' => FiltrosOportunidades::AVISOS[$c][2]], array_keys($claves)));
    }

    private static function margen(?array $m): array
    {
        if ($m === null || $m['porcentaje'] === null) {
            return ['texto' => 'margen por calcular', 'tono' => 'gris', 'titulo' => 'Todavía sin cotización con costos'];
        }

        $pct = rtrim(rtrim(number_format((float) $m['porcentaje'], 1, '.', ''), '0'), '.');
        $minimo = rtrim(rtrim(number_format((float) $m['minimo'], 1, '.', ''), '0'), '.');
        $bajo = bccomp($m['porcentaje'], $m['minimo'], 2) < 0;

        return $bajo
            ? ['texto' => "margen bajo · {$pct} %", 'tono' => bccomp($m['porcentaje'], '0', 2) < 0 ? 'coral' : 'ambar', 'titulo' => "Bajo el mínimo de {$minimo} %".($m['porAprobar'] ? ' · la cotización espera aprobación' : ' · la cotización necesita aprobación')." ({$m['cotizacion']})"]
            : ['texto' => 'margen S/ '.number_format((float) $m['monto'], 0).' · '.$pct.' %', 'tono' => 'verde', 'titulo' => "Margen previsto de {$m['cotizacion']} (mínimo {$minimo} %)"];
    }

    /** @return array<string, mixed> lo que dibuja una tarjeta */
    private static function tarjeta(Oportunidad $o, string $entidad, ?LineaSolucion $linea): array
    {
        $portada = app(PortadaOportunidades::class);
        $codigo = $o->estado->codigo;
        $etapa = EtapaAbierta::tryFrom($codigo);

        return [
            'id' => $o->id,
            'url' => VerOportunidad::getUrl(['record' => $o->id]),
            'numero' => $o->numero,
            'nombre' => $o->nombre,
            'entidad' => $entidad,
            'monto' => OportunidadResource::monto($o),
            'ponderado' => OportunidadResource::ponderado($o),
            'estado' => $o->estado->nombre,
            'codigo_estado' => $codigo,
            'probabilidad' => match (true) {
                $etapa !== null => $portada->probabilidad($etapa),
                $codigo === 'ganada' => 100,
                default => 0,
            },
            'linea' => $linea->nombre ?? '—',
            'foto' => FotoOportunidadService::url($o),
            'dibujo' => DibujoDeLinea::svg($o->id, $linea->codigo ?? '', $o->linea_solucion_id),
            'desde' => $o->en_etapa_desde->format('d/m/Y'),
            'dias' => $etapa === null ? null : $portada->diasEnEtapa($o),
            'maximo' => $etapa === null ? null : $portada->diasMaximos($etapa),
            'atascada' => $etapa !== null && $portada->pasaElMaximo($o, $codigo),
            'cierre' => ($o->fecha_cierre_real ?? $o->fecha_cierre_estimada)->format('d/m/Y'),
            'ejecutivo' => $o->ejecutivo->name,
        ];
    }
}
