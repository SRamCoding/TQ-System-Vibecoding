# Ficha · Reglas de la plataforma

- **Estado:** en curso
- **Versión:** v5 (2026-12-11, observaciones-20: avisos en cintas diagonales, MV-174; v4: toda cifra con su detalle, MV-173; v3: el ámbar que se ve ámbar, MV-169; v2: 2026-12-10, la regla del rojo, MV-158; v1: 2026-12-03, observaciones-15)
- **Tramo de la ruta:** ronda de cambios (observaciones-15)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-15.md` (puntos 1, 3, 6 y 7) y ARCHITECTURE.md, «Interfaz».

## Qué hace

Reúne lo que vale para todas las pantallas sin que cada una lo haga por su cuenta: cómo se cierra lo que se abrió con
Esc, cómo se abre algo en otra pestaña, qué parte de la pantalla se actualiza al paginar o filtrar, y qué encuentra el
buscador de arriba. Cada regla está escrita en ARCHITECTURE.md para que lo nuevo la cumpla solo.

## Decisiones de Sebastián

- **MV-174** (cruza módulos) · Los avisos de una tarjeta con portada van en cintas diagonales sobre la portada (coral o ámbar, en mayúsculas; varias juntas, la más grave arriba, hasta tres con «+N MÁS»; con dos o tres, la frase corta), de las mismas reglas que su filtro; cada aviso declara texto completo y frase corta; una sola pieza. Se quita la pastilla «● Costo» de Proyectos.
- **MV-173** (cruza módulos) · Toda tarjeta de cifra se presiona y abre «De dónde sale»: cómo se calcula, lo que la compone (cada fila abre su ficha) y «Ver en la lista» con el filtro equivalente cuando hay lista. Una cifra nueva siempre trae su detalle.
- **MV-169** (cruza módulos) · El ámbar es un dorado oscuro que se distingue del coral en tono y en luminosidad (texto en claro #7D5300, barra #D69A1E, en oscuro #F2C25B), en un solo lugar para todo el sistema, con su vigilancia.
- **MV-158** (cruza módulos) · Rojo (coral) solo para pérdida clara de dinero (margen o resultado negativo, gastó más de lo que vendió, caja proyectada en negativo) y para lo vencido o bloqueante (entrega atrasada, certificación vencida, habilitación incompleta, factura vencida sin cobrar). Ámbar: falta o va atrasado frente a una meta o lo esperado. Verde: se cumple. Gris o texto normal: sin juicio. Regla en `docs/convenciones/interfaz.md`.
- **MV-130** (plataforma) · Esc cierra lo último que se abrió, una capa por vez, y el foco vuelve a lo que la abrió;
  si en una ventana hay algo escrito sin guardar, pregunta antes de descartarlo.
- **MV-131** (plataforma) · Ctrl + clic (Cmd + clic) y la rueda abren en otra pestaña cualquier cosa que lleve a otra
  pantalla; el clic normal sigue igual. Todo lo que navega es un enlace de verdad.
- **MV-132** (plataforma) · Paginar, filtrar, buscar, ordenar, cambiar de pestaña interna o abrir un panel actualiza
  solo esa parte: sin la franja de carga, sin perder el scroll ni lo escrito; la franja queda para cambiar de pantalla.
- **MV-135** (plataforma) · La columna de Mien anclado vive en el diseño general: la app se acomoda a su izquierda
  (detalle en `op-mien.md`).
- **MV-147** (plataforma) · Un enlace que sale de una cifra, una alerta o un pendiente lleva a lo que nombra, ya
  filtrado o abierto en su sección, y la URL guarda el filtro.
- **MV-148** (plataforma) · Lo que sale de una cifra, una nube, una alerta o un pendiente se abre en otra pestaña, con
  un «↗» chico al pasar el mouse.
- **MV-153** (plataforma) · La cuenta de la nube «De dónde sale» va hacia abajo, como una boleta (dos si la cifra tiene
  dos tiempos), sin lo que vale cero, y con la frase del porqué. Reemplaza en MV-146 la cuenta en una línea.
- **MV-146** (plataforma) · Cada número importante abre la nube «De dónde sale» con números: la cuenta, cada término
  con su origen y su enlace, lo que la forma y el alcance. Una sola pieza para toda la app.
- **MV-137** (plataforma) · Con Mien anclada, todo lo pegado al borde derecho de la ventana respeta el ancho de la
  columna, en cada pantalla y después de cada navegación (detalle en `op-mien.md`).
- **MV-136** (plataforma) · El clima de cada sede (Open-Meteo, desde el servidor, 30 minutos) y la preferencia «Tu
  sede» de cada persona; lo usa «Tu día» de Mien (detalle en `op-mien.md`).
- **MV-134** (plataforma) · El buscador de arriba busca de verdad: documentos, personas, pantallas y acciones de
  todos los módulos, según los permisos, en una ventana centrada con Ctrl + K o «/», agrupado y resaltado.

## Pantallas y navegación

- **Esc (MV-130).** En cualquier pantalla, Esc cierra lo de más arriba: un globo, un menú desplegable (el del
  usuario, el de acciones, el de rol de Mien, los chips de filtros), un panel deslizante (los propios de Catálogos,
  Roles, Alertas, Plantillas, Configuración inicial, el árbol de partidas, la ficha de una oportunidad, la portada de
  presupuestos, la IA; y los de Filament), una ventana de acción, la campana, el buscador, el chat y el menú del
  asistente, la cuadrícula del muelle y su formulario, la agenda del muelle, el gran momento y la ventana del modo
  desarrollo. Si hay una ventana encima de un panel, el primer Esc cierra la ventana y el segundo el panel. Al
  cerrar, el foco vuelve al botón, la tarjeta o la fila que la abrió. En una ventana de acción con algo escrito,
  pregunta «Hay algo escrito sin guardar. ¿Descartarlo y cerrar?»; si se responde que no, sigue abierta. Si no hay
  nada abierto, Esc hace lo que hacía en ese lugar (deshacer una celda del tareo, borrar un buscador).

- **Otra pestaña (MV-131).** Ctrl + clic, Cmd + clic, Shift + clic o la rueda sobre cualquier cosa que lleva a otra
  pantalla la abren en otra pestaña: enlaces, filas de tablas (las de Filament y las propias, como los ítems del
  Almacén), cajas del inicio y de los procesos, tarjetas de Campañas, enlaces del muelle, de la campana y de los
  paneles. Las tarjetas que con un clic abren su panel y con doble clic su ficha (Contratos, Subcontratos): Ctrl + clic
  o la rueda abren la ficha en otra pestaña sin abrir el panel.

- **Solo cambia esa parte (MV-132).** Las tablas de Filament y las listas propias ya paginan, filtran y ordenan sin
  recargar. Las pestañas internas que son páginas distintas (Asignación/Tareo, Personas/Planilla en Fichas laborales,
  las vistas de Oportunidades) cambian sin recargar, sin la franja de carga de arriba y sin mover el scroll. Si un
  cambio interno tarda más de un segundo, el contenido se atenúa y una línea fina corre arriba de él (MV-047).

- **Buscador (MV-134).** En la barra de arriba, al lado de la campana, un campo «Buscar… Ctrl K» (⌘ K en Mac). Clic,
  Ctrl + K o «/» (si no se está escribiendo en otro campo) abren una ventana centrada con el campo grande y el foco en
  él. Busca mientras se escribe (pausa de 200 ms, desde 2 letras), sin que importen tildes ni mayúsculas y tolerando
  errores chicos de tipeo («camras» encuentra «cámaras»). Resultados agrupados por tipo, en este orden: Pantallas,
  Acciones, Proyectos, Contratos, Oportunidades, Cotizaciones, Convocatorias del SEACE, Licitaciones, Personas y
  empresas, Productos, Requerimientos, Órdenes de compra y servicio, Facturas de proveedor, Facturas emitidas,
  Fondos, Colaboradores, Actividades de tu agenda, Subcontratos y Tickets de postventa. Cada resultado con el ícono
  de su tipo, el texto encontrado resaltado en amarillo suave y un dato de contexto («Agrícola Pampa Verde S.A.C. ·
  cerrado», «RUC 20481562300 · S/ 3,483.23 · por programar»). Máximo 5 por grupo con «Ver todos» (hasta 40 de ese
  tipo, con «Volver»). Vacío: «Búsquedas recientes» (chips, hasta 6) y «Abiertos hace poco» (hasta 6). Flechas para
  moverse, Enter abre (sin recargar), Ctrl + Enter en otra pestaña (la ventana queda abierta), Esc cierra; cada
  resultado es un enlace de verdad (Ctrl + clic, rueda). La búsqueda global de Filament se apaga.
- **A dónde lleva cada tipo:** proyecto, contrato, oportunidad, cotización, licitación, persona o empresa, producto,
  requerimiento, orden y ticket, a su ficha; una factura, a su ficha de factura; una convocatoria, a la bandeja
  filtrada por su nomenclatura; un fondo, a Fondos con su panel abierto; un colaborador, a Fichas laborales con su
  panel abierto; una actividad, a su oportunidad (o a Mi agenda); un subcontrato, a su ficha.
- **Acciones:** «Registrar factura de proveedor», «Registrar actividad», «Registrar persona o empresa», «Pedir
  personal» y «Calcular la planilla del mes»: abren su pantalla con su ventana ya abierta. **Pantallas** además de las
  cajas: «Flujo de caja» (Caja y bancos), «Planilla» y «Tareo».

- **La boleta (MV-153):** la cuenta de la nube ya no es una ecuación en una línea. Cada boleta, en su recuadro: su título
  en palabras («**Hoy** · lo hecho hasta ahora»); una línea por concepto: el signo al inicio (− o +; la primera sin
  signo), el nombre, el monto a la derecha (cifras alineadas) y debajo, chico, de dónde viene con su «Ver ↗»; la
  etiqueta «proyectado» si es estimado; una raya; y «**= Pierdes S/ 118,077**» en negrita (coral si pierdes, verde si
  ganas); debajo, chico, «118,077 ÷ 3,098,813 = −3.8 %». Los conceptos que valen cero no salen; si importa decirlo, una
  nota en cursiva al final («Ningún proyecto terminado este año»). Debajo de las boletas, en un recuadro azul suave,
  **el porqué**: en el margen «Te falta cobrar S/ 716 k y te falta gastar S/ 1.18 M: la pérdida va a crecer.» y «Casi
  todo viene de PRY-2026-0001 · Red de datos… (pierde S/ 683 k al terminar).» (si un proyecto pesa más de la mitad);
  en vendido, «Llevas el 57 % de la meta y a hoy se esperaba el 93 %: te faltan S/ 1.64 M para ir al día.»; en
  facturado y cobrado, lo que falta y qué proyecto pesa más; en costo real, qué origen pesa más; en las metas
  sugeridas, por qué sube o se repite; en fianzas, cuántas vencen en 7 días; en las cifras de Mien, la fila que pesa
  más («Lo que más pesa es X: 40 % de «monto»»). Las nubes sin boleta muestran sus términos igual, hacia abajo, con la
  cuenta corta debajo de una raya. La cifra «Margen hoy → al cierre» de Mien abre la misma nube de Así va Techquk.
- **De dónde sale (MV-146):** al tocar una cifra se abre un panel al costado (Esc lo cierra) con: arriba el nombre y el
  valor de la cifra; la **cuenta** en una línea («Σ 3 contratos = 2,546,516 ÷ meta 4,500,000 = 56.6 %»); **Cada
  término** con su signo, nombre, monto (cifras alineadas a la derecha), de dónde viene («Facturación · 14 facturas de
  4 proyectos») y «Ver ↗» a esos registros (otra pestaña), con la etiqueta «proyectado» si es estimado; **Lo que lo
  forma · N**, una tabla con los más grandes primero, 8 a la vista y «+ N más», cada fila con «Abrir ↗»; y al pie el
  **alcance** en letra chica («Sin IGV · proyectos del año 2026 · meta 15.00 % (Metas del año) · calculado a las
  10:41»). Hoy en Así va Techquk (las cuatro cifras, con términos), «¿Cuánto se ganó?» (vendido, costo real por origen,
  margen) y Mien (las cifras de cada rol, con su cuenta y sus filas).

## Operaciones

Ninguna: son reglas de presentación (el buscador solo lee).

## Datos

- Lo reciente del buscador se guarda por persona en la caché (`buscador.busquedas.<id>` y `buscador.abiertos.<id>`,
  seis de cada uno).
- Demo (`BuscadorCasosSeeder`): el Gobierno Regional de Valle Norte lleva el nombre comercial «GORE Valle Norte»;
  Importaciones Andinas de Seguridad S.A.C. tiene RUC 20481562300 (dígito verificador válido) y sus facturas lo
  siguen. Así «gore» trae proyecto, contrato, oportunidades, convocatoria y la empresa; «20481», la empresa, sus
  órdenes, su factura y una convocatoria; «cámaras», diez tipos; «planilla», la pantalla y la acción; «registrar»,
  las acciones y convocatorias.

## Reglas y números

- **Cintas (v5, MV-174), pieza `nucleo::filament.cintas`.** Cruzan la portada por el medio en diagonal (−14°), dentro
  de ella (no tapan código, título, cliente ni pie; la etiqueta de estado y la de línea quedan encima, en su esquina).
  Una: el texto completo. Dos o tres: la frase corta, más delgadas; juntas, como mucho el 44 % del alto de la portada
  (su grosor sale del alto de la portada). Más de tres: dos y la tercera «+N MÁS». Coral #C2532F con texto blanco;
  ámbar de barra #D69A1E con texto #2B1D00 (AA). Orden: coral antes que ámbar.
  - **Proyectos** (portada con dibujo o foto): los avisos del filtro «Salud» (`RegistroFiltrosSalud`; cada
    `FiltroSalud` declara `cinta()` y `cintaCorta()`), así lo que marca la cinta es lo que filtra: Costo en riesgo
    «COSTO EN RIESGO» / «SOBRECOSTO» (coral), Plazo vencido «PLAZO VENCIDO» / «VENCIDO» (coral), Con partidas
    excedidas «PARTIDAS EXCEDIDAS» / «EXCEDIDO» (ámbar), Jefe inactivo «JEFE INACTIVO» / «SIN JEFE» (ámbar). Sin la
    pastilla «● Costo».
  - **Oportunidades › Mis oportunidades** (portada con la foto o el dibujo de la línea): Cierre estimado vencido
    «CIERRE VENCIDO» / «VENCIDA» (coral; incluye el plazo vencido de su licitación) y Atascada «ATASCADA» (ámbar), de las
    reglas del filtro «Atención»; Margen negativo «MARGEN NEGATIVO» / «PIERDE» (coral), Margen bajo «MARGEN BAJO» /
    «BAJO MARGEN» (ámbar) y Sin respuesta «SIN RESPUESTA» (ámbar), de lo que ya marca la tarjeta. Los textos, en
    `FiltrosOportunidades::AVISOS`.

- **Toda cifra con su detalle (v4, MV-173).** Pantallas con sus cifras presionables (la lista completa con lo que
  explica cada una, en la decisión MV-173): Oportunidades (fila de cifras de sus cuatro vistas y los indicadores de la
  ficha), Demanda y selección, Remuneraciones, Tareo, Contratos, Presupuesto de la empresa, Subcontratos, Por pagar,
  Fondos, Cobranzas, Caja y bancos (cuentas y las cajas bajo la curva), Almacén, Postventa › Servicio y costo,
  Campañas, Canales y la ficha de campaña, el Resumen de la ficha del proyecto y Metas del año; ya lo tenían Mien, su
  globo, Así va Techquk y Margen por proyecto. «Ver en la lista» lleva a la lista con su filtro en la dirección:
  Oportunidades `?atencion[0]=atascadas|cierre-vencido`, Demanda `?filtro=buscando`, Tareo `?agrupar=partida`,
  Contratos `?filtro=vigentes|vencidos`, Presupuesto `?chip=pasados`, Subcontratos `?filtro=por_aprobar|por_pagar`,
  Por pagar `?filtro=vencidas|por_vencer`, Fondos `?filtro=por_rendir`, Cobranzas `?tramo=vencido` (tramo nuevo: todo
  lo atrasado), Caja y bancos `?cuenta=`. Direcciones nuevas para abrir un registro desde una fila: `/vacantes?vacante=`,
  `/personal?ficha=`, `/presupuesto-empresa?linea=`, `/por-pagar?factura=`, `/fondos?fondo=`.

- **El ámbar (v3, MV-169):** texto en claro #7D5300 (6,2:1 sobre el fondo), barra en claro #D69A1E, texto y barra en
  oscuro #F2C25B (8,5:1), fondos suaves #FBF3DC y #3F3520; todos con el leve toque del ambiente. Contra el coral
  (#C2532F en claro, #F87171 en oscuro): distancia oklab 0,139 y 0,201, luminosidad 1,47:1 y 1,67:1. Se unificaron las
  variables de ámbar de 18 vistas (gerencia y su barra del margen, Mien y su globo, columna de Mien, las dos nubes,
  la curva de caja, Finanzas, Personal, Demanda y selección, ficha laboral, tareo, Contratos, subcontratos, la
  licitación, la agenda, las tarjetas de oportunidades, la cartera y el comparativo del presupuesto de la empresa) y
  la paleta `warning` de Filament (antes su naranja).

- **Qué color lleva un dato (v2, MV-158).** Coral solo para (1) pérdida clara de dinero y (2) lo vencido o que bloquea;
  ámbar para ir atrasado o bajo una meta o lo esperado (incluye lo que vence pronto pero aún no vence); verde si se
  cumple; gris o el texto normal si no hay juicio. La cifra, su barra y su nota van en el mismo tono. Lo que cambió de
  coral a ámbar (revisado en todo el sistema): Ventas del año y Días de cobro (Metas del año); Metas por ejecutivo
  (Resultados CRM, antes coral bajo 50 %); Avance valorizado (Mien); avance atrasado de contratos y su borde; cartas
  fianza por vencer (coral solo vencidas; en Así va, ámbar); servicios recurrentes por vencer; la curva de caja bajo el
  colchón (coral solo si el saldo queda negativo); la flecha ↘ del margen; causas y diferencia de «Del margen
  presupuestado al real» (coral si el proyecto termina perdiendo); «margen bajo» positivo de una oportunidad; plazos de
  licitación por vencer (coral solo vencidos); «¿Cuánto puedo bajar?» bajo el mínimo (sin dato: gris); «Más barato en
  promedio»; disponibilidad bajo la meta, SLA por vencer y «Por cotizar» (Postventa); plazo cumplido bajo meta, equipos
  que fallan, clientes con baja nota y margen con postventa que bajó; «Le pagas más de lo que cobraste»; último precio
  en un requerimiento; partida congelada sobre lo presupuestado; horas reales sobre el estándar, tareo y asignación por
  encima de la jornada; flujo neto mensual negativo (saldo negativo sigue coral); meta anual sin fijar en Reglas.
  Lo que sigue en coral: márgenes y resultados negativos, «Van a perder», costo sobre lo vendido, saldos negativos,
  penalidades, lo vencido (pagos, facturas, hitos, entregas, agenda, tareo sin cerrar, rendiciones tardías), SCTR o
  habilitación incompleta, requisitos que bloquean un cobro o una licitación, y las acciones destructivas.

- **Qué es la capa de arriba:** cada capa recibe un turno cuando aparece (tras un clic, una tecla o una respuesta del
  servidor); la de turno más alto está arriba y, a igual turno, la que está dentro de la otra. Una capa que se cierra
  por cualquier camino pierde su turno; al volver a abrirse queda arriba.
- **Qué la abrió:** el último botón, enlace, fila o campo presionado antes de que apareciera (si no está dentro de
  ella).
- **Escrito sin guardar:** cualquier tecleo o cambio de campo dentro de la capa desde que se abrió.
- **No se interceptan:** un `<select>` nativo o un combobox abierto cierran su lista primero, como siempre; un
  buscador con texto marcado `data-esc-borra` (el del calendario del muelle) se borra primero y el siguiente Esc
  cierra la capa.

## Supuestos sin confirmar

- (v5, MV-174) Contratos y Subcontratos no tienen portada (sus tarjetas no llevan dibujo ni foto): siguen con su borde
  lateral y su línea de aviso con ícono. Si Sebastián quiere cintas ahí, primero les hace falta una portada.
- (v5, MV-174) En Oportunidades, además de los dos avisos de «Atención», van en cinta el margen negativo o bajo y la
  propuesta sin respuesta, que ya marcaba la tarjeta (sus etiquetas y líneas siguen debajo, con el dato).
- (v4, MV-173) Sin detalle a propósito: las cifras dentro de un panel o una ficha que ya es panel (sueldo, vacaciones y
  CTS del panel de la persona; panel del fondo y de la factura), las metas por tipo de negocio o sede (no hay un
  servicio por línea), los gráficos que ya muestran su desglose (¿Por qué perdemos?, Metas del trimestre, Satisfacción),
  los totales vivos de un formulario (oferta económica de la licitación), las tarjetas de trabajo (Para el contador) y
  «Qué alimenta Mien» (su tabla ya es el desglose).
- (v4, MV-173) Las filas abren en otra pestaña, como siempre en la nube. La mano de obra lleva a la ficha del proyecto
  (una partida no tiene pantalla propia). Las filas de Canales no tienen enlace (un canal no tiene ficha).
- (v4, MV-173) La lista de «Penalidad en riesgo» (vencidos) puede incluir contratos cuya penalidad ya llegó al tope.
- (v3, MV-169) El texto ámbar en claro es #7D5300 y no el #946200 que se pidió «del orden de»: con #946200 el texto
  ámbar y el coral tenían casi la misma luminosidad (1,14:1) y no se cumplía «diferenciarse también en luminosidad».
- (v3, MV-169) Los colores de los dibujos (portadas, ambientaciones) y de las categorías de la bandeja del SEACE no
  son datos: no cambiaron.
- (v2, MV-158) Las partidas y líneas del presupuesto de la empresa que pasan el 100 % siguen en coral: exceder el
  presupuesto pide una aprobación aparte (bloquea). Si Sebastián lo ve como «se consume más rápido», pasan a ámbar.
- (v2, MV-158) El semáforo del proyecto (`DineroDelProyecto`, rojo al pasar el parámetro «semáforo rojo») no cambió.
- (v2, MV-158) La urgencia de los pendientes de Mien (grupo «Urgente») no es un color de dato: no cambió. Tampoco los
  estados finales (Perdida, Desierta, Resuelto, Anulado, Rechazado), las vacantes que faltan este mes (bloquean) ni los
  acentos de la bandeja SEACE (categorías).
- (v2, MV-158) «Penalidad en riesgo» sigue en ámbar: todavía no es pérdida.
- **MV-147:** revisados Mien («A vigilar»: la partida excedida abre el proyecto en «Partidas de control»; el subcontrato,
  su ficha), las cifras de «Así va Techquk» y «Lo que viene». Los pendientes de Mien ya llevaban a su lugar. El globo de
  la estrella es una vista previa: sus enlaces siguen siendo navegación (misma pestaña, con Ctrl + clic aparte).

- **MV-153:** la frase del porqué en las nubes de Mien que vienen del formato de panel es automática (la fila más
  grande de la primera columna con montos); algunas de esas cifras merecerían una frase propia.
- **MV-146:** la nube va como panel al costado (los desgloses son largos). Las cifras de Mien pasaron al formato nuevo
  con su cuenta, sus filas y su alcance, pero todavía sin la fila de términos con su origen (esa la tienen las de
  Techquk); los contadores de pendientes de Mien y del globo aún no abren su nube.

- **Buscador:** cada palabra tiene que aparecer (o una parecida) en alguno de los campos del tipo; los códigos y
  números van tal cual (PRY-2026-0001 no trae PRY-2026-0002). Las actividades son solo las de quien busca. Las
  convocatorias del histórico no entran. Al reabrir la ventana queda lo último escrito, seleccionado (se reemplaza al
  escribir). Se busca en la base en cada tecla, sin índice aparte: con los datos de demo responde en 50 a 200 ms.

- Shift + clic también abre en otra pestaña (el navegador lo abre en otra ventana en los enlaces de verdad).

- Solo las ventanas de acción (y los formularios propios marcados para eso, como «Agregar aplicación» del muelle)
  preguntan antes de descartar lo escrito; un globo, un menú, un chat o un buscador se cierran sin preguntar.

## Atajos tomados

- (v4, MV-173) El Resumen del proyecto (componente anidado) abre su propio modal con la misma vista de la nube; el texto
  de cada línea vive en su clase de tarjeta. Remuneraciones y el Resultado real leen tablas de su módulo directo. Cada
  tarjeta presionable lleva su estilo de realce en el CSS de su pantalla; las de Metas son `div role=button` (tienen
  dentro el botón «Cambiar»).
- El buscador consulta cada tabla con `ILIKE` sobre `unaccent` y `strict_word_similarity` de pg_trgm, sin índices ni
  un índice de búsqueda aparte; el repo original puede necesitar índices trigram o un motor de búsqueda.
- Lo reciente vive en la caché, no en una tabla.

- El manejador reconoce las capas de Filament por sus clases (`.fi-modal-open`, `.fi-dropdown-panel`) y cierra la
  ventana y el desplegable con sus métodos de Alpine. En el repo original (Vue) es un servicio de capas al que cada
  componente se suscribe al abrirse.

## Dónde está en el código

- `app/Modules/Nucleo/resources/views/filament/capas.blade.php` (el manejador; se carga en el `<head>` desde
  `AppPanelProvider`).
- Las capas propias: `data-tq-capa` y `x-on:tq-cerrar` en sus vistas.
- `app/Modules/Nucleo/resources/views/filament/enlaces.blade.php` (`data-tq-enlace` y `data-tq-ficha`).
- Buscador: `app/Modules/Nucleo/Buscador/` (`RegistroBuscador`, `TipoBuscable`, `Resaltar`), el componente
  `Nucleo/Filament/BuscadorGeneral.php` con su vista `buscador-general.blade.php` y cada `Buscador/Buscables<Modulo>.php`.
