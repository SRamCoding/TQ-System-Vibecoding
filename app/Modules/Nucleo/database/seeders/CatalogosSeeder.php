<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\database\seeders;

use App\Modules\Nucleo\Enums\Catalogo;
use App\Modules\Nucleo\Enums\IconoAplicacion;
use App\Modules\Nucleo\Enums\IconoRed;
use App\Modules\Nucleo\Enums\OrigenUbigeo;
use App\Modules\Nucleo\Enums\ProgramaEscritorio;
use App\Modules\Nucleo\Models\Aplicacion;
use App\Modules\Nucleo\Models\CanalLead;
use App\Modules\Nucleo\Models\CategoriaFrase;
use App\Modules\Nucleo\Models\CentroCosto;
use App\Modules\Nucleo\Models\FormaPago;
use App\Modules\Nucleo\Models\LineaSolucion;
use App\Modules\Nucleo\Models\Moneda;
use App\Modules\Nucleo\Models\MotivoNoPago;
use App\Modules\Nucleo\Models\NivelGobierno;
use App\Modules\Nucleo\Models\OrigenComercial;
use App\Modules\Nucleo\Models\RedSocial;
use App\Modules\Nucleo\Models\RolParty;
use App\Modules\Nucleo\Models\Rubro;
use App\Modules\Nucleo\Models\TipoAdjunto;
use App\Modules\Nucleo\Models\TipoDocumento;
use App\Modules\Nucleo\Models\TipoDocumentoIdentidad;
use App\Modules\Nucleo\Models\TipoGestion;
use App\Modules\Nucleo\Models\TipoPenalidad;
use App\Modules\Nucleo\Models\TipoTrabajo;
use App\Modules\Nucleo\Models\Ubigeo;
use App\Modules\Nucleo\Models\UnidadMedida;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Services\IconosAplicacionService;
use App\Modules\Nucleo\Ubigeos\PadronUbigeos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos maestros de M5 (plan 1.2, D8), los catálogos de identidad de M1 (plan 1.3, D3) y las redes sociales (plan 1.4o) y las aplicaciones del panel (plan 1.4p). Corre en todo ambiente y se puede repetir: busca por `codigo`.
 *
 * Solo crea lo que falta y nunca pisa lo que alguien editó desde la pantalla (plan 1.2b, E9), tampoco en
 * las listas oficiales de SUNAT e ISO. Ubigeos: crea los que faltan; los actualiza la acción de la
 * pantalla contra el INEI.
 *
 * Solo datos públicos o de las notas del DBML; ninguno de la empresa (regla 10). CUBSO no se carga.
 */
final class CatalogosSeeder extends Seeder
{
    public function run(PadronUbigeos $padron): void
    {
        DB::transaction(function () use ($padron): void {
            $this->crearFaltantes(Moneda::class, [
                ['codigo' => 'PEN', 'nombre' => 'Sol', 'simbolo' => 'S/', 'decimales' => 2],
                ['codigo' => 'USD', 'nombre' => 'Dólar estadounidense', 'simbolo' => 'US$', 'decimales' => 2],
            ]);

            // Los cinco del v4 (parte 1), por confirmar con Contabilidad (pendiente «Centros de costo»; plan 1.9, D2).
            $this->crearFaltantes(CentroCosto::class, [
                ['codigo' => 'ADM', 'nombre' => 'Administración'],
                ['codigo' => 'COM', 'nombre' => 'Comercial'],
                ['codigo' => 'OPE', 'nombre' => 'Operaciones'],
                ['codigo' => 'SUM', 'nombre' => 'Suministro'],
                ['codigo' => 'RRHH', 'nombre' => 'Recursos humanos'],
            ]);

            // Catálogo 01 de SUNAT. El signo dice si suma o resta en la cuenta corriente.
            $this->crearFaltantes(TipoDocumento::class, [
                ['codigo' => '01', 'nombre' => 'Factura', 'es_electronico' => true, 'afecta_cuenta_corriente' => true, 'signo' => 1],
                ['codigo' => '02', 'nombre' => 'Recibo por honorarios', 'es_electronico' => true, 'afecta_cuenta_corriente' => true, 'signo' => 1],
                ['codigo' => '03', 'nombre' => 'Boleta de venta', 'es_electronico' => true, 'afecta_cuenta_corriente' => true, 'signo' => 1],
                ['codigo' => '07', 'nombre' => 'Nota de crédito', 'es_electronico' => true, 'afecta_cuenta_corriente' => true, 'signo' => -1],
                ['codigo' => '08', 'nombre' => 'Nota de débito', 'es_electronico' => true, 'afecta_cuenta_corriente' => true, 'signo' => 1],
                ['codigo' => '09', 'nombre' => 'Guía de remisión remitente', 'es_electronico' => true, 'afecta_cuenta_corriente' => false, 'signo' => 1],
            ]);

            // Códigos del catálogo 03 de SUNAT (van en el comprobante electrónico).
            $this->crearFaltantes(UnidadMedida::class, [
                ['codigo' => 'NIU', 'nombre' => 'Unidad', 'abreviatura' => 'und', 'permite_decimales' => false],
                ['codigo' => 'ZZ', 'nombre' => 'Servicio', 'abreviatura' => 'serv', 'permite_decimales' => false],
                ['codigo' => 'MTR', 'nombre' => 'Metro', 'abreviatura' => 'm', 'permite_decimales' => true],
                ['codigo' => 'MTK', 'nombre' => 'Metro cuadrado', 'abreviatura' => 'm²', 'permite_decimales' => true],
                ['codigo' => 'MTQ', 'nombre' => 'Metro cúbico', 'abreviatura' => 'm³', 'permite_decimales' => true],
                ['codigo' => 'KGM', 'nombre' => 'Kilogramo', 'abreviatura' => 'kg', 'permite_decimales' => true],
                ['codigo' => 'LTR', 'nombre' => 'Litro', 'abreviatura' => 'l', 'permite_decimales' => true],
                ['codigo' => 'HUR', 'nombre' => 'Hora', 'abreviatura' => 'h', 'permite_decimales' => true],
                ['codigo' => 'DAY', 'nombre' => 'Día', 'abreviatura' => 'día', 'permite_decimales' => false],
                ['codigo' => 'MON', 'nombre' => 'Mes', 'abreviatura' => 'mes', 'permite_decimales' => false],
                ['codigo' => 'BX', 'nombre' => 'Caja', 'abreviatura' => 'cja', 'permite_decimales' => false],
                ['codigo' => 'PK', 'nombre' => 'Paquete', 'abreviatura' => 'paq', 'permite_decimales' => false],
                ['codigo' => 'RO', 'nombre' => 'Rollo', 'abreviatura' => 'rll', 'permite_decimales' => false],
                ['codigo' => 'SET', 'nombre' => 'Juego', 'abreviatura' => 'jgo', 'permite_decimales' => false],
                ['codigo' => 'PR', 'nombre' => 'Par', 'abreviatura' => 'par', 'permite_decimales' => false],
                // Plan 2.9: la del presupuesto («glb»). No es de SUNAT: se factura como ZZ (servicio).
                ['codigo' => 'GLB', 'nombre' => 'Global', 'abreviatura' => 'glb', 'permite_decimales' => false, 'codigo_sunat' => 'ZZ'],
            ]);

            $this->crearFaltantes(FormaPago::class, [
                ['codigo' => 'CONTADO', 'nombre' => 'Contado', 'dias' => null],
                ['codigo' => 'CREDITO_30', 'nombre' => 'Crédito a 30 días', 'dias' => 30],
                ['codigo' => 'CREDITO_60', 'nombre' => 'Crédito a 60 días', 'dias' => 60],
            ]);

            // Observación 22.3 (MV-195): el catálogo amplio, con su ícono de trazo y siempre «Otra».
            $this->lineasSolucion();

            // Plan 2.20a, N3: los del diseño del CRM y las convocatorias privadas (mapa, «Licitaciones privadas»). Sin «Otro».
            $this->crearFaltantes(OrigenComercial::class, [
                ['codigo' => 'CONVOCATORIA_PUBLICA', 'nombre' => 'Convocatoria pública'],
                ['codigo' => 'CONVOCATORIA_PRIVADA', 'nombre' => 'Convocatoria privada'],
                ['codigo' => 'REFERENCIA', 'nombre' => 'Referencia'],
                ['codigo' => 'FERIA', 'nombre' => 'Feria'],
                ['codigo' => 'SITIO_WEB', 'nombre' => 'Sitio web'],
                ['codigo' => 'VISITA_FRIO', 'nombre' => 'Visita en frío'],
                // Plan 2.0, D5: con detalle obligatorio en el registro que lo usa.
                ['codigo' => 'OTRO', 'nombre' => 'Otro'],
            ]);

            // Observación 9.3: los canales por los que llega un lead, con su ícono (el código es el del ícono).
            $this->crearFaltantes(CanalLead::class, array_map(fn (string $codigo, string $nombre): array => ['codigo' => $codigo, 'nombre' => $nombre, 'icono' => $codigo], ...[array_keys($c = [
                'sitio_web' => 'Página web', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn',
                'referido' => 'Referido', 'feria' => 'Feria o evento', 'llamada' => 'Llamada', 'correo' => 'Correo', 'otro' => 'Otro',
            ]), array_values($c)]));

            // MV-227: lo que se anota al cobrar.
            foreach ([TipoGestion::class => TipoGestion::INICIALES, MotivoNoPago::class => MotivoNoPago::INICIALES] as $modelo => $iniciales) {
                $this->crearFaltantes($modelo, array_map(fn (string $c, string $n): array => ['codigo' => $c, 'nombre' => $n], array_keys($iniciales), array_values($iniciales)));
            }

            $this->crearFaltantes(NivelGobierno::class, [
                ['codigo' => 'LOCAL', 'nombre' => 'Gobierno local'],
                ['codigo' => 'REGIONAL', 'nombre' => 'Gobierno regional'],
                ['codigo' => 'NACIONAL', 'nombre' => 'Gobierno nacional'],
            ]);

            // Las 21 secciones de la CIIU Rev. 4 (`database/data/rubros-ciiu.php`); el catálogo es cerrado.
            $this->crearFaltantes(Rubro::class, array_map(
                fn (string $letra, array $nombres): array => ['codigo' => $letra, 'nombre' => $nombres[0]],
                array_keys(Catalogo::datosCiiu()),
                Catalogo::datosCiiu(),
            ));

            $this->crearFaltantes(TipoPenalidad::class, [
                ['codigo' => 'MORA', 'nombre' => 'Mora'],
                ['codigo' => 'INCUMPLIMIENTO', 'nombre' => 'Incumplimiento parcial'],
                ['codigo' => 'RESOLUCION', 'nombre' => 'Resolución'],
            ]);

            // Ninguno se factura por defecto hasta que Jefatura de Desarrollo lo defina (pendientes.md).
            $this->crearFaltantes(TipoTrabajo::class, [
                ['codigo' => 'DESARROLLO', 'nombre' => 'Desarrollo', 'es_facturable_default' => false],
                ['codigo' => 'ANALISIS', 'nombre' => 'Análisis', 'es_facturable_default' => false],
                ['codigo' => 'PRUEBAS', 'nombre' => 'Pruebas', 'es_facturable_default' => false],
                ['codigo' => 'SOPORTE', 'nombre' => 'Soporte', 'es_facturable_default' => false],
                ['codigo' => 'REUNION', 'nombre' => 'Reunión', 'es_facturable_default' => false],
            ]);

            // Catálogo 06 de SUNAT. DNI y RUC tienen longitud fija y los usa el código (Catalogo::codigosDelSistema()).
            $this->crearFaltantes(TipoDocumentoIdentidad::class, [
                ['codigo' => '0', 'nombre' => 'Doc. tributario de no domiciliado sin RUC', 'longitud' => null],
                ['codigo' => '1', 'nombre' => 'DNI', 'longitud' => 8],
                ['codigo' => '4', 'nombre' => 'Carné de extranjería', 'longitud' => null],
                ['codigo' => '6', 'nombre' => 'RUC', 'longitud' => 11],
                ['codigo' => '7', 'nombre' => 'Pasaporte', 'longitud' => null],
            ]);

            // Plan 1.4o, D1. Los dominios incluyen los cortos que comparte la propia red (`youtu.be`, `fb.com`).
            $this->crearFaltantes(RedSocial::class, [
                ['codigo' => 'linkedin', 'nombre' => 'LinkedIn', 'dominios' => 'linkedin.com', 'icono' => IconoRed::Linkedin],
                ['codigo' => 'facebook', 'nombre' => 'Facebook', 'dominios' => 'facebook.com,fb.com', 'icono' => IconoRed::Facebook],
                ['codigo' => 'instagram', 'nombre' => 'Instagram', 'dominios' => 'instagram.com', 'icono' => IconoRed::Instagram],
                ['codigo' => 'tiktok', 'nombre' => 'TikTok', 'dominios' => 'tiktok.com', 'icono' => IconoRed::Tiktok],
                ['codigo' => 'youtube', 'nombre' => 'YouTube', 'dominios' => 'youtube.com,youtu.be', 'icono' => IconoRed::Youtube],
                ['codigo' => 'x', 'nombre' => 'X (Twitter)', 'dominios' => 'x.com,twitter.com', 'icono' => IconoRed::X],
                ['codigo' => 'sitio_web', 'nombre' => 'Sitio web', 'dominios' => null, 'icono' => IconoRed::SitioWeb],
                // Plan 2.0, D5: una red que no está en la lista; quien la elige escribe cuál es.
                ['codigo' => 'otra', 'nombre' => 'Otra red', 'dominios' => null, 'icono' => IconoRed::Enlace],
            ]);

            // Plan 1.4z, D9: el tipo de adjunto del ícono subido de una aplicación (solo PNG o WEBP, hasta 1 MB). Plan 1.15,
            // D2: el logo de una ficha de Personas y empresas; el de Techquk sale en los documentos.
            $this->crearFaltantes(TipoAdjunto::class, [
                ['codigo' => IconosAplicacionService::TIPO, 'nombre' => 'Ícono de aplicación', 'documento_type' => 'aplicacion', 'extensiones' => 'png,webp', 'tamano_maximo_mb' => 1],
                ['codigo' => EmpresaService::TIPO_LOGO, 'nombre' => 'Logo', 'documento_type' => 'party', 'extensiones' => 'png,jpg,jpeg,webp', 'tamano_maximo_mb' => 2],
            ]);
            // Plan 1.4p, D5 y D6, y plan 1.4x, D4: la versión web, en este orden. Las 3 primeras son las principales de
            // quien todavía no eligió las suyas. Plan 1.4z, D6: su programa de escritorio viene al crearlas; en una base que
            // ya las tenía, lo puso una sola vez la migración `2026_10_30_000001` (la semilla no lo vuelve a poner si
            // administración lo quitó).
            $this->reordenarAplicacionesDeFabrica();
            $this->crearFaltantes(Aplicacion::class, [
                ['codigo' => 'claude', 'nombre' => 'Claude', 'enlace' => 'https://claude.ai', 'icono' => IconoAplicacion::Claude, 'orden' => 1, 'escritorio' => ProgramaEscritorio::Claude],
                ['codigo' => 'excel', 'nombre' => 'Excel', 'enlace' => 'https://www.office.com/launch/excel', 'icono' => IconoAplicacion::Excel, 'orden' => 2, 'escritorio' => ProgramaEscritorio::Excel],
                ['codigo' => 'whatsapp', 'nombre' => 'WhatsApp', 'enlace' => 'https://web.whatsapp.com', 'icono' => IconoAplicacion::Whatsapp, 'orden' => 3, 'escritorio' => ProgramaEscritorio::Whatsapp],
                ['codigo' => 'word', 'nombre' => 'Word', 'enlace' => 'https://www.office.com/launch/word', 'icono' => IconoAplicacion::Word, 'orden' => 4, 'escritorio' => ProgramaEscritorio::Word],
                ['codigo' => 'powerpoint', 'nombre' => 'PowerPoint', 'enlace' => 'https://www.office.com/launch/powerpoint', 'icono' => IconoAplicacion::Powerpoint, 'orden' => 5, 'escritorio' => ProgramaEscritorio::Powerpoint],
                ['codigo' => 'outlook', 'nombre' => 'Outlook', 'enlace' => 'https://outlook.office.com/mail', 'icono' => IconoAplicacion::Outlook, 'orden' => 6, 'escritorio' => ProgramaEscritorio::Outlook],
                ['codigo' => 'onedrive', 'nombre' => 'OneDrive', 'enlace' => 'https://www.office.com/launch/onedrive', 'icono' => IconoAplicacion::Onedrive, 'orden' => 7],
                ['codigo' => 'google_drive', 'nombre' => 'Google Drive', 'enlace' => 'https://drive.google.com', 'icono' => IconoAplicacion::GoogleDrive, 'orden' => 8],
                ['codigo' => 'linkedin', 'nombre' => 'LinkedIn', 'enlace' => 'https://www.linkedin.com', 'icono' => IconoAplicacion::Linkedin, 'orden' => 9],
                ['codigo' => 'gmail', 'nombre' => 'Gmail', 'enlace' => 'https://mail.google.com', 'icono' => IconoAplicacion::Gmail, 'orden' => 10],
                // Plan 1.4z, D5. Excalidraw guarda lo dibujado en ese navegador, salvo que se exporte.
                ['codigo' => 'teams', 'nombre' => 'Teams', 'enlace' => 'https://teams.microsoft.com', 'icono' => IconoAplicacion::Teams, 'orden' => 11, 'escritorio' => ProgramaEscritorio::Teams],
                ['codigo' => 'google_meet', 'nombre' => 'Google Meet', 'enlace' => 'https://meet.google.com', 'icono' => IconoAplicacion::GoogleMeet, 'orden' => 12],
                // Whiteboard salió el 2026-10-30 (migración `2026_10_30_000002`): Techquk usa otra pizarra.
                ['codigo' => 'excalidraw', 'nombre' => 'Excalidraw', 'enlace' => 'https://excalidraw.com', 'icono' => IconoAplicacion::Excalidraw, 'orden' => 14],
            ]);

            $this->crearFaltantes(RolParty::class, [
                ['codigo' => 'cliente', 'nombre' => 'Cliente', 'descripcion' => 'Hay relación comercial: cuenta, cotizaciones o contratos.'],
                ['codigo' => 'proveedor', 'nombre' => 'Proveedor', 'descripcion' => 'Se le compra o se le contrata.'],
                ['codigo' => 'aliado', 'nombre' => 'Aliado', 'descripcion' => 'Socio comercial o de consorcio.'],
                ['codigo' => 'entidad', 'nombre' => 'Entidad pública', 'descripcion' => 'Organismo que contrata por el Estado, aunque nunca se le haya vendido.'],
                ['codigo' => 'colaborador', 'nombre' => 'Colaborador', 'descripcion' => 'Trabaja para la empresa.'],
                ['codigo' => 'banco', 'nombre' => 'Banco', 'descripcion' => 'Entidad financiera de las cuentas bancarias.'],
                // Plan 2.21, D4: se asigna solo al registrar la ficha como competidor de una oportunidad.
                ['codigo' => 'competidor', 'nombre' => 'Competidor', 'descripcion' => 'Compite con la empresa por una oportunidad.'],
            ]);

            // Plan 1.4b, D1a: las categorías de las frases del saludo. Las frases las siembra FrasesSaludoSeeder.
            $this->crearFaltantes(CategoriaFrase::class, [
                ['codigo' => 'propias', 'nombre' => 'Frases propias'],
                ['codigo' => 'autores', 'nombre' => 'Citas de autores'],
                ['codigo' => 'refranes', 'nombre' => 'Refranes'],
                ['codigo' => 'versiculos', 'nombre' => 'Versículos de la Biblia'],
            ]);

            $this->ubigeos($padron);
        });
    }

    /**
     * Observación 22.3 (MV-195): lo que un integrador tecnológico le vende al Estado en Perú. Quedan activas las que usa
     * la demo (y «Otra», del sistema); las demás, listas para activar. Las cuatro de antes toman su nombre nuevo solo si
     * nadie las cambió, y el ícono se pone solo a las que no tienen (lo subido desde la pantalla manda). «Domótica» queda
     * sin ícono para ver el genérico.
     */
    private function lineasSolucion(): void
    {
        $renombres = ['REDES' => ['Redes', 'Redes y cableado'], 'DATACENTER' => ['Data center', 'Centro de datos'], 'SOFTWARE' => ['Software', 'Software y sistemas']];

        foreach ($renombres as $codigo => [$viejo, $nuevo]) {
            $linea = LineaSolucion::query()->where('codigo', $codigo)->where('nombre', $viejo)->first();

            if ($linea !== null) {
                $linea->nombre = $nuevo;
                $linea->version++;
                $linea->save();
            }
        }

        $trazo = fn (string $dibujo): string => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">'.$dibujo.'</svg>';

        // [código, nombre, activa, archivo, dibujo]
        $lineas = [
            ['VIDEOVIGILANCIA', 'Videovigilancia', true, 'camara.svg', '<path d="M3 7h11l3 3v3l-3 3H3z"/><circle cx="8" cy="11.5" r="2"/><path d="M17 11.5h4M6 16v4M3 20h6"/>'],
            ['CONTROL_ACCESOS', 'Control de acceso', false, 'acceso.svg', '<rect x="5" y="3" width="14" height="18" rx="2"/><circle cx="12" cy="10" r="3"/><path d="M8 17h8"/>'],
            ['DETECCION_INCENDIOS', 'Detección de incendios y alarmas', false, 'incendio.svg', '<path d="M12 3c1 3 5 5 5 10a5 5 0 0 1-10 0c0-3 2-4 2-6 1 1 2 2 2 3 1-2 1-4 1-7z"/>'],
            ['REDES', 'Redes y cableado', true, 'redes.svg', '<rect x="3" y="4" width="18" height="6" rx="1.5"/><rect x="3" y="14" width="18" height="6" rx="1.5"/><path d="M7 7h.01M7 17h.01M12 10v4"/>'],
            ['ENLACES', 'Telecomunicaciones y radio', false, 'telecom.svg', '<path d="M12 12v9M8 21h8"/><circle cx="12" cy="10" r="2"/><path d="M7.8 5.8a6 6 0 0 0 0 8.4M16.2 5.8a6 6 0 0 1 0 8.4M5 3a10 10 0 0 0 0 14M19 3a10 10 0 0 1 0 14"/>'],
            ['COMPUTO', 'Cómputo y servidores', true, 'computo.svg', '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/>'],
            ['DATACENTER', 'Centro de datos', true, 'centro-datos.svg', '<ellipse cx="12" cy="5" rx="7" ry="2.5"/><path d="M5 5v14c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5V5M5 12c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5"/>'],
            ['ENERGIA', 'Energía (UPS y eléctrico)', true, 'energia.svg', '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>'],
            ['AUDIO_VIDEO', 'Audio y video', false, 'audio.svg', '<path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16 9a4 4 0 0 1 0 6M19 6a8 8 0 0 1 0 12"/>'],
            ['SOFTWARE', 'Software y sistemas', true, 'software.svg', '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>'],
            ['MANTENIMIENTO', 'Mantenimiento y soporte', true, 'mantenimiento.svg', '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.2L3 17.8V21h3.2l6.3-6.3a4 4 0 0 0 5.2-5.4l-2.5 2.5-2.5-.5-.5-2.5z"/>'],
            ['CONSULTORIA', 'Consultoría', false, 'consultoria.svg', '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>'],
            ['DOMOTICA', 'Domótica', false, null, null],
            ['OTRA', 'Otra', true, null, null],
        ];

        foreach ($lineas as [$codigo, $nombre, $activa, $archivo, $dibujo]) {
            $linea = LineaSolucion::query()->firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'es_activa' => $activa]);

            if ($dibujo !== null && $linea->icono_svg === null) {
                $linea->icono_svg = $trazo($dibujo);
                $linea->icono_archivo = $archivo;
                $linea->setAttribute('icono_subido_en', now());
                $linea->version++;
                $linea->save();
            }
        }
    }

    /**
     * @param  class-string<Model>  $modelo
     * @param  list<array<string, mixed>>  $filas
     */
    private function crearFaltantes(string $modelo, array $filas): void
    {
        foreach ($filas as $fila) {
            $modelo::query()->firstOrCreate(['codigo' => $fila['codigo']], $fila);
        }
    }

    /**
     * Plan 1.4x, D4: en una base que ya tiene Word, Excel y PowerPoint con el orden de fábrica viejo (1, 2, 3), los pasa
     * al nuevo (Claude, Excel y WhatsApp arriba). Si administración ya cambió alguno, no toca nada: manda lo editado.
     */
    private function reordenarAplicacionesDeFabrica(): void
    {
        $viejo = ['word' => 1, 'excel' => 2, 'powerpoint' => 3];
        $actual = Aplicacion::query()->whereIn('codigo', array_keys($viejo))->pluck('orden', 'codigo')->all();
        ksort($actual);
        ksort($viejo);

        if ($actual === $viejo && Aplicacion::query()->count() === 3) {
            // Por el modelo, no en bloque: sube `version` y deja bitácora, así un guardado abierto en Catálogos choca.
            foreach (['word' => 4, 'excel' => 2, 'powerpoint' => 5] as $codigo => $orden) {
                $aplicacion = Aplicacion::query()->where('codigo', $codigo)->sole();
                $aplicacion->orden = $orden;
                $aplicacion->version++;
                $aplicacion->save();
            }
        }
    }

    /**
     * Instalación inicial desde el CSV del repositorio: solo crea los distritos que faltan. Renombrar y
     * desactivar es trabajo de la actualización desde la pantalla (acción `nucleo.actualizar-ubigeos`),
     * que trae la lista vigente del INEI; el seeder no la deshace aunque el CSV esté atrasado.
     */
    private function ubigeos(PadronUbigeos $padron): void
    {
        $existentes = Ubigeo::query()->pluck('codigo')->flip();

        foreach ($padron->leerGuardado() as $distrito) {
            if (! $existentes->has($distrito->codigo)) {
                Ubigeo::query()->create([
                    'codigo' => $distrito->codigo,
                    'departamento' => $distrito->departamento,
                    'provincia' => $distrito->provincia,
                    'distrito' => $distrito->distrito,
                    'origen' => OrigenUbigeo::Inei,
                ]);
            }
        }
    }
}
