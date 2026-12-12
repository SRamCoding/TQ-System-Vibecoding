<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Clusters\ReglasNegocio\Pages;

use App\Modules\Nucleo\Anual\RegistroCosasDelAnio;
use App\Modules\Nucleo\Filament\Clusters\ReglasNegocio;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Resources\Aprobaciones\ReglaAprobacionResource;
use App\Modules\Nucleo\Filament\Resources\Parametros\ParametroNegocioResource;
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
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use RuntimeException;
use Throwable;

/**
 * Observación 16.2.6 (MV-145): «Reglas del negocio» en frases. Cada regla escrita en lenguaje humano con sus valores
 * resaltados en azul, chips por tema, quién la cambió, cuándo, el valor anterior y a cuántas cosas abiertas afecta hoy.
 * «Cambiar» muestra, antes de guardar, qué va a cambiar; «Historial», todos sus cambios.
 *
 * Observación 21.15 (MV-192): una sola vista centrada, sin el menú de la izquierda: un aviso chico solo cuando falta
 * fijar algo del año (presupuesto de la empresa, metas), un buscador (tema, frase y lo que afecta hoy), los chips por
 * tema y, solo para quien administra el sistema, «Ver como tabla» (las tablas técnicas de aprobaciones y parámetros).
 * Cuatro reglas por página con el pie común (MV-191).
 */
final class ReglasEnFrases extends Page
{
    use PaginaDeTarjetas;

    protected static ?string $cluster = ReglasNegocio::class;

    protected static ?string $slug = 'reglas';

    protected static ?string $title = 'Reglas del negocio';

    protected static ?string $navigationLabel = 'Reglas del negocio';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?int $navigationSort = 0;

    protected string $view = 'nucleo::filament.reglas.frases';

    #[Url(except: '')]
    public string $tema = '';

    #[Url(except: '')]
    public string $buscar = '';

    /** MV-192: una sola vista; el menú de la izquierda (las tablas técnicas) queda solo dentro de esas tablas. */
    public function getSubNavigation(): array
    {
        return [];
    }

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
        $this->volverAPagina1();
    }

    /** Sin tildes ni mayúsculas, para buscar. */
    private static function plano(string $texto): string
    {
        return mb_strtolower(Str::ascii($texto));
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
            $trozos = $r->trozos($g, $valores);
            $frase = implode('', array_map(fn (array $t): string => $t['valor'] ? '<b>'.e($t['texto']).'</b>' : e($t['texto']), $trozos));
            $afecta = $g->afecta === null ? null : rescue(fn () => ($g->afecta)($valores), null, false);
            $reglas[] = ['clave' => $g->clave, 'tema' => $g->tema, 'frase' => $frase, 'ultimo' => $ultimo, 'cambios' => count($hist), 'afecta' => $afecta,
                // MV-192: en gris si hoy no toca a nada («Hoy ninguna…», «ningún mes…»).
                'afecta_nada' => $afecta !== null && preg_match('/\bning[uú]n/iu', $afecta) === 1,
                'texto' => self::plano($g->tema.' '.implode('', array_column($trozos, 'texto')).' '.($afecta ?? ''))];
        }
        $palabras = array_filter(preg_split('/\s+/u', self::plano(trim($this->buscar))) ?: []);
        $buscadas = array_values(array_filter($reglas, function (array $x) use ($palabras): bool {
            foreach ($palabras as $w) {
                if (! str_contains($x['texto'], $w)) {
                    return false;
                }
            }

            return true;
        }));
        $cuentas = array_count_values(array_column($buscadas, 'tema'));
        ['items' => $pagina, 'pie' => $pie] = $this->paginarTarjetas(array_filter($buscadas, fn (array $x): bool => $this->tema === '' || $x['tema'] === $this->tema), 4, 'reglas');

        return ['reglas' => $pagina, 'pie' => $pie, 'cuentas' => $cuentas, 'temas' => RegistroReglas::TEMAS, 'total' => count($buscadas), 'puede' => self::puedeCambiar(),
            // MV-192: «Ver como tabla», solo con el permiso de las tablas técnicas.
            'tablas' => ReglaAprobacionResource::canViewAny() ? ['Aprobaciones' => ReglaAprobacionResource::getUrl(), 'Parámetros del negocio' => ParametroNegocioResource::getUrl()] : [],
            'aviso' => self::avisoDelAnio(app(RegistroCosasDelAnio::class)->estado())];
    }

    /**
     * MV-192 (reemplaza el bloque «Lo que Gerencia fija cada año» de MV-152 en esta pantalla): lo que falta fijar, por año,
     * y los años que ya tienen todo. Null si no falta nada.
     *
     * @param  list<array{nombre: string, anios: list<array{anio: int, fijada: bool, url: string}>}>  $cosas
     * @return array{faltan: array<int, list<array{nombre: string, url: string}>>, completos: list<int>}|null
     */
    private static function avisoDelAnio(array $cosas): ?array
    {
        $faltan = [];
        $anios = [];
        foreach ($cosas as $c) {
            foreach ($c['anios'] as $a) {
                $anios[$a['anio']] = true;
                if (! $a['fijada']) {
                    $faltan[$a['anio']][] = ['nombre' => self::conArticulo($c['nombre']), 'url' => $a['url']];
                }
            }
        }
        ksort($faltan);

        return $faltan === [] ? null : ['faltan' => $faltan, 'completos' => array_values(array_diff(array_keys($anios), array_keys($faltan)))];
    }

    /** «Metas del año» → «las metas del año»; «Presupuesto de la empresa» → «el presupuesto de la empresa». */
    private static function conArticulo(string $nombre): string
    {
        $primera = mb_strtolower(Str::before($nombre, ' '));
        $articulo = match (true) {
            str_ends_with($primera, 'as') => 'las', str_ends_with($primera, 's') => 'los', str_ends_with($primera, 'a') => 'la', default => 'el',
        };

        return $articulo.' '.Str::lcfirst($nombre);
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
