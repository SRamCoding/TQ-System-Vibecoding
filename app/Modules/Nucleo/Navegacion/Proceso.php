<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Navegacion;

/**
 * Las 11 cajas del inicio (MV-016), una por proceso, más la de Mien. Cada una agrupa pantallas que ya existen (las
 * cajas que registra cada módulo, aquí llamadas «cajas internas»): este enum es el único lugar donde se decide qué
 * pantalla va en qué proceso, en qué orden y con qué nombre. Un módulo registra su caja como siempre; si no está en
 * ningún proceso, no aparece en el inicio.
 *
 * Al abrir un proceso se ve su portada, con sus cajas internas (MV-020); dentro de una pantalla interna, pestañas con
 * sus hermanas y la miga «Proceso › Pantalla».
 */
enum Proceso: string
{
    case Mien = 'mien';
    case Techquk = 'techquk';
    case ConseguirNegocio = 'conseguir-negocio';
    case GerenciaProyectos = 'gerencia-proyectos';
    case Abastecer = 'abastecer';
    case FacturacionCobranza = 'facturacion-cobranza';
    case Postventa = 'postventa';
    case PresupuestarCotizar = 'presupuestar-cotizar';
    case Finanzas = 'finanzas';
    case Personas = 'personas';
    case Directorio = 'directorio';
    case Sistema = 'sistema';

    public function nombre(): string
    {
        return match ($this) {
            self::Mien => 'Mien',
            self::Techquk => 'Techquk',
            self::ConseguirNegocio => 'Conseguir el negocio',
            self::GerenciaProyectos => 'Gerencia de proyectos',
            self::Abastecer => 'Abastecer',
            self::FacturacionCobranza => 'Facturación y cobranza',
            self::Postventa => 'Postventa',
            self::PresupuestarCotizar => 'Presupuestar y cotizar',
            self::Finanzas => 'Finanzas',
            // Observación 19.1 (MV-167): «Personas» se confundía con «Personas y empresas».
            self::Personas => 'Recursos humanos',
            self::Directorio => 'Directorio y catálogos',
            self::Sistema => 'Sistema',
        };
    }

    public function franja(): Franja
    {
        return match ($this) {
            self::Mien => Franja::Personal,
            self::Techquk => Franja::Estrategicos,
            self::ConseguirNegocio, self::GerenciaProyectos, self::Abastecer, self::FacturacionCobranza, self::Postventa => Franja::Misionales,
            self::PresupuestarCotizar, self::Finanzas, self::Personas, self::Directorio => Franja::Apoyo,
            self::Sistema => Franja::Plataforma,
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::Mien => 'heroicon-o-star',
            self::Techquk => 'tq-logo-techquk', // MV-053: el símbolo de Techquk
            self::ConseguirNegocio => 'tq-montana-bandera', // MV-030: la montaña con la bandera en la cima
            self::GerenciaProyectos => 'tq-reloj-moneda-barras', // MV-054: plazo, costo y avance
            self::Abastecer => 'heroicon-o-truck',
            self::FacturacionCobranza => 'heroicon-o-currency-dollar',
            self::Postventa => 'tq-rompecabezas-flecha', // MV-031: el rompecabezas armado y la flecha que sigue
            self::PresupuestarCotizar => 'heroicon-o-clipboard-document-check',
            self::Finanzas => 'heroicon-o-wallet',
            self::Personas => 'tq-hombre-mujer', // MV-208: un hombre y una mujer, uno al lado del otro
            self::Directorio => 'heroicon-o-book-open',
            self::Sistema => 'heroicon-o-cog-8-tooth',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Mien => 'Cómo va tu trabajo de un vistazo: tus pendientes, tus aprobaciones y el tablero de tu rol.',
            self::Techquk => 'Cuánto se ganó, el presupuesto de la empresa, lo aprendido y las reglas del negocio',
            self::ConseguirNegocio => 'Oportunidades, convocatorias del SEACE y marketing',
            self::GerenciaProyectos => 'Contratos, subcontratos, proyectos, personal asignado y tareo',
            self::Abastecer => 'Requerimientos, órdenes, almacén y herramientas',
            self::FacturacionCobranza => 'Valorizaciones, facturas emitidas y cobranzas',
            self::Postventa => 'Tickets, series y suscripciones',
            self::PresupuestarCotizar => 'Presupuestos y cotizaciones',
            self::Finanzas => 'Por pagar, caja y bancos, fondos, servicios recurrentes y lo del contador',
            self::Personas => 'Demanda y selección, personal y remuneraciones',
            self::Directorio => 'Personas y empresas, productos, listas y organigrama',
            self::Sistema => 'Usuarios, configuración, solicitudes de permiso y tickets de ayuda',
        };
    }

    /**
     * MV-035: la frase de su portada, una línea en el color de su franja. Esta es la propuesta; la que se muestra es la del
     * parámetro `procesos.frase_<clave>` (Configuración), que se puede cambiar sin tocar el código.
     */
    public function frase(): string
    {
        return match ($this) {
            self::Mien => 'Lo tuyo, de un vistazo.',
            self::Techquk => 'Así va Techquk.',
            self::ConseguirNegocio => '¡Vamos por esas oportunidades!',
            self::GerenciaProyectos => 'Cada proyecto, bajo control.',
            self::Abastecer => 'Lo que la obra necesita, a tiempo.',
            self::FacturacionCobranza => 'Lo trabajado, cobrado.',
            self::Postventa => 'El cliente sigue siendo nuestro.',
            self::PresupuestarCotizar => 'Números claros, ofertas que ganan.',
            self::Finanzas => 'La caja en orden.',
            self::Personas => 'La gente correcta en cada obra.',
            self::Directorio => 'Todo en su sitio.',
            self::Sistema => 'Lo que hace funcionar todo.',
        };
    }

    /** El nombre del parámetro con su frase. */
    public function parametroFrase(): string
    {
        return 'procesos.frase_'.str_replace('-', '_', $this->value);
    }

    public function animacion(): AnimacionCaja
    {
        return match ($this) {
            self::Mien => AnimacionCaja::Camara,
            self::Directorio => AnimacionCaja::Apreton,
            self::Sistema => AnimacionCaja::Rueda,
            default => AnimacionCaja::Pulso,
        };
    }

    /**
     * Las cajas internas del proceso, por su clave, en su orden; con nombre, el que se muestra en vez del que registró
     * su módulo (MV-016 dice los nombres exactos).
     *
     * @return array<string, string|null>
     */
    public function cajas(): array
    {
        return match ($this) {
            self::Mien => ['mien' => null],
            // MV-138: «Metas del año» es nueva. MV-139: «Así va Techquk» abre el proceso; MV-151: va al medio (MV-162: sin
            // «¿Cuánto se ganó?», que pasó a ser su sección «Margen por proyecto»).
            self::Techquk => ['metas' => 'Metas del año', 'presupuesto-empresa' => 'Presupuesto de la empresa', 'asi-va-techquk' => 'Así va Techquk', 'lo-aprendido' => 'Lo aprendido', 'reglas-negocio' => 'Reglas del negocio'],
            // MV-035: el orden original, con Oportunidades al centro.
            self::ConseguirNegocio => ['convocatorias' => 'Convocatorias del SEACE', 'oportunidades' => 'Oportunidades', 'campanias' => 'Marketing'],
            // MV-068: Proyectos al centro; a la izquierda lo contractual, a la derecha lo de las personas.
            self::GerenciaProyectos => ['contratos' => 'Contratos', 'subcontratos' => 'Subcontratos', 'proyectos' => 'Proyectos', 'asignacion' => 'Personal en proyectos'],
            self::Abastecer => ['requerimientos' => 'Requerimientos', 'ordenes' => 'Órdenes', 'almacen' => 'Almacén', 'acuerdos-precio' => 'Acuerdos de precio'],
            self::FacturacionCobranza => ['valorizaciones' => 'Valorizaciones', 'facturas-emitidas' => 'Facturas emitidas', 'cobranzas' => 'Cobranzas', 'conciliacion' => 'Conciliación bancaria'],
            self::Postventa => ['postventa' => 'Tickets y series', 'mantenimiento' => 'Mantenimiento preventivo', 'campo' => 'En campo', 'servicio-postventa' => 'Servicio y costo', 'suscripciones' => 'Suscripciones'],
            self::PresupuestarCotizar => ['presupuestos' => 'Presupuestos', 'cotizaciones' => 'Cotizaciones'],
            self::Finanzas => ['por-pagar' => 'Por pagar', 'caja-bancos' => 'Caja y bancos', 'fondos' => 'Fondos y rendiciones', 'servicios-recurrentes' => 'Servicios recurrentes', 'exportar-contador' => 'Para el contador'],
            self::Personas => ['vacantes' => 'Demanda y selección', 'personal' => 'Personal', 'remuneraciones' => 'Remuneraciones'],
            self::Directorio => ['personas' => 'Personas y empresas', 'catalogo' => 'Catálogo de productos', 'listas' => 'Listas', 'organigrama' => 'Organigrama'],
            self::Sistema => ['usuarios' => 'Usuarios', 'configuracion' => 'Configuración', 'solicitudes-permiso' => 'Solicitudes de permiso', 'tickets-ayuda' => 'Tickets de ayuda'],
        };
    }

    /**
     * Pantallas sin caja propia que viven dentro de otra (MV-023): su ruta cuenta como la de esa caja para las pestañas y
     * la miga. `/leads` y `/licitaciones` llevan a Oportunidades con su filtro (MV-074) y la ficha de la licitación vive ahí.
     *
     * @return array<string, string> prefijo de ruta => clave de la caja
     */
    public static function rutasDentroDe(): array
    {
        // El tareo es la segunda pestaña de «Personal en proyectos»: dentro de él se ve la barra de Gerencia de proyectos.
        // MV-124: la planilla es la segunda pestaña de «Fichas laborales».
        // MV-226: Listas es una sola pantalla (`/listas` lleva a ella).
        // MV-217: el plan de compras se abre desde Requerimientos y cuenta como suyo.
        return ['/leads' => 'oportunidades', '/licitaciones' => 'oportunidades', '/tareo' => 'asignacion', '/plan-compras' => 'requerimientos', '/listas/catalogos' => 'listas'];
    }

    public function url(): string
    {
        return $this === self::Mien ? '/mien' : '/procesos/'.$this->value;
    }

    /**
     * MV-139: la caja que abre el proceso si no es la del medio (MV-151: la de Techquk va al medio, centrada aunque la barra se parta). Regla: un proceso no tiene portada con contenido
     * propio; lo que mostraría va en una caja (la primera, si es su resumen), para que nunca se pierda al navegar.
     */
    public function cajaInicial(): ?string
    {
        return $this === self::Techquk ? 'asi-va-techquk' : null;
    }
}
