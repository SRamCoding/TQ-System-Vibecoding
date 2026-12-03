<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\Resaltar;
use App\Modules\Nucleo\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Observación 15.7 (MV-134): el buscador de la barra de arriba, al lado de la campana. Clic, Ctrl + K (Cmd + K) o «/»
 * abren una ventana centrada con el campo grande; busca mientras se escribe en todo lo que cada módulo registró
 * (RegistroBuscador), agrupado por tipo, con lo encontrado resaltado. Vacío: lo último que buscó y abrió la persona.
 * Flechas para moverse, Enter abre, Ctrl + Enter en otra pestaña, Esc cierra.
 */
final class BuscadorGeneral extends Component
{
    public string $q = '';

    /** «Ver todos» de un grupo: solo ese tipo, con más resultados. */
    public ?string $tipo = null;

    public function updatedQ(): void
    {
        $this->tipo = null;
    }

    public function verTodos(?string $tipo): void
    {
        $this->tipo = $tipo;
    }

    /** @param  array{titulo: string, contexto: string, url: string, icono: string}  $item */
    public function recordar(array $item): void
    {
        $u = auth()->user();
        if ($u instanceof User) {
            app(RegistroBuscador::class)->recordar($u, $this->q, ['titulo' => (string) $item['titulo'], 'contexto' => (string) $item['contexto'], 'url' => (string) $item['url'], 'icono' => (string) $item['icono']]);
        }
    }

    public function render(): View
    {
        $u = auth()->user();
        $registro = app(RegistroBuscador::class);
        $grupos = $u instanceof User ? $registro->buscar($u, $this->q, $this->tipo) : [];
        foreach ($grupos as &$g) {
            foreach ($g['items'] as &$i) {
                $i['tituloHtml'] = Resaltar::en($i['titulo'], $this->q, 'tq-bg-marca');
                $i['contextoHtml'] = Resaltar::en($i['contexto'], $this->q, 'tq-bg-marca');
            }
        }
        unset($g, $i);

        return view('nucleo::filament.buscador-general', [
            'grupos' => $grupos,
            'recientes' => $u instanceof User && mb_strlen(trim($this->q)) < 2 ? $registro->recientes($u) : null,
        ]);
    }
}
