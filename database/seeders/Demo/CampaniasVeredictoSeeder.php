<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Campanias\Models\Campania;
use App\Modules\Crm\Campanias\Models\Lead;
use App\Modules\Crm\Campanias\Services\CampaniasService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Services\NumeracionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 23.2 (MV-201, ficha t1-campanias): las campañas que faltaban para que la tarjeta con «el veredicto arriba»
 * se vea en sus tres casos. La feria (9.1×, con contactos sin atender) y las campañas sin gasto ya estaban; se suman una
 * en curso que todavía no vuelve nada y se pasó del presupuesto (S/ 1,200.00 de S/ 1,000.00; 42 contactos, 5
 * oportunidades abiertas de S/ 12,000.00 en prospecto, 0 ganadas → + 0.6× esperado) y una planificada sin gasto que
 * empieza en enero. Sus contactos llegaron en noviembre (el mes en curso queda sin contactos: observación 23.3).
 * Idempotente por nombre; no toca lo que ya existe.
 */
final class CampaniasVeredictoSeeder extends Seeder
{
    public function run(): void
    {
        if (! Campania::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $usuario = User::query()->where('email', 'dev@techquk.test')->first() ?? User::query()->where('es_sistema', false)->firstOrFail();
            auth()->setUser($usuario);
            $this->negocios($usuario);
            $this->planificada();
        });
    }

    private function negocios(User $usuario): void
    {
        $nombre = 'Anuncios en Facebook · cámaras para negocios';

        if (Campania::query()->where('nombre', $nombre)->exists()) {
            return;
        }

        $canal = (int) DB::table('canales_lead')->where('codigo', 'facebook')->value('id');
        $origen = (int) DB::table('origenes_comerciales')->where('codigo', 'SITIO_WEB')->value('id');
        $c = Campania::query()->create(['nombre' => $nombre, 'tipo' => 'redes', 'canal_lead_id' => $canal ?: null, 'desde' => '2026-11-01', 'hasta' => '2026-12-31',
            'presupuesto' => '1000.00', 'objetivo' => 'Anuncios para tiendas, hoteles y almacenes: cámaras con monitoreo desde el celular.', 'es_activa' => true]);

        // Cinco oportunidades abiertas en prospecto (10 %), sin cotización: 12,000 × 12 % × 10 % = 144 cada una → 720 ÷ 1,200 = 0.6×.
        $prospecto = (int) DB::table('estados')->where('documento_type', 'oportunidad')->where('codigo', 'prospecto')->value('id');
        $moneda = (int) DB::table('oportunidades')->orderBy('id')->value('moneda_id');
        $linea = (int) DB::table('lineas_solucion')->where('nombre', 'Videovigilancia')->value('id');
        $abiertas = [
            [11, 'Cámaras para las tiendas de Supermercados La Canasta', 'Rosa Benites', '2026-11-06'],
            [12, 'Cámaras en la cochera de buses de Transportes Ruta Andina', 'Jorge Paredes', '2026-11-09'],
            [15, 'Cámaras en recepción y cocheras del Hotel Mirador del Valle', 'Lucía Flores', '2026-11-13'],
            [17, 'Cámaras para el almacén de Agroexportadora Valle Fértil', 'Martín Chávez', '2026-11-18'],
            [7, 'Cámaras en la planta de Agrícola Pampa Verde', 'Diana Salas', '2026-11-24'],
        ];

        foreach ($abiertas as [$cuenta, $op, $persona, $fecha]) {
            if (! DB::table('cuentas')->where('id', $cuenta)->exists()) {
                continue;
            }

            $f = CarbonImmutable::parse($fecha);
            $id = DB::table('oportunidades')->insertGetId(['numero' => app(NumeracionService::class)->siguiente('oportunidad', new FormatoNumeracion('OP'), $f), 'cuenta_id' => $cuenta,
                'nombre' => $op, 'descripcion' => 'Llegó por los anuncios en Facebook.', 'monto_estimado' => '12000.00', 'moneda_id' => $moneda, 'fecha_cierre_estimada' => $f->addMonths(3)->toDateString(),
                'estado_id' => $prospecto, 'en_etapa_desde' => $fecha, 'origen_comercial_id' => $origen, 'ejecutivo_user_id' => $usuario->id, 'linea_solucion_id' => $linea,
                'necesidad_confirmada' => false, 'presupuesto_confirmado' => false, 'version' => 1, 'created_by' => $usuario->id, 'created_at' => $f, 'updated_at' => $f]);
            $org = (string) DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('c.id', $cuenta)->value('p.razon_social');
            $l = Lead::query()->create(['campania_id' => $c->id, 'canal_lead_id' => $canal ?: null, 'origen_comercial_id' => $origen, 'nombre_contacto' => $persona, 'organizacion' => $org,
                'cuenta_id' => $cuenta, 'oportunidad_id' => $id, 'estado' => 'convertido', 'mensaje' => 'Quiero cotizar cámaras para mi negocio.']);
            DB::table('leads')->where('id', $l->id)->update(['created_at' => $f, 'updated_at' => $f]);
        }

        // Cuatro que ya conocíamos (clientes) y el resto, nuevos ya atendidos: 42 contactos, ninguno sin atender.
        $conocidos = [[5, 'Carla Ruiz'], [6, 'Óscar Vílchez'], [10, 'Pablo Ríos'], [14, 'Elena Castro']];
        $nombres = ['Hugo Zapata', 'Silvia Mendoza', 'Raúl Campos', 'Patricia León', 'Iván Torres', 'Gloria Medina', 'Andrés Rojas', 'Mónica Vega', 'César Ponce', 'Liliana Cruz'];
        $negocios = ['Bodega San José', 'Ferretería El Constructor', 'Minimarket Los Olivos', 'Restaurante La Huerta', 'Farmacia Santa Rosa', 'Grifo El Óvalo', 'Hostal Las Palmeras', 'Librería Central'];

        for ($i = 0; $i < 37; $i++) {
            $f = CarbonImmutable::parse('2026-11-02')->addDays($i % 28)->setTime(9 + $i % 8, 15);
            $conocido = $conocidos[$i] ?? null;
            $estado = $conocido !== null ? 'contactado' : ($i % 4 === 0 ? 'descartado' : 'contactado');
            $org = $conocido !== null ? (string) DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('c.id', $conocido[0])->value('p.razon_social') : $negocios[$i % 8];
            $l = Lead::query()->create(['campania_id' => $c->id, 'canal_lead_id' => $canal ?: null, 'origen_comercial_id' => $origen, 'nombre_contacto' => $conocido[1] ?? $nombres[$i % 10],
                'organizacion' => $org, 'cuenta_id' => $conocido !== null ? $conocido[0] : null, 'ya_registrado' => $conocido !== null, 'registrado_como' => $conocido !== null ? 'cliente' : null,
                'telefono' => '9'.str_pad((string) (61000000 + $i * 977), 8, '0', STR_PAD_LEFT), 'estado' => $estado,
                'motivo_descarte' => $estado === 'descartado' ? 'Solo pedía información' : null, 'atendido_at' => $f->addDay(), 'mensaje' => 'Vi el anuncio, ¿cuánto cuestan las cámaras?']);
            DB::table('leads')->where('id', $l->id)->update(['created_at' => $f, 'updated_at' => $f]);
        }

        // Lo gastado: S/ 1,200.00 en dos pagos (se pasó del presupuesto de S/ 1,000.00).
        $sede = (int) DB::table('party_sedes')->where('party_id', app(EmpresaService::class)->ficha()?->id ?? 0)->orderBy('id')->value('id') ?: null;
        $s = app(CampaniasService::class);
        $s->registrarGasto($c->id, $sede, CarbonImmutable::parse('2026-11-03'), '600.00', 'Anuncios en Facebook (1/2)', 'Meta Platforms Ireland Ltd.', 'Gasto de campaña comercial');
        $s->registrarGasto($c->id, $sede, CarbonImmutable::parse('2026-11-20'), '600.00', 'Anuncios en Facebook (2/2)', 'Meta Platforms Ireland Ltd.', 'Gasto de campaña comercial');
    }

    private function planificada(): void
    {
        if (Campania::query()->where('nombre', 'Boletín para municipios')->exists()) {
            return;
        }

        Campania::query()->create(['nombre' => 'Boletín para municipios', 'tipo' => 'correo', 'canal_lead_id' => DB::table('canales_lead')->where('codigo', 'correo')->value('id'),
            'desde' => '2027-01-12', 'hasta' => '2027-01-31', 'presupuesto' => '2000.00', 'es_activa' => true,
            'objetivo' => 'Boletín por correo a las municipalidades con los casos de videovigilancia del año.']);
    }
}
