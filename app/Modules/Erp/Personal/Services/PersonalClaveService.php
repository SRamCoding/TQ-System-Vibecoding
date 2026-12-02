<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Services;

use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 11.4.2 (t7-personas, MV-116): el personal clave para las licitaciones. Cada ficha laboral junta sus
 * certificaciones con vencimiento, su experiencia (los proyectos donde estuvo, de las asignaciones y del tareo, con
 * cliente, fechas, horas y rol) y su CV; de ahí sale la «Hoja de personal clave» en PDF. En el requisito «Certificados y
 * experiencia del personal clave» de una licitación se eligen las personas y se adjuntan sus hojas; si un certificado
 * vence antes de la presentación, se avisa.
 */
final readonly class PersonalClaveService
{
    /** El requisito del expediente que pide personal clave (se reconoce por su nombre). */
    public static function esRequisitoDePersonal(string $nombre): bool
    {
        return str_contains(mb_strtolower($nombre), 'personal clave');
    }

    /** @return list<array{nombre: string, emisor: ?string, vence: ?string}> */
    public function certificaciones(int $colaboradorId): array
    {
        return DB::table('colaborador_documentos')->where('colaborador_id', $colaboradorId)->where('tipo', 'certificacion')->orderBy('nombre')
            ->get(['nombre', 'emisor', 'vence'])->map(fn (object $d): array => (array) $d)->all();
    }

    /**
     * Los proyectos donde estuvo: de sus asignaciones y de su tareo, con el cliente, desde y hasta, las horas tareadas y el rol.
     *
     * @return list<array{codigo: string, proyecto: string, cliente: string, desde: ?string, hasta: ?string, horas: string, rol: string}>
     */
    public function experiencia(int $colaboradorId): array
    {
        $rol = (string) DB::table('colaboradores as c')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')->where('c.id', $colaboradorId)->value('k.nombre');
        $asignado = DB::table('asignaciones')->where('colaborador_id', $colaboradorId)->groupBy('proyecto_id')
            ->selectRaw('proyecto_id, MIN(desde) AS desde, CASE WHEN BOOL_OR(hasta IS NULL) THEN NULL ELSE MAX(hasta) END AS hasta')->get()->keyBy('proyecto_id');
        $tareado = DB::table('tareo_lineas as l')->join('tareos as t', 't.id', '=', 'l.tareo_id')->where('l.colaborador_id', $colaboradorId)->groupBy('t.proyecto_id')
            ->selectRaw('t.proyecto_id, MIN(t.semana) AS desde, MAX(t.semana) AS hasta, SUM(l.lu + l.ma + l.mi + l.ju + l.vi + l.sa + l.do) AS horas')->get()->keyBy('proyecto_id');
        $ids = $asignado->keys()->merge($tareado->keys())->unique()->all();

        if ($ids === []) {
            return [];
        }

        return DB::table('proyectos as p')->join('parties as y', 'y.id', '=', 'p.party_id')->whereIn('p.id', $ids)->orderByDesc('p.fecha_inicio')
            ->get(['p.id', 'p.codigo', 'p.nombre', 'y.razon_social'])->map(function (object $p) use ($asignado, $tareado, $rol): array {
                $a = $asignado[$p->id] ?? null;
                $t = $tareado[$p->id] ?? null;
                $desde = collect([$a?->desde, $t?->desde])->filter()->min();
                $hasta = $a !== null ? $a->hasta : ($t === null ? null : CarbonImmutable::parse($t->hasta)->addDays(6)->toDateString());

                return ['codigo' => $p->codigo, 'proyecto' => $p->nombre, 'cliente' => (string) $p->razon_social, 'desde' => $desde, 'hasta' => $hasta,
                    'horas' => TareoService::limpio((string) ($t->horas ?? '0')), 'rol' => $rol];
            })->all();
    }

    /** El PDF de la hoja de personal clave: datos, experiencia y certificados vigentes. */
    public function hoja(int $colaboradorId): string
    {
        $c = DB::table('colaboradores as c')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')->where('c.id', $colaboradorId)->first(['c.*', 'k.nombre as categoria'])
            ?? throw new RuntimeException('Esa persona no existe.');
        $hoy = Calendario::hoy();
        $certs = array_values(array_filter($this->certificaciones($colaboradorId), fn (array $d): bool => $d['vence'] === null || $d['vence'] >= $hoy));
        $empresa = app(EmpresaService::class)->datos()?->razonSocial ?? 'Techquk';

        return Pdf::loadView('personal::hoja-personal-clave', ['c' => $c, 'certs' => $certs, 'experiencia' => $this->experiencia($colaboradorId), 'hoy' => $hoy, 'empresa' => $empresa])->output();
    }

    /** Elige el personal clave de un requisito del expediente (reemplaza la elección anterior). @param  list<int>  $colaboradores */
    public function elegir(int $documentoId, array $colaboradores): void
    {
        DB::transaction(function () use ($documentoId, $colaboradores): void {
            DB::table('licitacion_personal_clave')->where('licitacion_documento_id', $documentoId)->delete();

            foreach (array_unique(array_map('intval', $colaboradores)) as $id) {
                DB::table('licitacion_personal_clave')->insert(['licitacion_documento_id' => $documentoId, 'colaborador_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    /**
     * El personal elegido para un requisito, con cada certificado que vence antes de la presentación (o ya venció).
     *
     * @return list<array{id: int, nombres: string, categoria: string, alertas: list<string>}>
     */
    public function elegidos(int $documentoId, ?string $presentacion): array
    {
        $tope = $presentacion ?? Calendario::hoy();

        return DB::table('licitacion_personal_clave as e')->join('colaboradores as c', 'c.id', '=', 'e.colaborador_id')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')
            ->where('e.licitacion_documento_id', $documentoId)->orderBy('c.nombres')->get(['c.id', 'c.nombres', 'k.nombre as categoria'])
            ->map(fn (object $c): array => ['id' => (int) $c->id, 'nombres' => $c->nombres, 'categoria' => $c->categoria,
                'alertas' => array_map(fn (array $d): string => "{$d['nombre']} vence el ".CarbonImmutable::parse($d['vence'])->format('d/m/Y').($presentacion ? ', antes de la presentación' : ''),
                    array_values(array_filter($this->certificaciones((int) $c->id), fn (array $d): bool => $d['vence'] !== null && $d['vence'] < $tope)))])->all();
    }

    /**
     * Las personas activas para elegir, con sus certificaciones y vencimientos en una línea.
     *
     * @return array<int, string>
     */
    public function opciones(): array
    {
        return DB::table('colaboradores as c')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')->where('c.es_activo', true)->orderBy('c.nombres')
            ->get(['c.id', 'c.nombres', 'k.nombre as categoria'])->mapWithKeys(fn (object $c): array => [(int) $c->id => "{$c->nombres} · {$c->categoria}"])->all();
    }
}
