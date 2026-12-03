<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Mien;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * El registro único de lo que espera a cada persona (MV-032, MV-052; observación 14.1, MV-126). Cada módulo declara
 * sus tipos de pendiente (TipoPendiente) y, si se puede resolver ahí mismo, su AccionMien; el registro los junta para
 * cada persona: Mien («Para hoy»), la estrella y su globo salen de aquí. Las fuentes de antes (`registrar`, que
 * devuelven grupos con texto, nota, url y tono) siguen entrando: cada grupo pasa a ser un tipo de pendiente.
 */
final class RegistroPendientesMien
{
    /** @var array<string, TipoPendiente> */
    private array $tipos = [];

    /** @var array<string, array{contar: Closure(User): array<string, mixed>, modulo: string, aQuien: string, icono: string}> */
    private array $fuentes = [];

    /** @var array<string, AccionMien> */
    private array $acciones = [];

    public function declarar(TipoPendiente $tipo): void
    {
        $this->tipos[$tipo->clave] = $tipo;
    }

    /**
     * Una fuente de antes: devuelve `grupos` => list<{titulo, items: list<{texto, nota?, url, tono?}>}>. El tono pasa a
     * urgencia: danger → urgente; warning o sin tono → esta semana; info o success → para saber.
     *
     * @param  Closure(User): array<string, mixed>  $contar
     */
    public function registrar(string $clave, Closure $contar, string $modulo = '', string $aQuien = '', string $icono = 'heroicon-o-bell'): void
    {
        $this->fuentes[$clave] = ['contar' => $contar, 'modulo' => $modulo, 'aQuien' => $aQuien, 'icono' => $icono];
    }

    public function registrarAccion(AccionMien $accion): void
    {
        $this->acciones[$accion->clave] = $accion;
    }

    public function accion(string $clave): ?AccionMien
    {
        return $this->acciones[$clave] ?? null;
    }

    /**
     * Todos los tipos declarados y las fuentes de antes (para «Qué alimenta Mien» y el pie de Mien).
     *
     * @return list<array{clave: string, modulo: string, nombre: string, aQuien: string, accion: string, desde: string, fuente: bool}>
     */
    public function catalogo(): array
    {
        $lista = array_map(fn (TipoPendiente $t): array => ['clave' => $t->clave, 'modulo' => $t->modulo, 'nombre' => $t->nombre, 'aQuien' => $t->aQuien, 'accion' => $t->accion, 'desde' => $t->desde, 'fuente' => false], array_values($this->tipos));

        foreach ($this->fuentes as $clave => $f) {
            $lista[] = ['clave' => $clave, 'modulo' => $f['modulo'] ?: ucfirst($clave), 'nombre' => 'Varios (fuente agrupada)', 'aQuien' => $f['aQuien'], 'accion' => 'Abrir', 'desde' => '', 'fuente' => true];
        }

        return $lista;
    }

    /**
     * MV-126: todo lo pendiente de la persona, de urgente a para saber y lo que más espera primero; sin repetir.
     *
     * @return list<array{id: string, tipo: string, modulo: string, icono: string, que: string, detalle: string, url: string, urgencia: string, accion: string, desde: ?string, mien: ?array{accion: string, args: array<string, mixed>}, grupo: string}>
     */
    public function pendientesDe(User $usuario): array
    {
        $items = [];

        foreach ($this->tipos as $tipo) {
            foreach (rescue(fn (): array => ($tipo->items)($usuario), [], true) as $i) {
                $items[(string) $i['id']] = ['id' => (string) $i['id'], 'tipo' => $tipo->clave, 'modulo' => $tipo->modulo, 'icono' => $tipo->icono, 'que' => (string) $i['que'],
                    'detalle' => (string) ($i['detalle'] ?? $tipo->modulo), 'url' => (string) ($i['url'] ?? '/mien'), 'urgencia' => self::urgencia($i['urgencia'] ?? 'semana'),
                    'accion' => (string) ($i['accion'] ?? $tipo->accion), 'desde' => $i['desde'] ?? null, 'mien' => $i['mien'] ?? null, 'grupo' => (string) ($i['grupo'] ?? $tipo->nombre)];
            }
        }

        foreach ($this->fuentes as $clave => $f) {
            $r = rescue(fn (): array => ($f['contar'])($usuario), [], true);
            foreach ($r['grupos'] ?? [] as $g) {
                foreach ($g['items'] ?? [] as $i) {
                    $id = $clave.':'.substr(md5((string) $g['titulo'].'|'.$i['texto'].'|'.($i['url'] ?? '')), 0, 12);
                    $items[$id] = ['id' => $id, 'tipo' => $clave, 'modulo' => $f['modulo'] ?: ucfirst($clave), 'icono' => $f['icono'], 'que' => (string) $i['texto'],
                        'detalle' => trim(($f['modulo'] ?: ucfirst($clave)).' · '.$g['titulo'].(filled($i['nota'] ?? null) ? ' · '.$i['nota'] : '')), 'url' => (string) ($i['url'] ?? '/mien'),
                        'urgencia' => match ($i['tono'] ?? null) {
                            'danger' => 'urgente', 'info', 'success' => 'saber', default => 'semana'
                        },
                        'accion' => ($i['tono'] ?? null) === 'danger' ? 'Resolver' : 'Revisar', 'desde' => null, 'mien' => null, 'grupo' => (string) $g['titulo']];
                }
            }
        }

        $orden = ['urgente' => 0, 'semana' => 1, 'saber' => 2];
        $items = array_values($items);
        usort($items, fn (array $a, array $b): int => [$orden[$a['urgencia']], $a['desde'] ?? '9999'] <=> [$orden[$b['urgencia']], $b['desde'] ?? '9999']);

        return $items;
    }

    /**
     * Lo de hoy de la persona, lo mismo para Mien, su globo y la columna anclada (MV-126, MV-135): los pendientes,
     * cuántos son urgentes y lo hecho hoy. Hecho hoy = lo que la persona tuvo hoy y ya no está (se resolvió en su
     * módulo, en Mien o lo resolvió otra persona; se recuerda por persona y día con su frase, para listarlo) más lo que
     * marcó a mano hoy en la columna (sigue pendiente para el sistema). Lo marcado a mano un día anterior que el sistema
     * todavía ve pendiente vuelve, con su nota («Lo marcaste, pero sigue pendiente en Finanzas»), y la marca se borra.
     * Anillo = hechos ÷ (hechos + pendientes sin marcar).
     *
     * @return array{pendientes: list<array<string, mixed>>, urgentes: int, resueltos: int, resueltosIds: list<string>, hechos: list<array<string, mixed>>, marcados: list<string>, siguen: list<string>}
     */
    public function hoy(User $usuario): array
    {
        $pendientes = $this->pendientesDe($usuario);
        $actuales = array_column($pendientes, 'id');
        $dia = Calendario::hoy();
        $clave = 'mien.vistos.'.$usuario->id.'.'.$dia;
        $vistos = array_values(array_unique([...(array) Cache::get($clave, []), ...$actuales]));
        Cache::put($clave, $vistos, now()->addDays(2));

        // La frase de cada pendiente visto hoy, para listar lo hecho cuando ya no está.
        $claveDatos = 'mien.datos.'.$usuario->id.'.'.$dia;
        $datos = (array) Cache::get($claveDatos, []);
        foreach ($pendientes as $pp) {
            $datos[$pp['id']] = ['id' => $pp['id'], 'que' => $pp['que'], 'icono' => $pp['icono'], 'modulo' => $pp['modulo'], 'url' => $pp['url'], 'urgencia' => $pp['urgencia']];
        }
        Cache::put($claveDatos, $datos, now()->addDays(2));
        $resueltosIds = array_values(array_diff($vistos, $actuales));

        // Lo marcado a mano: hoy cuenta como hecho; de otro día y aún pendiente, vuelve con su nota.
        $claveMarcas = 'mien.marcados.'.$usuario->id;
        $marcas = (array) Cache::get($claveMarcas, []);
        $marcados = [];
        $siguen = [];
        foreach ($marcas as $id => $fecha) {
            if (! in_array($id, $actuales, true)) {
                unset($marcas[$id]);
            } elseif ($fecha === $dia) {
                $marcados[] = (string) $id;
            } else {
                $siguen[] = (string) $id;
                unset($marcas[$id]);
            }
        }
        Cache::forever($claveMarcas, $marcas);
        if ($siguen !== []) {
            Cache::put('mien.siguen.'.$usuario->id.'.'.$dia, array_values(array_unique([...(array) Cache::get('mien.siguen.'.$usuario->id.'.'.$dia, []), ...$siguen])), now()->addDays(2));
        }

        return ['pendientes' => $pendientes, 'urgentes' => count(array_filter($pendientes, fn (array $p): bool => $p['urgencia'] === 'urgente')),
            'resueltos' => count($resueltosIds) + count($marcados), 'resueltosIds' => $resueltosIds,
            'hechos' => array_values(array_filter(array_map(fn (string $id): ?array => $datos[$id] ?? null, $resueltosIds))),
            'marcados' => $marcados, 'siguen' => (array) Cache::get('mien.siguen.'.$usuario->id.'.'.$dia, [])];
    }

    /** MV-135: marcar a mano en la columna (algo resuelto fuera del sistema) o desmarcarlo. */
    public function marcar(User $usuario, string $id, bool $hecho): void
    {
        $marcas = (array) Cache::get('mien.marcados.'.$usuario->id, []);
        if ($hecho) {
            $marcas[$id] = Calendario::hoy();
        } else {
            unset($marcas[$id]);
        }
        Cache::forever('mien.marcados.'.$usuario->id, $marcas);
    }

    private static function urgencia(string $u): string
    {
        return isset(TipoPendiente::URGENCIAS[$u]) ? $u : 'semana';
    }

    /**
     * MV-052: todo lo pendiente de la persona, agrupado, sin omitir ninguno (el globo de la estrella).
     *
     * @return list<array{titulo: string, items: list<array{texto: string, nota: ?string, url: string, tono: ?string}>}>
     */
    public function detalle(User $usuario): array
    {
        $grupos = [];
        foreach ($this->pendientesDe($usuario) as $p) {
            $grupos[$p['grupo']]['titulo'] = $p['grupo'];
            $grupos[$p['grupo']]['items'][] = ['texto' => $p['que'], 'nota' => $p['detalle'], 'url' => $p['url'], 'tono' => ['urgente' => 'danger', 'semana' => 'warning', 'saber' => null][$p['urgencia']]];
        }

        return array_values($grupos);
    }

    /** @return array{total: int, resumen: string} */
    public function de(User $usuario): array
    {
        $pendientes = $this->pendientesDe($usuario);
        $total = count($pendientes);
        $urgentes = count(array_filter($pendientes, fn (array $p): bool => $p['urgencia'] === 'urgente'));

        return ['total' => $total, 'resumen' => $total === 0 ? 'Todo al día' : ($total === 1 ? '1 pendiente' : "{$total} pendientes").($urgentes > 0 ? " · {$urgentes} ".($urgentes === 1 ? 'urgente' : 'urgentes') : '')];
    }
}
