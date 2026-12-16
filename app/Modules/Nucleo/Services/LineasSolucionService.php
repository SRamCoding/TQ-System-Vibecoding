<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Services;

use App\Modules\Nucleo\Enums\Catalogo;
use App\Modules\Nucleo\Excepciones\LineaSolucionRechazada;
use App\Modules\Nucleo\Models\LineaSolucion;
use App\Modules\Nucleo\Tiempo\Calendario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * Observación 22.3 (MV-195): el catálogo de líneas de solución con su ícono SVG. Lo usan la pantalla de Listas › Líneas
 * de solución y, para mostrar el ícono, cualquier módulo (Contratos, Subcontratos, Oportunidades…): `icono()` da el
 * dibujo listo para la página, siempre en un solo color (el `currentColor` de donde se ponga, con máscara CSS) y
 * ajustado a su cuadro; `recuadro()` lo pone dentro del recuadro turquesa. Sin ícono, el genérico de contrato.
 *
 * Los selectores ofrecen solo las activas, más la que el registro ya tiene (`opciones()`), con «Otra» al final.
 */
final class LineasSolucionService
{
    /** La línea genérica: siempre existe, no se desactiva ni se borra. */
    public const string CODIGO_OTRA = 'OTRA';

    /** Tope del archivo del ícono. */
    public const int MAXIMO_BYTES = 100 * 1024;

    /** El genérico de contrato (una hoja con renglones), de trazo como los de la demo. */
    public const string ICONO_GENERICO = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>';

    private static bool $estilosPuestos = false;

    /**
     * Las líneas para la pantalla, con lo que las usa: `filtro` activas | desactivadas | todas. Activas primero y «Otra»
     * al final de su grupo; las demás por nombre.
     *
     * @return list<object{id: int, codigo: string, nombre: string, activa: bool, tiene_icono: bool, oportunidades: int, proyectos: int, es_otra: bool}>
     */
    public function listado(string $filtro = 'activas'): array
    {
        // Atajo: el núcleo cuenta en las tablas de Oportunidades y Proyectos sin pasar por sus servicios.
        $ops = DB::table('oportunidades')->selectRaw('linea_solucion_id, count(*) n')->groupBy('linea_solucion_id')->pluck('n', 'linea_solucion_id')->all();
        $pry = DB::table('proyectos as p')->join('oportunidades as o', 'o.id', '=', 'p.oportunidad_id')->selectRaw('o.linea_solucion_id, count(*) n')->groupBy('o.linea_solucion_id')->pluck('n', 'linea_solucion_id')->all();

        return LineaSolucion::query()
            ->when($filtro === 'activas', fn ($q) => $q->where('es_activa', true))
            ->when($filtro === 'desactivadas', fn ($q) => $q->where('es_activa', false))
            ->orderByDesc('es_activa')->orderByRaw('(codigo = ?) ASC', [self::CODIGO_OTRA])->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'es_activa', 'margen_objetivo', 'margen_minimo', DB::raw('icono_svg IS NOT NULL AS tiene_icono')])
            ->map(fn (LineaSolucion $l): object => (object) [
                'id' => (int) $l->id, 'codigo' => $l->codigo, 'nombre' => $l->nombre, 'activa' => (bool) $l->es_activa,
                'tiene_icono' => (bool) $l->getAttribute('tiene_icono'), 'es_otra' => $l->codigo === self::CODIGO_OTRA,
                'oportunidades' => (int) ($ops[$l->id] ?? 0), 'proyectos' => (int) ($pry[$l->id] ?? 0),
                // MV-200: su margen propio, si tiene.
                'margen' => $l->getAttribute('margen_objetivo') === null ? null : rtrim(rtrim((string) $l->getAttribute('margen_objetivo'), '0'), '.').' %'
                    .($l->getAttribute('margen_minimo') === null ? '' : ' (mín. '.rtrim(rtrim((string) $l->getAttribute('margen_minimo'), '0'), '.').' %)'),
            ])->all();
    }

    /** @return array{activas: int, desactivadas: int, todas: int} */
    public function cuentas(): array
    {
        $activas = LineaSolucion::query()->where('es_activa', true)->count();
        $todas = LineaSolucion::query()->count();

        return ['activas' => $activas, 'desactivadas' => $todas - $activas, 'todas' => $todas];
    }

    /**
     * Para selectores, filtros y metas: las activas por nombre, «Otra» al final, más la que el registro ya tiene aunque
     * esté desactivada (si no, el formulario no guarda).
     *
     * @return array<int, string>
     */
    public function opciones(?int $actual = null): array
    {
        return LineaSolucion::query()
            ->where(fn ($q) => $q->where('es_activa', true)->when($actual !== null, fn ($q) => $q->orWhere('id', $actual)))
            ->orderByRaw('(codigo = ?) ASC', [self::CODIGO_OTRA])->orderBy('nombre')
            ->get(['id', 'nombre', 'es_activa'])
            ->mapWithKeys(fn (LineaSolucion $l): array => [(int) $l->id => $l->es_activa ? $l->nombre : "{$l->nombre} (desactivada)"])->all();
    }

    /** @return array{nombre: string, activa: bool, es_otra: bool, icono_svg: ?string, icono_archivo: ?string, icono_subido_en: ?string, margen_objetivo: ?string, margen_minimo: ?string, version: int} */
    public function datos(int $id): array
    {
        $l = LineaSolucion::query()->findOrFail($id);

        return [
            'nombre' => $l->nombre, 'activa' => (bool) $l->es_activa, 'es_otra' => $l->codigo === self::CODIGO_OTRA,
            'margen_objetivo' => $l->getAttribute('margen_objetivo') === null ? null : (string) $l->getAttribute('margen_objetivo'),
            'margen_minimo' => $l->getAttribute('margen_minimo') === null ? null : (string) $l->getAttribute('margen_minimo'),
            'icono_svg' => $l->icono_svg, 'icono_archivo' => $l->icono_archivo,
            'icono_subido_en' => $l->getAttribute('icono_subido_en')?->format('d/m/Y'), 'version' => (int) $l->version,
        ];
    }

    /**
     * Observación 23.1 (MV-200, D6): el margen objetivo y el mínimo propios de una línea, o nulos si no tiene (entonces
     * vale el parámetro global). Los usan la cotización (con la línea de su oportunidad) y el catálogo (un ítem nuevo).
     *
     * @return array{objetivo: ?string, minimo: ?string}
     */
    public function margenes(?int $lineaId): array
    {
        $l = $lineaId === null ? null : DB::table('lineas_solucion')->where('id', $lineaId)->first(['margen_objetivo', 'margen_minimo']);

        return ['objetivo' => $l?->margen_objetivo === null ? null : (string) $l->margen_objetivo, 'minimo' => $l?->margen_minimo === null ? null : (string) $l->margen_minimo];
    }

    /**
     * Crea (`$id` nulo) o cambia una línea. El ícono: el texto del SVG (o nulo para quitarlo). Valida solo SVG y el tope.
     * MV-200: con sus márgenes propios (opcionales, de 0 a 99.99 %); `false` deja los que tiene.
     *
     * @throws LineaSolucionRechazada
     */
    public function guardar(?int $id, string $nombre, bool $activa, ?string $svg, ?string $archivo, ?int $version = null, string|false|null $margenObjetivo = false, string|false|null $margenMinimo = false): int
    {
        $nombre = trim($nombre);

        foreach (['objetivo' => $margenObjetivo, 'mínimo' => $margenMinimo] as $cual => $m) {
            if (is_string($m) && $m !== '' && (! is_numeric($m) || bccomp($m, '0', 2) < 0 || bccomp($m, '99.99', 2) > 0)) {
                throw new LineaSolucionRechazada("El margen {$cual} va de 0 a 99.99 %.");
            }
        }

        if (is_string($margenObjetivo) && is_string($margenMinimo) && $margenObjetivo !== '' && $margenMinimo !== '' && bccomp($margenMinimo, $margenObjetivo, 2) > 0) {
            throw new LineaSolucionRechazada('El margen mínimo no puede ser mayor que el objetivo.');
        }

        if ($nombre === '' || mb_strlen($nombre) > 80) {
            throw new LineaSolucionRechazada('El nombre va de 1 a 80 caracteres.');
        }

        $svg = $svg === null || trim($svg) === '' ? null : $this->validarSvg($svg);

        return DB::transaction(function () use ($id, $nombre, $activa, $svg, $archivo, $version, $margenObjetivo, $margenMinimo): int {
            $repetida = LineaSolucion::query()->whereRaw('lower(unaccent(nombre)) = lower(unaccent(?))', [$nombre])->when($id !== null, fn ($q) => $q->whereKeyNot($id))->exists();

            if ($repetida) {
                throw new LineaSolucionRechazada("Ya hay una línea «{$nombre}».");
            }

            if ($id === null) {
                $codigo = (string) Catalogo::LineasSolucion->codigoDesdeNombre($nombre);
                $base = $codigo;

                for ($i = 2; LineaSolucion::query()->where('codigo', $codigo)->exists(); $i++) {
                    $codigo = substr($base, 0, 17).'_'.$i;
                }

                $linea = new LineaSolucion(['codigo' => $codigo]);
            } else {
                $linea = LineaSolucion::query()->lockForUpdate()->findOrFail($id);

                if ($version !== null && (int) $linea->version !== $version) {
                    throw new LineaSolucionRechazada('Alguien cambió esta línea mientras la editabas. Ciérrala y vuelve a abrirla.');
                }

                $linea->version++;
            }

            $linea->nombre = $nombre;

            if ($margenObjetivo !== false) {
                $linea->setAttribute('margen_objetivo', $margenObjetivo === '' ? null : $margenObjetivo);
            }

            if ($margenMinimo !== false) {
                $linea->setAttribute('margen_minimo', $margenMinimo === '' ? null : $margenMinimo);
            }

            $linea->es_activa = $linea->codigo === self::CODIGO_OTRA ? true : $activa;

            if ($svg !== $linea->icono_svg) {
                $linea->icono_svg = $svg;
                $linea->icono_archivo = $svg === null ? null : mb_substr(trim((string) $archivo) ?: 'icono.svg', 0, 120);
                $linea->setAttribute('icono_subido_en', $svg === null ? null : Calendario::ahora());
            }

            $linea->save();

            return (int) $linea->id;
        });
    }

    /**
     * Solo SVG y hasta 100 KB. Le pone el espacio de nombres si no lo trae (sin él el navegador no lo dibuja como imagen).
     * Atajo: aquí no se limpia (scripts, enlaces externos); en el repo original se sanea antes de guardar.
     *
     * @throws LineaSolucionRechazada
     */
    public function validarSvg(string $svg): string
    {
        if (strlen($svg) > self::MAXIMO_BYTES) {
            throw new LineaSolucionRechazada('El ícono pesa más de 100 KB.');
        }

        if (preg_match('/<svg[\s>]/i', $svg) !== 1) {
            throw new LineaSolucionRechazada('El ícono tiene que ser un archivo SVG.');
        }

        return preg_match('/<svg[^>]*\sxmlns=/i', $svg) === 1 ? $svg : (string) preg_replace('/<svg/i', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
    }

    /** Si el SVG trae relleno o trazo de color (no «none» ni «currentColor»): se avisa que se verá en un solo color. */
    public static function traeColor(?string $svg): bool
    {
        return $svg !== null && preg_match('/(fill|stroke)\s*[=:]\s*["\']?\s*(?!none|currentcolor|transparent|inherit)[#a-z]/i', $svg) === 1;
    }

    /** El SVG de una línea, o el genérico si no tiene (o no existe). */
    public function svg(?int $lineaId): string
    {
        $svg = $lineaId === null ? null : LineaSolucion::query()->whereKey($lineaId)->value('icono_svg');

        return $svg ?? self::ICONO_GENERICO;
    }

    /**
     * El ícono de una línea listo para la página: un cuadro de `$px` con el dibujo en `currentColor` (máscara), ajustado
     * manteniendo su proporción. `$svg` permite dibujar uno que aún no se guardó (vista previa).
     */
    public function icono(?int $lineaId, int $px = 20, ?string $svg = null): HtmlString
    {
        return new HtmlString(self::estilos().'<span class="tq-linea-icono" aria-hidden="true" style="width:'.$px.'px;height:'.$px.'px;'.self::mascara($svg ?? $this->svg($lineaId)).'"></span>');
    }

    /** El ícono dentro del recuadro turquesa (el de la franja de Contratos y del catálogo de líneas). */
    public function recuadro(?int $lineaId, int $caja = 52, int $px = 28, ?string $svg = null): HtmlString
    {
        $radio = (int) round($caja * 0.27);

        return new HtmlString('<span class="tq-linea-recuadro" style="width:'.$caja.'px;height:'.$caja.'px;border-radius:'.$radio.'px">'.$this->icono($lineaId, $px, $svg)->toHtml().'</span>');
    }

    /** El estilo en línea de la máscara: el dibujo pinta el color del texto. */
    public static function mascara(string $svg): string
    {
        $url = 'url(&quot;data:image/svg+xml;base64,'.base64_encode($svg).'&quot;)';

        return "-webkit-mask:{$url} center/contain no-repeat;mask:{$url} center/contain no-repeat;";
    }

    /** Los colores del recuadro (claro y oscuro), una vez por página. */
    public static function estilos(): string
    {
        if (self::$estilosPuestos) {
            return '';
        }

        self::$estilosPuestos = true;

        return '<style>'
            .'.tq-linea-icono{display:inline-block;flex:none;background-color:currentColor;vertical-align:middle}'
            .'.tq-linea-recuadro{display:inline-flex;flex:none;align-items:center;justify-content:center;background:#cff4f7;color:#0e7490}'
            .'.dark .tq-linea-recuadro{background:#24525b;color:#5ee6ff}'
            .'</style>';
    }
}
