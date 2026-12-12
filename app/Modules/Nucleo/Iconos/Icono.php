<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Iconos;

/**
 * Observación 21.9 (MV-186): el set único de íconos dibujados en trazo del sistema (rubros de la empresa, partidas de
 * control de un proyecto y lo que venga). Se dibujan con `@include('nucleo::iconos.rubro', ['icono' => …])`: los que
 * existen en Heroicons (el set de Filament) salen de ahí y el resto se dibuja con el mismo trazo (24 px, 1.5).
 * Sin ícono elegido, la billetera: nunca vacío.
 */
enum Icono: string
{
    case Edificio = 'edificio';
    case Herramienta = 'herramienta';
    case Escoba = 'escoba';
    case EscudoCandado = 'escudo-candado';
    case DocumentoSello = 'documento-sello';
    case Rayo = 'rayo';
    case Antena = 'antena';
    case Nube = 'nube';
    case Codigo = 'codigo';
    case Personas = 'personas';
    case Persona = 'persona';
    case Birrete = 'birrete';
    case Medalla = 'medalla';
    case Casco = 'casco';
    case Corazon = 'corazon';
    case Maleta = 'maleta';
    case Surtidor = 'surtidor';
    case AutoHerramienta = 'auto-herramienta';
    case Senal = 'senal';
    case Camion = 'camion';
    case Lapiz = 'lapiz';
    case Gota = 'gota';
    case Laptop = 'laptop';
    case Silla = 'silla';
    case Impresora = 'impresora';
    case Paquete = 'paquete';
    case Caja = 'caja';
    case Maletin = 'maletin';
    case Sello = 'sello';
    case Documento = 'documento';
    case Contrato = 'contrato';
    case Escudo = 'escudo';
    case Banco = 'banco';
    case Porcentaje = 'porcentaje';
    case Megafono = 'megafono';
    case PantallaFlecha = 'pantalla-flecha';
    case Taza = 'taza';
    case Carpeta = 'carpeta';
    case Telefono = 'telefono';
    case Billetera = 'billetera';

    public const self POR_DEFECTO = self::Billetera;

    public static function de(?string $clave): self
    {
        return self::tryFrom((string) $clave) ?? self::POR_DEFECTO;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Edificio => 'Edificio', self::Herramienta => 'Herramienta', self::Escoba => 'Escoba', self::EscudoCandado => 'Escudo con candado',
            self::DocumentoSello => 'Documento con sello', self::Rayo => 'Rayo', self::Antena => 'Antena', self::Nube => 'Nube', self::Codigo => 'Código',
            self::Personas => 'Personas', self::Persona => 'Persona', self::Birrete => 'Birrete', self::Medalla => 'Medalla', self::Casco => 'Casco',
            self::Corazon => 'Corazón', self::Maleta => 'Maleta', self::Surtidor => 'Surtidor', self::AutoHerramienta => 'Auto con herramienta',
            self::Senal => 'Señal', self::Camion => 'Camión', self::Lapiz => 'Lápiz', self::Gota => 'Gota', self::Laptop => 'Laptop', self::Silla => 'Silla',
            self::Impresora => 'Impresora', self::Paquete => 'Paquete', self::Caja => 'Caja', self::Maletin => 'Maletín', self::Sello => 'Sello',
            self::Documento => 'Documento', self::Contrato => 'Contrato', self::Escudo => 'Escudo', self::Banco => 'Banco', self::Porcentaje => 'Porcentaje',
            self::Megafono => 'Megáfono', self::PantallaFlecha => 'Pantalla con flecha', self::Taza => 'Taza', self::Carpeta => 'Carpeta',
            self::Telefono => 'Teléfono', self::Billetera => 'Billetera',
        };
    }

    /** El nombre del ícono en Heroicons (trazo), o null si se dibuja aquí. */
    public function heroicon(): ?string
    {
        return match ($this) {
            self::Edificio => 'building-office-2', self::Herramienta => 'wrench-screwdriver', self::Rayo => 'bolt', self::Antena => 'signal', self::Nube => 'cloud',
            self::Codigo => 'code-bracket', self::Personas => 'user-group', self::Persona => 'user', self::Birrete => 'academic-cap', self::Corazon => 'heart',
            self::Camion => 'truck', self::Lapiz => 'pencil', self::Laptop => 'computer-desktop', self::Impresora => 'printer', self::Paquete => 'cube',
            self::Caja => 'archive-box', self::Maletin => 'briefcase', self::Documento => 'document-text', self::Contrato => 'document-check',
            self::Escudo => 'shield-check', self::Banco => 'building-library', self::Porcentaje => 'receipt-percent', self::Megafono => 'megaphone',
            self::PantallaFlecha => 'presentation-chart-line', self::Carpeta => 'folder', self::Telefono => 'phone', self::Billetera => 'wallet',
            default => null,
        };
    }

    /**
     * Palabras que delatan el ícono en el nombre de un rubro (sugerencia sin IA). Van sin tildes y en minúsculas.
     *
     * @return list<string>
     */
    public function palabras(): array
    {
        return match ($this) {
            self::Edificio => ['alquiler', 'local', 'oficina', 'sede', 'inmueble', 'arrendamiento'],
            self::Herramienta => ['mantenimiento', 'reparacion', 'arreglo', 'herramienta'],
            self::Escoba => ['limpieza', 'conserjeria', 'aseo'],
            self::EscudoCandado => ['vigilancia', 'guardiania', 'alarma'],
            self::DocumentoSello => ['arbitrio', 'predial', 'municipal'],
            self::Rayo => ['luz', 'electricidad', 'energia', 'agua'],
            self::Antena => ['internet', 'telefonia', 'telecomunicacion', 'cable'],
            self::Nube => ['nube', 'dominio', 'hosting', 'servidor'],
            self::Codigo => ['software', 'licencia', 'sistema', 'aplicacion'],
            self::Personas => ['remuneracion', 'planilla', 'sueldo', 'personal'],
            self::Persona => ['persona', 'practicante', 'locador'],
            self::Birrete => ['capacitacion', 'curso', 'formacion', 'diplomado'],
            self::Medalla => ['certificacion', 'iso', 'acreditacion'],
            self::Casco => ['seguridad y salud', 'sst', 'epp', 'obra', 'extintor'],
            self::Corazon => ['bienestar', 'salud', 'celebracion', 'aniversario'],
            self::Maleta => ['viatico', 'viaje', 'movilidad', 'pasaje', 'hospedaje'],
            self::Surtidor => ['combustible', 'gasolina', 'diesel', 'petroleo'],
            self::AutoHerramienta => ['vehiculo', 'camioneta', 'taller', 'llanta'],
            self::Senal => ['peaje', 'estacionamiento', 'cochera'],
            self::Camion => ['flete', 'transporte', 'carga'],
            self::Lapiz => ['utiles', 'suministro', 'papeleria'],
            self::Gota => ['limpieza', 'detergente', 'desinfectante'],
            self::Laptop => ['computo', 'periferico', 'computadora', 'laptop', 'equipo'],
            self::Silla => ['mobiliario', 'mueble', 'escritorio', 'silla'],
            self::Impresora => ['impresion', 'fotocopia', 'impresora', 'toner'],
            self::Paquete => ['mensajeria', 'courier', 'envio', 'encomienda'],
            self::Caja => ['material', 'insumo', 'inventario', 'almacen', 'merma'],
            self::Maletin => ['honorario', 'contabilidad', 'legal', 'consultoria', 'asesoria'],
            self::Sello => ['notaria', 'tramite', 'registro'],
            self::Documento => ['tasa', 'licencia de funcionamiento', 'rnp', 'permiso'],
            self::Contrato => ['subcontrato', 'contrato', 'tercero'],
            self::Escudo => ['seguro', 'poliza'],
            self::Banco => ['bancario', 'banco', 'comision', 'itf'],
            self::Porcentaje => ['financiero', 'interes', 'prestamo', 'carta fianza'],
            self::Megafono => ['publicidad', 'feria', 'evento', 'anuncio'],
            self::PantallaFlecha => ['marketing', 'digital', 'redes', 'campana'],
            self::Taza => ['atencion', 'cliente', 'representacion', 'cafe', 'almuerzo'],
            self::Carpeta => ['propuesta', 'licitacion', 'expediente', 'bases'],
            self::Telefono => ['celular', 'movil', 'telefono'],
            self::Billetera => ['otros', 'varios', 'general'],
        };
    }
}
