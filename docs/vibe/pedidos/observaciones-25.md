# Observaciones 25 (vigésima quinta tanda)

Pedido de Sebastián, desde el 2026-12-16, en una conversación de diseño en claude.ai. Cada punto se registra como
decisión en docs/traspaso/decisiones.md y actualiza su ficha. Lo marcado **por confirmar** se pregunta antes de
construir (una pregunta, con la recomendada).

## 1. La barra del proceso, al bajar, se encoge: las mismas cajas, solo con el nombre

Sebastián: «quiero que, por ejemplo, estoy en un módulo, cuando baje y se oculten los íconos de los submódulos de la
parte superior, quiero que se quede un remanente, pero solo el nombre». Ante una primera propuesta de una tira de
pestañas distinta, aclaró: «pero que tenga ese resaltado, o sea, es eso: que cuando baje, la caja solo muestre los
nombres y todo lo demás sigue». Vista la propuesta: «anótalo para la siguiente tanda». Lienzo:
`lienzos/barra-proceso/BarraProceso.dc.html` (panel 2; datos inventados). Ficha: `r1-inicio-procesos` (la barra del
proceso; convive con el gesto de dos dedos de MV-198).

1. **En toda pantalla de un proceso** (todos los módulos, no solo Abastecer), cuando al bajar la barra del proceso
   —las cajas de los submódulos con su ícono y nombre— sale de la vista, **las mismas cajas se encogen y quedan pegadas
   arriba**, bajo la barra superior.
2. **Encogidas pierden solo el ícono:** conservan su orden, su nombre, su borde y **el resaltado de la caja actual**
   (el mismo azul de hoy, texto blanco). Si un nombre no cabe, pasa a dos líneas; no se corta con «…».
3. **Todo lo demás sigue igual:** el contenido de la pantalla no se mueve ni cambia; la barra encogida va encima, con
   una sombra suave para separarla. Al volver arriba, las cajas recuperan su tamaño con ícono (sin salto: el cambio
   es suave).
4. **Clic en una caja encogida** va a ese submódulo, igual que la caja grande. El gesto de dos dedos entre submódulos
   (MV-198) sigue funcionando.
5. En el celular, la barra encogida se desplaza de lado si no caben todas (declara `overflow-x: auto`, para que el
   gesto la respete).

## 2. Un largo fijo para toda lista de tarjetas: Oportunidades se acorta

Sebastián: «en oportunidades, la lista hacia abajo de las tarjetas de las oportunidades es muy larga, acórtala; hay que
tener un largo predeterminado para todos». Hoy MV-191 pagina toda lista de tarjetas con el mismo pie, pero cada
pantalla elige su tamaño y quedaron muy distintos: **Mis oportunidades 24** y **Proyectos 24** (ocho filas de tres),
Herramientas 12, Campañas y Acuerdos 9, Cotizaciones, Presupuestos, Contratos, Catálogo, Personas y Lo aprendido 8,
Requerimientos, Subcontratos y Necesidades 6.

1. **Un solo largo para todas las listas de tarjetas: 9 por página** (tres filas de tres), en un solo lugar del
   componente de MV-191 (`PaginaDeTarjetas`), sin que cada pantalla ponga su número. Mis oportunidades y Proyectos
   pasan de 24 a 9; las demás, a 9.
2. **Las listas en filas** (no tarjetas: Órdenes, Almacén › Stock, Movimientos, Ítems) también tienen un largo fijo
   común: **20 filas por página**, con el mismo pie.
3. **Las tarjetas «Por calificar»** de Mis oportunidades (solo en la primera página) cuentan dentro de las 9.
4. Se actualiza MV-191 en `docs/convenciones/interfaz.md` («el tamaño de página llena la pantalla sin pasar de unas
   cuatro filas») por la regla fija: 9 tarjetas o 20 filas, en todo el sistema.
5. **Por confirmar** solo si en alguna pantalla 9 se ve corto o raro (por ejemplo, una de dos columnas): recomendado
   dejar 9 igual, para que todo el sistema mida lo mismo.

## 3. Campañas: el color del módulo es turquesa, y la paleta más calmada

Sebastián, con una captura de Campañas ya construida (24.1): «¿esta paleta de colores está bien?» y «te lo digo porque
el color de ese módulo es turquesa». Conseguir negocio es de la franja **Misionales**, y desde MV-160 **manda el color
de la franja, no el del área del código**: turquesa. La propuesta de 24.1 se dibujó por error con el morado del CRM y
la construcción lo copió.

1. **Turquesa en todo lo que hoy es morado en Campañas** (y en Canales y Volver a vender): la vista elegida en la
   columna izquierda (fondo e ícono), la opción marcada de cada filtro y su punto, el período elegido, la barra del
   embudo (oportunidades en turquesa claro, ganadas en turquesa fuerte) y cualquier otro acento. Debe salir solo del
   acento de franja (`AcentoDeFranja`), sin colores escritos a mano. Revisar que el resto de Conseguir negocio
   (Oportunidades, Convocatorias) tampoco tenga morado de área.
2. **El verde queda solo para el resultado.** La pastilla «En curso» va en el color de la franja (turquesa suave),
   no en verde, para que no se confunda con «valió la pena». Planificada y Terminada, como están.
3. **El veredicto más calmado:** el recuadro con un fondo apenas tintado (casi blanco); el número grande (7.7×, 0×)
   en verde o coral fuerte; la frase en gris oscuro, o en verde o coral oscuros que lleguen a 4.5:1 de contraste (hoy
   el texto chico en verde sobre verde y rosado sobre rosado se lee poco).
4. **Un solo aviso de «se pasó del presupuesto»:** el monto invertido en negro, como los demás; el coral queda solo en
   el aviso del pie (hoy el mensaje sale tres veces: recuadro, monto en rojo y aviso).
5. **Arreglo: las tarjetas van de tres en fila** como quedó en 24.1 (en la captura salen siete por fila y los nombres se
   parten en tres o cuatro líneas). Con 25.2, 9 por página: tres filas de tres.
6. **El nombre de la caja: «Marketing»** (decisión de Sebastián, con la pregunta «el submódulo se llama Campañas y su
   primera vista también, ¿qué cambiamos?»; eligió la opción recomendada). El submódulo de Conseguir el negocio que hoy
   se llama «Campañas» pasa a **Marketing**: la caja del inicio y su barra del proceso, el título de la página, la miga
   (`Inicio › Conseguir el negocio › Marketing`), el título de la pestaña del navegador y los «De dónde sale». Adentro,
   las tres vistas no cambian: **Campañas · Canales · Volver a vender**. La dirección `/campanias`, el módulo del código
   (`Crm/Campanias`), los permisos y la palabra «campaña» para cada campaña siguen igual: solo cambia el nombre que se
   ve de la caja. Avisos y pendientes del Mien que dicen «Campañas» como origen pasan a «Marketing». De paso, la miga
   dice **«Conseguir el negocio»**, el nombre real del módulo (el lienzo decía «Conseguir negocio»).

Lienzo actualizado: `lienzos/campanias-portada/Campanias.dc.html` (turquesa, veredicto calmado y el nombre Marketing).

## 4. Un solo techo: el botón principal va en la fila del buscador, en todas las pantallas

Sebastián, con una captura de Abastecer › Requerimientos: «no hagas eso, procura que se maneje solo una línea: el
botón Nuevo requerimiento debería ir a la misma altura del buscador y del filtro, un solo techo… aplícalo para todo».

Hoy la frase de la pantalla («Qué pidió cada obra, con qué órdenes se está comprando y cuánto falta») y el botón
«+ Nuevo requerimiento» ocupan una fila propia, y la columna de filtros y el buscador empiezan más abajo. Queda así:

1. **Una sola fila de arranque**: la caja de filtros de la izquierda, el buscador y el botón principal empiezan a la
   **misma altura** (el mismo borde de arriba). El botón va a la derecha del buscador, con la misma altura que él
   (44 px), y el buscador se angosta lo que haga falta.
2. **Sin frase de la pantalla.** Sebastián: «y quita esos textos que pusiste, eso no». En las portadas y listas no
   va ningún texto bajo el título: la pantalla arranca directo con la fila de filtros, buscador y botón. Se quitan:
   - las frases fijas: Requerimientos («Qué pidió cada obra…»), Órdenes («Qué le pedimos a cada proveedor…»), Acuerdos
     de precio, la portada de cada proceso (su descripción) y «Qué alimenta a Mien»;
   - las cuentas que van en ese lugar en las listas (Facturas emitidas, Cobranzas, Tickets, Suscripciones, Agenda,
     Solicitudes de permiso): esa cifra ya se ve en la pantalla (filtros con su cantidad, cifras de arriba) o se pasa
     ahí si no se ve.
   **Se quedan** las líneas que son datos del registro en las fichas (código, cliente, estado, correo de un usuario:
   Ver cuenta, oportunidad, cotización, licitación, presupuesto, factura, ticket, persona, unidad, usuario), el saludo
   del Inicio y el rol y la fecha de Mi tablero: no son explicación, son el dato.
3. **Si la pantalla tiene más de un botón** (por ejemplo «Nuevo» y «Exportar»), todos van en esa misma fila, a la
   derecha del buscador: el principal relleno y los demás en contorno; si no caben, los secundarios van a un menú «⋯».
4. **Para todo el sistema**: toda portada o lista con columna de filtros y buscador (Oportunidades, Proyectos,
   Marketing, Requerimientos, Órdenes, Herramientas, Almacén, Acuerdos de precio, Subcontratos, Contratos, Cobranzas y
   las demás). Las acciones del encabezado de Filament de esas pantallas pasan a la fila del buscador; lo más simple es
   un componente compartido de «fila de arranque» que reciba el buscador y los botones. Las fichas (con su tablero) no
   cambian: allí el encabezado es el del documento.
5. Va a `docs/convenciones/interfaz.md` como regla (patrón de las portadas), para que lo nuevo nazca así.

Captura: `capturas-25-4-requerimientos-dos-techos.png`.

## 5. Encargos: anotar en segundos lo que a uno le piden, con su plazo (idea afinada; falta la propuesta visual)

Sebastián: registrar actividades «por texto, y que seleccione qué margen de tiempo manejan»: si a alguien le piden
«arréglame este presupuesto» y por x razones no puede en ese momento, debe haber una app móvil solo para anotar esas
cosas, que elija hasta cuándo el sistema lo considera urgente (el plazo máximo para hacerlo) y que, pasado ese tiempo,
**no se elimine**. Se afinó con él (sus respuestas, todas la opción recomendada):

1. **Qué es un encargo:** un texto corto con un **plazo**. Opcionales, para que anotar siga siendo rápido: quién lo
   pidió y a qué está ligado (proyecto, presupuesto, oportunidad…); si está ligado, se ve también en esa ficha.
2. **Plazo:** botones Hoy · Mañana · Esta semana · Este mes · Fecha. La urgencia sube sola con los niveles que ya usa
   Mien: «Para saber» mientras falta, «Esta semana» al acercarse, «Urgente» el último día.
3. **Vencido no se borra:** queda «Vencido hace N días», en coral y arriba de todo en Mien, hasta que se marca
   **hecho** o se **descarta con motivo**. Nada desaparece solo; todo queda en su historial.
4. **Quién anota:** uno mismo, **y también para otro**: si un jefe le pide algo a alguien, puede anotárselo él y le cae
   en el Mien del otro; quien lo pidió ve si se hizo.
5. **La app del celular:** **web instalable** (una pantalla del mismo sistema que se agrega al inicio del celular,
   sin tiendas): cuadro de texto (se puede dictar con el micrófono del teclado), botones del plazo, para quién,
   «Anotar», y debajo la lista de encargos.
6. **Avisos:** un aviso en la **campana** el día que vence, y en **Mien** como pendiente (tipo de pendiente propio,
   declarado en el registro de Mien como los demás).

Siguiente: propuesta visual (la pantalla del celular y cómo se ve en Mien) antes de construir.

## 6. Líneas de solución en un solo lugar: como fila de Listas › Catálogos

Sebastián: «las líneas de solución aparecen dos veces en Directorio… eso no debe ser así». Hoy Directorio › Listas
tiene tres pestañas: **Catálogos**, **Líneas de solución** y **Categorías de herramienta**. Dentro de Catálogos, el
grupo «Proyectos y obras» trae además una fila «Líneas de solución» que redirige a su pestaña (quedó así desde
MV-195), así que se ve dos veces. Se le preguntó dónde debe ir; eligió **«Listas › pestaña Catálogos»** (la otra
opción era el catálogo de productos, como primer nivel del árbol).

1. **Se quita la pestaña aparte «Líneas de solución»** de Listas. Las líneas quedan como **una fila más** en
   Catálogos, en su grupo, con su cantidad, como las demás listas.
2. **Al tocar la fila se abre su pantalla de tarjetas con ícono** (la de MV-195, sin cambios), con la miga
   «Directorio › Listas › Catálogos › Líneas de solución» y la pestaña Catálogos marcada, para que se sienta dentro de
   Catálogos y no como otro lugar.
3. **Supuesto:** lo mismo para **Categorías de herramienta** (MV-204), que hoy también es una pestaña aparte: pasa a ser
   una fila de Catálogos que abre sus tarjetas. Así Listas queda con una sola pestaña y una sola forma de encontrar una
   lista. Si Sebastián prefiere dejarla como pestaña, se deja.
4. El enlace «¿No está la línea?» del catálogo de productos lleva a esa misma pantalla. Los datos no cambian.

## 7. Listas sin columna izquierda: todo en una sola cuadrícula de cajas

Sebastián, con una captura de Directorio › Listas (columna izquierda: Catálogos · Líneas de solución · Categorías de
herramienta · Motivos): ese menú «debería ir horizontal arriba, porque son dos». Con 25.6 quedaban solo Catálogos y
Motivos; se le preguntó y eligió la opción recomendada: **todo en una sola cuadrícula**.

1. **Se quita la columna izquierda de Listas.** La pantalla es una sola: el buscador y, debajo, las cajas agrupadas por
   tema (como hoy Catálogos: «Comercio y pagos», «Proyectos y obras»…).
2. **Líneas de solución y Categorías de herramienta** son una caja más en su grupo (25.6); al tocarlas abren su
   pantalla de tarjetas con ícono.
3. **Motivos** pasa a ser un **grupo «Motivos»** con una caja por cada lista de motivos que declara el código (anular,
   rechazar, descartar…); al tocar una, su tabla se abre en el panel como cualquier catálogo, con agregar, renombrar,
   desactivar y activar como hoy (MotivoResource). «Otro» sigue sin desactivar.
4. El buscador encuentra cualquier lista, de cualquier grupo, sin acentos ni mayúsculas.
5. Las listas nuevas de Cobranzas (tipos de gestión y motivos de no pago) nacen aquí, en el grupo que corresponda.

Captura: `capturas-25-7-listas-columna.png`. Lienzo (visto por Sebastián para estar seguro): `lienzos/listas/Listas.dc.html`.

## 8. Una sola fuente de productos: el catálogo pasa a Almacén › Productos

Sebastián: ¿el catálogo de productos no aparece también en Almacén? Crear productos «me parece más natural hacerlo
desde almacén», pero «tener un catálogo de productos y almacén confunde como fuente de información». Se le preguntó
dónde vive la lista única; eligió la opción recomendada: **solo en Almacén**.

1. **Directorio pierde la caja «Catálogo de productos».** Directorio queda con Personas y empresas · Listas ·
   Organigrama.
2. **Almacén › Stock pasa a ser Almacén › Productos** (pestañas: **Productos** · Herramientas · Movimientos). Es la
   lista de **todos** los productos, tengan stock o no, con el armazón de 24.8 (lista, filtros a la izquierda, franja
   de resumen, barra libre/reservado). Filtros que suma: **Almacén** con una opción «Todos» además de cada almacén;
   **Existencias**: Con stock · Sin stock · Servicios; **Línea de solución** y **Familia** (lo que hoy tiene el
   catálogo, MV-200). Los **servicios** (instalación, mano de obra, mantenimiento) viven aquí también, con la etiqueta
   «Servicio» y sin barra de stock.
3. **Una sola ficha por producto**, con lo que hoy está repartido: lo que es (nombre, familia y subfamilia, línea,
   unidad, ficha técnica, foto, precio de referencia), cuánto hay en cada almacén y su kardex. Lo que se edita se
   edita ahí; Recibir, Despachar y los demás solo mueven cantidades.
4. **Crear:** «+ Nuevo producto» en la fila de arriba de Almacén › Productos (junto a Recibir), y el mismo formulario
   corto (nombre, familia, unidad) desde Recibir, el requerimiento, la orden y la cotización, sin salir de la pantalla.
   Antes de crear, el sistema muestra los parecidos («¿es este?») para que no nazcan duplicados.
5. **Familias y subfamilias** se administran desde Almacén › Productos (botón «Familias», como hoy en el catálogo).
6. **Comercial no pierde nada:** cotizar y presupuestar eligen productos con su selector de siempre; quien no tiene
   Almacén igual puede **ver** Almacén › Productos (el permiso de ver catálogo pasa a esa pantalla) sin ver los botones
   de mover stock. El color pasa al turquesa de Abastecer.
7. Para el repo original: la lógica del catálogo sigue en su módulo (`Crm/Catalogo`, sus servicios); lo que cambia es
   dónde se ve y se edita. Los enlaces que hoy llevan al catálogo («¿No está la línea?», buscador Ctrl K) llevan a
   Almacén › Productos.

## 9. Facturación y cobranza › Cobranzas: portada por cliente y ficha del cliente

Sebastián: Facturación y cobranza es el módulo que no se ha tocado; lo usará sobre todo la tesorera, y «quiero que
esta parte sea de lo mejor que hay en el sistema en el sentido de UI, y sobre todo que abarque todos los procesos que
se manejan en Techquk y más aún para entidades privadas, públicas, etc.». Se empieza por Cobranzas («¿quién me debe,
por qué no ha pagado y qué hago hoy?»). Lienzos: `lienzos/cobranzas/Cobranzas.dc.html` y
`lienzos/cobranzas/FichaCliente.dc.html` (datos inventados). Ficha: `t5-finanzas` (hoy Cobranzas es una lista de
facturas; las fases SIAF, las gestiones, la antigüedad, las notas y el factoring ya existen: cambia cómo se ve y se
suma lo de abajo). Lo que Sebastián pidió en el camino:

1. **Portada, un solo techo (25.4):** a la izquierda, la caja de **vistas** (Por cliente · Por etapa, vertical; probó
   el interruptor arriba y dijo «como antes está mejor») y los filtros: Tipo de cliente (Todos, Entidad pública,
   Privado, Consorcio), Antigüedad (Toda la deuda, 0–30, 31–60, 61–90, Más de 90), Gestión (Sin gestionar, Con
   promesa de pago, Promesa incumplida, Trabado por un requisito), Moneda. Arriba: buscador (cliente, factura o
   expediente SIAF), «Enviar estados de cuenta» y **«+ Registrar cobro»**.
2. **Franja del dinero:** «S/ X nos deben · S/ Y ya vencieron», barra de antigüedad en cuatro tramos (cada tramo
   filtra al tocarlo) con su monto; al lado: **Entra esta semana** (giros del Estado ya hechos + promesas con fecha en
   la semana: supuesto), **Cobrado este mes** y **Tardan en pagar** (días promedio, Estado y privados).
   Colores de la barra **sin ámbar**: 0–30 turquesa claro, 31–60 turquesa medio, 61–90 turquesa oscuro, más de 90
   coral (Sebastián preguntó qué significaba el ámbar; quedó solo para «atención»).
3. **Tarjetas por cliente, no por factura**, 3 por fila, página de 9 (25.2): nombre (enlace a su ficha), una línea
   (cuántas facturas, contrato o crédito), etiqueta de tipo, monto que debe y días de la más antigua (coral si
   vencida). **Sin barra de antigüedad en la tarjeta** (la quitó Sebastián: confundía con la tira).
4. **Tira de las 5 fases en la entidad** (solo públicos y consorcios): Conformidad · Factura entregada · Devengado ·
   Girado · Pagado. **Lo hecho en turquesa claro y la fase en ejecución en turquesa intenso que parpadea suave**
   (palabras de Sebastián: «lo que ya se hizo el azul claro… lo que se está haciendo ese azul intenso pero que
   parpadee, como que está en ejecución»); lo que falta en gris. Debajo **solo** el nombre de la fase en curso y
   «paso N de 5» (los cinco nombres no caben). Si el cliente tiene varias facturas: «La más antigua · en curso: X» y
   una línea «+ N facturas …» con dónde van las demás. Sin animación si el equipo pide reducir movimiento.
5. **El siguiente paso en una frase**, con su color: verde (el dinero ya viene), **ámbar = atención, se está
   demorando**, coral (trabado o promesa incumplida), turquesa (promesa o paso al día), gris (todavía no vence). En
   privados la frase es de la gestión («Prometió pagar el viernes 18»). Botones: Registrar gestión · Estado de cuenta.
6. **Vista Por etapa:** columnas Por entregar la factura · En trámite en la entidad · Por vencer · Con promesa ·
   Vencido o trabado, con su cantidad y total, y una tarjeta chica por cliente.
7. **Ficha del cliente** (desde el nombre): miga hasta Cobranzas; nombre, tipo, RUC, si es agente de retención y el
   contacto; cifras Nos debe · Llegará a la cuenta (ya sin retención ni penalidad) · Cobrado este año · Paga en
   promedio en N días. **Facturas por cobrar** desplegables: fases con la fecha de cada una («en curso» la que
   parpadea), expediente SIAF con «Consultar en el MEF», requisitos entregados o que faltan, y **«De lo facturado a lo
   que llega»** (total − retención 3 % − penalidad… = llega). A la derecha, **Registrar gestión** y la **línea de
   tiempo de gestiones** (incluye los cambios que detecta la consulta al MEF).
8. **Registrar gestión con dos listas** (Sebastián: «que Lisset pueda agregar razones o acciones y que eso esté en una
   lista»): **Tipos de gestión** (Llamada, Correo, Visita, Promesa de pago, Reclamo) y **Motivos de no pago** (Trámite
   interno de la entidad, Falta un requisito, Sin presupuesto o sin saldo, Cambio de funcionario, Factura observada,
   Problema de liquidez). Botones de un toque, y al final de cada una **«+ Otra» / «+ Otro motivo»** que agrega a la
   lista sin salir. Viven en Directorio › Listas, grupo **Cobranza** (25.7). Si es promesa de pago, la fecha dice
   «Prometió pagar el»; si no, «Próximo paso el». El motivo queda guardado para medir después por qué pagan tarde.

## 10. Al bajar, los submódulos suben a la cabecera, a la altura del logo (en todo el sistema)

Sebastián, sobre 25.1 ya construido (MV-222): «me gusta que los submódulos se achaten quitando los logos cuando baje,
pero que se pongan arriba del todo, a la misma altura del logo… me refiero a todo el sistema». Confirmado con el
lienzo `lienzos/barra-proceso/BarraEnCabecera.dc.html`: «sí es eso, allí acomoda para que no se superponga al
buscador o los demás». **Reemplaza la franja pegada de 25.1.**

1. **Al bajar no hay segunda franja:** las cajas encogidas (solo el nombre, sin ícono, con el resaltado del submódulo
   en el que estás) pasan a la **misma fila de la cabecera**, entre el logo TECHQUK y el buscador. La cabecera queda
   fija y con su sombra; clic en un nombre lleva a ese submódulo.
2. **Al volver arriba del todo**, los nombres salen de la cabecera y vuelven las cajas grandes con su ícono (como hoy).
3. **Nunca se superponen** con el logo, el buscador, la campana ni el avatar. Si no caben, en este orden:
   a) el buscador se encoge a la lupa con «Ctrl K»;
   b) los nombres se parten en dos líneas dentro de su caja (alto fijo, letra no menor a 11 px);
   c) si aún no caben (pantalla angosta o proceso con muchos submódulos), quedan visibles el actual y los vecinos que
      entren, y el resto va a un botón «Más ▾» al final de la fila.
4. **En todos los procesos** (la barra es la misma pieza para todos), incluido Mien y Directorio. En el celular, la
   fila de nombres se desliza de lado en vez de partirse.

## 11. Entrar a una ficha con clic en cualquier parte de la tarjeta, y volver de forma clara (en todo el sistema)

Sebastián, sobre Cobranzas: «cualquier clic sobre la tarjeta debe redirigirte, y cuando esté ya en esa pestaña debe
haber una forma intuitiva de volver». Lienzos actualizados en `lienzos/cobranzas/`.

1. **Toda la tarjeta abre la ficha**, no solo el nombre: al pasar el mouse se levanta un poco, el borde toma el color
   del área y el cursor es la mano. Los botones de adentro (Registrar gestión, Estado de cuenta…) hacen lo suyo y no
   abren la ficha (un botón nunca va dentro de un enlace: la tarjeta se arma con el enlace en su cuerpo y los botones
   fuera, o con el clic que se detiene en el botón). Ctrl+clic la abre en otra pestaña del navegador.
2. **La ficha se abre en la misma pestaña**, no en una nueva.
3. **Volver:** arriba a la izquierda de la ficha, antes del título, un botón **«‹ Volver a <portada>»** (aquí «Volver
   a Cobranzas»). Lleva a la portada **como estaba**: los mismos filtros, la misma página y el mismo lugar de la lista
   (como ya hace la ficha de una campaña con `volver`). La miga sigue y la flecha «atrás» del navegador hace lo mismo.
4. **Ojo (Sebastián): no todas las tarjetas abren una página.** Algunas abren una **ventana al centro** (Herramientas,
   Líneas de solución, Categorías de herramienta y las demás que ya funcionan así). Para esas: el punto 1 vale igual
   (toda la tarjeta la abre), pero **no hay «Volver»**: la ventana se cierra con la X, con Esc o con clic afuera, y la
   portada queda tal cual debajo. Los puntos 2 y 3 son solo para las que abren una **ficha** (página propia).
5. **Para todo el sistema:** toda portada de tarjetas o filas que abre una ficha sigue estas tres reglas
   (Oportunidades, Proyectos, Marketing, Requerimientos, Órdenes, Herramientas, Almacén › Productos, Cobranzas…).
   Va a `docs/convenciones/interfaz.md`.

## 12. Ctrl + clic en un filtro: «todas menos esta» (en todo el sistema)

Sebastián: en un filtro de varias opciones (por ejemplo, Línea de solución), «presionando Control más clic, si es la
primera vez y ninguna otra opción está marcada, que no se marque lo que presionaste pero sí las otras; y si ya están
seleccionadas otras opciones, que solamente desmarque la opción seleccionada».

1. **Nada marcado + Ctrl+clic en una opción** → se marcan **todas las demás**, y esa queda sin marcar («todas menos
   esta»).
2. **Ya hay marcadas + Ctrl+clic en una marcada** → se desmarca **solo esa**; las demás siguen igual.
3. Ya hay marcadas + Ctrl+clic en una **no** marcada → se agrega. Sebastián: «ese mecanismo ya es conocido, ese es el
   que quiero». Es el de los segmentadores de Excel y Power BI: sin filtro es lo mismo que «todas», y **Ctrl+clic
   alterna solo esa opción** (la quita si está, la pone si no está). Los casos 1 y 2 salen de esa misma regla.
4. El clic normal no cambia. En Mac vale Cmd en lugar de Ctrl.
5. Para que se descubra: al pasar el mouse sobre una opción, un aviso chico «Ctrl + clic: todas menos esta». Si el
   resultado es «todas menos una», el encabezado del filtro lo dice («Línea: todas menos Cámaras»), con su «Limpiar».
6. **En todos los filtros de varias opciones del sistema**, en la columna izquierda de cada portada (Línea de
   solución, Estado, Tipo de cliente, Familia, Almacén…). No aplica a filtros de una sola opción (un rango de fechas,
   «Todos / Activos»).
