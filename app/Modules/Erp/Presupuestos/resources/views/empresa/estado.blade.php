{{--
    Observación 21.7 (MV-184): el estado del presupuesto de la empresa, claro: un chip con su color y una línea en
    palabras con la fecha escrita. Sin «(base)».
--}}
<span style="display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap">
    @if ($estado !== null)
        <x-filament::badge :color="$estado === 'aprobado' ? 'success' : 'gray'">{{ $estado === 'aprobado' ? 'Aprobado' : 'Borrador' }}</x-filament::badge>
    @endif
    <span>{{ $linea }}</span>
</span>
