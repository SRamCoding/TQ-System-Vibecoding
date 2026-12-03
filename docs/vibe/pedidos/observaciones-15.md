# Observaciones 15 (decimoquinta tanda)

Pedido de Sebastián, desde el 2026-12-03. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Esc cierra cualquier cosa que se abrió

Hoy: al presionar algo, muchas veces aparece una «nube» (globo, menú, panel o ventana) que no se cierra con Esc.
Se quiere: en toda la app, Esc cierra lo último que se abrió, sea lo que sea: globos y nubes de ayuda o de detalle,
menús desplegables, el panel deslizante de una tarjeta, las ventanas de acciones (si no hay nada escrito sin guardar;
si lo hay, pregunta antes de descartar), el chat del asistente, el calendario y las herramientas del muelle, el
buscador, la campana, los selectores y el menú del usuario.
- Una capa por vez: si hay una nube encima de un panel, el primer Esc cierra la nube y el segundo el panel.
- El foco vuelve al botón o la tarjeta que lo abrió, para seguir con el teclado sin perderse.
- Una regla de la plataforma (un solo manejador en el núcleo que conoce la pila de lo abierto), no un arreglo pantalla
  por pantalla; lo que se construya después la cumple sola. Queda escrito en ARCHITECTURE.md.
Alcance: plataforma (núcleo, todas las pantallas).

## 2. «Mi agenda» tiene buscador

Hoy: la pantalla «Mi agenda» (Crm/Actividades/Filament/Pages/Agenda.php, la tabla de actividades con «Registrar
actividad» y «Programar las que faltan») no tiene buscador: solo un ícono de filtro escondido arriba a la derecha (con
«Ver: Pendientes / Lo hecho / Todo»). Con 12 vencidas y muchas más hechas, no hay cómo encontrar una actividad.
Se quiere:
- Buscador visible arriba de la tabla, que busca mientras se escribe (sin que importen tildes ni mayúsculas) en el
  asunto, lo que pasó (resultado), la oportunidad y la empresa o entidad relacionada. Lo encontrado se resalta.
- El filtro sale del ícono y pasa a chips al lado del buscador, con su cantidad: Pendientes · 15, Vencidas · 12, Hoy,
  Lo hecho, Todo; y chips por tipo (Llamada, Correo, Visita, Reunión…). Pendientes por defecto.
- La búsqueda y los chips se recuerdan al volver. Sin resultados: «No hay actividades con “…”» y el botón «Registrar
  actividad» con ese asunto ya puesto. Esc borra la búsqueda (punto 1).
- Lo mismo vale para el calendario de la agenda del muelle: un buscador arriba que, mientras hay texto, muestra la
  lista de resultados; clic en uno lleva a su día.
Alcance: ficha de actividades.

## 3. Abrir en otra pestaña: desde Mien siempre, en lo demás con Ctrl + clic

Se quiere:
- Desde Mien, todo lo que lleva a otra pantalla se abre en una pestaña nueva del navegador, por defecto: así Mien
  queda abierto como centro de control y la persona vuelve a él sin perder su lugar. Las acciones que se resuelven
  ahí mismo (Aprobar, Programar, el panel «De dónde sale») no abren nada: siguen en Mien.
- En el resto de la app, Ctrl + clic (Cmd + clic en Mac) y el clic con la rueda del mouse abren en otra pestaña
  cualquier cosa que lleve a otra pantalla: filas de tablas, tarjetas, cajas del inicio y de los procesos, enlaces
  del muelle, de la campana, del buscador y de los paneles. El clic normal sigue igual (misma pestaña).
- Para que funcione, todo lo que navega es un enlace de verdad (<a href>, con wire:navigate si se quiere) y no un
  clic por JavaScript o Livewire que cambia de página; y en las tarjetas que se abren en panel con un clic y van a su
  ficha con doble clic, Ctrl + clic abre la ficha en otra pestaña.
- Regla de la plataforma, escrita en ARCHITECTURE.md, para lo que se construya después.
Alcance: plataforma (núcleo, todas las pantallas) y Mien.

## 4. El globo de Mien: solo los números

Hoy: el globo que se abre al presionar la estrella de la barra lateral (GloboMien, MV-052) lista todos los
pendientes agrupados, con «Ver todos» por grupo: es una segunda Mien en chiquito y se vuelve largo.
Se quiere: una vista previa corta, que se lee en un segundo:
- Arriba, el número de pendientes para hoy, grande, con su anillo dorado del avance del día (el mismo de Mien):
  «5 pendientes para hoy · 2 urgentes» (urgentes en coral; si no hay, «Nada pendiente para hoy» con la carita
  contenta).
- Debajo, las cuatro cifras importantes de su rol (las de «Cómo va lo tuyo» en Mien, en 2 × 2 pequeñas, con sus
  colores), sin listas.
- Al pie, «Abrir Mien». Clic en el número de pendientes o en una cifra abre Mien en ese bloque (o el panel «De dónde
  sale» de esa cifra). Ctrl + clic, en otra pestaña (punto 3).
- Se mantienen: la puntita que señala la estrella, clic afuera y Esc para cerrar, y que los números salgan del mismo
  registro de pendientes y las mismas cifras de Mien (nunca distintos).
Alcance: ficha de Mien (núcleo).

## 5. Anclar Mien: la lista del día al costado mientras se navega

Se quiere: poder anclar los pendientes de Mien a un costado de la pantalla, como pantalla compartida, y seguir
navegando por los demás módulos con la lista siempre a la vista, uno debajo del otro, como una lista de tareas del
día.
- Cómo se ancla: botón «Anclar» (ícono de chincheta) en Mien y en el globo de Mien. Se abre una columna angosta a la
  derecha (≈320 px; se puede ensanchar arrastrando el borde) y el resto de la app se acomoda a su izquierda: no tapa
  nada. Queda anclada al cambiar de módulo y al recargar, hasta que la persona la desancle. Se puede plegar a una tira
  delgada con el número de pendientes y el anillo, y desplegar con un clic.
- Qué muestra: arriba, el anillo dorado del día y «3 de 7 hechos»; debajo, los pendientes de hoy uno debajo del otro,
  en el mismo orden y grupos de «Para hoy» (Urgente, Esta semana, Para saber), cada uno con una casilla, su ícono de
  módulo y su frase corta.
- Se marca de dos formas:
  - Solo: cuando el pendiente se resuelve en su módulo (se aprobó, se programó, se cerró el tareo), la casilla se
    marca sola al instante, la línea se tacha con una animación corta, el anillo avanza y baja a «Hechos hoy» al
    final de la lista.
  - A mano: la persona marca la casilla (por ejemplo, algo que resolvió fuera del sistema, como una llamada). Queda
    tachado con una manito («marcado por ti»). Decidido por Sebastián: si el sistema todavía lo ve pendiente, al día
    siguiente vuelve a aparecer con la nota «Lo marcaste, pero sigue pendiente en Finanzas» (para que nada se
    pierda); desmarcar lo devuelve en el momento.
- Clic en un pendiente: abre su pantalla en el lado grande (la columna sigue anclada) y lo resalta en la lista
  («estás aquí»). Su acción rápida (Aprobar, Programar) también se puede hacer desde la columna.
- Al día: lo nuevo que llega mientras está anclada entra con un destello suave arriba de su grupo; nada se omite (el
  mismo registro de pendientes de Mien).
- En pantallas angostas (menos de ≈1200 px), anclada se vuelve un panel que se abre y cierra desde la estrella, por
  encima de la página. Esc no la desancla (solo cierra lo que esté abierto encima).
Alcance: ficha de Mien y plataforma (la columna vive en el diseño general de la app, no en una pantalla).

## 6. Paginar por grupo en Mien, y que cambiar de página recargue solo esa parte (en todo el sistema)

Hoy: en Mien, «Para hoy» muestra la lista entera de cada grupo (Urgente, Esta semana, Para saber), y se vuelve
larga. Y en la app, al cambiar de página, de filtro o de pestaña dentro de una pantalla, se ve la animación de carga
de toda la página, como si se recargara entera.
Se quiere:
- Cada grupo de Mien con sus páginas: muestra 5 por grupo y, al pie de cada uno, «1–5 de 12» con flechas ‹ › (o
  puntitos si son pocas páginas). El título del grupo sigue mostrando el total («URGENTE · 12»), para que nada se
  pierda de vista aunque esté en otra página. Lo mismo en la columna anclada (punto 5).
- Solo cambia esa parte: al pasar de página en un grupo, solo ese grupo se actualiza, con una transición suave dentro
  de su caja (las filas salen y entran deslizándose); la cabecera, el anillo, los otros grupos y las cifras no se
  mueven ni parpadean, y la página no salta de posición.
- Regla para todo el sistema: paginar, filtrar con chips, buscar, cambiar de pestaña interna, ordenar o abrir un
  panel actualiza solo la parte que cambia (la tabla, la lista o el bloque), nunca la página entera: sin la animación
  de carga general, sin perder la posición del scroll ni lo escrito en otros campos. Mientras carga, un indicador
  chico en esa parte (las filas en gris tenue o una línea fina arriba de la caja), no en toda la pantalla. La
  animación de carga general queda solo para cambiar de pantalla. Escrito en ARCHITECTURE.md.
Alcance: Mien y plataforma (todas las pantallas).

## 7. El buscador de arriba (al lado de la campana) busca de verdad

Hoy: el buscador general de la barra de arriba casi no encuentra nada: es la búsqueda global de Filament y solo un
recurso la tiene configurada (PartyResource, por razón social); la mayoría de las pantallas son páginas propias y no
entran.
Se quiere: que sea la forma más rápida de llegar a cualquier cosa:
- Qué encuentra (según los permisos de cada persona): proyectos (código, nombre), contratos, oportunidades y
  cotizaciones (código, nombre, entidad), convocatorias del SEACE (nomenclatura, objeto), personas y empresas (razón
  social, RUC, DNI), productos (código, descripción), requerimientos y órdenes (número), facturas de proveedor y
  emitidas (serie-número, RUC), colaboradores (nombre, DNI), actividades de la agenda, subcontratos, fondos, tickets;
  y también pantallas («planilla», «tareo», «flujo de caja») y acciones («registrar factura», «pedir personal»).
- Cómo se ve: al hacer clic o con Ctrl + K (o «/») se abre una ventana centrada con el campo grande; busca mientras se
  escribe (sin que importen tildes ni mayúsculas, tolerando errores chicos de tipeo), resultados agrupados por tipo
  con su ícono, el texto encontrado resaltado y un dato de contexto («PRY-2026-0001 · Red de datos · en ejecución»).
  Máximo 5 por grupo con «Ver todos». Vacío: las búsquedas y los registros recientes de la persona.
- Teclado: flechas para moverse, Enter abre, Ctrl + Enter en otra pestaña (punto 3), Esc cierra (punto 1).
- Rápido: resultados en menos de medio segundo; si hace falta, un índice de búsqueda por tipo que cada módulo llena
  (cada módulo declara qué se busca de lo suyo, como con los pendientes de Mien). Regla: todo módulo nuevo registra lo
  suyo en el buscador; escrito en ARCHITECTURE.md.
Datos de demo: que buscar «gore», «20481», «cámaras», «planilla» y «registrar» devuelva resultados de varios tipos.
Alcance: plataforma (núcleo) y todos los módulos.

## 8. Mien: la frase de la cabecera con sangría y lo resaltado en azul

Hoy: en la cabecera de Mien, la frase «Te quedan 5 cosas para hoy. Empieza por…» empieza al mismo nivel que el
saludo, y lo resaltado va en negrita del color del texto.
Se quiere:
- La frase con sangría: empieza un poco más a la derecha que el saludo (≈1.25 rem), para que se lea como lo que
  sigue al saludo y no como otro título.
- Lo resaltado en azul (el azul principal de la app, primary-600; primary-400 en oscuro), en semibold: el número de
  pendientes («5 cosas») y lo que hay que hacer primero («la aprobación de Ronal»). El resto de la frase sigue en gris
  suave. Lo mismo en el globo de Mien (punto 4) donde aplique.
Alcance: ficha de Mien.

## 9. Mien: «Tu día» con el cielo de la hora y el clima

Se quiere: la tarjeta de la línea del día de Mien (la barra de 8:00 a 19:00 con las citas) sigue siendo una línea de
tiempo recta, pero con ambiente: su fondo es solo el cielo (sin paisaje: ni dunas, ni ciudad, ni montañas), que
cambia según la hora real, el clima real y la ciudad de la persona (la de su sede; Chiclayo por defecto).
- La hora pinta el cielo y mueve el astro, según la hora real de salida y puesta del sol de la ciudad (la da el mismo
  servicio de clima), no con horas fijas: amanecer (≈30 min alrededor de la salida) durazno y rosado; mañana celeste
  claro y suave; mediodía celeste intenso con el sol alto; tarde celeste que se va calentando; atardecer (≈30 min
  alrededor de la puesta) naranja y durazno; noche azul oscuro con luna y estrellas. Ojo: en la mañana el cielo no es
  rojizo (en Chiclayo el sol sale cerca de las 5:50; a las 8:40 ya es celeste). Colores planos en dos franjas (arriba
  más intenso, abajo más claro), con transición suave entre momentos. El sol tiene un halo que late despacio y sigue
  un arco suave por la tarjeta según la hora (sale por la izquierda a la hora de salida, se pone por la derecha).
- El clima cambia el cielo: soleado, cielo limpio con pocas nubes; nublado, cielo gris y nubes que pasan lento;
  llovizna o lluvia, gotas finas que caen y el sol apagado. Arriba a la izquierda, en una pastilla semitransparente:
  «Tu día · Chiclayo · 12:32 · 28° · soleado».
- Encima del cielo, la línea de tiempo: franja clara abajo con la barra de 8 a 19 h, lo transcurrido en dorado, la
  marca «ahora» que avanza sola y las citas como puntos, todos en un solo color, el dorado de Mien: hecha, círculo
  dorado lleno; pendiente, solo el borde dorado (vacío); la próxima, igual que las pendientes pero un poco más grande
  y con un pulso suave. Lo que dice si está hecha es lleno o vacío, no el color. Al marcar una cita como hecha, su
  círculo se llena con una animación corta. Debajo, las citas en casillas (hora y nombre corto), con la próxima
  destacada y el mismo criterio de color (sin verde ni azul); clic abre su detalle.
- De dónde sale el clima: un servicio gratuito de pronóstico sin clave (por ejemplo, Open-Meteo), consultado desde el
  servidor cada 30 minutos por ciudad de sede y guardado en caché. Si no responde, la tarjeta usa solo la hora, sin
  mensaje de error. La ciudad, en la sede de la persona (configurable).
- Movimiento suave y discreto (nubes lentas, gotas finas); con movimiento reducido, cielo quieto. Que se lea bien en
  claro y oscuro (el texto siempre sobre la franja o la pastilla clara).
- Antes de construir, un lienzo con botones para ver los seis momentos (amanecer, mañana, mediodía, tarde, atardecer,
  noche) y los tres climas (soleado, nublado, llovizna), para que Sebastián lo valide.
Alcance: ficha de Mien y plataforma (servicio de clima por sede).

## 10. Mien: cifras sin dorado y «A vigilar» que se entienda

Hoy (MV-126): en «Cómo va lo tuyo» algunas cifras salen en dorado (por ejemplo «Margen ponderado −14.9 %», que es una
pérdida y debería alarmar) y cada tarjeta lleva «De dónde sale →» en dorado: ruido. En «A vigilar», las barras no se
entienden: en las partidas, una rayita blanca sin nombre marca el 100 % presupuestado; en los subcontratos, dos
barras sin rótulo con la explicación en letra chica abajo.
Se quiere:
- El color de una cifra dice si está bien o mal, nunca es adorno. Cifras en el color normal del texto; coral si es
  mala (margen negativo, partida excedida), ámbar si es de cuidado (penalidad en riesgo, por cobrar a más de 60 días);
  y la nota de abajo dice por qué en el mismo color («perdiendo sobre lo vendido»). Una cifra mala lleva además el
  borde de su tarjeta en coral suave. El dorado nunca va en cifras ni en textos: queda solo para el anillo, la marca
  «ahora», los botones urgentes y la píldora del rol.
- Sin «De dónde sale →» en cada tarjeta: toda la tarjeta se puede tocar (cursor de mano y borde que se marca al
  pasar) y una sola nota chica abajo del bloque: «Toca una cifra para ver de dónde sale».
- «A vigilar» en frases, sin barras que haya que descifrar:
  - Partida excedida: nombre corto y proyecto en negrita; debajo «Gastó S/ 882,244 · presupuesto S/ 161,650»; a la
    derecha una etiqueta coral con cuánto se pasó, en palabras simples («+38 %», o «5.5 veces» cuando pasa del doble).
    Sin barra.
  - Subcontrato que se paga antes de cobrar: nombre en negrita, etiqueta ámbar «pagas antes de cobrar», y dos barras
    con su rótulo adentro: «Le pagaste 75 %» y «Cobraste 41 %», una debajo de la otra, para que se vea la diferencia
    sin leer letra chica.
  - Lo mismo para las demás alertas: siempre una frase que se entienda sola y, si hay barra, con su nombre adentro.
Alcance: ficha de Mien.
