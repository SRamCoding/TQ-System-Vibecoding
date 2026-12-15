# Observaciones 22 (vigésima segunda tanda)

Pedido de Sebastián, desde el 2026-12-14. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Catálogo de productos: una tarjeta por familia y su ventana al centro

Lienzo: `lienzos/catalogo-familias/` (`Main.dc.html` y `Ventana.dc.html`; la tarjeta es la «A · Resumen» de
`Tarjetas.dc.html`).

Hoy: `/catalogo` es una tabla larga agrupada por familia (Código, Descripción, Und, Precio, Margen obj., Cód. Estado),
con los filtros «Familia» y «Ver» en selectores y el botón «Familias» que abre el árbol en un panel (MV-172). Sebastián
no veía para qué servían las familias: hoy solo ordenan y filtran la lista. A primera vista sobran columnas («und» en
casi todas las filas, el número largo del código del Estado) y falta lo que más pesa al cotizar: desde cuándo rige
el precio.

Se quiere (reemplaza la tabla y el selector «Familia» de MV-172; la gestión de familias sigue, pero cambia de lugar):
1. **Portada en tarjetas, una por familia de primer nivel**, en dos columnas, **sin ícono** (las familias se crean a
   cada rato). Cada tarjeta: el nombre; «N subfamilias»; a la derecha, los ítems activos (suma los de sus
   subfamilias) con «ítems activos» debajo; los nombres de sus subfamilias en una línea («Impresión · Computadoras ·
   Servidores», las desactivadas con «(desactivada)»); y sus avisos sumados, en texto de color: «2 sin precio» en
   coral, «2 precios viejos» y «1 sin código del Estado» en ámbar. Sin avisos: «Todo completo» en verde. Todas las
   tarjetas miden lo mismo. Paginación de MV-191 («Mostrando 1–6 de 6 familias»).
2. **Cifras arriba** (estilo MV-171, cada una con su «De dónde sale» de MV-173, que lista los ítems): Ítems activos
   (35 · «en 6 familias»), Sin precio (6, coral), Precio de más de 90 días (ámbar), Sin código del Estado (8, ámbar,
   sin contar servicios) y Descontinuados (2). Reemplazan al selector «Ver».
3. **Chips** sobre las tarjetas: «Todas · N», «Con avisos · N», «Desactivadas · N» (las familias desactivadas solo se
   ven con este chip). Buscador «Buscar un producto o una familia»: con texto, la portada deja las tarjetas y muestra
   los productos que coinciden (de cualquier familia) como los renglones de la ventana, más las familias cuyo nombre
   coincide. El buscador de arriba (Ctrl K) sigue encontrando productos.
4. **Al presionar una tarjeta, se abre una ventana al centro** (fondo desenfocado, como 8.7; encabezado y pie opacos,
   MV-182), no un panel del costado:
   - Encabezado: nombre de la familia; «3 subfamilias · 8 ítems activos · 2 sin precio · 2 precios viejos · 1 sin
     código del Estado» con los colores de arriba; cerrar.
   - Chips de subfamilias con su cantidad: «Todas · 8», «Impresión · 2», «Computadoras · 3», «Servidores · 3», y un
     buscador solo de esa familia.
   - Los productos, en renglones: descripción; debajo, en gris, marca y modelo · subfamilia · código; «Precio · desde»
     (el monto y debajo «hace 45 días», en ámbar si pasa de 90; «sin precio» en coral); margen objetivo; y su aviso
     («Sin precio», «Precio viejo», «Sin código del Estado»). Sin columna «Und» ni el número del código del Estado:
     eso queda en la ficha del ítem. Orden por urgencia: primero sin precio, luego los de precio viejo (el más viejo
     primero), luego el resto del precio más viejo al más nuevo. Al presionar un producto se abre su ficha
     (`/catalogo/{id}`), como hoy. Los descontinuados no salen aquí (se ven desde la cifra «Descontinuados»).
   - Pie: «Renombrar familia», «+ Subfamilia» y, a la derecha, «+ Nuevo ítem en Cómputo», que abre el alta con la
     familia ya elegida.
5. **Botonera de la portada:** «Carga masiva de precios», «+ Nueva familia» (reemplaza al botón «Familias» y su panel)
   y «+ Nuevo ítem». «Crear subfamilia» desde el formulario del ítem (MV-172) se queda.
6. Las reglas de MV-172 siguen iguales: dos niveles, nombre sin repetir entre hermanas, una familia con ítems no se
   borra sino que se desactiva, sin subfamilias bajo una familia desactivada.

Reglas con números: un precio es «viejo» cuando su «vigente desde» tiene más de 90 días a la fecha de hoy (el
precio vigente; un ítem sin precio no cuenta como viejo). Los avisos de una familia suman los de sus subfamilias y
salen del mismo cálculo que las cifras de arriba.

Datos de demo que deben verse: los 35 ítems activos repartidos en sus familias; al menos una familia con «Todo
completo», una con precios viejos (por ejemplo, el servidor de rack 2U a S/ 18,400.00 desde hace 150 días y la
computadora con monitor de 22" a S/ 2,150.00 desde hace 120 días), y una familia desactivada para el chip. Si hacen
falta familias para llenar el tablero, se pueden sumar «Servicios» (Instalación, Mantenimiento) y «Control de acceso»
(Lectores biométricos, Cerraduras), como en el lienzo.

Supuestos a confirmar (los eligió la analista; Sebastián aprobó el lienzo): el plazo de 90 días; que el botón
«Familias» desaparezca y la gestión pase a la ventana (lo que el panel hacía y la ventana no muestra, como
desactivar, reactivar, borrar u ordenar subfamilias, va en un menú «⋯» del pie de la ventana); que las tarjetas sigan
el orden de las familias (MV-172) y no un orden por urgencia.

Alcance: ficha (`r1-familias-catalogo.md`, sube de versión, y `t1-catalogo.md`).

## 2. Contratos y Subcontratos: un estilo propio de hoja, sus avisos en cintas y los filtros a la izquierda

Lienzo: `lienzos/contratos-cintas/` (manda `ContratosE.dc.html`, la página completa, con la tarjeta `TarjetaE.dc.html`:
la «E · La hoja del contrato» de `Estilos.dc.html`). De `Main.dc.html` y `Subcontratos.dc.html` valen solo los avisos y
sus colores; `Contratos.dc.html` (la «C» con ícono) y las demás quedaron descartadas.

Hoy: MV-174 dejó a Contratos y Subcontratos sin cintas porque sus tarjetas no tienen portada; sus avisos solo se ven
como texto en coral dentro de la tarjeta («100.0 % · vencido hace 32 días»). La tarjeta de contrato se parece a las
demás del sistema y los filtros van en chips arriba.

Se quiere:
1. **La tarjeta de contrato tiene un estilo único, que se reconoce como contrato** (no se usa en otras pantallas):
   una hoja con la esquina de arriba a la derecha doblada y bordes casi rectos, en un gris un poco más claro que las
   demás tarjetas y con sombra de papel. Arriba, un **membrete** separado por una línea punteada: el código
   («CONTR-2026-0003») en letra de documento (serif), debajo el número de la entidad y el estado en su color. Al pie,
   una **línea de firma** con «Firmado el 02/09/2026» («Sin firmar» en el borrador) y, a la derecha, la carta fianza
   con su punto de color. En medio, lo de hoy: cliente, objeto, monto grande con la línea de solución en gris a la
   derecha, plazo, avance, hitos con la marca de «hoy» y penalidad. El borrador conserva «Completar y activar». Sin
   ícono de línea en la tarjeta.
2. **Avisos en cintas** (pieza única de MV-174, mismas reglas de una, dos o tres cintas y «+N MÁS»), que cruzan la
   mitad derecha del membrete como un sello, sin tapar el código: PLAZO VENCIDO / VENCIDO y CON PENALIDAD / PENALIDAD
   en coral; ATRASADO (avance más de 10 puntos detrás del plazo) en ámbar; FIANZA POR VENCER / FIANZA en ámbar a 60
   días o menos y en coral a 30 días o menos o vencida. Borrador, al día y culminado, sin cinta.
3. **Filtros en una columna vertical a la izquierda** (como Proyectos), con casillas y la cantidad de cada opción,
   y «Limpiar» arriba: Estado (Por completar, Vigentes, Culminados, Anulados; por defecto marcados los tres primeros),
   Avisos (Plazo vencido y Con penalidad con punto coral; Atrasados y Fianza por vencer con punto ámbar), Línea de
   solución, Cliente (los primeros y «Ver los N clientes») y Año (del punto 21.2). A la derecha, arriba de las
   tarjetas, el buscador y el orden (Urgencia por defecto). Reemplaza a los chips y selectores de arriba. Las cifras,
   las vistas «Contratos · Calendario de vencimientos» y los grupos «Por completar / En curso / Culminados» siguen.
4. **Subcontratos: «la hoja engrapada a su contrato»** (la «H» de `SubEstilos.dc.html`, que manda para Subcontratos):
   de la misma familia que la hoja del contrato, con **tres esquinas dobladas** (arriba a la derecha, abajo a la
   derecha y abajo a la izquierda; solo la de arriba a la izquierda queda redondeada). Arriba, un **gancho (clip)** de
   unos 36 px que sobresale del borde, y a su lado una etiqueta resaltada (fondo turquesa oscuro, borde turquesa):
   «Depende de **CONTR-2026-0001** ›», con el código en blanco y negrita; al presionarla abre la hoja de ese contrato.
   Membrete con el código (SUBCONTR, punto 4) en letra de documento y el estado; las cintas lo cruzan en su mitad
   derecha: LE PAGAS DE MÁS / PAGAS DE MÁS en coral; POR APROBAR y POR PAGAR en ámbar. Debajo, lo de hoy:
   subcontratista, objeto, monto con el proyecto en gris, la barra apilada del dinero, su leyenda y la alarma («le
   pagas 75 %, cobraste 60 %»), y al pie el adelanto por amortizar y lo retenido. El avatar del subcontratista no va.
   - **El porcentaje pagado, a primera vista** (Sebastián: «este dato es muy útil ver a primera vista»): **reemplaza
     al avatar con las iniciales del subcontratista**. En su lugar va un recuadro (unos 64 × 56 px, turquesa oscuro)
     con «45 %» en grande (letra de documento, turquesa) y «PAGADO» chico debajo, a la izquierda del subcontratista y
     del objeto. Sale del mismo cálculo que la barra (pagado / monto del subcontrato).
   - **La barra del dinero va en capas, no en tramos pegados:** atrás, una capa blanca semitransparente (blanco al
     45 % en modo oscuro; gris carbón semitransparente en modo claro) que llega hasta lo presentado (pagado + por
     pagar + por aprobar, 75 % en el ejemplo); encima, el turquesa oscuro hasta lo aprobado (55 %) y, encima de todo,
     el turquesa claro de lo pagado (45 %), cada capa con el extremo redondeado y una sombra suave a la derecha para
     que se note que está delante. Así «por aprobar» se ve como lo que asoma detrás. Reemplaza el ámbar de ese tramo.
   - **Un clic en la tarjeta abre la ficha completa en una ventana al centro de la pantalla** (Sebastián: «que el
     panel deslizante no se abra cuando se presione, sino la ficha completa en medio de todo»): sin panel deslizante
     y sin doble clic. La ventana se abre sobre la lista, con lo de atrás desenfocado (como 8.7), y se cierra con «×»
     o con Esc; su dirección cambia (`/subcontratos/{id}`) para poder compartirla y volver con «atrás». El panel de
     `PanelSub.dc.html` queda descartado; lo que tenía está todo en la ficha.
   - **La ficha completa es una hoja grande** (`FichaSub.dc.html`), abierta en la ventana al centro, con las mismas tres
     esquinas dobladas y el clip con «Depende de CONTR-2026-0001 · <objeto del contrato> ›». Arriba de la hoja, el
     cierre «×» y los botones (Valorización del subcontratista · Liberar retención, apagado hasta el 100 % · ⋯). Membrete:
     código grande en letra de documento, estado, fecha de firma y plazo, y las cintas a la derecha. Luego: el recuadro
     «45 % PAGADO» con el subcontratista (RUC y contacto), el objeto, el proyecto, el adelanto y la retención pactados
     y el monto a la derecha; la barra en capas y seis cifras debajo (Pagado, Por pagar, Por aprobar, Por ejecutar,
     Adelanto por amortizar, Retenido por devolver), cada una con su «De dónde sale»; la alarma en caja coral que dice
     en qué partidas está la diferencia; **Valorizaciones** como línea de pasos (V-01 a V-04: periodo, avance,
     valorizado, neto y estado; pagada en turquesa, aprobada por pagar en turquesa oscuro, por aprobar en ámbar); y
     **Alcance por partida**: cada partida con su barra de lo que se le pagó al subcontratista y una rayita coral de lo
     que se le cobró al cliente en esa partida, con el texto «le pagas 100 %, cobraste 80 %» a la derecha.
   - Números de la demo, que cuadran entre tarjeta, panel y ficha: monto S/ 84,600.00; V-01 15 % (S/ 12,690.00, neto
     S/ 11,421.00, pagada), V-02 30 % (S/ 25,380.00, neto S/ 22,842.00, pagada), V-03 10 % (S/ 8,460.00, neto
     S/ 7,614.00, aprobada por pagar), V-04 20 % (S/ 16,920.00, neto S/ 15,228.00, por aprobar); adelanto 10 % y
     retención 5 % por valorización (adelanto por amortizar S/ 6,133.50; retenido S/ 2,326.50); partidas Canalizaciones
     S/ 32,400.00 (pagado 100 %, cobrado 80 %), Tendido de cable UTP Cat 6 S/ 38,700.00 (80 % / 62 %), Certificación de
     puntos S/ 13,500.00 (0 %). En el panel, la valorización por aprobar es la V-04.
   - La página de Subcontratos lleva también los **filtros en una columna vertical a la izquierda**, con casillas y
     cantidades (Estado; Avisos con su punto de color; Proyecto; Contrato; Subcontratista; Año), y a la derecha el
     buscador y el orden por urgencia; reemplaza a los chips de arriba. La bandeja «Por aprobar» y las cifras siguen.
5. **Contratos hace lo mismo** (Sebastián: «sí, en contratos también»): un clic en la hoja del contrato abre su ficha
   completa en una ventana al centro de la pantalla, con lo de atrás desenfocado; sin panel deslizante y sin doble
   clic. Se cierra con «×» o Esc y la dirección cambia (`/contratos/{id}`). Los botones que estaban en el panel
   (Aplicar penalidad, Registrar adenda, Registrar garantía) pasan a la ficha. La ficha del contrato conserva lo que
   tiene hoy, con el estilo de hoja (membrete con el código en letra de documento, cintas, línea de firma) para que
   combine con la tarjeta; si falta algo para verse como hoja, la sesión lo resuelve igual que en `FichaSub.dc.html`.
6. Regla para `docs/convenciones/interfaz.md`: la tarjeta de contrato es «la hoja»; sus avisos van en cinta sobre el
   membrete.

Datos de demo que deben verse: Clínica del Norte con VENCIDO y PENALIDAD, Plaza de Armas con VENCIDO y ATRASADO, la
universidad con FIANZA POR VENCER sola (texto completo), el del Gobierno Regional al día sin cinta, el borrador sin
cinta y dos culminados (uno a tiempo y uno con penalidad aplicada), cada uno con su fecha de firma.

Supuestos a confirmar: los avisos y colores de la lista (los propuso la analista); los grupos de filtros de Subcontratos.

Alcance: cruza módulos (Contratos, Subcontratos y la pieza de cintas de Plataforma).

## 3. Líneas de solución: un catálogo amplio, cada línea con su ícono subido en SVG

Lienzo: `lienzos/contratos-cintas/` (`Lineas.dc.html` y `Editar.dc.html`).

Hoy: las líneas de solución son pocas (las de la demo: Videovigilancia, Redes, Software…) y no tienen ícono; el
punto 2 necesita un ícono por línea para la franja de Contratos y Subcontratos.

Se quiere:
1. **Catálogo amplio de líneas**, pensado para lo que un integrador tecnológico le vende al Estado en Perú, no solo
   lo que Techquk vende hoy. Propuesta inicial (Sebastián la valida en la pantalla): Videovigilancia, Control de
   acceso, Detección de incendios y alarmas, Redes y cableado, Telecomunicaciones y radio, Cómputo y servidores,
   Centro de datos, Energía (UPS y eléctrico), Audio y video, Software y sistemas, Mantenimiento y soporte,
   Consultoría. Cada línea se activa o desactiva: Techquk deja activas las que usa; las demás quedan listas. Siempre
   existe una línea genérica «Otra» para lo que no encaje. Las metas, filtros y selectores solo ofrecen las activas.
2. **Cada línea tiene su ícono, que se sube como archivo SVG** al crearla o editarla (campo «Ícono»), con vista
   previa al instante dentro del recuadro de la franja (punto 2), en grande y en chico. Reglas para que todos se vean
   parejos: el sistema lo muestra en un solo color (el turquesa del recuadro, en claro y oscuro), sin importar los
   colores con que venga; se ajusta al recuadro manteniendo su proporción; máximo 100 KB; solo SVG. Si se sube uno con
   relleno de color, se avisa en la vista previa que se verá en un solo color. Se puede reemplazar o quitar; sin
   ícono, la línea usa el genérico de contrato.
3. Los íconos de la demo vienen ya cargados (SVG de trazo, del mismo estilo) para que el catálogo se vea completo.
4. **[Idea, no pedida aún]** Cada línea podría enlazarse con los rubros del CUBSO (primeros dígitos del código del
   Estado) para sugerir la línea sola al crear un ítem o al llegar una convocatoria; queda para después si Sebastián
   lo quiere.

Supuestos a confirmar: la lista inicial de líneas; el tope de 100 KB; mostrar el ícono siempre en un solo color.
En el repo original, el SVG subido se limpia (sin scripts ni enlaces externos) antes de guardarlo: anotarlo como
atajo si aquí no se hace.

Alcance: cruza módulos (catálogo de líneas de solución en Plataforma; lo usan Oportunidades, Proyectos, Contratos,
Subcontratos, Metas del año y el Catálogo de productos).

## 4. Los subcontratos llevan la sigla SUBCONTR

Hoy: los subcontratos se numeran con la sigla SC (`ValorizacionesService`: `siguiente('subcontrato', new
FormatoNumeracion('SC'))`): «SC-2026-0001».

Se quiere: la sigla de los subcontratos es SUBCONTR: «SUBCONTR-2026-0001», con el mismo año y correlativo de hoy (igual
que CONTR en el punto 21.1). Los subcontratos que ya existen (demo) se renumeran conservando año y número, y se
actualiza todo lo que muestra o espera «SC-»: textos y avisos de Mien, búsquedas (Ctrl K), sembradores, fichas y
documentos (el ejemplo SC-2026-0001 de `t4-valorizaciones.md` pasa a SUBCONTR-2026-0001). Las demás siglas no cambian.

Alcance: ficha (`t4-valorizaciones.md`); toca Mien y el buscador.

## 5. Subcontratos: corregir, adenda, anular y culminar

Hoy: desde la ficha de un subcontrato solo se puede registrar la valorización del subcontratista, aprobarla y liberar
la retención (`t4-valorizaciones.md`). Si al crearlo se puso mal el objeto, el adelanto, la retención o el alcance, no
hay cómo corregirlo; si cambia el alcance, el monto no se puede ajustar; y no se puede anular ni culminar. Contratos sí
tiene adenda, estados y culminar.

Se quiere (misma lógica que el contrato: un documento vigente no se edita, cambia con una operación que queda en la
historia):
1. **Editar** mientras el subcontrato no tenga ninguna valorización: subcontratista, objeto, adelanto %, retención %
   y alcance (partidas y montos). Con la primera valorización, «Editar» desaparece.
2. **Adenda de subcontrato** (con valorizaciones): número correlativo, fecha, motivo (catálogo con «Otro»), y por
   partida del alcance sumar o quitar monto (o una partida nueva del árbol del proyecto). Cambia el monto vigente del
   subcontrato y lo comprometido de cada partida. Regla: una partida no puede quedar por debajo de lo ya valorizado en
   ella. La adenda se ve en la ficha (lista «Adendas», como en contratos) y la tarjeta muestra el monto vigente.
3. **Anular**, con motivo (catálogo con «Otro»), solo si no tiene ninguna valorización; libera lo comprometido en las
   partidas. Queda «Anulado» y se ve con el filtro de estado.
4. **Culminar**: con el 100 % aprobado; pasa a «Terminado» (como hoy al liberar la retención). Si aún tiene retención
   por devolver, la tarjeta lo sigue diciendo hasta liberarla.
5. Todas como acciones registradas con su permiso, y sus botones en la ficha (ventana al centro, punto 2): arriba,
   junto a «Valorización del subcontratista» y «Liberar retención»; «Editar», «Adenda», «Anular» y «Culminar» en el
   menú «⋯» según el estado.

Datos de demo que deben verse: un subcontrato sin valorizaciones (con «Editar» y «Anular»), uno con una adenda que sumó
una partida, y uno anulado.

Supuestos a confirmar: los motivos iniciales del catálogo (adenda: mayor alcance, menor alcance, cambio de partida;
anular: error de registro, el subcontratista desistió, se hará con personal propio).

Alcance: ficha (`t4-valorizaciones.md`); toca Presupuestos por lo comprometido en las partidas.

## 6. Pasar de un submódulo a otro deslizando dos dedos en el pad, en círculo

Hoy: dentro de un proceso (por ejemplo Gerencia de proyectos: Contratos · Proyectos · Subcontratos · Personal en
proyectos), para cambiar de submódulo hay que presionar su caja arriba. Deslizar dos dedos de lado en el pad de la
laptop no hace nada en la app (o el navegador lo toma como «atrás / adelante» de su historial).

Se quiere (palabras de Sebastián: «si con los dos dedos me voy a la derecha, que pase al submódulo de la derecha; si
me muevo a la izquierda, al de la izquierda; si no hay submódulo a la izquierda, que pase al del otro extremo, como un
círculo»):
1. En cualquier pantalla de un proceso (las once cajas de proceso, con sus submódulos arriba), un deslizamiento
   horizontal con dos dedos en el pad cambia al submódulo vecino: dedos a la derecha → el submódulo de la derecha;
   dedos a la izquierda → el de la izquierda. Es circular: desde el último, a la derecha vuelve al primero; desde el
   primero, a la izquierda va al último. Ejemplo en Gerencia de proyectos: Contratos ← izquierda ← Proyectos, y desde
   Contratos a la izquierda → Personal en proyectos.
2. Hace lo mismo que presionar la caja: cambia el contenido de abajo sin recargar, marca la caja elegida, cambia la
   dirección (URL) y el «atrás» del navegador funciona. El contenido entra deslizándose desde el lado hacia el que se
   va (sale por un lado, entra por el otro), rápido (unos 250 ms).
3. Para que no se dispare sin querer: un solo cambio por gesto (hay que soltar y volver a deslizar para el siguiente),
   con un umbral de recorrido horizontal (unos 120 px acumulados) y solo si el gesto es claramente más horizontal que
   vertical. No se dispara si el gesto empieza sobre algo que se desplaza de lado (una tabla ancha, un carrusel, un
   gráfico), dentro de un campo de texto, ni con una ventana al centro o un panel abiertos.
4. En esas pantallas se desactiva el «atrás / adelante» del navegador por gesto (para que no compita); el botón
   «atrás» y Alt+← siguen funcionando.
5. Una sola pieza para todos los procesos (en Plataforma, junto a la navegación de cajas), y regla en
   `docs/convenciones/interfaz.md`.

Supuestos a confirmar: el umbral (120 px) y la duración de la animación; que no aplique en pantallas táctiles (solo
pad y rueda horizontal del mouse). El navegador solo informa hacia dónde se desplaza el contenido, y eso depende de
si el pad tiene el «desplazamiento natural» (Windows) activado: se toma la configuración por defecto de Windows; si a
Sebastián le resulta al revés al probarlo, se invierte con un cambio.

Alcance: cruza módulos (navegación de procesos en Plataforma; aplica a todas las cajas de proceso).

## 7. Personal en proyectos: mirarlo desde el proyecto, no desde la persona

Lienzo: `lienzos/contratos-cintas/PersonalProyectos.dc.html` (vista Personas) y `PersonalTareo.dc.html` (vista Tareo).

Hoy: «Personal en proyectos › Asignación» (`/asignacion`) muestra una tarjeta por persona (foto, nombre, categoría,
habilitación, sus 4 semanas y asignado contra tareado) y tiene «Nuevo colaborador». Sebastián: «me da la sensación de
que es lo mismo que el módulo de RH» — y a primera vista lo es: Recursos humanos › Personal también es una tarjeta por
persona con foto, categoría y habilitación.

Se quiere: cada lado responde lo suyo. Recursos humanos, quién es cada persona (vista general de todas: ficha
laboral, habilitación, contrato, planilla; ahí se da de alta y se contrata). Personal en proyectos, quién está en cada
obra y cuánto le cuesta:
1. **Columna de filtros vertical a la izquierda** (como Contratos, Subcontratos y Proyectos), con «Limpiar» y un
   buscador de persona:
   - **Proyecto** (elección única): «Todos los proyectos» y cada proyecto con su código, su cantidad de personas y su
     aviso en texto de color: «N no cuadra» (coral), «empieza el dd/mm» (turquesa), «sin personal esta semana»
     (ámbar). Por defecto, los proyectos en ejecución (aunque no tengan a nadie) y los que empiezan en las próximas 4
     semanas con gente asignada.
   - **Semana** (esta y las tres siguientes; por defecto, esta), **Avisos** (no cuadra y habilitación incompleta con
     punto coral; sobreasignados y habilitación por vencer con punto ámbar), **Categoría** y **Estado del proyecto**
     (en ejecución y por empezar marcados; cerrados, para consultar el pasado, regla 21.2), con sus cantidades.
2. **Al elegir un proyecto, arriba su cabecera** (tarjeta con raya turquesa arriba): código, cliente y enlace a su
   contrato; nombre grande; jefe de proyecto, estado y línea; la semana y la barra del plazo; y cuatro cifras con su
   «De dónde sale»: personas esta semana, horas asignadas, tareado de la semana pasada (% de lo asignado, coral si
   alguien no cuadra, con «131 de 168 h · 1 no cuadra») y mano de obra del mes contra lo presupuestado. Con «Todos los
   proyectos», la cabecera resume la semana de todos.
3. **Debajo, las tarjetas de las personas de ese proyecto** (dos columnas, paginadas, MV-191): iniciales o foto,
   nombre, categoría · vínculo y la habilitación (verde, ámbar si vence pronto, coral si está incompleta con el
   motivo); a la derecha, en grande, el **% que dedica a este proyecto esta semana**; sus 4 semanas en barritas (coral
   si pasa de 100 %); y al pie, si está en otro proyecto («+ 50 % en Plaza de Armas») o «sin asignar», y la semana
   pasada «asignado 100 % · tareó 52 % · no cuadra» (MV-114). Al presionar una persona, abre su ficha en Recursos
   humanos (ventana al centro).
4. **«Nuevo colaborador» sale de aquí** (queda solo en Recursos humanos); el botón de la página es «+ Asignar
   persona» (con el proyecto elegido ya puesto).
5. **Las pestañas Asignación · Tareo pasan a ser un cambio de vista «Personas · Tareo» dentro de la misma pantalla,
   que conserva los filtros de la izquierda** (Sebastián eligió esto en vez de poner los días en cada tarjeta, «va a
   cargarse mucho»). Si se filtró Pabellón de ingeniería y Sem 51, al pasar a Tareo se ve la cuadrícula de esa semana
   de ese proyecto (una fila por persona, columnas por día y partida, editable y con su cierre, como hoy: MV-069,
   MV-070); con «Todos los proyectos», la de todos. La cabecera del proyecto se queda arriba en las dos vistas. El
   cambio de vista y los filtros van en la dirección (URL), así un enlace abre la misma vista filtrada. Las tarjetas
   de personas no muestran los días.
   En la vista Tareo: el botón de la página es «Cerrar semana N»; arriba de la cuadrícula, «Ver por Persona ·
   Partida» y el resumen «Semana 51 · abierta · tareado hasta hoy 58 h de 67 h esperadas · 1 sin horas hoy»; la columna
   de hoy resaltada; los días futuros en gris; en coral la celda de un día pasado en que la persona tareó menos de lo
   asignado (sumando todas sus partidas) y la persona con «sin horas hoy»; quien no tiene la habilitación completa,
   apagado con «No se tarea · SCTR vencido» (MV-116). Columnas: Persona, Partida, los 7 días, Total y Asignado.
6. Regla para `docs/convenciones/interfaz.md`: **los filtros verticales van siempre a la izquierda** en todo el
   sistema.

Datos de demo que deben verse: un proyecto con 5 personas y una que no cuadra y tiene la habilitación incompleta; una
persona repartida entre dos proyectos; un proyecto en ejecución sin personal esta semana; uno por empezar.

Alcance: cruza módulos (Personal en proyectos y Recursos humanos; regla de interfaz).
