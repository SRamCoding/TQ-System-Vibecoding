<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Observación 21.1 (MV-178): los contratos llevan la sigla CONTR. Los que ya existen se renumeran conservando su año y
 * correlativo («CT-2026-0003» → «CONTR-2026-0003»), el contador sigue donde iba y los textos guardados que citan un
 * contrato (conceptos de caja) se corrigen.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->cambiar('CT', 'CONTR');
    }

    public function down(): void
    {
        $this->cambiar('CONTR', 'CT');
    }

    private function cambiar(string $de, string $a): void
    {
        DB::table('contratos')->where('codigo', 'like', $de.'-%')
            ->update(['codigo' => DB::raw("'{$a}' || substr(codigo, ".(strlen($de) + 1).')')]);
        DB::table('series_documento')->where('documento_type', 'contrato')->where('serie', $de)->update(['serie' => $a]);
        DB::statement("UPDATE movimientos_caja SET concepto = regexp_replace(concepto, '(^|[^A-Za-z]){$de}-(\\d{4}-\\d{4})', '\\1{$a}-\\2', 'g') WHERE concepto ~ '(^|[^A-Za-z]){$de}-\\d{4}-'");
    }
};
