<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Services;

use App\Modules\Erp\Personal\Models\Colaborador;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (ficha t7-personas, flujo 9): las personas de la necesidad a la salida. La demanda se prevé con 90 días; se
 * selecciona y se contrata; la habilitación de campo son documentos con vencimiento (el SCTR y el examen médico
 * definen hasta cuándo se puede tarear); la planilla del mes sale de los contratos y del tareo (ejemplo simplificado:
 * ONP 13 % o AFP 11.84 %, EsSalud 9 %); las certificaciones vencen con alerta; la salida arma su lista de pendientes.
 */
final readonly class PersonasService
{
    public const string PERMISO_AUTORIZAR = 'erp.personal.autorizar';

    public const string PERMISO_PLANILLA = 'erp.personal.planilla';

    /** Lo que solo ve quien tiene el permiso de planilla (MV-119): remuneración, régimen y todo dato de pago. */
    public const array DATOS_DE_PAGO = ['remuneracion', 'regimen', 'liquidacion'];

    public const array APORTE = ['onp' => '0.13', 'afp' => '0.1184'];

    public const string ESSALUD = '0.09';

    /** Horas de un mes de trabajo, para el costo real por hora. */
    public const int HORAS_MES = 192;

    /** MV-119: si la persona que mira puede ver sueldos, régimen y pagos. */
    public static function puedeVerPagos(): bool
    {
        return auth()->user()?->can(self::PERMISO_PLANILLA) ?? false;
    }

    /**
     * MV-119: quita los datos de pago de una fila si quien mira no tiene el permiso de planilla.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    public static function sinDatosDePago(array $fila): array
    {
        if (self::puedeVerPagos()) {
            return $fila;
        }
        foreach (self::DATOS_DE_PAGO as $campo) {
            if (array_key_exists($campo, $fila)) {
                $fila[$campo] = null;
            }
        }

        return $fila;
    }

    /** Observación 11.4.4 (MV-116): los documentos que habilitan a cualquiera para ir a obra. */
    public const array HABILITACION = ['sctr' => 'SCTR', 'emo' => 'Examen médico ocupacional', 'induccion' => 'Inducción de seguridad'];

    /** Los motivos para descartar a un candidato. */
    public const array MOTIVOS_DESCARTE = ['experiencia' => 'Le falta experiencia', 'certificacion' => 'No tiene la certificación pedida', 'pretension' => 'Pretensión salarial alta',
        'no_se_presento' => 'No se presentó a la entrevista', 'desistio' => 'Desistió', 'otro' => 'Otro candidato encajó mejor'];

    /** Dónde se guardan los CV de personas y candidatos. */
    public const string DISCO_CV = 'adjuntos';

    public function documento(int $colaboradorId, string $tipo, string $nombre, ?string $emisor, ?string $vence): void
    {
        DB::table('colaborador_documentos')->insert(['colaborador_id' => $colaboradorId, 'tipo' => $tipo, 'nombre' => $nombre, 'emisor' => $emisor, 'vence' => $vence, 'created_at' => now(), 'updated_at' => now()]);
        $this->recalcularHabilitacion($colaboradorId);
    }

    /**
     * Lo que pide la habilitación de una persona (SCTR, examen médico, inducción y las certificaciones de su categoría),
     * cada uno con el documento que lo cumple: el de vencimiento más lejano con ese tipo (o ese nombre, si es certificación).
     *
     * @return list<array{requisito: string, tipo: string, vence: ?string, tiene: bool, vigente: bool}>
     */
    public function requisitos(int $colaboradorId, ?CarbonImmutable $al = null): array
    {
        $al ??= CarbonImmutable::parse(Calendario::hoy());
        $c = DB::table('colaboradores')->find($colaboradorId);
        $docs = DB::table('colaborador_documentos')->where('colaborador_id', $colaboradorId)->get();
        $pedidas = json_decode((string) DB::table('categorias_personal')->where('id', $c?->categoria_id)->value('certificaciones'), true) ?: [];
        $fila = function (string $requisito, string $tipo, $cumplen) use ($al): array {
            $d = $cumplen->sortByDesc(fn (object $d): string => $d->vence ?? '9999-12-31')->first();

            return ['requisito' => $requisito, 'tipo' => $tipo, 'vence' => $d?->vence, 'tiene' => $d !== null, 'vigente' => $d !== null && ($d->vence === null || $d->vence >= $al->toDateString())];
        };
        $filas = [];

        foreach (self::HABILITACION as $tipo => $nombre) {
            $filas[] = $fila($nombre, $tipo, $docs->where('tipo', $tipo));
        }

        foreach ($pedidas as $cert) {
            $filas[] = $fila($cert, 'certificacion', $docs->where('tipo', 'certificacion')->filter(fn (object $d): bool => mb_strtolower(trim($d->nombre)) === mb_strtolower(trim($cert))));
        }

        return $filas;
    }

    /** @return list<string> lo que le falta o ya venció («Inducción de seguridad», «Trabajos en altura (venció el 05/12)») */
    public function faltantes(int $colaboradorId, ?CarbonImmutable $al = null): array
    {
        return array_values(array_map(fn (array $r): string => $r['tiene'] ? $r['requisito'].' (venció el '.CarbonImmutable::parse($r['vence'])->format('d/m').')' : $r['requisito'],
            array_filter($this->requisitos($colaboradorId, $al), fn (array $r): bool => ! $r['vigente'])));
    }

    /**
     * La habilitación de campo vale hasta el primer vencimiento entre su SCTR, su examen médico y las certificaciones de
     * su categoría; si le falta alguno (también la inducción), está incompleta y queda sin fecha: no se le puede tarear.
     */
    public function recalcularHabilitacion(int $colaboradorId): void
    {
        $req = $this->requisitos($colaboradorId);
        $completa = collect($req)->every(fn (array $r): bool => $r['tiene']);
        $vencen = array_filter(array_column($req, 'vence'));
        Colaborador::query()->whereKey($colaboradorId)->update(['habilitado_hasta' => $completa ? ($vencen === [] ? '2099-12-31' : min($vencen)) : null]);
    }

    /** @return list<array{id: int, nombres: string, faltan: list<string>}> las personas activas con su habilitación incompleta o vencida */
    public function habilitacionesIncompletas(): array
    {
        return Colaborador::query()->where('es_activo', true)->orderBy('nombres')->get(['id', 'nombres'])
            ->map(fn (Colaborador $c): array => ['id' => (int) $c->id, 'nombres' => $c->nombres, 'faltan' => $this->faltantes((int) $c->id)])
            ->filter(fn (array $c): bool => $c['faltan'] !== [])->values()->all();
    }

    /** Las certificaciones que pide una categoría para habilitar a alguien. @param  list<string>  $certificaciones */
    public function certificacionesDeCategoria(int $categoriaId, array $certificaciones): void
    {
        $limpias = array_values(array_unique(array_filter(array_map('trim', $certificaciones))));
        DB::table('categorias_personal')->where('id', $categoriaId)->update(['certificaciones' => $limpias === [] ? null : json_encode($limpias, JSON_UNESCAPED_UNICODE)]);

        foreach (Colaborador::query()->where('categoria_id', $categoriaId)->pluck('id') as $id) {
            $this->recalcularHabilitacion((int) $id);
        }
    }

    /** Guarda el CV (archivo ya subido al disco de adjuntos) de una persona o de un candidato. */
    public function cv(string $tabla, int $id, ?string $ruta): void
    {
        abort_unless(in_array($tabla, ['colaboradores', 'candidatos'], true), 400);
        DB::table($tabla)->where('id', $id)->update(['cv_ruta' => $ruta, 'updated_at' => now()]);
    }

    public function vacante(int $categoriaId, ?int $proyectoId, int $cantidad, string $desde, ?string $perfil): int
    {
        if ($cantidad < 1) {
            throw new RuntimeException('El pedido de personal pide al menos una persona.');
        }

        return (int) DB::table('vacantes')->insertGetId(['categoria_id' => $categoriaId, 'proyecto_id' => $proyectoId, 'cantidad' => $cantidad, 'desde' => $desde, 'perfil' => $perfil, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** MV-117: la ficha de la vacante (doble clic en su tarjeta) corrige sus datos; no baja de los ya contratados. */
    public function editarVacante(int $vacanteId, int $categoriaId, ?int $proyectoId, int $cantidad, string $desde, ?string $perfil): void
    {
        $contratados = DB::table('candidatos')->where('vacante_id', $vacanteId)->where('estado', 'contratado')->count();

        if ($cantidad < max(1, $contratados)) {
            throw new RuntimeException("El pedido ya tiene {$contratados} contratados: la cantidad no puede ser menor.");
        }

        DB::table('vacantes')->where('id', $vacanteId)->update(['categoria_id' => $categoriaId, 'proyecto_id' => $proyectoId, 'cantidad' => $cantidad, 'desde' => $desde, 'perfil' => $perfil,
            'estado' => $contratados >= $cantidad ? 'cubierta' : 'abierta', 'cubierta_el' => $contratados >= $cantidad ? Calendario::hoy() : null, 'updated_at' => now()]);
    }

    public function candidato(int $vacanteId, string $nombres, string $dni, ?string $nota, ?string $cv = null): int
    {
        if (DB::table('vacantes')->where('id', $vacanteId)->value('estado') !== 'abierta') {
            throw new RuntimeException('Ese pedido de personal ya está cubierto.');
        }

        return (int) DB::table('candidatos')->insertGetId(['vacante_id' => $vacanteId, 'nombres' => $nombres, 'dni' => $dni, 'nota' => $nota, 'cv_ruta' => $cv, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Anota la entrevista: el candidato pasa a «entrevistado» con la fecha, quién lo entrevistó y su nota. */
    public function entrevistar(int $candidatoId, CarbonImmutable $fecha, string $entrevistador, ?string $nota): void
    {
        $c = DB::table('candidatos')->find($candidatoId) ?? throw new RuntimeException('Ese candidato no existe.');

        if (in_array($c->estado, ['contratado', 'descartado'], true)) {
            throw new RuntimeException("{$c->nombres} ya está {$c->estado}.");
        }

        DB::table('candidatos')->where('id', $candidatoId)->update(['estado' => 'entrevistado', 'entrevista' => $fecha->toDateString(), 'entrevistador' => trim($entrevistador),
            'nota' => filled($nota) ? trim($nota) : $c->nota, 'updated_at' => now()]);
    }

    public function descartar(int $candidatoId, string $motivo): void
    {
        if (! isset(self::MOTIVOS_DESCARTE[$motivo])) {
            throw new RuntimeException('Elige el motivo del descarte.');
        }

        $c = DB::table('candidatos')->find($candidatoId) ?? throw new RuntimeException('Ese candidato no existe.');

        if ($c->estado === 'contratado') {
            throw new RuntimeException("{$c->nombres} ya fue contratado.");
        }

        DB::table('candidatos')->where('id', $candidatoId)->update(['estado' => 'descartado', 'motivo_descarte' => $motivo, 'updated_at' => now()]);
    }

    /** Contrata al candidato: nace el colaborador con su contrato; la vacante se cubre (y se cierra) al completar su cantidad. */
    public function contratar(int $candidatoId, string $remuneracion, string $regimen, CarbonImmutable $ingreso, string $sexo = 'hombre'): int
    {
        return DB::transaction(function () use ($candidatoId, $remuneracion, $regimen, $ingreso, $sexo): int {
            $c = DB::table('candidatos')->lockForUpdate()->find($candidatoId);
            $v = DB::table('vacantes')->find($c->vacante_id);

            if (in_array($c->estado, ['contratado', 'descartado'], true)) {
                throw new RuntimeException("{$c->nombres} ya está {$c->estado}.");
            }

            $id = Colaborador::query()->create(['nombres' => $c->nombres, 'dni' => $c->dni, 'categoria_id' => $v->categoria_id, 'vinculo' => 'planilla', 'sexo' => $sexo, 'jornada' => TareoService::jornadaPropuesta('planilla'), 'remuneracion' => $remuneracion,
                'regimen' => $regimen, 'ingreso' => $ingreso->toDateString(), 'es_activo' => true])->id;
            DB::table('colaborador_remuneraciones')->insert(['colaborador_id' => $id, 'desde' => $ingreso->toDateString(), 'remuneracion' => $remuneracion, 'regimen' => $regimen,
                'motivo' => 'Ingreso', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('candidatos')->where('id', $candidatoId)->update(['estado' => 'contratado', 'updated_at' => now()]);

            if (DB::table('candidatos')->where('vacante_id', $v->id)->where('estado', 'contratado')->count() >= $v->cantidad) {
                DB::table('vacantes')->where('id', $v->id)->update(['estado' => 'cubierta', 'cubierta_el' => Calendario::hoy(), 'updated_at' => now()]);
            }

            if ($v->proyecto_id !== null) {
                app(PersonalService::class)->asignar($id, $v->proyecto_id, 100, $ingreso, null);
            }

            // MV-116: la ficha nace pidiendo su habilitación (SCTR, examen, inducción y lo que pida su categoría): hasta
            // tenerla completa no se le puede tarear, y RRHH lo ve en Mien.
            $this->recalcularHabilitacion($id);

            return $id;
        });
    }

    /** Calcula la planilla del periodo con los contratos vigentes y las horas tareadas del mes. */
    public function calcularPlanilla(string $periodo): int
    {
        return DB::transaction(function () use ($periodo): int {
            $p = DB::table('planillas')->where('periodo', $periodo)->first();

            if ($p?->estado === 'cerrada') {
                throw new RuntimeException('La planilla de ese mes ya está cerrada.');
            }

            $id = $p?->id ?? (int) DB::table('planillas')->insertGetId(['periodo' => $periodo, 'estado' => 'borrador', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('planilla_lineas')->where('planilla_id', $id)->delete();
            [$y, $m] = array_map('intval', explode('-', $periodo));
            $fin = CarbonImmutable::create($y, $m, 1)->endOfMonth()->toDateString();

            foreach (Colaborador::query()->whereNotNull('remuneracion')->where(fn ($q) => $q->whereNull('salida')->orWhere('salida', '>=', "{$periodo}-01"))->where(fn ($q) => $q->whereNull('ingreso')->orWhere('ingreso', '<=', $fin))->get() as $c) {
                // MV-124: el sueldo y el régimen que regían al cierre del mes, de su historia.
                $vigente = $this->remuneracionAl((int) $c->id, $fin);
                $rem = $vigente['remuneracion'];
                $regimen = $vigente['regimen'];
                $aporte = bcadd(bcmul($rem, self::APORTE[$regimen] ?? self::APORTE['onp'], 4), '0.005', 2);
                $essalud = bcadd(bcmul($rem, self::ESSALUD, 4), '0.005', 2);
                $horas = DB::table('tareo_lineas as l')->join('tareos as t', 't.id', '=', 'l.tareo_id')->where('l.colaborador_id', $c->id)->whereYear('t.semana', $y)->whereMonth('t.semana', $m)
                    ->selectRaw('COALESCE(SUM(lu + ma + mi + ju + vi + sa), 0) AS h')->value('h');
                DB::table('planilla_lineas')->insert(['planilla_id' => $id, 'colaborador_id' => $c->id, 'regimen' => $regimen, 'remuneracion' => $rem, 'aporte' => $aporte,
                    'neto' => bcsub($rem, $aporte, 2), 'essalud' => $essalud, 'costo_empresa' => bcadd($rem, $essalud, 2), 'horas_tareadas' => $horas]);
            }

            return $id;
        });
    }

    /**
     * MV-124: el sueldo y el régimen que regían en una fecha (la última fila de su historia desde esa fecha o antes; si
     * no tiene historia, los de su ficha).
     *
     * @return array{remuneracion: string, regimen: string}
     */
    public function remuneracionAl(int $colaboradorId, string $fecha): array
    {
        $h = DB::table('colaborador_remuneraciones')->where('colaborador_id', $colaboradorId)->where('desde', '<=', $fecha)->orderByDesc('desde')->first();
        $c = $h ?? DB::table('colaboradores')->find($colaboradorId);

        return ['remuneracion' => (string) ($c->remuneracion ?? '0.00'), 'regimen' => (string) ($c->regimen ?? 'onp')];
    }

    /**
     * MV-124: un cambio de sueldo o de régimen desde una fecha, con su motivo. Queda en la historia; si ya rige (desde
     * hoy o antes) y es el último, pasa también a su ficha.
     */
    public function cambiarRemuneracion(int $colaboradorId, string $remuneracion, string $regimen, CarbonImmutable $desde, ?string $motivo): void
    {
        if (bccomp($remuneracion, '0', 2) <= 0) {
            throw new RuntimeException('El sueldo tiene que ser mayor que cero.');
        }
        if (! isset(self::APORTE[$regimen])) {
            throw new RuntimeException('Régimen desconocido.');
        }

        DB::transaction(function () use ($colaboradorId, $remuneracion, $regimen, $desde, $motivo): void {
            DB::table('colaborador_remuneraciones')->updateOrInsert(['colaborador_id' => $colaboradorId, 'desde' => $desde->toDateString()],
                ['remuneracion' => $remuneracion, 'regimen' => $regimen, 'motivo' => $motivo, 'created_at' => now(), 'updated_at' => now()]);
            $vigente = $this->remuneracionAl($colaboradorId, Calendario::hoy());
            DB::table('colaboradores')->where('id', $colaboradorId)->update(['remuneracion' => $vigente['remuneracion'], 'regimen' => $vigente['regimen'], 'updated_at' => now()]);
        });
    }

    /**
     * MV-124: la pestaña Pagos de la ficha laboral, solo con el permiso de planilla (sin él, nulo): sueldo y régimen
     * vigentes con su historia, sus boletas de las planillas cerradas (periodo, neto, horas) y vacaciones y CTS
     * acumuladas, ilustrativas mientras la planilla sea de ejemplo (proporcionales al tiempo).
     *
     * @return array{vigente: array{remuneracion: string, regimen: string, desde: ?string}, historia: list<array{desde: string, remuneracion: string, regimen: string, motivo: ?string}>, boletas: list<array{linea: int, periodo: string, neto: string, horas: string, cerrada: bool}>, vacaciones: array{meses: int, dias: string, monto: string, desde: string}, cts: array{meses: int, monto: string, desde: string}}|null
     */
    public function pagos(int $colaboradorId): ?array
    {
        if (! self::puedeVerPagos()) {
            return null;
        }
        $c = DB::table('colaboradores')->find($colaboradorId);
        if ($c === null || $c->remuneracion === null) {
            return null;
        }
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $historia = DB::table('colaborador_remuneraciones')->where('colaborador_id', $colaboradorId)->orderByDesc('desde')->get()
            ->map(fn (object $h): array => ['desde' => (string) $h->desde, 'remuneracion' => (string) $h->remuneracion, 'regimen' => (string) $h->regimen, 'motivo' => $h->motivo])->all();
        $vigente = $this->remuneracionAl($colaboradorId, $hoy->toDateString());
        $rem = $vigente['remuneracion'];
        $ingreso = CarbonImmutable::parse($c->ingreso ?? $hoy->toDateString());
        $hasta = $c->salida ? CarbonImmutable::parse($c->salida) : $hoy;

        // Vacaciones: 30 días por año, 2.5 por mes completo desde su último aniversario de ingreso; a sueldo ÷ 30 por día.
        $aniversario = $ingreso->setYear($hasta->year);
        $aniversario = $aniversario->greaterThan($hasta) ? $aniversario->subYear() : $aniversario;
        $aniversario = $aniversario->lessThan($ingreso) ? $ingreso : $aniversario;
        $mesesVac = (int) $aniversario->diffInMonths($hasta);
        $dias = bcmul((string) $mesesVac, '2.5', 1);
        // CTS: (sueldo + 1/6 de la gratificación) ÷ 12 por mes completo desde el último depósito (1 de mayo o de noviembre).
        $deposito = $hasta->month >= 11 ? $hasta->setDate($hasta->year, 11, 1) : ($hasta->month >= 5 ? $hasta->setDate($hasta->year, 5, 1) : $hasta->setDate($hasta->year - 1, 11, 1));
        $deposito = $deposito->lessThan($ingreso) ? $ingreso : $deposito;
        $mesesCts = (int) $deposito->diffInMonths($hasta);
        $base = bcadd($rem, bcdiv($rem, '6', 4), 4);

        return [
            'vigente' => [...$vigente, 'desde' => $historia[0]['desde'] ?? $c->ingreso],
            'historia' => $historia,
            'boletas' => DB::table('planilla_lineas as l')->join('planillas as p', 'p.id', '=', 'l.planilla_id')->where('l.colaborador_id', $colaboradorId)->orderByDesc('p.periodo')
                ->get(['l.id', 'p.periodo', 'p.estado', 'l.neto', 'l.horas_tareadas'])
                ->map(fn (object $b): array => ['linea' => (int) $b->id, 'periodo' => (string) $b->periodo, 'neto' => (string) $b->neto, 'horas' => (string) $b->horas_tareadas, 'cerrada' => $b->estado === 'cerrada'])->all(),
            'vacaciones' => ['meses' => $mesesVac, 'dias' => $dias, 'monto' => bcadd(bcmul(bcdiv($rem, '30', 6), $dias, 4), '0.005', 2), 'desde' => $aniversario->toDateString()],
            'cts' => ['meses' => $mesesCts, 'monto' => bcadd(bcmul(bcdiv($base, '12', 6), (string) $mesesCts, 4), '0.005', 2), 'desde' => $deposito->toDateString()],
        ];
    }

    /** MV-124: la boleta de un mes en PDF; solo con el permiso de planilla. */
    public function boletaPdf(int $lineaId): string
    {
        if (! self::puedeVerPagos()) {
            throw new RuntimeException('Sin permiso para ver boletas.');
        }
        $l = DB::table('planilla_lineas as l')->join('planillas as p', 'p.id', '=', 'l.planilla_id')->join('colaboradores as c', 'c.id', '=', 'l.colaborador_id')
            ->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')->where('l.id', $lineaId)
            ->first(['l.*', 'p.periodo', 'p.estado', 'c.nombres', 'c.dni', 'k.nombre as categoria']) ?? throw new RuntimeException('Esa boleta no existe.');

        return Pdf::loadView('personal::boleta-pdf', ['l' => $l, 'periodo' => $l->periodo, 'cerrada' => $l->estado === 'cerrada', 'hoy' => CarbonImmutable::parse(Calendario::hoy())->format('d/m/Y'),
            'empresa' => app(EmpresaService::class)->datos()?->razonSocial ?? 'Techquk'])->output();
    }

    public function cerrarPlanilla(int $planillaId): void
    {
        DB::table('planillas')->where('id', $planillaId)->where('estado', 'borrador')->update(['estado' => 'cerrada', 'cerrada_at' => now(), 'updated_at' => now()]);
    }

    /**
     * La diferencia entre el costo real de las horas (costo empresa ÷ 192) y su costo estándar, por proyecto.
     *
     * @return list<array{proyecto: string, horas: string, estandar: string, real: string, diferencia: string}>
     */
    public function diferenciaPorProyecto(int $planillaId): array
    {
        $p = DB::table('planillas')->find($planillaId);
        [$y, $m] = array_map('intval', explode('-', $p->periodo));
        $real = DB::table('planilla_lineas')->where('planilla_id', $planillaId)->pluck('costo_empresa', 'colaborador_id');
        $filas = [];

        foreach (DB::table('tareo_lineas as l')->join('tareos as t', 't.id', '=', 'l.tareo_id')->join('proyectos as y', 'y.id', '=', 't.proyecto_id')
            ->whereYear('t.semana', $y)->whereMonth('t.semana', $m)->get(['y.codigo', 'l.colaborador_id', 'l.costo_hora', DB::raw('(lu + ma + mi + ju + vi + sa) AS horas')]) as $l) {
            $horaReal = isset($real[$l->colaborador_id]) ? bcdiv((string) $real[$l->colaborador_id], (string) self::HORAS_MES, 4) : (string) $l->costo_hora;
            $f = &$filas[$l->codigo];
            $f ??= ['proyecto' => $l->codigo, 'horas' => '0', 'estandar' => '0', 'real' => '0'];
            $f['horas'] = bcadd($f['horas'], (string) $l->horas, 1);
            $f['estandar'] = bcadd($f['estandar'], bcmul((string) $l->horas, (string) $l->costo_hora, 4), 2);
            $f['real'] = bcadd($f['real'], bcmul((string) $l->horas, $horaReal, 4), 2);
            unset($f);
        }

        return array_values(array_map(fn (array $f): array => [...$f, 'diferencia' => bcsub($f['real'], $f['estandar'], 2)], $filas));
    }

    /**
     * Lo que hay que resolver cuando alguien se va (v4 paso 7).
     *
     * @return list<array{que: string, detalle: string, resuelto: bool}>
     */
    public function pendientesDeSalida(int $colaboradorId): array
    {
        $c = Colaborador::query()->findOrFail($colaboradorId);
        $hoy = Calendario::hoy();
        $asign = DB::table('asignaciones as a')->join('proyectos as p', 'p.id', '=', 'a.proyecto_id')->where('a.colaborador_id', $c->id)->where(fn ($q) => $q->whereNull('a.hasta')->orWhere('a.hasta', '>=', $hoy))->pluck('p.codigo');
        $uid = $c->user_id;
        $partidas = $uid === null ? 0 : DB::table('partidas_control')->where('responsable_user_id', $uid)->where('es_activa', true)->count();
        $reqs = $uid === null ? 0 : DB::table('requerimientos')->where('solicitante_user_id', $uid)->whereIn('estado', ['borrador', 'por_aprobar'])->count();
        $cuentas = $uid === null ? 0 : DB::table('cuentas')->where('ejecutivo_user_id', $uid)->count();
        $fondos = DB::table('fondos')->where('responsable', $c->nombres)->where('estado', 'abierto')->count();
        $activo = $uid !== null && (bool) DB::table('users')->where('id', $uid)->value('es_activo');

        return [
            ['que' => 'Liberar sus asignaciones', 'detalle' => $asign->isEmpty() ? 'sin asignaciones vigentes' : $asign->implode(', '), 'resuelto' => $asign->isEmpty()],
            ['que' => 'Revocar su acceso al sistema', 'detalle' => $uid === null ? 'no tiene usuario' : ($activo ? 'usuario activo' : 'usuario desactivado'), 'resuelto' => ! $activo],
            ['que' => 'Traspasar sus partidas como responsable', 'detalle' => "{$partidas} partidas", 'resuelto' => $partidas === 0],
            ['que' => 'Traspasar sus requerimientos abiertos', 'detalle' => "{$reqs} requerimientos", 'resuelto' => $reqs === 0],
            ['que' => 'Traspasar sus clientes en el CRM', 'detalle' => "{$cuentas} cuentas", 'resuelto' => $cuentas === 0],
            ['que' => 'Rendir sus fondos', 'detalle' => "{$fondos} fondos abiertos", 'resuelto' => $fondos === 0],
            ['que' => 'Documentar lo que sabía', 'detalle' => 'nota de traspaso en su salida', 'resuelto' => false],
        ];
    }

    /** Registra la salida: libera sus asignaciones, revoca su acceso y calcula su liquidación (simplificada). */
    public function salida(int $colaboradorId, CarbonImmutable $fecha, string $motivo): string
    {
        return DB::transaction(function () use ($colaboradorId, $fecha, $motivo): string {
            $c = Colaborador::query()->lockForUpdate()->findOrFail($colaboradorId);
            DB::table('asignaciones')->where('colaborador_id', $c->id)->where(fn ($q) => $q->whereNull('hasta')->orWhere('hasta', '>', $fecha->toDateString()))->update(['hasta' => $fecha->toDateString(), 'updated_at' => now()]);

            if ($c->user_id !== null) {
                DB::table('users')->where('id', $c->user_id)->update(['es_activo' => false]);
            }

            // Simplificado: CTS y vacaciones truncas, una remuneración por año cada una, proporcional a los meses del año.
            $meses = max(1, (int) $fecha->month);
            $liq = $c->remuneracion === null ? '0.00' : bcadd(bcmul(bcdiv(bcmul((string) $c->remuneracion, (string) $meses, 4), '12', 4), '2', 4), '0.005', 2);
            $c->update(['salida' => $fecha->toDateString(), 'motivo_salida' => $motivo, 'liquidacion' => $liq, 'es_activo' => false]);

            return $liq;
        });
    }
}
