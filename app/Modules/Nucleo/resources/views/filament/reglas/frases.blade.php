{{--
    Observación 16.2.6 (MV-145): las reglas del negocio en frases, con sus valores en azul. Chips por tema. Debajo de cada
    regla: quién la cambió, cuándo, el valor anterior y a cuántas cosas abiertas afecta hoy; «Cambiar» e «Historial».
--}}
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-rg { display: flex; flex-direction: column; gap: 10px; }
            .tq-rg-regla { background: var(--g-sup); border: 1px solid var(--g-borde); border-radius: 14px; padding: 16px 18px; display: flex; flex-direction: column; gap: 8px; box-shadow: var(--g-sombra); }
            .tq-rg-frase { margin: 0; font-size: 16px; line-height: 1.5; }
            .tq-rg-frase b { color: var(--g-azul); font-weight: 650; font-variant-numeric: tabular-nums; white-space: nowrap; }
            .tq-rg-meta { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 12.5px; color: var(--g-suave); }
            .tq-rg-meta .afecta { color: var(--g-texto); }
            .tq-rg-btn { border: 1px solid var(--g-borde); background: var(--g-sup); color: inherit; border-radius: 9px; padding: 5px 12px; font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; }
        </style>
        <div class="tq-g-chips" role="group" aria-label="Tema">
            <button type="button" class="tq-g-chip" wire:click="$set('tema', '')" aria-pressed="{{ $tema === '' ? 'true' : 'false' }}">Todas <em>· {{ $total }}</em></button>
            @foreach ($temas as $t)
                @if (($cuentas[$t] ?? 0) > 0)
                    <button type="button" class="tq-g-chip" wire:click="elegirTema(@js($t))" aria-pressed="{{ $tema === $t ? 'true' : 'false' }}">{{ $t }} <em>· {{ $cuentas[$t] }}</em></button>
                @endif
            @endforeach
        </div>
        @if ($tema === '' && $anuales !== [])
            <section class="tq-g-bloque">
                <div class="tq-g-bloque-cab"><h2>Lo que Gerencia fija cada año</h2></div>
                <div class="tq-rg">
                    @foreach ($anuales as $a)
                        <article class="tq-rg-regla" wire:key="a-{{ $a['clave'] }}">
                            <span class="tq-g-et">{{ $a['modulo'] }}</span>
                            <p class="tq-rg-frase"><b>{{ $a['nombre'] }}</b>: se fija una vez al año ({{ $a['cuando'] }}). Desde el 15 de noviembre el sistema lo pide en Mien para el año siguiente.</p>
                            <div class="tq-rg-meta">
                                <span>
                                    @foreach ($a['anios'] as $x)
                                        <a href="{{ $x['url'] }}" target="_blank" data-aparte style="color: {{ $x['fijada'] ? 'var(--g-verde)' : 'var(--g-coral)' }}">{{ $x['anio'] }}: {{ $x['fijada'] ? 'fijado' : 'falta' }}</a>@if (! $loop->last) · @endif
                                    @endforeach
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        <div class="tq-rg">
            @foreach ($reglas as $r)
                <article class="tq-rg-regla" wire:key="r-{{ $r['clave'] }}">
                    <span class="tq-g-et">{{ $r['tema'] }}</span>
                    <p class="tq-rg-frase">{!! $r['frase'] !!}</p>
                    <div class="tq-rg-meta">
                        <span>
                            @if ($r['ultimo'])Cambió {{ $r['ultimo']['quien'] }} el {{ $r['ultimo']['cuando'] }} · antes {{ $r['ultimo']['antes_fmt'] }}@if ($r['ultimo']['motivo']) · «{{ $r['ultimo']['motivo'] }}»@endif @else Sin cambios desde que se creó @endif
                            @if ($r['afecta'])<br><span class="afecta">{{ $r['afecta'] }}</span>@endif
                        </span>
                        <span style="display: inline-flex; gap: 6px">
                            @if ($r['cambios'] > 0)<button type="button" class="tq-rg-btn" wire:click="mountAction('historial', { clave: '{{ $r['clave'] }}' })">Historial · {{ $r['cambios'] }}</button>@endif
                            @if ($puede)<button type="button" class="tq-rg-btn" wire:click="mountAction('cambiar', { clave: '{{ $r['clave'] }}' })">Cambiar</button>@endif
                        </span>
                    </div>
                </article>
            @endforeach
        </div>
        <p class="tq-g-toca">Las reglas de aprobación detalladas y todos los parámetros siguen en las pestañas de al lado.</p>
    </div>
</x-filament-panels::page>
