<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Filament\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Postventa\Models\VisitaTecnica;
use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;
use RuntimeException;

/**
 * Observación 10.4 (lienzo `postventa/Campo.dc.html`, MV-111): una visita en el celular del técnico. Lista de chequeo,
 * fotos de antes y después (la cámara del celular), materiales usados (del almacén o de la camioneta), la firma del
 * cliente en la pantalla y «Cerrar visita» (horas; el ticket queda resuelto o en atención).
 */
final class VisitaCampo extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'campo/visita/{visita}';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'postventa::visita-campo';

    public int $visita;

    /** @var mixed la foto que sube el técnico */
    public $foto = null;

    public string $momento = 'antes';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PostventaService::PERMISO_ATENDER);
    }

    public function v(): VisitaTecnica
    {
        return app(CampoService::class)->visita($this->visita);
    }

    public function getTitle(): string
    {
        return (string) ($this->v()->titulo ?? 'Visita');
    }

    private function hacer(\Closure $paso, ?string $exito = null): void
    {
        try {
            $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        if ($exito) {
            Notification::make()->success()->title($exito)->send();
        }
    }

    public function chequear(int $i, bool $hecho): void
    {
        $this->hacer(fn () => app(CampoService::class)->chequear($this->visita, $i, $hecho));
    }

    public function updatedFoto(): void
    {
        $this->validate(['foto' => 'image|max:8192']);
        $this->hacer(fn () => app(CampoService::class)->foto($this->visita, $this->foto, $this->momento), 'Foto guardada.');
        $this->foto = null;
    }

    public function firmar(string $imagen, string $quien): void
    {
        $this->hacer(fn () => app(CampoService::class)->firmar($this->visita, $imagen, $quien), 'Firma guardada.');
    }

    public function materialAction(): Action
    {
        return Action::make('material')->label('+ Material')->size('sm')->color('gray')
            ->schema([
                Select::make('almacen')->label('De dónde sale')->required()->live()
                    ->options(fn (): array => collect(app(AlmacenService::class)->almacenes())->mapWithKeys(fn (array $a): array => [$a['id'] => $a['nombre']])->all())
                    ->default(fn (): ?int => DB::table('almacenes')->where('tipo', 'movil')->value('id') ?? app(AlmacenService::class)->central()),
                Select::make('producto')->label('Qué')->required()->searchable()
                    ->options(fn (Get $get): array => DB::table('stock as s')->join('productos as p', 'p.id', '=', 's.producto_id')->where('s.almacen_id', $get('almacen') ?? 0)->where('s.cantidad', '>', 0)
                        ->orderBy('p.descripcion')->get(['p.id', 'p.descripcion', 's.cantidad'])->mapWithKeys(fn ($p): array => [$p->id => $p->descripcion.' · hay '.rtrim(rtrim((string) $p->cantidad, '0'), '.')])->all()),
                Grid::make(2)->schema([TextInput::make('cantidad')->label('Cantidad')->numeric()->required()->default('1'), TextInput::make('serie')->label('Serie (si lleva)')]),
            ])
            ->action(fn (array $data) => $this->hacer(fn () => app(CampoService::class)->material($this->visita, (int) $data['almacen'], (int) $data['producto'], (string) $data['cantidad'], filled($data['serie'] ?? null) ? $data['serie'] : null), 'Material descontado del almacén.'));
    }

    public function cerrarAction(): Action
    {
        return Action::make('cerrar')->label('Cerrar visita')->color('success')->extraAttributes(['style' => 'width: 100%'])
            ->fillForm(fn (): array => ['horas' => '2', 'movilidad' => '0', 'resuelto' => true])
            ->schema(fn (): array => array_values(array_filter([
                Grid::make(2)->schema([TextInput::make('horas')->label('Horas')->numeric()->required(), TextInput::make('movilidad')->label('Movilidad (S/)')->numeric()->required()]),
                Textarea::make('hallazgos')->label($this->v()->tipo === 'preventiva' ? 'Hallazgos (van al informe)' : 'Qué se hizo')->rows(2),
                $this->v()->ticket_id !== null ? Toggle::make('resuelto')->label('El ticket queda resuelto')->live() : null,
                $this->v()->ticket_id !== null ? TextInput::make('solucion')->label('Solución')->visible(fn (Get $get): bool => (bool) $get('resuelto'))->required(fn (Get $get): bool => (bool) $get('resuelto')) : null,
                $this->v()->tipo === 'preventiva' ? Toggle::make('ticket')->label('Los hallazgos necesitan atención: abrir un ticket') : null,
            ])))
            ->action(fn (array $data) => $this->hacer(function () use ($data): void {
                app(CampoService::class)->cerrar($this->visita, (string) $data['horas'], (string) $data['movilidad'], $data['hallazgos'] ?? null, (bool) ($data['resuelto'] ?? false), $data['solucion'] ?? null, (bool) ($data['ticket'] ?? false));
                $this->redirect(Campo::getUrl(['tecnico' => $this->v()->tecnico]));
            }, 'Visita cerrada.'));
    }
}
