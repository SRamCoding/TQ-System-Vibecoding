<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Mien;

use App\Modules\Nucleo\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Observación 14.1 (MV-126): lo que Mien muestra además de «Para hoy», aportado por los módulos sin que el núcleo
 * dependa de ellos: los roles de la persona y sus cuatro cifras («Cómo va lo tuyo», Tableros), las alertas de «A
 * vigilar» (Tableros) y las citas de hoy de la línea del día (Actividades).
 */
final class RegistroTableroMien
{
    /** @var (Closure(User): array<string, string>)|null */
    private ?Closure $roles = null;

    /** @var (Closure(User, string): list<array<string, mixed>>)|null */
    private ?Closure $cifras = null;

    /** @var (Closure(User): list<array<string, mixed>>)|null */
    private ?Closure $vigilar = null;

    /** @var (Closure(User): list<array{id: int, hora: string, titulo: string, sub: string, detalle: string, url: string, hecha: bool}>)|null */
    private ?Closure $agenda = null;

    /** MV-136: marcar una cita de hoy como hecha desde «Tu día». @var (Closure(User, int): void)|null */
    private ?Closure $cumplirCita = null;

    public function cifras(Closure $roles, Closure $cifras): void
    {
        $this->roles = $roles;
        $this->cifras = $cifras;
    }

    public function vigilar(Closure $vigilar): void
    {
        $this->vigilar = $vigilar;
    }

    public function agenda(Closure $agenda, ?Closure $cumplir = null): void
    {
        $this->agenda = $agenda;
        $this->cumplirCita = $cumplir;
    }

    public function cumplirCita(User $u, int $id): void
    {
        if ($this->cumplirCita !== null) {
            ($this->cumplirCita)($u, $id);
        }
    }

    /** @return array<string, string> */
    public function rolesDe(User $u): array
    {
        return $this->roles === null ? [] : rescue(fn (): array => ($this->roles)($u), [], true);
    }

    /** El rol de «Cómo va lo tuyo» que la persona eligió la última vez (o el primero que tiene). Mien y su globo usan este. */
    public function rolDe(User $u): ?string
    {
        $roles = $this->rolesDe($u);
        $ultimo = Cache::get('mien.rol.'.$u->id);

        return is_string($ultimo) && isset($roles[$ultimo]) ? $ultimo : (array_key_first($roles) ?: null);
    }

    public function recordarRol(User $u, string $rol): bool
    {
        if (! isset($this->rolesDe($u)[$rol])) {
            return false;
        }
        Cache::forever('mien.rol.'.$u->id, $rol);

        return true;
    }

    /** @return list<array<string, mixed>> */
    public function cifrasDe(User $u, string $rol): array
    {
        return $this->cifras === null ? [] : rescue(fn (): array => ($this->cifras)($u, $rol), [], true);
    }

    /** @return list<array<string, mixed>> */
    public function vigilarDe(User $u): array
    {
        return $this->vigilar === null ? [] : rescue(fn (): array => ($this->vigilar)($u), [], true);
    }

    /** @return list<array<string, string>> */
    public function agendaDe(User $u): array
    {
        return $this->agenda === null ? [] : rescue(fn (): array => ($this->agenda)($u), [], true);
    }
}
