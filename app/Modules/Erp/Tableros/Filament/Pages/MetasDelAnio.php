<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\DesgloseCifrasCobranzas;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Tableros\Services\AsiVaTechquk;
use App\Modules\Erp\Tableros\Services\MetasEmpresa;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use App\Modules\Nucleo\Tiempo\Periodo;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 16.2.3 (MV-142): «Metas del año», la caja nueva del proceso Techquk. Gerencia fija por año la meta de
 * ventas (S/), de margen al cierre (%) y de días de cobro, y si quiere por tipo de negocio o por sede. Cada meta en su
 * tarjeta con el avance contra lo esperado a la fecha. Solo Gerencia las cambia; queda el historial.
 */
final class MetasDelAnio extends Page
{
    use TieneDeDondeSale;

    protected static ?string $slug = 'metas';

    protected static ?string $title = 'Metas del año';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'tableros::techquk.metas';

    #[Url]
    public ?int $anio = null;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(FinanzasService::PERMISO_VER);
    }

    public function mount(): void
    {
        $this->anio ??= (int) CarbonImmutable::parse(Calendario::hoy())->year;
    }

    public static function puedeFijar(): bool
    {
        return Filament::auth()->user()?->can(MetasEmpresa::PERMISO_FIJAR) ?? false;
    }

    /** MV-179: un año ya cerrado se ve pero no se edita (y el servicio lo rechaza igual). */
    public function puedeEditar(): bool
    {
        return self::puedeFijar() && ! Periodo::cerrado((int) $this->anio);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $hoy = Periodo::actual();
        $metas = app(MetasEmpresa::class)->conAvance((int) $this->anio);

        $faltan = array_values(array_diff(array_keys(MetasEmpresa::CLAVES), array_column(array_filter($metas, fn ($m) => $m['general']), 'clave')));

        // MV-152: las que faltan vienen con su sugerencia (con lo del año anterior), si ese año ya pasó o está en curso.
        return ['metas' => $metas, 'conDatos' => app(MetasEmpresa::class)->aniosConDatos(), 'puede' => $this->puedeEditar(), 'faltan' => $faltan,
            'sugeridas' => $faltan !== [] && (int) $this->anio - 1 <= $hoy ? app(MetasEmpresa::class)->sugerencias((int) $this->anio) : []];
    }

    /** MV-152: «De dónde sale» de cada meta sugerida. */
    protected function desglose(array $arguments): ?array
    {
        $clave = (string) ($arguments['clave'] ?? '');

        // Observación 19.3 (MV-173): una meta general abre el «De dónde sale» de su cifra, el mismo de «Así va Techquk»
        // (ventas y margen) y de Cobranzas (días de cobro).
        return match ($clave) {
            'meta-ventas' => app(AsiVaTechquk::class)->desglose((int) $this->anio, 'vendido'),
            'meta-margen' => app(AsiVaTechquk::class)->desglose((int) $this->anio, 'margen'),
            'meta-cobranza' => app(DesgloseCifrasCobranzas::class)->de('dias'),
            default => app(MetasEmpresa::class)->desgloseSugerencia((int) $this->anio, $clave),
        };
    }

    /** MV-152: aceptar la sugerencia tal cual (una, o las que faltan); queda en el historial con el motivo «Metas del año». */
    public function aceptar(?string $clave = null): void
    {
        if (! $this->puedeEditar()) {
            return;
        }
        /** @var User $u */
        $u = Filament::auth()->user();
        $s = app(MetasEmpresa::class);
        $hechas = 0;
        foreach ($s->sugerencias((int) $this->anio) as $k => $v) {
            if ($v !== null && ($clave === null || $clave === $k) && $s->valor((int) $this->anio, $k) === null) {
                $s->guardar($u, (int) $this->anio, $k, bcadd($v, '0', 2), null, null, 'Metas del año');
                $hechas++;
            }
        }
        Notification::make()->success()->title($hechas === 1 ? 'Meta guardada.' : "{$hechas} metas guardadas.")->send();
    }

    /** Cambiar o fijar una meta: el valor nuevo y por qué. */
    public function cambiarAction(): Action
    {
        return Action::make('cambiar')->modalWidth('md')->visible(fn (): bool => $this->puedeEditar())
            ->modalHeading(fn (array $arguments): string => (isset($arguments['id']) ? 'Cambiar la meta' : 'Fijar la meta').' · '.$this->anio)
            ->fillForm(function (array $arguments): array {
                $m = isset($arguments['id']) ? DB::table('metas_empresa')->find((int) $arguments['id']) : null;

                return ['clave' => $m->clave ?? ($arguments['clave'] ?? 'ventas'), 'valor' => $m?->valor ?? ($arguments['sugerida'] ?? null), 'linea' => $m?->linea_solucion_id, 'sede' => $m?->sede_id, 'motivo' => $m === null ? 'Metas del año' : null];
            })
            ->schema(fn (array $arguments): array => [
                Select::make('clave')->label('Meta')->options(MetasEmpresa::CLAVES)->required()->live()->disabled(isset($arguments['id']))->dehydrated(),
                Select::make('linea')->label('Tipo de negocio')->placeholder('Toda la empresa')->options(fn ($state): array => app(LineasSolucionService::class)->opciones(is_numeric($state) ? (int) $state : null))
                    ->disabled(isset($arguments['id']))->dehydrated()->visible(fn (Get $get): bool => $get('sede') === null),
                Select::make('sede')->label('Sede')->placeholder('Toda la empresa')->options(fn (): array => DB::table('party_sedes')->whereNotNull('latitud')->orderBy('nombre')->pluck('nombre', 'id')->all())
                    ->disabled(isset($arguments['id']))->dehydrated()->visible(fn (Get $get): bool => $get('linea') === null),
                TextInput::make('valor')->label(fn (Get $get): string => match ($get('clave')) {
                    'margen' => 'Margen (%)', 'cobranza' => 'Días de cobro', default => 'Ventas del año (S/, sin IGV)'
                })
                    ->numeric()->minValue(0.01)->required(),
                TextInput::make('motivo')->label('¿Por qué?')->required()->maxLength(300)->placeholder('Revisión de medio año'),
            ])
            ->action(function (array $data): void {
                try {
                    /** @var User $u */
                    $u = Filament::auth()->user();
                    app(MetasEmpresa::class)->guardar($u, (int) $this->anio, (string) $data['clave'], bcadd((string) $data['valor'], '0', 2), $data['linea'] ? (int) $data['linea'] : null, $data['sede'] ? (int) $data['sede'] : null, (string) $data['motivo']);
                    Notification::make()->success()->title('Meta guardada.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function historialAction(): Action
    {
        return Action::make('historial')->slideOver()->modalWidth('lg')->modalHeading(fn (): string => 'Historial de las metas de '.$this->anio)
            ->modalContent(fn () => view('tableros::techquk.metas-historial', ['cambios' => app(MetasEmpresa::class)->historial((int) $this->anio)]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
