# Ficha · Personal, asignación y tareo (flujo 3)

- **Estado:** en curso (v4, observaciones-22; la v1 quedó aprobada)
- **Versión:** v4 (Personal en proyectos mirado desde el proyecto, MV-199; v3: una caja con pestañas, MV-114)
- **Tramo de la ruta:** T4
- **Aprobada (v1):** 2026-11-20 · etiqueta `aprobado/t4-personal-tareo-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-03.md`; `parte-8-criterios-aceptacion.md` (F3).

## Qué hace

Cada persona tiene su categoría (con el costo hora estándar del APU), su vínculo y su habilitación de campo (SCTR). Se
asigna a proyectos con un porcentaje y una vigencia, y el tablero marca la sobreasignación antes del conflicto. Cada
semana se tarean sus horas por día y por partida; solo a quien tiene la habilitación vigente. Al cerrar la semana, las
horas pasan a comprometido y ejecutado de cada partida a la vez: el costo del proyecto incluye a la gente.

## Decisiones de Sebastián

- **MV-199** (cruza módulos: Personal en proyectos, Recursos humanos y la regla de interfaz) · Personal en proyectos
  responde quién está en cada obra y cuánto cuesta, mirado desde el proyecto: filtros verticales a la izquierda
  (proyecto de elección única con su aviso, semana, avisos, categoría, estado del proyecto, buscador), cabecera del
  proyecto con cuatro cifras, tarjetas de sus personas con el % que dedican aquí; «Personas · Tareo» como cambio de
  vista que conserva los filtros; «Nuevo colaborador» solo en Recursos humanos; clic en una persona abre su ficha de
  RR. HH. al centro. Reemplaza las pestañas Asignación · Tareo de MV-114, la tarjeta por persona de MV-067 y la tira de
  semanas y cifras del tareo de MV-070 (lo demás de esas decisiones sigue).
- **MV-116** (cruza módulos; viene de t7-personas) · La habilitación de campo es completa solo con SCTR, examen médico, inducción y las certificaciones de su categoría vigentes; si falta algo, no se tarea (salvo la autorización con motivo).
- **MV-115** (navegación del núcleo) · Tareo conserva la barra de Gerencia de proyectos marcando «Personal en proyectos»; toda pestaña o subpantalla de una caja conserva la barra de su proceso.
- **MV-114** (ficha y navegación) · Una sola caja «Personal en proyectos» con pestañas Asignación y Tareo; asignado contra tareado de la semana pasada con «no cuadra» desde 20 puntos.
- **MV-070** (ficha) · El tareo como cuadrícula tipo hoja de cálculo, con tira de semanas, cifras, avisos, vistas por persona o partida, cierre con resumen y asistencia del día.
- **MV-069** (ficha) · La jornada de cada persona y el tareo que se rellena solo, con sus atajos.
- **MV-067** (ficha; el sexo y la foto cruzan a Personas) · Personal asignado en tarjetas con foto de perfil o avatar por defecto.
- **MV-009** (general) · Aprobada sin revisión, como todas hasta terminar el sistema; los cambios vienen al final.

## Pantallas y navegación

- **Personal en proyectos** `/asignacion` (v4, MV-199; reemplaza lo de abajo marcado v2/v3 donde choque). Arriba a la
  izquierda el cambio de vista **«Personas · Tareo»**; el botón de la página es **«+ Asignar persona»** (con el
  proyecto elegido ya puesto) en Personas y **«Cerrar semana N»** (más «⋯ Más»: copiar la semana anterior, rellenar con
  la jornada) en Tareo con un proyecto elegido y la semana abierta. Vista, proyecto, semana, avisos, categorías,
  estados, búsqueda, modo y página van en la dirección (`vista`, `proyecto`, `semana`, `avisos[]`, `categorias[]`,
  `estados[]`, `buscar`, `agrupar`, `pagina`): un enlace abre la misma vista filtrada. `/tareo` lleva a la vista Tareo
  con lo que traiga (proyecto, semana, modo).
  - **Columna de filtros a la izquierda** (16.5 rem; arriba del contenido en pantallas angostas), con «Limpiar» y un
    buscador de persona. **Proyecto** (elección única): «Todos los proyectos» (por defecto) y cada proyecto con su nombre
    corto, código, cantidad de personas (asignadas en alguna de las cuatro semanas) y su aviso en texto de color: «N no
    cuadra» (coral), «empieza el dd/mm» (acento), «sin personal esta semana» (ámbar, solo en ejecución). Entran los
    proyectos en ejecución (aunque no tengan a nadie) y los por empezar (en preparación) que arrancan dentro de cuatro
    semanas y ya tienen gente. **Semana**: esta y las tres siguientes (en Tareo, también la pasada, para cerrarla).
    **Avisos** (solo en Personas): no cuadra y habilitación incompleta con punto coral; sobreasignados y habilitación
    por vencer con punto ámbar. **Categoría** (solo en Personas). **Estado del proyecto**: en ejecución y por empezar
    marcados; «Cerrados» para consultar el pasado (regla 21.2). Cada opción con su cantidad.
  - **Cabecera** (tarjeta con raya del acento arriba): código · cliente · enlace a su contrato «CONTR-… ›»; nombre
    grande; «Jefe de proyecto: … · estado (verde si en ejecución) · línea de solución»; a la derecha «Semana N · dd/mm
    al dd/mm» y la barra del plazo («plazo 82 %»). Cuatro cifras, cada una con su «De dónde sale»: **Personas esta
    semana**, **Horas asignadas**, **Tareado la semana pasada** (% de lo esperado, coral si alguien no cuadra, con
    «64.6 de 89.6 h · 1 no cuadra») y **Mano de obra** (gastado acumulado, «de S/ … presupuestado · S/ … este mes»).
    Con «Todos los proyectos», la cabecera resume la semana de todos los visibles («6 proyectos en ejecución y por
    empezar»). Se queda arriba en las dos vistas.
  - **Vista Personas**: tarjetas de las personas del proyecto (asignadas en alguna de las cuatro semanas), en dos
    columnas, 8 por página (MV-191). Foto o avatar, nombre, «categoría · vínculo», habilitación (verde «Habilitado hasta
    dd/mm/aaaa»; ámbar si vence en 30 días; coral «Habilitación incompleta · falta … / vencida el …»); a la derecha, en
    grande, el **% que dedica a este proyecto la semana elegida** («aquí esta semana»; con Todos, su total «asignado
    esta semana»); sus cuatro semanas en barritas con su total en todos los proyectos (coral si pasa de 100 %); al pie,
    a la izquierda «+ 50 % en <proyecto>», «+ 40 % sin asignar», «Solo en este proyecto» o «Sin asignar esta semana», y
    a la derecha la semana pasada «Sem 50 · asignado 100 % · tareó 0 % · no cuadra» (coral si no cuadra). Las tarjetas
    no muestran los días. **Clic** (o Enter): la ficha de Recursos humanos de la persona en una **ventana al centro**
    (la misma de Fichas laborales, con sus acciones).
  - **Vista Tareo**: encima, «Ver por Persona · Partida» (y «Hoy», la asistencia del día, solo en el celular). La
    cuadrícula de la semana del proyecto (con Todos, una por proyecto con gente esa semana, con su título y «Solo
    este»). Arriba de cada una: «Semana 51 · abierta · tareado hasta hoy 37.8 h de 48.2 h esperadas · 1 sin horas
    hoy». Columnas Persona, Partida, los días, Total y Asignado (jornada × dedicación, en la primera fila de la
    persona). La columna de hoy resaltada; los días futuros en gris; en coral la celda de un día pasado en que la persona
    tareó menos de lo esperado (sumando todas sus partidas) y «sin horas hoy» en la persona; quien no tiene la
    habilitación completa, apagado con «No se tarea · habilitación incompleta» (MV-116). Se escribe igual que antes
    (MV-069, MV-070).
- **Inicio (v3, MV-114):** una sola caja **«Personal en proyectos»** en Gerencia de proyectos (antes «Personal asignado» y «Tareo»). Arriba de las dos pantallas, dos pestañas como las vistas de Oportunidades: **Asignación** (`/asignacion`) y **Tareo** (`/tareo`); las dos se titulan «Personal en proyectos» y conservan sus rutas (los enlaces de Mien y del asistente siguen sirviendo), sus pantallas y sus permisos (asignar, registrar horas y cerrar la semana siguen separados). En las dos pestañas se ve la barra del proceso Gerencia de proyectos con «Personal en proyectos» marcada (MV-115: `/tareo` está «dentro de» la caja `asignacion`).
- **Personal asignado** `/asignacion` (v2, MV-067): buscador por nombre arriba a la derecha y **tarjetas en dos
  columnas** (una en pantallas angostas), una por persona activa, por nombre. Arriba: foto o avatar en círculo, nombre,
  «categoría · vínculo» y la etiqueta de habilitación «Habilitado hasta dd/mm/aaaa» (v3; coral «Habilitación incompleta» si le falta o venció algo, ver MV-116). Debajo, sus 4 semanas
  (esta y las tres siguientes) como barritas «Sem NN · dd/mm» con su porcentaje: gris en 0 %, turquesa hasta 100 %,
  coral con «sobreasignado» si pasa. Al filtrar, las tarjetas se reacomodan con la animación de las filas. **Clic** (o
  Enter): panel deslizante con la foto grande, el SCTR y, semana por semana, el total y cada proyecto (código, nombre,
  vigencia, %) o «Sin asignar»; al pie **Subir/Cambiar foto** (recorte cuadrado; en esa ventana, «Quitar foto»).
  Botones de la página: Nuevo colaborador (pide **sexo**), Asignar (avisa si queda sobreasignado).
  - **Asignado contra tareado (v3, MV-114):** debajo de las cuatro semanas, una línea con la **semana pasada**: «Sem 48 ·
    23/11 · Asignado 100 % · tareó 83 %». Lo tareado se expresa como % de la jornada semanal de la persona (sin jornada,
    en horas). Si el total o algún proyecto se aparta **20 puntos o más** (`DESVIO_TAREO`), etiqueta coral «no
    cuadra»; si alguna de sus semanas de tareo no está cerrada, «· sin cerrar». Sin asignación ni horas, la línea no
    sale. Al pasar el puntero: «N h tareadas de una jornada de M h». En el **panel deslizante**, el mismo cruce
    **proyecto por proyecto** (código, nombre, horas tareadas, asignado y tareado), con el proyecto desviado en coral.
- **Foto y avatar (v2):** el colaborador tiene **sexo** (Hombre/Mujer, obligatorio al crearlo y al contratarlo desde
  Demanda y selección) y **foto** opcional (JPG, PNG o WebP hasta 5 MB, recortada cuadrada a 400 × 400). Sin foto se
  dibuja el avatar por defecto: busto ilustrado de hombre (pelo corto) o de mujer (pelo largo), en tonos neutros que
  salen de los colores del ambiente (claro y oscuro). Se ve en Personal asignado y en Fichas laborales (columna a la
  izquierda del nombre; acción **Foto** para cambiar sexo y foto).
- **Tareo** `/tareo?proyecto=…&semana=…&agrupar=persona|partida&vista=semana|hoy` (v2, MV-069 y MV-070). Llegar a una
  semana que no existe la abre (si la persona puede tarear) y la rellena con la jornada.
  - Botones arriba: **Copiar la semana anterior**, **Rellenar con la jornada**, **Cerrar semana** (solo con la semana
    abierta).
  - **Tira de semanas del mes** (el mes de su jueves): «Sem NN · dd/mm» con ✓ si está cerrada, la elegida resaltada,
    en coral las que ya pasaron sin cerrar (abiertas, o sin tareo pero con gente asignada); flechas ← → pasan de semana.
    A la derecha, el **proyecto como chip**: clic abre una ventana con el proyecto (selector con buscador).
  - **Cuatro cifras:** horas de la semana; costo de la semana; mano de obra gastada / presupuestada del proyecto
    (porcentaje grande, barra, «S/ gastado de S/ presupuestado»; coral si pasa de 100 %); personas tareadas «N de M»
    (coral si faltan).
  - Selector **Semana / Hoy**; en Semana, **Por persona / Por partida** (las filas se reacomodan con la animación).
  - **Por persona (cuadrícula):** filas = persona y partida; columnas Lu a Sá (Do si alguien lo trabaja o lo tiene en su
    jornada), Horas, Costo y dos íconos (Llenar la fila, Quitar la línea). En la primera fila de cada persona: foto o
    avatar, nombre, categoría y la etiqueta «44 de 48 h» (lo que suma esa semana en todos sus proyectos contra su
    jornada; coral si la pasa; al pasar el puntero, el detalle por proyecto). La partida es un selector en la fila
    («Elige la partida» si falta). Celdas: clic y escribir; Tab y Enter avanzan (Enter baja en la misma columna); Esc
    deshace la celda; se guarda al salir de la celda, sin recargar. Las líneas propuestas se ven suaves con la etiqueta
    «de la jornada» hasta que alguien las toca. Avisos: feriado con la columna sombreada y su nombre al pasar el
    puntero; más de 8 h en un día (sumando sus líneas) marcado «horas extra»; día en blanco de alguien asignado en un
    día de su jornada, ya pasado o de hoy, «¿faltó?»; «faltó» si se marcó; sin habilitación (v3: incompleta o vencida):
    fila coral sin poder escribir, y quien está asignado sin habilitación y sin línea aparece en coral «Sin habilitación ·
    Asignado N %, sin tarear». Al final, la fila
    nueva (persona, partida, **Agregar fila**) y el pie con el total de cada día, de la semana y su costo. Cerrada, todo
    es de solo lectura.
  - **Por partida:** partida, personas, horas, costo de la semana y la barra de mano de obra gastada / presupuestada de
    esa partida (coral si pasa de 100 %).
  - **Hoy** (se elige solo en pantallas de menos de 640 px si no se pidió otra vista): chips de los días de la semana
    (hoy por omisión) y una tarjeta por persona con foto, horas de ese día y dos botones grandes **Vino / Faltó**.
  - **Cerrar semana** abre un panel deslizante con lo que se carga a cada partida (horas y monto), el total y los avisos
    pendientes (faltas, «¿faltó?», horas extra, sin partida, SCTR vencido); se confirma ahí.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Asignar persona (v4) | persona, proyecto (el elegido ya puesto), dedicación, desde (hoy o el lunes de la semana elegida), hasta | dedicación en rango | asignación; aviso si queda sobreasignado |
| Cambiar de vista / filtrar (v4) | vista, proyecto, semana, avisos, categorías, estados, búsqueda, página | — | la misma pantalla con lo pedido; todo en la dirección |
| Nuevo colaborador (v4: ahora en Recursos humanos › Personal) | nombres, DNI (8, único), categoría, vínculo (planilla o eventual), sexo, jornada, su SCTR vence el (opcional) | — | colaborador; si trae SCTR, su documento SCTR (v3); la habilitación se calcula de sus documentos (MV-116) |
| Asignar | persona, proyecto, dedicación (1 a 100 %), desde, hasta | dedicación en rango | asignación; aviso si la suma pasa de 100 % |
| Jornada (v2) | horas Lu a Do (0 a 16; 0 = no trabaja) | rango | jornada del colaborador; al crearlo se propone por vínculo |
| Rellenar con la jornada (v2) | — | semana abierta | por cada asignado con SCTR vigente cuyas líneas nadie tocó: una línea «de la jornada» con jornada × dedicación repartida por igual en sus días, feriados en 0, en la partida de su última semana en el proyecto (o sin partida) |
| Copiar la semana anterior (v2) | — | semana abierta; hay semana anterior en el proyecto | las líneas de la semana anterior (sin feriados, sin SCTR vencido; no pisa líneas tocadas) |
| Celda (v2) | línea, día, horas (0 a 16, coma o punto) | semana abierta; SCTR vigente | horas del día; la línea deja de ser «de la jornada»; quita «faltó» si se ponen horas |
| Llenar la fila (v2) | línea | hay un día con horas | ese valor en los demás días de su jornada (sin feriados ni faltas) |
| Partida de la línea (v2) | línea, partida | del proyecto; no repetida para la persona | cambia la partida |
| Agregar fila (v2) | persona, partida | semana abierta; SCTR vigente; partida del proyecto; no repetida | línea sin horas |
| Quitar la línea (v2) | línea | semana abierta | se borra |
| Vino / Faltó (v2) | persona, día | semana abierta; SCTR vigente | Vino: su jornada de ese día (8 h si es 0) en su primera línea y 0 en las demás; Faltó: 0 en todas y «faltó» |
| Cerrar semana | — | abierta y con horas; las líneas con horas tienen partida | se borran las líneas sin horas; cerrada; cada línea, comprometido = ejecutado = horas × costo hora en su partida; ninguna queda «de la jornada» |

## Datos

Tablas nuevas `categorias_personal` (técnico 18.00, ayudante 12.00, especialista 35.00, jefe de proyecto 55.00,
desarrollador 45.00 por hora), `colaboradores`, `asignaciones`, `tareos` (proyecto y lunes de la semana, únicos;
estado) y `tareo_lineas` (persona, partida, horas por día, costo hora). v2: `colaboradores.sexo`, `.foto_ruta`,
`.jornada` (JSON día → horas); `tareo_lineas.do`, `.de_jornada` (booleano), `.faltas` (JSON con los días marcados) y
`partida_control_id` puede ser nula mientras la línea pide su partida. Permisos `erp.personal.ver`, `.tarear`,
`.cerrar`.

## Reglas y números

- (v4, MV-199) **No cuadra** (semana pasada): lo tareado como % de su jornada efectiva (sin los días feriado) contra la
  dedicación asignada; se aparta **20 puntos** o más (`DESVIO_TAREO`). Ej.: Raúl, 100 % en la Red de datos, 0 h → «no
  cuadra»; Marco, 60 %, 17.6 h de 28 h efectivas (dos feriados) → 63 %, cuadra. **Esperado de un día**: la misma
  propuesta con que se rellena la semana (jornada × dedicación repartida en sus días, 0 en feriado). **Horas
  asignadas**: Σ jornada semanal × dedicación. **Por vencer**: la habilitación vence dentro de 30 días. **Por empezar**
  entra si arranca dentro de 4 semanas y tiene gente. Demo Red de datos, semana 51: 5 personas, 180.8 h asignadas,
  tareado la semana 50 72 % (64.6 de 89.6 h, 1 no cuadra).

- Semana del 09/11/2026 en Plaza de Armas: Julio Chávez (técnico) 20 h en PC-02.03 (360.00) y 24 h en PC-01.02
  (432.00); Luis Vela (ayudante) 24 h en PC-02.03 (288.00) → **68 h por 1,080.00**; **PC-02.03 ejecutado 648.00**;
  **PC-01.02 ejecutado 432.00** (72 % de 600.00). La semana del 16/11 queda abierta.
- Marco Ruiz (especialista) 60 % en Plaza de Armas y 60 % en P8 desde el 23/11 → **120 %, sobreasignado**.
- Tomás León tiene el SCTR vencido (31/10/2026): no se le puede tarear.
- (v3) **Asignado contra tareado**, semana del 23/11: Julio 100 % · tareó 104 % (50 h de 48) y Luis 100 % · 100 %
  **cuadran**; Pedro Salas está 50 % en PRY-2025-0003 y 50 % en PRY-2026-0002 pero tareó sus 44 h en PRY-2026-0002:
  total 100 % contra 100 %, pero por proyecto 100 % contra 50 % y 0 % contra 50 % → **no cuadra**; Tomás, asignado
  100 % sin horas → no cuadra. Carla 100 % · 83 %: cuadra (17 puntos).
- (v3) Raúl Mendoza, contratado el 01/12, sin inducción ni «Trabajos en altura»: en la Red de datos aparece en coral
  «Sin habilitación · Asignado 100 %, sin tarear».
- (v2) Planilla: Lu a Vi 8 h y Sá 4 h = **44 h** (el pedido decía 48: ver supuestos). Marco 60 % de 44 h = 26.4 h →
  **4.4 h** en cada uno de sus 6 días. Horas extra: más de **8 h** en un día. Demo de la semana del 23/11 en Plaza de
  Armas: Julio 10 h el lunes (horas extra), Luis «de la jornada», Marco sin horas el lunes («¿faltó?») y en PC-01.02,
  Tomás en coral; **3 de 4** tareadas; mano de obra **213 %** (S/ 4,214.00 de S/ 1,980.00); PC-01.02 pasa su
  presupuesto. Red de datos: Carla faltó el lunes, Marco suma 48.4 de 44 h (dos proyectos); la semana del 07/12 con
  el 8 y el 9 de diciembre (feriados) en 0.

## Supuestos sin confirmar

- **(v4, MV-199)** Al entrar se ve «Todos los proyectos» (el lienzo muestra uno elegido). La «Mano de obra» muestra lo
  gastado acumulado contra lo presupuestado y, aparte, lo de este mes (no hay presupuesto mensual de mano de obra). En
  Tareo la semana también ofrece la pasada (para cerrarla). Con «Todos», el tareo es una cuadrícula por proyecto y
  sus semanas no se abren solas (se abren al elegir el proyecto). «Hoy» (asistencia) queda solo en el celular. El
  «no cuadra» descuenta los feriados de la jornada. Los avisos y la categoría no se muestran en la vista Tareo.
- (v3) El desvío se mide en **puntos de dedicación** con **20** de umbral, como constante (podría ser un parámetro); la
  comparación es solo de la **semana pasada** (MV-114 pide confirmarlo).
- El costo del tareo es el estándar de la categoría; el real de planilla (flujo 9) no existe todavía.
- No hay pantalla «Mis horas» para desarrollo: las horas de desarrollo se tarean igual, en la misma tabla.
- Una semana cerrada no se corrige desde aquí (el ajuste de reclasificación es el del plan 2.8).
- La sobreasignación avisa pero no impide.
- (v2) La **mano de obra presupuestada** de una partida es su presupuesto vigente (el mismo saldo que usa Partidas):
  no existe todavía el desglose de mano de obra por partida; la del proyecto suma las partidas donde se tarea. Lo
  gastado es el costo del tareo de todas sus semanas hasta la elegida (cerradas y abiertas).
- (v2) Que el relleno use la **dedicación** de la asignación (MV-069 pide confirmarlo).
- (v2) Que la partida sea la de la **semana anterior**: se toma la última semana en que tareó en ese proyecto (MV-069 pide
  confirmarlo).
- (v2) **Planilla: 48 h o 44 h.** El pedido dice «Lu a Vi 8 h y Sá 4 h = 48 h»; esos días suman 44 h. Se dejó Lu a Vi 8 h
  y Sá 4 h (44 h); si son 48, se cambia la jornada propuesta.
- (v2) Eventual sin jornada propuesta (vacía); en la demo los eventuales llevan Lu a Vi 8 h (Julio, Lu a Sá 8 h; Diana,
  vacía).
- (v2) «¿faltó?» solo marca días ya pasados o de hoy, y no en líneas «de la jornada».
- (v2) Llegar a una semana (también futura) la abre y la rellena.
- (v2) El detalle del panel lista las asignaciones vigentes de cada semana (no había otro detalle); no se editan desde
  ahí. Las iniciales que siguen en el sistema son de usuarios (menú, avisos), no de colaboradores: no se tocaron.

## Atajos tomados

- **(v4, MV-199)** `PersonalEnProyectosService` lee proyectos, contratos, usuarios y línea con consultas directas y
  recalcula el «no cuadra» de cada persona por proyecto con una consulta por persona (pocos datos de demo); en el repo
  original, un endpoint del módulo Proyectos da la cabecera y el cálculo va agrupado en SQL. La cuadrícula de «Todos» es
  una por proyecto, sin paginar.
- (v3) El caso de Pedro (tareo de la semana pasada en la historia clínica) se escribe directo en la tabla desde el
  seeder: Pedro trabaja en oficina y no tiene SCTR, así que `tarear()` lo rechazaría.
- (v3) Asignado contra tareado se calcula al mirar, con consultas directas desde `PersonalService::asignadoContraTareado`.
- (v2) Tareo: la cuadrícula llama métodos de la página que llaman a `TareoService`; sin acciones registradas ni
  historial por celda; la jornada se guarda como JSON en el colaborador; «faltó» como JSON en la línea; las cifras se
  recalculan en cada cambio con consultas directas.
- (v2) La foto se sirve por `/personal/fotos/{id}` con solo el permiso de ver personal; el sexo es nulo en la base
  (obligatorio solo en los formularios); las fotos de demo son SVG dibujados por el seeder.

- Estado como texto; sin acciones registradas ni historial; consultas directas en las pantallas.
- La habilitación de campo se guarda como fecha calculada en el colaborador (v3: sale de sus documentos y de lo que pide su categoría; ver t7-personas), no por proyecto.

## Cambios desde la versión anterior

- **v4** (observaciones-22, punto 7, MV-199): Personal en proyectos se mira desde el proyecto: filtros verticales a la
  izquierda, cabecera del proyecto con cuatro cifras, tarjetas de su gente con el % dedicado y clic a la ficha de RR. HH.
  al centro; Asignación · Tareo pasa a «Personas · Tareo» con los mismos filtros; Tareo sin tira de semanas ni cifras
  propias, con columna de hoy, días futuros en gris, celdas coral y columnas Total y Asignado; «Nuevo colaborador» se
  va a Recursos humanos; `/tareo` lleva a la vista Tareo. Demo (`Demo\PersonalProyectosCasosSeeder`): Red de datos con
  5 personas (Raúl no cuadra y su habilitación está incompleta; Diana entra con la habilitación por vencer y sin horas
  hoy; Milagros tareó menos el lunes); Milagros repartida con el Colegio Los Andes, por empezar el 04/01; Plaza de
  Armas en ejecución sin personal esta semana. Revisada en claro y oscuro.
- **v3** (observaciones-11, MV-114, MV-115 y MV-116): Personal asignado y Tareo en una sola caja «Personal en
  proyectos» con dos pestañas; asignado contra tareado de la semana pasada en la tarjeta y en el panel; Tareo dentro de
  la barra del proceso; la habilitación para tarear pasa a ser la completa de MV-116 (los mensajes dicen «habilitación»,
  no «SCTR»). Demo: Pedro no cuadra por proyecto; Raúl sin habilitación. Revisada en claro y oscuro.
- **v2** (observaciones-6, MV-067): Personal asignado pasa de tabla a tarjetas con foto o avatar, buscador y panel de
  detalle; el colaborador gana sexo y foto. Demo (`Demo\FotosPersonalSeeder`): todos con sexo; 5 de 10 con foto
  ilustrada inventada (hombres y mujeres), el resto con avatar; dos colaboradoras nuevas: Milagros Torres Alva (60 % en
  Red de datos, con foto) y Diana Paz Carrión (sin asignar, sin SCTR, sin foto).
- **v2** (observaciones-6, MV-069 y MV-070): jornada por persona (en Nuevo colaborador, en Fichas laborales con su
  acción **Jornada** y su columna, al contratar y en la tarjeta de Personal asignado); el tareo se rellena solo y pasa a
  cuadrícula con tira de semanas, cifras, avisos, vistas por persona o partida, cierre con resumen y asistencia «Hoy».
  Se va «Agregar horas» y «Proyecto y semana». Demo en `Demo\TareoCasosSeeder`.

## Dónde está en el código

`app/Modules/Erp/Personal/` (provider, migración con las categorías, `Services/PersonalService.php`,
`Filament/Pages/Asignacion.php` (v4: las dos vistas) y `TareoSemanal.php` (v4: solo lleva a la vista Tareo), `Services/PersonalEnProyectosService.php` y `TareoService::cuadricula()` (v4), `DesgloseCifrasPersonal::personalEnProyectos()`, vistas `asignacion/pantalla` y `tareo/cuadricula`; la caja en
`PersonalServiceProvider` y la barra en `Nucleo/Navegacion/Proceso.php`); datos en `DemoSeeder::tramo4()` y
`Demo\TareoCasosSeeder` (v3: `asignadoContraTareado()`).
