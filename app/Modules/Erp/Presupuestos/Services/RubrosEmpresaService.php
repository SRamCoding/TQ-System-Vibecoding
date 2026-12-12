<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

use App\Modules\Nucleo\Iconos\Icono;
use App\Modules\Nucleo\Iconos\SugerenciaDeIcono;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 21.9 (MV-186): el catálogo de rubros del presupuesto de la empresa (nombre único, descripción, ícono del
 * set del núcleo, orden y activo). Las líneas del presupuesto y los gastos directos lo eligen de aquí (llave foránea).
 * Viene amplio de entrada (`asegurarCatalogo()`, que corre en todo ambiente desde DatabaseSeeder); un rubro con líneas o
 * gastos no se borra, se desactiva. «Otros gastos de la empresa» es el de por defecto: lo que cae ahí está por clasificar.
 */
final readonly class RubrosEmpresaService
{
    public const string POR_DEFECTO = 'Otros gastos de la empresa';

    /** [grupo, nombre, ícono, descripción] */
    public const array CATALOGO = [
        ['Local y sedes', 'Alquiler de local', 'edificio', 'Alquiler de oficinas, almacenes y sedes.'],
        ['Local y sedes', 'Mantenimiento y reparación de local', 'herramienta', 'Pintura, gasfitería, electricidad y arreglos del local.'],
        ['Local y sedes', 'Limpieza y conserjería', 'escoba', 'Servicio de limpieza y conserjería del local.'],
        ['Local y sedes', 'Vigilancia y seguridad del local', 'escudo-candado', 'Vigilancia, alarmas y monitoreo del local.'],
        ['Local y sedes', 'Arbitrios e impuesto predial', 'documento-sello', 'Arbitrios municipales e impuesto predial.'],
        ['Servicios', 'Luz y agua', 'rayo', 'Recibos de luz y agua de las sedes.'],
        ['Servicios', 'Internet y telefonía', 'antena', 'Internet, telefonía fija y móvil.'],
        ['Servicios', 'Servicios en la nube y dominios', 'nube', 'Servidores, correo, almacenamiento y dominios.'],
        ['Servicios', 'Software y licencias', 'codigo', 'Licencias y suscripciones de software.'],
        ['Personal administrativo', 'Remuneraciones del personal administrativo', 'personas', 'Se alimenta de Remuneraciones: no se registra a mano.'],
        ['Personal administrativo', 'Capacitación', 'birrete', 'Cursos y diplomados del personal.'],
        ['Personal administrativo', 'Certificaciones de la empresa y del personal', 'medalla', 'ISO, certificaciones de marca y del personal.'],
        ['Personal administrativo', 'Seguridad y salud en el trabajo', 'casco', 'Exámenes médicos, EPP y SST de la oficina.'],
        ['Personal administrativo', 'Bienestar del personal', 'corazon', 'Celebraciones, aniversarios y bienestar.'],
        ['Movilidad', 'Movilidad y viáticos', 'maleta', 'Pasajes, hospedaje, taxis y viáticos fuera de proyecto.'],
        ['Movilidad', 'Combustible', 'surtidor', 'Combustible de los vehículos de la empresa.'],
        ['Movilidad', 'Mantenimiento de vehículos', 'auto-herramienta', 'Taller, llantas, SOAT y revisiones técnicas.'],
        ['Movilidad', 'Peajes y estacionamiento', 'senal', 'Peajes, cocheras y estacionamiento.'],
        ['Oficina', 'Útiles y suministros de oficina', 'lapiz', 'Papelería, útiles y suministros.'],
        ['Oficina', 'Útiles de limpieza', 'gota', 'Detergentes, desinfectantes y útiles de limpieza.'],
        ['Oficina', 'Equipos de cómputo menores y periféricos', 'laptop', 'Teclados, monitores, discos y periféricos.'],
        ['Oficina', 'Mobiliario', 'silla', 'Escritorios, sillas y estantes.'],
        ['Oficina', 'Impresiones y fotocopias', 'impresora', 'Impresiones, fotocopias, tóner y planos.'],
        ['Oficina', 'Mensajería y courier', 'paquete', 'Envíos, courier y encomiendas.'],
        ['Oficina', 'Mermas y ajustes de inventario', 'caja', 'Pérdidas que salen de los conteos del almacén.'],
        ['Gestión', 'Honorarios profesionales (contabilidad, legal, consultoría)', 'maletin', 'Contador, abogados y consultores externos.'],
        ['Gestión', 'Notaría, trámites y registros', 'sello', 'Notaría, SUNARP y trámites.'],
        ['Gestión', 'Tasas, licencias y registros oficiales (RNP, licencia de funcionamiento)', 'documento', 'RNP, licencia de funcionamiento y tasas.'],
        ['Gestión', 'Seguros generales', 'escudo', 'Seguros de la empresa (multirriesgo, vehículos, responsabilidad).'],
        ['Gestión', 'Gastos bancarios y comisiones', 'banco', 'Mantenimiento de cuentas, comisiones e ITF.'],
        ['Gestión', 'Gastos financieros', 'porcentaje', 'Intereses, cartas fianza y costos de financiamiento.'],
        ['Comercial', 'Publicidad y ferias', 'megafono', 'Ferias, stands, avisos y eventos.'],
        ['Comercial', 'Marketing digital', 'pantalla-flecha', 'Redes, anuncios en línea y página web.'],
        ['Comercial', 'Atenciones a clientes y representación', 'taza', 'Almuerzos, atenciones y representación.'],
        ['Comercial', 'Preparación de propuestas y licitaciones', 'carpeta', 'Copias, garantías y gastos de preparar propuestas.'],
        ['Por defecto', self::POR_DEFECTO, 'billetera', 'Cuando no se sabe cuál va: queda por clasificar.'],
    ];

    /** Siembra lo que falte del catálogo, sin tocar lo que la empresa ya cambió. Corre en todo ambiente. */
    public function asegurarCatalogo(): void
    {
        foreach (self::CATALOGO as $orden => [$grupo, $nombre, $icono, $descripcion]) {
            if (! DB::table('rubros_empresa')->where('nombre', $nombre)->exists()) {
                DB::table('rubros_empresa')->insert(['nombre' => $nombre, 'grupo' => $grupo, 'icono' => $icono, 'descripcion' => $descripcion, 'orden' => ($orden + 1) * 10,
                    'es_activo' => true, 'es_por_defecto' => $nombre === self::POR_DEFECTO, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    /** @return list<array{id: int, nombre: string, grupo: ?string, descripcion: ?string, icono: string, orden: int, activo: bool, defecto: bool, usos: int}> */
    public function lista(bool $soloActivos = false): array
    {
        $lineas = DB::table('presupuesto_empresa_lineas')->groupBy('rubro_id')->selectRaw('rubro_id, count(*) AS n')->pluck('n', 'rubro_id');
        $gastos = $this->conteoDeGastos();

        return DB::table('rubros_empresa')->when($soloActivos, fn ($q) => $q->where('es_activo', true))->orderBy('orden')->orderBy('nombre')->get()
            ->map(fn (object $r): array => ['id' => (int) $r->id, 'nombre' => (string) $r->nombre, 'grupo' => $r->grupo, 'descripcion' => $r->descripcion,
                'icono' => Icono::de($r->icono)->value, 'orden' => (int) $r->orden, 'activo' => (bool) $r->es_activo, 'defecto' => (bool) $r->es_por_defecto,
                'usos' => (int) ($lineas[$r->id] ?? 0) + (int) ($gastos[$r->id] ?? 0)])->all();
    }

    /** @return array<int, string> id => nombre, los activos más el que ya tiene el registro (si se desactivó) */
    public function opciones(?int $incluir = null): array
    {
        return DB::table('rubros_empresa')->where(fn ($q) => $q->where('es_activo', true)->when($incluir !== null, fn ($q) => $q->orWhere('id', $incluir)))
            ->orderBy('orden')->orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    /** El id de un rubro por su nombre (sin importar tildes ni mayúsculas); si no existe, el de por defecto. */
    public function idDe(string $nombre): int
    {
        $clave = Str::lower(Str::ascii(trim($nombre)));
        $id = DB::table('rubros_empresa')->get(['id', 'nombre'])->first(fn (object $r): bool => Str::lower(Str::ascii((string) $r->nombre)) === $clave)?->id;

        return (int) ($id ?? $this->porDefecto());
    }

    public function porDefecto(): int
    {
        $this->asegurarCatalogo();

        return (int) DB::table('rubros_empresa')->where('es_por_defecto', true)->value('id');
    }

    /**
     * El rubro que mejor calza con un texto (la descripción de una compra): el ícono que sugieren sus palabras y, entre los
     * rubros activos con ese ícono, el primero; si ninguno calza, el de por defecto (queda por clasificar).
     */
    public function sugerirPara(string $texto): int
    {
        $icono = app(SugerenciaDeIcono::class)->porPalabras($texto);
        $id = $icono === Icono::POR_DEFECTO ? null : DB::table('rubros_empresa')->where('icono', $icono->value)->where('es_activo', true)->orderBy('orden')->value('id');

        return (int) ($id ?? $this->porDefecto());
    }

    /** @return array{nombre: string, icono: string} */
    public function de(int $id): array
    {
        $r = DB::table('rubros_empresa')->find($id);

        return ['nombre' => (string) ($r->nombre ?? '—'), 'icono' => Icono::de($r->icono ?? null)->value];
    }

    public function guardar(?int $id, string $nombre, ?string $descripcion, ?string $icono): int
    {
        $nombre = trim(preg_replace('/\s+/', ' ', $nombre) ?? '');

        if ($nombre === '') {
            throw new RuntimeException('El rubro necesita un nombre.');
        }

        $clave = Str::lower(Str::ascii($nombre));
        $repetido = DB::table('rubros_empresa')->when($id !== null, fn ($q) => $q->where('id', '!=', $id))->get(['nombre'])
            ->contains(fn (object $r): bool => Str::lower(Str::ascii((string) $r->nombre)) === $clave);

        if ($repetido) {
            throw new RuntimeException("Ya hay un rubro «{$nombre}».");
        }

        $fila = ['nombre' => mb_substr($nombre, 0, 120), 'descripcion' => $descripcion === null || trim($descripcion) === '' ? null : mb_substr(trim($descripcion), 0, 200),
            'icono' => Icono::de($icono)->value, 'updated_at' => now()];

        if ($id !== null) {
            DB::table('rubros_empresa')->where('id', $id)->update($fila);

            return $id;
        }

        return (int) DB::table('rubros_empresa')->insertGetId($fila + ['grupo' => null, 'orden' => (int) DB::table('rubros_empresa')->max('orden') + 10, 'es_activo' => true,
            'es_por_defecto' => false, 'created_at' => now()]);
    }

    /** Sube (-1) o baja (+1) un rubro un lugar en la lista. */
    public function mover(int $id, int $sentido): void
    {
        $ids = DB::table('rubros_empresa')->orderBy('orden')->orderBy('nombre')->pluck('id')->all();
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($sentido < 0 ? -1 : 1);

        if ($j === false || ! isset($ids[$j])) {
            return;
        }

        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        DB::transaction(function () use ($ids): void {
            foreach ($ids as $n => $rid) {
                DB::table('rubros_empresa')->where('id', $rid)->update(['orden' => ($n + 1) * 10]);
            }
        });
    }

    public function activar(int $id, bool $activo): void
    {
        if (! $activo && DB::table('rubros_empresa')->where('id', $id)->value('es_por_defecto')) {
            throw new RuntimeException('«'.self::POR_DEFECTO.'» no se desactiva: es el que se usa cuando no se sabe cuál va.');
        }

        DB::table('rubros_empresa')->where('id', $id)->update(['es_activo' => $activo, 'updated_at' => now()]);
    }

    /** Solo se borra un rubro sin líneas ni gastos; si tiene, se desactiva. */
    public function borrar(int $id): void
    {
        $usos = collect($this->lista())->firstWhere('id', $id)['usos'] ?? 0;

        if ($usos > 0 || DB::table('rubros_empresa')->where('id', $id)->value('es_por_defecto')) {
            throw new RuntimeException('Ese rubro tiene líneas o gastos: no se borra, se desactiva.');
        }

        DB::table('rubros_empresa')->where('id', $id)->delete();
    }

    /** @return array<int, int> rubro => cantidad de gastos directos */
    private function conteoDeGastos(): array
    {
        $tabla = DB::getSchemaBuilder()->hasTable('gastos_empresa') ? 'gastos_empresa' : 'gastos_demo';

        return DB::getSchemaBuilder()->hasColumn($tabla, 'rubro_id')
            ? DB::table($tabla)->whereNotNull('rubro_id')->groupBy('rubro_id')->selectRaw('rubro_id, count(*) AS n')->pluck('n', 'rubro_id')->all()
            : [];
    }
}
