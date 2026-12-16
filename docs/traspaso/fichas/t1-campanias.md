# Ficha · Campañas y leads (CRM-07)

- **Estado:** en curso (v12, ronda de cambios; la v1 quedó aprobada)
- **Versión:** v13 (Marketing, en turquesa, MV-223 y MV-224)
- **Tramo de la ruta:** T1
- **Aprobada:** 2026-11-19 · etiqueta `aprobado/t1-campanias-v1`
- **Fuentes del diseño (v3):** `docs/vibe/pedidos/observaciones-7.md` (punto 6) y `lienzos/campanias/` (`Main.dc.html`,
  `Clientes.dc.html`; `Pac.dc.html` en espera).
- **Fuentes del diseño:** `docs/diseno/v4/parte-2-crm.md` (paso 6, «Leads y conversión»); `crm-pantallas.md` (CRM-07:
  campañas y leads, convertir lead, detalle de campaña, nueva campaña); DBML `campanias`, `leads`.

## Qué hace

Recibe los contactos que llegan por ferias, la web o referidos (leads), los atiende y los convierte en oportunidades
solo después de revisar coincidencias: si la organización ya es cuenta (por RUC o por nombre parecido), se usa esa;
«Crear una cuenta nueva de todas formas» existe, pero es la última opción. Al convertir, el origen del lead pasa tal
cual a la cuenta y a la oportunidad. Cada campaña muestra cuántos leads trajo, cuántos se convirtieron, cuánto suman
sus oportunidades y cuánto costó cada lead. Como dice el v4, en Techquk el negocio entra por convocatorias: este
módulo es el último del CRM.

## Decisiones de Sebastián

- **MV-223** (ficha) · La caja se llama **Marketing**; adentro siguen Campañas · Canales · Volver a vender. La
  dirección `/campanias` no cambia.
- **MV-224** (ficha) · Todo lo elegido y el embudo, en el color de la franja (turquesa); verde solo para el
  resultado; el veredicto casi blanco; un solo aviso de presupuesto pasado, al pie.
- **MV-207** (ficha) · Campañas con la forma de las demás portadas: vista, periodo y filtros en la columna izquierda; una sola franja de resumen con el retorno en grande; tarjetas de tres en fila. Canales y Volver a vender, con el mismo estilo. Reemplaza la cabecera y las cinco cifras de MV-202 y la forma de la tarjeta de MV-201.

- **MV-202** (ficha) · Cabecera común de Campañas · Canales · Volver a vender: cambio de vista con su cantidad, un solo periodo «Este mes · Trimestre · Año» para las tres (por defecto Trimestre, en la dirección) y «+ Nueva campaña». Campañas: cinco cifras del periodo y tarjetas en dos columnas, cuatro por página. Canales en lista (no tarjetas) que nunca queda vacía: si el periodo no tiene contactos, muestra el siguiente más amplio con una franja que lo dice y «Ver solo este mes». Volver a vender: tres tarjetas con oferta, cantidad, «podrían ser S/ …», tres clientes con su motivo y monto, «Ver los N ›» al centro y «Crear campaña con estos». Reemplaza de MV-098 la tarjeta por canal y su periodo propio.

- **MV-201** (ficha) · La tarjeta de cada campaña dice primero si valió la pena: cabecera (nombre; tipo · fechas; estado en pastilla), el veredicto en un recuadro de color (retorno en grande y su frase; debajo, lo esperado), el embudo dibujado como embudo, la plata en una línea y los avisos al pie. Mismo contenido, otro orden y estilo.

- **MV-106** (ficha) · La sección «Mis clientes» se llama «Volver a vender» (chips: Campañas · Canales · Volver a vender); la dirección vieja lleva a la nueva.

- **MV-105** (ficha) · Retorno real (margen de lo ganado ÷ gastado; en ejecución, el margen actual del proyecto) en verde o coral y retorno esperado (margen previsto × probabilidad ÷ gastado) en gris; los dos si hay ganadas y abiertas; «sin gasto» sin gasto. Calculado al mirar.

- **MV-104** (ficha) · Clic en la tarjeta abre la ficha de la campaña (cabecera, cifras en grande, pestañas Contactos · Oportunidades · Gastos · Seguimiento · Actividad); los atajos de la tarjeta y «Registrar gasto» se abren en una ventana al medio.

- **MV-103** (ficha) · Cada contacto que llega es nuevo o ya registrado (teléfono, correo o RUC); el ya registrado no se duplica. Tarjetas de Campañas y Canales: contactos sin barra, oportunidades «N de X» y ganadas «N de X» con barra.

- **MV-098** (ficha) · Sección «Canales» en Campañas: una tarjeta por canal con leads, calificados, ganados, ganado, margen, gasto, costo por lead y retorno del periodo (mes, trimestre o año); clic lleva a Mis oportunidades filtrado por Por calificar y ese canal.

- **MV-097** (cruza módulos) · Cada lead lleva su canal (catálogo «Canales de los leads» con ícono); la campaña también. Filtro «Origen» en Mis oportunidades. La landing crea leads en `POST /entrada/leads` con clave, casilla trampa y límite por minuto; aviso en Mien.

- **MV-079** (cruza módulos) · Campañas con su retorno (gasto real, margen de lo ganado, formulario y QR) y Mis clientes
  (tres grupos y campañas a clientes con su seguimiento como tareas). Radar del PAC: primero investigar y avisar.
- **MV-074** (cruza módulos) · Los leads son tarjetas «Por calificar» en la lista de Oportunidades (Calificar /
  Descartar); `/leads` lleva ahí. Reemplaza la pestaña de MV-024.
- **MV-024** (cruza módulos) · Los leads son la primera etapa del embudo («Por calificar»); Campañas muestra resultados.
- **MV-005** (ficha) · Va al final del tramo 1.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Colores de la portada** (v13, MV-224): la vista y los filtros elegidos, sus puntos y la barra del embudo usan el
  acento de la franja (oportunidades en claro, ganadas en fuerte). Estado: «En curso» en turquesa suave,
  «Planificada» en azul, «Terminada» en gris. Veredicto: fondo con 4 % del color, borde fino, número en verde (desde
  1×) o coral, frase en gris oscuro. «Invertido» siempre en negro. Desde 1280 px, tres tarjetas por fila; nueve por
  página. Donde esta ficha diga morado o «la caja Campañas», manda esto.
- **Forma de las tres vistas** (v12, MV-207, lienzo `campanias-portada/Campanias.dc.html`; **manda sobre lo que v10 y v11
  dicen abajo** de la cabecera, las cifras y la tarjeta): arriba a la derecha, «+ Nueva campaña». A la izquierda, una
  caja con la vista en vertical (ícono, nombre, cantidad; la elegida en morado) y otra con el periodo y, solo en
  Campañas, los filtros: Estado (Todas, En curso, Planificada, Terminada; una a la vez), Resultado (Valió la pena —1× o
  más—, Todavía no vuelve —con gasto y menos de 1×—, Con contactos sin atender) y Tipo (los de campaña), con su cantidad
  en el periodo, y «Limpiar filtros». Filtros, búsqueda y orden quedan en la dirección.
- **Franja de resumen de Campañas:** el retorno del periodo en grande en un recuadro (verde desde 1×, coral si menos,
  gris «sin gasto») con «Este trimestre · Por cada S/ 1 invertido en campañas volvieron S/ 17.00 de ganancia»; al lado
  Invertido (de S/ …), Contactos (S/ … cada uno), Oportunidades (N % de los contactos) y Ganado (en N proyectos). Cada
  una abre su «De dónde sale». La franja es del periodo: los filtros no la cambian.
- **Tarjeta:** nombre, estado en pastilla y menú «⋯»; «tipo · fechas»; el veredicto en su recuadro («7.7× · Por cada
  S/ 1, volvieron S/ 7.70 de ganancia · + 67.3× esperado…»; «sin gasto · No costó nada y ya trajo un proyecto»; «— ·
  Todavía no empieza · presupuesto S/ 2,000.00 · empieza el 12/01»); una barra morada (ganadas fuerte, oportunidades
  suave, sobre el total de contactos) con «12 contactos → 2 oportunidades → 1 ganada» (cada cifra abre su lista);
  «Invertido … · Ganado …» (invertido en coral si pasó su presupuesto; abre los gastos); avisos con un punto: ámbar
  contactos sin atender, coral «Se pasó del presupuesto de S/ …», gris clientes en el seguimiento. Nueve por página.
- **Canales:** la franja lleva en grande el retorno del canal que más rinde, y Contactos, Calificados y El que trae más
  en chico; debajo, la lista de siempre. **Volver a vender:** en grande lo que podrían volver a comprar todos los grupos
  (abre su cuenta por cliente) y los tres grupos en chico (abren su lista); debajo, las tres tarjetas de siempre.

- **Cabecera común** (v11, MV-202, lienzo `campanias-tarjetas/Cabecera.dc.html`): a la izquierda el cambio de vista
  segmentado «Campañas · 9 · Canales · 10 · Volver a vender · 13» (campañas del periodo, canales con contactos en lo que
  muestra Canales, clientes de los tres grupos); a la derecha el periodo «Este mes · Trimestre · Año» (vale para las
  tres; por defecto Trimestre; queda en la dirección como `periodo`, la vista como `seccion`) y «+ Nueva campaña»
  (panel lateral, como antes). Cambiar de periodo vuelve a la ampliación automática de Canales.
- **Vista Campañas** (v11, lienzo `Campanias.dc.html`): cinco cifras del periodo (Invertido «de S/ … presupuestado»;
  Contactos «S/ … por contacto»; Oportunidades «N % de los contactos»; Ganado «en N proyectos»; Retorno en verde o coral
  con «+ N× esperado»), cada una con su «De dónde sale». Debajo las tarjetas (MV-201) en dos columnas, cuatro por página
  con el pie común de páginas (MV-191). La planificada va al final y dice «sin gasto · todavía no empieza» con su
  presupuesto y fecha de inicio.
- **Vista Canales** (v11, lienzo `Canales.dc.html`), en lista: cuatro cifras (Contactos del periodo «por N canales»;
  Calificados «N % de los contactos»; El que trae más «84 contactos · 1 ganado»; El que rinde más, en verde, «38.7× de
  retorno»). Encima de la lista, «Probar la entrada de la página web» y el orden (contactos, ganado, retorno; por defecto
  contactos). Una fila por canal con contactos: ícono, nombre y nota (anuncios, formulario de contacto, el nombre de la
  feria…); barra en capas contactos → calificados → ganados en tres turquesas y el texto «42 contactos → 5 calificados →
  0 ganados»; ganado; gastado con «S/ … por contacto» o «sin gasto»; retorno en pastilla verde (1× o más), coral (menos)
  o gris «sin gasto». Clic en la fila: Mis oportunidades filtrado por ese canal. Al pie, en gris: «Sin contactos en el
  trimestre: Otro». Si el periodo elegido no tiene ningún contacto, se muestra el siguiente más amplio que sí tenga (mes
  → trimestre → año) con la franja turquesa «Este mes todavía no entró nadie por ningún canal, así que se muestra el
  trimestre» y «Ver solo este mes», que muestra el vacío con ese mismo texto y un enlace para volver al más amplio.
- **Vista Volver a vender** (v11, lienzo `Volver.dc.html`): tres tarjetas en fila (Garantía por vencer en 90 días,
  Instalado hace 3 años o más, Solo nos compraron de una línea), cada una con la oferta en mayúsculas chicas, el título,
  un recuadro con la cantidad en grande y «clientes · podrían ser S/ …» (estimado de hoy; la cuenta al pasar el puntero),
  los tres primeros clientes con su motivo («Redes y cableado · garantía vence el 10/01/2027», «Videovigilancia ·
  instalado en 2023», «Solo Videovigilancia · ofrecer Redes y cableado») y su monto, «Ver los N ›» (ventana al centro con
  todos, marcados, y «Crear campaña con estos») y el botón «Crear campaña con estos» (como antes).

- **Tarjeta de campaña** (v10, MV-201, lienzo `campanias-tarjetas/Main.dc.html`, columna A), de arriba hacia abajo:
  - **Cabecera:** nombre; debajo «tipo · fechas» («Feria o evento · 10 al 12 de octubre»; el mes entero, «noviembre»; del 1 de enero al 31 de diciembre, «todo el año»; sin fin, «desde el 1 de octubre»). A la derecha, el estado en pastilla sin cortarse (Planificada en azul suave, En curso en verde, Terminada en gris) y el botón «⋯» con los atajos de siempre: Formulario y QR, Registrar gasto (con permiso) y Ver contactos.
  - **Veredicto** en un recuadro: el retorno en grande (30 px) y su frase al lado. Verde (texto y fondo suave) desde 1×: «por cada S/ 1, volvieron S/ 9.10 de ganancia». Coral si es menos: 0× «todavía no vuelve nada de lo invertido»; entre 0 y 1, «por cada S/ 1, volvieron S/ 0.40»; negativo, «por cada S/ 1, se perdieron S/ 0.40». Debajo, en gris chico: «+ 2.3× esperado de las 2 oportunidades que siguen abiertas» (con ganadas) o «+ 0.6× esperado de las 5 oportunidades abiertas» (sin ganadas). Sin gasto: «sin gasto» en gris sobre fondo gris; si está planificada, «sin gasto · todavía no empieza» y «Presupuesto S/ 2,000.00 · empieza el 12/01». Al pasar el puntero: la cuenta del retorno, el margen de lo ganado («(previsto)» si corresponde) y el detalle de lo esperado por oportunidad (MV-105).
  - **Embudo** como embudo: tres franjas centradas que se angostan (100 %, 84 %, 66 %), de turquesa claro a fuerte: «15 contactos · 11 nuevos» → «3 oportunidades» → «1 ganada» (turquesa vivo; gris si son 0). Cada franja abre su lista en la ventana al medio (MV-104); al pasar el puntero por «nuevos», los ya registrados.
  - **Plata** en una línea, tras una raya fina: «Invertido **S/ 1,800.00** de S/ 2,500.00» (coral si se pasó; «· sin presupuesto» si no tiene; abre los gastos) y, a la derecha, «Ganado **S/ 48,600.00**».
  - **Avisos al pie:** en ámbar con un punto, «● 2 contactos sin atender hace 3 días»; en las campañas a clientes, «4 clientes en el seguimiento» en gris. Sin avisos, nada.
  - Clic en el resto de la tarjeta: la ficha de la campaña. La cifra «Retorno» de arriba usa el mismo color (verde desde 1×, coral si menos) y debajo «+ 19.3× esperado».

- **Volver a vender** (v9, MV-106): chip y texto «Volver a vender: venderle de nuevo a quien ya nos compró…»; dirección `?seccion=volver-a-vender` (la vieja `?seccion=clientes` lleva ahí). El tipo de campaña que nace de ahí sigue siendo «Campaña a clientes».

- **Retorno** (v8, MV-105): en las tarjetas y cifras de Campañas, en Canales y en la ficha de la campaña: «9.1×» (verde o coral), «6.7× esperado» (gris), «9.1× · + 2.3× esperado» (en la tarjeta y la cifra de arriba, el esperado en una segunda línea) o «sin gasto». Al pasar el puntero: «Por cada S/ 1 invertido volvieron S/ 9.10 de ganancia» y el detalle de lo esperado por oportunidad (etapa, probabilidad, margen previsto y lo que aporta; sin cotización, «monto × margen mínimo»).

- **Ficha de la campaña** (v7, MV-104): «← Volver a Campañas» (a la sección donde se estaba); cabecera con nombre, estado (planificada, en curso, terminada), tipo, canal con ícono, fechas, responsable, objetivo y el retorno; botones Formulario y QR, Registrar gasto, Editar. Cifras: invertido / presupuesto, contactos (nuevos y ya registrados), oportunidades (N de X), ganadas y ganado, margen, costo por contacto y por contacto nuevo. Pestañas: Contactos (nombre, organización, teléfono, correo, nuevo o ya registrado y qué era, fecha, en qué quedó; clic abre su oportunidad o su ficha de persona), Oportunidades (etapa con su gema, monto, margen, responsable), Gastos (fecha, concepto, imputación, comprobante, monto; gastado, presupuesto y lo que queda o se pasó), Seguimiento (campañas a clientes) y Actividad (quién creó, editó y registró gastos).
- **Tarjeta** (v7): «N contactos llegaron», «3 de 15», «1 de 3» y «Gastado / presupuesto» son enlaces (subrayados al pasar el puntero) que abren su lista en una ventana al medio («Oportunidades de Expo Seguridad Norte · 3»; × o Esc cierran); clic en el resto de la tarjeta abre la ficha. «Ver contactos» abre el atajo de contactos.
- **Registrar gasto** (v7): ventana al medio con fecha, concepto, monto, proveedor, sede, comprobante (PDF o imagen, opcional), el selector de imputación (por omisión, gasto directo sin proyecto · centro de costo Comercial) y motivo del exceso. Al guardar, la tarjeta y la ficha se redibujan sin recargar.

- **Embudo de la tarjeta** (v6, MV-103): «15 contactos llegaron · 11 nuevos · 4 ya registrados» (al pasar el puntero por «ya registrados», la lista con nombre y qué era: ya era cliente, contacto de un cliente, ya había escrito antes, ya tenía una oportunidad abierta); «Oportunidades» con barra y «3 de 15»; «Ganadas» con barra y «1 de 3». En Canales, igual con «Calificados». Al pasar el puntero por «Gastado», el costo por contacto nuevo. Al registrar un contacto con «+ Nuevo», el aviso dice si ya lo conocíamos.

- **Canales** (v5, MV-098, lienzo `campanias-vista/Canales.dc.html`): chips Campañas · Canales · Volver a vender. Arriba, cuatro cifras (leads del periodo y de cuántos canales, calificados y %, el canal que trae más, el que rinde más). Selector Este mes · Trimestre · Año y «Ordenar: leads / ganado / retorno». Una tarjeta por canal con leads (solo los canales con leads); retorno en verde (1× o más), coral (menos) o «sin gasto». Clic en la tarjeta: Mis oportunidades con `etapa=por_calificar` y `origen=<canal>`. Enlace «Probar la entrada de la página web» (abre `/entrada/prueba`, observación 9.3).

- **Canal** (v4, MV-097): «+ Nuevo → Contacto por calificar» y «Nueva campaña» piden el canal (el origen comercial del lead sale de él y se puede cambiar). En las tarjetas de Por calificar y en el panel de Por calificar del Embudo, el canal como etiqueta con su ícono. Mis oportunidades tiene el grupo de filtros «Origen» (plegable), con los canales que tienen algo: filtra los leads por su canal y las oportunidades por el canal del lead del que nacieron.
- **Entrada de la landing** (v4, MV-097): `POST /entrada/leads` (campos y respuestas en `docs/vibe/conectar-landing.md`); `/entrada/prueba` es la página de prueba (con sesión) que envía un formulario de ejemplo. Mien: «Nuevo contacto desde la página web: [nombre] · [organización]» (los de los últimos 3 días sin atender).

- **v3 · Campañas** `/campanias` (MV-079): chips **Campañas · Volver a vender** (el Radar del PAC no se muestra hasta que
  Sebastián decida; el calendario, más adelante). «Nueva campaña» arriba.
  - **Campañas:** cinco cifras del año: invertido (contra lo presupuestado), contactos (y costo por contacto),
    oportunidades (y % de los contactos), ganado (y cuántos proyectos) y **retorno** (verde desde 1×, coral si no). Una
    tarjeta por campaña: nombre, tipo, retorno; **mini embudo** contactos → oportunidades → ganadas en barras
    proporcionales; gastado / presupuesto (coral si se pasó); ganado; **margen de lo ganado** («(previsto)» si algún
    proyecto no cerró); «N sin atender hace 3 días»; en las de clientes, cuántos clientes. Botones **Formulario y QR**
    (enlace público, QR para imprimir o descargar, enlace de WhatsApp «Hola, vengo de [campaña]», con copiar),
    **Registrar gasto** (panel) y **Ver contactos** (la ficha de la campaña).
  - **Volver a vender:** tres tarjetas con su cantidad y monto estimado: Garantía por vencer en 90 días (ofrecer
    mantenimiento preventivo), Instalado hace 3 años o más (ofrecer renovación), Solo tienen una línea (ofrecer otra).
    **Ver la lista**: cada cliente con su proyecto y el dato que lo puso ahí («vence en 21 días», coral bajo 30), con su
    casilla para incluirlo o no. **Crear campaña** (panel): nombre, responsable y el seguimiento editable (día, canal,
    plantilla con {cliente}, {oferta} y {proyecto}); al enviar lleva a la ficha de la nueva campaña.
  - **Ficha de la campaña** `/campanias/{id}`: además de lo de siempre, «Retorno» con los gastos reales y, en las campañas
    a clientes, «Clientes y seguimiento»: cada paso con el texto ya armado por cliente y su botón **Copiar**.
  - **Formulario público** `/c/{token}` (sin sesión): nombre, organización, teléfono, correo y qué necesita; al enviar,
    «¡Gracias!». Solo para campañas activas.
  - **Mien:** «N contactos de [campaña] llevan 3 días sin atender» y, de las campañas a clientes, cada paso como
    actividad en la agenda del responsable.

- **Inicio:** caja «Campañas y leads» en el área CRM.
- **Campañas y leads** `/leads`: subtítulo «Sin atender +3 días · 3 · …». Tabla con Nombre (cargo debajo),
  Organización (RUC debajo), Origen (campaña debajo), Hace (en rojo si lleva más de 3 días sin atender), Estado y
  Oportunidad (enlace). Filtros: Ver (Por atender y contactados · Sin atender +3 días · Convertidos · Descartados ·
  Todos) y Campaña. En cada lead abierto: **Contactado**, **Convertir** y **Descartar**. Arriba: **Campañas** y **Nuevo
  lead**.
- **Convertir** (panel deslizante): «Se encontraron N coincidencias antes de crear nada.», y la elección «¿Con qué
  cuenta?»: cada coincidencia («Municipalidad Distrital de La Pampa Alta · 20699100065 · mismo nombre», «Hotel Mirador
  del Valle S.A.C. · … · coincide RUC»), «Otra cuenta existente…» o, al final, «Crear una cuenta nueva de todas
  formas» (pide RUC). Después, la oportunidad: nombre, monto estimado, línea de solución y cierre estimado. Al terminar
  ofrece «Abrir la oportunidad».
- **Campañas** `/campanias`: nombre (tipo debajo), periodo, presupuesto, leads, convertidos con su tasa, activa o
  cerrada. **Nueva campaña**. **Detalle** `/campanias/{id}`: datos, «Resultado» (leads, convertidos, tasa, en
  oportunidades, costo por lead) y sus leads.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Nuevo lead | nombre (obligatorio), cargo, organización, RUC, correo, teléfono, origen (obligatorio), campaña, qué pidió | — | lead «sin atender» |
| Contactado | — | lead sin atender | «contactado», con quién y cuándo |
| Convertir | cuenta (una coincidencia, otra existente o nueva con RUC), nombre de la oportunidad, monto (> 0), línea, cierre | lead abierto; cuenta nueva con RUC válido y que no exista | (cuenta nueva con el origen del lead) + oportunidad en prospecto con el origen del lead y el mensaje como descripción; lead «convertido» con su cuenta y oportunidad |
| Descartar | motivo (lista: no es mercado para Techquk, sin presupuesto, solo pedía información, datos falsos o duplicado, no respondió) | lead abierto | «descartado» con su motivo |
| Nueva campaña | nombre, tipo (feria, web, correo masivo, referidos, redes), desde, hasta, presupuesto, objetivo | — | campaña activa |

## Datos

Tablas nuevas `campanias` (nombre, tipo, desde, hasta, presupuesto, objetivo, activa) y `leads` (campaña, origen
comercial, nombre, cargo, organización, RUC, correo, teléfono, mensaje, cuenta, oportunidad, estado, motivo de
descarte, asignado, atendido el). El DBML guarda la ficha (`party_id`) del convertido; aquí, la cuenta. Permisos
`crm.campanias.ver` y `crm.campanias.gestionar`.

## Reglas y números

- **Periodo común** (v11, MV-202): desde el 1 del mes, del trimestre o del año en curso hasta hoy. Campañas del periodo:
  las que siguen vivas desde ese inicio (sin fecha de fin o que terminan después), las planificadas incluidas; las cinco
  cifras suman esas tarjetas. Canales: contactos llegados en el periodo (nuevos y ya registrados); costo por contacto =
  gastado ÷ contactos; % calificados sobre contactos. Si en el periodo no llegó nadie por ningún canal, se usa el
  siguiente que tenga (mes → trimestre → año); si ninguno tiene, el elegido vacío.
- **Volver a vender** (v11): garantía ordenada por fecha de vencimiento; renovación, por monto estimado de mayor a menor;
  una línea, por nombre. El motivo de «una línea» ofrece la línea más vendida que el cliente no tiene.

- **Retorno** (v8, MV-105): real = margen de las ganadas ÷ gastado (margen real del cierre; en ejecución, el margen proyectado del proyecto: venta − lo proyectado; sin proyecto, sin margen). Esperado = Σ (margen previsto de la cotización vigente, o monto × `crm.cotizacion_margen_minimo` sin cotización) × probabilidad de la etapa ÷ gastado, de las oportunidades abiertas nacidas de la campaña (o, en Canales, de los leads del canal en el periodo). Sin gasto: «sin gasto». Sin ganadas ni abiertas: 0×.

- **Ya registrado** (v6, MV-103): mismo RUC de una cuenta (cliente), mismo correo o teléfono (últimos 9 dígitos) de un contacto de un cliente o de un lead anterior. Si tiene un lead abierto (nuevo o contactado) o una oportunidad abierta de su cuenta, no se crea nada: queda la llegada (`lead_llegadas`) y, con oportunidad, una actividad hecha «X llegó también por la campaña…». Si no, el lead se crea marcado ya registrado y unido a su cuenta. Vale para el formulario de la campaña, la landing y «+ Nuevo». Costo por contacto nuevo = gastado ÷ nuevos.

- **Cifras de Canales** (v5, MV-098): periodo desde el 1 del mes, trimestre o año hasta hoy, por la fecha de llegada del lead. Calificado: el lead pasó a oportunidad. Ganado y margen: las oportunidades ganadas de esos leads, con el mismo margen de Campañas (real del cierre o previsto del proyecto). Gastado: cada lead del periodo carga el costo por contacto de su campaña (todo lo gastado en la campaña ÷ todos sus contactos); retorno = margen ÷ gastado; costo por lead = gastado ÷ leads. «Rinde más»: el de mayor retorno entre los que tienen gasto.

- **Canal del lead** (v4, MV-097): de `utm_source` (ig → Instagram, fb/meta → Facebook, google/web → Página web…), si no de su campaña, si no «Página web». La campaña sale de `campania` (su código o nombre) o `utm_campaign`. Origen comercial según el canal: Feria → FERIA, Referido → REFERENCIA, Llamada → VISITA_FRIO, los demás → SITIO_WEB. Los leads ya cargados tomaron el canal de su campaña o, sin campaña, de su origen. Límite: 10 envíos por minuto por dirección (`TECHQUK_ENTRADA_LEADS_POR_MINUTO`); se exige teléfono o correo.

- **v3 · Retorno** = margen de lo ganado ÷ gastado (una decimal). **Gastado** = suma de los gastos reales de la campaña
  (gasto directo, centro de costo Comercial, rubro «Publicidad y ferias», con su sede; si pasa el saldo de la sede en
  el mes, pide motivo). **Margen de lo ganado** = por cada oportunidad ganada de sus contactos, el margen real del cierre
  de su proyecto; si no cerró, el previsto del proyecto (venta − presupuestado). Contactos = leads de la campaña;
  oportunidades = los convertidos; ganadas = sus oportunidades ganadas.
- **v3 · Demo:** feria 2,631.21 / 2,400.00 (se pasó), ganado 107,793.00, margen 23,944.00 → 9.1×; Facebook 2,411.00 /
  2,500.00, margen 16,153.67 → 6.7×; correo 180.00 → 0×; referidos 3,853.53, margen 54,334.80 (previsto) → 14.1×. Año:
  S/ 9,075.74 invertido, 76 contactos, 14 oportunidades, 4 proyectos, 10.4×.
- **v3 · Volver a vender:** garantía = series instaladas con la garantía en los próximos 90 días (por proyecto); renovación =
  proyectos cerrados que terminaron hace 3 años o más; una línea = cuentas cuyas oportunidades ganadas son todas de la
  misma línea de solución. Estimados: mantenimiento 10 % de lo vendido (S/ 8,400.00 si no se sabe), renovación 60 %
  (S/ 150,000.00 si no se sabe), otra línea S/ 40,000.00 por cliente.
- **v3 · Seguimiento por defecto:** día 1 correo, día 3 WhatsApp, día 7 llamada; cada paso, una actividad por cliente en
  la agenda del responsable el día que toca (correo como «correo»; WhatsApp y llamada como «llamada»).

- Sin atender = lead «sin atender» que llegó hace más de 3 días.
- Coincidencias: primero la cuenta con el mismo RUC; después las cuentas cuyo nombre es igual o parecido al de la
  organización (la misma búsqueda de parecidos de «Nueva cuenta»).
- Tasa = convertidos ÷ leads × 100, a un decimal; costo por lead = presupuesto ÷ leads.
- Feria Tecnológica del Norte 2026: 5 leads, 1 convertido (20.0 %), S/ 145,000.00 en oportunidades, presupuesto
  8,500.00 → S/ 1,700.00 por lead.
- Demo: 3 campañas, 12 leads (3 sin atender más de 3 días, 3 contactados, 3 convertidos —uno creó su cuenta y
  oportunidad, dos apuntan a oportunidades que ya existían—, 2 descartados y 1 nuevo de hoy).

## Supuestos sin confirmar

- **MV-224, en Convocatorias y Oportunidades:** la convocatoria elegida, sus chips y sus enlaces, que iban en azul
  violáceo, pasaron al turquesa; en la ficha de la oportunidad, el gráfico de la negociación, la línea de tiempo y
  la etapa abierta también. El punto de «Todas» en el filtro de estado quedó gris, para que el turquesa diga solo
  «En curso».
- **v12 · El morado de lo elegido** va en la columna y en el embudo como pide el punto 24.1, aunque el resto de la pantalla
  (botón principal, casillas, título) sigue en el color de la franja del módulo (MV-160).
- **v12 · Cifra grande de Canales y Volver a vender:** el pedido solo dibujó Campañas; se eligió el retorno del canal que
  más rinde y la suma de lo que podrían volver a comprar.
- **v12 · Filtros dentro de un mismo grupo** suman (cualquiera de las marcadas); entre grupos se cruzan.
- **v12 · El periodo en Volver a vender** se ve pero no cambia la lista, que es de hoy (como antes).
- **v12 · «Se pasó del presupuesto»** solo si la campaña tiene presupuesto.

- **v11 · Qué campañas son «del periodo»:** las vivas desde su inicio (incluye planificadas y las que siguen en curso
  aunque empezaron antes); la planificada va al final de la lista.
- **v11 · Notas de cada canal** son fijas por tipo de canal (anuncios, formulario de contacto, mensajes directos…), salvo
  la feria, que toma el nombre de su campaña más reciente.
- **v11 · La cantidad de la cabecera** cuenta campañas del periodo, canales con contactos en lo que muestra Canales y
  clientes de los tres grupos sumados (un cliente en dos grupos cuenta dos veces).
- **v11 · La línea que se ofrece** a quien compró de una sola es la más vendida que no tiene.

- **v10 · Atajos de la tarjeta en un menú «⋯»** junto al estado (y no en una fila al pie), para que no compitan con el veredicto (a confirmar por Sebastián).
- **v10 · «N clientes en el seguimiento»** de las campañas a clientes va al pie en gris, no en ámbar (no es un aviso).
- **v10 · Frase con retorno negativo:** «por cada S/ 1, se perdieron S/ X» en coral.
- **v10 · Demo:** el caso de buen retorno con contactos sin atender es la feria que ya estaba (9.1×, 2 sin atender); se sumaron «Anuncios en Facebook · cámaras para negocios» (en curso, S/ 1,200.00 de S/ 1,000.00, 42 contactos, 38 nuevos, 5 oportunidades en prospecto de S/ 12,000.00, 0 ganadas, + 0.6× esperado) y «Boletín para municipios» (planificada, del 12 al 31 de enero de 2027, presupuesto S/ 2,000.00, sin gasto).

- **v8 · Margen actual** del proyecto en ejecución = el «margen proyectado» que muestra su tablero (venta − la proyección de costo).

- **v7 · Imputación de una campaña:** solo gasto directo a un centro de costo (si se elige «Proyecto › partida», avisa y no guarda).
- **v7 · Actividad** se arma con la creación, la última edición y los gastos registrados (sin la bitácora campo por campo).

- **v6 · Oportunidades de la campaña:** solo las que nacieron de sus leads; una llegada a una oportunidad que ya existía cuenta como contacto ya registrado, no como oportunidad nueva.
- **v6 · Demo:** en la feria, 5 clientes ya conocidos y 3 contactos con oportunidad abierta; en Facebook, 3 que ya habían escrito.

- **v5 · Gasto prorrateado por lead:** se eligió así para que el retorno de un canal cuadre con el de sus campañas (un gasto de julio no deja en cero un canal cuyos leads llegaron en noviembre). Los leads sin campaña no cargan gasto.
- **v5 · Demo:** los calificados de los canales nuevos se unieron a oportunidades que ya existían sin lead; el canal «Página web» tiene una ganada con margen negativo (la del proyecto con pérdida de la demo).

- **v4 · Origen comercial y canal conviven:** el lead sigue teniendo su origen comercial (pasa a la cuenta y a la oportunidad, plan 2.20a); se llena solo desde el canal y se puede cambiar.
- **v4 · Clave en local:** sin `TECHQUK_ENTRADA_LEADS_CLAVE`, en un equipo local vale `clave-local-de-prueba`; en el servidor, sin clave, la entrada queda cerrada.
- **v4 · Ícono de WhatsApp:** dibujo propio (globo con auricular), no el logotipo oficial.

- **v3 · Radar del PAC** no se construye todavía (pedido: investigar y avisar). Lo investigado: el OECE publica el PAC
  como un Excel anual (`PAC{año}_0.xlsx`, ~8–17 MB, actualizado cada mes) con entidad y RUC, procedimiento, objeto,
  descripción del ítem, cantidad, ubicación y **mes previsto**, pero **sin valor estimado**; la API OCDS no trae el PAC.
- **v3 · Estimados de Volver a vender** (10 %, 60 %, S/ 40,000.00) y que la campaña a clientes no tenga presupuesto.
- **v3 · Lo que el cliente responda** entra como lead de la campaña (Por calificar) cuando alguien lo registra; el
  envío automático por correo o WhatsApp queda como punto de extensión.
- **v3 · El número de WhatsApp** es el parámetro `crm.whatsapp_comercial` (inventado en la demo).
- **v3 · Tres proyectos antiguos** (2021–2023) se agregaron a la demo para el grupo de renovación, con su oportunidad
  ganada de entonces.

- Tipos de campaña y motivos de descarte como listas fijas.
- Al convertir, la oportunidad nace en prospecto con el ejecutivo que convierte.
- No hay asignación automática de leads ni aviso por los que llevan días sin atender.
- El correo y el teléfono del lead no se vuelven contacto de la cuenta al convertir.

## Atajos tomados

- **v12 · Filtros en memoria:** se calculan todas las tarjetas del periodo y se filtran después; con muchas campañas convendría filtrar en la base.

- **v11 · La ampliación de periodo de Canales** se decide en la pantalla consultando contactos periodo por periodo; la
  cantidad de canales del cambio de vista hace otra consulta aparte.
- **v11 · Demo:** los contactos de Canales y de las campañas se siembran el mes pasado (dentro del trimestre) y ninguno
  en el mes en curso, para que se vea la franja.

- **v10 · Demo:** las cinco oportunidades de «cámaras para negocios» se insertan directo en la base (con su número de la serie), sin pasar por «Calificar».

- **v7 · Comprobante** guardado en el disco público (`campanias/comprobantes`) con su ruta en `campania_gastos`, sin pasar por los adjuntos del núcleo.

- **v6 · Reconocimiento** con consultas directas a las tablas de contactos y cuentas desde el servicio de leads (sin pasar por los servicios del Directorio).

- **v5 · Canales se calcula al mirar** recorriendo los leads del periodo y el margen de cada ganada (sin consulta agregada ni caché).

- **v4 · Entrada de leads sin más defensa:** clave compartida (visible si la landing es solo HTML), casilla trampa y límite por dirección; sin CAPTCHA ni firma de cada envío. Lo crea el usuario de sistema. La ruta está fuera de CSRF y con CORS solo para ella.
- **v4 · Canal de una oportunidad:** se busca por el lead que la creó (`leads.oportunidad_id`), sin columna propia en la oportunidad.

- **v3:** el formulario público solo se protege con un límite por dirección (5 envíos cada 10 minutos) y un campo
  trampa. Volver a vender y el margen leen proyectos, series y cierres con consultas directas. Los proyectos antiguos de la
  demo se insertaron directo en la base. Los gastos de campaña se enlazan en una tabla propia.

- Sin acciones registradas: los botones llaman al servicio o crean el registro directo.
- Estado, tipo y motivo como texto.
- Las cifras de la campaña se calculan fila por fila en la lista.
- Los leads de demo que apuntan a oportunidades existentes se enlazan directo, sin pasar por «Convertir».

## Dónde está en el código

`app/Modules/Crm/Campanias/` (provider, `Services/LeadsService.php`, modelos `Campania` y `Lead`,
`Filament/Resources/Leads` y `Filament/Resources/Campanias`); datos en `DemoSeeder::campanias()`.

## Cambios desde la versión anterior

- **v13** (2026-12-16): la caja se llama Marketing (MV-223) y va en turquesa con la paleta calmada (MV-224).
- **v12** (MV-207): vista, periodo y filtros a la izquierda; una franja de resumen en lugar de cinco cifras; tarjetas de
  tres en fila con el embudo en una barra; buscador y orden; Canales y Volver a vender con el mismo estilo.

- **v11** (MV-202): cabecera común con un solo periodo (por defecto Trimestre) para las tres vistas; Campañas con cinco
  cifras del periodo y tarjetas en dos columnas paginadas; Canales pasa de tarjetas a lista, con nota por canal, barra en
  capas, costo por contacto, canales sin contactos al pie y la ampliación automática del periodo; Volver a vender con
  tres tarjetas, motivo por cliente y la lista completa en ventana al centro.
- **v10** (MV-201): la tarjeta de campaña con el veredicto arriba (recuadro de color con la frase), el embudo dibujado como embudo, la plata en una línea, avisos al pie y los atajos en el menú «⋯». El margen de lo ganado deja de ser un renglón: va al pasar el puntero por el veredicto.

- **v9** (MV-106): «Mis clientes» → «Volver a vender».

- **v8** (MV-105): retorno real y esperado.

- **v7** (MV-104): ficha de la campaña, atajos y gasto al medio.

- **v6** (MV-103): contactos nuevos o ya registrados y barras N de X.

- **v5** (MV-098): vista Canales.

- **v4** (MV-097): canal de cada lead, filtro «Origen» y entrada desde la landing.

- **v3** (MV-079): Campañas con retorno y gasto real, formulario y QR, Volver a vender y campañas a clientes con su
  seguimiento; avisos en Mien.

- **v2** (ronda 1, MV-024): la caja «Campañas y leads» pasa a ser **Campañas** (`/campanias`), con columnas nuevas
  Monto generado y Costo por lead junto a Leads y Convertidos (con su tasa). Los leads (`/leads`) son la pestaña
  **Por calificar**, la primera de la portada de Oportunidades (con su cantidad de nuevos y contactados).
- **Supuesto:** el tablero y la faja de oportunidades no suman una columna de leads; «Por calificar» vive como pestaña.
