# Arquitectura

Monolito modular sobre Laravel + Filament + PostgreSQL 16. Una aplicación, una base, un despliegue,
en un servidor Linux propio de Techquk. La modularidad está en el código y se verifica con pruebas.
Razones: `docs/decisiones/0001-monolito-modular.md`.

## Módulos

Cada módulo es dueño de sus tablas (su `TableGroup` en `docs/diseno/techquk_modelo.dbml`).
La etapa indica cuándo se construye (`docs/planes/mapa-etapas.md`).

| Carpeta (`app/Modules/…`) | Contenido | Etapa |
|---|---|---|
| `Nucleo` | M1–M13: parties y roles, aprobaciones, estados, auditoría, catálogos, numeración, adjuntos, notificaciones, parámetros, seguridad (puestos, restricciones por campo, cruces de funciones), **imputación** (centros de costo, motivos, imputaciones), **IA** (procesos, sugerencias), **alertas**; además el **registro de acciones** y las **plantillas** (ADR 0022) | 1 |
| `Crm/Cuentas` · `Crm/Oportunidades` · `Crm/Cotizaciones` · `Crm/Licitaciones` · `Crm/Actividades` · `Crm/Catalogo` | La cara comercial | 2 |
| `Erp/Contratos` | Contratos, hitos, garantías y renovaciones, penalidades, adendas, conformidades | 2 |
| `Erp/Proyectos` | Proyectos, valorizaciones | 2 |
| `Erp/Presupuestos` | Presupuestos con APU, insumos, árbol de partidas de control, fórmula polinómica, índices | 2 |
| `Erp/Compras` | Requerimientos, cuadro comparativo, órdenes, tipos de compra | 2 |
| `Erp/Almacen` | Almacenes (central y de obra), stock, movimientos, series, guías | 2 |
| `Erp/Personal` | Colaboradores, competencias, asignación, categorías de costo hora | 2 |
| `Erp/Tareo` | Partes semanales, habilitación de campo, asistencias | 2 |
| `Erp/ObraPublica` | Adelantos, valorización por línea, liquidación, consorcios, subcontratos | 2 y 3 |
| `Erp/Facturacion` | Comprobantes por XML, cuentas por cobrar, cobranzas | 3 |
| `Erp/Tesoreria` | Cuentas por pagar, tablero de pagos, notas por foto, flujo de caja, servicios con vigencia, rendiciones | 3 |
| `Erp/Contabilidad` | Plantillas contables, asientos, exportaciones a Excel | 3 |
| `Erp/RRHH` | Demanda a 90 días, selección, salida, planilla | 4 |
| `Erp/Importaciones` | Embarques, gastos, prorrateo | 5 |
| `Erp/Servicios` · `Erp/Suscripciones` | Postventa: tickets, garantías por serie, suscripciones | 5 |
| `Erp/Analitica` | Tableros por rol (solo lectura) | 5 |

### Correspondencia con el modelo de datos

El DBML conserva los códigos de grupo del análisis. Si una tabla cae en un módulo distinto de su grupo, manda esta tabla.

| Grupo del DBML | Módulo |
|---|---|
| `M1` a `M13` (incluido `M10_Seguridad`) | `Nucleo` |
| `CRM_01` a `CRM_07` | `Crm/*` (uno por grupo) |
| `ERP_01_Proyectos` | `Erp/Proyectos` |
| `ERP_02_Compras` | `Erp/Compras` |
| `ERP_03_Importaciones` | `Erp/Importaciones` |
| `ERP_04_Almacen` | `Erp/Almacen` |
| `ERP_05_Servicios_y_postventa` | `Erp/Servicios` |
| `ERP_06_Facturacion` | `Erp/Facturacion` |
| `ERP_07_Personal` | `Erp/Personal` |
| `ERP_09_Analitica` | `Erp/Analitica` |
| `ERP_10_Contratos` | `Erp/Contratos` |
| `ERP_11_Suscripciones` | `Erp/Suscripciones` |
| `ERP_12_Desarrollo_de_software` | **Fuera del MVP** (D6: solo las horas viven en el ERP, y van en `Erp/Tareo`) |
| `ERP_13_Integracion_contable` | `Erp/Contabilidad`, salvo `cuentas_pagar` y `pagos`, que son de `Erp/Tesoreria` |
| `ERP_14_Presupuesto_y_Partidas` | `Erp/Presupuestos` |
| `ERP_15_Obra_Publica` | `Erp/ObraPublica` |
| `ERP_16_Tesoreria_y_Gastos` | `Erp/Tesoreria` |
| `ERP_17_Tareo_y_Habilitacion` | `Erp/Tareo` |
| `ERP_18_RRHH_y_Planilla` | `Erp/RRHH` |
| `ZZ_Obsoletas_v4` | **No se crean** |

## Estructura interna de un módulo

```
app/Modules/Erp/Compras/
├── ComprasServiceProvider.php   # rutas, eventos, políticas, acciones, recursos de Filament
├── Models/        # Eloquent. Solo este módulo los escribe
├── Services/      # API pública del módulo. Lo único que otros módulos invocan
├── Acciones/      # acciones registradas: una clase por acción de usuario (ver abajo)
├── Efectos/       # una clase por efecto de una transición de estado
├── Events/  Listeners/  Jobs/  Policies/  Enums/
├── Filament/      # Resources, Pages, Widgets: solo presentación
├── Console/       # comandos de artisan del módulo (si los tiene)
└── database/{migrations,factories,seeders,data}/   # data: archivos públicos que siembra (con su fuente)
tests/Modules/Erp/Compras/       # pruebas del módulo, incluidos sus escenarios de aceptación
```

## Reglas de dependencia

1. **Cualquier módulo puede usar `Nucleo`**: sus modelos para relaciones y lectura, sus servicios y traits.
2. **Entre módulos de negocio, solo lo que cada uno expone:** sus `Services/`, sus `Events/` y los registros de
   extensión que declare públicos (desarrollador, 2026-11-07, plan 2.21). Hoy: Cuentas, `Actividad/` y `Pestanas/`;
   Oportunidades, `Requisitos/`, `Impedimentos/`, `Secciones/` y `Pestanas/`; Proyectos, `Pestanas/` (plan 2.10,
   D3: Presupuestos suma a la ficha del proyecto las pestañas Presupuesto y Partidas de control) y `Resumen/` (plan
   2.61, D6: cada módulo suma su tarjeta al Resumen de la ficha; hoy Presupuestos, con el dinero y lo que necesita
   atención). Son los puntos donde otro módulo se
   enchufa (un aporte, una pestaña, un requisito) sin que el dueño lo conozca. La lista vive en `tests/Arch`
   (`HARNESS_PUBLICAS`) y cambiarla es cambiar esta regla. Las constantes que otro módulo necesita (un permiso) van en
   el servicio, no en el provider. Fuera de su `Models/`, un módulo no importa modelos de otro. Dentro de `Models/`,
   solo para declarar relaciones (leer sí, escribir no).
3. **Lo transaccional va por servicio; lo reactivo, por evento** (con `ShouldDispatchAfterCommit`).
4. **`Analitica` solo lee.**
5. **Integraciones externas detrás de una interfaz:** validación SUNAT, padrón RUC, servicio de IA,
   exportación contable, tipo de cambio, convocatorias del OECE (ADR 0018). La implementación concreta se registra en el contenedor;
   las pruebas usan una versión falsa.

Las reglas 1, 2 y 4 y los nombres con mayúsculas exactas se verifican en `tests/Arch/`.

Las costuras concretas de la etapa 2 (qué servicio y qué evento ofrece cada área a las demás) están en el
[ADR 0020](docs/decisiones/0020-costuras-etapa-2.md).

## Tres mecanismos que todo módulo usa

**Documentos con estados y efectos.** Los estados y transiciones de cada tipo de documento son datos
(M3): el módulo los declara en una definición, el núcleo los copia a sus tablas y desde pantalla se editan
nombre, color y motivos. Cada transición declara quién puede ejecutarla y qué efectos produce; cada efecto
es una clase en `Efectos/` (por ejemplo, `RecepcionConfirmadaSubeStock`). El estado solo cambia por el
servicio de transiciones del núcleo, y un estado no editable lo protege el modelo. Cambiar un flujo es
cambiar la definición o un efecto, no reescribir el módulo. Detalle: `docs/convenciones/codigo.md`.

**Imputación.** Toda línea de costo crea o actualiza su fila en `imputaciones` vía `ImputacionService`
del núcleo, con sus tres montos (comprometido, ejecutado, pagado). Ningún módulo calcula saldos de
partida por su cuenta.

**Registro de acciones.** Cada acción de usuario («registrar recepción», «aprobar orden») es una clase
en `Acciones/` con nombre, campos tipados, permiso requerido y un método que llama al servicio. La usan
Filament, las pruebas y, en el futuro, la API móvil y el agente de voz. Toda acción se puede ejecutar
y probar sin interfaz.

**Pendientes de Mien** (observación 14.1, MV-126). Todo estado que espera la acción de alguien declara su tipo de
pendiente en `RegistroPendientesMien` del núcleo (`TipoPendiente`: qué es, de qué módulo, a quién le llega, de qué estado
nace, qué lo resuelve y cómo encontrar los de una persona), en la clase `Mien/Pendientes<Modulo>.php` de su módulo, que
su provider llama en `boot()`. Si se puede resolver en el mismo Mien, registra además su `AccionMien`. Un pendiente
sale de Mien solo cuando se resuelve en su módulo. La lista completa se ve en Configuración → «Qué alimenta Mien». Un
estado nuevo que espera a alguien sin su tipo declarado es un error de diseño. Cada ficha lo dice en «Datos».

**Lo que Gerencia fija cada año** (observación 16.10, MV-152). Todo lo que se fija una vez al año (las metas, el
presupuesto de la empresa, lo que venga) se declara en `RegistroCosasDelAnio` del núcleo (`CosaDelAnio`: nombre,
módulo, permiso de quien lo fija, el texto del pendiente, cuándo cuenta como fijado y dónde se fija). Con eso, solo:
pendiente de fin de año en Mien («Para saber» desde el 15/11, «Esta semana» desde el 15/12, «Urgente» si empieza el
año sin fijarlo, más un aviso en la campana una vez), y su fila en «Reglas del negocio», la lista única para que no se
escape ninguno.

Y uno que usa el módulo que lo necesita: **plantillas** (ADR 0022). El núcleo guarda, versiona, da permisos y pone la
pantalla común (`Nucleo/Plantillas`, `PlantillasService`, el panel `nucleo::filament.plantillas.panel`); cada módulo
registra sus tipos (`DefinicionPlantilla`) y dice qué se captura de su documento y cómo se aplica, siempre copiando a
una propuesta editable que confirma su propia acción. El núcleo nunca interpreta el contenido de un tipo. Detalle:
`docs/convenciones/codigo.md`, «Plantillas».

## Interfaz

Una sola aplicación con un solo modo (plan 1.4f). El inicio muestra una caja por cada módulo que la persona
tiene permitido; en escritorio abre su módulo en otra pestaña, en el celular en la misma. En escritorio, cada
persona puede prender una barra lateral con esos mismos módulos, menos los que oculte; en el celular no hay barra y
se vuelve al inicio. Cada módulo solo declara su `CajaModulo` en su provider: quién ve qué lo decide
`NavegacionService` del núcleo, y la preferencia nunca da acceso. Si cada rol tendrá además su tablero de inicio
está pendiente (`docs/decisiones/pendientes.md`). Las preferencias de cada persona (tema, letra, barra, saludo…)
las declara cada módulo en `RegistroPreferencias` del núcleo y se ajustan en «Mis preferencias» (plan 1.4g); solo
cambian la presentación. Pantallas especiales con componentes propios de Livewire: árbol
de partidas, tablero de pagos, grilla de tareo. Detalle de pantallas en `docs/convenciones/interfaz.md`.

Un proceso no tiene portada con contenido propio (MV-139): entrar a un proceso abre una de sus cajas (la del medio, o
la que diga `Proceso::cajaInicial()`); si un proceso necesita un resumen, es una caja más, para que siempre se pueda
volver a él desde la barra del proceso. Esa caja va al medio de la barra (MV-151, reemplaza «la primera» de MV-139) y,
si la barra se parte en dos filas, la barra la deja al centro de la primera fila (solo cambia cómo se ve, no el orden
guardado; si la persona la arrastró a otro lugar, manda su orden).

Reglas de la plataforma (observaciones 15; ficha `op-plataforma`). Toda pantalla las cumple sin hacer nada aparte, y
lo que se construya después también:

- **Esc cierra lo último que se abrió** (MV-130). Un solo manejador en el núcleo (`nucleo::filament.capas`) conoce
  la pila de lo abierto y cierra una capa por vez, la de arriba primero; el foco vuelve al botón o la tarjeta que la
  abrió. Las ventanas y paneles de Filament, sus menús desplegables, la campana y el buscador ya son capas. Lo propio
  (un globo, un menú, un panel deslizante, un chat) se marca con `data-tq-capa` y escucha `tq-cerrar` para cerrarse;
  si es un formulario que debe preguntar antes de descartar lo escrito, `data-tq-capa="preguntar"` (las ventanas de
  Filament preguntan siempre). Nadie escucha Esc con `.window` para cerrar algo: cuando hay una capa abierta, el
  manejador se queda con el Esc; si no hay ninguna, Esc sigue su camino (borra un buscador, deshace una celda).
- **Abrir en otra pestaña** (MV-131). Todo lo que lleva a otra pantalla es un enlace de verdad (`<a href>`, con
  `wire:navigate` si se quiere), nunca un clic de JavaScript o Livewire que cambia de página: así Ctrl + clic (Cmd en
  Mac), Shift + clic y la rueda lo abren en otra pestaña y el clic normal sigue en la misma. Lo que no puede ser un
  `<a>` (una fila `<tr>`, una tarjeta con botones adentro) lleva `data-tq-enlace="/url"`; una tarjeta que con un clic
  abre su panel y con doble clic va a su ficha lleva `data-tq-ficha="/url"`, y Ctrl + clic abre la ficha en otra
  pestaña (`nucleo::filament.enlaces`). Los `redirect()` del servidor quedan para después de una acción (crear,
  aprobar), no para navegar. Desde Mien, todo lo que lleva a otra pantalla se abre en otra pestaña (`target="_blank"`)
  para que Mien quede abierto; lo que se resuelve ahí mismo no abre nada.
- **Un enlace lleva justo a lo que nombra** (MV-147). Todo enlace que sale de una cifra, una alerta o un pendiente
  lleva a lo que nombra ya filtrado o abierto en su sección (`/contratos?filtro=por_completar`, `/oportunidades?etapa[]=…`,
  `/contratos/8?relation=1&carta=5` con la carta resaltada con la clase `tq-resaltada`, `/proyectos/8?pestana=…`), nunca
  a la lista general del módulo, y la URL guarda ese filtro. Si son varios registros sin un filtro que los junte, abre
  la nube «De dónde sale» con cada uno; si es uno solo, va directo a él.
- **Lo que sale de una cifra se abre aparte** (MV-148, amplía MV-131). Todo enlace que sale de una cifra, de una nube
  «De dónde sale», de una alerta o de un pendiente se abre en otra pestaña (`target="_blank"`), en Mien, en «Así va
  Techquk», en las portadas y en cualquier tablero: la pantalla de los números queda abierta. Lleva `data-aparte`, que
  muestra un «↗» chico al pasar el mouse. La navegación normal (barra lateral, cajas, pestañas internas, de una lista a
  su ficha) sigue en la misma pestaña; lo que se resuelve ahí mismo (aprobar, programar, abrir una nube o un panel) no
  abre nada.
- **Se actualiza solo la parte que cambia** (MV-132). Paginar, filtrar con chips, buscar, ordenar, cambiar de
  pestaña interna o abrir un panel cambia la tabla, la lista o el bloque, nunca la página entera: con Livewire (una
  propiedad y su parte de la vista) o en el navegador con Alpine cuando los datos ya están (las páginas de cada grupo
  de Mien). La franja de carga de arriba es solo para cambiar de pantalla; lo que tarda dentro de una pantalla muestra
  un indicador chico en su caja (filas atenuadas o una línea fina arriba). No se pierde la posición del scroll ni lo
  escrito en otros campos. Las pestañas internas que son páginas distintas (Asignación/Tareo, Personas/Planilla, las
  vistas de Oportunidades) son enlaces con `data-tq-interna` (o pestañas de Filament): cambian sin recargar, sin la
  franja y sin mover el scroll. Una pestaña o un filtro nuevo nunca se hace como enlace a la misma página con
  `?parametro=`.
- **Mien anclada es pantalla compartida** (MV-135, MV-137). Con la columna anclada, `html.tq-mien-anclado` y la
  variable `--tq-cm` (su ancho) dicen cuánto ocupa a la derecha. Todo lo que se pega al borde derecho de la ventana
  (`position: fixed` con `right: 0` o `inset: 0`) se corre con `right: var(--tq-cm)` en
  `nucleo::filament.columna-mien-arranque`: un panel o una ventana propia nueva se agrega a esa lista. El estado vive
  en `window.tqColumnaMien`, no en el `<html>`, porque `wire:navigate` reemplaza los atributos del `<html>`; se vuelve a
  poner apenas algo lo borra.
- **Cada número importante dice de dónde sale, con números** (MV-146). Toda cifra importante (las de arriba de una
  pantalla, totales, porcentajes, márgenes, saldos, avances, contadores de Mien, del globo y de las portadas) se puede
  tocar y abre la nube «De dónde sale»: una sola pieza (`nucleo::filament.nube.de-donde-sale`, con el trait
  `TieneDeDondeSale`). Su cálculo devuelve, junto con la cifra, su desglose con `Nucleo\Cifras\Desglose`: la cuenta en
  una línea como ecuación con los valores de hoy, cada término con su monto, de dónde viene (módulo y cuántos
  registros) y el enlace a esos registros filtrados, lo que la forma (los más grandes primero, «+ N más») y el alcance
  (qué entra y qué no, contra qué se compara, a qué hora se calculó). Lo estimado lleva «proyectado». Los números de la
  nube salen del mismo cálculo que la cifra, nunca de otro. Ninguna cifra importante nueva se muestra sin su desglose.
  La cuenta va **hacia abajo, como una boleta** (MV-153, reemplaza la ecuación en una línea): `Desglose::boleta()`, una
  línea por concepto con su signo al inicio y su monto alineado, una raya y el resultado en negrita con lo que significa
  («= Pierdes S/ 118,077», `Desglose::resultado()`), y debajo el porcentaje con su cuenta corta. Una cifra con dos tiempos
  lleva dos boletas, cada una con su título en palabras («Hoy · lo hecho hasta ahora», «Al terminar · cuando se
  acaben»). Nada que valga cero entra en la cuenta (a lo sumo una nota chica al final). Toda nube dice **el porqué** en
  una frase calculada con sus números (`Desglose::porque()`: qué pesa más, contra qué se compara, qué va a pasar);
  las que vienen del formato de panel la toman sola de la fila que más pesa.
  La nota debajo de una cifra (en las portadas y en Mien) es una sola idea corta; lo demás va en su nube (MV-149).
- **El buscador de arriba encuentra todo** (MV-134). Cada módulo declara lo suyo en `RegistroBuscador` del núcleo,
  en `Buscador/Buscables<Modulo>.php`, que su provider llama en `boot()`: sus tipos (`TipoBuscable`: nombre del
  grupo, ícono, permiso de su pantalla y cómo buscar, con `RegistroBuscador::coincide()` para que no importen tildes
  ni mayúsculas y se toleren errores chicos de tipeo), las acciones que se piden por nombre («Registrar factura de
  proveedor» → `/por-pagar?action=compra`) y otros nombres de sus pantallas («Flujo de caja»). Las pantallas del
  inicio y de los procesos entran solas. Todo módulo nuevo registra lo suyo; un documento que no se encuentra por su
  código es un error de diseño.

## Componentes en ejecución

- **Web:** Laravel + Filament detrás de un proxy inverso, en Docker sobre Linux. Adaptable al celular
  e instalable como aplicación web.
- **Cola:** driver de base de datos; los jobs fallidos quedan en `failed_jobs` y avisan al responsable.
- **Programador:** `schedule:run` cada minuto (alertas, recálculos, respaldos).
- **PostgreSQL 16:** única base.
- **Archivos:** disco de Laravel; en la base solo la ruta. Respaldo a S3.
- **API móvil:** no existe todavía. Se agrega cuando haga falta, sobre los mismos servicios y acciones
  (`docs/decisiones/0007-api-movil-preparada.md`).

## Migración desde S10

Fuera del alcance del MVP. Cuando llegue: extracción a una zona intermedia y carga a través de los
servicios de cada módulo, para que pase por las mismas validaciones. El corte es por proyecto.
