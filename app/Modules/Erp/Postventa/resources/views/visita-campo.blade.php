{{-- Observación 10.4 (lienzo `postventa/Campo.dc.html`, MV-111): una visita en el celular. --}}
@php
    $v = $this->v();
    $cerrada = $v->estado === 'cerrada';
    $t = $v->ticket_id ? \Illuminate\Support\Facades\DB::table('tickets_postventa as t')->leftJoin('series as s', 's.id', '=', 't.serie_id')->where('t.id', $v->ticket_id)->first(['t.codigo', 't.reclamo', 's.serie']) : null;
    $mats = \Illuminate\Support\Facades\DB::table('visita_materiales as m')->join('productos as p', 'p.id', '=', 'm.producto_id')->join('almacenes as a', 'a.id', '=', 'm.almacen_id')->where('m.visita_id', $v->id)->get(['m.*', 'p.descripcion', 'a.nombre as almacen']);
    $n = fn ($x) => rtrim(rtrim((string) $x, '0'), '.');
@endphp
<x-filament-panels::page>
    <style>
        .tq-vc { max-width: 30rem; margin: 0 auto; width: 100%; display: flex; flex-direction: column; gap: 12px; font-size: 15px; }
        .tq-vc-card { padding: 14px; border-radius: 14px; background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); }
        .dark .tq-vc-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-vc-card h3 { font-weight: 700; margin: 0 0 8px; }
        .tq-vc-ch { display: flex; gap: 10px; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); }
        .tq-vc-ch input { width: 22px; height: 22px; }
        .tq-vc-fotos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
        .tq-vc-fotos div { aspect-ratio: 1; border-radius: 8px; background: var(--gray-100); display: grid; place-items: center; font-size: 11px; color: var(--gray-500); }
        canvas.tq-firma { width: 100%; height: 150px; border: 1.5px dashed var(--gray-300); border-radius: 10px; touch-action: none; background: white; }
    </style>
    <div class="tq-vc">
        <div class="tq-vc-card">
            <div style="font-size: 13px; color: var(--gray-500)">{{ $v->tipo }} · {{ $v->lugar }}{{ $v->programada_at ? ' · '.$v->programada_at->setTimezone('America/Lima')->format('d/m H:i') : '' }} · {{ $v->tecnico }}</div>
            @if ($t)<div style="margin-top: 4px"><b style="font-family: ui-monospace, monospace">{{ $t->codigo }}</b>{{ $t->serie ? ' · '.$t->serie : '' }} · {{ $t->reclamo }}</div>@endif
            @if ($cerrada)<div style="margin-top: 6px; color: var(--success-600); font-weight: 600">Cerrada · {{ $n($v->horas) }} h · costo S/ {{ number_format((float) $v->costo, 2) }}{{ $v->informe ? ' · informe '.$v->informe : '' }}</div>@endif
        </div>

        <div class="tq-vc-card">
            <h3>Lista de chequeo</h3>
            @foreach ($v->chequeo ?? [] as $i => $c)
                <label class="tq-vc-ch"><input type="checkbox" @checked($c['hecho']) @disabled($cerrada) wire:change="chequear({{ $i }}, $event.target.checked)"> <span>{{ $c['item'] }}</span></label>
            @endforeach
        </div>

        <div class="tq-vc-card">
            <h3>Fotos</h3>
            <div class="tq-vc-fotos">
                @foreach ($v->fotos ?? [] as $f)<div>{{ $f['momento'] === 'antes' ? 'antes' : 'después' }} ✓</div>@endforeach
            </div>
            @unless ($cerrada)
                <div style="display: flex; gap: 8px; margin-top: 10px; align-items: center">
                    <select wire:model="momento" style="border-radius: 8px; border: 1px solid var(--gray-300); padding: 6px; background: transparent"><option value="antes">Antes</option><option value="despues">Después</option></select>
                    <label style="flex: 1; text-align: center; padding: 8px; border-radius: 10px; border: 1px solid var(--gray-300); cursor: pointer; display: flex; gap: 6px; justify-content: center; align-items: center"><x-filament::icon icon="heroicon-o-camera" style="width: 20px; height: 20px" /> Tomar foto<input type="file" accept="image/*" capture="environment" wire:model="foto" style="display: none"></label>
                </div>
                <div wire:loading wire:target="foto" style="font-size: 13px; color: var(--gray-500)">Subiendo…</div>
            @endunless
        </div>

        <div class="tq-vc-card">
            <h3>Materiales</h3>
            @forelse ($mats as $m)
                <div style="font-size: 14px; padding: 4px 0">{{ $n($m->cantidad) }} · {{ $m->descripcion }}{{ $m->serie ? ' ('.$m->serie.')' : '' }} <span style="color: var(--gray-500)">· de {{ $m->almacen }}</span></div>
            @empty
                <div style="font-size: 14px; color: var(--gray-500)">Sin materiales.</div>
            @endforelse
            @unless ($cerrada)<div style="margin-top: 8px">{{ $this->materialAction }}</div>@endunless
        </div>

        <div class="tq-vc-card" x-data="{
            quien: @js($v->firmado_por ?? ''), trazo: false, dibujando: false,
            pos(e) { const r = this.$refs.c.getBoundingClientRect(); const p = e.touches ? e.touches[0] : e; return [(p.clientX - r.left) * (this.$refs.c.width / r.width), (p.clientY - r.top) * (this.$refs.c.height / r.height)]; },
            empezar(e) { this.dibujando = true; const [x, y] = this.pos(e); const g = this.$refs.c.getContext('2d'); g.lineWidth = 2.5; g.lineCap = 'round'; g.strokeStyle = '#1F2328'; g.beginPath(); g.moveTo(x, y); },
            mover(e) { if (! this.dibujando) return; e.preventDefault(); const [x, y] = this.pos(e); const g = this.$refs.c.getContext('2d'); g.lineTo(x, y); g.stroke(); this.trazo = true; },
            borrar() { this.$refs.c.getContext('2d').clearRect(0, 0, this.$refs.c.width, this.$refs.c.height); this.trazo = false; },
        }">
            <h3>Firma del cliente</h3>
            @if ($v->firma)
                <img src="{{ $v->firma }}" alt="Firma" style="width: 100%; max-height: 150px; object-fit: contain; background: white; border-radius: 10px">
                <div style="font-size: 13px; color: var(--gray-500)">Firmó {{ $v->firmado_por }}</div>
            @elseif (! $cerrada)
                <canvas x-ref="c" class="tq-firma" width="600" height="220" x-on:mousedown="empezar($event)" x-on:mousemove="mover($event)" x-on:mouseup="dibujando = false" x-on:mouseleave="dibujando = false"
                    x-on:touchstart="empezar($event)" x-on:touchmove="mover($event)" x-on:touchend="dibujando = false"></canvas>
                <input type="text" x-model="quien" placeholder="Nombre y cargo de quien firma" style="width: 100%; margin-top: 8px; border-radius: 10px; border: 1px solid var(--gray-300); padding: 8px; background: transparent">
                <div style="display: flex; gap: 8px; margin-top: 8px">
                    <x-filament::button size="sm" color="gray" x-on:click="borrar()">Borrar</x-filament::button>
                    <x-filament::button size="sm" x-bind:disabled="! trazo || quien.trim() === ''" x-on:click="$wire.firmar($refs.c.toDataURL('image/png'), quien)">Guardar firma</x-filament::button>
                </div>
            @endif
        </div>

        @unless ($cerrada){{ $this->cerrarAction }}@endunless
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
