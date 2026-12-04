{{-- MV-140: de dónde sale cada cifra de arriba de «¿Cuánto se ganó?» (el formato de la nube de MV-137 se generaliza en el punto 16.4). --}}
@php
    $s = fn ($v) => ((float) $v < 0 ? '− ' : '').'S/ '.number_format(abs((float) $v), 2);
    $ct = app(\App\Modules\Erp\Contratos\Services\ContratosService::class);
    $c = match ($clave) {
        'vendido' => ['titulo' => 'Vendido del año', 'sub' => "Contratos firmados en {$anio}", 'formula' => 'El monto vigente (con adendas) sin IGV de cada contrato firmado en el año. Un contrato firmado el año pasado no suma, aunque siga en ejecución.',
            'cuenta' => 'Σ monto vigente sin IGV = <em>'.$s($a['vendido']).'</em>', 'cab' => ['Contrato', 'Firma', 'Sin IGV'],
            'filas' => $a['contratos']->map(fn ($k) => ['celdas' => [$k->codigo.' · '.\Illuminate\Support\Str::limit((string) $k->objeto, 34), \Carbon\CarbonImmutable::parse($k->fecha_firma)->format('d/m/Y'), $s(bcdiv((string) $ct->montoVigente($k), bcadd('1', bcdiv((string) $k->igv_pct, '100', 6), 6), 2))], 'url' => "/contratos/{$k->id}"])->all()],
        'costo' => ['titulo' => 'Costo real', 'sub' => "Proyectos del año {$anio} (en ejecución o que empezaron en el año)", 'formula' => 'Lo ejecutado de cada proyecto: órdenes recibidas, subcontratos valorizados, planilla y gastos.',
            'cuenta' => 'Σ costo real = <em>'.$s($a['costo']).'</em>', 'cab' => ['Proyecto', 'Costo real'],
            'filas' => collect($a['proyectos'])->sortByDesc(fn ($p) => (float) $p['costo'])->map(fn ($p) => ['celdas' => [$p['codigo'].' · '.\Illuminate\Support\Str::limit($p['nombre'], 34), $s($p['costo'])], 'url' => "/proyectos/{$p['id']}"])->values()->all()],
        default => ['titulo' => 'Margen hoy → al cierre', 'sub' => "Proyectos del año {$anio}", 'formula' => 'Hoy: lo ganado a la fecha (en marcha: valorizado − costo − penalidades; terminados: facturado − costo − penalidades) entre lo valorizado o facturado. Al cierre: lo que se proyecta al terminar cada uno (venta vigente − costo real − costo por gastar − penalidades proyectadas) entre la venta.',
            'cuenta' => 'Hoy <em>'.$s($a['hoy_margen']).'</em> ÷ <em>'.$s($a['hoy_base']).'</em> = <em>'.($a['hoy'] ?? '—').' %</em> → al cierre <em>'.$s($a['final_margen']).'</em> ÷ <em>'.$s($a['final_base']).'</em> = <em>'.($a['final'] ?? '—').' %</em>',
            'cab' => ['Proyecto', 'Hoy', 'Al terminar'], 'filas' => collect($a['proyectos'])->map(fn ($p) => ['celdas' => [$p['codigo'].' · '.\Illuminate\Support\Str::limit($p['nombre'], 30), ($p['margen']['hoy'] ?? '—').' %', ($p['margen']['final'] ?? '—').' %'], 'url' => "/proyectos/{$p['id']}", 'tono' => $p['margen']['tono'] === 'coral' ? 'coral' : ''])->all()],
    };
@endphp
@include('nucleo::filament.mien.de-donde-sale', ['c' => ['panel' => $c, 'titulo' => $c['titulo']], 'rol' => 'Techquk'])
