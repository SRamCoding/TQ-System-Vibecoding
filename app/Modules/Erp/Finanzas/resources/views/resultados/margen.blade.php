{{--
    MV-141: el margen de un proyecto en dos tiempos. En marcha: «hoy → al terminar»; terminado: un solo número.
    Observación 20.3 (MV-176): con la pieza de las cifras que pueden dar negativo (`gerencia.margen-tendencia`): hoy con
    su color, la flecha de tendencia dibujada y el proyectado chico y gris. Recibe `$m` (MargenDelProyecto::de()), la
    meta de margen `$meta` (o null) y opcional `$grande`.
--}}
<span title="{{ $m['estado'] === 'terminado' ? 'Margen real final, sobre lo facturado' : 'Hoy (sobre lo valorizado) → al terminar (proyectado)' }}">
    @include('nucleo::filament.gerencia.margen-tendencia', ['hoy' => $m['estado'] === 'en_marcha' ? $m['hoy'] : null, 'final' => $m['final'], 'meta' => $meta ?? null, 'tamano' => ($grande ?? false) ? 'grande' : 'chico'])
</span>
