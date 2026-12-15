# Ficha · Contratos, garantías, penalidad y adendas (flujo 1)

- **Estado:** en curso (v4, observaciones-21; la v2 quedó aprobada)
- **Versión:** v4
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

- **MV-191** (cruza módulos) · `/contratos` se pagina con el pie común: 8 hojas por página (cuatro filas de dos);
  los grupos «Por completar» y «En curso» dicen cuántos hay en toda la lista.
- **MV-178** (cruza módulos) · Los contratos se numeran con la sigla CONTR («CONTR-2026-0003»); los existentes se
  renumeraron conservando año y correlativo.
- **MV-071** (ficha; los avisos tocan Mien) · `/contratos` en tarjetas que avisan antes, con calendario de vencimientos.
- **MV-006** (cruza módulos) · Al ganar nace todo en un paso; el contrato se suma a ese paso.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Inicio:** caja «Contratos» en el área ERP.
- **Contratos** `/contratos` (v3, MV-071): pestañas **Contratos · Calendario de vencimientos**; cinco cifras (contratos
  vigentes, monto vigente, penalidad en riesgo en coral, cartas fianza a 30 días, garantizado con bancos). No hay
  «nuevo»: nacen al ganar.
  - Vista Contratos: chips Vigentes, Por completar, Por vencer (30 días), Vencidos, Con penalidad, Culminados (con su
    cuenta; «Limpiar filtros»), buscador (código, n.° de la entidad, objeto, cliente), cliente y orden (Urgencia por
    omisión, Monto, Días restantes, Atraso, Cliente). Tarjetas en dos columnas (una en angostas) con borde izquierdo de
    alerta: cliente, objeto, código y n.° de la entidad; monto vigente con adendas y estado; **barra doble** plazo
    (% de días pasados, «N días restantes» o «vencido hace N días») y avance (valorizado ÷ monto vigente sin IGV; gris
    0 % «sin valorizaciones»; coral «atrasado N puntos» si va más de 10 puntos detrás del tiempo); **hitos en
    miniatura** (firma, entrega, instalación, conformidad) con la marca de hoy, cumplidos llenos y vencidos en coral;
    penalidad diaria (y aplicada) y el **semáforo de la carta fianza** (verde vigente, ámbar a 60 días o menos, coral a
    30 o vencida, gris sin carta). Con urgencia, los borradores van arriba en «Por completar · N» con su botón
    **Completar y activar**; luego vencidos (el más atrasado primero), carta fianza a 30 días, días restantes de menos a
    más y al final los culminados. Al filtrar u ordenar, las tarjetas se reacomodan con la animación.
  - **Clic** en una tarjeta: panel deslizante con el resumen («Lo que hay que mirar todos los días»: plazo, monto,
    penalidad diaria con tope, aplicada y en riesgo, garantía; la barra doble y el próximo hito) y los botones Aplicar
    penalidad, Registrar adenda, Registrar garantía y Abrir ficha. **Doble clic:** la ficha completa.
  - Calendario de vencimientos: columnas Vencidos, Esta semana, las siguientes semanas y luego por mes, con chips de fin
    de plazo (bandera) y de vencimiento de carta fianza (escudo) con su monto; clic abre el mismo panel.
- **Mien (v3):** «La carta fianza de CONTR-… vence en N días», «El contrato CONTR-… vence en N días / venció hace N días» (con
  la penalidad en riesgo) y «CONTR-… va atrasado N puntos contra su plazo».
- **Ficha** `/contratos/{id}`: pestañas Resumen, Hitos, Garantías, Adendas y Penalidades.
  - Resumen: sección «Lo que hay que mirar todos los días» (plazo, penalidad diaria con su fórmula y tope debajo,
    penalidad aplicada en rojo, garantía vigente) y «El contrato» (cliente, número de la entidad, origen, objeto, monto
    contractual, con adendas, vendido neto, firma, inicio, fin con adendas, forma de pago, garantía técnica y enlace al
    proyecto).
  - Garantías: tipo y número, banco, monto, vence (con «en N días» a partir de 60 y en rojo a 30), comisión con el
    gasto que generó («GD-2026-0123 › gastos generales») y estado. Botones «Registrar garantía» y «Cambiar estado».
  - Adendas: número, fecha, motivo, monto adicional y días. Botón «Registrar adenda».
- **Botones de la ficha:** Completar y activar (borrador), Aplicar penalidad, Culminar, Abrir proyecto.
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
- P8: su carta fianza vence el 12/12/2026 (aviso a 30 días en el tablero).

## Supuestos sin confirmar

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
