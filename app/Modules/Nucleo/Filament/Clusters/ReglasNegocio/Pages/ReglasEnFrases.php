<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Clusters\ReglasNegocio\Pages;

use App\Modules\Nucleo\Anual\RegistroCosasDelAnio;
use App\Modules\Nucleo\Filament\Clusters\ReglasNegocio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Reglas\RegistroReglas;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Livewire\Attributes\Url;
use RuntimeException;
use Throwable;

/**
 * Observación 16.2.6 (MV-145): «Reglas del negocio» en frases. Cada regla escrita en lenguaje humano con sus valores
 * resaltados en azul, chips por tema, quién la cambió, cuándo, el valor anterior y a cuántas cosas abiertas afecta hoy.
 * «Cambiar» muestra, antes de guardar, qué va a cambiar; «Historial», todos sus cambios.
 */
final class ReglasEnFrases extends Page
{
    protected static ?string $cluster = ReglasNegocio::class;

    protected static ?string $slug = 'reglas';

    protected static ?string $title = 'Reglas del negocio';

    protected static ?string $navigationLabel = 'En frases';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?int $navigationSort = 0;

    protected string $view = 'nucleo::filament.reglas.frases';

    #[Url(except: '')]
    public string $tema = '';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can('catalogos.ver');
    }

    public static function puedeCambiar(): bool
    {
        return Filament::auth()->user()?->can('parametros.editar') ?? false;
    }

    public function elegirTema(string $tema): void
    {
        $this->tema = $this->tema === $tema ? '' : $tema;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $r = app(RegistroReglas::class);
        $reglas = [];
        foreach ($r->todas() as $g) {
            $valores = $r->valores($g);
            $hist = $r->historial($g->clave);
            $formatos = array_column($g->valores, 1, 0);
            $ultimo = $hist[0] ?? null;
            if ($ultimo !== null) {
                $ultimo['antes_fmt'] = $ultimo['antes'] === null ? '—' : RegistroReglas::formatear($ultimo['antes'], $formatos[$ultimo['parametro']] ?? 'numero');
            }
            $frase = implode('', array_map(fn (array $t): string => $t['valor'] ? '<b>'.e($t['texto']).'</b>' : e($t['texto']), $r->trozos($g, $valores)));
            $reglas[] = ['clave' => $g->clave, 'tema' => $g->tema, 'frase' => $frase, 'ultimo' => $ultimo, 'cambios' => count($hist),
                'afecta' => $g->afecta === null ? null : rescue(fn () => ($g->afecta)($valores), null, false)];
        }
        $cuentas = array_count_values(array_column($reglas, 'tema'));

        return ['reglas' => array_values(array_filter($reglas, fn (array $x): bool => $this->tema === '' || $x['tema'] === $this->tema)), 'cuentas' => $cuentas, 'temas' => RegistroReglas::TEMAS,
            'total' => count($reglas), 'puede' => self::puedeCambiar(),
            // MV-152: la lista única de lo que Gerencia fija cada año, con su estado este año y el siguiente.
            'anuales' => app(RegistroCosasDelAnio::class)->estado()];
    }

    /** Cambiar una regla: sus valores, por qué, y antes de guardar qué va a cambiar. */
    public function cambiarAction(): Action
    {
        $regla = fn (array $arguments) => app(RegistroReglas::class)->regla((string) ($arguments['clave'] ?? ''));

        return Action::make('cambiar')->modalWidth('lg')->visible(fn (): bool => self::puedeCambiar())
            ->modalHeading('Cambiar la regla')
            ->modalDescription(fn (array $arguments): string => ($g = $regla($arguments)) === null ? '' : implode('', array_column(app(RegistroReglas::class)->trozos($g), 'texto')))
            ->fillForm(fn (array $arguments): array => ($g = $regla($arguments)) === null ? [] : app(RegistroReglas::class)->valores($g))
            ->schema(function (array $arguments) use ($regla): array {
                $g = $regla($arguments);
                if ($g === null) {
                    return [];
                }
                $campos = [];
                foreach ($g->valores as $token => [$parametro, $formato]) {
                    $campos[] = TextInput::make($token)->label(match ($formato) {
                        'pct' => 'Porcentaje (%)', 'soles' => 'Monto (S/)', 'horas' => 'Horas', default => 'Valor'
                    }.' · '.$parametro)
                        ->numeric()->required()->live(debounce: 400);
                }
                $campos[] = Text::make(function (Get $get) use ($g): string {
                    if ($g->impacto === null) {
                        return 'Antes de guardar: la regla cambia desde ahora.';
                    }
                    $antes = app(RegistroReglas::class)->valores($g);
                    $despues = [];
                    foreach (array_keys($g->valores) as $t) {
                        $despues[$t] = (string) ($get($t) ?? $antes[$t]);
                    }

                    return 'Antes de guardar: '.rescue(fn () => ($g->impacto)($antes, $despues), 'no se pudo calcular.', false);
                });
                $campos[] = TextInput::make('motivo')->label('¿Por qué?')->required()->maxLength(300);

                return $campos;
            })
            ->action(function (array $arguments, array $data): void {
                try {
                    /** @var User $u */
                    $u = Filament::auth()->user();
                    $motivo = (string) $data['motivo'];
                    unset($data['motivo']);
                    app(RegistroReglas::class)->cambiar($u, (string) $arguments['clave'], array_map('strval', $data), $motivo);
                    Notification::make()->success()->title('Regla cambiada.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title('No se pudo cambiar: '.mb_substr($e->getMessage(), 0, 120))->send();
                }
            });
    }

    public function historialAction(): Action
    {
        return Action::make('historial')->slideOver()->modalWidth('lg')->modalHeading('Historial de la regla')
            ->modalContent(fn (array $arguments) => view('nucleo::filament.reglas.historial', ['cambios' => app(RegistroReglas::class)->historial((string) ($arguments['clave'] ?? ''))]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
