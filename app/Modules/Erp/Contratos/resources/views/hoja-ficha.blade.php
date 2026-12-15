{{--
    Observación 22.2 (MV-194): la ficha completa del contrato en la ventana al centro, como una hoja grande que combina
    con la tarjeta: arriba la barra con el camino, los botones (los del panel de antes —Aplicar penalidad, Registrar
    adenda, Registrar garantía— y los de la ficha) y el cierre «×»; la hoja con su membrete (código grande en letra de
    documento, estado, firma y plazo, cintas a la derecha), lo de todos los días, plazo contra avance con los hitos, los
    datos del contrato, sus hitos, garantías, adendas y penalidades, y la línea de firma al pie.
    Recibe `$c` (contrato), `$t` (su tarjeta de `TableroContratos`), `$gestiona`, `$venta`, `$fin`, `$plazo`,
    `$oportunidad`, `$proyecto` y `$urlProyecto`.
--}}
@php
    $soles = fn ($m): string => 'S/ '.number_format((float) $m, 2);
    $id = $c->id;
    $e = $c->estado;
    $mas = $gestiona && in_array($e, ['borrador', 'vigente', 'culminado'], true);
    $hoy = \App\Modules\Nucleo\Tiempo\Calendario::hoy();
@endphp
<div class="tq-ct tq-ct-ficha" data-hoja-contrato="{{ $id }}">
    <style>
        .tq-ct-ficha .tq-ct-coral { color: var(--tq-ct-coral); font-weight: 600; }
        .tq-ct-ficha-cabeza { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; justify-content: space-between; }
        .tq-ct-ficha-objeto { font-size: 18px; font-weight: 600; line-height: 1.3; margin-top: 3px; }
        .tq-ct-ficha-monto { font-family: ui-monospace, monospace; font-size: 22px; font-weight: 600; margin-top: 2px; white-space: nowrap; }
        .tq-ct-ficha-cifras { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 900px) { .tq-ct-ficha-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .tq-ct-ficha-cifra { padding: 10px 12px; border-radius: 6px; border: 1px solid var(--tq-hoja-punteada); }
        .tq-ct-ficha-cifra dt { font-size: 11.5px; color: var(--tq-hoja-suave); }
        .tq-ct-ficha-cifra dd { font-weight: 600; margin-top: 2px; }
        .tq-ct-ficha-cifra .tq-ct-nota { font-size: 11.5px; font-weight: 400; color: var(--tq-hoja-suave); }
        .tq-ct-ficha h3 { font-family: var(--tq-hoja-serif); font-size: 15px; font-weight: 600; letter-spacing: .02em; display: flex; justify-content: space-between; align-items: center; gap: 8px;
            padding-bottom: 6px; margin-bottom: 8px; border-bottom: 1px dashed var(--tq-hoja-punteada); }
        .tq-ct-ficha h3 .fi-link { font-family: var(--font-family, Inter), ui-sans-serif, system-ui, sans-serif; letter-spacing: 0; }
        .tq-ct-ficha-datos { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px 20px; font-size: 13px; }
        @media (max-width: 900px) { .tq-ct-ficha-datos { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .tq-ct-ficha-datos dt { font-size: 11.5px; color: var(--tq-hoja-suave); }
        .tq-ct-ficha-tabla { width: 100%; font-size: 13px; border-collapse: collapse; }
        .tq-ct-ficha-tabla th { text-align: left; font-size: 11.5px; font-weight: 600; color: var(--tq-hoja-suave); padding: 4px 8px 6px 0; }
        .tq-ct-ficha-tabla td { padding: 6px 8px 6px 0; border-top: 1px solid var(--tq-hoja-borde); vertical-align: top; }
        .tq-ct-ficha-tabla .tq-num { text-align: right; font-family: ui-monospace, monospace; white-space: nowrap; }
        .tq-ct-ficha-vacio { font-size: 13px; color: var(--tq-hoja-suave); }
        .tq-ct-ficha-dos { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px 28px; }
        @media (max-width: 900px) { .tq-ct-ficha-dos { grid-template-columns: minmax(0, 1fr); } }
        .tq-ct-ficha .tq-ct-hito { background: var(--tq-hoja-papel); }
    </style>

    <div class="tq-hoja-barra">
        <div class="tq-hoja-camino">Contratos › <b>{{ $c->codigo }}</b></div>
        <div class="tq-hoja-botones">
            @if ($gestiona && $e === 'borrador')
                <x-filament::button size="sm" color="success" icon="heroicon-o-check-badge" wire:click="mountAction('activar', { contrato: {{ $id }} })">Completar y activar</x-filament::button>
            @endif
            @if ($gestiona && in_array($e, ['vigente', 'culminado'], true))
                <x-filament::button size="sm" color="danger" icon="heroicon-o-exclamation-triangle" wire:click="mountAction('penalidad', { contrato: {{ $id }} })">Aplicar penalidad</x-filament::button>
            @endif
            @if ($gestiona && $e === 'vigente')
                <x-filament::button size="sm" color="gray" icon="heroicon-o-document-plus" wire:click="mountAction('adenda', { contrato: {{ $id }} })">Registrar adenda</x-filament::button>
            @endif
            @if ($gestiona && in_array($e, ['borrador', 'vigente'], true))
                <x-filament::button size="sm" color="gray" icon="heroicon-o-shield-check" wire:click="mountAction('garantia', { contrato: {{ $id }} })">Registrar garantía</x-filament::button>
            @endif
            <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-top-right-on-square" tag="a" :href="$urlProyecto" wire:navigate>Abrir proyecto</x-filament::button>
            @if ($mas)
                <x-filament::dropdown placement="bottom-end" teleport>
                    <x-slot name="trigger">
                        <x-filament::button size="sm" color="gray" aria-label="Más acciones">⋯</x-filament::button>
                    </x-slot>
                    <x-filament::dropdown.list>
                        @if ($e === 'vigente')
                            <x-filament::dropdown.list.item icon="heroicon-o-flag" wire:click="mountAction('culminar', { contrato: {{ $id }} })">Culminar</x-filament::dropdown.list.item>
                        @endif
                        @if (in_array($e, ['vigente', 'culminado'], true))
                            <x-filament::dropdown.list.item icon="heroicon-o-calculator" wire:click="mountAction('liquidar', { contrato: {{ $id }} })">Liquidar</x-filament::dropdown.list.item>
                        @endif
                        @if (in_array($e, ['borrador', 'vigente'], true))
                            <x-filament::dropdown.list.item icon="heroicon-o-users" wire:click="mountAction('consorcio', { contrato: {{ $id }} })">Consorcio</x-filament::dropdown.list.item>
                        @endif
                    </x-filament::dropdown.list>
                </x-filament::dropdown>
            @endif
            <button type="button" class="tq-hoja-cerrar" x-on:click="close()" aria-label="Cerrar" title="Cerrar (Esc)">×</button>
        </div>
    </div>

    <div class="tq-hoja-sombra">
        <article class="tq-hoja" data-doblez="uno" data-tam="grande" aria-label="Contrato {{ $c->codigo }}">
            <span class="tq-hoja-pliegue" data-esquina="arriba-der" aria-hidden="true"></span>
            <header class="tq-hoja-membrete">
                <h2 class="tq-hoja-codigo">{{ $c->codigo }}</h2>
                <div class="tq-hoja-suave"><span class="tq-hoja-estado" data-color="{{ $t['estado_color'] }}" style="display: inline">{{ $t['estado_etiqueta'] }}</span> · {{ $t['firma'] }} · plazo hasta el {{ $fin->format('d/m/Y') }}</div>
                <div class="tq-hoja-suave">{{ $c->numero_entidad ?? 'Sin número de la entidad' }}</div>
                @if ($t['avisos'] !== [])
                    <span class="tq-hoja-sello">@include('nucleo::filament.cintas', ['avisos' => $t['avisos']])</span>
                @endif
            </header>

            <div class="tq-hoja-cuerpo">
                <div class="tq-ct-ficha-cabeza">
                    <div style="flex: 1 1 320px; min-width: 0">
                        <div class="tq-hoja-suave" style="font-size: 12.5px">{{ $c->cliente?->razon_social }}</div>
                        <div class="tq-ct-ficha-objeto">{{ $c->objeto }}</div>
                        <div class="tq-hoja-suave" style="font-size: 12.5px; margin-top: 3px">Proyecto {{ $proyecto }}@if ($oportunidad) · oportunidad {{ $oportunidad }}@endif @if ($t['linea']) · {{ $t['linea'] }}@endif</div>
                    </div>
                    <div style="text-align: right">
                        <div class="tq-hoja-suave" style="font-size: 12px">Monto vigente con IGV</div>
                        <div class="tq-ct-ficha-monto">{{ $soles($t['monto']) }}</div>
                        @if ($t['tiene_adendas'])
                            <div class="tq-hoja-suave" style="font-size: 11.5px">contractual {{ $soles($c->monto) }} · con adendas</div>
                        @endif
                    </div>
                </div>

                <dl class="tq-ct-ficha-cifras">
                    <div class="tq-ct-ficha-cifra">
                        <dt>Plazo</dt>
                        <dd @class(['tq-ct-coral' => $t['vencido']])>{{ $t['plazo_texto'] }}</dd>
                        <dd class="tq-ct-nota">{{ $plazo }} días · fin {{ $fin->format('d/m/Y') }}</dd>
                    </div>
                    <div class="tq-ct-ficha-cifra">
                        <dt>Penalidad diaria</dt>
                        <dd style="font-family: ui-monospace, monospace">{{ $soles($t['diaria']) }}</dd>
                        <dd class="tq-ct-nota">0.10 × monto ÷ ({{ $c->penalidad_factor }} × {{ $plazo }} días) · tope {{ $soles($t['tope']) }}</dd>
                    </div>
                    <div class="tq-ct-ficha-cifra">
                        <dt>Penalidad aplicada</dt>
                        <dd @class(['tq-ct-coral' => bccomp($t['aplicada'], '0', 2) > 0]) style="font-family: ui-monospace, monospace">{{ $soles($t['aplicada']) }}</dd>
                        @if (bccomp($t['riesgo'], '0', 2) > 0)
                            <dd class="tq-ct-nota tq-ct-coral">en riesgo {{ $soles($t['riesgo']) }}</dd>
                        @endif
                    </div>
                    <div class="tq-ct-ficha-cifra">
                        <dt>Carta fianza</dt>
                        <dd class="tq-ct-semaforo">
                            <span class="tq-ct-luz" data-tono="{{ $t['fianza']['tono'] }}" aria-hidden="true"></span>
                            <span @class(['tq-ct-coral' => $t['fianza']['tono'] === 'coral', 'tq-ct-ambar' => $t['fianza']['tono'] === 'ambar'])>{{ $t['fianza']['texto'] }}</span>
                        </dd>
                        @if ($t['fianza']['banco'])
                            <dd class="tq-ct-nota">{{ $t['fianza']['banco'] }} · {{ $soles($t['fianza']['monto']) }}</dd>
                        @endif
                    </div>
                </dl>

                @include('contratos::barras', ['t' => $t])

                <section>
                    <h3>El contrato</h3>
                    <dl class="tq-ct-ficha-datos">
                        <div><dt>Entidad o cliente</dt><dd>{{ $c->cliente?->razon_social }}</dd></div>
                        <div><dt>N.° de contrato de la entidad</dt><dd>{{ $c->numero_entidad ?? 'Por completar' }}</dd></div>
                        <div><dt>Origen</dt><dd>{{ $oportunidad ? 'Oportunidad '.$oportunidad : '—' }}</dd></div>
                        <div><dt>Monto contractual</dt><dd style="font-family: ui-monospace, monospace">{{ $soles($c->monto) }} inc. IGV</dd></div>
                        <div><dt>Con adendas</dt><dd style="font-family: ui-monospace, monospace">{{ $soles($t['monto']) }}</dd></div>
                        <div><dt>Vendido neto (sin IGV, menos penalidades)</dt><dd style="font-family: ui-monospace, monospace">{{ $soles($venta) }}</dd></div>
                        <div><dt>Firma</dt><dd>{{ $c->fecha_firma?->format('d/m/Y') ?? '—' }}</dd></div>
                        <div><dt>Inicio</dt><dd>{{ $c->fecha_inicio->format('d/m/Y') }}</dd></div>
                        <div><dt>Fin (con adendas)</dt><dd>{{ $fin->format('d/m/Y') }}</dd></div>
                        <div><dt>Forma de pago</dt><dd>{{ $c->forma_pago ?? '—' }}</dd></div>
                        <div><dt>Garantía técnica</dt><dd>{{ $c->garantia_meses === null ? '—' : $c->garantia_meses.' meses' }}</dd></div>
                        <div><dt>Consorcio</dt><dd>{{ $c->consorcio ? $c->consorcio.' · Techquk '.$c->participacion_pct.' % · '.($c->modo_consorcio === 'todo' ? 'todo el contrato' : 'solo su participación') : 'Sin consorcio' }}</dd></div>
                        <div><dt>Liquidación</dt><dd>{{ $c->saldo_liquidacion === null ? 'Sin liquidar' : 'saldo '.$soles($c->saldo_liquidacion).' · '.$c->liquidado_el }}</dd></div>
                        <div><dt>Proyecto</dt><dd><x-filament::link :href="$urlProyecto" wire:navigate>{{ $proyecto }}</x-filament::link></dd></div>
                    </dl>
                </section>

                <div class="tq-ct-ficha-dos">
                    <section>
                        <h3>Hitos
                            @if ($gestiona)
                                <x-filament::link tag="button" size="sm" icon="heroicon-o-plus" wire:click="mountAction('hito', { contrato: {{ $id }} })">Agregar hito</x-filament::link>
                            @endif
                        </h3>
                        @if ($c->hitos->isEmpty())
                            <p class="tq-ct-ficha-vacio">Sin hitos: se programan al activar el contrato.</p>
                        @else
                            <table class="tq-ct-ficha-tabla">
                                <thead><tr><th>Hito</th><th>Prevista</th><th>Cumplida</th><th></th></tr></thead>
                                <tbody>
                                    @foreach ($c->hitos->sortBy('orden') as $h)
                                        <tr>
                                            <td>{{ $h->nombre }}</td>
                                            <td @class(['tq-ct-coral' => $h->fecha_real === null && $h->fecha_prevista->toDateString() < $hoy])>{{ $h->fecha_prevista->format('d/m/Y') }}</td>
                                            <td class="{{ $h->fecha_real ? '' : 'tq-hoja-suave' }}">{{ $h->fecha_real?->format('d/m/Y') ?? 'pendiente' }}</td>
                                            <td style="text-align: right">
                                                @if ($gestiona)
                                                    <x-filament::link tag="button" size="sm" color="gray" wire:click="mountAction('hito', { contrato: {{ $id }}, hito: {{ $h->id }} })">Corregir</x-filament::link>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section>
                        <h3>Garantías
                            @if ($gestiona && in_array($e, ['borrador', 'vigente'], true))
                                <x-filament::link tag="button" size="sm" icon="heroicon-o-plus" wire:click="mountAction('garantia', { contrato: {{ $id }} })">Registrar garantía</x-filament::link>
                            @endif
                        </h3>
                        @if ($c->garantias->isEmpty())
                            <p class="tq-ct-ficha-vacio">Sin cartas fianza.</p>
                        @else
                            <table class="tq-ct-ficha-tabla">
                                <thead><tr><th>Garantía</th><th class="tq-num">Monto</th><th>Vence</th><th>Estado</th><th></th></tr></thead>
                                <tbody>
                                    @foreach ($c->garantias->sortBy('vencimiento') as $g)
                                        <tr>
                                            <td>{{ \App\Modules\Erp\Contratos\Services\ContratosService::TIPOS_GARANTIA[$g->tipo] ?? $g->tipo }}<div class="tq-hoja-suave" style="font-size: 11.5px">{{ $g->banco }}{{ $g->numero ? ' · '.$g->numero : '' }}</div></td>
                                            <td class="tq-num">{{ $soles($g->monto) }}</td>
                                            <td>{{ $g->vencimiento->format('d/m/Y') }}</td>
                                            <td>{{ \App\Modules\Erp\Contratos\Services\ContratosService::ESTADOS_GARANTIA[$g->estado] ?? $g->estado }}</td>
                                            <td style="text-align: right">
                                                @if ($gestiona)
                                                    <x-filament::link tag="button" size="sm" color="gray" wire:click="mountAction('estadoGarantia', { garantia: {{ $g->id }} })">Cambiar estado</x-filament::link>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section>
                        <h3>Adendas</h3>
                        @if ($c->adendas->isEmpty())
                            <p class="tq-ct-ficha-vacio">Sin adendas.</p>
                        @else
                            <table class="tq-ct-ficha-tabla">
                                <thead><tr><th>Adenda</th><th>Fecha</th><th class="tq-num">Monto (con IGV)</th><th class="tq-num">Días</th></tr></thead>
                                <tbody>
                                    @foreach ($c->adendas->sortBy('fecha') as $a)
                                        <tr>
                                            <td>{{ $a->numero }}<div class="tq-hoja-suave" style="font-size: 11.5px">{{ $a->motivo }}</div></td>
                                            <td>{{ $a->fecha->format('d/m/Y') }}</td>
                                            <td class="tq-num">{{ $soles($a->monto_adicional) }}</td>
                                            <td class="tq-num">{{ $a->dias_adicionales }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>

                    <section>
                        <h3>Penalidades</h3>
                        @if ($c->penalidades->isEmpty())
                            <p class="tq-ct-ficha-vacio">Sin penalidades aplicadas.</p>
                        @else
                            <table class="tq-ct-ficha-tabla">
                                <thead><tr><th>Fecha</th><th class="tq-num">Días</th><th class="tq-num">Monto</th><th>Motivo</th></tr></thead>
                                <tbody>
                                    @foreach ($c->penalidades->sortBy('fecha') as $p)
                                        <tr>
                                            <td>{{ $p->fecha->format('d/m/Y') }}</td>
                                            <td class="tq-num">{{ $p->dias_atraso }}</td>
                                            <td class="tq-num tq-ct-coral">{{ $soles($p->monto) }}</td>
                                            <td>{{ $p->motivo }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </section>
                </div>

                <div class="tq-hoja-firma">
                    <span class="tq-hoja-linea-firma">{{ $t['firma'] }}<br><span style="font-size: 11px">{{ $c->cliente?->razon_social }}</span></span>
                    <span class="tq-ct-semaforo">
                        <span class="tq-ct-luz" data-tono="{{ $t['fianza']['tono'] }}" aria-hidden="true"></span>
                        <span @class(['tq-ct-coral' => $t['fianza']['tono'] === 'coral', 'tq-ct-ambar' => $t['fianza']['tono'] === 'ambar', 'tq-hoja-suave' => $t['fianza']['tono'] === 'gris'])>{{ $t['fianza']['texto'] }}</span>
                    </span>
                </div>
            </div>
        </article>
    </div>
</div>
