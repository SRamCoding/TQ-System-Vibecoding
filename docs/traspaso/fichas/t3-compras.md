# Ficha · Compras y almacén: de la necesidad al costo (flujo 2)

- **Estado:** en curso (v4, vigésima tercera tanda; la v1 quedó aprobada)
- **Versión:** v4
- **Tramo de la ruta:** T3
- **Aprobada:** 2026-11-20 · etiqueta `aprobado/t3-compras-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-02.md` (requerimiento, doce tipos de compra, aprobación con
  exceso, cuadro comparativo, orden con seguimiento, recepción en obra); `parte-8-criterios-aceptacion.md` (F1 y F2).

## Qué hace

El especialista arma un requerimiento desde el proyecto: cada línea declara su tipo de compra y su partida, y el
sistema muestra el stock y cómo queda cada partida («quedaría al 91 %»). Si una línea excede su partida, quien aprueba
tiene que escribir el motivo. Al aprobarse, lo que hay en el Almacén Central se reserva (su costo queda comprometido) y
se atiende con un despacho; lo demás va a Compras, que abre un cuadro comparativo con las ofertas de los
proveedores y adjudica con motivo obligatorio. Nace la orden de compra o de servicio, que hereda líneas, imputaciones y
precios; al aprobarse compromete el costo en cada partida (con motivo si excede). La recepción en obra (o la
conformidad del servicio) pasa a ejecutado lo recibido. Desde aquí **el costo de los proyectos entra por órdenes**,
no por el gasto de demostración: el tablero de cada proyecto se mueve con las compras reales.

## Decisiones de Sebastián

- **MV-027** (cruza módulos) · «Oferta de proveedor» (OFP-001); «cotización» solo para lo que Techquk ofrece a sus clientes.
- **MV-028** (negocio) · Control de herramientas propias en Abastecer; solo dónde está.
- **MV-003** (ficha) · El gasto de demostración se va con las órdenes: aquí se reemplaza en los costos de proyecto
  (queda solo para el gasto directo de la empresa).
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.
- **MV-108** (cruza módulos) · Almacén completo: kardex, series de Postventa, conteo con aprobación desde S/ 1,000, kits,
  almacenes de obra, devolución de obra y al proveedor, venta de material; nunca ingreso sin orden; permiso por movimiento.
- **MV-109** (cruza módulos) · Abastecer: ofertas por enlace único, último precio con alerta del 10 %, calificación de
  proveedores, entregas atrasadas (aviso 2 días antes), juntar obras, reposición automática, plan de compras y acuerdos de precio.
- **MV-204** (ficha) · Categorías de herramienta: una lista nueva en Directorio y catálogos › Listas, como Líneas de
  solución, con su ícono SVG subido (mismo campo y comportamiento de MV-195), en lugar de la lista fija del código.

## Pantallas y navegación

- **Inicio:** cajas «Requerimientos», «Órdenes» y «Almacén» en el área ERP.
- **Requerimientos** `/requerimientos`: código (proyecto debajo), para qué (solicitante debajo), estimado, se necesita,
  estado. **Nuevo requerimiento** (panel ancho): proyecto, para qué, fecha, y líneas con tipo de compra, ítem del
  catálogo (llena descripción y unidad), descripción, unidad, cantidad, imputación (las partidas del proyecto) y precio
  estimado (vacío: el costo del catálogo).
- **Ficha del requerimiento**: «Líneas» (ítem, tipo, cantidad, stock en el Almacén Central, imputación, estimado y en
  qué quedó: por comprar, en cuadro, con orden, reservada, despachada), «Cómo queda cada partida» (presupuestado, ya
  comprometido, este requerimiento, «quedaría al» en ámbar desde 90 % y rojo sobre 100 %), «Cuadro comparativo» (un
  proveedor por columna: precio por ítem, total, plazo, forma de pago, evaluación histórica, «elegido» y el motivo) y
  «Aprobación». Botones según el estado: Enviar a aprobación, Aprobar (pide motivo si excede), Rechazar (comentario
  obligatorio), Despachar a obra, Abrir cuadro comparativo, Agregar oferta de proveedor, Adjudicar.
- **Órdenes** `/ordenes`: orden (tipo debajo), proveedor, proyecto o «Gasto directo», monto, entrega, estado; filtros
  por estado y clase. **Ficha**: ítems (cantidad, precio, subtotal, imputación, recibido con comprometido y ejecutado
  debajo) y «Seguimiento» (entrega pactada, lugar, forma de pago, quién aprobó y si con motivo de exceso, seguimiento,
  cuadro y su motivo). Botones: Aprobar, Registrar recepción (o «Dar conformidad» en servicios), Seguimiento, Marcar
  pagada.
- **Almacén** `/almacen`: stock del Almacén Central con reservado, disponible y costo promedio; el valor del stock en
  el subtítulo.
- **Contratos → Garantías:** la comisión muestra su orden de servicio («OS-2026-0012 › gastos generales»).
- **Almacén** (Inicio → Abastecer → Almacén, `/almacen`): chips por almacén (central y uno por obra, con su valor) y
  «+ Almacén de obra»; cifras: valor del stock, reservado para obras, bajo el mínimo, devoluciones de obra del mes (cuánto
  bajaron el costo de cuántos proyectos), último conteo con su diferencia. Botones: Recibir (lleva a Órdenes: no hay
  ingreso sin orden), Despachar a obra (lleva a Requerimientos), Devolución de obra, Transferir, Consumir en obra (solo en
  un almacén de obra), Contar inventario, Armar kit, Devolver al proveedor, Vender material. Tabla con buscador: código,
  ítem (etiquetas «bajo el mínimo», «contar este mes», «N dañado»), und., stock, reservado, disponible, costo promedio,
  series o kit. Clic en la fila abre la ficha del ítem.
- **Ficha del ítem** (`/almacen/item/{producto}`): stock por almacén, mínimo y máximo (editar), receta si es kit, kardex
  con chips por almacén (fecha, movimiento, documento, entra, sale, saldo, costo promedio) y sus series.
- **Conteo** (`/almacen/conteo/{n}`): una fila por ítem con lo que dice el sistema y lo contado; guardar, cerrar y, si el
  ajuste pasa el monto, aprobar (aparece en Mien de quien tiene el permiso).
- **Series** (`/almacen/series`, «Buscar una serie»): buscador; la tarjeta de la serie muestra dónde está, garantía (la
  más tardía entre la nuestra y la del fabricante) y su historia (comprada, recibida, despachada, instalada, tickets).
- **Ficha del proyecto → Más → «Series instaladas aquí»** abre las series filtradas por el proyecto.
- **Órdenes → Recibir**: si el ítem lleva serie y va al almacén, una serie por unidad. **Requerimientos → Despachar**:
  se marcan las series que salen. **Tickets → Nuevo ticket**: la serie se busca y trae cliente, garantía e instalación.
- **Finanzas:** «Notas de crédito por recibir (N)» en Facturas de proveedor y «Ventas de material por facturar (N)» en
  Facturas emitidas.
- **Abastecer** suma dos cajas: **Plan de compras** (`/plan-compras?proyecto=`) y **Acuerdos de precio** (`/acuerdos-precio`).
- **Requerimiento → Cuadro comparativo** (MV-109): cabecera con el ítem, los requerimientos que cubre y «Solicitud enviada el
  … a N proveedores · M respondieron»; botón «Pedir ofertas» / «+ Pedir a otro proveedor» (proveedores, «responder hasta»);
  una tarjeta por oferta (precio unitario, total, entrega, pago, estrellas, entregó a tiempo, devoluciones, condiciones,
  marcas «Mejor precio», «Mejor entrega», «Recomendada», botón «Adjudicar» que abre el modal con esa oferta elegida) y una
  tarjeta punteada por solicitud pendiente («Pendiente · vence …», «Copiar enlace», «Recordar»); a la derecha, «Último
  precio pagado» con el historial y la línea «Las ofertas de hoy están dentro de lo normal (±N %)» o cuál se sale.
- **Requerimiento → Líneas:** columna «Último precio» (o «Acuerdo: S/ … hasta …»), en coral «estimas N % más» si pasa el
  parámetro. Sección **«Juntar con otras obras»** si otros requerimientos aprobados piden el mismo ítem el mismo mes, con
  el botón «Juntar en un cuadro». Sección **«Reposición automática»** en las armadas solas (borrador).
- **Formulario del proveedor** (`/oferta/{token}`, sin sesión): saludo, plazo, ítems agrupados (el mismo ítem de varias
  obras en una fila con la cantidad sumada), precio unitario por ítem, entrega en días, condiciones, PDF opcional;
  «Enviar oferta» / «Corregir oferta».
- **Órdenes:** columnas «Pactada» y «Entrega» (atrasada N días, vence en N días, en plazo, recibida a tiempo o con atraso;
  «la obra lo necesita el …»); filtro «Atrasadas o por vencer». En la orden: «Llamar al proveedor» (muestra el teléfono
  del contacto, anota lo que dijo) y «Nueva fecha» (fecha y motivo); la lista «Llamadas y nuevas fechas».
- **Personas y empresas → ficha → pestaña «Como proveedor»:** estrellas, órdenes en 12 meses, entregó a tiempo, atraso
  promedio, devoluciones, precio contra el promedio, comprado; acuerdos vigentes, últimas órdenes y comentarios del equipo
  («Anotar»).
- **Plan de compras:** chips de proyectos (en preparación o ejecución con presupuesto vigente); botones «Crear
  requerimientos de S{n}» (las tres primeras semanas con algo que pedir); «Inicio de las partidas» (fecha por partida);
  tabla ítem · partida (empieza, entrega en días, pedido, en almacén) contra 8+ semanas con la marca en la semana de
  compra: comprar, parte en almacén, hay en almacén, ya pedido («· tarde» si ya no alcanza el plazo); monto.
- **Acuerdos de precio:** tabla ítem, proveedor (nota), precio, «hasta mes año» (vence pronto / vencido / terminado),
  usado N veces, comprado con el acuerdo, «Terminar»; «Nuevo acuerdo» (proveedor, ítem, precio, desde, hasta, nota).
- **Ficha del proyecto → Más → «Plan de compras».**
- **Mien (globo):** Entregas (atrasadas y por vencer), Reposición automática (por enviar), Acuerdos de precio (vencen en un mes).
- **Directorio y catálogos › Listas › Categorías de herramienta** (MV-204, tras Líneas de solución): igual que Líneas
  de solución. Chips «Activas · N», «Desactivadas · N», «Todas · N» y «Nueva categoría»; una tarjeta por categoría con su
  ícono en el recuadro turquesa (sin ícono: un recuadro punteado «sin ícono»), el nombre y «N herramientas» («Sin
  herramientas todavía»; «· sin ícono» si no tiene); las desactivadas atenuadas. Al presionar una tarjeta, ventana al
  centro: nombre (1 a 80, sin repetir sin importar tildes ni mayúsculas), «Activa» y el campo «Ícono» de Líneas de
  solución (soltar o elegir un SVG, hasta 100 KB, reemplazar, quitar, aviso ámbar si trae colores: se verá entero en el
  turquesa); a la derecha, la vista previa al instante: la tarjeta de una herramienta sin foto (ícono en su recuadro al
  lado del nombre, o solo el nombre, más grande) y el renglón del filtro. Permisos: ver `catalogos.ver`, editar
  `catalogos.editar` (los de Listas). Desactivar no cambia las herramientas que ya la tienen: solo deja de ofrecerse.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Nuevo requerimiento | proyecto, para qué, fecha de necesidad, líneas (tipo, ítem, descripción, unidad, cantidad, imputación, precio estimado) | al menos una línea | `REQ-AAAA-NNNN` en borrador |
| Enviar a aprobación | — | todas las líneas con imputación («No se puede enviar: la línea 2 no tiene imputación.») | por aprobar |
| Aprobar requerimiento | motivo del exceso | si alguna partida se excede, el motivo es obligatorio | aprobado; las líneas de bienes con stock suficiente se reservan (comprometido = cantidad × costo promedio); las demás, por comprar |
| Rechazar | comentario (obligatorio) | por aprobar | rechazado (se puede corregir y volver a enviar) |
| Despachar a obra | línea reservada, fecha | reservada | sale del almacén; su comprometido pasa a ejecutado |
| Abrir cuadro comparativo | — | quedan líneas por comprar | `CC-AAAA-NNNN` abierto |
| Agregar oferta de proveedor | proveedor (ficha), plazo, forma de pago, evaluación, precio por línea | cuadro abierto | — |
| Adjudicar | proveedor elegido, motivo (obligatorio), lugar de entrega | — | `OC-` (si el tipo es un bien) u `OS-` en borrador con las líneas, imputaciones y precios elegidos |
| Aprobar orden | motivo del exceso | si alguna partida se excede, el motivo es obligatorio («excede PC-02.01 en S/ 48.00») | aprobada; cada línea comprometida en su partida (o centro de costo) |
| Registrar recepción / Dar conformidad | fecha, guía, dónde (obra o Almacén Central), cantidad por línea, observación | no más de lo pedido | recibida parcial o recibida; lo recibido pasa a ejecutado (en almacén, sin imputación, entra al stock a costo promedio) |
| Seguimiento | texto | — | — |
| Marcar pagada | — | — | lo ejecutado pasa a pagado (provisional hasta Tesorería, tramo 5) |
| (Contratos) Registrar garantía con comisión | — | árbol aprobado | OS «Garantía financiera» aprobada, conforme y pagada en la partida de gastos generales |

## Estados

Requerimiento: borrador → por aprobar → aprobado → atendido (todas sus líneas despachadas u ordenadas); por aprobar →
rechazado → por aprobar. Cuadro: abierto → adjudicado. Orden: borrador → aprobada → recibida parcial → recibida
(«anulada» existe en la lista, sin botón). Línea del requerimiento: pendiente, en cuadro, ordenada, reservada,
despachada.

## Datos

Tablas nuevas: `tipos_compra` (los doce del v4 como filas: bien para proyecto, importación, servicio puntual,
subcontrato, servicio con vigencia, garantía financiera, viáticos y caja chica, bien para la empresa, alquiler de
equipo, servicios profesionales, software y licencias, combustible y peajes; con su atención: recepción o conformidad),
`almacenes` (con el Almacén Central), `stock` (cantidad, reservado, costo promedio), `movimientos_almacen` (ingreso,
salida, reserva), `requerimientos` y `requerimiento_lineas`, `cuadros_comparativos`, `cuadro_cotizaciones` y
`cuadro_precios`, `ordenes` y `orden_lineas`, `recepciones` y `recepcion_lineas`. Los montos de cada línea están en
`imputaciones` (origen: la línea de la orden o la del requerimiento despachado). Permisos `erp.compras.ver`,
`.requerir`, `.aprobar` y `.comprar`.

Categorías de herramienta (MV-204): tabla `categorias_herramienta` (código único, nombre, activa, texto del SVG del
ícono, nombre del archivo, subido el, versión). `herramientas.categoria_id` reemplaza a `herramientas.tipo`: al migrar,
eléctrica → Eléctricas, altura → Trabajo en altura, vehículo → Vehículos, medición → Medición y prueba, manual →
Manuales. La demo suma Fibra óptica y pone íconos de trazo a todas menos Manuales (el caso «solo nombre»).

## Reglas y números

Escenario del v4 en la demo, proyecto **«Videovigilancia de la Plaza de Armas de Valle Norte»** (PRY-2026-0003):

- Presupuesto con APU: costo directo **17,750.00**, gastos generales 1,775.00, utilidad 1,420.00, IGV 3,770.10, total
  **24,715.10**. Árbol de 9 partidas: **19,525.00** (PC-01.01 5,830; PC-01.02 600; PC-02.01 1,512; PC-02.02 3,880;
  PC-02.03 1,380; PC-03 4,548; PC-04 1,775).
- Contrato CONTR-2026-0003 a 30 días: penalidad diaria **205.96**, tope **2,471.51**. Carta fianza de 2,471.51 con
  comisión **180.00** → OS imputada a **PC-04**.
- REQ «Instalación de postes»: 4 kits de cimentación con 6 en almacén → reservados, **PC-02.02 comprometido +480.00**;
  la grúa (650.00 a PC-04) y los conectores (PC-01.01) van a un cuadro abierto con una oferta de proveedor.
- REQ del cable: 650 m a 2.40; cuadro con Proveedor Andino (2.40, 2 días, 30 días, 4.5/5) y Redes del Norte (2.60, 1 día,
  contado, 3.8/5); adjudicado a Andino con motivo → **OC por 1,560.00** aprobada con motivo porque **PC-02.01 queda en
  −48.00**; recibidos 520 m en obra → **ejecutado 1,248.00**, comprometido sigue en 1,560.00, orden «recibida
  parcial», seguimiento «faltan 130 m».
- Margen proyectado del proyecto: **1,372.00** (vendido 20,945.00 − proyección 19,573.00), el punto de partida del
  escenario del flujo 7.
- Los 9 proyectos de la cartera: sus 104 costos son ahora 104 órdenes directas (100 unidades de monto ÷ 100), con los
  mismos montos de antes; 111 órdenes en total.
- **Kardex:** costo promedio ponderado al entrar; toda salida sale al promedio vigente y nunca deja el disponible negativo.
- **Devolución de obra:** baja el costo del proyecto en la misma partida donde se cargó y al costo con que salió (primero
  ejecutado, luego comprometido). En buen estado vuelve disponible; dañado queda aparte, no disponible.
- **Almacén de obra:** lo transferido no es costo del proyecto hasta que se consume (comprometido y ejecutado en la
  partida elegida). Un proyecto no se cierra mientras su almacén de obra tenga stock (verificación de cierre que bloquea).
- **Conteo:** ajuste total (valorizado al promedio) mayor a S/ 1,000.00 en valor absoluto espera aprobación (parámetro
  `almacen.ajuste_con_aprobacion`); por debajo se ajusta al cerrar.
- **Series:** las de Postventa; un ítem con serie recibido al almacén exige una por unidad y no se repiten.
- **Devolución al proveedor:** sale del almacén al costo de la orden y deja una nota de crédito pendiente en Finanzas.
- **Venta de material:** sale al promedio; el margen es precio menos costo; queda por facturar en Finanzas.
- **Permisos:** uno por movimiento (`almacen.devolucion-obra`, `transferir`, `consumir`, `contar`, `aprobar-ajuste`,
  `kits`, `devolver-proveedor`, `vender`, `crear-almacen`, `stock-minimo`).
- **Último precio:** la última línea del ítem en órdenes aprobadas o recibidas. Alerta si |estimado u ofertado − último| /
  último > `compras.alerta_precio_pct` (10.0). Con acuerdo vigente, se muestra el acuerdo.
- **Solicitud de oferta:** enlace único (40 caracteres) por proveedor y cuadro; vence a la hora elegida; hasta
  `compras.envios_por_enlace` (3) envíos: cada uno reemplaza la oferta anterior; cierra al adjudicar.
- **Calificación (12 meses):** a tiempo = recibidas cuya última recepción no pasa la fecha pactada **original**; atraso
  promedio en días; devoluciones al proveedor; precio contra el promedio de lo pagado (u ofertado) a los demás por los
  mismos ítems; comprado = suma de líneas de órdenes no anuladas.
- **Recomendación:** precio 50 %, entrega 25 %, calificación 25 %.
- **Entregas:** atrasada si la pactada ya pasó sin recibir; «vence pronto» desde `compras.aviso_entrega_dias` (2) antes.
- **Juntar:** líneas por comprar del mismo ítem en requerimientos aprobados de otras obras, con la misma necesidad en el
  mes; un cuadro, una orden (sin proyecto si cubre varios), cada línea con su partida.
- **Reposición:** dispara al salir stock del Almacén Central, al reservar y al fijar mínimos. Si disponible + lo que viene
  en órdenes sin proyecto < mínimo y no hay otra reposición abierta: requerimiento en borrador sin proyecto, centro de
  costo Suministro, tipo «bien de la empresa», cantidad = máximo (o mínimo × `compras.reposicion_factor_minimo`, 2) −
  proyectado. Al aprobarlo no se reserva del propio almacén.
- **Plan:** cantidad = metrado de la partida × cantidad del insumo material (con ítem del catálogo) del presupuesto vigente;
  falta = cantidad − lo ya pedido en requerimientos no rechazados; semana = inicio de la partida (o del proyecto) − plazo
  habitual (promedio de órdenes del ítem, o de sus ofertas, o `compras.plazo_habitual_dias` 7); precio: acuerdo, último
  precio o el del análisis.
- **Acuerdo:** uno vigente por proveedor e ítem; se aplica al crear cualquier orden con ese proveedor e ítem (también al
  adjudicar: manda sobre lo ofertado).

## Supuestos sin confirmar

- La reserva de stock es solo del Almacén Central y al costo promedio; no hay almacenes de obra ni números de serie.
- La orden toma el tipo de la primera línea adjudicada (un cuadro mezcla bien y servicio en una sola orden).
- Desde qué monto el cuadro comparativo es obligatorio queda por validar (el v4 lo pregunta): hoy hay órdenes directas.
- El motivo del exceso no pasa por la bandeja de aprobaciones del núcleo ni por el aprobador según monto.
- La recepción en almacén de algo imputado a un proyecto no se maneja (lo imputado se recibe en obra).
- Importación (embarque y prorrateo), servicios con vigencia, viáticos y combustible tienen su tipo pero no su
  comportamiento propio todavía; la reclasificación de un gasto ya hecho sigue siendo la del plan 2.8 que ya existía.
- El stock anterior a la décima tanda no tiene series: se exigen solo donde ya hay series registradas o se escriben.
- La garantía de una serie es la más tardía entre la de Techquk y la del fabricante.
- Solo las pérdidas de un conteo van a gasto directo (centro SUM, rubro «Ajustes de inventario»); los sobrantes solo
  suben el stock.
- Desarmar un kit devuelve los componentes al costo promedio vigente.
- «Contar este mes» marca los ítems que no se contaron en 90 días.
- El saldo inicial anterior al kardex aparece como «Inventario inicial».
- Un consumo en obra no se ata a un requerimiento en la pantalla.
- (MV-109) La recomendación pesa precio 50 %, entrega 25 % y calificación 25 %.
- (MV-109) Estrellas: 1 + 4 × % a tiempo; −½ por devolución (hasta −1½); −½ si su precio pasa 5 % el promedio; sin entregas
  medidas, 3; se redondea a media estrella.
- (MV-109) Una «Nueva fecha» no borra el atraso: la calificación compara con la fecha pactada original.
- (MV-109) El plazo de entrega es uno por oferta (no por ítem); la forma de pago es lo primero de las condiciones.
- (MV-109) «Mismo periodo» para juntar = mismo mes de la fecha de necesidad (o de aprobación).
- (MV-109) Cronograma del plan = «inicio previsto» por partida que se anota en el plan; si no hay, el inicio del proyecto.
- (MV-109) El acuerdo de precio manda sobre el precio ofertado al adjudicar.
- (MV-109) Demo: las órdenes históricas de «saldo de compra» y las vencidas hace más de 60 días quedan sin fecha pactada.
- (MV-204) Las categorías no tienen una «Otra» del sistema; ninguna se borra (solo se desactiva). Los nombres de la
  lista de antes pasaron en plural («Eléctricas», «Manuales», «Medición y prueba», como en el lienzo).

## Atajos tomados

- Estados como texto; sin acciones registradas ni bloqueo optimista en pantallas.
- El almacén vive dentro del módulo de Compras.
- «Marcar pagada» mueve lo pagado sin Tesorería.
- Los proveedores de las órdenes directas de la demo van solo con su nombre (sin ficha).
- El gasto directo de la empresa sigue entrando por el gasto de demostración.
- (MV-108) Las vistas del Almacén consultan tablas con `DB::table` desde el servicio, y la verificación de cierre del
  almacén de obra vive en el provider de Almacén con una consulta directa; el tipo de movimiento es texto.
- (MV-108) La ficha del proyecto enlaza a una página de Almacén (cruce de módulos por la pantalla).
- (MV-109) El enlace del proveedor no se envía: se copia (punto de extensión: correo o WhatsApp). La página pública es una
  ruta en `routes/web.php` con límite por dirección; el PDF se guarda en el disco local sin revisar virus.
- (MV-109) La calificación se calcula al mirar (sin guardar) y con consultas por proveedor; la columna «Entrega» de
  Órdenes calcula por fila.
- (MV-109) `partidas_control.inicio_previsto` se agregó desde la migración de Compras.
- (MV-109) Los proveedores para pedir ofertas son los que tienen rol de proveedor o ya tienen órdenes u ofertas.
- (MV-204) El SVG de la categoría se guarda como texto sin sanear (como en Líneas de solución) y se valida con el mismo
  método del servicio de líneas; la pantalla de Listas vive en el módulo de Compras pero cuelga del grupo «Listas» del
  núcleo.

## Dónde está en el código

`app/Modules/Erp/Compras/` (provider, migración con los tipos y el Almacén Central, modelos,
`Services/ComprasService.php`, `Filament/Resources/Requerimientos`, `Filament/Resources/Ordenes`,
`resources/views/cuadro.blade.php`); la comisión en `ContratosService::registrarGarantia()`;
datos en `DemoSeeder::compraDemo()` y `plazaDeArmas()`. El Almacén en `app/Modules/Erp/Almacen/` (servicio, cuatro
páginas, migración) y su demo en `AlmacenCasosSeeder`. Abastecer (MV-109): `Compras/Services/{PreciosService,ProveedoresService,SolicitudesOfertaService,AbastecerService}.php`,
páginas `PlanCompras` y `AcuerdosPrecio`, pestaña `CalificacionDeFicha`, vistas `cuadro`, `juntar`, `oferta`, `plan`, `acuerdos`,
la ruta pública `oferta/{token}` en `routes/web.php`; demo en `AbastecerCasosSeeder`.

## Cambios desde la versión anterior

- **v4** (vigésima tercera tanda):
  - **Categorías de herramienta (MV-204):** la lista fija de tipos sale del código; nueva lista en Directorio y
    catálogos › Listas con ícono SVG; `herramientas.tipo` pasa a `categoria_id` (ver Pantallas y Datos).

- **v3** (décima tanda, MV-108): el Almacén deja de ser una página de Compras y pasa a su módulo
  `app/Modules/Erp/Almacen` con kardex, series, conteos, kits, almacenes de obra, transferencias, devoluciones y venta
  (ver Pantallas y Reglas). Tablas nuevas: `kit_componentes`, `serie_eventos`, `conteos`, `conteo_lineas`,
  `consumos_obra`, `devoluciones_obra`, `devoluciones_proveedor`, `ventas_material`; columnas nuevas en `stock`
  (mínimo, máximo, dañado), `movimientos_almacen` (saldo, costo promedio, partida, referencia, motivo, series),
  `productos.es_kit` y `series` (almacén, instalada por). Demo en `AlmacenCasosSeeder`: dos almacenes de obra, series
  con historia (una con ticket), devolución de obra, conteo cerrado y otro en curso, kit armado, transferencia,
  devolución al proveedor con NC pendiente y una venta.
  - **Abastecer (MV-109):** solicitudes de oferta con enlace, último precio y alerta, calificación de proveedores (pestaña
    «Como proveedor»), cuadro con tarjetas y recomendación, entregas atrasadas con llamadas y nuevas fechas, juntar obras,
    reposición automática, plan de compras y acuerdos de precio. Tablas nuevas `solicitudes_oferta`, `orden_seguimientos`,
    `proveedor_comentarios`, `acuerdos_precio`; columnas nuevas `requerimientos.origen` (y `proyecto_id` opcional),
    `requerimiento_lineas.centro_costo_id` y `cuadro_id`, `cuadro_cotizaciones.condiciones`, `pdf_ruta`, `respondida_at`,
    `ordenes.entrega_original`, `orden_lineas.acuerdo_precio_id`, `partidas_control.inicio_previsto`. Demo en
    `AbastecerCasosSeeder`.


- **v2** (ronda 1, MV-027 y MV-028):
  - **Ofertas de proveedor:** cada una lleva su código `OFP-001`, `OFP-002`… (correlativo global; las que ya existían
    se numeraron por orden de creación). En el requerimiento: botón «Agregar oferta de proveedor», el cuadro dice
    «N ofertas de proveedor» y cada columna lleva el código encima del proveedor; al adjudicar se elige «OFP-00N ·
    proveedor». Columna nueva `cuadro_cotizaciones.codigo` (texto 20, única).
  - **Herramientas** `/herramientas` (caja en Abastecer, junto a Almacén): código `HER-001`, herramienta (tipo, marca y
    modelo, serie), dónde está (proyecto o «En almacén», «En mantenimiento»), quién la tiene (colaborador), debe volver
    (rojo y «atrasada N d» si pasó), estado. Primero las que están en obra, por fecha de vuelta. Subtítulo: total, en
    obra y atrasadas. Operaciones: **Nueva herramienta** (nombre, tipo: eléctrica, trabajo en altura, vehículo,
    medición, manual; marca y modelo; serie o placa) entra al almacén; **Enviar a obra** (proyecto en ejecución o
    preparación, quién la lleva, sale el, debe volver el; no antes de la salida; solo si está en el almacén);
    **Volvió** (fecha, «pasa a mantenimiento», nota). Cada paso queda en `herramienta_movimientos` (salida, devolución,
    mantenimiento). Tablas nuevas `herramientas` y `herramienta_movimientos`.
  - **Demo:** 10 herramientas: 6 en obra (la camioneta y la certificadora, atrasadas 3 y 2 días), 3 en el almacén y la
    fusionadora en mantenimiento.
  - **Pendiente de Sebastián:** si el uso de una herramienta se carga como costo al proyecto (no se construyó).
  - **Atajos:** el estado de la herramienta es texto; los códigos OFP y HER salen de contar filas (sin bloqueo); la
    tabla y el modelo siguen llamándose `cuadro_cotizaciones` y `CotizacionProveedor`; quién la tiene se lee de la
    tabla de colaboradores del módulo Personal con un join.
