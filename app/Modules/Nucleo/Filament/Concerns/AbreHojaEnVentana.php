<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

/**
 * Observación 22.2 (MV-194): la ficha completa de un registro en una ventana al centro de la pantalla, sobre su lista,
 * con lo de atrás desenfocado (8.7), que se cierra con «×» o Esc y cambia la dirección a `/<lista>/{id}` para poder
 * compartirla y volver con «atrás». Sin panel deslizante y sin doble clic (Contratos y Subcontratos).
 *
 * Uso en la página de la lista (Livewire):
 *  - `use AbreHojaEnVentana;` e implementar `contenidoDeHoja(int $id)` (la vista: su barra con «×» y botones, y la hoja).
 *  - En la vista de la lista: `@include('nucleo::filament.hoja.ventana', $this->ventanaDeHoja())` una vez, y en cada
 *    tarjeta `x-on:click="$dispatch('tq-abrir-hoja', { id: 5 })"`.
 *  - La ruta de la ficha (`/<lista>/{record}`) es una subclase de la lista que en `mount($record)` llama
 *    `$this->abrirHojaAlCargar((int) $record)`: se ve la lista con la ventana ya abierta.
 *  - Los botones de la hoja montan acciones hijas que devuelve `accionesDeHoja()` (`mountAction('penalidad', {...})`):
 *    se abren encima y, al terminar, la hoja vuelve con sus datos al día.
 */
trait AbreHojaEnVentana
{
    /** El registro cuya hoja se abrió al cargar la página desde su dirección propia. */
    public ?int $hojaAlCargar = null;

    /** La vista de la ficha completa del registro: su barra de arriba (con «×», que llama `close()`) y la hoja. */
    abstract protected function contenidoDeHoja(int $id): View;

    /** La dirección de la lista (sin el id), p. ej. `ContratoResource::getUrl('index')` (no `self::getUrl()`: en la subclase de la ficha pide {record}). */
    abstract protected function direccionDeLista(): string;

    public function hojaAction(): Action
    {
        return Action::make('hoja')
            ->modalHeading('')
            ->modalWidth(Width::SixExtraLarge)
            ->extraModalWindowAttributes(['class' => 'tq-ventana-hoja'])
            ->modalContent(fn (array $arguments): View => $this->contenidoDeHoja((int) ($arguments['id'] ?? 0)))
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->registerModalActions($this->accionesDeHoja());
    }

    /**
     * Los botones de la hoja: acciones hijas de la ventana (Filament busca la acción hija entre las de su madre), que
     * la hoja monta con `wire:click="mountAction('nombre', { … })"`. Se abren encima y, al terminar, la hoja vuelve.
     *
     * @return list<Action>
     */
    protected function accionesDeHoja(): array
    {
        return [];
    }

    protected function abrirHojaAlCargar(int $id): void
    {
        $this->hojaAlCargar = $id;
        $this->defaultAction = 'hoja';
        $this->defaultActionArguments = ['id' => $id];
    }

    /**
     * Lo que necesita `nucleo::filament.hoja.ventana`: la ruta de la lista y el prefijo de las fichas (`/contratos/`).
     *
     * @return array{lista: string, base: string, abierta: ?int}
     */
    public function ventanaDeHoja(): array
    {
        $lista = rtrim((string) (parse_url($this->direccionDeLista(), PHP_URL_PATH) ?: '/'), '/');

        return ['lista' => $lista === '' ? '/' : $lista, 'base' => $lista.'/', 'abierta' => $this->hojaAlCargar];
    }
}
