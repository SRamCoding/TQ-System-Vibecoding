{{-- Observación 10.4 (lienzo `postventa/Campo.dc.html`, MV-111): el portal del cliente: solo lo suyo. --}}
@php $f = fn ($x) => $x ? str_replace('.', '', \Carbon\CarbonImmutable::parse($x)->locale('es')->translatedFormat('d M Y')) : '—'; $estados = \App\Modules\Erp\Postventa\Filament\Pages\Tickets::ESTADOS; @endphp
<h1>{{ $d['cliente'] }}</h1><p>Portal de soporte</p>
<div class="caja"><b>Tus tickets</b>
    @forelse ($d['tickets'] as $t)
        <div class="fila"><span><b>{{ $t['codigo'] }}</b> · {{ \Illuminate\Support\Str::limit($t['reclamo'], 60) }}</span><span>{{ mb_strtolower($estados[$t['estado']] ?? $t['estado']) }}{{ $t['visita'] ? ' · técnico '.\Carbon\CarbonImmutable::parse($t['visita']->programada_at)->setTimezone('America/Lima')->locale('es')->translatedFormat('d M H:i') : '' }}</span></div>
    @empty <div class="suave">Sin tickets.</div> @endforelse
</div>
<div class="caja"><b>Equipos</b> <span class="suave">· {{ count($d['series']) }} · en garantía {{ $d['en_garantia'] }} de {{ count($d['series']) }}</span>
    @foreach (array_slice($d['series'], 0, 30) as $s)
        <div class="fila"><span>{{ $s->descripcion }} · {{ $s->serie }}</span><span class="suave">{{ $s->garantia_hasta ? 'garantía hasta '.$f(max($s->garantia_hasta, (string) $s->garantia_fabricante_hasta)) : '' }}</span></div>
    @endforeach
</div>
<div class="caja"><b>Próximos mantenimientos</b>
    @forelse ($d['proximos'] as $p)<div class="fila"><span>{{ $p->alcance }}</span><span>{{ $f($p->proxima) }}</span></div>@empty <div class="suave">Sin planes.</div> @endforelse
</div>
<div class="caja"><b>Informes</b>
    @forelse ($d['informes'] as $i)<div class="fila"><span>{{ $i->informe }} · {{ $i->alcance }}</span><a href="{{ url('/portal/'.$token.'/informe/'.$i->id) }}">descargar ↓</a></div>@empty <div class="suave">Todavía no hay informes.</div> @endforelse
</div>
<div class="caja"><b>Reportar una falla</b>
    @include('postventa::publico.reportar', ['accion' => url('/portal/'.$token), 'series' => $d['series']])
</div>
