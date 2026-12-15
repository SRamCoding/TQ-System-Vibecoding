# Observaciones 23 (vigésima tercera tanda)

Pedido de Sebastián, desde el 2026-12-15. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. El catálogo de productos conectado a las líneas de solución: un solo árbol Línea › Familia › Subfamilia

Pedido de Sebastián: «el producto DEBE estar conectado a su línea de solución». Analizado y decidido punto por punto
(D1 a D7 y la regla de dónde se crean las líneas).

Hoy (vibecoding): `productos.linea_solucion_id` existe pero es opcional, y el formulario del ítem tiene un selector
«Línea de solución» suelto, aparte de «Familia». Las familias (MV-172) son dos niveles (familia › subfamilia) sin
relación con las líneas. Las líneas son el catálogo amplio de Listas (22.3, MV-195). C4 (`CatalogoService::buscar()`
y `resumen()`, `ResumenProducto`, `CatalogoEnMemoria`) no trae la línea. Las líneas de una cotización no guardan
línea. El margen objetivo (25 %) y el mínimo (22 %) son parámetros globales. En el repo original, `productos` ni
siquiera tiene la columna (migración del plan 2.60: «llegan con la tarea completa del catálogo»).

Se quiere:

1. **D1 · Una sola línea por producto: la de su «casa»** (a qué negocio pertenece; quién define su margen y mantiene
   su precio), no dónde se vendió. Sin tabla intermedia. La línea de una **venta** la pone la oportunidad: un switch
   PoE es de Redes y cableado aunque se venda en una oportunidad de Videovigilancia, y esa venta cuenta para
   Videovigilancia.
2. **D3 · Un solo árbol: Línea › Familia › Subfamilia** (Sebastián: «¿no es confuso tener dos etiquetas?»). Las
   familias de primer nivel cuelgan de una línea de solución (`familias_producto` suma la línea, obligatoria en las de
   primer nivel; las subfamilias la toman de su familia). El producto **no elige la línea aparte**: elige su lugar en
   el árbol (su subfamilia) y la línea sale de ahí. Se quita el selector suelto «Línea de solución» del formulario del
   ítem; el selector «Familia» muestra «Línea › Familia › Subfamilia». Ejemplos: Videovigilancia › Cámaras › Domo;
   Redes y cableado › Switches › PoE; Energía › UPS; Cómputo y servidores › Computadoras; Centro de datos › Servidores
   de rack. Las familias de la demo que mezclan negocios se parten (por ejemplo, «Cómputo › Servidores» → «Centro de
   datos › Servidores de rack» y «Cómputo y servidores › Computadoras»).
3. **D2 · Obligatoria.** `productos.linea_solucion_id` pasa a `NOT NULL` (regla 5) y siempre es la de su familia: la
   guarda el servicio del catálogo al crear el ítem o al moverlo de familia (no se elige a mano; si la familia cambia de
   línea, sus ítems se actualizan en la misma operación). Todo producto tiene familia (deja de existir «Sin familia»).
   Para lo que no encaja en ninguna línea: rama fija **«Otra › General»**. Si una línea se desactiva, sus familias ya no
   se ofrecen para ítems nuevos, pero los ítems que ya están la conservan y se ve «(desactivada)». Factories y
   sembradores: toda familia con línea y todo ítem con familia; los de la demo se reparten en el árbol nuevo.
4. **Dónde se crean las líneas: solo en Directorio y catálogos › Listas › Líneas de solución** (22.3), nunca desde el
   Catálogo de productos ni en el código. En el Catálogo se crean **familias y subfamilias dentro de una línea que ya
   existe**: «+ Nueva familia» pide primero la línea (solo activas); si no está, el selector muestra el enlace «¿No está
   la línea? Créala en Listas ›» (solo con el permiso de crear líneas).
5. **El Catálogo en tarjetas (22.1)** sigue con una tarjeta por familia, ahora **agrupadas bajo el nombre de su
   línea** (encabezado con el ícono de la línea, MV-195); el filtro y las cifras pueden filtrarse por línea. La ventana
   de la familia muestra arriba su línea.
6. **D4 · Una cotización puede mezclar productos de varias líneas: no se bloquea nada.** Solo se analiza:
   - en la ficha de la cotización, su **composición por línea** (una barra con cuánto de su monto es de cada línea de
     producto);
   - en «Así va Techquk», una sección **«Por línea de producto»**: margen por línea de producto (de los renglones de
     cotizaciones aceptadas) y la **mezcla de lo vendido** («de cada S/ 100 vendidos en Videovigilancia, S/ 18 fueron
     de Redes y S/ 7 de Energía»: línea de la oportunidad contra línea del renglón), cada cifra con su «De dónde
     sale» (MV-173) y con el selector de periodo (21.2). Si la sesión ve un mejor lugar, una sola pregunta.
7. **D5 · La línea queda como foto en cada renglón de la cotización**, igual que el precio y el costo: al agregar un
   producto se copia su línea al renglón (`linea_solucion_id` en `cotizacion_lineas`, obligatoria). Si después el
   producto cambia de rama, lo vendido no se mueve. Los renglones libres y los que vienen del presupuesto toman la línea
   de la oportunidad, y se puede cambiar.
8. **D6 · Margen por línea preparado, sin decidir números.** `lineas_solucion` suma margen objetivo y margen mínimo
   (opcionales, 0 a 99.99), editables en la ventana de la línea (Listas). La cotización toma el objetivo y el mínimo de
   la línea de **su oportunidad**; un producto nuevo toma como margen objetivo de partida el de **su línea**; si la
   línea no tiene, se usa el parámetro global de hoy (25 % y 22 %). Sin nada cargado, todo funciona como ahora. Los
   números reales los decide Gerencia Comercial (sigue en `pendientes.md`).
9. **D7 · La lista de líneas no frena nada:** es la de 22.3; si Gerencia define otra, se cargan, desactivan y mueven
   familias de rama sin tocar el sistema.
10. **C4:** `ResumenProducto` suma la línea (id y nombre, obligatoria) y la familia (nombre con su ruta);
    `CatalogoService::buscar()` suma un parámetro opcional «línea preferida»: con él, los productos de esa línea salen
    primero, sin excluir a los demás; el selector de productos de la cotización lo usa con la línea de la oportunidad.
    `CatalogoEnMemoria::agregar()` suma la línea con un valor por defecto. Presupuesto no cambia.

Datos de demo que deben verse: el árbol con al menos cinco líneas con familias (Videovigilancia, Redes y cableado,
Energía, Cómputo y servidores, Centro de datos) y «Otra › General»; una línea desactivada con un ítem que la conserva;
una cotización aceptada de Videovigilancia con switches (Redes) y una UPS (Energía) para que la composición y la mezcla
se vean; una línea con margen propio cargado y las demás usando el global.

Traspaso al repo original (anotar en la ficha, para cuando se importe): cambia la costura C4 (se registra en el ADR
0020); la migración de `productos` nace con `linea_solucion_id` y `familia_producto_id` `NOT NULL` (ADR 0010, aún
editables); pruebas a escribir allá: la base rechaza un producto sin línea o sin familia; la línea del producto es la
de su familia y se actualiza al moverlo; `resumen()` devuelve línea y familia; `buscar()` con línea preferida ordena sin
excluir; la cotización copia la línea al agregar un producto y no la cambia si después cambia la del producto; un
renglón libre toma la de la oportunidad; el margen sale de la línea y, si no tiene, del global; el selector muestra la
línea desactivada que el ítem ya tiene; arquitectura en verde (Catálogo no lee modelos de Oportunidades); escenarios
del v4 con los mismos números.

Alcance: cruza módulos (Catálogo, Listas/Núcleo, Cotizaciones, Oportunidades por la línea, Así va Techquk; costura C4).

## 2. Campañas: la tarjeta dice primero si valió la pena («el veredicto arriba»)

Lienzo: `lienzos/campanias-tarjetas/Main.dc.html`, columna «A · El veredicto arriba» (B y C descartadas).

Hoy: la tarjeta de cada campaña (`/campanias`, sección Campañas; ficha `t1-campanias.md`, MV-079, MV-103, MV-105) tiene
el contenido correcto, pero todo al mismo volumen (retorno, mini embudo en barras, gastado/presupuesto, ganado, margen,
sin atender): Sebastián «no entiende al toque lo que quiere decir». El contenido no cambia; cambia el estilo y el
orden.

Se quiere, de arriba hacia abajo:
1. **Cabecera:** nombre de la campaña; debajo, tipo · fechas («Feria · 10 al 12 de octubre»); a la derecha, el estado
   en pastilla (Planificada, En curso en verde, Terminada en gris), sin cortarse en dos líneas.
2. **El veredicto, en un recuadro de color:** el retorno en grande («9.1×», unos 30 px) y al lado la frase que lo
   explica: «por cada S/ 1, volvieron S/ 9.10 de ganancia». Verde (texto y fondo suave) desde 1×; coral si es menos,
   con la frase «todavía no vuelve nada de lo invertido» si es 0× o «por cada S/ 1, volvieron S/ 0.40» si es menor
   que 1. Debajo, en gris chico: «+ 2.3× esperado de las 2 oportunidades que siguen abiertas» (MV-105). Sin gasto:
   «sin gasto» en gris y sin recuadro de color. Al pasar el puntero, el detalle de MV-105 como hoy.
3. **El embudo dibujado como embudo:** tres franjas centradas que se angostan (trapecios), en tonos de turquesa de más
   claro a más fuerte: «15 contactos · 11 nuevos» → «3 oportunidades» → «1 ganadas». La última en turquesa vivo si hay
   ganadas; en gris si son 0. Cada franja es el enlace de hoy (MV-103): abre su lista en la ventana al medio; al pasar
   el puntero por «nuevos», la lista de los ya registrados como hoy.
4. **La plata en una sola línea** (separada por una raya fina): «Invertido **S/ 1,800.00** de S/ 2,500.00» a la
   izquierda (el invertido en coral si se pasó del presupuesto) y «Ganado **S/ 48,600.00**» a la derecha. El margen de
   lo ganado (con «(previsto)» si corresponde) va en el detalle del veredicto al pasar el puntero, no como renglón.
5. **Avisos al pie**, en ámbar con un punto: «2 contactos sin atender hace 3 días»; en las de clientes, cuántos
   clientes. Si no hay, nada.
6. Los atajos de hoy (Formulario y QR, Registrar gasto, Ver contactos) se mantienen, en una fila discreta al pie o en
   un menú «⋯» de la tarjeta (supuesto a confirmar: menú «⋯» para que no compitan con el veredicto). Clic en el resto
   de la tarjeta, la ficha de la campaña como hoy.

Datos de demo que deben verse: una campaña con buen retorno y contactos sin atender (Expo Seguridad Norte: 15 contactos,
11 nuevos, 3 oportunidades, 1 ganada, S/ 1,800.00 de S/ 2,500.00, ganado S/ 48,600.00, retorno 9.1×), una en curso con
0× y pasada de presupuesto (S/ 1,200.00 de S/ 1,000.00, 42 contactos, 5 oportunidades, 0 ganadas, + 0.6× esperado) y
una sin gasto.

Alcance: ficha (`t1-campanias.md`). Mismo estilo en la cifra de arriba si aplica; Canales no cambia en este punto.

## 3. La pestaña Campañas completa: periodo común, Canales que nunca queda vacía y Volver a vender con sus clientes

Lienzo: `lienzos/campanias-tarjetas/` (`Campanias.dc.html`, `Canales.dc.html`, `Volver.dc.html`; cabecera común
`Cabecera.dc.html`).

Hoy: en la vista Canales Sebastián «no ve nada». Probable causa (verificarla): Canales arranca en «Este mes» y en el mes
en curso la demo no tiene contactos; la pantalla queda vacía sin decir por qué. Las vistas usan periodos distintos
(Campañas, cifras del año; Canales, su propio selector).

Se quiere:
1. **Cabecera común de las tres vistas:** el cambio de vista «Campañas · N · Canales · N · Volver a vender · N» (control
   segmentado, con su cantidad), **un solo selector de periodo «Este mes · Trimestre · Año» que vale para las tres** (por
   defecto Trimestre; queda en la dirección) y «+ Nueva campaña».
2. **Vista Campañas:** cinco cifras del periodo (invertido contra presupuestado, contactos y costo por contacto,
   oportunidades y % de los contactos, ganado y en cuántos proyectos, retorno con lo esperado) y las tarjetas del punto
   2 en dos columnas, paginadas (MV-191). Una campaña planificada sin gasto muestra «sin gasto · todavía no empieza» y
   su presupuesto y fecha de inicio.
3. **Vista Canales, en lista para comparar (no tarjetas):**
   - Arriba, cuatro cifras: contactos del periodo y por cuántos canales, calificados y %, el canal que trae más
     (con cuántos ganó) y el que rinde más (con su retorno, en verde).
   - Una fila por canal con contactos en el periodo: ícono y nombre del canal (con una nota: anuncios, formulario,
     la feria…); una barra en capas que se llena contactos → calificados → ganados (tres tonos de turquesa, el más
     claro adelante) con el texto «42 contactos → 5 calificados → 0 ganados»; lo ganado; lo gastado y el costo por
     contacto; y el retorno en pastilla verde (1× o más), coral (menos) o gris «sin gasto». Orden por defecto: más
     contactos primero (el selector de orden de hoy se mantiene). Clic en una fila: lo de hoy (Mis oportunidades
     filtrado por ese canal).
   - Al pie, en una línea gris: «Sin contactos en el trimestre: Correo masivo · …».
   - **Nunca queda vacía:** si el periodo elegido no tiene ningún contacto, se muestra el siguiente más amplio que sí
     tenga (mes → trimestre → año) con una franja turquesa arriba: «Este mes todavía no entró nadie por ningún canal,
     así que se muestra el trimestre» y el enlace «Ver solo este mes» (que muestra el vacío con ese mismo texto).
4. **Vista Volver a vender:** tres tarjetas (Garantía por vencer en 90 días → ofrecer mantenimiento preventivo;
   Instalado hace 3 años o más → ofrecer renovación; Solo nos compraron de una línea → ofrecer otra), cada una con: lo
   que se ofrece en mayúsculas chicas, el título, un recuadro con la cantidad de clientes en grande y «podrían ser
   S/ …» (estimado de hoy), los tres primeros clientes con su motivo («CCTV · garantía vence el 28/01/2027», «Solo
   Software · ofrecer Videovigilancia») y su monto estimado, «Ver los N ›» (lista en ventana al medio) y el botón
   «Crear campaña con estos» (crea la campaña a clientes con ellos, como hoy).
5. Datos de demo que deben verse: contactos en el trimestre en al menos seis canales (uno que trae muchos y no gana,
   otro que trae pocos y rinde mucho, uno sin gasto) y ninguno en el mes en curso para que se vea la franja; una
   campaña planificada; clientes en los tres grupos de Volver a vender.

Alcance: ficha (`t1-campanias.md`).

## 4. Herramientas: portada de tarjetas con filtros a la izquierda

**Herramientas va dentro de Almacén (decidido el mismo día, lienzo `Herramientas.dc.html`).** Sebastián preguntó
«¿no deberían estar las herramientas dentro de almacén?» y, vista la propuesta, «vale». Queda **Almacén ›
Herramientas**: una pestaña de Almacén junto a Stock y Movimientos, con esta portada de tarjetas; sale la caja suelta
«Herramientas» del inicio, y «dónde está» usa los almacenes reales (Almacén Central, cada almacén de obra) más el
taller del proveedor.

Los puntos 4 a 7 salieron de una conversación de diseño en claude.ai (2026-12-15). Lienzos aprobados («me gustan»): `docs/vibe/pedidos/lienzos/abastecer-herramientas-ordenes/` (`Herramientas.dc.html`, `OrdenesCompra.dc.html`, `OrdenFicha.dc.html`; datos inventados). Ficha: `t3-compras`. Lo marcado **por confirmar** se pregunta antes de construir (una pregunta, con la recomendada).

Hoy (vibecoding, MV-028 y `t3-compras` v2): `/herramientas` en Abastecer, con «Nueva herramienta», «Enviar a obra» y
«Volvió»; el tipo es una lista fija en el código (eléctrica, trabajo en altura, vehículo, medición, manual) y el estado
es texto.

Se quiere, con el patrón de las portadas que ya existen (Proyectos, Oportunidades):

1. **Filtros en una columna a la izquierda:** estado (Todas, Disponible, En obra, En mantenimiento, De baja, con su
   cantidad), dónde está (almacén, cada obra, taller), categoría y avisos (calibración vencida o por vencer, atrasadas).
   Arriba, buscador (nombre, código, marca, serie) y orden.
2. **Tarjetas.** Arriba el estado y el código; el **nombre bien puesto, para identificarla rápido**; categoría y marca;
   al pie dónde está y, si está en obra, quién la tiene y cuántos días lleva fuera (atrasada en ámbar).
3. **Qué muestra la tarjeta, en este orden:** si tiene **foto**, la foto arriba y la tarjeta crece («si suben fotos
   pues que se acomode la tarjeta»); si no, el **ícono de su categoría** en un recuadro al lado del nombre; si la
   categoría no tiene ícono, **solo el nombre**, más grande. La cuadrícula admite tarjetas de distinto alto.
4. **Subir la foto** desde la misma tarjeta (botón con cámara) o la ficha.

## 5. Categorías de herramienta: una lista nueva con su ícono

«La categoría es una lista nueva»: deja de ser la lista fija del código. Va en **Listas**, como Líneas de solución.

- **Ícono: se sube como SVG, igual que en Líneas de solución.** Sebastián: «que se pueda subir SVG para los iconos»;
  y, confirmado el mismo día, «sí, obvio la 1» (subir el SVG, no una galería fija). Mismo comportamiento que MV-195:
  hasta 100 KB, pintado como máscara en un solo color, vista previa al instante y aviso si trae colores; mismo
  componente. (Por un momento eligió una galería porque se le dijo que el SVG estaba prohibido: eso vale para el repo
  original, no aquí. Lo que vale es lo que se confirmó.)
- Las categorías de la demo salen de los tipos de hoy (eléctrica, trabajo en altura, vehículo, medición, manual), más
  fibra óptica; una sin ícono para que se vea el caso «solo nombre».

## 6. Órdenes de compra con versiones

Hoy: la orden pasa de borrador a aprobada, recibida parcial y recibida; «anulada» existe sin botón. No tiene versiones.

Sebastián: «se tiene que editar y esperar aprobación, o sea el cambio se debe hacer rápido pero la aprobación debe
hacerse».

1. **Modificar una orden aprobada crea la versión siguiente** en borrador, con los datos de la anterior. El número no
   cambia (OC-2026-0031, versión 2). La anterior no se edita.
2. **La versión anterior sigue vigente hasta que la nueva se apruebe:** recepciones, comprometido y lo que tiene el
   proveedor salen de ella. Al aprobarse, la nueva queda vigente y la anterior «reemplazada»; el comprometido de cada
   partida pasa al monto de la nueva.
3. **La aprobación es obligatoria** para cada versión, con sus propias firmas.
4. **Por confirmar** (propuestas del diseño, no dichas por Sebastián): que la versión nueva no pueda bajar de lo ya
   recibido en ninguna línea; una aprobación más liviana cuando solo cambia la fecha de entrega; avisar al proveedor
   con la versión aprobada.

## 7. Requerimientos y órdenes: dos portadas con filtros a la izquierda y la ficha de la orden con versiones

«Sobre el concepto visual también me refería el mismo.» Después, el mismo día: «los requerimientos pertenecen a un
cierto proyecto generalmente… un requerimiento involucre varios productos o cosas pero se haga poco a poco, al final
quedarían varios [órdenes], pero que se puedan unir»; se eligió **verlas juntas** (no fusionarlas en una orden), y
«que haya filtros… en la izquierda vertical… enlazados a un proyecto». Para no mezclar, cada pantalla responde una
pregunta: **Requerimientos**, qué pidió la obra y cuánto falta; **Órdenes**, qué le pedimos a cada proveedor y en qué
va. Lienzos: `Requerimientos.dc.html`, `RequerimientoFicha.dc.html`, `Ordenes.dc.html` y `OrdenFicha.dc.html`.

1. **Portada de Requerimientos** (`/requerimientos`): filtros a la izquierda, el primero **Proyecto** (con «Gasto
   directo»), luego estado del requerimiento, avance (con productos sin ordenar, completo), proveedor y avisos. Al
   centro, los requerimientos del proyecto elegido, cada uno como una carpeta con **sus órdenes** en chips (número,
   versión, proveedor, estado; abren la orden) y el **resumen por producto sumando todas sus órdenes**: pedido,
   ordenado, recibido, falta y barra de avance; avisos por línea («Faltan ordenar N», «Sin orden todavía», «Subió de 20
   a 24 en la versión 2»). **Al abrir un requerimiento** (`RequerimientoFicha.dc.html`): cabecera con proyecto, quién
   pidió, para cuándo se necesita, quién aprobó y cuatro cifras (ordenado %, recibido %, órdenes, estimado frente a
   ordenado); botones «Despachar a obra» y «Ordenar lo que falta (N)»; **Productos** (partida, pedido, stock en el
   Central, ordenado, recibido, falta, en qué quedó y en qué orden); **Sus órdenes** (una tarjeta por orden con versión,
   estado, proveedor, qué lleva, entrega, total y recibido; abre la orden); a la derecha «Cómo queda cada partida»,
   los cuadros comparativos y la historia.
   **Portada de Órdenes** (`/ordenes`): filtros a la izquierda (Proyecto, Estado con su cantidad, Proveedor, avisos y
   «Solo mías»), buscador y la lista: orden y versión, proveedor y requerimiento, estado, total, entrega (vencida en
   ámbar) y cuánto se recibió.
2. **Ficha de la versión:** aviso de que la anterior sigue vigente; **«Comparar con la versión anterior»** (cantidades,
   precios y fechas tachados y resaltados, líneas nuevas en verde y quitadas tachadas, «N cambios», cuánto sube o baja
   el total); las firmas de esa versión; «Observar» y «Aprobar versión N».

Regla que salió de la conversación: **cosas físicas** (herramientas, equipos) con tarjetas y foto; **documentos con
versiones** (cotización, presupuesto, orden) con carpetas y versiones.
