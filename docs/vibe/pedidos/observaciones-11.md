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

3. **Demanda y selección en una sola pantalla de tarjetas, como Gerencia de proyectos** (reemplaza las dos tablas
   de hoy; ajuste de Sebastián del 2026-12-02, maqueta en `lienzos/personas/demanda-seleccion.html`). Cada tarjeta es
   **una necesidad de gente**: una categoría, para un proyecto (u oportunidad) y desde una fecha, que sale del cálculo
   del punto 1. Vacante y demanda dejan de estar separadas: la vacante vive dentro de su tarjeta.
   - **Arriba, cuatro cifras:** faltan este mes (coral si hay), faltan en 90 días, vacantes abiertas, libres hoy.
   - **Filtros en chips** con su cantidad: Sin cubrir, Buscando, Probables, Cubiertas. Buscador por categoría o proyecto.
   - **Tarjetas en dos columnas** (una en pantallas angostas), **orden por urgencia** (sin vacante y arranca antes,
     primero; luego buscando con más días abierta; probables y cubiertas al final). Al filtrar, se reacomodan
     deslizándose. Borde izquierdo con el color de su estado.
   - **Cada tarjeta:** ícono de la categoría en círculo; «2 técnicos» (lo que falta); proyecto u oportunidad con su
     código y nombre corto; insignia de estado; una **barra de cobertura** (cubiertos de lo necesario: «1 de 3
     cubierto»); la fecha de inicio con cuántos días faltan («arranca 02/02 · en 61 días», coral a menos de 30 días sin
     cubrir).
   - **Cuatro estados**, cada uno con lo suyo abajo:
     - **Sin vacante** (coral): por qué falta («Carla se libera recién el 15/03») y botón **«Abrir vacante»** con la
       categoría, el proyecto, la cantidad y la fecha ya puestas.
     - **Buscando** (ámbar): días abierta en la insignia («Buscando · 12 días») y el **embudo** en chips: postulantes,
       entrevistados, contratados.
     - **Probable** (gris): sale de una oportunidad abierta, con su probabilidad («Data center UNPRG (50 %)») y el mes;
       sin botón hasta que se gane (al ganarse pasa a Sin vacante o Buscando).
     - **Cubierta** (verde): quién la cubrió; si le falta habilitación, «falta SCTR» en ámbar (punto 4). Se cierra sola
       al completar la cantidad.
   - **Clic:** panel deslizante con la necesidad (de dónde sale) y los candidatos de su vacante (nombre, DNI, CV, fecha
     de entrevista, quién entrevistó, nota) con sus acciones: entrevistar, contratar, descartar con motivo de una lista.
     **Doble clic:** la ficha de la vacante. «+ Nueva vacante» sigue arriba para lo que no sale de un proyecto (por
     ejemplo, una vacante de oficina: tarjeta con «empresa» en lugar de proyecto).

4. **Contratar con su habilitación completa** (Demanda y selección y Fichas laborales). Al contratar, la ficha nace
   pidiendo los documentos de habilitación (SCTR, examen médico ocupacional e inducción) y las certificaciones que
   tenga marcadas su categoría; mientras falte alguno, la ficha muestra «Habilitación incompleta» y **no se puede
   tarear** (salvo la autorización con motivo que ya existe). Aviso en Mien a RRHH con lo que falta.

5. **Fuera la tabla de demanda de hoy** (encabezados pegados, números desalineados): la reemplazan las cifras y las
   tarjetas del punto 3, en claro y oscuro.

**Datos de demo:** que se vea una tarjeta de cada estado (sin vacante, buscando, probable y cubierta con habilitación
incompleta); un proyecto en preparación que arranca el mes que viene y abre brecha de técnicos; alguien que se
libera en dos meses; una oportunidad probable que suma demanda «probable»; dos vacantes (una abierta con tres
candidatos en distintos pasos, otra cubierta); una persona con certificación por vencer antes de una licitación; una
contratación con habilitación incompleta que no deja tarear.

**Alcance:** cruza módulos (Personal, Presupuestos y Proyectos por las horas, Oportunidades por lo probable,
Licitaciones por el personal clave). Fichas `t7-personas` y `t4-personal-tareo`.
