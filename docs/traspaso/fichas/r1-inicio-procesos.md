# Ficha · El inicio por procesos

- **Estado:** en curso (ronda de cambios de Sebastián; espera su «así me gusta»)
- **Versión:** v62 (Shift + dos dedos o Shift + rueda de uno en uno, MV-257; v61: sin modo de prueba de gestos, MV-256; v60: clic izquierdo + dos dedos por rueda o arrastre y modo de prueba, MV-255; v59: arrastre vertical con el clic izquierdo, MV-254; v58: la ventana de módulos con Alt como el lienzo, MV-250 a MV-253; v57: el aviso al cambiar de módulo toma nombre, ícono y colores del registro de procesos (MV-248); v56: de uno en uno con el clic izquierdo + rueda, MV-249; v55: ventana de módulos con Alt, de uno en uno con el clic derecho y el aviso con el color de la franja, MV-248; v54: el gesto entre módulos sigue la mano y el touchpad se invierte desde el avatar, MV-247; v53: Alt + deslizar entre módulos da la vuelta, MV-246; v52: Alt + rueda cambia de módulo, MV-241; v51: Ctrl + clic en los filtros, MV-239; v50: toda la tarjeta abre lo suyo y «Volver» en las fichas, MV-238; v49: los submódulos encogidos suben a la cabecera, MV-237; v48: Directorio sin catálogo, MV-228; v47: Listas en una sola cuadrícula, MV-226; v46: la barra del proceso se encoge al bajar, MV-222; v45: página fija de 9 tarjetas o 20 filas, MV-221; v44: un solo techo y sin textos bajo el título, MV-219 y MV-220; v43: ícono de Recursos humanos, MV-208; v42: pasar de submódulo con dos dedos en el pad, en círculo, MV-198; v41: Reglas del negocio en una sola vista, con buscador y páginas, MV-192; v40: encabezado y pie de los paneles opacos, MV-182; v39: la franja Plataforma entera en índigo, también su caja del inicio, MV-166; v38: Sistema en índigo vivo, MV-165; v37: azul pizarra, MV-164; v36: cada módulo con el acento de su franja, MV-160; v35: la barra lateral siempre angosta y con flecha, MV-159; v34: Reglas del negocio en frases, MV-145)
- **Tramo de la ruta:** ronda de cambios 1 (reorganizar el sistema por procesos)
- **Fuentes del diseño:** las decisiones de Sebastián del 19 y 20 de noviembre (MV-016 a MV-035); el inicio de cajas de
  siempre (`docs/convenciones/interfaz.md`, «Inicio») y la pantalla de Catálogos para las cajas internas.

## Qué hace

El sistema se ve como el mapa de procesos de Techquk, no como sus módulos técnicos. El inicio, centrado, tiene la
ventana del saludo, el saludo, la frase y la estrella de Mien; debajo, cuatro franjas (Estratégicos, Misionales, De
Apoyo y Plataforma) con 11 cajas de proceso. Cada caja abre su proceso en la caja del medio: arriba, la frase del
proceso y sus cajas internas (las pantallas de siempre) como barra de navegación; debajo, el contenido de la caja
elegida. Cada persona ve solo los procesos en que puede abrir al menos una pantalla y ordena sus cajas a su gusto.

## Decisiones de Sebastián

- **MV-257** (cruza módulos) · Shift + dos dedos o Shift + rueda cambia de módulo de uno en uno, con las reglas del
  clic + rueda; sobre una tabla ancha la desplaza de lado y no cambia.
- **MV-256** (cruza módulos) · Sin modo de prueba de gestos: el umbral de 60 px queda como está (reemplaza esa parte
  de MV-255).
- **MV-255** (cruza módulos) · Clic izquierdo apretado + dos dedos se reconoce por rueda o por arrastre vertical
  (eventos de puntero); modo de prueba temporal `?gestos=prueba`.
- **MV-254** (cruza módulos) · El arrastre vertical con el clic izquierdo apretado (unos 60 px, casi sin moverse de
  lado) pasa un módulo, sin invertir y con vuelta; no sobre texto, campos, enlaces, botones, arrastrables ni barras de
  desplazamiento.
- **MV-250** (cruza módulos) · La ventana de módulos con Alt como el lienzo: islas por franja, el elegido abajo en
  grande, animaciones; datos del registro de procesos.
- **MV-251** (cruza módulos) · Con Alt presionado la ventana se queda y el ratón elige; soltar Alt o un clic entra;
  Esc cierra.
- **MV-252** (cruza módulos) · La ventana sigue el modo claro u oscuro; el elegido se ve igual en los dos.
- **MV-253** (cruza módulos) · ← → anterior o siguiente con vuelta; ↑ ↓ a la fila de arriba o abajo, al más cercano en
  la columna, con vuelta.
- **MV-249** (cruza módulos) · De uno en uno con el clic izquierdo presionado + rueda o dos dedos (reemplaza el clic
  derecho de MV-248); si hubo desplazamiento, al soltar ni selección ni clic.
- **MV-248** (cruza módulos) · Manda sobre MV-241, MV-246 y MV-247 donde se cruzan: de uno en uno con el clic derecho
  presionado + rueda o dos dedos (sin menú del clic derecho); Alt abre la ventana de módulos tipo Alt+Tab con los
  íconos originales en el color de su franja (rueda, dedos o flechas mueven la marca, soltar Alt va, Esc cancela); el
  aviso al cambiar lleva el color de la franja y el ícono. Colores e íconos salen del registro de procesos.
- **MV-247** (cruza módulos) · Alt + deslizar sigue la mano: hacia abajo, el módulo de abajo, con la rueda y con el
  touchpad (que se invierte porque con el desplazamiento natural llega al revés). Respaldo en el menú del avatar:
  «Gesto entre módulos con el touchpad: como mis dedos / al revés», por persona.
- **MV-246** (cruza módulos) · Alt + deslizar entre módulos da la vuelta: del último hacia abajo al primero y del
  primero hacia arriba al último. Reemplaza a MV-241 en ese punto; lo demás de MV-241 sigue vigente.
- **MV-241** (cruza módulos) · Alt + rueda o Alt + dos dedos arriba/abajo cambia al módulo siguiente o anterior de la
  barra lateral, uno por gesto, con vuelta (MV-246); no actúa en campos, ventanas, paneles ni listas que se desplazan; Ctrl +
  rueda sigue siendo zoom.
- **MV-239** (cruza módulos) · Ctrl + clic en una opción de un filtro de varias opciones la alterna sola (nada
  marcado = todas: deja todas menos esa); el clic normal no cambia; «Todas menos X» con «Limpiar» en el grupo.
- **MV-238** (cruza módulos) · Toda la tarjeta o fila abre lo suyo (los botones de adentro no); si es una ficha,
  misma pestaña y «‹ Volver a <portada>» que regresa con filtros, página y lugar; si es una ventana al centro, sin
  «Volver».
- **MV-237** (cruza módulos) · Reemplaza la franja de MV-222: al bajar, los nombres de los submódulos suben a la
  fila de la cabecera entre el logo y el buscador; si no caben, el buscador queda en la lupa, luego dos líneas,
  luego «Más ▾»; en el celular se deslizan de lado.
- **MV-228** (ficha `t3-compras`) · Directorio y catálogos queda con Personas y empresas · Listas · Organigrama.
- **MV-226** (ficha) · Directorio › Listas en una sola pantalla: buscador y todas las cajas por tema con su
  cantidad, motivos incluidos; sin columna izquierda.
- **MV-222** (cruza módulos) · Al bajar, las mismas cajas del proceso se encogen y quedan pegadas bajo la barra de
  arriba, solo con el nombre y con la actual resaltada; al subir vuelven a su tamaño.
- **MV-221** (cruza módulos) · Página fija: 9 tarjetas o 20 filas por página en todo el sistema, con el mismo pie;
  el número vive en un solo lugar.
- **MV-219** (cruza módulos) · Un solo techo: en portadas y listas, la columna de filtros, el buscador y los botones
  empiezan a la misma altura; los botones a la derecha del buscador, el principal relleno, los demás en contorno y
  el resto en «⋯».
- **MV-220** (cruza módulos) · Sin frases ni cuentas bajo el título de portadas y listas; las fichas conservan su
  línea de datos.
- **MV-208** (ficha) · Recursos humanos con ícono propio: un hombre y una mujer, uno al lado del otro (opción R1). Reemplaza la carita sonriente.

- **MV-198** (cruza módulos) · En cualquier pantalla de un proceso, deslizar dos dedos de lado en el pad pasa al
  submódulo vecino de la barra de cajas: dedos a la derecha, el de la derecha; a la izquierda, el de la izquierda; en
  círculo (del último vuelve al primero y del primero va al último). Hace lo mismo que presionar la caja y el contenido
  entra desde el lado hacia el que se va. Un cambio por gesto; el «atrás / adelante» del navegador por gesto se
  desactiva en esas pantallas.
- **MV-192** (ficha) · Reglas del negocio en una sola vista centrada, sin el menú de la izquierda: aviso chico solo si
  falta fijar algo del año (presupuesto de la empresa, metas) con enlace a su caja; buscador; chips por tema y, solo
  para quien administra el sistema, «Ver como tabla»; cada regla en su tarjeta con la frase grande, lo que afecta hoy y
  el último cambio al pie; cuatro por página. Reemplaza en esta pantalla las pestañas de MV-145 y el bloque «Lo que
  Gerencia fija cada año» de MV-152.
- **MV-166** (ficha) · La franja Plataforma deja de ser gris en todas partes: su caja del inicio, su título de franja, la barra lateral y el proceso Sistema van en el índigo de MV-165. Reemplaza el gris de Plataforma de MV-033.
- **MV-165** (ficha) · Sistema con más vida: acento índigo (entre el azul y el morado de la marca) en botones, pestañas, título, cajas del proceso e ícono activo; la franja de 4 px con los tres colores de la marca (turquesa → azul → morado). Reemplaza MV-164.
- **MV-164** (ficha) · En el módulo Sistema (franja Plataforma) el acento interno es una combinación de azul y gris: azul pizarra; el título y las cajas siguen en gris. Reemplaza para Plataforma el gris del acento de MV-160.
- **MV-160** (cruza módulos) · Cada módulo se viste con el color de su franja: dentro de una caja de una franja, su color es el acento de toda la pantalla (botón principal, pestaña activa, chips, enlaces, interruptores, foco, ícono activo, barras neutras) y la franja de 4 px va en sus tonos; sigue a la estación; no cambian verde, ámbar, rojo, texto, números ni fondos. AA verificado. Amplía MV-033.
- **MV-159** (cruza módulos) · Sin la opción «Barra de módulos» (interruptor, preferencia, acción). La flecha junto al logo solo muestra u oculta la barra lateral, siempre angosta con los íconos (el nombre al pasar el mouse); se recuerda por persona; una cuenta nueva empieza visible; en el celular, sin barra. Reemplaza MV-050.
- **MV-145** (cruza módulos) · Reglas del negocio en frases con sus valores en azul, por tema, con quién la cambió, el
  valor anterior, a cuánto afecta hoy, «Cambiar» con la vista previa de lo que cambia, e historial.
- **MV-094** (cruza módulos) · Toda pantalla usa las variables del ambiente y sus colores de estado con el toque leve del tinte; regla en interfaz.md.

- **MV-093** (cruza módulos) · Tema, preferencias de apariencia, orden de cajas, grupos de filtros, asistente y muelle se aplican al instante en todas las pestañas de la persona en ese navegador.

- **MV-088** (cruza módulos) · El asistente siempre encima de todo (única excepción): ni oscurecido, ni desenfocado, ni escondido; con un panel del costado se corre al otro lado.
- **MV-182** (cruza módulos) · El encabezado y el pie de todo panel y ventana con el fondo opaco del panel y una línea fina al desplazarse; nunca transparentes.
- **MV-086** (cruza módulos) · Paneles y ventanas sólidos; costado oscurece (42 %, 58 % en oscuro), medio desenfoca; el asistente se aparta o se esconde.

- **MV-085** (cruza módulos) · La caja queda elegida en cualquier pantalla de su módulo (lista, vistas, crear, editar, ficha, paneles).

- **MV-084** (cruza módulos) · Reordenar las cajas no recarga ni cambia la vista, los filtros, el panel ni el desplazamiento.

- **MV-075** (ficha) · El contenido de cada caja empieza justo bajo el nombre del proceso, con el respiro normal entre
  secciones; sin el espacio vacío grande (en todas las portadas).
- **MV-016** (cruza módulos) · Cuatro franjas y 11 cajas de proceso con sus cajas internas y nombres exactos;
  Reglas del negocio y Listas salen de Configuración.
- **MV-017** (cruza módulos) · Mien arriba, a lo ancho, y absorbe «Mi tablero».
- **MV-018** (ficha) · Las franjas se reparten solas en dos columnas de alto parecido; una vacía desaparece; en el
  celular, una columna.
- **MV-034** (ficha) · Todas las cajas de 9 × 7,5 rem, con el nombre en dos líneas como máximo.
- **MV-033** (cruza módulos) · Colores por franja: Misionales turquesa, Estratégicos azul noche, De Apoyo morado,
  Plataforma gris, el oro solo para Mien; en oscuro, cada una en su versión clara (reemplaza MV-019).
- **MV-032** (ficha) · Inicio centrado: ventana del saludo, saludo grande, frase, Mien como estrella sin caja.
- **MV-031** (ficha) · Postventa lleva su ícono propio: el rompecabezas armado con la flecha que sigue.
- **MV-030** (ficha) · Conseguir el negocio lleva su ícono propio: la montaña de dos picos con la bandera en la cima.
- **MV-029** (cruza módulos) · «Ejecutar proyecto», nunca «Ejecutar la obra»; nombres exactos; cada pantalla se
  titula como su caja; la franja Plataforma tiene una sola caja, Sistema, y las cuatro franjas llevan título.
- **MV-068** (cruza módulos) · Gerencia de proyectos: Contratos · Subcontratos · Proyectos · Personal asignado · Tareo; sin «Volver al orden original».
- **MV-065** (ficha) · Doble clic en la estrella de Mien de la barra lateral lleva a la página de Mien.
- **MV-062** (ficha) · El muelle se arrastra, se pega al borde más cercano y recuerda su lugar; por defecto, sobre el asistente.
- **MV-059** (cruza módulos) · Todos los colores siguen al ambiente: superficies del fondo, franjas con temperatura, vidrio.
- **MV-056** (ficha) · El logo de la caja Techquk y de la barra lateral va siempre en el azul de Estratégicos.
- **MV-054** (ficha) · Gerencia de proyectos lleva su ícono propio: reloj, moneda y barras.
- **MV-053** (ficha) · La caja Techquk lleva el logo de Techquk con su nombre, en el color de Estratégicos.
- **MV-052** (ficha) · La estrella de Mien en la barra lateral abre un globo con todos los pendientes; Ctrl + clic, Mien.
- **MV-051** (cruza módulos) · Las barras laterales se ajustan al alto; en el extremo se desplazan sin barra, con degradado.
- **MV-050** (cruza módulos) · La barra lateral solo se expande (ancho fijo) o se comprime (íconos), con un botón.
- **MV-049** (cruza módulos) · Nadie elige qué módulos ver; se quedan solo los permisos del rol (y el orden de las cajas).
- **MV-048** (cruza módulos) · Tampoco hay título grande en las opciones de una barra lateral interna.
- **MV-047** (cruza módulos) · Dentro de un módulo (cajas del proceso, barra lateral interna) no se enciende el haz; si
  tarda más de 1 s, una señal discreta en el contenido.
- **MV-046** (cruza módulos) · Sin ruta ni título grande; bajo la frase, el nombre del módulo en Audiowide.
- **MV-045** (cruza módulos) · En las barras laterales internas, la marca de la opción elegida se desliza en vertical.
- **MV-044** (cruza módulos) · La barra de cajas queda quieta entre pantallas; solo se desliza la marca de la elegida,
  en el color de su franja y bien distinta de sus vecinas.
- **MV-043** (ficha) · La carga al cambiar de pantalla es energía que recorre la franja bajo la barra de arriba.
- **MV-042** (cruza módulos) · Un solo azul de resaltado (azul noche; `#6F9BFF` en oscuro) para lo elegido; la franja
  solo en la barra lateral principal, las cajas, la frase y los íconos.
- **MV-041** (cruza módulos) · Al filtrar u ordenar, las filas se deslizan, salen recogiéndose y entran escalonadas.
- **MV-039** (cruza módulos) · Ninguna pantalla lleva texto que explique cómo funciona; quedan datos, etiquetas y
  mensajes.
- **MV-038** (ficha) · Tickets de ayuda lleva su ícono propio: el ticket con audífonos de soporte.
- **MV-037** (cruza módulos) · Cambiar de pantalla sin recargar: solo cambia el contenido; el marco queda quieto.
- **MV-036** (ficha) · La frase debajo de las cajas, chica y apagada; reordenar con una copia que sigue al puntero
  y las demás corriéndose en vivo, como en el muelle.
- **MV-035** (cruza módulos) · Cada proceso: frase en el color de su franja y sus cajas centradas como un solo cuerpo
  que es su navegación; el contenido debajo; al entrar, la caja del medio; orden por persona (reemplaza MV-020).

## Pantallas y navegación

- **Shift + dos dedos / Shift + rueda (MV-257):** en cualquier pantalla, con Shift apretado, dos dedos hacia abajo en
  el touchpad (o la rueda hacia abajo) pasa al módulo de abajo; uno por gesto, con vuelta y aviso. En la ventana de
  Alt, la ayuda suma «Shift + dos dedos: de uno en uno».
- **Modo de prueba de gestos (MV-255, retirado por MV-256; ya no existe):** abrir cualquier pantalla con `?gestos=prueba` muestra abajo a la
  derecha un recuadro con los eventos que llegan y si el gesto se cumplió o por qué no; sigue al cambiar de pantalla
  en la misma pestaña y se quita con `?gestos=no`. No va al repo original: sirve para ajustar el umbral con el
  touchpad de Sebastián.
- **Arrastre vertical (MV-254):** con el clic izquierdo apretado, arrastrar unos 60 px hacia abajo sobre un fondo, un
  encabezado o la barra lateral pasa al módulo de abajo (hacia arriba, al de arriba), uno por arrastre y con vuelta;
  aparece el aviso del módulo y no queda texto seleccionado. Sobre texto, enlaces, botones, campos o tarjetas que se
  arrastran, el arrastre hace lo de siempre.
- **Ventana de módulos (MV-250 a MV-253):** al mantener Alt un instante, o con Alt + rueda, aparece sobre la página
  difuminada. Arriba «Ir a · mantén Alt y apunta con el ratón» y «Estás en <módulo>». Al centro, una isla por franja
  (Personal, Estratégicos, Misionales, De Apoyo, Plataforma) con los íconos de sus módulos; un punto bajo el módulo
  actual. Abajo, el elegido en grande con su franja y su descripción, y a la derecha las teclas. El ratón elige al
  pasar; rueda, dos dedos, ← → ↑ ↓ también; soltar Alt o clic entra; Esc se queda. Al entrar, el aviso con el color de
  la franja y la barra lateral marca el nuevo módulo.
- **Cambiar de módulo con Alt + deslizar** (v52, MV-241): en cualquier pantalla, Alt + rueda (o Alt + dos dedos en
  vertical) lleva a la portada del módulo siguiente (abajo) o anterior (arriba) de la barra lateral, en el orden y con
  los módulos que la persona ve. Umbral de 60 px acumulados, un cambio por gesto y 700 ms de espera antes de aceptar
  otro. Da la vuelta (MV-246): desde el último, hacia abajo va al primero; desde el primero, hacia arriba va al último. Al cambiar, la barra marca el módulo nuevo y su nombre aparece al
  centro casi un segundo. Sin efecto dentro de campos, con ventana al centro o panel abiertos, o sobre algo que se
  desplaza por su cuenta; con Alt la página no se desplaza.
  - **Sigue la mano (MV-247):** mano hacia abajo, módulo de abajo, con la rueda y con el touchpad. El touchpad se
    reconoce por sus pasos chicos y continuos (y la rueda por llegar en líneas o en saltos grandes y parejos) y solo en
    él se invierte el sentido. En el menú del avatar, «Gesto entre módulos con el touchpad: como mis dedos» (o «al
    revés»): un clic cambia a la otra, se guarda por persona y vale al momento; también está en Mis preferencias ›
    Navegación.
  - **Manda MV-248 (observación 26.8); el de uno en uno, MV-249:** el cambio de uno en uno es con el **clic izquierdo
    presionado** + rueda o dos dedos (un módulo por gesto, con pausa; si hubo desplazamiento, al soltar ni selección ni
    clic; un clic sin rueda sigue siendo un clic; no empieza en campos ni con ventana abierta, ni sobre listas con su
    propio desplazamiento). **Alt** abre la **ventana de
    módulos** (como Alt+Tab): mantenido 300 ms, o Alt + rueda, dos dedos o ← →; los íconos de la barra en el color de su
    franja sobre la pantalla oscurecida, el actual marcado (más grande, borde blanco y su nombre debajo), una ayuda
    abajo («Rueda, dos dedos o ← → para elegir · suelta Alt para ir · Esc para quedarte»). La rueda, los dedos y las
    flechas mueven la marca (sigue la mano, da la vuelta); soltar Alt (o Enter) lleva al marcado; Esc o un clic fuera
    cierran sin cambiar; clic en un ícono lleva. Varias filas si no caben. El aviso al cambiar lleva el color de la
    franja y el ícono del módulo.
- **Filtros como segmentadores** (v51, MV-239): en toda columna de filtros, Ctrl + clic (Cmd en Mac) en una opción
  de un grupo de varias la alterna sola; con nada marcado deja marcadas todas menos esa. Al pasar el mouse, el aviso
  «Ctrl + clic: todas menos esta» y el enlace «solo» (ver supuestos). Si quedan todas menos una, arriba de las
  opciones: «Todas menos <opción>» y «Limpiar».
- **Abrir y volver** (v50, MV-238): en toda portada, el clic en cualquier parte de una tarjeta o fila abre su ficha
  o su ventana; los botones, enlaces y campos de adentro hacen lo suyo. Al pasar el mouse se levanta 1 px, el borde
  toma el color del área y aparece la mano. Ctrl+clic, Shift+clic o la rueda abren la ficha en otra pestaña. Las
  fichas llevan arriba a la izquierda, antes del título, «‹ Volver a <portada>»: Oportunidades (también las
  licitaciones), Proyectos, Requerimientos, Órdenes, Productos (y el conteo y las series de Almacén), Marketing,
  Cobranzas, Facturas emitidas (o Cobranzas, o el cliente, según de dónde se vino), Tickets, Cotizaciones,
  Presupuestos, Cuentas, Personas y empresas, Usuarios y Organigrama. Vuelve a la portada como estaba: la dirección
  con sus filtros y su página, y la altura a la que estaba. Las que abren ventana al centro (Herramientas,
  Categorías, Líneas de solución, Contratos, Subcontratos, Asignación, «Ver los N» de Volver a vender…) no llevan
  «Volver». Ahora también abren con toda la tarjeta: Requerimientos, las filas de Órdenes (antes recargaban la
  página), «Por calificar» de una licitación y los grupos de Volver a vender.
- **Barra encogida en la cabecera** (v49, MV-237, reemplaza la franja de MV-222): cuando de las cajas grandes solo
  queda a la vista el tramo del nombre, las mismas cajas, solo con el nombre y la actual rellena con el color de la
  franja, se fijan en la fila de la cabecera, entre el logo y el buscador (de borde a borde de ese hueco). La
  cabecera toma sombra. Si no caben: el buscador pasa a la lupa con «Ctrl K»; luego los nombres en dos líneas (11
  px, alto fijo); luego quedan la actual y sus vecinas (cada caja al menos 92 px) y el resto en «Más ▾» (menú con
  esos submódulos). Bajo 640 px de ancho no se parte: la fila se desliza de lado con la actual a la vista. Bajo 1024
  px la cabecera no muestra el logo y la fila empieza en el borde. La frase y el nombre del proceso se esconden bajo
  la cabecera al pasar. Al volver arriba, todo vuelve como estaba.
- **Listas** (v47, MV-226) `/listas`: buscador al centro (560 px) y, debajo, las cajas por grupo: Comercio y pagos ·
  Personas y lugares · Proyectos y obras · Abastecer · Cobranza · Documentos y archivos · Calendario y saludo ·
  Motivos. Cada caja: ícono, nombre y cantidad («24 activas», «4 motivos»). Al presionar una, su tabla se abre en el
  panel; las de Líneas de solución y Categorías de herramienta abren su pantalla de tarjetas, con la ruta
  «Directorio › Listas › Líneas de solución» arriba para volver. Motivos: una caja por lista (el verbo en negrita y
  debajo a qué documento: «Anular» / «Cotización»); en el panel, Agregar, Renombrar, Desactivar, Activar y «Lo más
  escrito en «Otro»». `/listas/motivos` lleva a la misma pantalla.
- **Barra encogida** (v46, MV-222): cuando de las cajas grandes solo queda a la vista su último tramo, las mismas
  cajas pasan a 42 px de alto y se fijan bajo la barra superior, con una sombra suave. Mismo ancho y mismo lugar; el
  nombre se desliza a su sitio en 0,2 s y nunca se corta (dos líneas si hace falta). La actual va rellena con el
  color de la franja y el texto blanco. Clic, arrastre y el gesto de dos dedos funcionan igual. Los filtros de la
  izquierda que acompañan al bajar se acomodan debajo. En el celular va en una sola fila que se desplaza de lado y
  deja a la vista la caja actual.
- **Fila de arranque** (v44, MV-219): toda portada o lista empieza con una fila: a la izquierda la columna de
  filtros (si la tiene) y, a su misma altura, el buscador, el orden y los botones. El buscador se angosta; los
  botones nunca bajan a otra línea en una computadora. En una tabla, la fila es la barra de la tabla. Las franjas de
  cifras que estaban entre el techo y el buscador (Acuerdos de precio, Almacén, Campañas) van ahora debajo de la
  fila. Las cuentas que iban bajo el título pasaron a su lugar: «Facturar valorización (3)», «Programar las que
  faltan (8)», el filtro «Vencidos o por vencer en 4 horas (6)» de Tickets. Tickets y Permisos incompatibles ganaron
  buscador; en Personal en proyectos el buscador salió de la columna de filtros a la fila.
- **Gesto entre submódulos** (v42, MV-198): en toda pantalla con la barra de cajas de un proceso, un deslizamiento
  horizontal con dos dedos en el pad (o la rueda horizontal del mouse) pasa a la caja vecina en el orden en que se ven
  (el que la persona eligió), en círculo. Es la misma navegación que presionar la caja: sin recargar, la caja marcada
  se desliza, cambia la dirección y «atrás» vuelve. El contenido sale hacia un lado y entra desde el otro. No se
  dispara si el gesto empieza sobre algo que se desplaza de lado (tabla ancha, carrusel, gráfico), dentro de un campo
  de texto, ni con una ventana al centro o un panel abiertos; tampoco con Ctrl (zoom). En esas pantallas el navegador
  no usa el gesto para «atrás / adelante»; el botón «atrás» y Alt + ← siguen funcionando.
- **Inicio** `/` (v2, MV-032): centrados, la **ventana** del saludo, el **saludo** grande, la **frase** y la
  **estrella de Mien**; debajo, las
  franjas con su título y su frase, repartidas en dos columnas desde 1024 px de ancho; en pantallas más chicas, una
  sola columna en el orden Estratégicos, Misionales, De Apoyo, Plataforma.
  - **El reparto:** se estima el alto de cada franja como su título (1,3 filas) más sus filas de tres cajas; de los
    repartos posibles gana el de menor diferencia entre columnas y, a igual diferencia, el que deja las franjas en
    orden. Ejemplo con todos los permisos: Estratégicos (1 caja, 2,3) + Misionales (5 cajas, 3,3) = 5,6 a la
    izquierda; De Apoyo (4 cajas, 3,3) + Plataforma (1 caja, 2,3) = 5,6 a la derecha.
  - **Una franja sin cajas** para esa persona no aparece, ni su título. Ejemplo: el usuario comercial de la demo ve
    Misionales (Conseguir el negocio) y De Apoyo (Presupuestar y cotizar, Directorio y catálogos) a la izquierda y
    Plataforma (Sistema) a la derecha; no ve Estratégicos.
  - **Cada caja de proceso** responde, al dejar el mouse, la primera pregunta de cada una de sus cajas internas, hasta
    tres. Cada una abre su portada en otra pestaña en escritorio, como siempre.
- **Un proceso (MV-035)** `/procesos/<clave>` lleva a su **caja del medio** en el orden de la persona: de 3 cajas la
  2.ª, de 4 la 2.ª, de 5 la 3.ª, de 6 la 3.ª (Finanzas abre «Flujo de caja y conciliación»; Postventa, de 2, «Tickets y
  series»; Abastecer, de 4, «Órdenes»; Conseguir el negocio, «Oportunidades»). Un enlace (Mien, la barra lateral, un
  aviso) abre directo la caja de ese enlace.
- **Arriba de cada pantalla del proceso** (también en sus fichas, como `/oportunidades/1`), centrados:
  - **La frase** del proceso (MV-036: **debajo de las cajas**), una línea de 15 px en cursiva, con el color de texto de
    su franja mezclado a la mitad con gris (más apagado; en oscuro, con el gris claro). Sale del parámetro
    `procesos.frase_<clave>` (Configuración → Parámetros); las de la propuesta: Techquk «Así va Techquk.»,
    Conseguir el negocio «¡Vamos por esas oportunidades!», Gerencia de proyectos «Cada proyecto, bajo control.»,
    Abastecer «Lo que la obra necesita, a tiempo.», Facturación y cobranza «Lo trabajado, cobrado.», Postventa «El
    cliente sigue siendo nuestro.», Presupuestar y cotizar «Números claros, ofertas que ganan.», Finanzas «La caja en
    orden.», Personas «La gente correcta en cada obra.», Directorio y catálogos «Todo en su sitio.», Sistema «Lo que
    hace funcionar todo.».
  - **Las cajas internas juntas como un solo cuerpo** (un marco redondeado, separadores finos, 9 × 7,5 rem cada una;
    en pantallas chicas pasan a otra fila centradas). La de la pantalla actual va marcada con un fondo suave y una
    barra de 4 px del color de su franja (`aria-current`). Presionar otra muestra su contenido debajo; la barra se
    queda quieta en su lugar.
  - **Reordenar (MV-036):** se presiona una caja y se mueve (más de 6 px; con mouse o con el dedo): una copia con sombra
    sigue al puntero y las demás se deslizan en vivo (200 ms) al lugar que tendrían; al soltar, la copia se desliza a su
    sitio y el clic no abre la caja. Con el foco en una, **Alt + ← / →** la corre un lugar con el mismo deslizamiento. Se guarda al instante para esa
    persona y cambia la caja del medio. Desde MV-068 no hay botón para volver al orden original (el orden propio se
    cambia solo arrastrando).
  - Ya no hay título de portada, descripción, etiqueta de franja, pestañas ni miga.
- **Barra lateral:** un grupo por franja con las cajas de proceso (Mien en «Personal»). Un proceso queda marcado en cualquiera
  de sus pantallas. **MV-049:** ya no existe «Elegir módulos» ni la preferencia «Módulos de la barra»: la barra muestra
  siempre todos los procesos que el rol permite. «Pantalla al entrar» sigue (elige adónde se llega, no qué se ve).
- **Mien** `/mien`: sus tarjetas de siempre y, debajo, «El tablero de tu rol» con las pestañas de los roles que la
  persona puede ver (`/mien?rol=jefatura|almacen|tesoreria|comercial|gerencia`). `/mi-tablero` lleva a Mien.
- **Lo que salió de Configuración:**
  - **Reglas del negocio, v41 (MV-192): una sola vista.** `/reglas-negocio` abre `/reglas-negocio/reglas`, centrada
    (unos 880 px), **sin menú a la izquierda** (ni «En frases»). De arriba abajo:
    - **Aviso del año**, solo si falta algo: fondo azul suave, ícono de calendario, «Falta fijar para 2027: el
      presupuesto de la empresa y las metas del año» (cada uno, enlace a su caja con el año puesto) y a la derecha, en
      gris, «2026: todo fijado». Mira el año actual y el siguiente (lo mismo que pide Mien desde el 15/11); si falta
      algo de los dos, dice los dos años. Si no falta nada, no aparece.
    - **Buscador** «Buscar una regla: margen, orden de compra, saldo, SCTR…»: sin tildes ni mayúsculas, todas las
      palabras, en el tema, la frase (con sus valores) y lo que afecta hoy.
    - **Chips por tema** con su cantidad (con la búsqueda puesta) y a la derecha, discreto y gris, **«Ver como tabla»**:
      un menú chico con «Aprobaciones» y «Parámetros del negocio», las tablas técnicas de siempre (allí sigue su menú de
      la izquierda para moverse entre ellas y volver a «Reglas del negocio»). Solo con el permiso que ya protege esas
      tablas (`catalogos.ver`, el de quien administra el sistema).
    - **Cada regla, su tarjeta** sin borde: el tema chico en mayúsculas; la frase grande (18 px) con sus valores en el
      azul de la franja y negrita; debajo, a cuántas cosas afecta hoy («Hoy 2 cotizaciones abiertas necesitan
      aprobación.»), en gris si hoy no toca a nada («Hoy ninguna orden por aprobar pasa de S/ 20,000.»); al pie, tras
      una línea fina, «Cambió <quién> el <fecha> · antes <valor> · «<motivo>»» (o «Sin cambios desde que se creó») y a
      la derecha **Historial · N** y **Cambiar** (sigue mostrando antes de guardar qué va a cambiar).
    - **Páginas** (MV-191): 4 reglas por página, «Mostrando 1–4 de 6 reglas» y «‹ Anterior · 1 · 2 · Siguiente ›»;
      buscar o cambiar de tema vuelve a la página 1 (`?pagina=`, `?buscar=`, `?tema=` en la dirección).
  - **Reglas del negocio (v34, MV-145, reemplazado en su navegación por MV-192)** `/reglas-negocio`: abre la pestaña **En frases** (`/reglas-negocio/reglas`), antes de
    «Aprobaciones» y «Parámetros del negocio». Chips por tema con su cantidad (Todas · 6, Aprobaciones · 2, Márgenes,
    Caja, Alertas, Personal). Cada regla es una tarjeta: el tema, la frase con sus valores resaltados en azul («Una
    cotización con margen menor a **12 %** necesita la aprobación de Gerencia.», «Una orden de compra mayor a **S/
    20,000** la aprueba el jefe de proyecto; mayor a **S/ 80,000**, Gerencia.», «Avisar a Tesorería cuando el saldo
    proyectado de un mes baje de **S/ 50,000**.», el margen objetivo, la alerta de partida y la jornada de obra);
    debajo «Cambió <quién> el <fecha> · antes S/ 100,000 · «<motivo>»» (o «Sin cambios desde que se creó») y a cuántas
    cosas abiertas afecta hoy («Hoy 2 cotizaciones abiertas necesitan aprobación.»); botones **Historial · N** (panel
    con cada cambio) y **Cambiar** (con `parametros.editar`; los de dinero, `parametros.editar-sensibles`): una ventana
    con la frase, un campo por valor, «Antes de guardar: 6 cotizaciones abiertas pasarían a necesitar aprobación.» (se
    recalcula al escribir) y «¿Por qué?» obligatorio.
  - *(Las pestañas de siempre:)*  pestañas «Aprobaciones» (`/reglas-negocio/aprobaciones`, las reglas de
    aprobación de siempre) y «Parámetros del negocio» (`/reglas-negocio/parametros`).
  - **Listas** `/listas`: «Catálogos» (`/listas/catalogos`) y «Motivos» (`/listas/motivos`).
  - **Configuración** `/configuracion` se queda con lo de plataforma: parámetros de la plataforma, tipo de cambio,
    estados, numeración, alertas, IA, salud y configuración inicial.
- **Usuarios** `/seguridad` (antes «Usuarios y organigrama»): usuarios, roles, conflictos e incompatibles. El
  **Organigrama** sale a `/organigrama`, en Directorio y catálogos.
- **Fichas laborales** `/fichas-laborales` (antes «Personas» del flujo 9, que chocaba con `/personas` de Personas y
  empresas y no se podía abrir).

- **Nombres (MV-029):** cada pantalla se titula como su caja: «Lo aprendido», «Convocatorias del SEACE», «Personal
  asignado», «Tareo», «Órdenes», «Tickets y series», «Suscripciones», «Flujo de caja y conciliación», «Rendiciones»,
  «Para el contador» y «Catálogo de productos» (antes decían otra cosa). «Ejecutar la obra» no aparecía en ninguna
  pantalla ni dato de este repositorio: la regla queda para el repo original, donde ese paso del flujo se llama
  «Ejecutar proyecto».

- **Íconos propios de procesos:** Conseguir el negocio usa `tq-montana-bandera` (MV-030): de línea, 24 × 24, trazo
  1,9, `currentColor`, sin texto; Postventa usa `tq-rompecabezas-flecha` (MV-031), con una lengüeta por borde interior
  para que no se empaste. Tickets de ayuda usa `tq-ticket-soporte` (MV-038). Recursos humanos usa `tq-hombre-mujer` (MV-208), en 48 × 48. Gerencia de proyectos usa `tq-reloj-moneda-barras` (MV-054): la
  moneda rellena con el «$» calado (una máscara). **Techquk (MV-053, MV-056):** en su caja, el logo en un solo color: siempre el azul de Estratégicos (`#01006F` en
  claro, `#6F9BFF` en oscuro, también con la apariencia por estación; más saturado al pasar el mouse): el símbolo de tres piezas de
  `LogoTechquk::PIEZAS` (de línea, con un relleno suave, achatado al 85 %) y debajo TECHQUK en Audiowide, en lugar del
  ícono y del nombre; en la barra lateral, el símbolo (`tq-logo-techquk`) y el nombre en Audiowide y mayúsculas, solo el
  símbolo con la barra comprimida. Referencias en
  `docs/vibe/referencias/`.

- **La ventana (MV-032):** 168 × 180, arco de medio punto, alféizar, travesaños donde empieza el arco y a media altura
  de la parte recta, parante al centro; marco `#6B4A2E` (5 px; travesaños 3 px), `#A07850` en oscuro. Adentro, recortada
  por la forma, la escena de la **transición del cielo** (t3b, la fase de la hora de la sede): amanecer (sol bajo a la
  izquierda, cielo rosado), día (la de la propuesta), atardecer (sol bajo a la derecha, naranja y morado) y noche (luna
  y estrellas que titilan); con nubes si el clima de la sede es nublado o niebla y además lluvia si llueve. En modo
  oscuro, siempre la noche. El sol sube y baja 4 px en 6 s. El dibujo de una fecha especial se ve dentro de la
  ventana. Quieta con «reducir movimiento» o «reducir animaciones». `aria-hidden`.
- **La estrella de Mien (MV-032):** enlace a `/mien` con `aria-label` («Mien: 6 pendientes · …»); estrella de 112 px
  con degradado `#F9D77E` → `#D9A21F`, contorno dorado del sistema y un brillo en la punta; halo radial de 168 px que
  late en 4 s; tres destellos de cuatro puntas que titilan desfasados (3 s); el número de pendientes arriba a la
  derecha (tinta y blanco en claro; dorado `#F2C14E` y tinta en oscuro). Debajo «Mien» en dorado y el resumen
  («6 pendientes · 6 actividades para hoy o vencidas»; con firmas: «· 2 esperan tu firma»). Al pasar el mouse o con
  foco crece a 1,06 y el halo se enciende. Todo al día: sin halo ni número y más pálida. Los pendientes son la suma de
  lo que registra cada módulo: las firmas que esperan a la persona y sus actividades de hoy y vencidas.
- **Colores por franja (MV-033):** ver la decisión; los títulos de franja usan la versión de texto (4,5:1 o más):
  turquesa `#00788A` y morado `morado-700` en claro. En verano, Estratégicos toma el azul mar (245) y Misionales el agua
  de piscina (195), al revés que antes, para seguir el color de cada franja; Plataforma no tiene color de verano (v39,
  MV-166: es índigo #4954C2 en claro, #9CAEFF en oscuro, en toda estación; antes gris).
- **Acento por franja (v36, MV-160):** dentro de cualquier pantalla de un proceso (o de Mien), la paleta `primary` es
  la de su franja: botón principal, pestaña activa, chips elegidos, enlaces, interruptores y casillas, foco, ícono
  activo y barras neutras. Ejemplo: en Oportunidades, la pestaña «Mis oportunidades» y «+ Nuevo» van en turquesa; las
  cifras ámbar «9» y «4» no cambian. Tonos (oklch, claridad y croma; el matiz es el del área o el de la estación):
  botón en claro y texto en claro — Misionales 0.50/0.095, De Apoyo 0.48/0.16, Plataforma 0.50/0.17 (v38, MV-165:
  índigo, matiz 274 en toda estación; dentro de Sistema también el título «SISTEMA», sus cajas y el ícono activo de la
  barra lateral; la franja de 4 px va de turquesa #00DAFF al índigo y al morado #7C6EFF; v39, MV-166: la caja del
  inicio y el título de la franja también son índigo), Mien 0.50/0.105,
  Estratégicos el azul noche exacto; botón en oscuro — 0.48/0.09, 0.48/0.16, 0.50/0.17, 0.50/0.105, 0.40/0.20; texto
  en oscuro — 0.84/0.13, 0.80/0.11, 0.77/0.12, 0.84/0.14, 0.70/0.15. El resto de la paleta (50–950) sale de esos tonos.
  La franja de 4 px bajo la barra superior: degradado de izquierda a derecha con los tonos 200, 400, 600 y 300 de la
  franja; en el inicio, el de la fecha. Todas las combinaciones (5 franjas × 2 temas × 5 estaciones) pasan 4,5:1.

- **Altura de las cajas (MV-034):** inicio, portadas y cajas internas (también Catálogos y las demás pantallas de cajas)
  miden 9 × 7,5 rem; con preguntas, la caja activa crece a 11,5 × 8,75. El nombre más largo, «Flujo de caja y
  conciliación», entra en dos líneas («Flujo de caja y» / «conciliación»); ninguno necesita una tercera.

- **Sin recargar (MV-037):** el panel navega sin recargar la página (modo SPA de Filament y `wire:navigate` en los
  enlaces propios: barra de cajas del proceso, estrella de Mien, tarjetas y tablero de Mien). La barra lateral, el
  encabezado y el marco se quedan; el muelle, la agenda, el asistente, el cielo, la ambientación y el guardado del tema
  se conservan vivos entre pantallas (`x-persist`). Mientras carga, la **franja de energía** (MV-043). Las cajas del
  inicio, en escritorio, siguen abriendo su proceso en otra pestaña (plan 1.4f, D10); en el celular, sin recargar.

- **Sin textos explicativos (MV-039):** las cabeceras de las pantallas solo muestran datos: se quitó la explicación y se
  dejó lo que es un número o un estado (p. ej. Cobranzas «Por cobrar S/ … · vencido S/ …», Almacén «Almacén Central ·
  valor del stock S/ … a costo promedio», Tareo «Semana 47 … · 62.0 h · S/ 984.00», Planilla «Periodo 2026-11 · en
  cálculo · neto … · costo empresa …»). Sin subtítulo: ¿Cuánto se ganó?, Contratos, Personal asignado, Catálogo de
  productos, Tickets de ayuda, Facturas de proveedor. También se quitaron 39 explicaciones de ventanas (p. ej. «Se lee
  del XML…», «Pega desde Excel…», «Busca a la persona…») y 8 de secciones (Mis datos, Roles, Vista previa de fechas,
  Líneas del requerimiento, «La empresa» de la cuenta, Falta el gerente general).

- **Filas que se mueven (MV-041):** en cada actualización de una pantalla con filas (las de toda tabla de Filament y
  las marcadas `data-tq-fila`, como las tarjetas del Tablero de pagos), se recuerda dónde estaba cada fila por su clave;
  después, las que siguen se deslizan de su lugar viejo al nuevo (300 ms, suave al final), las nuevas suben 8 px
  apareciendo con 40 ms entre una y otra (hasta 8 escalones) y las que salieron dejan una copia que se desvanece y se
  recoge hacia arriba (220 ms). Quietas con «reducir movimiento» o «reducir animaciones».

- **Azul de resaltado (MV-042):** el tono 400 del color principal pasa a `#6F9BFF` (el azul que Filament usa en oscuro para
  enlaces, pestañas activas, foco y la opción elegida de las barras laterales internas como la de Configuración). Lo
  que usaba el morado o el turquesa para resaltar algo elegido pasa al azul: la tarjeta de proyecto y la de oportunidad
  al pasar el mouse, la columna sobre la que se suelta en el tablero de oportunidades y la fila puesta de su botonera.
  Los filtros activos de Tickets de ayuda, también en azul.

- **La franja de energía (MV-043):** 3 px, fija justo bajo la barra superior, invisible en reposo. Al empezar un cambio
  de pantalla se enciende y se llena de izquierda a derecha (rápido al principio y cada vez más lento, hasta el 88 % en
  2,4 s) con un degradado del azul de resaltado a celeste y un resplandor; dos chispas blancas con estela la recorren
  por lo cargado, desfasadas (1,1 s cada una, en bucle). Al llegar la pantalla, se completa (180 ms), una última chispa
  cruza todo el ancho y se apaga (450 ms). Con «reducir movimiento» o «reducir animaciones», se llena sin chispas. La
  barra de progreso propia de Livewire se apagó (`config/livewire.php`, `navigate.show_progress_bar`).

- **Barra quieta, marca que se desliza (MV-044):** la barra de cajas (con su frase) se conserva al pasar entre
  pantallas del mismo proceso (`x-persist` por proceso); al llegar, la marca —un solo elemento con el fondo de la franja
  al 20 % (26 % en oscuro), un borde fino y una línea de 4 px abajo— se desliza en horizontal hasta la caja de la
  pantalla actual en 250 ms, suave al final; la caja elegida toma el color de texto de la franja y su nombre en negrita.
  También con «atrás». La caja se elige por la dirección más larga que coincide (las fichas marcan su caja). El contenido
  nuevo aparece desvaneciéndose y subiendo 6 px (200 ms). Con «reducir movimiento» o «reducir animaciones», la marca
  salta y el contenido aparece de golpe.

- **Barras laterales internas (MV-045):** en Configuración, Listas, Reglas del negocio y Usuarios, la opción elegida
  ya no lleva el fondo de Filament: una marca propia (fondo azul de resaltado al 9 %, 14 % en oscuro, y una barrita de
  3 px a la izquierda) se desliza en vertical desde la opción anterior hasta la nueva en 250 ms; la barra conserva su
  desplazamiento. Solo cambia el contenido de la derecha (sin recargar), que aparece suave. Con «reducir movimiento» o
  «reducir animaciones», la marca salta.

- **El nombre del módulo (MV-046):** debajo de la frase, centrado, el nombre de la caja de proceso en mayúsculas
  («DIRECTORIO Y CATÁLOGOS») en Audiowide (la letra del logo), 22 px (18 px en celular, 16 px bajo 380 px de ancho),
  interlineado 1,2, espaciado 0,06 em, una sola línea, en el color de texto de su franja; 6 px bajo la frase y 28 px
  antes del contenido. Orden: barra de cajas, frase, nombre del módulo, contenido.
- **Sin ruta ni título grande (MV-046):** la miga de pan no aparece en ninguna pantalla. En la pantalla de una caja de
  proceso no aparece el título grande (la caja elegida y el nombre del módulo dicen dónde se está); en una ficha (por
  ejemplo, una oportunidad) se queda el título, que dice qué registro es. **MV-048:** tampoco en las opciones de una
  barra lateral interna (un nivel debajo de su caja): Reglas del negocio (`/reglas-negocio/…`), Listas (`/listas/…`),
  Usuarios (`/seguridad/…`) y Configuración (`/configuracion/…`), las cuatro cajas que llevan a una barra lateral
  interna; la revisión de las cajas de los 11 procesos no encontró otros casos.

- **Cuándo se enciende el haz (MV-047):** al cambiar de módulo desde la barra lateral principal, abrir una caja desde el
  inicio, ir desde Mien o cualquier otro enlace. **No** al presionar una caja de la barra de un proceso ni una opción de
  una barra lateral interna (o su menú en el celular): ahí solo se desliza la marca y cambia el contenido. Si ese cambio
  interno tarda más de 1 s, el contenido se atenúa (55 %) y una línea fina del azul de resaltado recorre su borde de
  arriba hasta que llega lo nuevo (con «reducir animaciones», la línea quieta).

- **Barra lateral de dos estados (MV-050):** expandida a 320 px fijos o comprimida a solo íconos, con el botón de Filament
  junto al logo (con su transición). Ya no se arrastra su borde. El estado se guarda por persona en la preferencia
  `navegacion.ancho_barra` (0 comprimida, 320 expandida; los anchos guardados antes pasaron a 320). Las barras laterales
  internas no tenían ajuste de ancho.

- **Barras laterales que siempre entran (MV-051):** sus medidas se ajustan al alto de la ventana con `clamp()` entre el
  máximo de antes y un mínimo: márgenes y separaciones primero (hasta 0), luego el ícono (de 24 a 18 px) y la letra del
  nombre (de 14 a 12,8 px); cada elemento mide al menos 28 px de alto. La barra lateral interna queda fija a la vista al
  desplazar el contenido y nunca más alta que la ventana. Si aun así no entra (zoom 300 %, ventana muy baja), se
  desplaza con la rueda o el touchpad sin dibujar la barra de desplazamiento y un degradado abajo (y arriba, si ya se
  desplazó) avisa que hay más; con teclado, el elemento enfocado se trae a la vista. Con Mien, las 11 cajas y los 5
  títulos de franja, la principal entra sin desplazarse desde unos 500 px de alto.

- **El globo de Mien (MV-052):** en la barra lateral principal (expandida o comprimida), clic en la estrella de Mien no
  navega: abre a su derecha un globo de 22 rem (hasta 520 px de alto) con una puntita hacia la estrella, que queda
  resaltada en dorado mientras está abierto. Arriba, «Mien» y el resumen («6 pendientes · …»); debajo, todos los
  pendientes agrupados con un título chico y su cantidad: Esperan tu firma, Actividades vencidas, de hoy y por vencer, y
  las listas del tablero de su primer rol (Qué vence, Dónde se va el costo, Esperan algo de mí…). Cada pendiente, con un
  punto del color de su estado (rojo, ámbar, azul), es un enlace a donde se resuelve (la firma a su documento; la
  actividad a su oportunidad o a la ficha del cliente) y al saltar el globo se cierra. Un grupo de más de 5 muestra 5 y
  «Ver los N». Abajo, «Abrir Mien completo». Se cierra con clic afuera, Esc u otro clic en la estrella; Ctrl, Cmd, Shift
  o la rueda abren `/mien` en otra pestaña; **doble clic (MV-065)** lleva a `/mien` en la misma pestaña, sin recargar
  (el primer clic espera 260 ms por si viene el segundo: el globo no llega a abrirse). No se aprueba ni se rechaza desde
  el globo. Se pide de nuevo cada vez que se
  abre.

- **Colores que siguen al ambiente (MV-059):** un solo lugar (`nucleo::filament.colores-ambiente`) define, sobre el fondo
  del ambiente (`--tq-luz-fondo`, de la transición del cielo), las variables de toda la interfaz:
  - **Tinte:** de frío `#8FB8FF` (mañana, invierno, noche) a cálido `#FFB36B` (atardecer, verano), según el calor del
    ambiente; se mezcla al 13 % (0 % si la persona apagó la apariencia según el día).
  - **Oscuro** (como el lienzo): superficie = fondo + 7 % de blanco; elevada 12 %; borde 14 %; texto suave 55 %; texto
    principal `#F3F1EC` con 6 % de tinte. **Claro:** superficie = fondo con 70 % de blanco (casi blanca), elevada 88 %;
    borde = fondo + 14 % de negro; texto suave 60 % de negro; texto tinta con 6 % de tinte.
  - **Franjas y resaltado con temperatura:** turquesa, azul, morado, gris, el oro de Mien y el azul de resaltado
    (`--primary-600`, `--primary-400`) mezclados al 13 % con el tinte. Los de estado de Filament (éxito, aviso,
    peligro), al 6 %.
  - **Superficies de Filament** (secciones, tablas, campos, pestañas, cifras) y las propias (barra de cajas, franja de
    filtros de Tickets, Embudo, avisos de las portadas) toman `--tq-superficie` y `--tq-borde`.
  - **Vidrio:** el muelle, el globo de Mien, la agenda, las ventanas, los menús y los menús de filtros quedan con el
    fondo semitransparente (55 % en oscuro, 70 % en claro) y desenfoque de 14 px.
  - **Contraste** revisado en el extremo cálido (el peor para los colores fríos): todos los textos de franja en 4,5:1 o
    más en claro y en oscuro.

- **El muelle se mueve (MV-062):** se agarra por su agarre (dos rayitas arriba) o por cualquier parte que no sea un
  ícono; al soltarlo (después de moverlo 5 px) se pega al borde más cercano (derecho, izquierdo, arriba o abajo) con un
  deslizamiento de 240 ms; arriba y abajo se pone horizontal y los nombres de las aplicaciones salen hacia adentro.
  Nunca tapa el encabezado (queda 8 px bajo él) ni la barra lateral (12 px a su derecha). El lugar (borde y posición a lo
  largo de él) se guarda en el navegador (`localStorage`, `tq-muelle-lugar`) y se recupera al volver y al cambiar el
  tamaño de la ventana. Doble clic en el agarre lo devuelve a su lugar de siempre. La cuadrícula de aplicaciones sale
  hacia el lado con más espacio. **Lugar de siempre:** a la derecha, con su borde de abajo a 7,75 rem del pie de la
  pantalla, sobre el asistente (que ocupa hasta 110 px desde abajo).

## Operaciones

- **Gesto con el touchpad (MV-247):** desde el menú del avatar, sin campos: alterna entre «como mis dedos» (por
  defecto) y «al revés»; se guarda en las preferencias de la persona (Navegación, solo en escritorio) y el gesto lo
  usa sin recargar.
Ninguna nueva: se reubican pantallas. Los permisos de siempre deciden qué cajas internas ve cada persona.

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Ordenar las cajas de un proceso | proceso; claves en el nuevo orden (lista; vacía = original) | solo claves de ese proceso | guarda el orden de la persona |
| Pantalla al entrar | «El inicio» o un proceso | el proceso es uno que la persona ve | al iniciar sesión llega a la portada de ese proceso |

## Datos

Tabla nueva `orden_cajas_proceso` (MV-035): `user_id` (FK users, borra en cascada), `proceso` (texto 40),
`claves` (JSON con las claves de las cajas en orden), única por persona y proceso. Parámetros nuevos
`procesos.frase_<clave>` (texto), uno por proceso. Además: `modulos_ocultos.clave_modulo` ahora guarda claves de proceso (las de módulos viejas dejan de
contar solas, porque no coinciden con ningún proceso).

## Reglas y números

- **Largo de las listas (v45, MV-221):** tarjetas, 9 por página; filas, 20 (también las tablas, que ya no dejan
  elegir cuántas). Ejemplo: Oportunidades tiene 143 entre tarjetas por calificar y oportunidades; la página 1
  muestra «1–9 de 143» y hay 16 páginas; con 3 por calificar, la primera lleva esas 3 y 6 oportunidades. Donde la
  ficha de otra pantalla diga otro número (4, 6, 8, 12 o 24), manda este.
- **Gesto entre submódulos** (v42, MV-198): umbral de 120 px horizontales acumulados en el gesto; solo si lo
  horizontal es más del doble de lo vertical; un gesto termina cuando el pad deja de enviar movimiento 220 ms (un solo
  cambio por gesto); la salida dura 140 ms y la entrada 250 ms, deslizándose 64 px; sin animación si la persona pidió
  menos movimiento.

- **Colores del ambiente** (v33, MV-094): corregidas la Línea de tiempo (tramos de etapa, leyenda, acento, coral, dorado, «Hoy»), el Embudo (franjas, «Por calificar», Ganadas y Perdidas), Mis oportunidades (fondo de las tarjetas y el plazo en coral), Convocatorias del SEACE (interruptor, avatares y sus colores de estado), la postulación, Campañas, la agenda, Tareo, Subcontratos, Contratos y Personal asignado: sus colores de estado pasan por el toque leve del tinte y sus superficies por `--tq-superficie`. Comprobado a las 9:04 (tinte 13 %): el tramo de la Línea de tiempo ya sale mezclado.

- **Entre pestañas** (v32, MV-093): al cambiar algo de la persona, la pestaña avisa a las demás por `BroadcastChannel('tq-persona')` (respaldo: el evento `storage`) y cada una lo aplica con el evento que ya existe: el tema y las clases de «Mis preferencias» con `tq-apariencia` (sin volver a guardarlos), el orden de cajas deslizándolas (`tq-remoto-orden-cajas`), los grupos de filtros de Mis oportunidades (`tq-remoto-filtros-abiertos`). El asistente (descanso o callado) y el muelle (su lugar) ya se guardan en el navegador y escuchan `storage`. La vista, los filtros puestos y la etapa abierta no se copian. En otro navegador o equipo, el cambio llega al recargar. Probado con dos pestañas: oscuro, sistema, orden de cajas, grupo «Tipo» y letra grande.

- **Paneles y ventanas** (v31, MV-086): reglas en `docs/convenciones/interfaz.md` («Paneles y ventanas»), aplicadas a todos los de Filament desde `nucleo::filament.paneles`. En la configuración de la búsqueda del SEACE: cada línea en su caja con borde y cuadrito de color, «+ agregar» con borde y fondo de campo, montos como `S/ 20,000.00` (al enfocar se escribe el número), fuentes desactivadas con «más adelante» como etiqueta.

- **Caja elegida** (v30, MV-085): se decide por el prefijo de ruta del módulo (todas las rutas de `/oportunidades…` marcan Oportunidades), en el servidor y al navegar sin recargar. Livewire ya no vuelve a dibujar la barra de cajas en cada actualización de la página (antes, al cerrar un panel o filtrar, se borraba la marca de la elegida).

- **Reordenar cajas** (v29, MV-084): al soltar una caja arrastrada, ni el «soltar» ni el clic llegan a su enlace (antes Livewire navegaba a la lista de esa caja y se perdía la vista). Solo se mueven las cajas y se guarda el orden; la caja elegida sigue elegida en su nuevo lugar. Las vistas de Oportunidades ya viven en la dirección (`/oportunidades/embudo`, `/oportunidades/linea-de-tiempo`, con sus filtros en la consulta), así que también se conservan al recargar o compartir.

- **Bajo el nombre del proceso** (v28, MV-075): 28 px hasta lo primero de la caja (botones de la cabecera o el
  contenido) y 1.5 rem entre la cabecera y el contenido; vale para todas las portadas de proceso.
- **Qué procesos ve una persona:** los que tienen al menos una caja interna cuyo permiso tiene. Ejemplo: con solo
  `crm.*` y `catalogos.ver`, ve Conseguir el negocio, Presupuestar y cotizar, Directorio y catálogos y Sistema.
- **Parámetros del negocio:** los de los grupos `crm`, `presupuestos` y `tributario`, más los sensibles de dinero
  (`parties.ruc_banco_detracciones`). Los demás (interfaz, adjuntos, avisos, respaldos, salud, tipo de cambio,
  motivos, empresa, general) siguen en Configuración.

## Supuestos sin confirmar

- **MV-257:** con Shift, Alt o el clic apretado, el deslizar de lado entre submódulos (MV-198) ya no actúa, para que
  no choque con el cambio de módulo (con Shift el navegador manda el movimiento de lado y abría la pestaña hermana).
- **MV-256:** el umbral de 60 px y «casi sin moverse de lado» (lateral hasta un tercio del vertical) no se probaron
  con el touchpad de Sebastián, solo con eventos simulados.
- **MV-255:** el arrastre con el dedo en una pantalla táctil no cuenta (ahí arrastrar es desplazar); solo ratón,
  touchpad y lápiz.
- **MV-254:** en la barra lateral cuenta también sobre los nombres de los módulos (que son enlaces), porque la barra
  entera es «barra lateral»; si el arrastre se cumple, ese enlace no se abre.
- **MV-254:** «casi sin moverse de lado» = el movimiento lateral no pasa de un tercio del vertical; si se va de lado
  más de 24 px y más de la mitad del vertical, ese arrastre deja de contar.
- **MV-250:** las etiquetas de las islas usan los nombres del registro de franjas («Personal», «De Apoyo»,
  «Plataforma»), no los del lienzo («Lo tuyo», «De apoyo»), porque la ventana no escribe textos a mano.
- **MV-250:** los tonos del lienzo (dorado, turquesa, azul noche, morado, índigo) salen de la paleta de cada franja
  con la estación del año de la persona; pueden diferir un poco de los hexadecimales del lienzo.
- **MV-253:** las filas se cuentan por la altura de cada ícono en la ventana: en pantalla ancha hay una sola; en una
  angosta las islas bajan y ↑ ↓ empiezan a servir.
- **MV-248:** basta con mantener el clic derecho (si además está el izquierdo funciona igual; lo dice la observación
  como interpretación del agente). Alt + ← → abre la ventana y mueve la marca, así que con Alt ya no sirven para atrás
  / adelante del navegador. Enter con la ventana abierta también lleva; un clic fuera la cierra. La ventana aparece a
  los 300 ms de mantener Alt. En Windows el menú del clic derecho llega al soltar y se bloquea; en Linux y Mac llega
  al presionar, antes del gesto, y no se puede evitar. Dorado de Mien: oklch 0.80 de claridad con la croma más alta
  que admite la pantalla y la tinta oscura de su paleta.
- **MV-247:** cómo se reconoce el touchpad: el primer evento del gesto llega en píxeles y es chico (menos de 50), con
  decimales o con algo de lado, o en Chrome cumple wheelDeltaY = −3 × deltaY; la rueda llega en líneas o en saltos
  grandes y enteros. Se decide una vez por gesto. «Como mis dedos» supone el desplazamiento natural (el de Windows por
  defecto); «al revés» no invierte.
- **MV-241:** el umbral (60 px), la espera tras cambiar (700 ms) y el aviso al centro (casi un segundo, azul noche)
  son del agente. Si no hay módulo marcado (el inicio), Alt + abajo va al primero y Alt + arriba no hace nada.
- **Observación 26.1 (elección del agente, Sebastián: «hazlo como veas conveniente»):** en Excel y Power BI el clic
  normal marca solo esa opción; aquí no: el clic normal sigue sumando y quitando (la casilla de siempre), Ctrl + clic
  es el atajo de MV-239 y, para «solo esta» sin atajos, al pasar el mouse aparece a la derecha de la opción un enlace
  chico **«solo»** que deja marcada únicamente esa.
- **MV-239:** el «Todas menos <opción>» va como una línea arriba de las opciones del grupo, no en el título del grupo
  (el título cambia de forma en cada pantalla).
- **MV-238:** las tarjetas sin nada que abrir (Acuerdos de precio, Servicios recurrentes, los leads por calificar,
  las suscripciones) se quedan como están. Los paneles que se deslizan desde un lado (Personas, Fondos, Por pagar,
  versiones de cotizaciones) cuentan como ventana: sin «Volver». Si a la portada no se entró antes en esa pestaña,
  «Volver» la abre sin filtros.
- **MV-237:** Mien no tiene barra de cajas (su mesa de trabajo es otra pantalla), así que ahí no hay nada que subir;
  Directorio y los demás usan la misma pieza. El ancho mínimo de una caja antes de mandar las demás a «Más ▾» (92
  px) lo puse yo.
- **MV-226:** la ruta de las pantallas propias dice «Directorio › Listas › …», sin «Catálogos» en medio (el punto 6
  lo pedía, pero con el punto 7 ya no existe una pestaña Catálogos). Los nombres de las listas de motivos son los
  que ya tenía el sistema, no los del lienzo («Para anular un documento»), porque hay una por documento.
- **MV-222, color de la encogida:** el pedido dice «azul, texto blanco» como el lienzo, pero desde MV-160 cada
  proceso se resalta con el color de su franja. Se dejó rellena con ese color (turquesa en Abastecer, morado en
  Finanzas, azul en Techquk) y el texto blanco; en oscuro, el texto es oscuro porque el color de la franja es claro.
- **MV-221, lo que no lleva páginas:** los tableros por columnas (Por pagar, Embudo), la mesa de Conciliación, la
  planilla del mes y las tablas dentro de una ficha (líneas, partidas, contactos) muestran todo, porque son un
  documento o un tablero, no una lista. La lista de Convocatorias sí: 20 por página; con las flechas del teclado se
  pasa sola a la página de la siguiente.
- **La frase del proceso** («Lo que la obra necesita, a tiempo.») se quedó: va sobre el nombre del proceso, no bajo
  el título de la pantalla, y viene de MV-036. También se quitaron tres textos parecidos que el pedido no nombraba:
  el de Para el contador, el de Salud del sistema y el de la tarjeta de Personal en proyectos.
- **Cifras a todo el ancho (MV-219):** donde las cifras ya iban arriba, a lo ancho de la página (Contratos,
  Subcontratos, Oportunidades, Por pagar, Demanda y selección), se quedan arriba y el techo común empieza debajo de
  ellas. En Oportunidades, «+ Nuevo» va en la fila de las pestañas en las dos vistas sin buscador (Embudo y
  Resultados). Las pantallas sin buscador ni filtros (Mantenimiento, Tipos de cambio) conservan su botón arriba a la
  derecha.
- **(v42, MV-198)** Umbral de 120 px, fin del gesto tras 220 ms sin movimiento y entrada de 250 ms. El sentido se toma
  de la configuración por defecto de Windows (desplazamiento natural del pad: dedos a la derecha = el navegador informa
  desplazamiento hacia la izquierda); si al probarlo resulta al revés, se invierte con un solo cambio. No aplica en
  pantallas táctiles (solo pad y rueda horizontal); con el mouse, la rueda horizontal hace lo mismo.
- **(v41, MV-192)** «Hoy no afecta a nada» se reconoce porque la frase de la regla dice «ningún/ninguna»; la regla de
  órdenes de compra pasó a decirlo así cuando no hay ninguna por aprobar sobre el monto del jefe. Las reglas que no
  cuentan cosas abiertas (margen objetivo, alerta de partida, jornada) no muestran esa línea. «Ver como tabla» es un
  menú con las dos tablas (el pedido no dice a cuál de las dos lleva).
- (v36, MV-160) Las pantallas que no son de ningún proceso (Mis datos, Mis preferencias, Mis avisos) quedan con el
  azul de siempre, como el inicio. Mien cuenta como la franja Personal (dorado).
- (v36, MV-160) Los colores escritos a mano en algunas vistas (chips negros de «¿Cuánto se ganó?», el verde de
  «Participar») no son `primary` y no cambiaron.
- **Reglas en frases (MV-145):** cada módulo declara sus reglas (`Reglas/Reglas<Modulo>.php`, `RegistroReglas`) sobre
  parámetros de verdad; cambiar la frase cambia el parámetro. La regla de las órdenes de compra se volvió real con dos
  parámetros (`compras.orden_aprueba_jefe_desde` 20,000 y `compras.orden_aprueba_gerencia_desde` 80,000, sin IGV): al
  aprobar, desde el primero solo el jefe del proyecto o Gerencia (`erp.compras.aprobar-gerencia`); desde el segundo,
  solo Gerencia. «También Gerencia» se simplificó a que la apruebe Gerencia (sin doble firma).

- **v33 · El texto blanco** sobre botones y etiquetas de color se deja fijo (contraste).

- **v32 · «Apariencia según el día»** (colores del ambiente) se dibuja en el servidor: en las otras pestañas llega al navegar o recargar.

- **v31 · Colores de las líneas** de negocio en la configuración: turquesa, azul, morado, coral, verde y oro, por orden.
- **v31 · Con un panel del costado abierto** el asistente se corre a la izquierda y vuelve al cerrarlo (MV-088: nunca se esconde).

- **v29 · La causa** era que el enlace de la caja arrastrada recibía el «soltar» del puntero (por la captura del puntero) y Livewire navegaba; se corta en la barra durante el arrastre y 400 ms después.

- **Superficies en modo claro (MV-059):** el documento dice «lo mismo pero hacia el negro»; las superficies se
  llevaron hacia el blanco (si no, las tarjetas quedaban más oscuras que el fondo, como huecos) y bordes y textos hacia
  el negro.
- **Bases más oscuras o más claras para el contraste (MV-059):** en claro, el morado (`#8A3FA8`), el gris (`#5E666F`) y
  el oro (`#7A5500`) de las franjas como texto; en oscuro, el azul de Estratégicos `#7FA8FF` (con `#6F9BFF` y el tinte
  más cálido quedaba en 4,4:1).
- **Lo que quedó con colores fijos a propósito (MV-059):** unos 1400 colores en 259 archivos de ilustraciones: la
  ambientación de fechas y estaciones, el gran momento, el logo y sus detalles, las gemas, la hoja del día, la ventana
  del saludo, la estrella de Mien, el cielo y el clima; también el PDF de la cotización. Quedan sin pasar al mecanismo
  (colores de interfaz escritos a mano): el asistente (33), el inicio de cajas (46, casi todos por estación), la barra
  de desarrollo (19), la ficha deslizante de oportunidades (14), la navegación (18), las carpetas de Cotizaciones (7),
  la bienvenida de la configuración inicial (7) y algunos sueltos (portadas de Proyectos, tarjetas de oportunidades,
  cronograma, roles, salud, alertas).

- **Fichas con título (MV-046):** en una ficha (la oportunidad OP-…, el requerimiento) se dejó su título, porque dice qué
  registro es; el título grande se quita solo en la pantalla de cada caja.

- **Qué es «explicativo» (MV-039):** se dejaron los textos de las ventanas que avisan una consecuencia antes de
  confirmar («No se borra: queda en la lista como anulada», «Se pierden los cambios…», «Solo se borra lo que nunca se
  usó…»), las reglas de contraseña al renovarla y las ayudas bajo cada campo (son de los campos, no de la pantalla).
  Todavía no hay íconos de información: lo quitado no se movió a ningún lado.

- **La dirección del navegador** cambia con la caja (cada pantalla conserva la suya, como `/flujo-caja`), así «atrás» y
  los enlaces funcionan; no se anidaron bajo el proceso (Sebastián: no le importa ver direcciones).

- **«Parámetros sensibles»** se tomó como los parámetros que deciden cómo trabaja Techquk (los grupos de arriba) más los
  marcados como sensibles de dinero.
- **Organigrama** se abre solo, sin las pestañas de Usuarios; **Usuarios** conserva roles, conflictos e incompatibles.
- **Las preguntas de una caja de proceso** son la primera de cada pantalla, hasta tres.

## Pendientes que decide Sebastián

- Si se renumeran los códigos de los procesos.
- Si contrato y proyecto pueden ser ejes separados.
- Si el uso de las herramientas se carga como costo al proyecto (MV-028).

## Atajos tomados

- **MV-257:** si es touchpad o rueda se decide con el mismo criterio de MV-247 pero sobre el eje que trae el
  movimiento.
- **MV-255:** el modo de prueba vive en la misma pieza del navegador y se recuerda en la pestaña; hay que quitarlo
  cuando el umbral quede fijo.
- **MV-254:** «texto que se puede seleccionar» se decide en el navegador mirando si el punto donde empieza el arrastre
  cae sobre las letras de un texto con selección permitida; las cosas que se arrastran se reconocen por sus marcas
  (`draggable`, ordenables de tablero y de tabla).
- **MV-250:** la ventana se arma en el navegador desde el bloque JSON de `ModulosDelGesto`; el modo se toma de la
  clase `dark` del documento al abrirla (si cambia mientras está abierta, no se repinta).
- **MV-248 (aviso):** la página lleva en un bloque JSON los módulos visibles de la persona (`ModulosDelGesto`: nombre,
  ícono SVG, descripción, franja y sus colores desde `Proceso`, `Franja` y `AcentoDeFranja`); el navegador arma el
  aviso y la ventana con eso. La barra lateral se marca a mano en el navegador al cambiar, antes de que llegue la
  pantalla nueva.
- **MV-249:** el clic que llega al soltar se anula en el navegador con un indicador («hubo desplazamiento») y la
  selección de texto se apaga con una clase en `<html>` mientras dura el gesto; no se distingue un arrastre que ya
  había empezado antes de girar la rueda.
- **MV-248:** la ventana y el aviso se arman en el navegador copiando el ícono (SVG) y el color de cada módulo de la
  barra lateral (`data-tq-fondo` y `data-tq-tinta`, calculados en `BarraModulos::colores` desde `AcentoDeFranja`); sin
  pruebas automáticas, se probó en Chromium sin pantalla (Alt con rueda, flechas, Esc, Alt rápido, clic derecho +
  rueda, touchpad simulado).
- **MV-247:** el reconocimiento de rueda o touchpad es una heurística en el navegador, sin pruebas en distintos
  equipos; la preferencia viaja a la página como una variable global al cargarla y el menú la actualiza con una línea
  de JavaScript.
- **MV-241:** el gesto lee la barra lateral del HTML (`li[data-tq-barra]`, la marcada con `fi-active`) en
  `nucleo::filament.procesos.gesto-entre-modulos`; el repo original lo hace con la lista de módulos del usuario que ya
  tiene el frontend.
- **MV-239:** el atajo vive en el navegador (`nucleo::filament.filtros-segmentador`): reconoce un grupo por las
  casillas con valor de un mismo componente y la misma propiedad dentro de una columna de filtros, y fija la lista
  entera en el componente. El repo original lo hace como una pieza del componente de filtros, no adivinándolo.
- **MV-238:** la portada «como estaba» se recuerda en el navegador (almacenamiento de la pestaña: dirección y altura
  por cada pantalla), no en el servidor. El «Volver» lo pone el panel arriba de toda ficha que declara a qué portada
  vuelve.
- **MV-237:** el acomodo se mide en el navegador con las posiciones del logo y del buscador (la tira se fija sobre
  la cabecera con su propia capa, por encima de ella), no con un hueco reservado dentro de la cabecera.
- **MV-221:** casi todas las listas traen todo de la base y cortan la página en memoria; en el repo original la
  página la corta la consulta.
- **MV-219:** la barra del buscador se repite en cada pantalla y solo comparte el estilo y los botones; en el repo
  original es un solo componente de «fila de arranque». El buscador de Tickets busca con un `LIKE` sin índice.
- **(v42, MV-198)** El gesto es una pieza de JavaScript en la cabecera de la página que lee la barra de cajas ya
  dibujada (su orden en pantalla y la caja marcada); en el repo original, el frontend tendrá un componente de
  navegación del proceso que expone «anterior / siguiente» y el gesto lo usa.
- **(v41, MV-192)** El buscador y las páginas de Reglas del negocio filtran en la pantalla la lista ya armada (son
  pocas reglas); en el repo original, el endpoint recibe la búsqueda, el tema y la página.
- MV-182: lo que vigila que el encabezado y el pie de los paneles sean opacos es un comando (`nucleo:paneles-opacos`) que revisa el CSS de los módulos; en el repo original es una prueba de navegador que mide su color de fondo.

- **El símbolo de Techquk de la barra lateral** es un SVG copiado de `LogoTechquk::PIEZAS` (`tq-logo-techquk`): si
  cambia la forma del logo, hay que regenerarlo; el de la caja sí sale de las mismas piezas.

- **Tabla y acción sin uso:** `modulos_ocultos` y la acción `nucleo.elegir-modulos` quedan en el código, vacías y sin
  pantalla; el repo original no las construye.

- **La barra lateral interna** la dibuja Filament en cada pantalla: no se conserva entre pantallas, se vuelve a dibujar
  igual y el script le devuelve su desplazamiento y desliza la marca desde donde estaba (se ve quieta).

- **La animación de filas** es un solo script global que mira cada actualización de Livewire; no distingue un filtro de
  otra acción (una fila que cambia de lugar por cualquier motivo también se desliza). Los tableros de tarjetas fuera del
  Tablero de pagos (p. ej. el de oportunidades) no se marcaron todavía.

- **«El contenido aparece debajo, sin ir a otra página»** se logra con la navegación sin recarga de Livewire (MV-037):
  técnicamente cada caja sigue siendo su propia página, que reemplaza solo el contenido. El repo original (Vue) lo hace como rutas hijas dentro de la vista del proceso.
- **El orden se guarda** por una ruta propia (`POST /procesos/{proceso}/orden`), no por una acción registrada, y no
  aparece en Mis preferencias.

- **Qué proceso agrupa qué pantalla** vive en un enum del núcleo (`Proceso`), no en una tabla configurable.
- **Los procesos se recalculan** varias veces por página (inicio, barra, pestañas) sin guardarlos.
- **El reparto en dos columnas** se estima con tres cajas por fila, no con el ancho real de la pantalla.
- **La ventana** usa la fase del cielo calculada al dibujar la página; si la hora cambia, se ve al recargar.
- **La sección del tablero por rol** se dibuja dentro de Mien como HTML, no como un componente con su propia carga.

## Dónde está en el código

- **MV-248 (aviso):** `Nucleo/Navegacion/ModulosDelGesto` (los datos del registro para el gesto) y su bloque
  `data-tq-modulos-gesto` en `procesos/gesto-entre-modulos.blade.php`.
- **MV-248:** `procesos/gesto-entre-modulos.blade.php` (una pieza: clic derecho + rueda, ventana con Alt, aviso) y
  `BarraModulos::colores` (el color de la franja de cada módulo en la barra).
- Largo de las listas (MV-221): `Nucleo/Filament/Paginacion.php`; las tarjetas lo usan por `PaginaDeTarjetas` y las
  tablas por `AppServiceProvider` y su pie en `resources/views/vendor/filament/components/pagination/`.
- Fila de arranque (MV-219): `Nucleo/Filament/Concerns/FilaDeArranque.php` y
  `Nucleo/resources/views/filament/arranque/`; en las tablas la pone un gancho de `AppPanelProvider`.
`app/Modules/Nucleo/Navegacion/Franja.php` y `Proceso.php` (el mapa), `Services/NavegacionService.php`
(`procesos`, `procesoDeRuta`, `porFranja`, `enDosColumnas`), `Filament/Widgets/CajasModulos.php` y su vista
`widgets/cajas-modulos.blade.php`, `Filament/Pages/PortadaProceso.php` (entra a la caja del medio), `views/filament/procesos/pestanas.blade.php` (la
frase y la barra), la ruta del orden en `routes/web.php`, el gancho
`PAGE_START` en `app/Providers/Filament/AppPanelProvider.php`, `views/filament/procesos/gesto-entre-submodulos.blade.php` (el gesto de dos dedos), `Filament/Clusters/Listas.php` y `ReglasNegocio.php`,
`Filament/Resources/Parametros/ParametroNegocioResource.php`, `Mien/RegistroSeccionesMien.php`.

## Cambios desde la versión anterior

- **v62** (2026-12-17): Shift + dos dedos o Shift + rueda de uno en uno, MV-257.
- **v61** (2026-12-17): sin modo de prueba de gestos, MV-256.
- **v60** (2026-12-17): clic izquierdo + dos dedos por rueda o arrastre y modo de prueba, MV-255.
- **v59** (2026-12-17): arrastre vertical con el clic izquierdo, MV-254.
- **v58** (2026-12-17): la ventana de módulos con Alt como el lienzo, MV-250 a MV-253.
- **v57** (2026-12-17): el aviso al cambiar de módulo toma nombre, ícono y colores del registro de procesos (MV-248).
- **v56** (2026-12-17): de uno en uno con el clic izquierdo + rueda, MV-249.
- **v55** (2026-12-17): ventana de módulos con Alt, de uno en uno con el clic derecho y el aviso con el color de la
  franja, MV-248.
- **v54** (2026-12-17): el gesto entre módulos sigue la mano y el touchpad se invierte desde el avatar, MV-247.
- **v53** (2026-12-17): Alt + deslizar entre módulos da la vuelta, MV-246.
- **v52** (2026-12-17): Alt + rueda cambia de módulo, MV-241.
- **v51** (2026-12-17): Ctrl + clic en los filtros de varias opciones alterna solo esa (MV-239).
- **v50** (2026-12-17): toda la tarjeta abre lo suyo; «‹ Volver a <portada>» en las fichas (MV-238).
- **v49** (2026-12-17): los submódulos encogidos suben a la cabecera; deja de haber franja pegada (MV-237, reemplaza
  MV-222).
- **v48** (2026-12-16): Directorio pierde «Catálogo de productos»; una caja puede abrirse con uno de dos permisos
  (Almacén, con el suyo o con el de ver el catálogo) (MV-228).
- **v47** (2026-12-16): Listas en una sola cuadrícula (MV-226).
- **v46** (2026-12-16): la barra del proceso se encoge al bajar (MV-222).
- **v45** (2026-12-16): 9 tarjetas o 20 filas por página en todo el sistema (MV-221).
- **v44** (2026-12-16): un solo techo en todas las portadas y listas (MV-219) y sin textos bajo el título (MV-220).
- **v43** (MV-208): el proceso Recursos humanos usa `tq-hombre-mujer` (48 × 48, en el color del lugar; claro y oscuro).

- **v42** (observaciones-22, punto 6, MV-198): el deslizamiento horizontal con dos dedos pasa al submódulo vecino, en
  círculo, con la entrada de lado; el gesto de «atrás / adelante» del navegador queda desactivado en las pantallas de
  un proceso. Probado simulando la rueda horizontal: Proyectos → Subcontratos → Personal en proyectos y de vuelta hasta
  Contratos, y «atrás» regresa.

- **v41** (observaciones-21, punto 15, MV-192): Reglas del negocio en una sola vista centrada sin menú a la izquierda;
  «Lo que Gerencia fija cada año» pasa a un aviso chico que solo sale si falta algo; buscador; «Ver como tabla» para
  quien administra; frase de 18 px; pie con el último cambio; cuatro reglas por página.

- **v40** (MV-182): el encabezado y el pie de los paneles y ventanas dejan de ser transparentes (el contenido se veía a través al bajar): toman el fondo del panel, con una línea fina que aparece al desplazarse. El chequeo `nucleo:paneles-opacos` revisa que ninguna regla de los módulos los vuelva transparentes (atajo: en el repo original, una prueba de navegador). Auditoría: la línea del encabezado salía siempre (el color llevaba `!important` y le ganaba a la animación); ahora aparece solo al bajar y la del pie se apaga al llegar al final, en claro y en oscuro.

- **v39** (MV-166): la franja Plataforma entera pasa de gris a índigo (caja del inicio con su degradado de estación, título de la franja, barra lateral, cajas del proceso).

- **v38** (MV-165): Sistema pasa del azul pizarra a un índigo vivo, con título, cajas e ícono activo en ese color y la franja de 4 px con los tres colores de la marca; contraste 6,3:1 (botón) y 5,8:1 (texto) en claro.

- **v37** (MV-164): el acento de Sistema pasa de gris a azul pizarra (azul con gris); contraste 6,8:1 en claro.

- **v36** (observaciones-18, punto 9, MV-160): cada módulo se viste con el color de su franja (acento de toda la
  pantalla y la franja de 4 px), siguiendo a la estación; comando de contraste.

- **v35** (observaciones-18, punto 5, MV-159): **la barra lateral**, siempre angosta (íconos; el nombre al pasar el
  mouse; nunca se ensancha). La flecha a la izquierda del logo la muestra u oculta al instante y lo recuerda por
  persona; una cuenta nueva la tiene visible. Se quitaron del menú del avatar «Barra de módulos» (con su interruptor,
  su preferencia y su acción registrada `nucleo.mostrar-barra-modulos`), la elección de módulos por sesión y la
  preferencia oculta «Ancho de la barra». En el celular sigue sin barra ni flecha. La migración borra las
  preferencias viejas: todos parten con la barra visible.

- **v33** (MV-094): pantallas nuevas con los colores del ambiente; regla en interfaz.md.

- **v32** (MV-093): los cambios de la persona en todas sus pestañas.

- **v31** (MV-086): paneles y ventanas sólidos; capa de atrás según de dónde salen; asistente apartado.

- **v30** (MV-085): la caja sigue elegida tras paneles, fichas y «atrás».

- **v29** (MV-084): reordenar cajas sin recargar ni perder la vista.

- **v28** (MV-075): sin el espacio vacío bajo el nombre del proceso (se quita el relleno de 2 rem de la cabecera de
  Filament y su separación baja a 1.5 rem, solo en las pantallas con la barra de proceso).
- **v27** (MV-068): orden original de Gerencia de proyectos Contratos · Subcontratos · Proyectos · Personal asignado ·
  Tareo (Proyectos al centro, la que se abre al entrar); se borró el orden guardado de ese proceso en la base de demo.
  Se quitó «Volver al orden original» en todos los procesos (y el borrado del orden con lista vacía que solo él usaba).
- **v26** (MV-065): doble clic en la estrella de Mien abre su página.

- **v25** (MV-062): el muelle se mueve y se pega al borde.

- **v24** (MV-059): los colores siguen al ambiente.

- **v23** (MV-056): el logo de Techquk, en el azul de Estratégicos en su caja y en la barra lateral.

- **v22** (MV-054): ícono propio de Gerencia de proyectos.

- **v21** (MV-053): el logo de Techquk en su caja y en la barra lateral.

- **v20** (MV-052): el globo de Mien en la barra lateral.

- **v19** (MV-051): las barras laterales se ajustan al alto; sin barra de desplazamiento.

- **v18** (MV-050): sin borde arrastrable; la barra lateral se expande o se comprime con un botón.

- **v17** (MV-049): se quita «Elegir módulos» y lo que guardaba (`modulos_ocultos` y la preferencia
  `navegacion.modulos_barra` se borran).

- **v16** (MV-048): sin título grande en las pantallas con barra lateral interna.

- **v15** (MV-047): sin el haz dentro de un módulo; señal discreta en el contenido si tarda.

- **v14** (MV-046): sin ruta ni título grande; el nombre del módulo bajo la frase.

- **v13** (MV-045): la marca de las barras laterales internas se desliza en vertical.

- **v12** (MV-044): la barra de cajas se conserva entre pantallas y la marca de la elegida se desliza.

- **v11** (MV-043): la señal de carga pasa a ser la franja de energía bajo la barra de arriba.

- **v10** (MV-042): un solo azul de resaltado en todo el sistema.

- **v9** (MV-041): las filas se mueven al filtrar u ordenar.

- **v8** (MV-039): se quitan los textos explicativos de cabeceras, ventanas y secciones.

- **v7** (MV-038): ícono propio de Tickets de ayuda.

- **v6** (MV-037): navegación sin recarga en todo el panel; lo vivo se conserva entre pantallas.

- **v5** (MV-036): la frase pasa debajo de las cajas, chica y apagada; el reordenamiento deja el arrastre del navegador
  y usa el del muelle (copia que sigue al puntero y cajas que se corren en vivo).

- **v4** (MV-035): la portada con cajas que llevaban a otra pantalla y las pestañas con miga se reemplazan por la frase
  y la barra de cajas del proceso arriba de cada pantalla; al entrar, la caja del medio; orden por persona.

- **v3** (MV-034): las cajas suben de 6,5 a 7,5 rem de alto, iguales en toda pantalla.

- **v2** (MV-030 a MV-033): íconos propios de Conseguir el negocio y Postventa; el inicio centrado con la ventana del
  saludo, el saludo grande, la frase y la estrella de Mien (ya no hay caja ancha de Mien); los colores por franja en
  claro y oscuro, con un gris nuevo para Plataforma (reemplaza el supuesto de colores prestados de la v1).
