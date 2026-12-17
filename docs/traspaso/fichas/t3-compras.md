# Ficha · Compras y almacén: de la necesidad al costo (flujo 2)

- **Estado:** en curso (v11, vigésima cuarta tanda; la v1 quedó aprobada)
- **Versión:** v12 (observaciones-25, punto 8: Almacén › Productos, ficha única y alta corta, MV-228 a MV-230)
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

- **MV-228** (cruza módulos) · Una sola lista de productos: Almacén › Productos. Directorio ya no tiene catálogo.
- **MV-229** (cruza módulos) · Una sola ficha por producto: qué es, su precio, su stock y su kardex; se edita ahí.
- **MV-230** (cruza módulos) · «+ Nuevo producto» corto desde Almacén, Recibir, requerimiento, orden y cotización,
  con «¿es este?».
- **MV-217** (cruza módulos) · Plan de compras sigue, sin caja: se abre desde Requerimientos y desde la ficha del proyecto.
- **MV-218** (ficha) · una sola aprobación aunque el requerimiento sea de varios proyectos.

- **MV-216** (ficha) · el ahorro de los acuerdos, frente al promedio de compra sin acuerdo de los últimos 12 meses.

- **MV-215** (ficha) · Almacén › Movimientos, la bitácora del almacén con filtros, franja y Exportar.

- **MV-214** (ficha) · Almacén › Stock en lista con el armazón de las portadas; reemplaza la forma de MV-108, no sus
  operaciones.

- **MV-213** (ficha) · El sistema sugiere qué pedir, en la portada de Requerimientos; una persona arma y envía.

- **MV-212** (cruza módulos) · El requerimiento puede pedir para varios proyectos: el proyecto va en cada línea.

- **MV-211** (ficha) · En Herramientas, cada fila centra sus tarjetas en vertical (las bajas frente a la de foto) y en horizontal (la fila que no se llena); no se estiran.

- **MV-210** (cruza módulos) · Acuerdos de precio con su ícono propio: la etiqueta de precio con un check (`tq-etiqueta-check`).

- **MV-209** (ficha) · Acuerdos de precio como portada: filtros a la izquierda, franja de resumen y una tarjeta por acuerdo con su vigencia, Renovar y Terminar. Reemplaza la tabla de MV-109; lo que hace un acuerdo no cambia.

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
- **MV-203** (cruza módulos: Almacén y Compras) · Herramientas va dentro de Almacén, como pestaña junto a Stock, con
  portada de tarjetas y filtros a la izquierda; sale la caja suelta del inicio; «dónde está» con los almacenes reales y
  el taller del proveedor; foto opcional que agranda la tarjeta. Reemplaza la ubicación de MV-028 (caja propia en Abastecer).
- **MV-205** (ficha) · Órdenes de compra con versiones: modificar una aprobada crea la versión siguiente en borrador
  (mismo número); la anterior sigue vigente hasta aprobar la nueva; cada versión con su aprobación y firmas (aunque solo
  cambie la fecha); ninguna línea baja de lo recibido; la aprobada se envía al proveedor con un botón.
- **MV-206** (ficha) · Requerimientos y Órdenes como dos portadas con filtros a la izquierda (el primero Proyecto, con
  «Gasto directo»); cada requerimiento junta sus órdenes (verlas juntas, no fusionarlas) con el resumen por producto;
  ficha del requerimiento con cifras, productos, sus órdenes, partidas, cuadros e historia.

## Pantallas y navegación

- **Almacén › Productos** `/almacen` (v12, MV-228; reemplaza «Stock» de MV-214). Pestañas Productos · Herramientas ·
  Movimientos. Filtros: **Almacén** (Todos, con el valor total, y cada almacén), **Existencias** (Todos · Con stock
  · Sin stock · Servicios), **Avisos** (los de stock y además Sin precio, Precio de más de 90 días, Sin código del
  Estado, Descontinuados), **Línea de solución**, **Familia** (lista por línea, con subfamilias), **Tipo**. Al
  elegir un almacén, Existencias pasa a «Con stock» (se puede cambiar); con «Todos» vuelve a «Todos». Fila: foto o
  siglas, nombre, código y su lugar en el árbol, etiquetas (Servicio, Descontinuado…), stock, barra libre/reservado,
  **precio** de venta y desde cuándo rige, y lo que vale en almacén con su costo promedio. Los servicios, sin stock
  ni barra. Arriba: Más acciones · Despachar a obra · Recibir · **+ Nuevo producto**; sobre la lista, **Carga masiva
  de precios** y **Familias**. - **Ficha del producto** `/almacen/item/{id}` (v12, MV-229): foto, código, nombre,
  línea › familia y etiquetas; botones Descontinuar, Receta del kit, Stock mínimo y máximo, Nuevo precio y
  **Editar**; «Qué es» (unidad, marca y modelo, nombre corto, código del Estado, ficha técnica y PDF del
  fabricante); «Precio de referencia» con su historia; stock por almacén, kardex y series. Un servicio no muestra
  stock, kardex ni receta. - **«+ Nuevo producto»** (MV-230): ventana con nombre, «¿es este?» si hay parecidos,
  familia, unidad y «Es un servicio». Desde Almacén, al crear abre su ficha; desde un selector (botón «+» del campo
  Producto), queda elegido en la misma línea. - **Recibir en el almacén** (MV-230): cada línea de la orden que se
  escribió a mano pregunta «Qué producto es»; con su producto entra al stock y la línea queda ligada; sin él, solo
  se registra la recepción. - **Modificar una orden** (MV-230): la línea nueva elige su producto del catálogo o lo
  crea ahí. - `/catalogo` y `/catalogo/{id}` llevan a la lista y a la ficha; el buscador de arriba (Ctrl K) también.
- **Abastecer** (MV-217, v11) queda en cuatro cajas: Requerimientos, Órdenes, Almacén y Acuerdos de precio. `/plan-compras`
  sigue igual y, al abrirla, se marca Requerimientos.

- **Acuerdos de precio** (MV-216, v10): la cifra grande de la franja es lo ahorrado este año (verde) y «Comprado con
  acuerdos» va entre las chicas; las cuatro abren «De dónde sale». Cada tarjeta lleva, bajo el precio, «5.4 % menos que
  el promedio de compra (S/ 30.14)» en verde, o en gris «Igual al…» / «N % más que el…: no está ahorrando». Orden nuevo:
  «Más ahorro».

- **Almacén › Movimientos** (MV-215, v9, lienzo `abastecer-herramientas-ordenes/AlmacenMovimientos.dc.html`),
  `/almacen/movimientos`, tercera pestaña de Almacén con los mismos botones que Stock. Filtros: Periodo (Hoy, Semana, Mes;
  abre en Mes), Tipo de movimiento con su cantidad, Almacén (casillas), Proyecto y Quién. Franja del periodo: Entró, Salió
  a obras, Volvió de obras, Ajustes por conteo; cada una abre «De dónde sale». Buscador por ítem, serie, orden,
  requerimiento, guía o proveedor; Exportar baja lo filtrado en un archivo que abre Excel. Bitácora por día («Hoy ·
  miércoles 16 de diciembre»), 30 por página: hora, signo y tipo, ítem (abre su ficha) con su ruta y series, cantidad,
  documento (abre la orden, el requerimiento, el conteo, el ticket o el proyecto) y quién, valor.

- **Almacén › Stock** (MV-214, v8, lienzo `abastecer-herramientas-ordenes/AlmacenStock.dc.html`), `/almacen`. Pestañas
  Stock y Herramientas; a la derecha **Más acciones ▾** (Devolución de obra, Transferir, Consumir en obra si es almacén de
  obra, Contar inventario, Armar kit, Devolver al proveedor, Vender material, Buscar una serie), **Despachar a obra** (abre
  Requerimientos) y **Recibir** (principal, abre Órdenes). Filtros: Almacén (uno a la vez, con su valor y cuántos ítems;
  «+ Almacén de obra» debajo), Avisos (Todos, Bajo el mínimo, Contar este mes, Con dañados), Línea de solución, Tipo (Con
  serie, Kits). Franja: Valor del stock en grande; Reservado para obras, Bajo el mínimo (ámbar, «N con reposición en
  camino»), Devoluciones de obra del mes (verde) y Último conteo con su diferencia; cada una abre «De dónde sale».
  Buscador por código, ítem o serie; orden Más valor primero, Menos disponible o Nombre. Lista de 20 por página: siglas,
  nombre, código · línea y etiquetas, stock con unidad, barra «N libres · N reservados», costo promedio y valor. La fila
  abre la ficha del ítem con su kardex.

- **«El sistema sugiere pedir · esta semana y la próxima»** (MV-213, v7, lienzo
  `abastecer-herramientas-ordenes/RequerimientosSugeridos.dc.html`). Franja en Requerimientos, arriba de las carpetas,
  solo con un proyecto vivo elegido y si hay algo que sugerir. Fila: casilla (marcada), material y cantidad, partida y
  nota, y el motivo: ámbar «Ya va tarde: la partida empezó el 14/12» (o «empieza el … y el proveedor tarda N días» si
  la fecha límite ya pasó), acento «Pedir antes del 19/12: la partida empieza el 26/12 y el proveedor tarda 7 días» o
  «Pedir la próxima semana, antes del 24/12», gris «Hay 8 en el Almacén Central: se despacha, no se compra» con
  **Despachar**. Pie: «N de M por comprar elegidos», **Ahora no** y **Crear requerimiento con estos (N)**. «Ver el plan
  de compras completo ›» abre el plan. El filtro Proyecto muestra «N por pedir» y lista el proyecto aunque aún no tenga
  requerimientos. Mien: «N materiales por pedir esta semana · N ya van tarde», que abre la franja.

- **Requerimiento de varios proyectos** (MV-212, v6). «Nuevo requerimiento» (panel deslizante): Proyecto por defecto
  (o «Ninguno: gasto directo»; si la portada tiene un proyecto elegido, ese), Se necesita el, Para qué, y las líneas:
  Proyecto (toma el de arriba, se puede cambiar), Imputación (partidas del proyecto de la línea; sin proyecto, centro
  de costo), Del catálogo, Descripción, Tipo de compra, Cantidad, Und, Precio estimado; «Guardar en borrador». Cambiar
  el proyecto por defecto mueve las líneas que lo tenían; cambiar el de una línea le borra la imputación. La ficha dice
  un proyecto, «2 proyectos: A · B» (y «gasto directo» si también lleva) o «Sin proyecto»; cada producto muestra su
  proyecto sobre la partida y «Cómo queda cada partida» va agrupado por proyecto. En la portada, con un proyecto
  elegido, sale solo lo de ese proyecto (productos, órdenes, % y pendientes) y «también para PRY-…»; con «Todos», entero
  y una sola vez. El filtro Proyecto lo cuenta en cada proyecto que toca y una vez en «Todos».

- **Herramientas, la cuadrícula** (v5, MV-211): columnas de 230 px o más (hasta seis según el ancho), filas centradas en los dos sentidos; una sola herramienta tras un filtro queda al medio con su ancho de columna.

- **Acuerdos de precio** (v5, MV-209, `/acuerdos-precio`, lienzo `acuerdos-precio/AcuerdosPrecio.dc.html`; reemplaza la
  tabla descrita abajo): a la izquierda, Estado (Todos, Vigente, Vence pronto, Por empezar —solo si hay—, Vencido,
  Terminado), Proveedor, Línea de solución y Avisos (Vencen en 30 días, Sin usar), con su cantidad. Franja: lo comprado
  este año con precio de acuerdo (en N órdenes), Vigentes (con N proveedores) y Vencen en 30 días (ámbar, «conviene
  renovarlo»); cada cifra con su «De dónde sale». Buscador (ítem, código o proveedor) y orden (Vencen primero, Más
  usados). Tarjetas, nueve por página: ítem y proveedor; estado (verde, ámbar, azul por empezar, coral, gris y atenuada);
  precio con «por unidad/metro…»; barra de «Desde …» a «hasta …» con «Quedan 196 días», «Vence en 12 días», «Venció hace
  16 días: las órdenes nuevas usan el último precio» o «Terminado por … el … · motivo»; «Usado en N órdenes · S/ …» o
  «Todavía sin usar». **Renovar** abre el mismo formulario de «Nuevo acuerdo» con proveedor, ítem, precio y nota de
  antes, desde el día siguiente al fin (hoy, si ya venció) y por el mismo tiempo; si ya hay uno que lo sigue, dice «ya
  renovado desde el …» y no ofrece Renovar. **Terminar** pide confirmar y un motivo opcional.

- **Inicio:** cajas «Requerimientos», «Órdenes» y «Almacén» en el área ERP.
- **Requerimientos** `/requerimientos` (MV-206, lienzo `abastecer-herramientas-ordenes/Requerimientos.dc.html`):
  «Qué pidió cada obra, con qué órdenes se está comprando y cuánto falta». Filtros en una columna a la izquierda:
  **Proyecto** (uno a la vez: «Todos los proyectos», cada proyecto con código, nombre y cantidad —los que quedan en cero
  no salen— y «Gasto directo», sin proyecto: empresa y Almacén Central), Estado del requerimiento (casillas con punto
  de color y cantidad; por defecto borrador, por aprobar y aprobado), Avance («Con productos sin ordenar», «Completo»),
  Proveedor (lista) y Avisos («Entrega vencida», «Orden con versión por aprobar»); «Limpiar filtros». Al centro el
  buscador (requerimiento, producto u orden), el título del proyecto elegido con «N requerimientos · N productos sin
  ordenar del todo» y una **carpeta** por requerimiento (9 por página): código · para qué (abre la ficha), estado,
  proyecto · pidió · se necesita el; a la derecha «Ordenado N %» y «Recibido N %»; la franja «Sus órdenes» con un chip
  por orden (número, versión, proveedor, estado o «versión 2 por aprobar» en ámbar; abre la orden) y la tabla por
  producto **sumando todas sus órdenes**: pedido (con unidad), ordenado, recibido, falta y barra (ordenado claro,
  recibido en el acento), con avisos debajo del producto: «Sin orden todavía», «Faltan ordenar 2», «Subió de 20 a 24
  en la versión 2 de OC-…» (acento), «Entrega vencida en OC-… · 6 días de atraso» (ámbar), «Del Almacén Central».
  Leyenda Ordenado/Recibido y pie de páginas. **Nuevo requerimiento** (panel ancho): proyecto, para qué, fecha, y líneas con tipo de compra, ítem del
  catálogo (llena descripción y unidad), descripción, unidad, cantidad, imputación (las partidas del proyecto) y precio
  estimado (vacío: el costo del catálogo).
- **Ficha del requerimiento** (MV-206, lienzo `RequerimientoFicha.dc.html`): cabecera con código · para qué y estado;
  Proyecto, Pidió (quién · fecha), Se necesita en obra (fecha · faltan N días, o «pasó hace N días» en ámbar), Aprobó
  (quién · fecha) y cuatro cifras: Ordenado % (barra), Recibido % (barra), Órdenes (y «N con versión por aprobar» en
  ámbar), Estimado del requerimiento (y «Ordenado: S/ …»). Botones arriba: **Despachar a obra** (si hay reservado) y
  **Ordenar lo que falta (N)**. **Productos**: producto (sus órdenes como enlaces y los mismos avisos de la portada),
  partida, pedido, stock disponible en el Central, ordenado, recibido, falta y en qué quedó (Completo, En parte, Con
  orden, Por comprar, En cuadro comparativo, Reservado en almacén). **Sus órdenes**: una tarjeta por orden (número,
  versión, estado o «Por aprobar», proveedor, qué lleva · entrega, «Mientras tanto, sigue vigente la versión 1» o
  «Entrega vencida», total y «Recibido N %»; abre la orden). A la derecha **Cómo queda cada partida** (código, % con
  barra, «Este requerimiento S/ · comprometido S/ de S/»; ámbar desde 90 %), **Cuadros comparativos** (código · N
  ofertas, qué lleva, Adjudicado/Abierto) y **Historia** (de la más nueva: creado, aprobado, nació cada orden, aprobada,
  versión N enviada a aprobar, aprobada, enviada al proveedor, recepciones con lo que llegó). Debajo, lo de antes:
  «Precios de cada línea» (plegado), juntar con otras obras, el cuadro con sus ofertas y la aprobación.
  Antes (v3): «Líneas» (ítem, tipo, cantidad, stock en el Almacén Central, imputación, estimado y en
  qué quedó: por comprar, en cuadro, con orden, reservada, despachada), «Cómo queda cada partida» (presupuestado, ya
  comprometido, este requerimiento, «quedaría al» en ámbar desde 90 % y rojo sobre 100 %), «Cuadro comparativo» (un
  proveedor por columna: precio por ítem, total, plazo, forma de pago, evaluación histórica, «elegido» y el motivo) y
  «Aprobación». Botones según el estado: Enviar a aprobación, Aprobar (pide motivo si excede), Rechazar (comentario
  obligatorio), Despachar a obra, Abrir cuadro comparativo, Agregar oferta de proveedor, Adjudicar.
- **Órdenes** `/ordenes` (MV-206, lienzo `Ordenes.dc.html`): «Qué le pedimos a cada proveedor y en qué va». Filtros a
  la izquierda: Proyecto (como en Requerimientos), Estado con su cantidad (Por aprobar, Aprobada, Recibida en parte,
  Recibida, Anulada; por defecto las tres primeras), Proveedor, Avisos («Entrega vencida», «Con versión por aprobar»,
  «Solo mías»). Buscador (número, proveedor, requerimiento o producto), «N órdenes · S/ total sin IGV» y la lista (20
  por página): orden y «versión N», proveedor y requerimiento (o «Sin requerimiento (orden directa)»), estado (y
  «Versión 2 por aprobar» en ámbar), total sin IGV, entrega pactada («Vencida · N días de atraso» en ámbar) y barra de
  recibido con su %. La fila abre la ficha de la versión. Antes (v3): orden (tipo debajo), proveedor, proyecto o «Gasto directo», monto, entrega, estado; filtros
  por estado y clase. **Ficha**: ítems (cantidad, precio, subtotal, imputación, recibido con comprometido y ejecutado
  debajo) y «Seguimiento» (entrega pactada, lugar, forma de pago, quién aprobó y si con motivo de exceso, seguimiento,
  cuadro y su motivo). Botones: Aprobar, Registrar recepción (o «Dar conformidad» en servicios), Seguimiento, Marcar
  pagada.
- **Ficha de la versión de la orden** (MV-205, lienzo `abastecer-herramientas-ordenes/OrdenFicha.dc.html`):
  `/ordenes/{id}?version=N` (sin `version`, la última). Título «OC-2026-0050 · versión 2». A la izquierda, «Versiones»
  (cada una con su estado: «Versión 2 · por aprobar», creada el … por …; «Versión 1 · vigente», aprobada el … · la que
  tiene el proveedor; «reemplazada» con sus dos fechas; clic cambia de versión) y la casilla «Comparar con la versión
  N−1»; debajo «Firmas de esta versión» (el firmante que pide su monto según MV-145: le toca, firmará al enviarse a
  aprobar, o firmó quién y cuándo) y la observación si la devolvieron. Al centro: código, versión, estado de la versión
  y de la orden, aviso «Mientras no se apruebe, sigue vigente la versión 1: las recepciones, el comprometido y lo que ve
  el proveedor salen de ella» (o «reemplazada: la vigente es la N», o «Enviada al proveedor el …»); proveedor, proyecto,
  requerimiento (enlace), entrega comprometida (antes tachada → nueva resaltada), moneda y pago, lugar y motivo del
  cambio. Si compara: «N cambios frente a la versión 1:» con chips (Fecha de entrega, N cantidades, N precios, N líneas
  nuevas en verde, N líneas quitadas, Forma de pago, Lugar de entrega). Tabla: producto, partida, cantidad y precio
  (antes tachado, ahora resaltado), total y, en la vigente, recibido; las líneas nuevas en verde con «Nueva», las
  quitadas tachadas con «Quitada». Al pie «Sube S/ 2,000.10 (+3,3 %)» (o «Baja», o «El total no cambia»), subtotal, IGV
  18 % y total (el anterior tachado). En la vigente, «Seguimiento» como antes. Botones: en la vigente **Modificar**,
  **Enviar al proveedor** y los de siempre (recepción, seguimiento, llamar, nueva fecha, pagada); en el borrador
  **Corregir** y **Enviar a aprobar**; por aprobar **Observar** y **Aprobar versión N**.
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
- **Almacén › Herramientas** (MV-203, lienzo `abastecer-herramientas-ordenes/Herramientas.dc.html`): Abastecer ›
  Almacén muestra arriba dos pestañas con su cantidad, «Stock» (la portada del almacén) y «Herramientas»; ya no hay caja
  «Herramientas» en el inicio ni en Abastecer, y la dirección antigua de Herramientas lleva a la pestaña (también desde el
  aviso de Mien «Herramientas que no volvieron»). A la derecha de las pestañas, «Nueva herramienta». Columna de filtros a
  la izquierda: Estado (Todas, Disponible, En obra, En mantenimiento, De baja, cada una con su cantidad; uno a la vez),
  Dónde está (Almacén Central primero, luego cada almacén de obra, las obras sin almacén y el Taller del proveedor;
  varios), Categoría (varias) y Avisos (calibración vencida o por vencer, atrasadas); cada cantidad cuenta con los demás
  filtros puestos; «Limpiar filtros». Arriba: buscador (nombre, código, marca o serie) y orden (Nombre A–Z, Más tiempo
  fuera, Recién movidas); debajo «N herramientas · M con foto». Tarjetas de 12 en 12, en cuadrícula de altos distintos:
  con foto, la foto arriba (con el estado encima) y la tarjeta crece; sin foto, arriba el estado, el código y el botón
  de cámara («Subir foto»), y el ícono de su categoría en un recuadro turquesa al lado del nombre; si la categoría no
  tiene ícono, solo el nombre, más grande. Luego categoría · marca, el aviso de calibración (ámbar por vencer, rojo
  vencida) y al pie dónde está; si está en obra, el avatar con iniciales, quién la tiene, y «N días fuera» (ámbar si
  está atrasada). Al presionar una tarjeta, su ficha en la ventana al centro: la foto (o el ícono) con «Subir foto» /
  «Cambiar foto» y «Quitar», sus datos (categoría, marca y modelo, serie, dónde está, proyecto, quién la tiene, salió el,
  debe volver el, calibración), «Enviar a obra» (disponible) o «Volvió» (en obra o en mantenimiento) y «Lo que le pasó»,
  lo último primero.

## Operaciones

- **Nuevo producto corto** (MV-230): nombre (≤ 500), familia, unidad, es servicio. El código lo pone el sistema: el
  prefijo más usado de su familia y un correlativo («CAB-001»). Exige el permiso de gestionar el catálogo. -
  **Editar producto** (MV-229): nombre, nombre corto, familia, unidad, marca, modelo, código del Estado, es
  servicio, pide serie, ficha técnica (texto), foto (JPG, PNG o WebP, 5 MB) y PDF del fabricante (10 MB). El código
  no cambia. - **Recibir** suma, por línea escrita a mano, el producto que es.
- **Consultar movimientos** (MV-215): periodo, tipo, almacenes, proyecto, quién y texto → movimientos por día y los
  totales de la franja. **Exportar movimientos**: lo mismo, en CSV. Ninguna escribe.

- **Crear requerimiento con lo sugerido** (v7, MV-213): abre «Nuevo requerimiento» con las líneas elegidas (proyecto,
  partida, cantidad por comprar, precio del acuerdo, del último o del presupuesto), «Materiales para PC-…» y la fecha
  en que empieza la primera partida. Queda en borrador, con origen «plan».
- **Despachar lo sugerido** (v7): abre el mismo formulario con ese material; al aprobarse se reserva en el Central y se
  despacha como siempre.
- **Ahora no** (v7): oculta la franja a esa persona, en ese proyecto, hasta la semana siguiente o hasta que cambie un
  material, su cantidad o su urgencia.

- **Terminar acuerdo** (v5, MV-209): acuerdo y motivo (opcional, hasta 200). Guarda el motivo, la fecha y quién.
- **Renovar acuerdo** (v5, MV-209): es «Nuevo acuerdo» con los valores del anterior; el anterior no se toca.

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Nuevo requerimiento | proyecto, para qué, fecha de necesidad, líneas (tipo, ítem, descripción, unidad, cantidad, imputación, precio estimado) | al menos una línea | `REQ-AAAA-NNNN` en borrador |
| Enviar a aprobación | — | todas las líneas con imputación («No se puede enviar: la línea 2 no tiene imputación.») | por aprobar |
| Aprobar requerimiento | motivo del exceso | si alguna partida se excede, el motivo es obligatorio | aprobado; las líneas de bienes con stock suficiente se reservan (comprometido = cantidad × costo promedio); las demás, por comprar |
| Rechazar | comentario (obligatorio) | por aprobar | rechazado (se puede corregir y volver a enviar) |
| Despachar a obra | línea reservada, fecha | reservada | sale del almacén; su comprometido pasa a ejecutado |
| Ordenar lo que falta (N) (MV-206; antes «Abrir cuadro comparativo») | — (confirmación que lista qué entra al cuadro y qué se suma modificando su orden) | requerimiento aprobado; quedan líneas por comprar sin orden | `CC-AAAA-NNNN` abierto con las líneas sin orden; N = productos sin orden o con una parte sin ordenar |
| Agregar oferta de proveedor | proveedor (ficha), plazo, forma de pago, evaluación, precio por línea | cuadro abierto | — |
| Adjudicar | proveedor elegido, motivo (obligatorio), lugar de entrega | — | `OC-` (si el tipo es un bien) u `OS-` en borrador con las líneas, imputaciones y precios elegidos |
| Aprobar orden | motivo del exceso | si alguna partida se excede, el motivo es obligatorio («excede PC-02.01 en S/ 48.00») | aprobada; cada línea comprometida en su partida (o centro de costo) |
| Modificar (MV-205) | motivo del cambio (obligatorio), entrega comprometida, forma de pago, lugar, líneas (producto, unidad, cantidad, precio sin IGV; las nuevas con su partida o centro de costo) | orden aprobada o recibida en parte; sin otra versión en curso; ninguna línea por debajo de lo recibido ni quitar una con recepciones («"Punto de acceso…" no puede bajar a 10: ya se recibieron 12.»); algo tiene que cambiar | versión N+1 en borrador, mismo número; la vigente no cambia |
| Corregir versión | los mismos | en borrador | reemplaza sus líneas |
| Enviar a aprobar | — | en borrador | por aprobar (sale en Mien a quien aprueba compras) |
| Observar | qué corregir (obligatorio) | por aprobar | vuelve a borrador con la observación |
| Aprobar versión N | motivo del exceso (si lo que sube excede alguna partida) | por aprobar; el firmante de MV-145 según el monto de la versión; otra vez «no baja de lo recibido»; ninguna línea por debajo de su ejecutado | la versión queda vigente y la anterior reemplazada; las líneas de la orden toman lo de la versión; el comprometido de cada línea se mueve por la diferencia (las nuevas se comprometen, las quitadas se liberan); la orden toma su fecha, pago y lugar, y su estado según lo recibido |
| Enviar al proveedor | — | versión vigente | abre el correo del proveedor (contacto principal o correo de su ficha) con asunto «Orden de compra OC-… · versión N», total con IGV, fecha y enlace a la versión; queda «Enviada al proveedor el …» en la ficha y en la historia |
| Registrar recepción / Dar conformidad | fecha, guía, dónde (obra o Almacén Central), cantidad por línea, observación | no más de lo pedido | recibida parcial o recibida; lo recibido pasa a ejecutado (en almacén, sin imputación, entra al stock a costo promedio) |
| Seguimiento | texto | — | — |
| Marcar pagada | — | — | lo ejecutado pasa a pagado (provisional hasta Tesorería, tramo 5) |
| (Contratos) Registrar garantía con comisión | — | árbol aprobado | OS «Garantía financiera» aprobada, conforme y pagada en la partida de gastos generales |
| Nueva herramienta (MV-203) | nombre, categoría (activas), marca y modelo, serie o placa, queda en (almacén: Central u obra), calibración o inspección vence el (opcional), foto (opcional) | categoría existente | `HER-NNN` disponible en ese almacén |
| Enviar a obra | proyecto (en ejecución o preparación), quién la lleva, sale el, debe volver el (hoy + 14), nota | disponible; vuelta no antes de la salida | en obra; deja el almacén; queda en el almacén de obra del proyecto si lo tiene |
| Volvió | volvió el, «pasa a mantenimiento (taller del proveedor)», a qué almacén (si no va a mantenimiento), nota | en obra o en mantenimiento | disponible en ese almacén, o en mantenimiento en el taller |
| Subir / cambiar foto | imagen JPG, PNG o WebP hasta 5 MB (se reduce a 900 px de ancho) | — | reemplaza la foto anterior |
| Quitar foto | — | confirmación | la tarjeta vuelve al ícono de su categoría |

## Estados

Requerimiento: borrador → por aprobar → aprobado → atendido (todas sus líneas despachadas u ordenadas); por aprobar →
rechazado → por aprobar. Cuadro: abierto → adjudicado. Orden: borrador → aprobada → recibida parcial → recibida
(«anulada» existe en la lista, sin botón). Línea del requerimiento: pendiente, en cuadro, ordenada, reservada,
despachada.
Versión de la orden (MV-205): borrador → por aprobar → vigente → reemplazada; por aprobar → (observar) → borrador.
Herramienta (MV-203): disponible (en un almacén) → en obra → disponible o en mantenimiento (taller del proveedor) →
disponible; de baja (sin operación todavía, solo en la demo).

## Datos

- **Producto** suma ficha técnica (texto), PDF y foto (MV-229). El catálogo (productos, familias, precios) sigue
  siendo del módulo Catálogo del CRM; Almacén solo lo muestra y le suma el stock.
- **Sugerencia oculta** (MV-213): persona, proyecto, semana y la huella de lo que se sugería; una por persona y proyecto.

- **Línea del requerimiento** (MV-212): suma `proyecto` (opcional). El proyecto de la cabecera queda solo cuando todas
  las líneas son del mismo; si toca varios, vacío. Lo que ya existía pasó su proyecto a sus líneas.

- (v5, MV-209) `acuerdos_precio`: `motivo_fin` (hasta 200), `terminado_el` (fecha) y `terminado_por` (usuario).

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

Herramientas en Almacén (MV-203): `herramientas` suma `almacen_id` (dónde descansa si está disponible; al migrar, las
que estaban en el almacén quedan en el Central), `foto_ruta` (archivo privado, se sirve solo con sesión y permiso de ver
compras), `calibracion_vence` y `baja_el`. La demo suma Ponchadora RJ45 (Manuales, sin ícono), OTDR, Probador de cámaras
IP, Rotomartillo SDS Plus y Juego de destornilladores aislados (en obras con almacén) y el Generador eléctrico 3 kW de
baja; cinco con foto (dibujos), dos atrasadas (la camioneta 4 días y la certificadora 2), calibración vencida hace 4
días (fusionadora), por vencer en 10 y 20 días (multímetro, arnés) y lejanas sin aviso (telurómetro, OTDR).

Versiones de la orden (MV-205): `ordenes.version` (número de la vigente, 1 por defecto); `orden_versiones` (orden,
número único por orden, estado, motivo, entrega, lugar, forma de pago, observación, motivo del exceso, enviada a aprobar
el, aprobada por y el, reemplazada el, enviada al proveedor el, auditoría); `orden_version_lineas` (versión, línea viva
de la orden —vacía si la línea es nueva—, línea del requerimiento, producto, descripción, unidad, cantidad, precio,
subtotal, partida o centro de costo). La versión 1 de una orden de antes se crea sola (copia de la orden) la primera
vez que se mira o se modifica. Permisos nuevos `erp.compras.modificar-orden` y `erp.compras.enviar-orden`. Demo
(`OrdenesVersionesCasosSeeder`): REQ «Equipamiento de red del segundo y tercer piso» de PRY-2026-0001 con tres órdenes:
puntos de acceso con versión 2 aprobada y enviada (20 → 24, 12 recibidos), switches con versión 1 vigente (2 de 4
switches y todo el cable recibidos) y versión 2 por aprobar (entrega 12/12 → 19/12, UPS de 3,180.00 a 3,050.00, sale el
conector RJ45, entra un gabinete: sube S/ 2,000.10), enlaces con entrega vencida el 09/12; el firewall y un gabinete sin
orden y los pernos del Almacén Central.

## Reglas y números

- **«Todos» los almacenes** (MV-228): se suman stock, reservado, dañado y valor; el costo promedio es valor ÷ stock;
  un aviso vale si lo tiene en algún almacén. El total es la suma de los almacenes del filtro (en la demo, S/
  60,053.17). - **Parecidos** (MV-230): productos activos con similitud de nombre de 0.25 o más, o con las palabras
  parecidas en 0.4 o más, o el mismo código; sin acentos ni mayúsculas, hasta cuatro. - **Qué se lista:** los
  activos y los descontinuados que aún tienen stock; los demás descontinuados, solo con su aviso.
- MV-216: precio promedio del ítem = Σ (cantidad × precio) ÷ Σ cantidad de sus líneas sin acuerdo, en órdenes aprobadas
  o recibidas de los últimos 12 meses. Si no hay, promedio simple de sus ofertas de esos 12 meses. Si tampoco, no hay
  ahorro y la tarjeta no lo menciona.
- MV-216: ahorro de una línea comprada con acuerdo = (promedio − precio pagado) × cantidad, a dos decimales; el del año
  suma las del año en curso. Si el acuerdo salió más caro que el promedio, resta.
- MV-216: % de la tarjeta = (promedio − precio pactado) ÷ promedio, a un decimal, se haya usado o no.

- MV-215: valor = cantidad × costo unitario con que se registró en el kardex. Una transferencia son dos líneas en el
  kardex y una sola en la bitácora. Las reservas no son movimientos y no salen.
- MV-215: Salió a obras = despachos desde el central + consumos en almacenes de obra (lo que pasó al costo del proyecto);
  mandar material al almacén de una obra no cuenta. Entró = recepciones contra orden, sin el inventario inicial. Ajustes =
  sobrantes − faltantes.

- MV-214: libre = stock − reservado − dañado. «Con reposición en camino» cuenta los ítems bajo el mínimo que ya tienen un
  requerimiento de reposición sin atender (también en borrador).

- MV-213: fecha límite = inicio de la partida − plazo habitual del proveedor. Se sugiere lo que falta pedir con fecha
  límite hasta el domingo de la próxima semana. «Tarde» si la fecha límite ya pasó (antes el plan miraba la semana; hoy
  los dos usan el día). Si el Central cubre todo lo que falta, se despacha; si cubre una parte, se sugiere comprar el
  resto y la nota dice cuánto hay.

- MV-212: la partida de una línea tiene que ser del proyecto de esa línea. Al aprobar, se reserva en el Central solo
  lo que es de un proyecto; el despacho, las series y la devolución de obra usan el proyecto de la línea. «Juntar obras»
  compara el proyecto de cada línea, no el de la cabecera.

- **Estado de un acuerdo** (v5, MV-209): terminado si alguien lo terminó; vencido si pasó su fecha de fin; por empezar si
  todavía no llega su inicio; vence pronto si le quedan 30 días o menos; si no, vigente. El aviso de Mien usa los mismos
  30 días.
- **Usado y comprado con un acuerdo** (v5): órdenes distintas y suma de sus líneas, solo aprobadas o recibidas (antes
  contaba también borradores). La franja suma las de este año.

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
- **Herramientas (MV-203):** «dónde está»: disponible → su almacén; en obra → el almacén de obra del proyecto o «Obra
  · código» si no tiene; en mantenimiento → Taller del proveedor; de baja → «Dado de baja el …». La calibración avisa
  desde 30 días antes (ámbar) y vencida o que vence hoy en rojo; las de baja no avisan. Atrasada: en obra con «debe
  volver» antes de hoy. «Más tiempo fuera» ordena por días fuera; «Recién movidas», por el último movimiento.
- **Versiones (MV-205):** mientras haya una versión en curso, la vigente manda en todo (recepciones, comprometido,
  lo que tiene el proveedor) y no se abre otra. «N cambios» = fecha + cantidades + precios + líneas nuevas + quitadas
  + forma de pago + lugar. Total con IGV 18 %; «Sube S/ X (+p %)» frente al total con IGV de la anterior. Ejemplo:
  versión 1 S/ 59,430.70 → versión 2 S/ 61,430.80, sube S/ 2,000.10 (+3,3 %), 4 cambios. Firmante por el subtotal sin
  IGV de la versión (MV-145: hasta S/ 20,000 Compras; desde ahí el jefe del proyecto; desde el de Gerencia, Gerencia).

## Supuestos sin confirmar

- **MV-228:** con «Todos» a la vista, las operaciones de «Más acciones» van sobre el Almacén Central, y el título de
  cada ventana lo dice. - **MV-228:** quien solo ve el catálogo ve también el valor del stock y los costos promedio;
  no ve Herramientas, Movimientos ni los botones de mover stock. - **MV-228:** las cinco cifras de la portada del
  catálogo (sin precio, precio viejo…) pasan a ser avisos del filtro; las tarjetas por familia desaparecen y las
  familias se administran en el panel «Familias». - **MV-230:** el código automático; antes se escribía a mano. El
  precio se pone después, en la ficha.
- MV-217: con cuatro cajas, entrar a Abastecer abre Órdenes (la del medio); con cinco abría Almacén.
- Confirmados por Sebastián el 2026-12-16: la aprobación única de MV-212 (ahora MV-218) y que Plan de compras siga (MV-217).

- MV-216: el promedio es el de los 12 meses hasta hoy, el mismo para todas las compras del ítem (no uno por cada fecha),
  y va ponderado por cantidad; por eso el ahorro de una compra pasada puede moverse cuando hay compras nuevas.

- MV-215: la franja sigue a todos los filtros menos el de tipo (si no, tres de sus cuatro cifras quedarían en cero).
- MV-215: «Semana» va de lunes a hoy y «Mes» desde el día 1; no hay periodo anterior ni rango de fechas. También salen
  Devolución al proveedor, Venta, Armado de kit y Postventa, solo cuando los hay. Desde esta pestaña, «Más acciones»
  opera sobre el Almacén Central.

- MV-214: «Buscar una serie» (la historia de una serie) pasó a «Más acciones»; el lienzo no la mostraba.

- MV-213: el aviso de Mien llega al jefe del proyecto, al responsable de alguna partida y también a quien compra.
- MV-213: el plan de compras conserva su caja en el inicio mientras Sebastián no responda (recomendado: sigue, pero se
  abre solo desde la franja y desde el proyecto).

- MV-212, aprobación: **una sola aprobación** del requerimiento por quien tiene el permiso de aprobar. Hoy ninguna
  regla de requerimientos depende del proyecto, así que no se pidió firma por obra; si se agrega una, firmarían los de
  cada proyecto que toca. Preguntado a Sebastián, sin respuesta.

- (v5, MV-209) Al renovar, el plazo propuesto es el mismo que duró el acuerdo anterior. El motivo de terminar es opcional. «Por empezar» es un estado que no estaba en el pedido: aparece cuando se renueva antes de que venza.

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
- (MV-203) No hay pestaña «Movimientos» en Almacén (el lienzo la dibuja, pero no existe esa página): solo Stock y
  Herramientas. No hay operación «Dar de baja»; la herramienta de baja la pone el seeder.
- (MV-203) El estado «en almacén» se muestra como «Disponible» (la clave guardada no cambió).
- (MV-203) «Enviar a obra» no pide el almacén: la herramienta queda donde está el proyecto (su almacén de obra si lo tiene).
- (MV-205) La versión 1 de una orden que nace en borrador es la misma aprobación de siempre («Aprobar versión 1»); las
  versiones 2 en adelante tienen su propio botón. Se puede modificar una orden recibida en parte (no una recibida
  completa ni anulada). El exceso de una versión se mide solo con lo que sube cada partida.
- (MV-205) «Enviar al proveedor» abre el correo del usuario (`mailto:`) con el enlace a la ficha de la versión (el
  proveedor no tiene acceso; no hay PDF de la orden todavía) y anota la fecha al pulsarlo, se envíe o no.

- (MV-206) «Ordenar lo que falta» abre un cuadro solo con lo que no tiene orden; a lo que ya tiene orden y le falta una
  parte (los enlaces: 2 de 4) se le suma con «Modificar» de su orden (versión nueva), y la confirmación lo dice.
- (MV-206) Las portadas abren con «Todos los proyectos» (no con uno elegido); la de Órdenes no tiene «Nueva orden»
  (las órdenes nacen al adjudicar un cuadro o directas desde otros flujos). Los requerimientos del Almacén Central
  cuentan como «Gasto directo». El % ordenado y recibido del requerimiento se pondera por el monto estimado de cada línea.
- (MV-206) «Cómo queda cada partida» antes de aprobar muestra cómo quedaría (comprometido + este); después, cómo quedó
  (este ya está dentro de lo comprometido).

## Atajos tomados

- **MV-229:** las fotos de la demo son dibujos. La foto y el PDF van al disco local, sin el servicio de adjuntos. -
  **MV-228:** la lista se arma en memoria con todos los productos (son pocos); en el repo original va paginada desde
  la base. - **MV-230:** crear y editar un producto llaman al servicio, sin acción registrada ni bloqueo optimista;
  dos altas a la vez en la misma familia podrían pedir el mismo código (la base lo rechaza).
- MV-215: la bitácora trae todo el periodo y filtra en memoria; en serio, consulta paginada en la base. Los movimientos
  sembrados fuera de su fecha muestran «—» en la hora, porque el kardex guarda solo el día.

- MV-213: el plan se calcula para cada proyecto vivo al abrir Requerimientos y Mien, sin guardar el resultado. En el
  repo original, calcularlo una vez al día o al cambiar el presupuesto.

- MV-212: los códigos de los proyectos de un requerimiento se arman con una subconsulta de texto que usan cuatro
  pantallas (Mien, Almacén, Tableros, Buscador). En el repo original, un servicio de Compras que lo devuelva.

- (v5, MV-209) Los estados y filtros de acuerdos se calculan en memoria sobre todos los acuerdos. El seeder de casos inserta acuerdos directo en la base y marca con uno la línea de una orden que ya existía.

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
- (MV-203) La portada filtra, cuenta y ordena en memoria sobre todas las herramientas (sin consultas por filtro); la
  ruta de la foto y la redirección de la dirección antigua viven en el provider de Compras; la pestaña de Almacén llama
  al servicio de Compras desde la vista. Las fotos de la demo son dibujos SVG guardados como foto (la subida solo acepta
  JPG, PNG o WebP). Herramientas sigue en el módulo Compras aunque se vea dentro de Almacén.
- (MV-205) La ficha de la versión es una vista Blade propia (`compras::orden-ficha`) que consulta usuarios, partidas
  y requerimientos con `DB::table` desde la vista y la página; los avisos de versión del requerimiento se calculan con
  consultas por línea. El estado de la versión es texto. Lo que se aprueba se copia a `orden_lineas` (la orden viva
  sigue siendo la fuente para recepciones e imputaciones).

- (MV-206) Las portadas calculan el resumen de todos los requerimientos y órdenes en memoria en cada carga y filtran
  en PHP (`TableroAbastecerService`), con consultas por línea para los avisos de versión; la ficha del requerimiento
  consulta usuarios, cuadros y proyectos con `DB::table` desde la página. Las listas de Filament de los dos recursos
  siguen definidas pero ya no se dibujan.

## Dónde está en el código

- MV-216: `Compras/Services/PortadaAcuerdosService.php` (`promedios()`, `compradas()`).

- MV-215: `Almacen/Services/MovimientosService.php`, `Almacen/Filament/Pages/MovimientosAlmacen.php`, vista
  `almacen::movimientos`; las operaciones compartidas con Stock, en `Filament/Concerns/AccionesDeAlmacen.php` y
  `almacen::botones`. Demo: `Demo\MovimientosAlmacenSeeder` (también llena los avisos de Stock, MV-214).

`app/Modules/Erp/Compras/` (provider, migración con los tipos y el Almacén Central, modelos,
`Services/ComprasService.php`, `Filament/Resources/Requerimientos`, `Filament/Resources/Ordenes`,
`resources/views/cuadro.blade.php`); la comisión en `ContratosService::registrarGarantia()`;
datos en `DemoSeeder::compraDemo()` y `plazaDeArmas()`. El Almacén en `app/Modules/Erp/Almacen/` (servicio, cuatro
páginas, migración) y su demo en `AlmacenCasosSeeder`. Abastecer (MV-109): `Compras/Services/{PreciosService,ProveedoresService,SolicitudesOfertaService,AbastecerService}.php`,
páginas `PlanCompras` y `AcuerdosPrecio`, pestaña `CalificacionDeFicha`, vistas `cuadro`, `juntar`, `oferta`, `plan`, `acuerdos`,
la ruta pública `oferta/{token}` en `routes/web.php`; demo en `AbastecerCasosSeeder`.
Herramientas (MV-203): página `Compras/Filament/Pages/Herramientas.php` (`/almacen/herramientas`), vistas
`Compras/resources/views/herramientas/{pantalla,tarjeta,ficha,estilos}`, pestañas `Almacen/resources/views/pestanas`,
`HerramientasService::portada()`, migración `2026_12_15_400002_herramientas_en_el_almacen`, demo en `HerramientasSeeder`.
Versiones (MV-205): `Compras/Services/VersionesOrdenService.php`, modelos `OrdenVersion` y `OrdenVersionLinea`,
migración `2026_12_15_500001_versiones_de_orden`, página `Ordenes/Pages/VerOrden.php` con la vista
`resources/views/orden-ficha.blade.php` y los estilos `resources/views/abastecer/estilos.blade.php`; firmante en
`ComprasService::firmante()`; pendiente de Mien `compras.version-por-aprobar`; demo en `OrdenesVersionesCasosSeeder`.
Portadas y ficha del requerimiento (MV-206): `Compras/Services/TableroAbastecerService.php`; páginas
`Requerimientos/Pages/ListarRequerimientos.php`, `VerRequerimiento.php` y `Ordenes/Pages/ListarOrdenes.php`; vistas
`resources/views/abastecer/{requerimientos,requerimiento-ficha,ordenes,proyectos,estilos}.blade.php`.

## Cambios desde la versión anterior

- **v12** (2026-12-16): Almacén › Productos, ficha única y alta corta con parecidos (MV-228 a MV-230).
- **v5** (MV-211): tarjetas de Herramientas centradas en su fila.

- **v5** (MV-210): ícono propio de Acuerdos de precio.

- **v5** (vigésima cuarta tanda): Acuerdos de precio como portada con tarjetas (MV-209).

- **v4** (vigésima tercera tanda):
  - **Categorías de herramienta (MV-204):** la lista fija de tipos sale del código; nueva lista en Directorio y
    catálogos › Listas con ícono SVG; `herramientas.tipo` pasa a `categoria_id` (ver Pantallas y Datos).
  - **Herramientas dentro de Almacén (MV-203):** la caja «Herramientas» sale del inicio y de Abastecer; queda como
    pestaña de Almacén junto a Stock, con portada de tarjetas, filtros a la izquierda, foto opcional y avisos de
    calibración y atraso; «dónde está» usa los almacenes reales y el taller del proveedor (ver Pantallas, Operaciones y Datos).
  - **Órdenes con versiones (MV-205):** la ficha de la orden pasa a ser la ficha de una versión (versiones, comparar,
    firmas); botones Modificar, Corregir, Enviar a aprobar, Observar, Aprobar versión N y Enviar al proveedor; tablas
    `orden_versiones` y `orden_version_lineas`, columna `ordenes.version`; dos permisos nuevos (ver Pantallas,
    Operaciones, Estados y Datos).
  - **Requerimientos y Órdenes (MV-206):** las dos listas pasan a portadas con filtros a la izquierda (Proyecto
    primero, con «Gasto directo»); cada requerimiento es una carpeta con sus órdenes y el resumen por producto; la
    ficha del requerimiento se rehace (cabecera con cuatro cifras, Productos, Sus órdenes, partidas, cuadros, historia);
    «Abrir cuadro comparativo» pasa a «Ordenar lo que falta (N)» (ver Pantallas y Operaciones).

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
