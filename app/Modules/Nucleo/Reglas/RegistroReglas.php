<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Reglas;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\ParametrosService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 16.2.6 (MV-145): las reglas del negocio en frases. Cada módulo declara las suyas (`declarar`); la
 * pantalla «Reglas del negocio» las muestra por tema, con sus valores resaltados, quién las cambió, el valor anterior y
 * a cuántas cosas abiertas afectan hoy. Cambiarlas cambia sus parámetros (con su permiso) y deja el historial.
 */
final class RegistroReglas
{
    public const array TEMAS = ['Aprobaciones', 'Márgenes', 'Caja', 'Alertas', 'Personal'];

    /** @var array<string, ReglaNegocio> */
    private array $reglas = [];

    public function declarar(ReglaNegocio $regla): void
    {
        $this->reglas[$regla->clave] = $regla;
    }

    /** @return array<string, ReglaNegocio> */
    public function todas(): array
    {
        $r = $this->reglas;
        uasort($r, fn (ReglaNegocio $a, ReglaNegocio $b): int => [array_search($a->tema, self::TEMAS, true), $a->orden] <=> [array_search($b->tema, self::TEMAS, true), $b->orden]);

        return $r;
    }

    public function regla(string $clave): ?ReglaNegocio
    {
        return $this->reglas[$clave] ?? null;
    }

    /** @return array<string, string> token => valor actual (texto del parámetro) */
    public function valores(ReglaNegocio $r): array
    {
        return array_map(fn (array $v): string => (string) DB::table('parametros')->whereRaw("grupo || '.' || clave = ?", [$v[0]])->value('valor'), $r->valores);
    }

    public static function formatear(string $valor, string $formato): string
    {
        return match ($formato) {
            'pct' => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.').' %',
            'soles' => 'S/ '.number_format((float) $valor, 0),
            'horas' => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.').' horas',
            default => rtrim(rtrim(number_format((float) $valor, 2), '0'), '.'),
        };
    }

    /**
     * La frase con sus valores, en trozos: texto o valor (para resaltar los valores).
     *
     * @param  array<string, string>|null  $valores
     * @return list<array{texto: string, valor: bool}>
     */
    public function trozos(ReglaNegocio $r, ?array $valores = null): array
    {
        $valores ??= $this->valores($r);
        $partes = preg_split('/(\{\w+\})/u', $r->frase, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

        return array_map(function (string $t) use ($r, $valores): array {
            if (preg_match('/^\{(\w+)\}$/u', $t, $m) && isset($r->valores[$m[1]])) {
                return ['texto' => self::formatear($valores[$m[1]] ?? '', $r->valores[$m[1]][1]), 'valor' => true];
            }

            return ['texto' => $t, 'valor' => false];
        }, $partes);
    }

    /**
     * Cambia los valores de una regla (cada uno, su parámetro, con su permiso) y deja el historial.
     *
     * @param  array<string, string>  $nuevos  token => valor
     */
    public function cambiar(User $u, string $clave, array $nuevos, string $motivo): void
    {
        $r = $this->regla($clave) ?? throw new RuntimeException('Esa regla ya no existe.');
        $p = app(ParametrosService::class);
        $antes = $this->valores($r);
        DB::transaction(function () use ($u, $r, $p, $antes, $nuevos, $motivo): void {
            foreach ($r->valores as $token => [$parametro]) {
                $valor = trim((string) ($nuevos[$token] ?? $antes[$token]));
                if ($valor === $antes[$token] || (is_numeric($valor) && is_numeric($antes[$token]) && bccomp($valor, $antes[$token], 4) === 0)) {
                    continue;
                }
                $sensible = $p->esSensible($parametro);
                if (! $u->can($sensible ? 'parametros.editar-sensibles' : 'parametros.editar')) {
                    throw new RuntimeException('No tienes permiso para cambiar esta regla.');
                }
                $version = (int) DB::table('parametros')->where(DB::raw("grupo || '.' || clave"), $parametro)->value('version');
                $sensible ? $p->cambiarDesdeTexto($parametro, $valor, $version, null, true) : $p->cambiarDesdeTexto($parametro, $valor, $version);
                DB::table('reglas_cambios')->insert(['regla' => $r->clave, 'parametro' => $parametro, 'antes' => $antes[$token], 'despues' => $valor, 'motivo' => trim($motivo), 'user_id' => $u->id, 'created_at' => now()]);
            }
        });
    }

    /** @return list<array{cuando: string, quien: string, parametro: string, antes: ?string, despues: string, motivo: ?string}> */
    public function historial(string $clave): array
    {
        return DB::table('reglas_cambios as c')->leftJoin('users as u', 'u.id', '=', 'c.user_id')->where('c.regla', $clave)->orderByDesc('c.created_at')->orderByDesc('c.id')
            ->get(['c.*', 'u.name as quien'])
            ->map(fn ($c): array => ['cuando' => CarbonImmutable::parse($c->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i'), 'quien' => (string) ($c->quien ?? 'Sistema'),
                'parametro' => (string) $c->parametro, 'antes' => $c->antes, 'despues' => (string) $c->despues, 'motivo' => $c->motivo])->all();
    }
}
