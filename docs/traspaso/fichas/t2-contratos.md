# Ficha · Contratos, garantías, penalidad y adendas (flujo 1)

- **Estado:** en curso (v5, observaciones-22; la v2 quedó aprobada)
- **Versión:** v5
- **Tramo de la ruta:** T2
- **Aprobada (v2):** 2026-11-20 · etiqueta `aprobado/t2-contratos-v2`
- **Aprobada:** 2026-11-19 · etiqueta `aprobado/t2-contratos-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-01.md` (pasos 1 y 2: contrato y carta fianza);
  `parte-8-criterios-aceptacion.md` (F1: penalidad 205.96, tope 2,471.51; carta fianza con comisión);
  `docs/planes/activos/2026-11-16-datos-desarrollo-cartera.md` (P1 lleva la penalidad de S/ 250,498.54).

## Qué hace

Al ganar una oportunidad nace, junto con el proyecto, su contrato en borrador con el cliente, el monto y las
condiciones de la cotización aceptada. Administración de Contratos completa lo que la cotización no trae (número de
contrato de la entidad, firma, forma de pago, factor y tope de penalidad) y lo activa, y el sistema programa los
hitos. La ficha muestra los tres números que alguien mira todos los días: días restantes, penalidad diaria (calculada,
no escrita) y garantía. Las cartas fianza se registran con sus dos caras: el monto garantizado y su vencimiento, y la
comisión del banco, que es costo del proyecto y cae en sus gastos generales. Las adendas cambian monto y plazo; las
penalidades aplicadas bajan lo vendido. Desde aquí, **lo vendido del proyecto sale del contrato**.

## Decisiones de Sebastián

- **MV-194** (cruza módulos: Contratos, Subcontratos, cintas de Plataforma) · La tarjeta de contrato es «la hoja»
  (esquina doblada, membrete con el código en letra de documento, línea de firma y carta fianza al pie); sus avisos van
  en cintas sobre el membrete; filtros en columna a la izquierda; un clic abre la ficha completa en una ventana al
  centro con dirección propia (`/contratos/{id}`), sin panel deslizante ni doble clic. Reemplaza el clic/doble clic y
  el panel de MV-071 y, para la carta fianza, «coral solo vencida» (coral ya a 30 días).
- **MV-191** (cruza módulos) · `/contratos` se pagina con el pie común: 8 hojas por página (cuatro filas de dos);
  los grupos «Por completar» y «En curso» dicen cuántos hay en toda la lista.
- **MV-178** (cruza módulos) · Los contratos se numeran con la sigla CONTR («CONTR-2026-0003»); los existentes se
  renumeraron conservando año y correlativo.
- **MV-071** (ficha; los avisos tocan Mien) · `/contratos` en tarjetas que avisan antes, con calendario de vencimientos.
- **MV-006** (cruza módulos) · Al ganar nace todo en un paso; el contrato se suma a ese paso.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Inicio:** caja «Contratos» en el área ERP.
- **Contratos** `/contratos` (v5, MV-194): pestañas **Contratos · Calendario de vencimientos**; cinco cifras (contratos
  vigentes, monto vigente, penalidad en riesgo en coral, cartas fianza a 30 días, garantizado con bancos), cada una con
  su «De dónde sale». No hay «nuevo»: nacen al ganar.
  - Vista Contratos: a la izquierda, **columna de filtros** con casillas y la cantidad de cada opción (contada con los
    demás filtros puestos) y «Limpiar» arriba: **Estado** (Por completar, Vigentes, Culminados —incluye liquidados y
    resueltos—, Anulados; por defecto los tres primeros), **Avisos** (Plazo vencido y Con penalidad con punto coral;
    Atrasados y Fianza por vencer con punto ámbar), **Línea de solución** (la de su oportunidad), **Cliente** (los cuatro
    con más contratos y «Ver los N clientes») y **Año** (de la firma). Dentro de un grupo basta una opción; entre grupos,
    todas. A la derecha, arriba de las hojas, el **buscador** (código, n.° de la entidad, objeto, cliente) y el **orden**
    (Urgencia por defecto, Monto, Días restantes, Atraso, Cliente). Con urgencia, grupos «Por completar · N», «En curso ·
    N», «Culminados · N» y «Anulados · N» (N cuenta toda la lista); 8 hojas por página, en dos columnas.
  - **La hoja** (la tarjeta): papel un poco más claro que las demás tarjetas, bordes casi rectos, sombra de papel y la
    esquina de arriba a la derecha doblada. **Membrete** separado por línea punteada: código en letra de documento
    (serif), n.° de la entidad («con adendas» si tiene) y el estado en su color; las **cintas** de avisos cruzan la
    mitad derecha del membrete como un sello (una: texto completo; dos o tres: el corto; «+N MÁS»). Cuerpo: cliente,
    objeto, monto grande con la línea de solución en gris a la derecha, barra de plazo, barra de avance, hitos con la
    marca de «hoy» y la penalidad diaria (con aplicada y en riesgo). Pie: **línea de firma** «Firmado el dd/mm/aaaa»
    («Sin firmar» en el borrador) y la carta fianza con su punto de color. El borrador conserva **Completar y activar**.
  - **Clic** (o Enter) en una hoja: la **ficha completa en una ventana al centro**, con lo de atrás desenfocado; se
    cierra con «×» o Esc; la dirección pasa a `/contratos/{id}` y «atrás» / «adelante» la cierran y la abren. Ctrl+clic
    o la rueda la abren en otra pestaña. Sin panel deslizante ni doble clic.
  - Calendario de vencimientos: columnas Vencidos, Esta semana, las siguientes semanas y luego por mes, con chips de fin
    de plazo (bandera) y de vencimiento de carta fianza (escudo) con su monto; clic abre la misma ventana.
- **Mien (v3):** «La carta fianza de CONTR-… vence en N días», «El contrato CONTR-… vence en N días / venció hace N días» (con
  la penalidad en riesgo) y «CONTR-… va atrasado N puntos contra su plazo».
- **Ficha** `/contratos/{id}` (v5): la lista con la ventana ya abierta (la dirección se comparte). Arriba de la hoja,
  una barra con «Contratos › CONTR-…», los botones y «×»: **Completar y activar** (borrador), **Aplicar penalidad**
  (vigente o culminado), **Registrar adenda** (vigente), **Registrar garantía** (borrador o vigente), **Abrir proyecto**
  y «⋯» con **Culminar** (vigente), **Liquidar** (vigente o culminado) y **Consorcio** (borrador o vigente). Cada botón
  abre su formulario encima; al terminar vuelve la hoja con los datos al día. La hoja grande: membrete con el código
  grande, estado · firma · plazo hasta, n.° de la entidad y las cintas; cliente, objeto, proyecto · oportunidad · línea
  y el monto vigente (con el contractual si hay adendas); cuatro recuadros (plazo, penalidad diaria con su fórmula y
  tope, penalidad aplicada y en riesgo, carta fianza); plazo contra avance con los hitos; «El contrato» (cliente, n.° de
  la entidad, origen, monto contractual, con adendas, vendido neto, firma, inicio, fin con adendas, forma de pago,
  garantía técnica, consorcio, liquidación, proyecto con enlace); **Hitos** (Agregar hito; Corregir en cada uno),
  **Garantías** (Registrar garantía; Cambiar estado en cada una), **Adendas** y **Penalidades**; al pie la línea de
  firma con el cliente y la carta fianza.
- **Proyecto → Resumen:** tarjeta «Contrato CONTR-…» en la sección de plazo, con plazo, penalidad diaria (tope debajo),
  penalidad aplicada y garantía; avisos «está en borrador» y «la carta fianza vence el …: renovarla» (a 30 días).
- **Proyecto → Resumen → «Costo del proyecto»:** el margen previsto o proyectado negativo sale en rojo.
- **Oportunidades → faja → ganadas:** aparece la columna «Contrato» con su código.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| (al ganar) Crear contrato | — | — | contrato `CONTR-AAAA-NNNN` en borrador: cliente, objeto (nombre de la oportunidad), monto con IGV de la cotización aceptada, inicio y plazo (días entre inicio y fin del proyecto), forma de pago y garantía de la cotización, factor F según plazo; enlazado al proyecto |
| Completar y activar | n.° de contrato de la entidad (obligatorio), firma, forma de pago, garantía técnica (meses), factor F (0.40 o 0.25), tope (%) | contrato en borrador | vigente; hitos: firma (cumplida), entrega de equipos (45 % del plazo), instalación (85 %) y conformidad (fin) |
| Registrar garantía | tipo (fiel cumplimiento, adelanto, seriedad, monto diferencial), banco, n.° de carta fianza, monto (propone el tope), emisión, vencimiento (propone fin + 30 días), comisión, estado | vencimiento ≥ emisión | garantía; la comisión entra como costo (comprometido, ejecutado y pagado) en la partida de gastos generales del proyecto, si su árbol está aprobado |
| Cambiar estado de garantía | estado (solicitada, vigente, renovada, liberada, devuelta), nuevo vencimiento | — | — |
| Registrar adenda | número, fecha, motivo, monto adicional con IGV (negativo si deductivo), días adicionales | contrato vigente | cambian el monto vigente, el plazo vigente, la penalidad diaria, el tope y lo vendido |
| Aplicar penalidad | días de atraso (≥ 1), fecha, motivo | queda tope disponible | monto = días × penalidad diaria, recortado a lo que falta del tope; baja lo vendido |
| Culminar | — | vigente | culminado (también al cerrar el proyecto) |
| Agregar / corregir hito (v5) | hito, prevista, cumplida el, orden | — | el hito (antes en la pestaña Hitos) |
| Liquidar | — (muestra monto final − facturado = saldo) | vigente o culminado | liquidado con su saldo |
| Consorcio | nombre (vacío: sin consorcio), participación %, modo | — | lo vendido se calcula con la participación |
| Anular ganada (cambia) | — | el contrato sigue en borrador | contrato anulado; si está vigente, no deja anular la ganada |

## Estados

Contrato: borrador → vigente → culminado; borrador → anulado (al anular la ganada). «Resuelto» existe en la lista pero
no tiene botón. Garantía: solicitada, vigente, renovada, liberada, devuelta (se cambia libremente).

## Datos

Tablas nuevas `contratos` (código, n.° de la entidad, proyecto único, oportunidad única, cliente, objeto, es público,
monto con IGV, IGV %, firma, inicio, plazo en días, forma de pago, garantía técnica en meses, factor de penalidad, tope
%, estado, versión, auditoría), `contrato_hitos`, `contrato_garantias` (con el gasto de su comisión),
`contrato_adendas` y `contrato_penalidades`. `proyectos.contrato_id` se llena al ganar. Permisos `erp.contratos.ver` y
`erp.contratos.gestionar`.

## Reglas y números

- **Numeración**: `CONTR-<año>-<correlativo de 4>`, contador por año (MV-178; antes `CT-`). Los documentos numerados
  dentro de un contrato llevan su código sin guion como ámbito (`CONTR0003`).
- **Penalidad diaria** = 0.10 × monto vigente ÷ (F × plazo vigente), a dos decimales; F = 0.40 hasta 60 días, 0.25 si
  es mayor. **Tope** = tope % × monto vigente. Ejemplo del v4: 0.10 × 24,715.10 ÷ (0.40 × 30) = **205.96**; tope 10 % =
  **2,471.51**.
- **Penalidad aplicada** = días × diaria, sin pasar el tope (sumando lo ya aplicado).
- **Lo vendido** = (monto + adendas) ÷ (1 + IGV) − penalidades aplicadas. Sin contrato, la cotización aceptada (ficha
  `t1-puente-erp`).
- Demo P1 (CONTR-2024-0001, 241 días, F 0.25): diaria 4,157.65, tope 250,498.54; 70 días de atraso darían 291,035.50 →
  se aplica el tope, **250,498.54**. Vendido 2,122,868.98 − 250,498.54 = **1,872,370.44**; margen previsto
  **−119,993.56** (pierde dinero).
- Demo P6: adenda N.° 1 por 49,625.14 con IGV y 30 días (12 computadoras para emergencia) → monto 3,231,218.88, plazo
  486 días, vendido 2,738,321.08, margen previsto 165,617.89.
- Comisión de la carta fianza en la demo: 2.5 % del monto garantizado (5 cartas fianza con comisión imputada).
- **Cintas (v5, MV-194)**, solo contratos vigentes, coral antes que ámbar: PLAZO VENCIDO / VENCIDO (coral) si pasó su
  fin; CON PENALIDAD / PENALIDAD (coral) si tiene penalidad aplicada; ATRASADO (ámbar) si el avance va más de 10
  puntos detrás del plazo (sin valorizaciones cuenta 0 %); FIANZA POR VENCER / FIANZA (FIANZA VENCIDA si ya venció) a
  60 días o menos, ámbar, y coral a 30 o menos o vencida. Borrador, al día, culminado y anulado: sin cinta.
- Carta fianza (punto y texto): verde a más de 60 días, ámbar a 60 o menos, coral a 30 o menos o vencida, gris sin
  carta.
- Culminado: «Culminado a tiempo» o «Culminado con penalidad aplicada».
- Demo v5: Clínica del Norte (CONTR-2025-0002) VENCIDO y PENALIDAD (32 días aplicados, S/ 2,641.92); Plaza de Armas
  (CONTR-2026-0003) VENCIDO y ATRASADO (0 % contra 100 %), carta a 90 días; sistema hospitalario (CONTR-2025-0003)
  FIANZA POR VENCER sola (45 días); red de datos del Gobierno Regional (CONTR-2026-0001) al día por una adenda de 120
  días (54.7 % de plazo, 50.3 % de avance) y carta a 150 días, con la cinta CON PENALIDAD por los 3 días (S/ 1,800.00)
  descontados en su factura; borrador sin cinta; culminados a tiempo (CONTR-2024-0003, CONTR-2025-0001) y con
  penalidad aplicada (CONTR-2024-0001). Todos con fecha de firma salvo el borrador.

## Supuestos sin confirmar

- (v5) Los avisos de las cintas y sus colores (los propuso la analista). «Con penalidad» = penalidad aplicada (no la
  que está en riesgo, que siempre acompaña a VENCIDO). Un vigente sin valorizaciones cuenta 0 % de avance.
- (v5) La demo no tiene contrato con una universidad: el caso «FIANZA POR VENCER sola» es el sistema hospitalario. El
  del Gobierno Regional no puede quedar sin cinta: conserva la penalidad de 3 días que usa Cobranza.
- (v5) Los botones menos usados (Culminar, Liquidar, Consorcio) van en «⋯».

- La penalidad se descuenta de lo vendido tal cual (se calcula sobre el monto con IGV y se resta del vendido sin IGV).
- Fórmula, factores y tope: los del v4, «por validar» contra el reglamento de la Ley 32069; se pueden ajustar por
  contrato.
- Los hitos por omisión (45 % y 85 % del plazo) son inventados.
- Solo las entidades públicas piden carta fianza en la demo.
- La comisión entra entera como comprometida, ejecutada y pagada el día de la emisión.
- Las alertas a 60, 30 y 15 días se ven en pantalla; no se envían avisos.
- (v3) Avance = valorizaciones aprobadas o facturadas ÷ monto vigente sin IGV; «atrasado» desde 10 puntos; penalidad
  en riesgo = días vencidos × penalidad diaria, recortada a lo que falta del tope; «Contratos por vencer» en Mien a 7
  días; el calendario muestra 4 semanas y luego meses.
- Quedan fuera: conformidades como documento, resolución del contrato, consorcios y la pestaña «Documentos».

## Atajos tomados

- (v5) La hoja de la ficha lee el número de la oportunidad y el código del proyecto directo de sus tablas (como la
  ficha de antes). Los filtros y sus cantidades se calculan sobre el arreglo de tarjetas en memoria. La ventana con
  dirección propia es un truco de la pantalla: la dirección `/contratos/{id}` carga la lista y abre la ventana; el
  historial del navegador se maneja a mano. Las cifras de la hoja grande no tienen «De dónde sale».

- (v3) Las tarjetas, cifras y el calendario se calculan en cada carga en `TableroContratos` (no se guardan); filtro,
  orden y búsqueda sobre el arreglo en memoria.

- Estados de contrato y garantía como texto, sin el motor de estados; sin acciones registradas.
- La comisión entra por un gasto de demostración (MV-003), no por una orden de servicio OS-… (llegan en el tramo 3).
- El número de contrato de la entidad es texto libre.
- Monto vigente, plazo y penalidad se recalculan en cada pantalla (no se guardan).

## Dónde está en el código

`app/Modules/Erp/Contratos/` (provider, `Services/ContratosService.php`, `VentaDesdeElContrato.php`,
`ContratosDesdeElErp.php`, `Resumen/TarjetaContrato.php`, `Filament/Resources/Contratos/`); al ganar,
`Erp/Presupuestos/Services/ProyectoDesdeLaGanada.php`; la comisión, `GastosDemoService::enGastosGenerales()`; datos en
`DemoSeeder::contratoDe()`.

## Cambios desde la versión anterior

- **v5** (observaciones-22, punto 2, MV-194): la tarjeta pasa a «la hoja» con cintas sobre el membrete; los chips y
  selectores de arriba pasan a la columna de filtros a la izquierda (Estado con casillas, Avisos, Línea de solución,
  Cliente, Año); el panel deslizante y el doble clic se quitan: un clic abre la ficha completa en una ventana al centro
  con dirección propia. La ficha deja sus pestañas: hitos, garantías, adendas y penalidades son secciones de la hoja,
  con sus botones. La carta fianza pasa a coral a 30 días. Estilos de hoja y ventana, piezas comunes de Núcleo
  (`nucleo::filament.hoja.estilos`, `nucleo::filament.hoja.ventana`, `AbreHojaEnVentana`), también para Subcontratos.

- **v4.1** (observaciones-21, punto 14, MV-191): páginas de 8 tarjetas con el pie común. La siembra desde cero ya no
  se corta si una persona del caso de tareo dejó de estar asignada esta semana.
- **v4** (observaciones-21, MV-178): la sigla pasa de CT a CONTR. Una migración renumera los contratos, mueve el
  contador de la serie y corrige los conceptos de caja que citaban un contrato. Auditoría: los textos de Mien, la tarjeta del proyecto y la operación «Crear contrato» de esta ficha, y la ficha del contrato en `parte-6`, también dicen CONTR.
- **v3** (observaciones-6, MV-071): `/contratos` pasa de tabla a tarjetas con barra doble, hitos, semáforo, cifras,
  chips, orden por urgencia, calendario de vencimientos, panel de resumen con acciones y avisos en Mien. Las acciones de
  adenda, garantía y penalidad se comparten entre la ficha y el panel (`AccionesContrato`). Demo
  (`Demo\ContratosCasosSeeder`): borrador (historia clínica), vencido con penalidad en riesgo (mantenimiento CCTV,
  S/ 825.60), al día con dos valorizaciones (sistema hospitalario), atrasado 23 puntos y con carta fianza a ~20 días
  (red de datos), culminados de 2024 y 2025.

v2 (2026-11-20, por `t3-compras`): la comisión de la carta fianza ya no entra por un gasto de demostración: es una
orden de servicio de tipo «Garantía financiera», aprobada, conforme y pagada, imputada a la partida de gastos generales
(OS por 180.00 a PC-04 en el escenario del v4).
