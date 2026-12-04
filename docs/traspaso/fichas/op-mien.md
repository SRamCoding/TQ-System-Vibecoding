# Ficha · Mien, la mesa de trabajo de la mañana

- **Estado:** en curso
- **Versión:** v2 (2026-12-03, observaciones-15: cifras sin dorado y «A vigilar» en frases, frase de la cabecera
  con sangría y en azul, globo, columna anclada, páginas por grupo y el cielo de «Tu día»). v1: observaciones-14, MV-126.
- **Tramo de la ruta:** ronda de cambios (observaciones-14)
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-14.md` (punto 1) y su lienzo
  `docs/vibe/pedidos/lienzos/mien/mien.html`, hecho por el agente y aprobado por Sebastián («Así me gusta,
  constrúyelo»); el inventario `docs/vibe/pedidos/inventario-pendientes-mien.md`. Antes: plan 1.4l (tarjetas de Mien),
  MV-017 (absorbe «Mi tablero»), MV-032 (la estrella), MV-052 (el globo).

## Qué hace

Responde «¿qué tengo que hacer hoy?» en segundos. Junta todo lo que espera a la persona, de cualquier módulo y según sus
permisos, en un solo lugar: lo urgente arriba, con su acción a la mano. Al lado, cómo va lo suyo (cuatro cifras de su
rol, cada una con «De dónde sale») y lo que conviene vigilar. Es el centro de control: cada módulo declara sus tipos de
pendiente en un registro único del núcleo y Mien los junta; nada queda fuera sin una razón escrita.

## Decisiones de Sebastián

- **MV-152** (cruza módulos) · Pendiente de fin de año «Lo que se fija cada año» (tipo `nucleo.fin-de-anio`): por cada
  cosa del registro único (metas, presupuesto de la empresa) sin fijar para el año siguiente, a quien tiene su permiso:
  «Para saber» desde el 15/11, «Esta semana» desde el 15/12, «Urgente» si llega el 1/1 sin fijar (más un aviso en la
  campana, una vez). Sale solo cuando se fija.

- **MV-126** (cruza módulos) · Mien como la mesa de trabajo de la mañana (cabecera con saludo y anillo, línea del día,
  «Para hoy» por urgencia, «Cómo va lo tuyo» con «De dónde sale», «A vigilar»), sobre un registro único de pendientes
  que cada módulo llena, con «Qué alimenta Mien» en Configuración. Reemplaza las tarjetas de Mien y el tablero de rol
  con pestañas (MV-017).
- **MV-127** (ficha) · El color de una cifra dice si está bien o mal (normal, coral si es mala, ámbar si es de cuidado,
  con la nota del porqué en el mismo color y borde coral si es mala); el dorado nunca en cifras ni textos (solo anillo,
  «ahora», botones urgentes y píldora del rol). Sin «De dónde sale →» por tarjeta: toda la tarjeta se toca y una nota
  abajo. «A vigilar» en frases con etiqueta de cuánto y barras con su rótulo adentro.
- **MV-128** (ficha) · La frase de la cabecera con sangría (1.25 rem) y lo resaltado en el azul principal, semibold.
- **MV-149** · La nota debajo de cada cifra de Mien es una sola idea corta («13 puntos detrás del plazo», «en 2
  cuentas», «negativo en jun. 27», «hoy −3.8 %», «2 clientes sin pagar»); el resto, en su nube.
- **MV-141** (cruza módulos) · La cifra de margen de Gerencia en Mien es «Margen hoy → al cierre» del año: grande el
  valor al cierre, nota «hoy −3.8 % · va a perder», coral si es negativo, ámbar bajo la meta.
- **MV-137** (plataforma y Mien) · Mien anclada es pantalla compartida siempre, también al cambiar de módulo: nada
  queda debajo de la columna (barra de arriba, paneles deslizantes, ventanas, avisos, muelle, chat del asistente,
  buscador, agenda del muelle) y el contenido se acomoda con una transición suave.
- **MV-136** (Mien y plataforma) · «Tu día» con el cielo de la hora real y el clima real de la ciudad de la sede de
  la persona (Open-Meteo desde el servidor, 30 minutos), y las citas en el dorado de Mien: llena, borde o pulso.
- **MV-135** (Mien y plataforma) · Anclar Mien: la lista de hoy en una columna a la derecha de toda la app, que se
  marca sola al resolverse en su módulo o a mano con la casilla, y sigue anclada al cambiar de módulo y al recargar.
- **MV-132** (Mien y plataforma) · Cada grupo de «Para hoy» con páginas de 5 («1–5 de 12», ‹ › y puntitos hasta seis
  páginas); el título sigue con el total; pasar de página mueve solo ese grupo, deslizando sus filas.
- **MV-131** (plataforma) · Desde Mien, todo lo que lleva a otra pantalla se abre en otra pestaña (filas, botones
  «Ver», alertas de «A vigilar», la cita y las filas de «De dónde sale», el aviso de la campana); Aprobar, Programar y
  «De dónde sale» se resuelven ahí mismo.
- **MV-129** (núcleo) · El globo de la estrella, solo los números: pendientes de hoy con el anillo del día y los
  urgentes, las cuatro cifras del rol en 2 × 2 y «Abrir Mien». Afina MV-052.
- **MV-052** (núcleo) · La estrella abre un globo con Mien resumido (afinado por MV-129).
- **MV-032** (núcleo) · La estrella de Mien cuenta lo pendiente (sigue; sale del mismo registro).

## Pantallas y navegación

- **Mien** `/mien` (caja del área Personal, como antes). Sin encabezado propio. De arriba abajo:
  1. **Cabecera:** tarjeta ancha con borde dorado suave y un círculo dorado tenue en la esquina. A la izquierda, la
     fecha y la hora en dorado («Jueves 3 de diciembre · 13:09», hora de Lima), «Buenos días / Buenas tardes / Buenas
     noches, <nombre de la persona>» (antes de 12, antes de 19, después) y «Te quedan 9 cosas para hoy. Empieza por
     <el primer pendiente>: lleva 2 días esperando» (o el detalle si no se sabe desde cuándo; sin pendientes: «No te
     queda nada para hoy. Buen trabajo.»). A la derecha, el anillo dorado «2/7 resueltos», que se llena al entrar y
     avanza al resolver.
  2. **Tu día (MV-136, lienzo `lienzos/mien/tu-dia.html`):** el fondo es solo el cielo de la ciudad de la persona
     (sin paisaje), en dos franjas planas (arriba más intenso), que cambia con suavidad (2 s) según la hora real y la
     salida y puesta del sol de hoy: **amanecer** (media hora alrededor de la salida) rosado y durazno; **mañana**
     (hasta las 11:00) celeste claro; **mediodía** (11:00 a 14:00) celeste intenso con el sol alto; **tarde** celeste
     que se calienta; **atardecer** (media hora alrededor de la puesta) naranja y durazno; **noche** azul oscuro con
     luna y estrellas. El sol, con un halo que late, recorre un arco de izquierda (salida) a derecha (puesta). El
     clima: **soleado**, dos nubes chicas; **nublado**, cielo agrisado y siete nubes que pasan lento; **llovizna**, lo
     mismo con gotas finas y el sol apagado. Arriba a la izquierda, una pastilla clara: «Tu día · Chiclayo · 16:35 ·
     29° · nublado» (sin clima, sin grados ni clima); a la derecha «4 en tu agenda · 1 por delante». Encima del cielo,
     una franja clara (oscura en el tema oscuro) con la barra de 8:00 a 19:00, lo transcurrido en dorado, «ahora» que
     avanza sola cada 30 s y las citas como círculos dorados: **hecha**, lleno; **pendiente**, solo el borde; **la
     próxima** (la primera pendiente que no pasó), más grande y con un pulso. Debajo, las citas en casillas (hora y
     nombre corto) con el mismo criterio y la próxima destacada. Clic en un círculo o una casilla: su detalle con
     «Abrir la agenda →» (otra pestaña) y «Marcar como hecha», que llena el círculo con una animación corta y la
     marca hecha en la agenda. Con movimiento reducido, cielo quieto (sin nubes que pasen ni gotas).
  3. **Para hoy** (columna ancha, a la izquierda): «N pendientes» y grupos **URGENTE · N** (coral), **ESTA SEMANA ·
     N** y **PARA SABER · N**. Cada pendiente es una fila redondeada: el ícono de su módulo en un cuadrito del color de
     su urgencia, qué es en negrita, debajo en tenue su módulo y el detalle, y a la derecha su acción: en los urgentes,
     botón dorado lleno; en los demás, con borde. Si el pendiente se puede resolver ahí mismo (aprobar un gasto,
     firmar, ver un aviso) se resuelve con un clic y la fila se va con una animación corta; si pide datos (programar
     un pago: fecha y cuenta) abre una ventana chica; si no, el botón lleva a su pantalla. Tres o más del mismo tipo
     dentro de una urgencia se juntan en una fila («Gastos de fondos por aprobar · 4», con «Ver los 4» que los abre
     todos, cada uno con su acción): ninguno se esconde. Al entrar, las filas aparecen una tras otra (90 ms; las
     primeras 12). Sin pendientes: la carita contenta y «Nada pendiente para hoy».
  4. **Cómo va lo tuyo** (columna derecha): solo si la persona tiene algún rol de tablero. Píldora dorada con el rol
     («Jefatura ▾»; si tiene varios, menú para elegir; se recuerda el último). Cuatro cifras de 2 × 2: título, valor
     (coral, ámbar o verde según cómo va), nota corta y, cuando hay, la tendencia de las últimas 6 semanas; «De dónde
     sale →». Clic: panel deslizante «De dónde sale» con el rol, el título, la fórmula en palabras, la cuenta con los
     números de hoy y la tabla «Fila por fila» (cada fila con «Abrir →» a su contrato, proyecto, orden o pantalla) y el
     total. Las cifras por rol:
     - **Jefatura:** En ejecución · Avance valorizado (con «87.7 % del plazo · va 14 puntos atrás») · Partidas
       excedidas · Penalidad en riesgo.
     - **Tesorería:** Por pagar vencido · Vence esta semana · Por conciliar · Caja proyectada más baja.
     - **Comercial:** Embudo ponderado · Ganado este año · Sin contacto en 30 días · Convocatorias por decidir.
     - **Almacén:** Por recibir · Despachos pendientes · Recepciones en 7 días (con tendencia) · Inventario.
     - **Gerencia:** Contratos en ejecución · Margen ponderado · Penalidad en riesgo · Por cobrar +60 días.
  5. **A vigilar** (debajo, en la columna derecha): hasta cinco alertas, las más graves primero; «Ver todas (9)» muestra
     el resto. Cada una: título, valor en su color, barra (una partida con su línea del 100 %; un subcontrato con dos
     barras, lo pagado y lo cobrado; la penalidad contra su tope) y una línea de detalle; clic lleva a su ficha.
  6. **Pie:** «● Revisado hace un momento · 58 fuentes» (se revisa sola cada 2 minutos; la hora exacta al pasar el
     puntero).
  - Si no hay columna derecha (persona sin roles de tablero), «Para hoy» ocupa todo el ancho. En pantallas angostas,
    los bloques uno debajo del otro, «Para hoy» primero.
- **Configuración → Qué alimenta Mien** `/configuracion/que-alimenta-mien` (`roles.gestionar`): cifras «Fuentes»,
  «Pendientes hoy, entre todos» y «Personas con algo pendiente»; tabla por módulo: tipo de pendiente (con su clave y de
  qué estado nace), a quién le llega, acción, cuántos hay hoy y a cuántas personas les llega (los ceros en gris).
- La **estrella** y su **globo** cuentan lo mismo que «Para hoy» (MV-129). El globo: arriba el anillo dorado
  («25/202» resueltos hoy) y el número grande de pendientes con «· N urgentes» en coral (o «Nada pendiente para hoy»
  con la carita); debajo «Cómo va lo tuyo · <rol>» con las cuatro cifras del rol que la persona eligió en Mien (mismos
  colores); al pie «Toca un número para verlo en Mien» y «Abrir Mien». Clic en el número lleva a Mien en «Para hoy»
  (`/mien#para-hoy`); clic en una cifra abre Mien con su «De dónde sale» (`/mien?cifra=<clave>`); son enlaces de
  verdad: Ctrl + clic, en otra pestaña. El rol elegido se recuerda por persona y lo comparten Mien y el globo.

## Operaciones

| Operación | Datos | Validaciones | Resultado |
|---|---|---|---|
| Resolver ahí mismo | el pendiente | sigue pendiente para la persona; permiso de su acción | lo resuelve su módulo (aprobar gasto, firmar, marcar aviso leído) y sale de la lista |
| Programar un pago desde Mien | fecha (el viernes siguiente propuesto) y cuenta | las de Por pagar | la factura pasa a Programado |
| Elegir rol | rol | uno de los suyos | se recuerda por persona |
| Ver de dónde sale una cifra | la cifra | — | panel con fórmula, cuenta y filas |

## Datos

- **Clima por sede (MV-136):** `party_sedes.ciudad` (texto, 80, opcional; el nombre que se muestra). La sede de cada
  persona es su preferencia «Tu sede» (Mis preferencias → Apariencia): «La sede principal» por omisión o una de las
  sedes activas de la empresa con coordenadas. Demo: Sede principal Valle Norte y Almacén La Pampa en Chiclayo,
  Oficina Lima en Lima (`CieloCasosSeeder`).

- Sin tablas nuevas. El registro vive en memoria: `RegistroPendientesMien` (tipos declarados por cada módulo en
  `Mien/Pendientes<Modulo>.php` y las fuentes de antes por `registrar`), `AccionMien` para lo que se resuelve ahí mismo y
  `RegistroTableroMien` (roles y cifras de Tableros, alertas, agenda de Actividades).
- Cada pendiente: id estable («finanzas.gasto:12»), tipo, módulo, ícono, qué, detalle, url, urgencia (urgente, esta
  semana, para saber), desde, acción y, si se resuelve en Mien, su acción con argumentos.
- En caché: el último rol elegido por persona y los pendientes vistos hoy por persona (para «resueltos»).
- La lista de tipos y de dónde nace cada uno: `docs/vibe/pedidos/inventario-pendientes-mien.md`.

- **Mien anclado (MV-135).** Botón «Anclar» (chincheta) en el encabezado de «Para hoy» de Mien y en el pie del globo
  de la estrella. Se abre una columna a la derecha (320 px; arrastrando su borde izquierdo, de 280 a 560 px) y toda
  la app se acomoda a su izquierda (la barra de arriba, el contenido; el muelle, el chat del asistente y los avisos se
  corren): no tapa nada. Queda anclada al cambiar de módulo y al recargar, hasta que se toca «Desanclar» (chincheta
  tachada). Arriba: el anillo dorado y «3 de 7 hechos», «Abrir Mien» (estrella), «Plegar» (›) y «Desanclar». Debajo,
  los pendientes de hoy en los grupos de «Para hoy» (Urgente, Esta semana, Para saber), cinco por página con
  «1–5 de 77» y ‹ ›, cada uno con su casilla, el ícono de su módulo y su frase (hasta dos líneas); si se resuelve ahí
  mismo, su botón (Aprobar, Programar; dorado en los urgentes). Al final, «Hechos hoy · N», tachados.
  - **Se marca solo:** al resolverse algo en otra parte de la pantalla (cualquier acción de Livewire) o cada 45 s, la
    columna se actualiza: lo resuelto deja su grupo y aparece en «Hechos hoy» con un tachado animado; el anillo avanza.
  - **A mano:** la casilla lo tacha con «✋ marcado por ti» y cuenta como hecho; tocarla otra vez lo devuelve. Si al
    día siguiente el sistema todavía lo ve pendiente, vuelve con «Lo marcaste, pero sigue pendiente en <módulo>».
  - **Clic en un pendiente:** abre su pantalla en el lado grande (sin recargar; Ctrl + clic en otra pestaña) y queda
    resaltado con una barra azul («estás aquí») mientras se esté en esa pantalla.
  - **Lo nuevo** que llega mientras está anclada entra primero en su grupo con un destello dorado suave.
  - **Plegada:** una tira de 46 px con el anillo chico y el número de pendientes; un clic la despliega.
  - **Pantalla compartida siempre (MV-137):** al cambiar de módulo, recargar, plegar, desplegar o ensanchar, la app
    queda a la izquierda de la columna. Las ventanas y los paneles deslizantes (los de Filament, el de la oportunidad)
    salen desde el borde izquierdo de la columna y su fondo oscuro no la cubre: la columna sigue a la vista y se puede
    usar con una ventana abierta. El buscador, la agenda del muelle, los avisos, el muelle, el chat del asistente y la
    franja de carga también se corren. El cambio de ancho se anima en 0,28 s (sin animación al arrastrar el borde ni con
    movimiento reducido); tablas y tarjetas se reacomodan sin barra horizontal.
  - **Pantallas de menos de 1200 px:** anclada no ocupa lugar; la estrella abre y cierra la columna como panel por
    encima (desde debajo de la barra de arriba). Esc cierra el panel pero no desancla; en pantallas anchas Esc no la
    toca.

## Reglas y números

- **Regla para todo lo que venga:** un estado nuevo que espera la acción de alguien declara su tipo de pendiente
  (ARCHITECTURE.md, «Pendientes de Mien»). Un pendiente sale de Mien solo cuando se resuelve en su módulo (o lo
  resuelve otra persona y sale para todos).
- **Orden:** urgente, esta semana, para saber; dentro, lo que espera desde hace más tiempo primero.
- **Fuentes de antes:** su tono pasa a urgencia (rojo → urgente; ámbar o sin tono → esta semana; info o verde → para
  saber).
- **Resueltos hoy** = pendientes que la persona tuvo hoy y ya no tiene. **Anillo** = resueltos ÷ (resueltos +
  pendientes).
- **Agrupar:** desde 3 del mismo tipo dentro de la misma urgencia.
- **Páginas (MV-132):** 5 filas por página en cada grupo (una fila agrupada cuenta como una); el pie dice «6–10 de 22»
  en filas; el título del grupo dice el total de pendientes («URGENTE · 77»). Se pasa en el navegador, sin ir al
  servidor; el grupo conserva la altura de su primera página para que nada salte, y la página de cada grupo se
  recuerda mientras Mien siga abierto (al resolver una fila no vuelve a la primera).
- **Avance valorizado (Jefatura):** Σ valorizado aprobado o facturado ÷ Σ monto vigente sin IGV de los contratos
  vigentes de sus proyectos en ejecución (ponderado por monto); plazo igual (Σ tiempoPct × monto ÷ Σ monto). Color
  normal si avance ≥ plazo; ámbar hasta 10 puntos atrás; coral más. Si la persona no es jefa de ningún proyecto, se toman todos.
- **Partida excedida:** comprometido > presupuestado. **Penalidad en riesgo:** `ContratosService::penalidadEnRiesgo`.
- **Tendencias:** fin de cada una de las últimas 6 semanas (hoy la última).
- **Color de las cifras (MV-127):** coral = mala (margen < 0, partida excedida, por pagar vencido, caja proyectada
  negativa, avance más de 10 puntos detrás del plazo); ámbar = de cuidado (margen entre 0 y 10 %, penalidad en riesgo,
  por cobrar a más de 60 días, por conciliar, sin contacto en 30 días); lo demás en el color del texto. Nunca verde ni
  dorado en una cifra.
- **A vigilar:** partidas pasadas del 100 % («Gastó S/ x · presupuesto S/ y», etiqueta «+38 %» o «5.5 veces» desde el
  doble), subcontratos con alarma (pagado > cobrado; etiqueta «pagas antes de cobrar» y barras «Le pagaste N %» y
  «Cobraste N %»), penalidad contra su tope (días de atraso, lo acumulado y barra «Lleva N % del tope");
  peso = % de la partida, 100 + diferencia del subcontrato, 100 + % del tope; solo para quien tiene algún rol.
- **Demo:** el usuario de desarrollo (todos los roles) ve unos 177 pendientes de unas 50 fuentes, con dos o más urgentes y
  grupos (gastos de fondos · 4, pagos vencidos · 15…), tres citas hoy (9:00, 11:30, 16:00; más la reunión de las
  12:00) y nueve alertas; el jefe de proyecto de demo, 127; Lucía Paredes Ríos (`sin.pendientes@techquk.test`, sin
  permisos de módulos) ve «Nada pendiente para hoy».

## Supuestos sin confirmar

- **MV-137:** el muñequito del asistente sigue volando por toda la ventana (puede pasar por encima de la columna, como
  pasa por encima de todo, MV-088); el gran momento de las fechas especiales sigue ocupando la pantalla entera.

- **Tu día (MV-136):** los códigos de tiempo de Open-Meteo se agrupan en tres cielos: 0 y 1 soleado; llovizna, lluvia,
  chubascos y tormenta (51–67, 80–82, 95+) llovizna; lo demás nublado. Mañana hasta las 11:00 y mediodía hasta las
  14:00. La ciudad no se edita todavía en la ficha de la sede (solo con datos).

- **Columna anclada (MV-135):** lo marcado a mano cuenta en el anillo de Mien y de su globo también (son el mismo
  anillo), pero sigue en «Para hoy» de Mien, porque para el sistema está pendiente. La preferencia (anclada, plegada,
  ancho) es por persona, no por equipo. En la columna los pendientes van uno por uno (sin juntar los del mismo tipo).

- Tipos que quedan para la siguiente pasada (en el inventario, «Lo que queda fuera»): cuenta con ejecutivo inactivo,
  oportunidad estancada, jefe de proyecto inactivo, partida sin responsable, requerimiento rechazado, retención por
  liberar, visita programada de hoy, respaldo prestado, equipo que falla seguido, penalidades pendientes de una
  factura, garantía por devolver tras el cierre.
- Las acciones que se resuelven ahí mismo son tres (aprobar gasto de fondo, programar pago, firmar) más «ver aviso»;
  las demás llevan a su pantalla.
- «Cómo va lo tuyo» de Jefatura toma todos los proyectos si la persona no es jefa de ninguno.
- El dueño de los avisos de la campana que piden algo es la campana: en Mien entran como «para saber» y al verlos se
  marcan leídos.
- Lo vencido de las fuentes de antes es «urgente»; con todos los permisos, el usuario de desarrollo tiene muchos
  urgentes. Con permisos reales cada persona ve mucho menos.

## Atajos tomados

- **Clima (MV-136):** Open-Meteo se consulta en la petición que dibuja Mien (con 4 s de espera máxima) cuando la
  caché venció, no con una tarea programada; el resultado se guarda 30 minutos por coordenadas y día (5 minutos si no
  respondió). Sin respuesta, la salida y la puesta del sol las calcula PHP (`date_sun_info`).

- Los pendientes se calculan en cada visita recorriendo todos los tipos (sin tabla ni cola); «Qué alimenta Mien»
  recorre a todas las personas activas al abrirse.
- «Resueltos hoy» se recuerda en la caché, no en la base.
- Varias fuentes de antes siguen devolviendo grupos con texto y tono en vez de declarar un tipo por estado.
- Tableros lee tablas de otros módulos directamente (como ya hacía) para sus cifras y paneles.

## Dónde está en el código

Núcleo: `Nucleo/Mien/{TipoPendiente,AccionMien,RegistroPendientesMien,RegistroTableroMien}.php`,
`Nucleo/Mien/Tipos/PendientesNucleo.php`, la página `Nucleo/Filament/Pages/Mien.php` con la vista
`nucleo::filament.mien.mesa` y el panel `mien.de-donde-sale`; `Nucleo/Filament/Pages/QueAlimentaMien.php` y su vista
`mien.que-alimenta`. Cifras y alertas: `Erp/Tableros/Services/CifrasMien.php` (registradas en `TablerosServiceProvider`).
Agenda: `ActividadesServiceProvider`. Tipos por módulo: `*/Mien/Pendientes<Modulo>.php` (Compras, Almacén, Finanzas,
Postventa, Contratos, Valorizaciones, Personal, Presupuestos, Cierre, Cotizaciones, Oportunidades, Campañas,
Licitaciones). Datos: `Demo/MienCasosSeeder.php`.
