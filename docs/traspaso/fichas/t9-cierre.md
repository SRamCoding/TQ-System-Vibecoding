# Ficha · Cierre del proyecto (flujo 6)

- **Estado:** en curso (v4, observaciones-21; la v1 quedó aprobada, MV-009)
- **Versión:** v4 (Lo aprendido con el origen como eje y páginas, MV-191; v3: lo aprendido cubre todo el ciclo de la empresa, MV-163; v2: lecciones que aparecen cuando hacen falta, MV-144)
- **Tramo de la ruta:** fuera de la ruta (MV-015)
- **Aprobada (v1):** 2026-11-20 · etiqueta `aprobado/t9-cierre-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-06.md`; `parte-8-criterios-aceptacion.md` (F6: se intenta
  cerrar con una OC abierta y el tareo sin cerrar → no se puede y la lista muestra ambas).

## Qué hace

El proyecto no termina con la última factura: termina cuando no queda nada abierto con el cliente, los proveedores ni
el banco, y cuando lo aprendido quedó guardado. El cierre es una lista de verificación; el botón se activa cuando nada
bloquea. Al cerrar se congela el presupuesto contra real por partida y el margen real; se escribe lo aprendido, que
queda para Preventa como histórico; y la carta fianza, cuando el banco la libera, se registra como devuelta.

## Decisiones de Sebastián

- **MV-191** (cruza módulos) · Lo aprendido: arriba el buscador y «Anotar una lección» (azul de la franja) en una línea;
  el origen como control segmentado de todo el ancho con su cantidad (el filtro que manda); debajo, discretas, solo las
  causas de ese origen (con «Todo el ciclo», en filas por tipo: Obra, Comercial, Compras, Postventa); la cuenta en una
  línea gris; tarjetas de la más usada a la menos usada, nueve por página con el pie común de toda lista de tarjetas.
- **MV-163** (cruza módulos) · Lo aprendido cubre todo el ciclo: cada lección tiene un origen (Proyecto, Oportunidad ganada o perdida, Licitación perdida, Compras y proveedores, Postventa); nace en esos momentos con un paso opcional «¿Qué aprendimos?» y desde la ficha de cada uno con «Anotar lo aprendido»; causas por origen en el catálogo (Listas) con «Otro»; el aviso «Lo aprendido en N casos parecidos» sale también en oportunidades, licitaciones, órdenes de compra y tickets (la IA sugiere, la persona decide); chips por origen en la pantalla. Amplía MV-144.
- **MV-144** (cruza módulos) · Lo aprendido son lecciones con título, causa de un catálogo, qué hacer, proyecto, tipo de
  negocio y entidad; pantalla con buscador, chips por causa y tarjetas; y un aviso «Lo aprendido en N obras parecidas»
  al cotizar o presupuestar algo parecido («la IA sugiere, la persona decide»).
- **MV-015** (general) · Lo que el v4 tenía y la ruta dejó fuera también entra; cierre del proyecto.
- **MV-009** (general) · Aprobada sin revisión; los cambios vienen al final.

## Pantallas y navegación

- **v4 (MV-191): el origen manda, con páginas.**
  - **Lo aprendido** `/lo-aprendido`: arriba, en una línea, el buscador (ancho) y a su derecha el botón «+ Anotar una
    lección» relleno en el azul de la franja. Debajo, el origen como **control segmentado** de todo el ancho (fondo de
    tarjeta, seis opciones pegadas, cada una con su cantidad: «Todo el ciclo 14 · Proyectos 8 · Oportunidades 2 ·
    Licitaciones 1 · Compras 2 · Postventa 1»; la elegida rellena en azul con texto blanco).
  - **Las causas**, más chicas (chips con solo borde; la elegida con fondo azul suave), cada una con su cantidad y solo
    las que tienen lecciones. Con un origen elegido, una sola fila con las causas de ese origen. Con «Todo el ciclo»,
    una fila por tipo con su etiqueta chica a la izquierda: **OBRA** (causas de proyectos: Metrado, Plazo, Compras,
    Subcontrato, Cliente, Cobranza, Otro), **COMERCIAL** (de oportunidades y licitaciones juntas: Precio, Relación con
    el cliente, Requisitos de las bases), **COMPRAS** (Calidad del material, Entrega atrasada) y **POSTVENTA** (Falla
    del equipo). En cada fila, el orden del catálogo (Listas) con «Otro» al final. Una causa elegida en «Todo el ciclo»
    filtra solo dentro de su tipo (la causa «Otro» de Obra no trae las «Otro» de Compras). Cambiar el origen limpia
    la causa.
  - **Línea gris:** «14 lecciones · las más usadas primero» o, con una causa elegida, «1 lección · causa: Precio».
  - **Tarjetas** en dos columnas, sin borde: la causa como chip arriba a la izquierda y «usada N veces» a la derecha; el
    título en negrita; qué hacer la próxima vez; y abajo, tras una línea fina, el origen y de dónde salió en gris
    («Proyecto · PRY-2024-0001 · Videovigilancia y centro de monitoreo de Valle Norte»), en una línea (lo largo se
    corta con «…»). Ordenadas de la más usada a la menos usada.
  - **Páginas:** 8 tarjetas por página (cuatro filas de dos); abajo «Mostrando 1–8 de 14 lecciones» y «‹ Anterior · 1
    · 2 · Siguiente ›». La página queda en la dirección (`?pagina=2`); cambiar el origen, la causa o la búsqueda vuelve
    a la página 1. Con «Todo el ciclo» la causa elegida va en la dirección como `causa=obra.plazo`.
- **v3 (MV-163): todo el ciclo.**
  - **Lo aprendido** `/lo-aprendido`: arriba del todo, chips por origen con su cantidad («Todo el ciclo · 14 ·
    Proyectos · 8 · Oportunidades · 2 · Licitaciones · 1 · Compras · 2 · Postventa · 1»); debajo, los de causa (las de
    ese origen, o todas). Elegir un origen suelta la causa elegida. Cada tarjeta dice su origen: «Oportunidad ·
    OP-2026-0020 · Cámaras corporales para serenazgo · Videovigilancia · Gobierno local». El panel de una lección:
    «Origen · Oportunidad» con su enlace (otra pestaña) y la ficha (cliente, entidad o proveedor).
  - **Anotar una lección:** primero «De dónde sale» (Proyecto, Oportunidad, Licitación, Compras y proveedores,
    Postventa); luego el registro (el proyecto, la oportunidad, la licitación, la orden de compra o el ticket, con
    buscador; en compras, o solo el proveedor); título corto; la causa, del catálogo de ese origen («Otro» pide
    «¿Cuál?»); qué hacer la próxima vez; y «De dónde salió» (partida, material o equipo). Se llega con todo puesto
    desde «Anotar lo aprendido ↗» (otra pestaña): `?origen=oportunidad&id=…`, `?origen=licitacion&id=…`,
    `?origen=compras&id=<orden>` o `?origen=compras&proveedor=<ficha>`, `?origen=postventa&id=<ticket>`; y como antes
    `?anotar=<proyecto>&causa=…&sobre=…` desde el panel del margen y el cierre.
  - **Dónde nace (el paso «¿Qué aprendimos?»):** arriba de la ficha, cuando es el momento y todavía no tiene lección,
    una franja dorada punteada con la pregunta y «Anotar lo aprendido ↗»: oportunidad ganada («La ganamos. ¿Qué
    aprendimos para la próxima?») o perdida («La perdimos. ¿Qué aprendimos?»); licitación perdida («No obtuvimos la
    buena pro. ¿Qué aprendimos?»); orden de compra con una recepción con problema («Una recepción llegó atrasada /
    incompleta / con mala calidad. ¿Qué aprendimos?»); ticket de postventa resuelto o cerrado («Se cerró el reclamo.
    ¿Qué aprendimos?»). Fuera del momento, solo el enlace «Anotar lo aprendido ↗», discreto, arriba a la derecha (y en
    la ficha de un proveedor de Personas y empresas). El cierre del proyecto y el panel del margen, como antes.
  - **Registrar recepción** (orden de compra) pide además «¿Llegó con algún problema?» (Sin problema, Llegó atrasada,
    Llegó incompleta, Mala calidad); con problema, el aviso dice «arriba puedes anotar lo aprendido».
  - **El aviso «Lo aprendido en N casos parecidos»** (antes «obras parecidas») sale también arriba de una oportunidad,
    una licitación (al preparar el expediente), una orden de compra (lecciones de ese proveedor o de un material
    parecido, solo de compras), un ticket (cliente o equipo parecido) y la ficha de un proveedor. Igual que antes: la
    más útil en una frase, «Ver» y «No aplica»; dice el origen de cada lección.
- **Proyecto → pestaña «Cierre»** (`/proyectos/{id}?pestana=cierre::tab`), la última:
  - «Cerrar proyecto · N pendientes» con la tabla Condición / Estado (✓ en verde lo resuelto; en rojo lo que bloquea;
    en ámbar los avisos) y el botón **Cerrar proyecto** (desactivado si algo bloquea; pide un comentario).
  - Ya cerrado: «Lo que quedó congelado» (fecha, vendido, facturado, costo real, margen real y %; por partida:
    presupuestado, real y diferencia, en rojo si se pasó), «Lo aprendido» con **Escribir lo aprendido**, y
    «Garantías» con **Registrar devolución** en las vigentes, renovadas o liberadas.
- **Inicio:** caja «Lo aprendido» → `/lo-aprendido`: proyecto (enlace a su pestaña Cierre), fecha de cierre, margen
  real y %, «Dónde se pasó» (las tres partidas con más sobrecosto) y lo aprendido.
- El «Cerrar» del menú «Más» de la ficha pasa por la misma verificación.

- **Lo aprendido (MV-144)** `/lo-aprendido`, caja de Techquk: buscador grande («Buscar lo aprendido: cámaras, plazo,
  municipalidad, cable…»; sin tildes ni mayúsculas, resalta; Esc borra), chips por causa con su cantidad (Todas · 7,
  Metrado · 2, Plazo, Compras, Subcontrato, Cliente, Cobranza; solo las que tienen) y **+ Anotar una lección**.
  Tarjetas en dos columnas, las más usadas primero: la causa en una etiqueta, «usada N veces», el título en negrita,
  qué hacer y «PRY-2024-0001 · <proyecto> · Videovigilancia · Gobierno local». Clic: panel con la lección entera y su
  proyecto (otra pestaña); abrirla suma una vez a «usada». El buscador y el chip quedan en la URL.
- **Anotar una lección:** desde «+ Anotar una lección», desde «Anotar lo aprendido ↗» del panel de «¿Cuánto se ganó?»
  (llega con el proyecto, la causa y la partida ya puestos) o desde la pestaña Cierre del proyecto («Anotar lo
  aprendido ↗», que abre Lo aprendido con el proyecto puesto). La pestaña Cierre lista las lecciones del proyecto.
- **El aviso (MV-144):** arriba de una cotización o un presupuesto, si hay lecciones de obras parecidas: un recuadro
  con borde dorado que toma el foco al aparecer, «Lo aprendido en 2 obras parecidas», la más útil en una frase
  («Las cámaras importadas llegan 70 días tarde: Pedir los equipos…»), su origen («PRY-2024-0001 · Plazo · sugerida por
  la IA: …» o «parecida: Mismo tipo de negocio y mismo tipo de entidad») y los botones **Ver** (las muestra todas, cada
  una con su proyecto ↗ y su «No aplica»; ver suma a su «usada») y **No aplica** (esa no vuelve a aparecer en esa
  cotización o presupuesto).

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Cerrar proyecto | comentario (≤ 300) | en ejecución; ninguna verificación que bloquea pendiente (mensaje con todas las que faltan) | proyecto cerrado; al confirmarse, el cierre congelado |
| Escribir lo aprendido | texto | hay cierre | lecciones del cierre |
| Registrar devolución | — | proyecto cerrado | garantía «devuelta» |

## Verificaciones

| Condición | Bloquea | Pendiente cuando |
|---|---|---|
| Órdenes abiertas | sí | órdenes del proyecto en borrador, aprobada o recibida parcial |
| Material asignado sin despachar | sí | reservas del proyecto menos salidas > 0 |
| Tareo sin cerrar | sí | semanas de tareo abiertas |
| Facturas de proveedor retenidas | sí | facturas de compra sin pagar retenidas o con diferencia en el cruce |
| Valorizaciones en borrador | sí | valorizaciones del contrato en borrador |
| Conformidad final registrada | aviso | el último hito del contrato sin fecha real |
| Comprobante de venta emitido | aviso | ninguna factura de venta |

## Datos

- **v3 (MV-163):** `lecciones` suma `origen` (proyecto, oportunidad, licitacion, compras, postventa), `origen_id` (el
  registro; en compras puede faltar si nace de la ficha del proveedor) y `party_id` (cliente, entidad o proveedor);
  `proyecto_id` deja de ser obligatorio (se llena si el origen lo tiene: el proyecto, la orden o el ticket). La causa
  guarda el código del motivo de su lista. `leccion_sugerencias.contexto_tipo` suma oportunidad, licitacion, orden,
  ticket y proveedor. `recepciones.problema` (atrasada, incompleta, calidad; vacío si no hubo).
- `lecciones` (título 120, causa `metrado|plazo|compras|subcontrato|cliente|cobranza|otro`, causa_otro 120, qué hacer,
  proyecto, línea de solución y tipo de entidad copiados del proyecto, sobre 200, usada, auditoría) y
  `leccion_sugerencias` (lección, contexto `cotizacion|presupuesto` + id, origen `ia|parecido`, motivo, puntaje, estado
  `sugerida|vista|no_aplica`, quién la resolvió; única por lección y contexto). `proyecto_cierres.lecciones` (el texto
  de antes) queda solo para los cierres sin lecciones.
- Demo (`TechqukCasosSeeder`): siete lecciones en seis causas, y dos sugeridas por la IA para la cotización
  OP-2026-0012 · COT-01 (48 cámaras IP para la Municipalidad Provincial de Valle Norte).

Tabla nueva `proyecto_cierres` (proyecto único, fecha, vendido, facturado, presupuestado, costo, margen real, margen %,
partidas congeladas con presupuestado, real y diferencia, lecciones). Permiso nuevo `erp.cierre.gestionar`. Cada
módulo registra sus verificaciones en una lista que Proyectos consulta como condición de la transición «cerrar».

## Reglas y números

- **Parecido (v3, MV-163):** misma ficha (cliente, entidad o proveedor) 3.5 puntos; mismo tipo de negocio 2; mismo tipo
  de entidad 1.5; algo parecido en partidas, ítems de la orden, objeto o equipo («De dónde salió» contra esos textos,
  60 % de letras en común) 2. Desde 3.5, se sugiere. No se sugieren las lecciones del mismo registro ni (en una
  cotización o presupuesto) las de su propio proyecto. En órdenes y proveedores, solo lecciones de compras.
- **Causas por origen (v3):** cinco listas en Listas → Motivos, «Causas de lo aprendido · <origen>»: de obra
  (Metrado, Plazo, Compras, Subcontrato, Cliente, Cobranza); oportunidad y licitación, comerciales (Precio, Propuesta
  técnica, Requisitos de las bases, Tiempo para preparar la propuesta, Relación con el cliente, Competencia); compras
  (Proveedor incumplió, Calidad del material, Precio de compra mal estimado, Entrega atrasada); postventa (Falla del
  equipo, Instalación, Uso del cliente); todas con «Otro». Se renombran o desactivan ahí.
- **Momento de preguntar (v3):** oportunidad en «ganada» o «perdida»; licitación en «perdida»; orden con alguna
  recepción con problema; ticket «resuelto» o «cerrado». Deja de preguntarse cuando ese registro tiene una lección.

- **Margen real** = vendido (del contrato, con penalidades; si no, lo facturado) − costo ejecutado; % sobre lo vendido.
- F6 en la demo: Plaza de Armas (PRY-2026-0003) no se puede cerrar: «Órdenes abiertas (OC-2026-0028 recibida
  parcial); Material asignado sin despachar (4 unidades reservadas); Tareo sin cerrar (semana del 16/11)».
- Cerrados de la demo: P1 videovigilancia vendido 1,872,370.44, costo 1,978,015.94, margen **−105,645.50 (−5.6 %)**
  (la penalidad); colegio 16,153.67 (8.9 %); computadoras 8,895.02 (7.5 %); videoconferencia 23,944.00 (26.2 %);
  telemetría 41,034.80 (21.2 %). Lecciones escritas en P1, colegio y telemetría; la carta fianza del colegio está
  liberada esperando que se registre su devolución.

## Supuestos sin confirmar

- (v4) Con «Todo el ciclo», cada tipo muestra solo las causas que tienen lecciones (la lista del pedido enumera las de la
  demo), en el orden del catálogo; Oportunidades y Licitaciones suman sus causas en la fila Comercial.
- (v4) La línea de abajo de cada tarjeta ya no lleva el tipo de negocio ni el tipo de entidad (siguen en el panel).
- (v3) «¿Qué aprendimos?» no va dentro de los diálogos de ganar, perder ni del resultado de la licitación (viajan por el
  navegador y por la acción registrada): es una franja en la ficha, justo después, con el enlace que abre el formulario
  ya llenado. Lo mismo al cerrar un ticket.
- (v3) Una licitación «descalificada» es la misma «perdida» (el estado no las distingue); «desierta» no pregunta.
- (v3) Todo ticket de postventa cuenta como garantía o reclamo.
- (v3) Una lección de compras desde la ficha del proveedor no tiene orden; se sugiere por el proveedor.
- **Parecido (MV-144):** una lección se sugiere sola si suma 3.5 puntos: mismo tipo de negocio 2, mismo tipo de
  entidad 1.5, una partida del presupuesto parecida a «sobre» 2. No se sugieren las lecciones del mismo proyecto.

- La conformidad final y la factura de venta se avisan pero no bloquean (en la demo los cerrados no tenían su
  facturación cargada en el momento del cierre).
- «Material sin despachar» se mide con las reservas del proyecto, porque aún no hay despachos de almacén.
- El cierre congelado se puede rehacer (la demo lo rehace después de cargar la facturación); los costos que llegan
  tarde como «ajuste posterior con aprobación» quedan fuera.
- La lista «Por insumo» del presupuesto contra real queda fuera: se congela por partida.
- El contrato no se culmina solo al cerrar (la demo lo culmina aparte, como antes).

## Atajos tomados

- (v4) La página corta la lista ya traída de la base (son pocas lecciones); en el repo original, la página la pide el
  endpoint (límite y desde).
- (v3) Las causas leen el catálogo de motivos directo con consultas; las familias las crea el servicio desde el seeder
  (`asegurarCausas`). El parecido se calcula al abrir la ficha (y se guarda), no con una tarea en segundo plano.
- (v3) El momento de preguntar se calcula en la vista del aviso, consultando el estado de cada tabla.
- **La IA de las lecciones (MV-144):** el proceso de IA que compara la cotización con las lecciones no está registrado
  todavía en «Inteligencia artificial»; las sugerencias de la IA de la demo vienen del seeder (como manda AGENTS.md) y
  las demás salen de la regla de parecido. El repo original registra el proceso y deja la regla como respaldo.

- Las verificaciones consultan tablas de otros módulos directamente desde el módulo Cierre.
- El cierre congelado se guarda como JSON en una columna.
- El seeder recongela los cerrados y cambia el estado de la garantía directo en la tabla.

## Dónde está en el código

`app/Modules/Erp/Cierre/` (`Services/CierreService.php`, `Filament/CierreDelProyecto.php` y su vista `pestana`,
`Filament/Pages/LoAprendido.php`, migración `proyecto_cierres`); en Proyectos, `Condiciones/VerificacionesCierre.php`
y `Condiciones/ProyectoSinPendientes.php` en la transición «cerrar»; datos en `DemoSeeder::cierres()`.

## Cambios desde la versión anterior

- **v4** (observaciones-21, punto 14, MV-191): Lo aprendido con el buscador y «Anotar una lección» en una línea, el
  origen como control segmentado, las causas debajo según el origen (por tipo en «Todo el ciclo»), la línea de cuenta,
  tarjetas con su pie separado y nueve por página con el pie común.
