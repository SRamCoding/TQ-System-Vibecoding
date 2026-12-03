<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 15.9 (MV-136): la ciudad de las sedes de la empresa, para el cielo de «Tu día» en Mien. Las de Valle
 * Norte y La Pampa están en Chiclayo (sus coordenadas); la oficina de Lima, en Lima.
 */
final class CieloCasosSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('party_sedes')->whereNull('ciudad')->where('nombre', 'ilike', '%lima%')->update(['ciudad' => 'Lima']);
        DB::table('party_sedes')->whereNull('ciudad')->whereBetween('latitud', [-6.9, -6.6])->whereBetween('longitud', [-80.0, -79.7])->update(['ciudad' => 'Chiclayo']);
    }
}
