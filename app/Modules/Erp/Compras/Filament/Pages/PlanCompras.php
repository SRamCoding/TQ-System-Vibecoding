<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages\VerRequerimiento;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 10.2 (lienzo `abastecer/Plan.dc.html`, MV-109): el plan de compras de un proyecto. Sale del presupuesto
 * (materiales de los análisis de precios por partida) y de cuándo empieza cada partida, restando lo ya pedido, viendo lo
 * que hay en almacén y el plazo de entrega habitual. «Crear requerimientos de la semana» los arma en borrador.
 */
final class PlanCompras extends Page
{
    protected static ?string $slug = 'plan-compras';

    protected static ?string $title = 'Plan de compras';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected string $view = 'compras::plan';

    #[Url]
    public ?int $proyecto = null;

    public static function canAccess(): bool
    {
        return Compras::puede(ComprasService::PERMISO_VER);
    }

    public function mount(): void
    {
        $this->proyecto ??= array_key_first($this->proyectos());
    }

    /** Los proyectos en preparación o en ejecución con presupuesto vigente. */
    public function proyectos(): array
    {
        return DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_preparacion', 'en_ejecucion'])
            ->whereExists(fn ($q) => $q->from('presupuestos as pr')->whereColumn('pr.proyecto_id', 'p.id')->where('pr.es_vigente', true))
            ->orderByRaw("e.codigo = 'en_preparacion' desc")->orderBy('p.codigo')->get(['p.id', 'p.codigo', 'p.nombre'])
            ->mapWithKeys(fn ($p): array => [(int) $p->id => "{$p->codigo} · {$p->nombre}"])->all();
    }

    public function elegir(int $id): void
    {
        $this->proyecto = $id;
    }

    /** @return array<string, mixed> */
    public function plan(): array
    {
        return $this->proyecto === null ? ['filas' => [], 'semanas' => [], 'sinApu' => true, 'proyecto' => null] : app(AbastecerService::class)->plan($this->proyecto);
    }

    public function crearSemana(string $lunes): void
    {
        abort_unless(Compras::puede(ComprasService::PERMISO_REQUERIR), 403);
        /** @var User $u */
        $u = auth()->user();

        try {
            $req = app(AbastecerService::class)->crearDeLaSemana((int) $this->proyecto, CarbonImmutable::parse($lunes), $u);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title("Requerimiento {$req->codigo} en borrador: revísalo y envíalo a aprobación.")->send();
        $this->redirect(VerRequerimiento::getUrl(['record' => $req->id]));
    }

    /** El cronograma del plan: cuándo empieza cada partida (si no se dice, el inicio del proyecto). */
    public function iniciosAction(): Action
    {
        $partidas = fn (): array => DB::table('partidas_control as pc')->where('pc.proyecto_id', $this->proyecto ?? 0)
            ->whereIn('pc.id', collect($this->plan()['filas'])->pluck('partida_id')->unique()->all())->orderBy('pc.codigo')->get(['pc.id', 'pc.codigo', 'pc.nombre', 'pc.inicio_previsto'])->all();

        return Action::make('inicios')->label('Inicio de las partidas')->icon('heroicon-o-calendar')->color('gray')->size('sm')->modalWidth('lg')
            ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_REQUERIR) && $this->proyecto !== null)
            ->modalDescription('Cuándo empieza cada partida en obra. Sin fecha, el plan usa el inicio del proyecto.')
            ->fillForm(fn (): array => collect($partidas())->mapWithKeys(fn ($p): array => ["p{$p->id}" => $p->inicio_previsto])->all())
            ->schema(fn (): array => array_map(fn ($p) => DatePicker::make("p{$p->id}")->label("{$p->codigo} · {$p->nombre}")->format('Y-m-d'), $partidas()))
            ->action(function (array $data): void {
                foreach ($data as $clave => $fecha) {
                    app(AbastecerService::class)->inicioPartida((int) substr($clave, 1), $fecha ? CarbonImmutable::parse($fecha) : null);
                }

                Notification::make()->success()->title('Inicios guardados: el plan se recalculó.')->send();
            });
    }
}
