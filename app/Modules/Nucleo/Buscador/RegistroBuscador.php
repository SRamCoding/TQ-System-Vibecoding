<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Buscador;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\NavegacionService;
use Closure;
use Illuminate\Database\Eloquent\Builder as Eloquent;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Observación 15.7 (MV-134): el buscador de arriba. Cada módulo declara aquí lo suyo que se busca (`tipo()`), las
 * acciones que se pueden pedir por nombre («registrar factura», `accion()`) y, si hace falta, otros nombres para sus
 * pantallas (`pantalla()`); las pantallas salen solas de las cajas del inicio y de los procesos. Todo respeta los
 * permisos de quien busca. Regla en ARCHITECTURE.md, «Buscador»: todo módulo nuevo registra lo suyo.
 */
final class RegistroBuscador
{
    /** Cuántos por grupo antes de «Ver todos». */
    public const int POR_GRUPO = 5;

    /** @var array<string, TipoBuscable> */
    private array $tipos = [];

    /** @var list<array{nombre: string, url: string, icono: string, palabras: list<string>, puede: Closure(User): bool, contexto: string}> */
    private array $acciones = [];

    /** @var list<array{nombre: string, url: string, icono: string, palabras: list<string>, puede: Closure(User): bool, contexto: string}> */
    private array $pantallas = [];

    public function tipo(TipoBuscable $tipo): void
    {
        $this->tipos[$tipo->clave] = $tipo;
    }

    /**
     * Una acción que se pide por nombre: «Registrar factura» lleva a donde se registra (con `?action=` si es una
     * ventana de Filament).
     *
     * @param  list<string>  $palabras  otros nombres con que alguien la buscaría
     * @param  Closure(User): bool  $puede
     */
    public function accion(string $nombre, string $url, Closure $puede, array $palabras = [], string $icono = 'heroicon-o-bolt', string $contexto = ''): void
    {
        $this->acciones[] = ['nombre' => $nombre, 'url' => $url, 'icono' => $icono, 'palabras' => $palabras, 'puede' => $puede, 'contexto' => $contexto];
    }

    /**
     * Otro nombre para una pantalla (si no basta el de su caja: «flujo de caja» lleva a Caja y bancos).
     *
     * @param  list<string>  $palabras
     * @param  Closure(User): bool  $puede
     */
    public function pantalla(string $nombre, string $url, Closure $puede, array $palabras = [], string $icono = 'heroicon-o-window', string $contexto = ''): void
    {
        $this->pantallas[] = ['nombre' => $nombre, 'url' => $url, 'icono' => $icono, 'palabras' => $palabras, 'puede' => $puede, 'contexto' => $contexto];
    }

    /** @return array<string, TipoBuscable> */
    public function tipos(): array
    {
        return $this->tipos;
    }

    /**
     * Filtra por todas las palabras del texto: cada una tiene que estar en alguna de las columnas, sin que importen
     * tildes ni mayúsculas; una palabra de 4 letras o más y sin números también vale si hay una parecida (un error
     * chico de tipeo: «camras» → «cámaras»; `strict_word_similarity` ≥ 0.45 de pg_trgm). Los códigos y números van
     * tal cual (PRY-2026-0001 no trae PRY-2026-0002).
     * Ordena por parecido.
     *
     * @template T of Builder|Eloquent
     *
     * @param  T  $consulta
     * @param  list<string>  $columnas  expresiones SQL de texto
     * @return T
     */
    public static function coincide(Builder|Eloquent $consulta, array $columnas, string $texto): Builder|Eloquent
    {
        $todo = 'unaccent(lower('.implode(" || ' ' || ", array_map(fn (string $c): string => "coalesce(({$c})::text, '')", $columnas)).'))';
        $palabras = array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim($texto))) ?: [], fn (string $p): bool => $p !== ''));
        foreach ($palabras as $p) {
            $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $p).'%';
            $consulta->where(fn ($q) => mb_strlen($p) >= 4 && ! preg_match('/\d/', $p)
                ? $q->whereRaw("{$todo} like unaccent(?)", [$patron])->orWhereRaw("strict_word_similarity(unaccent(?), {$todo}) >= 0.45", [$p])
                : $q->whereRaw("{$todo} like unaccent(?)", [$patron]));
        }
        if ($palabras !== []) {
            $consulta->orderByRaw("strict_word_similarity(unaccent(?), {$todo}) desc", [implode(' ', $palabras)]);
        }

        return $consulta;
    }

    /**
     * Lo que encuentra para la persona, agrupado por tipo: pantallas y acciones primero si coinciden bien, luego cada
     * tipo en su orden. Con `$soloTipo`, ese tipo con más resultados («Ver todos»).
     *
     * @return list<array{clave: string, nombre: string, icono: string, items: list<array{titulo: string, contexto: string, url: string, icono: string}>, mas: bool}>
     */
    public function buscar(User $u, string $texto, ?string $soloTipo = null): array
    {
        $texto = trim($texto);
        if (mb_strlen($texto) < 2) {
            return [];
        }
        $limite = $soloTipo === null ? self::POR_GRUPO : 40;
        $grupos = [];

        if ($soloTipo === null || in_array($soloTipo, ['pantallas', 'acciones'], true)) {
            foreach (['pantallas' => ['Pantallas', 'heroicon-o-window', $this->pantallasDe($u)], 'acciones' => ['Acciones', 'heroicon-o-bolt', $this->accionesDe($u)]] as $clave => [$nombre, $icono, $lista]) {
                if ($soloTipo !== null && $soloTipo !== $clave) {
                    continue;
                }
                $items = self::filtrarEnMemoria($lista, $texto);
                if ($items !== []) {
                    $grupos[] = ['clave' => $clave, 'nombre' => $nombre, 'icono' => $icono, 'items' => array_slice($items, 0, $limite), 'mas' => count($items) > $limite];
                }
            }
        }

        $tipos = $this->tipos;
        uasort($tipos, fn (TipoBuscable $a, TipoBuscable $b): int => $a->orden <=> $b->orden);
        foreach ($tipos as $t) {
            if (($soloTipo !== null && $soloTipo !== $t->clave) || ! rescue(fn (): bool => ($t->puede)($u), false, false)) {
                continue;
            }
            $items = rescue(fn (): array => ($t->buscar)($texto, $limite + 1), [], true);
            if ($items === []) {
                continue;
            }
            $grupos[] = ['clave' => $t->clave, 'nombre' => $t->nombre, 'icono' => $t->icono, 'mas' => count($items) > $limite,
                'items' => array_map(fn (array $i): array => ['titulo' => (string) $i['titulo'], 'contexto' => (string) $i['contexto'], 'url' => (string) $i['url'], 'icono' => $t->icono], array_slice($items, 0, $limite))];
        }

        return $grupos;
    }

    /**
     * Las pantallas de la persona: las cajas de su inicio, las de sus procesos y los otros nombres registrados.
     *
     * @return list<array{titulo: string, contexto: string, url: string, icono: string, palabras: list<string>}>
     */
    private function pantallasDe(User $u): array
    {
        $nav = app(NavegacionService::class);
        $lista = [];
        foreach ($nav->permitidos($u) as $caja) {
            $lista[$caja->url] = ['titulo' => $caja->nombre, 'contexto' => (string) ($caja->descripcion ?? 'Pantalla'), 'url' => $caja->url, 'icono' => $caja->icono, 'palabras' => []];
        }
        foreach ($nav->procesos($u) as $p) {
            foreach ($p['internas'] as $caja) {
                $lista[$caja->url] = ['titulo' => $caja->nombre, 'contexto' => $p['caja']->nombre, 'url' => $caja->url, 'icono' => $caja->icono, 'palabras' => []];
            }
        }
        foreach ($this->pantallas as $p) {
            if (rescue(fn (): bool => ($p['puede'])($u), false, false)) {
                $lista[$p['url'].'#'.$p['nombre']] = ['titulo' => $p['nombre'], 'contexto' => $p['contexto'] ?: 'Pantalla', 'url' => $p['url'], 'icono' => $p['icono'], 'palabras' => $p['palabras']];
            }
        }

        return array_values($lista);
    }

    /** @return list<array{titulo: string, contexto: string, url: string, icono: string, palabras: list<string>}> */
    private function accionesDe(User $u): array
    {
        return array_values(array_map(fn (array $a): array => ['titulo' => $a['nombre'], 'contexto' => $a['contexto'] ?: 'Acción', 'url' => $a['url'], 'icono' => $a['icono'], 'palabras' => $a['palabras']],
            array_filter($this->acciones, fn (array $a): bool => rescue(fn (): bool => ($a['puede'])($u), false, false))));
    }

    /**
     * Busca en una lista corta (pantallas, acciones): cada palabra en el nombre o sus otros nombres, sin tildes, o una
     * parecida (un error chico de tipeo).
     *
     * @param  list<array{titulo: string, contexto: string, url: string, icono: string, palabras: list<string>}>  $lista
     * @return list<array{titulo: string, contexto: string, url: string, icono: string}>
     */
    private static function filtrarEnMemoria(array $lista, string $texto): array
    {
        $plano = fn (string $s): string => mb_strtolower(Str::ascii($s));
        $buscadas = array_values(array_filter(preg_split('/\s+/u', $plano($texto)) ?: []));
        $puntos = [];
        foreach ($lista as $n => $i) {
            $palabras = preg_split('/[^a-z0-9]+/', $plano($i['titulo'].' '.implode(' ', $i['palabras']).' '.$i['contexto'])) ?: [];
            $total = 0;
            foreach ($buscadas as $b) {
                $mejor = 0;
                foreach ($palabras as $w) {
                    if ($w === '') {
                        continue;
                    }
                    if (str_starts_with($w, $b)) {
                        $mejor = max($mejor, 3);
                    } elseif (str_contains($w, $b)) {
                        $mejor = max($mejor, 2);
                    } elseif (mb_strlen($b) >= 5 && min(levenshtein($b, $w), levenshtein($b, mb_substr($w, 0, mb_strlen($b)))) <= 1) {
                        $mejor = max($mejor, 1);
                    }
                }
                if ($mejor === 0) {
                    continue 2;
                }
                $total += $mejor;
            }
            $puntos[$n] = $total;
        }
        arsort($puntos);

        return array_values(array_map(fn (int $n): array => array_diff_key($lista[$n], ['palabras' => 0]), array_keys($puntos)));
    }

    /**
     * Lo reciente de la persona: lo último que buscó y lo último que abrió desde el buscador.
     *
     * @return array{busquedas: list<string>, abiertos: list<array{titulo: string, contexto: string, url: string, icono: string}>}
     */
    public function recientes(User $u): array
    {
        return ['busquedas' => (array) Cache::get('buscador.busquedas.'.$u->id, []), 'abiertos' => (array) Cache::get('buscador.abiertos.'.$u->id, [])];
    }

    /** @param  array{titulo: string, contexto: string, url: string, icono: string}  $item */
    public function recordar(User $u, string $texto, array $item): void
    {
        $texto = trim($texto);
        if ($texto !== '') {
            $b = array_values(array_unique([$texto, ...(array) Cache::get('buscador.busquedas.'.$u->id, [])]));
            Cache::forever('buscador.busquedas.'.$u->id, array_slice($b, 0, 6));
        }
        $a = array_values(array_filter((array) Cache::get('buscador.abiertos.'.$u->id, []), fn (array $x): bool => $x['url'] !== $item['url']));
        Cache::forever('buscador.abiertos.'.$u->id, array_slice([$item, ...$a], 0, 6));
    }
}
