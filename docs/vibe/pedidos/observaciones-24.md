# Observaciones 24 (vigésima cuarta tanda)

Pedido de Sebastián, desde el 2026-12-16, en una conversación de diseño en claude.ai. Cada punto se registra como
decisión en docs/traspaso/decisiones.md y actualiza su ficha. Lo marcado **por confirmar** se pregunta antes de
construir (una pregunta, con la recomendada).

## 1. Campañas con la forma de las demás portadas: todo el control a la izquierda y tarjetas más limpias

Sebastián: «la parte de campañas en el módulo conseguir negocio no me gusta como se ve hoy, no necesariamente solo por
las tarjetas, un poco sí, pero en general no me gusta». Vista la propuesta: «ya, ese me gusta». Lienzo:
`lienzos/campanias-portada/Campanias.dc.html` (datos inventados). Ficha: `t1-campanias`. Reemplaza la cabecera
común de MV-202 y la fila de cinco cifras; el contenido (veredicto, embudo, plata, avisos de MV-201) se mantiene, cambia
la forma.

1. **Columna izquierda, como en Proyectos, Herramientas, Requerimientos y Órdenes:**
   - **La vista** como menú vertical: Campañas, Canales y Volver a vender, cada una con su ícono y su cantidad
     (reemplaza el cambio de vista segmentado de arriba). La elegida, en el morado del área CRM.
   - **Periodo** (Este mes · Trimestre · Año, por defecto Trimestre; vale para las tres vistas, como hoy).
   - **Filtros:** Estado (Todas, En curso, Planificada, Terminada, con su cantidad), Resultado (Valió la pena — 1× o
     más —, Todavía no vuelve, Con contactos sin atender) y Tipo (los tipos de campaña).
2. **Una sola franja de resumen arriba** en lugar de las cinco cifras: el retorno del periodo en grande en su recuadro
   verde (coral si es menos de 1×) con la frase «Este trimestre · Por cada S/ 1 invertido en campañas volvieron S/ 4.20
   de ganancia», y al lado cuatro cifras chicas: Invertido (de S/ … presupuestado), Contactos (S/ … cada uno),
   Oportunidades (N % de los contactos) y Ganado (en N proyectos). Cada cifra conserva su «De dónde sale».
3. **Buscador y orden** (Más recientes, Mejor retorno, Más contactos) sobre las tarjetas.
4. **Tarjetas de tres en fila** (antes dos; sin el paginado de cuatro si caben, o con el pie común si son muchas), de
   arriba abajo: nombre y estado en pastilla; «tipo · fechas»; el **veredicto** en su recuadro (verde desde 1×, coral si
   menos, gris «sin gasto» o «—» si todavía no empieza, con su frase); el embudo como **una barra** con «N contactos →
   N oportunidades → N ganada(s)»; «Invertido … · Ganado …» en una línea (invertido en coral si se pasó del
   presupuesto); el aviso al pie con un punto, solo si hay (ámbar: contactos sin atender; coral: se pasó del
   presupuesto; gris: clientes en el seguimiento). Los enlaces de hoy (clic en cifras del embudo abre su lista, clic en
   la tarjeta abre la ficha) se mantienen.
5. **Canales y Volver a vender** toman la misma forma (la columna izquierda común, una franja de resumen arriba y su
   contenido de hoy debajo con este estilo). Solo se dibujó la vista Campañas: el agente aplica el mismo estilo a las
   otras dos sin rediseñarlas.

## 2. El ícono de Recursos humanos: un hombre y una mujer, uno al lado del otro

Sebastián: «el icono de recursos humanos que sea un hombre y una mujer uno al lado del otro». De las propuestas, primero
eligió la de bustos («la primera pero con más estilo, parece dibujo de niño»), después pidió «algo más de realismo», y
eligió **«la R1»**: **línea con detalle**. Lienzo: `lienzos/icono-recursos-humanos/IconoRRHH.dc.html` (la R1 está en
«Con más realismo»); el dibujo, listo para usar: `lienzos/icono-recursos-humanos/hombre-mujer.svg`.

1. **El dibujo (R1):** él delante y ella un paso atrás, como en una foto de equipo; rostro con mentón y cuello; él con
   peinado de lado (relleno), saco con solapas y corbata; ella con melena, flequillo y el cuerpo que se corta donde
   empieza el de él. Solo línea (con el peinado y la corbata rellenos), en `currentColor`, para que tome el color de
   cada lugar y funcione en modo oscuro.
2. **Dónde va:** reemplaza la carita sonriente (`heroicon-o-face-smile`) del proceso **Recursos humanos** en el inicio
   (`Proceso::Personas`) y en todo lugar donde ese proceso muestre su ícono. Se agrega como ícono propio del sistema
   (`tq-hombre-mujer`, junto a los demás de `Nucleo/resources/svg`, con su nota en `LICENCIAS.md`: dibujo propio). Está
   dibujado en una cuadrícula de 48 × 48: se usa tal cual (`viewBox` 0 0 48 48), no hace falta redibujarlo a 24.
3. **Un ícono no significa dos cosas:** si otra pantalla usa el mismo dibujo para otra cosa, se avisa (la regla de los
   íconos únicos).

## 3. Acuerdos de precio (Abastecer) con la forma de las demás portadas, y el ahorro a la vista

Sebastián: «en los acuerdos de precios es un submódulo de abastecer, ¿qué propuesta me das?». Vista la propuesta,
«sí», incluido el cálculo nuevo del ahorro. Lienzo: `lienzos/acuerdos-precio/AcuerdosPrecio.dc.html` (datos
inventados). Ficha: `t3-compras` (hoy `/acuerdos-precio` es una tabla: ítem, proveedor, precio, «hasta», usado,
comprado, «Terminar»; MV-109). Lo que hace un acuerdo no cambia (uno vigente por proveedor e ítem; se aplica solo al
crear la orden; manda sobre el precio ofertado): cambia cómo se ve y se suma el ahorro.

1. **Columna de filtros a la izquierda:** Estado (Todos, Vigente, Vence pronto, Vencido, Terminado, con su cantidad),
   Proveedor (con su cantidad), Línea de solución y Avisos (Vencen en 30 días, Sin usar). Arriba de las tarjetas,
   buscador (ítem o proveedor) y orden (Vencen primero, por defecto; Más ahorro; Más usados).
2. **Franja de resumen arriba:** en grande y en verde, **cuánto se ahorró este año comprando con acuerdos** («Se ahorró
   este año comprando con acuerdos, frente al precio promedio de cada ítem»); al lado, Vigentes (N acuerdos, con N
   proveedores), Comprado con acuerdos (S/ …, en N órdenes) y Vencen en 30 días (en ámbar, «conviene renovarlo»).
3. **Una tarjeta por acuerdo, de tres en fila:** ítem y proveedor; estado en pastilla (Vigente verde, Vence pronto
   ámbar, Vencido coral, Terminado gris y la tarjeta atenuada); el **precio pactado en grande** con «por und/caja…»;
   el **ahorro** en una franja («8 % menos que el promedio de compra (S/ 418.50)»; en gris si no ahorra: «Igual al
   promedio de compra (S/ …): no está ahorrando»); la **vigencia** como barra de «Desde …» a «hasta …» con lo que queda
   («Quedan 74 días»; ámbar «Vence en 15 días»; coral «Venció hace 16 días: las órdenes nuevas usan el último precio»;
   el motivo si se terminó); al pie «Usado en N órdenes · S/ …» (o «Todavía sin usar») y los botones **Renovar** (si
   vence pronto o venció: abre «Nuevo acuerdo» con el mismo proveedor, ítem y precio, desde el día siguiente) y
   **Terminar** (los vigentes, como hoy).
4. **El ahorro (cálculo nuevo):** por cada línea de orden comprada con acuerdo, (precio promedio de compra del ítem −
   precio del acuerdo) × cantidad. **Por confirmar** de qué sale «el precio promedio de compra»: recomendado, el
   promedio de las órdenes del ítem **sin acuerdo** de los últimos 12 meses (si no hay, el de sus ofertas; si tampoco,
   no se muestra ahorro). El porcentaje de la tarjeta compara el precio del acuerdo con ese promedio. Cada cifra con su
   «De dónde sale».

## 4. Íconos repetidos: Acuerdos de precio y Subcontratos cambian

Sebastián: «el icono de acuerdos de precios con contratos es el mismo» (los dos usan el documento con check,
`heroicon-o-document-check`); primero «debemos cambiar el de contratos», luego «mejor cambiemos el de acuerdos de
precio». Y «para subcontratos utiliza otro, tipo una carta con los 3 dobleces en las esquinas y su pin en la izquierda
arriba» (hoy, la llave con el destornillador). Lienzos: `lienzos/iconos-acuerdos-subcontratos/IconoAcuerdos.dc.html`
e `IconoSubcontratos.dc.html`; los dibujos, listos para usar, en la misma carpeta.

1. **Contratos se queda** con el documento con check.
2. **Acuerdos de precio:** la **P1, etiqueta de precio con un check** («ya usa ese ícono»). Ícono propio
   `tq-etiqueta-check` (`etiqueta-check.svg`). No es la etiqueta sola (`heroicon-o-tag`, que ya usa Cubso). Va en la
   caja del inicio (`CajaModulo('acuerdos-precio', …)`) y donde se muestre Acuerdos de precio.
3. **Subcontratos:** la **S2** («la s2»): la hoja con las tres esquinas dobladas (arriba a la derecha y las dos de
   abajo), dos líneas de texto y una **tachuela inclinada** clavada arriba a la izquierda. Ícono propio
   `tq-hoja-tachuela` (`hoja-tachuela.svg`). Reemplaza a `heroicon-o-wrench-screwdriver` en la caja de Subcontratos y
   donde se muestre.
4. Los dos van con los demás íconos propios en `Nucleo/resources/svg`, con su nota en `LICENCIAS.md` (dibujo propio),
   y cumplen la regla de los íconos únicos.

## 5. Herramientas: las tarjetas se centran en su fila, en vertical y en horizontal

Sebastián, con una captura de Almacén › Herramientas (23.4, MV-203) donde una fila tiene dos tarjetas sin foto
(«Certificadora de cableado», «Escalera tijera 2,4 m») a los lados de una con foto («Escalera telescópica 6 m»), y las
dos sin foto quedan pegadas arriba con un hueco debajo: «para este caso haz que las tarjetas más angostas se coloquen en
medio».

1. **En cada fila de la cuadrícula, las tarjetas más bajas se centran en vertical** respecto de la más alta (la de foto),
   en vez de quedar pegadas arriba. Las que tienen la misma altura no cambian.
2. Las tarjetas **no se estiran** para igualar la altura: siguen con su tamaño natural (sin foto, compactas; con foto,
   más altas), solo cambia dónde se ubican dentro de la fila.
3. **También en horizontal** (Sebastián, al confirmar: «claro, porque manejas tipo filas y columnas, que se centren en
   forma vertical y horizontal, eso»): la fila que no se llena (la última, o cuando hay pocas herramientas tras un
   filtro) queda **centrada** en el ancho, en vez de arrimada a la izquierda. Las tarjetas mantienen su ancho de
   columna.

## 6. Un requerimiento puede pedir para varios proyectos: el proyecto va en cada línea

Sebastián preguntó si un requerimiento podría involucrar a uno o más proyectos. Hoy (`t3-compras`) un requerimiento es
de un proyecto o de ninguno, y lo que junta obras es la compra («Juntar con otras obras», MV-109). Ante las dos
opciones —seguir así, o que un requerimiento pida para varias obras con el proyecto en cada línea— eligió la segunda:
«debería manejarse así, porque así se suele hacer» · «la 2».

1. **El proyecto pasa de la cabecera a cada línea.** Al crear el requerimiento se elige un proyecto «por defecto» (o
   ninguno, para gasto directo); cada línea lo toma y se puede cambiar a otro proyecto. La **imputación** de cada línea
   ofrece las partidas **de su proyecto** (o el centro de costo si no tiene). Ejemplo de demo: el jefe de logística
   arma un solo pedido con cable para Olmos y para Ferreñafe, cada línea a la partida de su obra.
2. **La cabecera dice qué proyectos toca:** uno («PRY-2026-014 · Videovigilancia Olmos»), varios («2 proyectos: Olmos ·
   Ferreñafe») o «Sin proyecto».
3. **«Cómo queda cada partida»** muestra las partidas de todos los proyectos que toca, agrupadas por proyecto.
4. **Portada de Requerimientos (23.7):** un requerimiento de varios proyectos aparece en la carpeta **de cada proyecto**
   que toca, y ahí su resumen (pedido, ordenado, recibido, falta) cuenta **solo las líneas de ese proyecto**, con la
   marca «también para Ferreñafe». El filtro Proyecto lo cuenta en cada uno.
5. **Compras y órdenes:** sin cambio de fondo. Una orden que cubre líneas de varios proyectos queda «sin proyecto» y
   cada línea con su partida, como ya pasa al juntar obras. Juntar obras sigue igual.
6. **Aprobación — por confirmar.** Recomendado: **una sola aprobación** del requerimiento con las reglas de
   Configuración → Aprobaciones; si alguna regla depende del proyecto (por ejemplo, el jefe de cada obra), firman los
   de **cada proyecto que toca**. La línea que excede su partida sigue pidiendo motivo.
7. Los requerimientos que ya existen en la demo conservan su proyecto (pasa a sus líneas). Se suma al menos uno de
   varios proyectos a la demo.

## 7. El sistema sugiere los requerimientos, donde se piden

Sebastián: «quiero que el sistema recomiende los requerimientos». El cálculo ya existe en **Plan de compras** (MV-109:
qué falta pedir según el presupuesto vigente, en qué semana según el inicio de la partida y el plazo del proveedor, si
ya hay en almacén o ya va tarde), pero vive en una pantalla aparte. Vista la propuesta: «ya, sí me vacila». Lienzo:
`lienzos/abastecer-herramientas-ordenes/RequerimientosSugeridos.dc.html` (datos inventados).

1. **En la portada de Requerimientos (23.7), al elegir un proyecto**, arriba de sus requerimientos, una franja
   «**El sistema sugiere pedir · esta semana y la próxima**» con la explicación «Sale del presupuesto vigente, del
   inicio de cada partida y de lo que tarda cada proveedor. Tú eliges qué entra.» y el enlace «Ver el plan de compras
   completo ›».
2. **Una fila por material** que está en el presupuesto y en ningún requerimiento (el mismo cálculo del plan de
   compras, sin repetir lo ya pedido): nombre y cantidad; partida y de dónde sale; y el motivo a la derecha:
   - turquesa: «Pedir antes del 27/12: la partida empieza el 06/01 y el proveedor tarda 10 días» o «Pedir la próxima
     semana, antes del 03/01»;
   - **ámbar y fondo suave: «Ya va tarde: la partida empezó el 14/12»**;
   - **gris y sin casilla: «Hay 60 en el Almacén Central: se despacha, no se compra»**, con el botón **Despachar**.
3. **Casilla por material para comprar** (marcadas por defecto) y al pie: «N de M por comprar elegidos», **«Ahora no»**
   (oculta la franja hasta la semana siguiente o hasta que cambie algo) y **«Crear requerimiento con estos (N)»**, que
   abre «Nuevo requerimiento» con esas líneas, su partida y cantidad ya puestas, para revisarlo y enviarlo. **El
   sistema sugiere y una persona arma y envía** (nunca se crea ni se envía solo).
4. **Mien:** el especialista o responsable de cada proyecto ve «N materiales por pedir esta semana» (y los que van
   tarde), con enlace a esta franja.
5. Si no hay nada que sugerir, la franja no aparece.
6. **Plan de compras — por confirmar.** Recomendado: **sigue**, porque su cálculo alimenta esta franja y su pantalla
   muestra el proyecto semana a semana (8+ semanas), útil para logística; pero **sin caja propia en el inicio**: se abre
   desde «Ver el plan de compras completo ›» de la franja y desde la ficha del proyecto (Más › Plan de compras, como
   hoy). La otra opción es eliminarlo y dejar solo la franja (más simple, se pierde la vista de varias semanas).

## 8. Almacén › Stock con el mismo armazón que Herramientas, en lista

Sebastián: «ahora el submódulo almacén, hay que darle estilo, ¿será copiar alguno de los ya hechos? me refiero a la
vista stock». Vista la propuesta: «me gusta». Lienzo: `lienzos/abastecer-herramientas-ordenes/AlmacenStock.dc.html`
(datos inventados). Ficha: `t3-compras` (hoy `/almacen`: fichas por almacén arriba, cinco cifras, nueve botones y una
tabla). Las operaciones no cambian; cambia cómo se ve.

1. **Mismo armazón que Almacén › Herramientas (23.4):** cabecera «Almacén» con las pestañas **Stock** · Herramientas ·
   Movimientos (Stock abierta por defecto) y la columna de filtros a la izquierda.
2. **Filtros a la izquierda:** **Almacén** primero (Almacén Central y uno por obra, cada uno con su valor y cantidad de
   ítems; reemplaza las fichas de almacén de arriba), con «+ Almacén de obra» debajo; **Avisos** (Todos, Bajo el
   mínimo, Contar este mes, Con dañados, con su cantidad); Línea de solución; Tipo (Con serie, Kits). Arriba de la
   lista, buscador (código, ítem o serie) y orden (Más valor primero, Menos disponible, Nombre).
3. **Botones arriba a la derecha:** **Recibir** (principal; lleva a Órdenes, como hoy), **Despachar a obra** y
   **«Más acciones ▾»** con el resto (Devolución de obra, Transferir, Consumir en obra —solo en almacén de obra—,
   Contar inventario, Armar kit, Devolver al proveedor, Vender material), en vez de nueve botones sueltos.
4. **Franja de resumen** (del almacén elegido): Valor del stock (al costo promedio), Reservado para obras (en N
   requerimientos), Bajo el mínimo (en ámbar, «N con reposición en camino»), Devoluciones de obra del mes (en verde,
   «bajaron el costo de N proyectos») y Último conteo con su diferencia.
5. **Lista, no tarjetas** (son cientos de ítems): una fila por ítem con un cuadrito con sus siglas, el nombre y debajo
   código · línea con sus etiquetas («Bajo el mínimo», «Contar este mes», «N dañados», «Con serie», «Kit»); stock con
   unidad; **una barra de libre (turquesa fuerte) y reservado (turquesa claro)** con «N libres · N reservados»; costo
   promedio y valor. Clic en la fila: la ficha del ítem con su kardex (como hoy). Leyenda de la barra al pie.

## 9. Almacén › Movimientos: la bitácora de todo lo que entra y sale

Sebastián: «¿qué vería en movimientos?»; vista la propuesta: «me gusta». Lienzo:
`lienzos/abastecer-herramientas-ordenes/AlmacenMovimientos.dc.html` (datos inventados). Ficha: `t3-compras` (sale de
`movimientos_almacen`; hoy el kardex se ve solo ítem por ítem en su ficha).

1. **Tercera pestaña de Almacén** (Stock · Herramientas · **Movimientos**), con el mismo armazón.
2. **Filtros a la izquierda:** Periodo (Hoy · Semana · Mes, por defecto Mes), **Tipo de movimiento** con su cantidad
   (Recepción, Despacho a obra, Devolución de obra, Transferencia, Consumo en obra, Ajuste por conteo; y los demás que
   existan: devolución al proveedor, venta, armado de kit), Almacén, Proyecto y Quién.
3. **Franja del periodo:** Entró (verde, «en N recepciones»), Salió a obras (coral, «en N despachos a N proyectos»),
   Volvió de obras (verde, «bajó el costo de N proyectos») y Ajustes por conteo.
4. **Buscador** (ítem, serie o documento: OC, REQ, guía) y **Exportar** (los movimientos filtrados).
5. **La bitácora agrupada por día** («Hoy · miércoles 16 de diciembre», «Ayer · …»), lo más nuevo arriba. Cada fila:
   hora; tipo con su ícono (**+** verde entra, **−** coral sale, **⇄** gris entre almacenes, **±** ámbar ajuste); el
   ítem y **de dónde a dónde** («Almacén Central → Almacén de obra · Olmos», «Proveedor → Almacén Central», «Almacén de
   obra · Ferreñafe → instalado», «contado 2, el sistema decía 3»); la cantidad con signo; **el documento que lo
   originó, con enlace** (OC con su guía, REQ, parte diario, devolución, transferencia, conteo); quién; y el valor al
   costo promedio.
