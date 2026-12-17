<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Filament\Pages;

use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Postventa\Services\ServicioService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.4 (lienzo `postventa/Ticket.dc.html`, MV-111): la ficha del ticket. Fallas parecidas del mismo modelo
 * con la sugerencia de la IA («sugerido, lo decides tú»), la garantía con el fabricante (RMA) con su equipo de
 * respaldo, las visitas del técnico y la encuesta que se manda al cerrar.
 */
final class FichaTicket extends Page
{
    protected static ?string $slug = 'postventa/ticket/{ticket}';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'postventa::ficha-ticket';

    public int $ticket;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PostventaService::PERMISO_VER);
    }

    public function t(): object
    {
        return DB::table('tickets_postventa as t')->join('cuentas as c', 'c.id', '=', 't.cuenta_id')->join('parties as p', 'p.id', '=', 'c.party_id')->leftJoin('series as s', 's.id', '=', 't.serie_id')
            ->where('t.id', $this->ticket)->first(['t.*', 'p.razon_social as cliente', 's.serie', 's.instalada_en', 's.garantia_hasta', 's.garantia_fabricante_hasta', 's.producto_id']) ?? abort(404);
    }

    public function getTitle(): string
    {
        $t = $this->t();

        return "{$t->codigo} · ".mb_substr($t->reclamo, 0, 70);
    }

    public function getSubheading(): string
    {
        $t = $this->t();
        $horas = (int) Calendario::ahora()->diffInHours(CarbonImmutable::parse($t->vence_at), false);
        $plazo = in_array($t->estado, ['resuelto', 'cerrado'], true) ? Tickets::ESTADOS[$t->estado] : ($horas < 0 ? 'plazo vencido hace '.abs($horas).' h' : "vence en {$horas} h");
        $hasta = $t->serie ? app(PostventaService::class)->garantiaHasta($t) : null;

        return "{$t->prioridad} · {$plazo} · ".($t->serie ? "{$t->serie} · " : '').($t->instalada_en ? "{$t->instalada_en} · " : '').$t->cliente.($hasta ? ' · en garantía hasta '.CarbonImmutable::parse($hasta)->locale('es')->translatedFormat('M Y') : ' · '.$t->garantia);
    }

    private function puede(): bool
    {
        return auth()->user()?->can(PostventaService::PERMISO_ATENDER) ?? false;
    }

    private function hacer(\Closure $paso, string $exito): void
    {
        try {
            $r = $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(is_string($r) && $r !== '' ? $r : $exito)->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('programar')->label('Programar visita')->icon('heroicon-o-calendar')->visible(fn (): bool => $this->puede() && ! in_array($this->t()->estado, ['resuelto', 'cerrado'], true))
                ->fillForm(fn (): array => ['cuando' => Calendario::ahora()->addHours(3)->startOfHour()->format('Y-m-d H:i:s'), 'tecnico' => app(CampoService::class)->tecnicos()[0] ?? null])
                ->schema([DateTimePicker::make('cuando')->label('Cuándo')->required()->seconds(false), Select::make('tecnico')->label('Técnico')->options(fn (): array => array_combine(app(CampoService::class)->tecnicos(), app(CampoService::class)->tecnicos()))->required()->searchable(),
                    TextInput::make('lugar')->label('Lugar')->placeholder('el de la instalación')])
                ->action(fn (array $data) => $this->hacer(fn () => app(CampoService::class)->programar($this->ticket, CarbonImmutable::parse($data['cuando'], 'America/Lima'), $data['tecnico'], $data['lugar'] ?? null), 'Visita en la agenda del técnico.')),
            Action::make('resolver')->label('Resolver')->icon('heroicon-o-check')->color('success')->visible(fn (): bool => $this->puede() && ! in_array($this->t()->estado, ['resuelto', 'cerrado'], true))
                ->schema([Textarea::make('solucion')->label('Solución')->required()->rows(2)->placeholder('Se cambió la fuente PoE del poste.')])
                ->action(fn (array $data) => $this->hacer(function () use ($data): string {
                    app(PostventaService::class)->cambiarEstado($this->ticket, 'resuelto', $data['solucion']);

                    return 'Resuelto: copia el enlace de la encuesta y mándalo al cliente.';
                }, '')),
            Action::make('rma')->label('Enviar al fabricante (RMA)')->icon('heroicon-o-truck')->color('gray')
                ->visible(fn (): bool => $this->puede() && $this->t()->serie_id !== null && app(ServicioService::class)->rmaDe($this->ticket) === null && ! in_array($this->t()->estado, ['resuelto', 'cerrado'], true))
                ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'fabricante' => DB::table('productos')->where('id', $this->t()->producto_id)->value('marca')])
                ->schema([TextInput::make('fabricante')->label('Fabricante')->required(), TextInput::make('guia')->label('Guía de envío'), DatePicker::make('fecha')->label('Enviado el')->required()->format('Y-m-d')])
                ->action(fn (array $data) => $this->hacer(fn () => app(ServicioService::class)->enviarRma($this->ticket, $data['fabricante'], $data['guia'] ?? null, CarbonImmutable::parse($data['fecha'])), 'Enviado al fabricante.')),
        ];
    }

    public function sugerirAction(): Action
    {
        return Action::make('sugerir')->label('Pedir sugerencia a la IA')->size('sm')->color('gray')->icon('heroicon-o-sparkles')->visible(fn (): bool => $this->puede())
            ->action(fn () => $this->hacer(fn () => app(ServicioService::class)->sugerir($this->ticket) !== '' ? 'Sugerencia lista.' : '', 'Sugerencia lista.'));
    }

    public function pasoRmaAction(): Action
    {
        return Action::make('pasoRma')->label('Siguiente paso')->size('sm')->visible(fn (): bool => $this->puede())
            ->modalHeading(fn (array $arguments): string => ServicioService::RMA_PASOS[$arguments['paso'] ?? 'en_reparacion'] ?? 'Paso')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'resultado' => 'reemplazado'])
            ->schema(fn (array $arguments): array => array_values(array_filter([
                DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                ($arguments['paso'] ?? '') === 'devuelto' ? Radio::make('resultado')->label('El fabricante')->options(['reemplazado' => 'Lo reemplazó (serie nueva)', 'reparado' => 'Lo reparó'])->required()->live() : null,
                ($arguments['paso'] ?? '') === 'devuelto' ? TextInput::make('serie')->label('Serie nueva')->visible(fn (Get $get): bool => $get('resultado') === 'reemplazado') : null,
            ])))
            ->action(fn (array $data, array $arguments) => $this->hacer(fn () => app(ServicioService::class)->pasoRma((int) app(ServicioService::class)->rmaDe($this->ticket)->id, $arguments['paso'],
                CarbonImmutable::parse($data['fecha']), $data['resultado'] ?? null, $data['serie'] ?? null), 'Paso registrado.'));
    }

    public function respaldoAction(): Action
    {
        return Action::make('respaldo')->label('Prestar equipo de respaldo')->size('sm')->color('gray')->visible(fn (): bool => $this->puede())
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([Select::make('serie')->label('Equipo del stock de respaldo')->options(fn (): array => app(ServicioService::class)->respaldosDisponibles($this->t()->producto_id))->required(),
                DatePicker::make('fecha')->label('Prestado el')->required()->format('Y-m-d')])
            ->action(fn (array $data) => $this->hacer(fn () => app(ServicioService::class)->prestarRespaldo((int) app(ServicioService::class)->rmaDe($this->ticket)->id, (int) $data['serie'], CarbonImmutable::parse($data['fecha'])), 'Respaldo prestado: sale del almacén.'));
    }

    public function devolverRespaldoAction(): Action
    {
        return Action::make('devolverRespaldo')->label('Volvió el respaldo')->size('sm')->link()->visible(fn (): bool => $this->puede())
            ->requiresConfirmation()->modalDescription('El equipo de respaldo vuelve al almacén.')
            ->action(fn () => $this->hacer(fn () => app(ServicioService::class)->devolverRespaldo((int) app(ServicioService::class)->rmaDe($this->ticket)->id, CarbonImmutable::parse(Calendario::hoy())), 'Respaldo devuelto.'));
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Tickets', url('/postventa')];
    }
}
