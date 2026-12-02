# Observaciones 11 (undécima tanda)

Pedido de Sebastián, desde el 2026-12-02. Cada punto se registra como decisión en `docs/traspaso/decisiones.md` y
actualiza su ficha.

Los puntos 1 a 3 ya los aplicó Sebastián en su copia con parches de la sesión analista (`resultados-torta.patch`,
`personal-en-proyectos.patch` y `tareo-dentro-del-proceso.patch`). Para la constructora: si no están en `main`, aplícalos
tal como se describen aquí; si ya están, solo regístralos (decisión y ficha) y revisa que se vean bien en claro y oscuro.

## 1. Oportunidades → Resultados: «¿Por qué perdemos?» en torta

**Hoy:** los motivos de pérdida se ven como barras. **Se quiere:** un gráfico de torta (dona), que a Sebastián le
resulta más natural. Cada motivo es una porción con su color (el primero, el más frecuente, en coral; luego ámbar,
azul, verde, morado, turquesa, rosa y gris, siguiendo al ambiente). Al lado, la leyenda con su color, el nombre, la
cantidad, el monto corto y el porcentaje; al pasar el mouse, el monto exacto. «Contra quién perdemos», las metas y el
pronóstico no cambian.

**Se mantienen todos los motivos** (Precio, Plazo, Experiencia, Sin presupuesto, Técnica, No respondió, Decisión interna,
Proceso desierto): Sebastián evaluó reducirlos a dos grupos y decidió dejarlos como están.

**Datos de demo:** las perdidas del trimestre ya cubren precio, plazo, experiencia y sin presupuesto; deben verse las
cuatro porciones.

**Alcance:** ficha (Oportunidades, vista Resultados; `r1-oportunidades-vistas`).

## 2. Personal asignado y Tareo en una sola caja: «Personal en proyectos»

**Hoy:** dos cajas en Gerencia de proyectos, «Personal asignado» y «Tareo». **Se quiere:** una sola caja, «Personal en
proyectos», con dos pestañas arriba (Asignación y Tareo, como las vistas de Oportunidades). Cada pestaña conserva su
pantalla y sus permisos: registrar horas, asignar y cerrar la semana siguen separados, y el cierre del tareo sigue
protegido. Las rutas `/asignacion` y `/tareo` se mantienen (los enlaces de Mien y del asistente siguen sirviendo). Las
dos pantallas se titulan «Personal en proyectos».

Ya existía (no se toca): al abrir una semana nueva, el tareo trae a la gente asignada con su jornada.

**Asignado contra tareado:** en cada tarjeta de Asignación, debajo de las cuatro semanas, una línea con la **semana
pasada**: «Sem 48 · 23/11 · Asignado 100 % · tareó 83 %». Las horas tareadas se expresan como % de la jornada semanal
de la persona; si no tiene jornada, se muestran en horas. Si el total o algún proyecto se aparta **20 puntos o más**
(constante `DESVIO_TAREO`), etiqueta coral «no cuadra»; si la semana no está cerrada, «· sin cerrar». Sin asignación ni
horas, la línea no sale. En el panel deslizante de la persona, el mismo cruce **proyecto por proyecto** (código,
nombre, horas tareadas, asignado y tareado), con el proyecto desviado en coral.

**Supuestos a confirmar:** que el desvío se mida en puntos de dedicación y con 20 de umbral (podría ser un parámetro);
que la comparación sea solo de la semana pasada.

**Datos de demo:** al menos una persona con «no cuadra» y otra que cuadra.

**Alcance:** ficha (`t4-personal-tareo`) y navegación (`Proceso::cajas()` de Gerencia de proyectos).

## 3. Tareo dentro de la barra de Gerencia de proyectos

**Hoy (tras el punto 2):** al pasar a la pestaña Tareo desaparecía la barra del proceso (Contratos, Subcontratos,
Proyectos, Personal en proyectos y la frase), porque `/tareo` ya no era una caja. **Se quiere:** que la barra se
mantenga y marque «Personal en proyectos». Se resolvió agregando `'/tareo' => 'asignacion'` en
`Proceso::rutasDentroDe()`, como ya se hace con Leads y Licitaciones dentro de Oportunidades.

**Regla general:** toda pantalla que sea pestaña o subpantalla de una caja conserva la barra de su proceso.

**Alcance:** navegación (núcleo).

## 4. Personas: demanda real, personal clave y selección ordenada

Pedido de Sebastián: el arreglo inicial de las cinco ideas para el proceso Personas (Fichas laborales, Demanda y
selección, Planilla). Se construyen en este orden. La planilla real queda fuera hasta que el contador dé tasas y topes.

1. **Demanda de verdad, desde los proyectos** (Demanda y selección). **Hoy:** dice «próximos 90 días», pero los
   ocupados salen solo de la próxima semana y lo pedido solo de las vacantes abiertas a mano; la brecha casi siempre
   sale «—». **Se quiere:** la demanda por categoría y por mes (los tres próximos), sumando tres fuentes: (a) los
   **proyectos en preparación o en ejecución**, con las horas de mano de obra de su presupuesto repartidas entre su
   inicio y su fin, por categoría (insumo de mano de obra → su categoría de costo hora); (b) las **asignaciones** que
   siguen vigentes y las que terminan (quién se libera y cuándo); (c) las **oportunidades abiertas**, con sus horas de
   mano de obra ponderadas por la probabilidad de su etapa, aparte y en tono suave («probable»). Se compara contra la
   gente activa de cada categoría (horas disponibles según su jornada) y da la **brecha** en personas: «En febrero
   faltan 2 técnicos». Al pasar el mouse, de dónde sale: «PRY-2026-0005 arranca el 02/02 · Carla se libera el 15/03».
   En cada brecha, botón **«Abrir vacante»** con la categoría, el proyecto y la fecha ya puestos.
   **Supuestos a confirmar:** si un insumo de mano de obra no tiene categoría, se cuenta como «Sin categoría» y se
   avisa; un mes laboral de 192 h por persona (como la planilla) cuando no hay jornada.

2. **Personal clave para licitaciones** (Fichas laborales y Licitaciones). Cada ficha laboral junta en un lugar sus
   **certificaciones** con vencimiento (ya existen como documentos), su **experiencia** (proyectos donde estuvo, del
   tareo y de las asignaciones, con cliente, fechas, horas y rol) y su **CV** (archivo). Botón **«Hoja de personal
   clave»**: un PDF por persona con datos, experiencia y certificados vigentes, listo para el expediente. En la
   postulación de una licitación, el requisito «Certificados y experiencia del personal clave» deja elegir a las
   personas y adjunta sus hojas; si un certificado vence antes de la fecha de presentación, aviso coral.

3. **Selección por vacante, en tarjetas** (Demanda y selección). **Hoy:** una tabla donde la vacante se repite en cada
   candidato. **Se quiere:** tarjetas en dos columnas, una por vacante: categoría, proyecto (o «empresa»), cantidad y
   cuántas faltan, desde cuándo, **días abierta**, y su embudo en una barra (postulantes → entrevistados → contratados).
   Orden por urgencia (la que empieza antes y le faltan más, primero), filtros en chips (abiertas, cubiertas, por
   proyecto). Clic: panel deslizante con sus candidatos (nombre, DNI, CV, fecha de entrevista, quién entrevistó, nota) y
   las acciones de cada uno (entrevistar, contratar, descartar con motivo de una lista). Al cubrirse, la tarjeta pasa a
   «cubierta» y la vacante se cierra sola.

4. **Contratar con su habilitación completa** (Demanda y selección y Fichas laborales). Al contratar, la ficha nace
   pidiendo los documentos de habilitación (SCTR, examen médico ocupacional e inducción) y las certificaciones que
   tenga marcadas su categoría; mientras falte alguno, la ficha muestra «Habilitación incompleta» y **no se puede
   tarear** (salvo la autorización con motivo que ya existe). Aviso en Mien a RRHH con lo que falta.

5. **La tabla de demanda con el estilo de la app.** **Hoy:** los encabezados salen pegados y los números desalineados
   (la vista usa clases de estilo que no se cargan). **Se quiere:** cifras arriba (activos, libres, faltan este mes,
   vacantes abiertas) y la demanda del punto 1 debajo, con la brecha en coral, en claro y oscuro.

**Datos de demo:** un proyecto en preparación que arranca el mes que viene y abre brecha de técnicos; alguien que se
libera en dos meses; una oportunidad probable que suma demanda «probable»; dos vacantes (una abierta con tres
candidatos en distintos pasos, otra cubierta); una persona con certificación por vencer antes de una licitación; una
contratación con habilitación incompleta que no deja tarear.

**Alcance:** cruza módulos (Personal, Presupuestos y Proyectos por las horas, Oportunidades por lo probable,
Licitaciones por el personal clave). Fichas `t7-personas` y `t4-personal-tareo`.
