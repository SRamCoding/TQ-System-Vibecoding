<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Observación 22.4 (MV-196): los subcontratos llevan la sigla SUBCONTR, igual que CONTR en la 21.1. Los que ya existen se
 * renumeran conservando su año y correlativo («SC-2026-0003» → «SUBCONTR-2026-0003»), el contador sigue donde iba y los
 * textos guardados que citan un subcontrato (conceptos de caja) se corrigen.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->cambiar('SC', 'SUBCONTR');
    }

    public function down(): void
    {
        $this->cambiar('SUBCONTR', 'SC');
    }

    private function cambiar(string $de, string $a): void
    {
        DB::table('subcontratos')->where('codigo', 'like', $de.'-%')
            ->update(['codigo' => DB::raw("'{$a}' || substr(codigo, ".(strlen($de) + 1).')')]);
        DB::table('series_documento')->where('documento_type', 'subcontrato')->where('serie', $de)->update(['serie' => $a]);
        DB::statement("UPDATE movimientos_caja SET concepto = regexp_replace(concepto, '(^|[^A-Za-z]){$de}-(\\d{4}-\\d{4})', '\\1{$a}-\\2', 'g') WHERE concepto ~ '(^|[^A-Za-z]){$de}-\\d{4}-'");
    }
};
