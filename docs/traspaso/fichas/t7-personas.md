# Ficha · Personas: demanda, selección, habilitación, planilla y salida (flujo 9)

- **Estado:** en curso (v9, observaciones-22; la v1 quedó aprobada)
- **Versión:** v9 (Nuevo colaborador vive aquí y la ficha se abre también desde Personal en proyectos, MV-199)
- **Tramo de la ruta:** fuera de la ruta (MV-015)
- **Aprobada (v1):** 2026-11-20 · etiqueta `aprobado/t7-personas-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-09.md`; `parte-8-criterios-aceptacion.md` (F9: J. Chávez
  2,400.00 en ONP → aporte 312.00, neto 2,088.00, EsSalud 216.00, costo empresa 2,616.00).

## Qué hace

Lleva a las personas de la necesidad a la salida, sobre el personal y el tareo de `t4-personal-tareo`. Prevé a quién
se va a necesitar en los próximos tres meses por categoría, desde lo que piden de verdad los proyectos (las horas de
mano de obra de su presupuesto), las asignaciones y las oportunidades probables; abre vacantes, sigue a cada candidato
en tarjetas por vacante y contrata (nace el colaborador con su remuneración, régimen e ingreso, y si la vacante es de
un proyecto queda asignado al 100 %). La habilitación de campo sale de los documentos: SCTR, examen médico
ocupacional, inducción y las certificaciones que pide su categoría; si falta o venció alguno, está incompleta y no se
tarea, salvo con autorización y motivo, y RRHH lo ve en Mien. Cada ficha laboral junta certificaciones, experiencia y
CV, y de ahí sale la hoja de personal clave que pide el expediente de una licitación. La planilla
del mes sale de los contratos y del tareo, con boletas, archivo PLAME y asiento, y muestra cuánto cuestan de verdad
las horas contra su costo estándar por proyecto. La salida arma la lista de pendientes y calcula la liquidación.

## Decisiones de Sebastián

- **MV-199** (cruza módulos; la ficha dueña es t4-personal-tareo) · Recursos humanos responde quién es cada persona;
  Personal en proyectos, quién está en cada obra. «Nuevo colaborador» sale de Personal en proyectos y queda solo aquí;
  la ficha laboral se abre también desde una tarjeta de Personal en proyectos, en una ventana al centro.
- **MV-191** (cruza módulos) · Toda lista de tarjetas se pagina con el pie común («Mostrando 1–8 de 10 personas» ·
  «‹ Anterior · 1 · 2 · Siguiente ›», `?pagina=` en la dirección; un filtro o la búsqueda vuelve a la página 1):
  Personal, 8 tarjetas por página (cuatro filas de dos); Demanda y selección, 6 (tres filas de dos: son altas).
- **MV-168** (ficha) · «Fichas laborales» se parte en dos cajas sin pestañas: «Personal» (lo que era Colaboradores) y «Remuneraciones» (lo que era Pagos del mes, oculta sin el permiso de planilla). Orden: Demanda y selección · Personal · Remuneraciones. Las rutas de antes redirigen. El panel de cada persona sigue siendo la ficha laboral con su sección Pagos. Reemplaza las pestañas de MV-124 y MV-156.
- **MV-167** (ficha) · El proceso «Personas» se llama «Recursos humanos» (título grande «RECURSOS HUMANOS»); solo cambia el nombre: cajas, rutas, permisos, franja y lema quedan igual. Reemplaza el nombre del proceso de MV-016.
- **MV-156** (ficha) · Fichas laborales: pestañas «Colaboradores» y «Pagos del mes» (antes Personas y Planilla; rutas y permisos iguales). Colaboradores en tarjetas de dos columnas con solo foto, nombre, «categoría · vínculo», chip de habilitación y dónde está hoy; filtros en una franja (buscador, Categoría, Vínculo, Proyecto y chips Activos · Habilitación incompleta · Por vencer · Se fueron); «Requisitos por categoría» como enlace discreto. Pagos del mes: el mes con flechas y su estado, los botones, tres cifras, la tabla con foto chica y horas, y el costo real contra el estándar. Reemplaza en lo que toca la tabla de Fichas laborales de MV-124.
- **MV-124** (cruza módulos) · La Planilla vive dentro de Fichas laborales: una caja con las pestañas Personas y Planilla (esta con permiso de planilla); clic en una persona, su panel con Datos, Habilitación, Experiencia y Pagos (Pagos con permiso de planilla: sueldo con su historia, boletas en PDF sin salir, vacaciones y CTS ilustrativas); la caja Planilla sale del inicio y del mapa. Reemplaza el punto 1 de la tanda 12, que no se construyó.
- **MV-121** (ficha) · Demanda y selección: «Pedir personal» reemplaza «Nueva vacante» y «Abrir vacante» (en cada tarjeta sin pedido con todo puesto, y arriba vacío); «Agregar candidato» sale de arriba y va en cada tarjeta ámbar y su panel, ya sabiendo su pedido; el título del formulario dice lo que se pide y la vacante se llama «pedido de personal» en pantalla.
- **MV-119** (cruza módulos) · Remuneración, régimen y todo dato de pago (liquidación incluida) solo con el permiso de planilla (`erp.personal.planilla`), en Fichas laborales y en cualquier otra pantalla, panel, tarjeta o exportación que los muestre.
- **MV-117** (ficha) · Demanda y selección es una sola pantalla de tarjetas por necesidad (maqueta `lienzos/personas/demanda-seleccion.html`), con la vacante adentro; se van la tabla de demanda y la de candidatos. Reemplaza los puntos 4.3 y 4.5 de MV-116.
- **MV-116** (cruza módulos) · Demanda real desde proyectos, asignaciones y oportunidades; personal clave para licitaciones con su hoja en PDF; selección por vacante en tarjetas; contratar con la habilitación completa; la tabla de demanda con el estilo de la app. Reemplaza la demanda de 90 días de la v2.
- **MV-016** (cruza módulos) · Sus pantallas van en el proceso Personas; «Personas» pasa a ser «Fichas laborales».
- **MV-015** (general) · Lo que el v4 tenía y la ruta dejó fuera también entra; flujo 9 con planilla.
- **MV-009** (general) · Aprobada sin revisión; los cambios vienen al final.

## Pantallas y navegación

- **Inicio:** proceso «Recursos humanos» (v7, MV-167; antes «Personas»; franja De Apoyo, MV-016) con «Fichas laborales» y «Demanda y selección» (v5, MV-124:
  la caja «Planilla» salió del inicio y del mapa de procesos; `/planilla` es la pestaña Planilla de Fichas laborales y
  la barra del proceso marca «Fichas laborales»).
- **Personal y Remuneraciones (v7, MV-168; antes la caja Fichas laborales con dos pestañas, MV-124 y MV-156):** dos
  cajas del proceso, sin pestañas dentro, en el orden del flujo: Demanda y selección · **Personal** (`/personal`) ·
  **Remuneraciones** (`/remuneraciones`, solo con el permiso de planilla: sin él la caja no aparece y la dirección da
  403). `/fichas-laborales` redirige a `/personal` y `/planilla` a `/remuneraciones`, con lo que traían (`?periodo=`).
  «Planilla» ya es un vínculo de la persona y «Pagos del mes» se confundiría con los pagos de Tesorería. Las dos abren
  el **mismo panel de la persona** (la ficha laboral, con su sección Pagos); `/personal?ficha=<id>` lo abre (lo usa
  el buscador general).
- **Nuevo colaborador (v9, MV-199):** botón gris «Nuevo colaborador» arriba de Personal (`/personal`), con los mismos
  campos que tenía en Personal en proyectos (nombres, DNI, categoría, vínculo con su jornada propuesta, sexo, vencimiento
  del SCTR y la jornada de Lu a Do); junto al enlace «Requisitos por categoría». La misma ficha laboral se abre al centro
  desde las tarjetas de Personal en proyectos.
- **Personal** `/personal` (v6, MV-156, como «Colaboradores»; v7, MV-168, caja propia; reemplaza la tabla de ocho columnas): **tarjetas en dos columnas**
  (una en pantallas angostas), con el ancho de contenido de siempre. Cada tarjeta, solo: la foto redonda grande (64 px)
  a la izquierda; el nombre en negrita; «categoría · vínculo» («Técnico · eventual»); un **chip de habilitación** y
  dónde está hoy («En PRY-2026-0003», varios separados por «·», o «Sin asignar»). Sin sueldo, régimen, jornada,
  certificaciones ni experiencia (están en el panel). Chip: **coral** «Incompleta · faltan N» si le falta algún
  requisito (N cuenta lo que falta y lo vencido) o «Venció trabajos en altura» si todo está pero algo venció; **ámbar**
  «SCTR vence el dd/mm/aaaa» (o «Examen médico…», «Inducción…», la certificación) si lo primero en vencer vence en 30
  días; **verde** «Habilitado». Al pasar el puntero, el detalle. Arriba, **una sola franja de filtros**: buscador por
  nombre o DNI; selectores Categoría, Vínculo (planilla / eventual) y Proyecto (los que tienen asignaciones, más «Sin
  asignar»); debajo, chips sin cantidad: **Activos** (el de entrada) · **Habilitación incompleta** (chip coral) · **Por
  vencer (30 días)** (chip ámbar) · **Se fueron** (inactivos; la tarjeta cambia la línea de asignación por «Salió el
  dd/mm/aaaa · motivo»). Sin barra vacía, sin «Filtros activos» y sin el aviso «N documentos vencen en 30 días» (lo
  reemplaza el chip). **Requisitos por categoría** (v3) es ahora un enlace discreto arriba a la derecha (solo con
  permiso de planilla). Clic en una tarjeta: el panel de la persona, sin cambios.
- **Panel de la persona (v5, MV-124; reemplaza la ficha laboral v3):** panel deslizante con el nombre arriba; su foto
  (64 px), «categoría · vínculo», «DNI · en la empresa desde dd/mm/aaaa» y una insignia «Habilitado hasta el …» (verde)
  o «Habilitación incompleta · falta …» (coral). Pestañas:
  - **Datos:** vínculo, categoría, ingreso, jornada, salida (si se fue, con motivo) y CV («Ver su CV» lo abre encima;
    o «Sin CV»). Botones **Foto**, **Cambiar jornada**, **Subir CV** y **Registrar salida** (esta solo con permiso de
    planilla y si sigue activo).
  - **Habilitación:** lo de la ficha v3 (recuadro verde o coral, la lista SCTR / examen médico / inducción /
    certificaciones de su categoría con su estado, y sus certificaciones con emisor y vencimiento) y **Agregar
    documento**.
  - **Experiencia:** la tabla de proyectos de la v3 y **Hoja de personal clave** (el PDF se abre encima del panel).
  - **Pagos** (solo con el permiso de planilla; sin él la pestaña no aparece): tres cifras —**Sueldo vigente** («S/
    2,400.00», «ONP · desde 01/10/2026»), **Vacaciones acumuladas** («22.5 días», «S/ 1,800.00 · desde 01/03/2026») y
    **CTS acumulada** («S/ 233.33», «1 mes desde 01/11/2026»), estas dos con la marca «ilustrativo»—; **Historia del
    sueldo** (desde, sueldo, régimen, motivo; la primera «· vigente») con **Cambiar sueldo** (sueldo, régimen, desde,
    motivo); **Boletas** mes a mes (periodo, neto, horas tareadas, «· en cálculo» si la planilla no está cerrada) con
    **Ver boleta**, que abre el PDF encima sin salir; y la nota de cómo se calculan vacaciones y CTS.
  - Las acciones y los PDF se abren encima del panel; al cerrarlos, el panel sigue ahí.
- **Ficha laboral (v3, panel deslizante):** «categoría · vínculo · DNI», «En la empresa desde»; **Habilitación de
  campo**: recuadro verde «Habilitación completa hasta dd/mm/aaaa» o coral «Habilitación incompleta: no se le puede
  tarear (salvo autorización con motivo)» y la lista de lo que pide (SCTR, Examen médico ocupacional, Inducción de
  seguridad y cada certificación de su categoría con «· la pide su categoría»), cada uno con «Falta», «Venció el …»
  (coral), «Vence el …» (ámbar si vence en 30 días; verde si no) o «Vigente»; **Certificaciones** con emisor y
  vencimiento; **Experiencia**: tabla proyecto (código y nombre), cliente, fechas («a la fecha» si sigue), horas
  tareadas y rol (su categoría); al pie **Hoja de personal clave** (abre el PDF) y «Ver su CV» o «Sin CV».
- **Hoja de personal clave (v3)** `/personal/hoja/{colaborador}` (PDF): nombre, «categoría · personal clave», la
  empresa y la fecha; Datos (DNI, cargo, en la empresa desde, vínculo); Experiencia (proyecto, cliente, desde, hasta,
  horas, rol); Certificaciones vigentes (certificación, emisor, vence). El CV se sirve por `/personal/cv/{colaboradores|candidatos}/{id}`.
- **Demanda y selección** `/vacantes` (v4, MV-117; maqueta `docs/vibe/pedidos/lienzos/personas/demanda-seleccion.html`):
  una sola pantalla de tarjetas, como Gerencia de proyectos. Cada tarjeta es **una necesidad de gente** (una categoría,
  para un proyecto u oportunidad, desde una fecha) que sale del cálculo de demanda; la vacante vive dentro de su tarjeta.
  - **v5 (MV-121): en pantalla la vacante se llama «pedido de personal»** (en el código sigue «vacante»). Insignia «Sin
    pedido», cifra «Pedidos abiertos», «Falta 1 más sin pedir», ficha «Pedido de personal · Técnico».
  - Botón de la página (v5): solo **Pedir personal**, vacío (categoría, proyecto o «Para la empresa», cantidad, desde,
    perfil), para lo que el sistema no detecta: un reemplazo por renuncia, un puesto de oficina. «Agregar candidato»
    ya no está arriba.
  - **Pedir personal** (v5, reemplaza «Nueva vacante» y «Abrir vacante», que hacían lo mismo): desde una tarjeta sin
    pedido, con categoría, proyecto, cantidad y fecha puestas; el título dice lo que se pide: «Pedir 2 técnicos para
    PRY-2026-0005» («… para la empresa» sin proyecto; vacío: «Pedir personal»); botón «Pedir»; aviso «Pedido de
    personal registrado».
  - **Agregar candidato** (v5): en cada tarjeta ámbar (al lado del embudo) y en su panel. Ya sabe a qué pedido va (sin
    lista para elegirlo): título «Agregar candidato · pedido de 2 técnicos para PRY-2026-0001»; campos nombres, DNI,
    CV y nota.
  - **Cuatro cifras:** Faltan este mes (coral si hay), Faltan en 90 días, Vacantes abiertas, Libres hoy.
  - **Chips** con su cantidad: Sin cubrir · Buscando · Probables · Cubiertas (tocar uno filtra; tocarlo otra vez muestra
    todas); a la derecha, buscador por categoría o proyecto. Al filtrar, las tarjetas se reacomodan deslizándose.
  - **Tarjetas** en dos columnas (una en pantallas angostas), por urgencia: sin vacante (la que arranca antes, primero),
    buscando (más días abierta, primero), probables y cubiertas al final. Borde izquierdo del color de su estado. Cada
    una: ícono de la categoría en círculo (cubierta: insignia con visto); «2 técnicos»; «PRY-2026-0005 · nombre corto»,
    «Oportunidad · nombre (50 %)» o «Para la empresa»; insignia de estado; **barra de cobertura** y debajo «1 de 3
    cubierto» (sin vacante) o «1 de 2 contratado(s)», con «arranca 01/02 · en 61 días» (coral a menos de 30 días sin
    vacante) o «desde 01/12» si ya empezó.
  - **Sin vacante** (coral): por qué falta («Milagros se libera de PRY-2026-0001 el 29/01» si hay alguien que se libera;
    si no, «PRY-2026-0005 arranca el 01/02 · 285 h») y **Abrir vacante** con categoría, proyecto, cantidad y fecha puestas.
  - **Buscando · N días** (ámbar): el embudo en chips (postulantes, entrevistados, contratados en verde). Si la brecha de
    su proyecto pide más de lo que busca la vacante: «Falta 1 más sin vacante» en coral y su «Abrir vacante».
  - **Probable** (gris): «Si se gana» y el mes en que arrancaría; sin botón hasta que se gane la oportunidad (al ganarse,
    su proyecto la vuelve «Sin vacante» o «Buscando»).
  - **Cubierta** (verde): quién la cubrió, «· habilitado» o «· habilitación incompleta» con «falta Inducción de
    seguridad» en ámbar. Se cierra sola al completar la cantidad.
  - **Clic** (o Enter): panel deslizante con la necesidad («2 técnicos desde el …», días abierta, perfil), **De dónde
    sale** (las fuentes del cálculo), **Abrir vacante** si falta, y los **candidatos** de su vacante (nombre, DNI, CV,
    entrevista y quién entrevistó, nota, motivo de descarte) con **Agregar candidato**, **Entrevistar**, **Contratar** y
    **Descartar**, que se abren encima del panel. **Doble clic** en una tarjeta con vacante: la **ficha de la vacante**
    (categoría, proyecto, cantidad, desde, perfil; arriba «Abierta desde … · N candidatos, M contratados»); sin vacante,
    el doble clic abre el panel.
- **Remuneraciones** `/remuneraciones?periodo=AAAA-MM` (v5: pestaña de Fichas laborales; v6, MV-156: «Pagos del mes»
  con el lenguaje de la app; v7, MV-168: caja propia «Remuneraciones»): arriba, el **mes con flechas** ‹ › para cambiarlo («Noviembre 2026») y su estado
  («Abierta» / «Cerrada» / «Sin calcular»), y a la derecha los botones que correspondan: **Calcular** y **Cerrar
  planilla** (si está abierta; Cerrar solo si ya se calculó), **Exportar a PLAME** y **Asientos** (si existe). Sin el
  botón «Periodo» ni el subtítulo. **Tres cifras**: Neto a pagar (con «N trabajadores»), Costo empresa (remuneraciones
  más EsSalud) y Horas contra el estándar («672.1 h de 1,344 h», debajo «671.9 h menos que el estándar (192 h por
  trabajador)»; sin color: no es un juicio). La tabla por trabajador: su **foto chica** con el nombre y las horas
  tareadas debajo, régimen, remuneración, aporte, neto, EsSalud, costo empresa, y **Boleta** por fila (el PDF encima);
  clic en una persona abre ahí mismo su panel en la pestaña Pagos. Debajo, «Costo real de las horas contra su costo
  estándar» por proyecto.
- **Tareo → Agregar horas:** campo «Autorización con motivo (solo si su habilitación venció o está incompleta)».
- **Licitación → Expediente (v3, MV-116):** el requisito «Certificados y experiencia del personal clave» (se reconoce por
  «personal clave» en su nombre) muestra debajo a las personas elegidas (enlace a su hoja · categoría) y, en coral,
  «Trabajos en altura vence el 05/12/2026, antes de la presentación» por cada certificado que vence antes de la fecha de
  presentación del cronograma; al abrir el documento, la lista **Personal clave** con buscador para elegirlas. Al armar el
  paquete, cada hoja va en el índice como «Hoja de personal clave · Nombre (categoría)».
- **Mien (v3):** a quien contrata (permiso `erp.personal.planilla`), el grupo «Habilitación incompleta»: «Raúl Mendoza
  Alayo: habilitación incompleta» con «falta Inducción de seguridad, Trabajos en altura»; lleva a Fichas laborales.

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| Nuevo colaborador (v9, viene de t4) | nombres, DNI (8), categoría, vínculo, sexo, SCTR vence (opcional), jornada Lu a Do | DNI de 8 | colaborador; si trae SCTR, su documento y la habilitación recalculada |
| Documento | tipo (sctr, emo, inducción, certificación), nombre, emisor, vence | — | documento; recalcula la habilitación |
| Requisitos por categoría (v3) | por cada categoría, las certificaciones que pide (lista de nombres, con sugerencias de las que ya existen) | — | guarda la lista; recalcula la habilitación de su gente |
| CV (v3) | archivo (PDF, Word o imagen, hasta 10 MB) | — | el CV de la persona |
| Abrir vacante (v3) | la de Nueva vacante, con categoría, proyecto, cantidad (la brecha menos lo que ya está en vacante) y desde puestos | cantidad ≥ 1 | vacante abierta |
| Ficha de la vacante (v4) | categoría, proyecto (o empresa), cantidad, desde, perfil | cantidad ≥ contratados y ≥ 1 | corrige la vacante; queda cubierta si la cantidad iguala a los contratados |
| Entrevistar (v3) | fecha, quién entrevistó (la persona por omisión), nota | ni contratado ni descartado | candidato «entrevistado» con su entrevista |
| Personal clave (v3) | en el documento de la licitación: las personas | — | reemplaza la elección del requisito |
| Nueva vacante | categoría, proyecto (opcional), cantidad, desde, perfil | — | vacante abierta |
| Agregar candidato | vacante abierta, nombres, DNI (8), CV (v3, opcional), nota | la vacante sigue abierta | candidato «postulante» |
| Contratar | sexo, remuneración, régimen (ONP o AFP), ingreso | ni contratado ni descartado | colaborador en planilla; candidato contratado; vacante cubierta (con su fecha) al completar su cantidad; asignación 100 % al proyecto de la vacante; v3: su habilitación nace incompleta hasta tener sus documentos |
| Descartar | motivo (v3, de la lista: le falta experiencia, no tiene la certificación pedida, pretensión salarial alta, no se presentó a la entrevista, desistió, otro candidato encajó mejor) | no contratado | candidato descartado con su motivo |
| Tarear con autorización | las horas + autorización (texto) | habilitación vencida o incompleta → exige autorización con texto y el permiso `erp.personal.autorizar` | línea de tareo con su autorización guardada |
| Calcular planilla | periodo | no cerrada | rehace las líneas de los contratos vigentes en el mes (ingreso ≤ fin de mes, sin salida antes del mes) con las horas tareadas del mes |
| Cerrar planilla | — | en cálculo | cerrada; ya no se recalcula |
| Exportar a PLAME / Asientos | — | hay planilla | archivo de texto por trabajador (DNI, conceptos 0121, 0601, 0804); asiento (6211, 6271 contra 4031, 4032/417, 4111) |
| Salida | fecha, motivo y nota de traspaso | activo | asignaciones terminadas en esa fecha; usuario desactivado; liquidación; inactivo |

## Estados

Vacante: abierta → cubierta (se cierra sola al contratar su cantidad). Candidato: postulante → entrevistado → contratado / descartado. Planilla: borrador →
cerrada. Colaborador: activo → con salida.

## Datos

En `colaboradores`: remuneración, régimen (onp, afp), ingreso, salida, motivo de salida, liquidación. En
`tareo_lineas`: autorización. Tablas nuevas `colaborador_documentos` (tipo, nombre, emisor, vence), `vacantes`
(categoría, proyecto, cantidad, desde, perfil, estado), `candidatos` (vacante, nombres, DNI, nota, estado), `planillas`
(periodo único, estado, cerrada en) y `planilla_lineas` (régimen, remuneración, aporte, neto, EsSalud, costo empresa,
horas tareadas). Permisos nuevos `erp.personal.autorizar` y `erp.personal.planilla`. v5: tabla `colaborador_remuneraciones`
(colaborador, desde, remuneración, régimen, motivo; única por colaborador y fecha). v3: `categorias_personal.certificaciones` (JSON con
los nombres que pide), `colaboradores.cv_ruta`, `candidatos.cv_ruta`, `.entrevista`, `.entrevistador`, `.motivo_descarte`,
`vacantes.cubierta_el` y la tabla `licitacion_personal_clave` (documento de la licitación, colaborador; únicos). Los
insumos de mano de obra usan `insumos.categoria_costo_hora_id` para su categoría de personal.

## Reglas y números

- **Sueldo por mes (v5, MV-124):** la historia del sueldo (`colaborador_remuneraciones`: desde, sueldo, régimen,
  motivo) manda; la planilla de un mes usa el sueldo y el régimen que regían al cierre de ese mes. Un cambio que ya rige
  pasa también a la ficha. Sueldo mayor que cero; régimen ONP o AFP.
- **Vacaciones (v5, ilustrativo):** 2.5 días por mes completo desde su último aniversario de ingreso (30 por año); monto
  = sueldo ÷ 30 × días. **CTS (v5, ilustrativo):** (sueldo + sueldo ÷ 6) ÷ 12 × meses completos desde el último
  depósito (1 de mayo o 1 de noviembre; o el ingreso si es posterior). Ejemplo: Julio, S/ 2,400.00, ingreso 01/03/2025,
  al 03/12/2026: 9 meses → 22.5 días, S/ 1,800.00; CTS 1 mes → S/ 233.33.
- **Boleta (v5):** PDF por línea de planilla (`/personal/boleta/{línea}`, solo con permiso de planilla, si no 403):
  trabajador, DNI, categoría, régimen, horas tareadas, remuneración, aporte, neto y EsSalud, con la marca «ejemplo
  ilustrativo».
- **Datos de pago (v5, MV-119):** remuneración, régimen y liquidación son datos de pago; sin `erp.personal.planilla`
  el servicio los entrega vacíos (no solo se ocultan en la vista). El costo estándar por hora de cada categoría no es
  dato de pago (es costo del proyecto) y sigue a la vista. Demo: `jefe.demo@techquk.test` (Martín Arévalo Quiroz, rol
  «jefe-proyecto-demo»: todos los permisos menos el de planilla).
- **Habilitación (v3)** = completa solo si tiene SCTR, examen médico ocupacional, inducción y cada certificación que pide
  su categoría (por nombre, sin distinguir mayúsculas); de cada requisito cuenta el documento que vence más tarde. Vale
  hasta el primer vencimiento entre ellos (la inducción no vence). Si falta alguno, queda incompleta y sin fecha; si
  alguno venció, está vencida. En los dos casos no se tarea (tampoco se rellena ni se marca asistencia) salvo la
  autorización con motivo.
- **Planilla (simplificada):** aporte ONP 13 % o AFP 11.84 %; neto = remuneración − aporte; EsSalud 9 % a cargo de la
  empresa; costo empresa = remuneración + EsSalud. Redondeo a dos decimales.
  F9: J. Chávez 2,400.00 ONP → **312.00 / 2,088.00 / 216.00 / 2,616.00**. L. Vela 1,500.00 → 195.00 / 1,305.00 /
  135.00 / 1,635.00. M. Ruiz 3,500.00 AFP → 414.40 / 3,085.60 / 315.00 / 3,815.00.
- **Costo real de la hora** = costo empresa ÷ 192 h; la diferencia por proyecto = horas × real − horas × costo estándar
  (el de la categoría, que es el que va a las partidas). Demo noviembre, Plaza de Armas: 130 h, estándar 2,064.00,
  real 1,527.12, diferencia −536.88.
- **Demanda (v3):** meses = el actual y los dos siguientes. Lo que **pide** cada categoría en un mes = (a) por cada
  proyecto en preparación o en ejecución que toca el mes, las horas de mano de obra de su presupuesto vigente
  (Σ cantidad del APU × metrado de la partida, por la categoría de su insumo) × días del proyecto en el mes ÷ días del
  proyecto; si su presupuesto no tiene horas de mano de obra, lo que tiene asignado (dedicación × horas de la persona en
  los días de la asignación dentro del mes). Lo que **hay** = las horas de cada persona activa en el mes (jornada
  semanal × días ÷ 7; sin jornada, 192 h al mes), desde su ingreso y hasta su salida. Lo **probable** = horas de mano de
  obra del último presupuesto de cada oportunidad abierta × probabilidad de su etapa, repartidas en 2 meses desde el mes
  siguiente a su cierre estimado (o a hoy, si ya pasó). **Brecha** = redondeo de (pide − hay) ÷ 192, mínimo 0;
  «faltarían» suma lo probable. «Abrir vacante» propone el proyecto que más horas pide ese mes y su fecha (no antes de
  hoy). Demo: Técnicos en enero pide 5.7 · hay 4.0 → **Faltan 2** (+0.6 probable); en febrero pide 5.6 · hay 3.8 →
  Faltan 2, faltarían 3; diciembre «Cubierto».
- **Necesidades (v4, MV-117):** cada brecha del cálculo de un mes se atribuye al proyecto que la pide por su
  presupuesto (el de más horas ese mes; los que solo piden lo asignado, después). Una tarjeta por categoría y proyecto:
  la cantidad es la mayor brecha de los tres meses y la fecha, la del primer mes con brecha; «necesarias» = horas del
  proyecto en ese mes ÷ 192 redondeado (mínimo la brecha) y «cubiertos» = necesarias − brecha. Si hay una vacante abierta
  de esa categoría y ese proyecto, la tarjeta es esa vacante («Buscando»); las demás vacantes abiertas tienen su propia
  tarjeta. Probable: una por oportunidad y categoría, con las personas que pediría al mes si se gana (horas ÷ 2 meses ÷
  192, sin ponderar). Faltan en 90 días = por categoría, la mayor brecha de los tres meses. Demo: «1 especialista ·
  PRY-2026-0005» sin vacante (arranca 01/02, en 61 días); «2 técnicos · PRY-2026-0001» buscando 13 días (4 postulantes,
  2 entrevistados, 1 contratado); «1 técnico · PRY-2026-0004» buscando con «Falta 1 más sin vacante» (la vacante que
  abrió Sebastián al revisar); «1 técnico» y «2 ayudantes» probables de OP-2026-0013 (50 %, enero); «1 ayudante · Para la
  empresa» cubierta por Elmer Sánchez, «falta Inducción de seguridad».
- **Personal clave (v3):** aviso por cada certificado de la persona que vence antes de la fecha «Presentación de
  ofertas» del cronograma (sin fecha, antes de hoy). La hoja muestra solo certificados vigentes.
- **Liquidación (simplificada):** remuneración × meses del año ÷ 12 × 2 (CTS y vacaciones truncas).
- Demo (v3, `Demo\PersonasCasosSeeder`): MO-TEC → Técnico y MO-AYU → Ayudante; Técnico pide «Trabajos en altura».
  **PRY-2026-0004** «Red de datos y videovigilancia del Colegio Los Andes del Norte», en preparación del 04/01 al
  26/03/2027, con 2,652 h de técnicos y 672 h de ayudantes en su presupuesto (480 puntos de red, 48 cámaras, 12
  gabinetes y la certificación de la red). Milagros se libera de la Red de datos el 29/01/2027. OP-2026-0013 (CCTV
  perimetral, propuesta enviada, 50 %) con 496 h de técnicos y 736 h de ayudantes. Vacante de 2 técnicos para la Red de
  datos abierta con Raúl contratado, Diego entrevistado (con CV), Iván postulante y Óscar descartado («No tiene la
  certificación pedida»); la de ayudante, cubierta por Elmer Sánchez (contratado el 01/12, con su habilitación). Raúl
  sin inducción ni «Trabajos en altura»: habilitación incompleta, sin tareo y en Mien. Julio con CV; su «Trabajos en
  altura» vence el 05/12. LIC-2026-0006 presenta el 09/12 con Julio y Marco como personal clave: aviso coral de Julio.
- Demo (v1): 6 personas con contrato, documentos y certificaciones (las de Julio Chávez y Carla Ríos vencen en diciembre);
  Tomás León con el SCTR vencido el 31/10 y dos días tareados con autorización; vacante de 2 técnicos para P8 con tres
  candidatos (Raúl Mendoza contratado desde el 01/12, uno por entrevistar, uno descartado) y otra de ayudante; Kevin
  Ramos salió el 30/09 por renuncia (liquidación 2,250.00); planilla de octubre cerrada y la de noviembre en cálculo.

## Supuestos sin confirmar

- (v6) Horas estándar del mes = 192 h × trabajadores de la planilla (la misma base del costo real por hora).
- (v6) «Dónde está hoy» sale de las asignaciones vigentes hoy (desde ≤ hoy y sin fin o fin ≥ hoy); con varias, todos
  los códigos. El selector Proyecto ofrece los proyectos con alguna asignación.
- (v6) En «Se fueron» el chip de habilitación se sigue mostrando (dice cómo quedó su habilitación al salir).
- (v5) Las dos pestañas son dos direcciones (`/fichas-laborales` y `/planilla`) unidas por las pestañas, como Asignación
  y Tareo; el panel es el mismo en las dos.
- (v5) Vacaciones y CTS proporcionales al tiempo hasta que el contador dé las reglas (lo pidió Sebastián); sin
  descontar vacaciones gozadas ni depósitos hechos.
- (v5) Las boletas incluyen la planilla del mes en cálculo, marcada «en cálculo».
- (v5) «Cambiar sueldo» y «Registrar salida» piden el permiso de planilla; foto, jornada, CV y documentos, el de tarear.
- (v4) Los chips filtran de a uno y, sin chip elegido, se ven todas las tarjetas (la maqueta muestra «Sin cubrir»
  marcado; así se ve cada estado al entrar).
- (v4) La brecha de un mes se atribuye entera a un solo proyecto (el que más horas pide por presupuesto); una tarjeta
  junta los tres meses de una categoría y un proyecto.
- (v4) Una vacante «es de» una necesidad si coincide categoría y proyecto; el título de una tarjeta con vacante es la
  cantidad de la vacante (en la maqueta, «2 técnicos · 1 de 2 contratado»), y sin vacante, lo que falta.
- (v4) En la tarjeta probable se cuenta lo que pediría si se gana (sin ponderar); la demanda y las cifras siguen usando lo
  ponderado.

- (v3) Un insumo de mano de obra sin categoría se cuenta en «Sin categoría» y se avisa; un mes laboral es de **192 h**
  por persona cuando no tiene jornada, y la brecha se cuenta en personas de 192 h (MV-116 pide confirmarlo).
- (v3) Los meses que mira la demanda son el actual y los dos siguientes.
- (v3) Lo probable de una oportunidad arranca el mes siguiente a su cierre estimado y dura **2 meses**; se toma su último
  presupuesto. Las horas de un proyecto se reparten por igual por día calendario.
- (v3) Un proyecto sin horas de mano de obra en su presupuesto pide lo que tiene asignado (si no, la demanda de casi
  todos los proyectos de la demo sería cero). Las personas sin habilitación cuentan como gente que hay.
- (v3) La brecha se redondea (0.4 persona no abre brecha; 0.6 sí). «Abrir vacante» propone como cantidad la brecha
  menos lo que ya está en vacantes abiertas de esa categoría con inicio hasta ese mes.
- (v3) La urgencia de una vacante es: abiertas primero, luego por fecha de inicio y por cuántas faltan; el aviso coral
  sale si empieza en 7 días o menos.
- (v3) La certificación que pide una categoría se reconoce por el **nombre** del documento; el rol en la experiencia es
  la categoría de la persona; los proyectos de la experiencia salen de asignaciones y tareo (no hay proyectos anteriores
  a Techquk).
- (v3) A RRHH se le reconoce por el permiso `erp.personal.planilla`; Mien muestra a toda persona activa con la
  habilitación incompleta o vencida (no solo a las recién contratadas).
- (v3) El requisito de personal clave se reconoce por «personal clave» en el nombre del documento del expediente.

- La planilla es ilustrativa: sin asignación familiar, quinta categoría, gratificaciones, CTS mensual ni vacaciones;
  las reglas reales las valida el contador. La tasa AFP es una sola (11.84 %), sin distinguir la AFP ni la comisión.
- El costo real por hora usa 192 h al mes para todos.
- El archivo PLAME tiene un formato aproximado (no es el de importación oficial de SUNAT).
- Una vacante de proyecto asigna al contratado al 100 % desde su ingreso.
- La salida desactiva el usuario si lo tiene; los demás pendientes (partidas, requerimientos, cuentas, fondos) se
  muestran pero no se traspasan desde aquí.
- Se paga a todos los que tienen contrato el mes completo (sin prorrateo por ingreso o salida a mitad de mes).

## Atajos tomados

- (v6) Las tarjetas de Colaboradores calculan el chip persona por persona (varias consultas por tarjeta) y filtran en
  memoria por chip y proyecto; sin paginar. Vale para decenas de personas, no para cientos.
- (v5) El sueldo vigente vive repetido en `colaboradores` (para lo que ya lo leía) y en su historia; se sincroniza al
  guardar un cambio, no cuando llega la fecha de uno futuro.
- (v5) El visor de PDF es un iframe dentro de una ventana; la dirección se limita a `/personal/…`.
- (v5) Los datos de pago se esconden con el permiso de planilla, como pidió Sebastián, y no con el grupo sensible
  «Remuneraciones» del ADR 0016 (`campos.ver-remuneracion`). En el repo original hay que decidir si son el mismo
  permiso o si el grupo sensible manda.
- (v3) La demanda se calcula al mirar, con consultas directas (`DemandaService`), sin caché ni tabla de resultados.
- (v3) El aviso de Mien se calcula al mirar para todo el personal activo, persona por persona.
- (v3) La habilitación se guarda como fecha calculada en `colaboradores.habilitado_hasta` (2099-12-31 si nada vence) para
  que el tareo siga usando la misma comprobación; se recalcula al agregar un documento o cambiar los requisitos.
- (v3) La hoja de personal clave se genera al pedirla, no se guarda; el paquete de la licitación solo la nombra en su
  índice (no la une al PDF).
- (v3) En la demo, la oportunidad del colegio se da por ganada directo en la tabla (sin cotización aceptada) para que
  nazca PRY-2026-0004; su presupuesto solo tiene mano de obra.
- (v3) Las entrevistas y estados de los candidatos de la demo se escriben directo en la tabla.
- (v4) Las tarjetas se recalculan al mirar (`NecesidadesService` llama al cálculo de demanda cada vez); el panel y la
  ficha buscan su tarjeta por una clave de texto recalculando todo.
- (v4) En la demo, PRY-2026-0005 nace como el colegio (oportunidad ganada directo en la tabla) y la habilitación de
  Elmer queda sin inducción para mostrar la cubierta incompleta.

- Estados como texto; sin acciones registradas ni motor de estados; las pantallas consultan tablas directo (`DB`).
- «Descartar» pasa por el servicio desde la v3 (con motivo).
- La experiencia sale de las asignaciones y del tareo; no hay proyectos anteriores a Techquk.
- Los asientos son un CSV, no entran a contabilidad.
- El seeder pone estados de candidatos directo en la tabla.

## Dónde está en el código

`app/Modules/Erp/Personal/` (`Services/PersonasService.php` —habilitación, selección, planilla y salida—,
`Services/DemandaService.php`, `Services/NecesidadesService.php` (v4), `Services/PersonalClaveService.php`, `Services/PersonalService.php::tarear`, páginas
`Filament/Pages/Personas.php`, `Vacantes.php`, `Planilla.php`, vistas `vacantes`, `necesidad-detalle` (v4), `ficha-laboral`,
`hoja-personal-clave`, `boleta`, `diferencia`; rutas del PDF y del CV y el aviso de Mien en `PersonalServiceProvider`;
migraciones `2026_11_21_200001_personas_planilla_y_salida.php` y `2026_12_02_600001_personas_demanda_y_seleccion.php`);
en Licitaciones, `Filament/LicitacionDeOportunidad.php::documentoAction`, la vista `oportunidad/licitacion.blade.php` y
`PostulacionService::armarPaquete`. Datos en `DemoSeeder::personas()`, `Demo\PersonasCasosSeeder` y `Demo\FichasLaboralesCasosSeeder` (v5: el jefe sin
planilla, la historia de sueldos y Julio con su aumento y las planillas de agosto y septiembre cerradas). v5: el panel
en `Filament/Concerns/PanelFichaLaboral.php` con la vista `ficha-laboral`, las pestañas en `pestanas-fichas`, la boleta
en `boleta-pdf` y `PersonasService::{remuneracionAl, cambiarRemuneracion, pagos, boletaPdf}`; migración
`2026_12_03_100001_historia_de_remuneraciones.php`.
Los datos de pago: `PersonasService::DATOS_DE_PAGO`, `puedeVerPagos()` y `sinDatosDePago()` (v5).

## Cambios desde la versión anterior

- **v9** (observaciones-22, punto 7, MV-199): «Nuevo colaborador» pasa de Personal en proyectos a Personal (Recursos
  humanos); la ficha laboral se abre al centro desde las tarjetas de Personal en proyectos. Demo: Diana Paz completa
  su habilitación (SCTR por vencer) para entrar a la Red de datos.
- **v8** (observaciones-21, punto 14, MV-191): Personal y Demanda y selección con páginas y el pie común de toda lista
  de tarjetas.
- **v7** (observaciones-19): 1 (MV-167) el proceso se llama «Recursos humanos» (también en los pendientes de Mien).
  2 (MV-168) Fichas laborales se parte en las cajas Personal y Remuneraciones; las rutas de antes redirigen.
- **v6** (observaciones-18, punto 2, MV-156): pestañas Colaboradores y Pagos del mes; Colaboradores en tarjetas con
  franja de filtros y chips; Requisitos por categoría como enlace; Pagos del mes con el mes a flechas, tres cifras y la
  foto en la tabla.
- **v5** (observaciones-13): 4.2-4.5 (MV-124) la Planilla pasa a ser una pestaña de Fichas laborales; panel de la
  persona con pestañas y Pagos; historia del sueldo; boletas en PDF. 3 (MV-121) «Pedir personal» y «Agregar candidato» en las tarjetas; la vacante se llama
  «pedido de personal» en pantalla. 4.1 (MV-119) los sueldos, el régimen y la liquidación dejan de verse sin el permiso de
  planilla.
- **v4** (observaciones-11 corregida, MV-117): Demanda y selección pasa a una sola pantalla de tarjetas por necesidad
  con la vacante adentro (cuatro estados con su color, chips, buscador, barra de cobertura, clic al panel y doble clic a
  la ficha de la vacante); se van la tabla de demanda y las tarjetas por vacante de la v3. Demo: PRY-2026-0005 (control
  de acceso del hotel) con su brecha de especialistas sin vacante; la cubierta de Elmer con habilitación incompleta.
  Revisada en claro y oscuro.

- **v3** (observaciones-11, MV-116): la demanda pasa a ser real (proyectos, asignaciones y oportunidades, por mes, con
  brecha, de dónde sale y «Abrir vacante») con cifras arriba y el estilo de la app; la selección pasa de tabla a
  tarjetas por vacante con embudo, chips y panel de candidatos (entrevista, CV, descarte con motivo); la ficha laboral
  en panel deslizante con habilitación, certificaciones, experiencia, CV y la hoja de personal clave en PDF; la
  habilitación pide SCTR, examen, inducción y las certificaciones de su categoría (Requisitos por categoría) y avisa en
  Mien; el personal clave se elige en el expediente de la licitación con aviso de vencimiento. Revisada en claro y
  oscuro.

- **v2** (ronda 1, MV-016): la pantalla «Personas» pasa a llamarse «Fichas laborales» y vive en `/fichas-laborales`
  (en `/personas` chocaba con Personas y empresas y no se podía abrir). Sus cajas van en el proceso Personas (De Apoyo).
