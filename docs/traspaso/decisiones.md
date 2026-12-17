# Registro de decisiones

Toda decisión que tome Sebastián en este repositorio, en orden, con un número que no se repite (`MV-001`, `MV-002`…).
Es el origen que citarán los planes, los ADR y los registros del repo original: por eso **nunca se borra ni se
reescribe una entrada**. Si Sebastián cambia de idea, se agrega una decisión nueva y la anterior pasa a «reemplazada
por MV-0NN». Solo cambia el estado.

Las fichas dicen qué decisiones están vigentes para cada funcionalidad; este registro dice cómo se llegó ahí.

## Cómo se anota

Una entrada por decisión, la más nueva abajo:

```markdown
### MV-0NN · AAAA-MM-DD · <título corto>

- **Ficha:** `fichas/<ficha>.md` (o «general»)
- **Dijo Sebastián:** sus palabras, citadas cortas, o lo que eligió entre las opciones que le dio el agente
- **Decisión:** qué queda decidido, en una o dos frases
- **Alcance:** ficha · cruza módulos · negocio
- **Estado:** vigente · reemplazada por MV-0NN · descartada
- **Commit:** `<hash>` donde se construyó
```

**Alcance** le dice al repo original dónde va cada una:

- **ficha:** se queda dentro de una funcionalidad (cómo se ve, cómo se navega, qué campo pide). Allá va a la sección
  «Decisiones» del plan de la tarea.
- **cruza módulos:** toca la estructura, una costura entre áreas, el núcleo o un mecanismo compartido. Allá se vuelve
  un ADR.
- **negocio:** dice cómo trabaja Techquk (una regla, un monto, quién aprueba). Sebastián la decidió, pero la empresa
  no la validó: allá entra al análisis y al registro de validaciones como «por validar» con la persona que
  corresponda.

Lo que el agente eligió solo **no va aquí**: va a «Supuestos sin confirmar» de su ficha. Si Sebastián después lo
confirma, recién entonces se vuelve una decisión con su número.

## Decisiones

### MV-001 · 2026-11-19 · La cartera de demostración son los nueve proyectos del plan viejo

- **Ficha:** `fichas/t0-datos-demo.md`
- **Dijo Sebastián:** eligió «Los 9 del plan» entre reutilizarlos, reutilizarlos con fechas recientes o una cartera
  más chica.
- **Decisión:** la demo usa la cartera P1–P9 del plan `2026-11-16-datos-desarrollo-cartera.md` tal cual: sus montos,
  partidas, márgenes, fechas históricas 2024–2026 y estados (cinco cerrados, tres en ejecución, uno en preparación).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «T0: datos de demostración»

### MV-002 · 2026-11-19 · El hospital de la demo es inventado

- **Ficha:** `fichas/t0-datos-demo.md`
- **Dijo Sebastián:** «Inventarlo», en vez de mantener el nombre real que permitía la excepción D2 del plan viejo.
- **Decisión:** P6 y P9 son del «Hospital Regional de Valle Norte», inventado. En los datos de demo no queda ningún
  nombre real; la excepción D2 del plan viejo no se trae.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «T0: datos de demostración»

### MV-003 · 2026-11-19 · Gastos de demostración como origen provisional del costo

- **Ficha:** `fichas/t0-datos-demo.md`
- **Dijo Sebastián:** eligió «Gasto de demostración» entre eso, usar solo la PC-99 o no tener gastos hasta el tramo 3.
- **Decisión:** mientras no existan órdenes, tareo ni rendiciones, el costo de los proyectos de demo entra por un
  documento mínimo «gasto de demostración», imputado a una partida de control (o a la PC-99) con sus montos
  comprometido, ejecutado y pagado. Desaparece cuando lleguen las órdenes de compra (tramo 3).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «T0: datos de demostración»

### MV-004 · 2026-11-19 · Embudo abierto de la demo

- **Ficha:** `fichas/t0-datos-demo.md`
- **Dijo Sebastián:** eligió «~15 abiertas + 3 perdidas».
- **Decisión:** además de las nueve ganadas, la demo trae unas quince oportunidades abiertas repartidas en todas las
  etapas y tres perdidas, con cotizaciones en distintos estados, sobre unas quince cuentas públicas y privadas.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «T0: datos de demostración»

### MV-005 · 2026-11-19 · El tramo 1 empieza por el puente al ERP

- **Ficha:** `fichas/t1-puente-erp.md`
- **Dijo Sebastián:** eligió «Puente al ERP» entre empezar por él, por licitaciones o por la agenda.
- **Decisión:** el orden del tramo 1 es: puente al ERP (ganar → proyecto con presupuesto copiado y comparación),
  después licitaciones, agenda, catálogo y leads.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «T1: puente al ERP»

### MV-006 · 2026-11-19 · El proyecto nace solo al ganar

- **Ficha:** `fichas/t1-puente-erp.md`
- **Dijo Sebastián:** «Solo, al ganar», en vez de un botón «Crear proyecto» aparte.
- **Decisión:** ganar la oportunidad, crear su proyecto y copiar lo cotizado como su presupuesto ocurren en un solo
  paso; si la copia falla, no se gana (confirma el ADR 0023 del repo original).
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «T1: puente al ERP»

### MV-007 · 2026-11-19 · Numeración por dueño desde ahora

- **Ficha:** `fichas/t1-puente-erp.md`
- **Dijo Sebastián:** «Sí, ahora», aunque haya que reconstruir la base.
- **Decisión:** costeos, cotizaciones y presupuestos se numeran por su dueño como dice el ADR 0023:
  «OP-2026-0007 · COT-01 v1», «OP-2026-0007 · PRE-01 v1», «PRY-2026-0013 · PRE-01 v1»; sin dueño, «PRE-2026-0031 v1».
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «T1: puente al ERP»

### MV-008 · 2026-11-19 · La comparación ofertado contra presupuesto va en su propia pestaña

- **Ficha:** `fichas/t1-puente-erp.md`
- **Dijo Sebastián:** eligió «Pestaña propia» entre eso, columnas dentro del presupuesto o un panel deslizante.
- **Decisión:** la ficha del proyecto tiene una pestaña «Ofertado vs. presupuesto», partida por partida, junto a la del
  presupuesto; el tablero muestra la diferencia total y lleva a esa pestaña.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «T1: puente al ERP»

### MV-009 · 2026-11-19 · Hasta terminar el sistema, cada ficha se da por aprobada

- **Ficha:** general
- **Dijo Sebastián:** «al final que termines con todo el sistema allí empezaremos a hacer cambios, por ahora asume que
  sí me gusta».
- **Decisión:** el agente construye la ruta completa sin detenerse a pedir aprobación: cada ficha pasa a «aprobada»
  con su etiqueta al terminarla. Lo que normalmente se preguntaría se resuelve con la opción recomendada y queda en
  «Supuestos sin confirmar» de su ficha. Los cambios de Sebastián llegan al final, con fichas en versión nueva.
- **Alcance:** ficha (forma de trabajo de este repositorio; no es una decisión del producto)
- **Estado:** vigente
- **Commit:** el de «Fichas t0-datos-demo v2 y t1-puente-erp aprobadas»

### MV-010 · 2026-11-19 · El modo «Sistema» sigue el cielo de la sede

- **Ficha:** `fichas/transicion-cielo.md` (se abre al construirla)
- **Dijo Sebastián:** «en modo sistema quiero que exista una transición pues viendo el clima de la ubicación y también
  el transicionamiento de día a noche»; para la ubicación eligió «sede» (en vez de la del navegador).
- **Decisión:** en el modo de apariencia «Sistema», la pantalla deja de copiar al sistema operativo y sigue el cielo
  de la sede de la empresa: claro u oscuro según la salida y puesta del sol de ese lugar y fecha, con una transición
  gradual al amanecer y al atardecer, y el clima la matiza (nublado o lluvia más apagado y atardecer más temprano).
  «Claro» y «Oscuro» siguen fijos.
- **Alcance:** cruza módulos (interfaz del núcleo)
- **Estado:** reemplazada por MV-012
- **Commit:** se anota al construirla

### MV-011 · 2026-11-19 · La transición del cielo va después del tramo 3

- **Ficha:** general
- **Dijo Sebastián:** «hazlo después del tramo 3».
- **Decisión:** el orden sigue: tramo 3 (flujo 2) y, al terminarlo, la transición del cielo (MV-010); después, el tramo 4.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** —

### MV-012 · 2026-11-19 · La ubicación del navegador manda si ya está permitida

- **Ficha:** `fichas/transicion-cielo.md` (se abre al construirla)
- **Dijo Sebastián:** «ahora si ya tiene la ubicación permitida pues esa manda».
- **Decisión:** igual que MV-010 (en «Sistema», la pantalla sigue el cielo: sol, transición gradual y clima), pero la
  ubicación es la del navegador si la persona ya dio el permiso; si no lo dio, la de la sede de la empresa. El sistema
  no pide el permiso solo para esto.
- **Alcance:** cruza módulos (interfaz del núcleo)
- **Estado:** vigente
- **Commit:** se anota al construirla

### MV-013 · 2026-11-20 · El cielo cambia como en la realidad, sin saltos

- **Ficha:** `fichas/t3b-transicion-cielo.md`
- **Dijo Sebastián:** «algo que sea similar a lo que pasa en realidad, el sol se va escondiendo y el ambiente es como
  de un color y luego más oscuro poco a poco hasta que en una hora en particular ya está oscuro».
- **Decisión:** en el tema «Sistema», el ambiente sigue la altura del sol de forma continua: luz dorada mientras baja,
  naranja y rosado al ocultarse, la hora azul y luego oscuro, sin un cambio de tema perceptible; al amanecer, al revés.
  Precisa MV-012 (la ubicación sigue igual).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Transición del cielo»

### MV-014 · 2026-11-20 · Todo lo pendiente entra al MVP

- **Ficha:** general
- **Dijo Sebastián:** «todas de una vez», sobre las partes simuladas (XML, SUNAT, notas por foto con IA), lo que faltaba
  del tramo 5 (moneda extranjera, servicios con vigencia, liquidación, consorcios) y los opcionales (gran momento,
  asistente de ayuda con IA, solicitudes de permiso).
- **Decisión:** se construyen todas antes de cerrar el MVP. La validación con SUNAT queda lista para activarse con las
  credenciales de la empresa; mientras, simulada.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** los de «Cierre del tramo 5» y «Opcionales»

### MV-015 · 2026-11-20 · Lo que el v4 tenía y la ruta dejó fuera también entra

- **Ficha:** general
- **Dijo Sebastián:** «sí, sigue con todo de una vez», sobre la bandeja del SEACE y lo planeado que faltaba: flujo 8
  (postventa, con series de almacén), flujo 9 (las personas, con planilla), tableros de inicio por rol y el cierre del
  proyecto (flujo 6).
- **Decisión:** se construyen antes de cerrar el MVP, en ese orden.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** los de «Postventa», «Personas», «Tableros» y «Cierre»

### MV-016 · 2026-11-20 · El sistema se organiza por procesos: cuatro franjas y 11 cajas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (conversado el 19 y 20 de noviembre) «Dejan de existir las áreas Núcleo, CRM y ERP. Hay cuatro
  franjas, en plural: Estratégicos, Misionales, De Apoyo y Plataforma. 11 cajas en total. Al abrir cada caja aparecen
  sus cajas internas […], que son las pantallas que ya existen».
- **Decisión:** el inicio y la barra lateral muestran procesos, no módulos. Estratégicos: Techquk (¿Cuánto se ganó?,
  Presupuesto de la empresa, Lo aprendido, Reglas del negocio). Misionales: Conseguir el negocio (Oportunidades,
  Convocatorias del SEACE, Campañas), Gerencia de proyectos (Proyectos, Contratos, Personal asignado, Tareo,
  Subcontratos), Abastecer (Requerimientos, Órdenes, Almacén), Facturación y cobranza (Valorizaciones, Facturas
  emitidas, Cobranzas), Postventa (Tickets y series, Suscripciones). De Apoyo: Presupuestar y cotizar (Presupuestos,
  Cotizaciones), Finanzas (Facturas de proveedor, Tablero de pagos, Flujo de caja y conciliación, Rendiciones,
  Servicios con vigencia, Para el contador), Personas (Fichas laborales, Demanda y selección, Planilla), Directorio y
  catálogos (Personas y empresas, Catálogo de productos, Listas, Organigrama). Plataforma: Sistema (Usuarios,
  Configuración, Solicitudes de permiso, Tickets de ayuda). Reglas del negocio (aprobaciones y parámetros sensibles) y
  Listas (catálogos y motivos) salen de Configuración. Los nombres de cajas y franjas son exactamente esos.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 1: el inicio por procesos»

### MV-017 · 2026-11-20 · Mien va arriba, a lo ancho, y absorbe «Mi tablero»

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «Mien va arriba de todo, a lo ancho, y absorbe "Mi tablero" (el tablero por rol)».
- **Decisión:** en el inicio, Mien es una caja ancha encima de las franjas. El tablero por rol deja de ser una caja y
  se ve dentro de Mien, debajo de sus tarjetas, con las mismas pestañas por rol.
- **Alcance:** cruza módulos
- **Estado:** vigente; el tablero de rol debajo de las tarjetas reemplazado por MV-126 (cifras en «Cómo va lo tuyo», listas como pendientes)
- **Commit:** el de «Ronda 1 · paso 1: el inicio por procesos»

### MV-018 · 2026-11-20 · Las franjas se reparten solas en dos columnas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «Las franjas se reparten en dos columnas de alto parecido. Cada franja va junta, con su título.
  El reparto se calcula solo según las cajas que ve cada persona (filtradas por su rol). Si una franja queda vacía para
  alguien, desaparece con su título. En el celular, una columna».
- **Decisión:** lo dicho, para cada persona según sus permisos.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 1: el inicio por procesos»

### MV-019 · 2026-11-20 · Los colores siguen como están; los nuevos se consultan

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «Los colores siguen por ahora como están. Que cada franja se distinga es lo que importa;
  pregúntame antes de elegir colores nuevos».
- **Decisión:** no se crea ningún color. Cada franja usa uno de los colores de siempre y se distingue de las otras.
  Los colores propios de cada franja quedan pendientes de Sebastián.
- **Alcance:** ficha
- **Estado:** reemplazada por MV-033
- **Commit:** el de «Ronda 1 · paso 1: el inicio por procesos»

### MV-020 · 2026-11-20 · Cada proceso abre una portada con sus cajas; dentro, pestañas y miga

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** eligió «Portada con cajas» (y no entrar directo con pestañas, como Configuración) y «Pestañas +
  miga» (y no solo la miga), entre las opciones que le dio el agente.
- **Decisión:** la caja de un proceso abre su portada, con sus cajas internas del tamaño de las del inicio. Dentro de
  una pantalla interna, arriba, la miga «Proceso › Pantalla» para volver a la portada y una fila de pestañas con las
  pantallas hermanas del proceso. La barra lateral muestra las cajas de proceso.
- **Alcance:** cruza módulos
- **Estado:** reemplazada por MV-035
- **Commit:** el de «Ronda 1 · paso 1: el inicio por procesos»

### MV-021 · 2026-11-20 · Comprobantes se parte entre Facturación y cobranza y Finanzas

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** «Las facturas que emite Techquk van a Facturación y cobranza ("Facturas emitidas", junto a
  "Cobranzas"). Las facturas de proveedor, con su cruce de tres vías, van a Finanzas ("Facturas de proveedor")».
- **Decisión:** ya no hay una pantalla de comprobantes: las ventas se ven en Facturas emitidas y Cobranzas; las compras,
  con el cruce de tres vías, en Facturas de proveedor.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 2: partir Comprobantes»

### MV-022 · 2026-11-20 · Cuentas vive dentro de Personas y empresas

- **Ficha:** `fichas/r1-personas-empresas.md`
- **Dijo Sebastián:** «Desaparece la caja Cuentas. Lo que tenía su ficha (quién atiende, contactos, actividad,
  oportunidades abiertas, histórico de precios de la entidad) se ve en la ficha de la persona o empresa. Al entrar a
  Personas y empresas hay dos cajas internas: "Clientes y entidades" y "Proveedores y colaboradores". Una empresa con
  los dos papeles es un solo registro que aparece en las dos. La coherencia de datos se trabaja después».
- **Decisión:** lo dicho. La coherencia de datos entre los dos papeles queda para después.
- **Alcance:** cruza módulos
- **Estado:** vigente; las dos cajas internas al entrar reemplazadas por MV-122 (menú a la izquierda)
- **Commit:** el de «Ronda 1 · paso 3: Cuentas dentro de Personas y empresas»

### MV-023 · 2026-11-20 · La licitación es una sección de la oportunidad

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** «Licitaciones deja de ser caja. La licitación es una sección de la ficha de la oportunidad cuando
  el cliente es una entidad pública: bases, cronograma, expediente, consultas, propuesta y resultado. El resultado
  cierra la oportunidad. La lista de licitaciones con sus plazos es una pestaña o filtro en la portada de
  Oportunidades. La bandeja del SEACE sigue como caja interna ("Convocatorias del SEACE")».
- **Decisión:** pestaña «Licitación» en la oportunidad con las seis partes y sus acciones; el resultado la cierra
  (ganada con la buena pro, perdida si la ganó otro o quedó desierta). «Licitaciones» es una pestaña de la portada de
  Oportunidades.
- **Alcance:** cruza módulos
- **Estado:** reemplazada en parte por MV-074 (la pestaña «Licitaciones» de la portada; la sección de la oportunidad sigue)
- **Commit:** el de «Ronda 1 · paso 4: licitaciones y leads dentro de la oportunidad»

### MV-024 · 2026-11-20 · Los leads son la primera etapa del embudo; Campañas muestra resultados

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** «Los leads son la primera etapa del embudo ("por calificar"). Campañas se queda como caja interna
  pequeña: la lista de campañas con sus resultados (leads, conversión, monto, costo por lead)».
- **Decisión:** «Por calificar» es la primera pestaña de la portada de Oportunidades; la caja Campañas abre la lista de
  campañas con leads, convertidos y tasa, monto generado y costo por lead.
- **Alcance:** cruza módulos
- **Estado:** reemplazada en parte por MV-074 (la pestaña «Por calificar»; Campañas con sus resultados sigue)
- **Commit:** el de «Ronda 1 · paso 4: licitaciones y leads dentro de la oportunidad»

### MV-025 · 2026-11-20 · La agenda es una herramienta del muelle

- **Ficha:** `fichas/t1-agenda.md`
- **Dijo Sebastián:** «La agenda sale del inicio y es una herramienta del muelle, con un ícono de calendario con reloj,
  arriba del de Recortes. Al presionarlo aparecen en el centro dos recuadros pegados: el grande (calendario) muestra
  primero el año completo y enseguida, solo, una animación de acercamiento hasta el mes actual. El día de hoy tiene una
  flecha arriba que lo señala, y los días tienen colores según sus actividades (vencidas, por vencer, programadas,
  hechas); el angosto, pegado al lado (descripciones): al presionar un día, muestra sus actividades con quién, de qué
  cliente u oportunidad y su estado. Mien muestra además una tarjeta "Mi agenda" con lo de hoy, lo vencido y lo que
  está por vencer».
- **Decisión:** lo dicho; la caja Agenda deja el inicio.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 5: la agenda en el muelle»

### MV-026 · 2026-11-20 · En la agenda: botón «Año» y se registra y marca desde las descripciones

- **Ficha:** `fichas/t1-agenda.md`
- **Dijo Sebastián:** eligió «Botón "Año"» (y no el clic en el nombre del mes ni la rueda) y «Registrar y marcar hecha»
  (y no solo marcar ni solo ver), entre las opciones que le dio el agente.
- **Decisión:** un botón «Año» junto al nombre del mes hace la animación al revés y, en el año, un clic en un mes se
  acerca a él. En el recuadro de descripciones cada actividad pendiente tiene «Marcar hecha», y abajo «Registrar
  actividad» para ese día (tipo, cliente, oportunidad opcional, asunto y hora).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 5: la agenda en el muelle»

### MV-027 · 2026-11-20 · La cotización del proveedor se llama «oferta de proveedor» (OFP-001)

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** «Lo que hoy se llama "cotización del proveedor" pasa a llamarse "oferta de proveedor", con su
  propia numeración (OFP-001). La palabra "cotización" queda solo para lo que Techquk le ofrece a sus clientes».
- **Decisión:** lo dicho, en pantallas, documentos y datos.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 6: ofertas de proveedor y herramientas»

### MV-028 · 2026-11-20 · Control de herramientas propias en Abastecer

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** «Nuevo, dentro de Abastecer, junto al almacén: el control de herramientas propias (taladros,
  escaleras, camioneta, equipos de medición): qué herramienta está en qué obra, quién la tiene y cuándo debe volver.
  Por ahora solo se controla dónde está; si su uso se carga como costo al proyecto queda pendiente».
- **Decisión:** caja «Herramientas» en Abastecer que solo controla dónde está cada una. **Pendiente de Sebastián:** si
  su uso cuesta al proyecto.
- **Alcance:** negocio
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 6: ofertas de proveedor y herramientas»

### MV-029 · 2026-11-20 · «Ejecutar proyecto» y los nombres exactos de cajas y franjas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «"Ejecutar la obra" pasa a ser "Ejecutar proyecto" donde aparezca. Revisa que los nombres de las
  cajas y los títulos de las franjas digan exactamente lo de arriba». Y después: «la franja se llama "Plataforma" y su
  única caja se llama "Sistema" (igual que la franja Estratégicos tiene una sola caja, "Techquk"). Las cuatro franjas
  llevan título».
- **Decisión:** el nombre del paso es «Ejecutar proyecto», nunca «Ejecutar la obra». Las cajas, sus cajas internas y
  los títulos de las franjas dicen exactamente lo de MV-016; cada pantalla se titula como su caja.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Ronda 1 · paso 7: nombres»

### MV-030 · 2026-11-20 · Ícono propio de «Conseguir el negocio»: la montaña con la bandera

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/icono-conseguir-el-negocio.md`) «una montaña de dos picos con una bandera
  clavada en la cima del pico principal: ganar el negocio es llegar a la cima. Solo el dibujo, sin ningún texto».
- **Decisión:** la caja usa un ícono propio de línea, de 24 × 24, trazo 1,9 y un solo color (el de su franja): el pico
  principal a la izquierda, el más bajo detrás a la derecha, una línea de nieve en zigzag en cada uno, el mástil en la
  cima y un banderín con muesca en «V». Va en el inicio, la barra lateral y la portada. Referencia en
  `docs/vibe/referencias/icono-conseguir-el-negocio.png`.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Pedido 1: ícono de Conseguir el negocio»

### MV-031 · 2026-11-20 · Ícono propio de «Postventa»: el rompecabezas armado y la flecha que sigue

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/icono-postventa.md`) «un rompecabezas de cuatro piezas encajadas, con una
  flecha que sale de la pieza de abajo a la derecha y sigue ondulando hacia la derecha. La idea: el proyecto ya está
  armado y completo, pero la relación con el cliente continúa. Solo el dibujo, sin ningún texto».
- **Decisión:** ícono propio de línea, 24 × 24, trazo 1,9, un solo color: el cuadrado de 2 × 2 piezas (unos 14 × 14 a
  la izquierda) con una lengüeta por borde interior, y la flecha ondulada con punta abierta saliendo de la pieza de abajo
  a la derecha. Va en el inicio, la barra lateral y la portada. Referencia en
  `docs/vibe/referencias/icono-postventa.png`.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Pedido 2: ícono de Postventa»

### MV-032 · 2026-11-20 · El inicio centrado: la ventana del saludo y la estrella de Mien

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/inicio-ventana-y-mien.md`, propuesta aprobada en el lienzo
  https://claude.ai/artifact/QvZvCuBrPV7VLCCcf7ZraW) «Todo lo de arriba del inicio va centrado: la ventana con la
  animación del momento del día, el saludo grande, la frase, Mien sin caja». «La animación del saludo ya no va
  suelta: se ve a través de una ventana». «Mien deja de ser una caja. Es una estrella dorada grande, centrada».
- **Decisión:** de arriba abajo y centrados: la ventana (168 × 180, arco de medio punto, alféizar, dos travesaños y un
  parante, marco de madera) con la escena del cielo según la hora y el clima; el saludo en 40 px; la frase en cursiva
  gris (620 px como máximo); la estrella de Mien (112 px, halo que late, tres destellos, número de pendientes, «Mien»
  y su resumen; pálida y sin halo cuando todo está al día); debajo, las franjas. En la barra lateral, Mien sigue igual.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Pedido 3: inicio centrado, ventana, estrella de Mien y colores por franja»

### MV-033 · 2026-11-20 · Los colores de las franjas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (punto 4 de `inicio-ventana-y-mien.md`) «reemplaza los colores por área (CRM morado, ERP
  turquesa, Núcleo azul noche). Cada franja queda en un escalón de claridad distinto, para que se distingan aunque
  alguien no perciba bien los colores, y el oro queda solo para Mien». Y en la ronda: «donde te dije "los colores
  siguen por ahora como están" ya no aplica».
- **Decisión:** Misionales turquesa (`#0FC2C4`, texto `#00788A`; oscuro `#00DAFF`), Estratégicos azul noche
  (`#01006F`; oscuro `#6F9BFF`), De Apoyo morado (`#B35FD0`; oscuro `#C3A6FF`), Plataforma gris neutro (`#6E7781`;
  oscuro `#9DA5AE`) y Mien oro (`#936600`; oscuro `#F2C14E`). Todo lo que tomaba el color del área lo toma de su
  franja. Reemplaza MV-019.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Pedido 3: inicio centrado, ventana, estrella de Mien y colores por franja»

### MV-034 · 2026-11-20 · Todas las cajas con la altura de un nombre de dos líneas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/altura-de-cajas.md`) «Un poco más de altura en las cajas, para que entre un
  nombre de dos líneas con aire. Todas las cajas de una misma pantalla con la misma altura. El nombre, como máximo en
  dos líneas. Lo mismo en las cajas internas».
- **Decisión:** las cajas del inicio y las internas miden 9 × 7,5 rem (antes 6,5 de alto), todas iguales; el nombre
  ocupa como máximo dos líneas, sin achicar la letra.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Pedido 4: altura pareja de las cajas»

### MV-035 · 2026-11-20 · La portada de cada proceso: frase, cajas centradas como navegación y contenido debajo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/portada-de-procesos.md`) «Arriba, centrado, una frase representativa del
  proceso, en el color de su franja. Debajo, solo las cajas internas, juntas como un solo cuerpo, centrado: el conjunto
  de cajas es la barra de navegación del proceso. Al presionar una, no se va a otra página: su contenido aparece debajo
  de las cajas. Al entrar se abre siempre la caja del medio. Las cajas se pueden cambiar de posición; el orden queda
  guardado para cada persona. Una opción "Volver al orden original"». Y, entre las opciones que le dio el agente: que en
  las fichas de detalle la barra «sí, sigue arriba».
- **Decisión:** las 11 cajas de proceso siguen este patrón; reemplaza la portada con cajas y las pestañas con miga
  (MV-020). Al entrar, la caja del medio en el orden de la persona (de 3 la 2.ª; de 4 la 2.ª; de 6 la 3.ª); desde un
  enlace, la de ese enlace. En Conseguir el negocio el orden original es Convocatorias del SEACE, Oportunidades,
  Campañas. Las frases se cambian en Configuración sin tocar el código.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Pedido 5: la portada de cada proceso»

### MV-036 · 2026-11-20 · La frase debajo de las cajas, sutil; reordenar como en el muelle

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «que la frase esté abajo de las cajas y que sea más sutil, esto implica más pequeño y menos
  intensidad de color, y quiero que cuando intento cambiar el orden las cajas, pues sea más natural como lo fue en el
  muelle por ejemplo».
- **Decisión:** la frase va debajo de la barra de cajas, chica (15 px), en cursiva y con el color de su franja apagado
  hacia gris. Reordenar se siente como el muelle: una copia de la caja sigue al puntero (mouse o dedo) y las demás se
  corren en vivo a su nuevo lugar; al soltar, la copia se desliza a su sitio. Precisa MV-035.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «La frase debajo y sutil; reordenar como en el muelle»

### MV-037 · 2026-11-20 · Cambiar de pantalla sin recargar toda la página

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/observaciones-de-navegacion.md`, punto 1) «Que al cambiar de opción solo
  cambie el contenido, sin recargar la página entera. La barra lateral, el encabezado, el muelle y el resto del marco se
  quedan quietos. Vale para toda la navegación del sistema. La dirección se actualiza igual y el botón "atrás" funciona.
  Mientras carga, una señal discreta».
- **Decisión:** toda la navegación cambia solo el contenido; lo que debe seguir vivo (muelle, agenda, asistente,
  cielo, ambientación) se conserva entre pantallas; mientras carga, una barra fina arriba.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 1: cambiar de pantalla sin recargar»

### MV-038 · 2026-11-20 · Ícono propio de «Tickets de ayuda»: el ticket con audífonos de soporte

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones, punto 2) «La caja Tickets de ayuda lleva un ícono propio: un ticket con unos
  audífonos de soporte».
- **Decisión:** ícono de línea, 24 × 24, trazo 1,9, un solo color: el boleto ancho (casi todo el lienzo) con una muesca
  en cada lado, los audífonos con micrófono a la izquierda y dos líneas de texto a la derecha. En su caja, la barra y su
  pantalla. Referencia en `docs/vibe/referencias/icono-tickets-de-ayuda.png`.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 2: ícono de Tickets de ayuda»

### MV-039 · 2026-11-20 · Sin textos explicativos en las pantallas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones, punto 3) «Quitar siempre esos textos, en todas las pantallas: el subtítulo o
  descripción de la cabecera de cada pantalla. Si una explicación hace falta de verdad, va en la ayuda (el asistente
  "n_n") o en un ícono de información que se abre al pasar el mouse, nunca como texto fijo. No quites las etiquetas de
  los campos ni los mensajes de error o de confirmación».
- **Decisión:** ninguna pantalla, ficha, panel ni formulario lleva texto que explique cómo funciona. Se quedan las
  etiquetas, los mensajes de error y de confirmación y los datos (cantidades, montos, estados).
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 3: sin textos explicativos»

### MV-040 · 2026-11-20 · Filtros de Tickets de ayuda y el estado «Sin atender»

- **Ficha:** `fichas/op-asistente.md`
- **Dijo Sebastián:** (observaciones, punto 4; propuesta en el lienzo https://claude.ai/artifact/MuDxcC3mfv47874foW8KFk)
  «En una franja fija arriba de la lista, siempre a la vista: el estado como pestañas con contador, Pendientes (se abre
  al entrar), Sin atender, En curso, Resueltos, Todos. El estado "abierto" pasa a llamarse "Sin atender" en todo el
  sistema. Buscador. Filtros en botones pequeños: proceso, quién lo abrió, fecha, esperando más de… Se recuerdan los
  filtros de cada persona».
- **Decisión:** lo dicho; los pendientes se ordenan del más antiguo al más nuevo y los resueltos al revés. Prioridad y
  quién lo atiende quedan fuera por ahora.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 4: filtros de Tickets de ayuda»

### MV-041 · 2026-11-20 · Las filas se mueven al filtrar u ordenar

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones, punto 5) «Cada vez que se presiona un filtro (una pestaña, un filtro en botón, el
  buscador, el orden), la animación es la propia de una tabla: las filas se mueven. Las que siguen se deslizan, las que
  salen se desvanecen y se recogen hacia arriba, las que entran aparecen desde un poco más abajo, una tras otra (unos
  40 ms). Unos 300 ms. Vale para todas las tablas y listas».
- **Decisión:** lo dicho, en toda tabla y lista que se filtra u ordena, y en los tableros de tarjetas; sin animación con
  «reducir movimiento» o «reducir animaciones».
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 5: las filas se mueven al filtrar»

### MV-042 · 2026-11-20 · Un solo azul de resaltado; la franja dice dónde estás

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones, punto 6) «El azul con el que hoy se resalta lo elegido me gusta y se queda, y es el
  mismo para todo el sistema. Lo usan: la opción elegida en las barras laterales internas, los enlaces de acción, el
  foco de los campos y del buscador, las pestañas y los filtros activos. La excepción es la barra lateral principal: esa
  sigue con el color de cada franja. El color de la franja dice dónde estás; el azul dice qué elegiste». Y, entre las
  opciones que le dio el agente: la caja elegida de la barra de un proceso sigue con el color de su franja.
- **Decisión:** el resaltado de lo elegido es siempre el color principal (azul noche en claro, `#6F9BFF` en oscuro).
  Con el color de su franja quedan la barra lateral principal, las cajas (también la elegida de cada proceso), la frase
  de cada proceso y los íconos de las cajas.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 6: un solo azul de resaltado»

### MV-043 · 2026-11-20 · La carga se ve como energía que recorre la franja bajo la barra de arriba

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «para dar la sensación de carga utiliza la franja de abajo del ícono de Techquk» (eligió la
  franja fina bajo la barra superior, entre las opciones que le dio el agente) y «haz una sensación de que comienza a
  pasar una carga de energía por esa franja».
- **Decisión:** al cambiar de pantalla, la franja bajo la barra de arriba se carga de izquierda a derecha con un brillo
  azul y chispas que la recorren; al llegar la pantalla, se completa, destella y se apaga. Reemplaza la barra de
  progreso de Livewire. Precisa MV-037.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «La carga como energía en la franja de arriba»

### MV-044 · 2026-11-20 · La barra de cajas del proceso queda quieta; solo se desliza la marca de la elegida

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/observaciones-2.md`, punto 1) «Que la barra de cajas se quede quieta y lo
  único que cambie sea: la marca de la elegida se desliza de la caja anterior a la nueva, en unos 250 ms; el contenido
  de abajo se reemplaza sin recargar, con un cambio suave y corto. Al usar "atrás", la marca se desliza igual». Y la
  aclaración: «la caja elegida de la barra de cada proceso se marca con el color de su franja (no con el azul), y tiene
  que distinguirse bien de las demás aunque sean del mismo color».
- **Decisión:** lo dicho, en las barras de los once procesos; la marca va en el color de la franja, más marcada (fondo,
  borde fino y línea de abajo) y la caja elegida con su nombre en negrita.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 2.1: la barra de cajas quieta, la marca se desliza»

### MV-045 · 2026-11-20 · En las barras laterales internas, la marca de la opción elegida se desliza en vertical

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-2, punto 2) «El mismo comportamiento en las barras laterales internas de cada
  módulo (Listas, Configuración…): la barra se queda quieta, conserva su desplazamiento; la marca de la opción elegida se
  desliza en vertical de la anterior a la nueva, en el azul de resaltado, en unos 250 ms; solo cambia el contenido de la
  derecha, sin recargar».
- **Decisión:** lo dicho, en todas las barras laterales internas; con «reducir movimiento», la marca salta.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 2.2: la marca de las barras laterales internas se desliza»

### MV-046 · 2026-11-20 · Sin ruta ni título grande; el nombre del módulo bajo la frase, con la letra del logo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-2, punto 3) «Quitar la ruta en todas las pantallas. Debajo de la frase del
  proceso, el nombre del módulo (por ejemplo, DIRECTORIO Y CATÁLOGOS), centrado, con la letra del logo de TECHQUK:
  Audiowide, en mayúsculas. Quitar también el título grande de la pantalla interna. Escritorio 22 px, interlineado 1,2,
  espaciado 0,06 em; celular 18 px; una sola línea; unos 6 px debajo de la frase y unos 28 px antes del contenido».
- **Decisión:** lo dicho; el orden queda barra de cajas, frase, nombre del módulo y contenido. En el color de texto de
  su franja (4,5:1 o más).
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 2.3: sin ruta; el nombre del módulo con la letra del logo»

### MV-047 · 2026-11-20 · Sin el haz de luz al cambiar dentro de un mismo módulo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/observaciones-3.md`, punto 1) «Que en esos cambios no aparezca el haz de luz:
  la marca de la opción se desliza y el contenido de la derecha cambia, nada más. El haz sigue para lo demás: cambiar
  de módulo, abrir una caja desde el inicio, ir desde una tarjeta de Mien. Si un cambio interno tarda más de un segundo,
  una señal discreta dentro del área del contenido». Y, a la pregunta de si tampoco al cambiar entre las cajas de la
  barra de un proceso: «No, tampoco ahí».
- **Decisión:** los cambios dentro de un módulo (cajas de la barra de un proceso y opciones de una barra lateral
  interna) no encienden la franja; si tardan más de un segundo, el contenido se atenúa y una línea fina recorre su borde.
  Precisa MV-043.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 3.1: sin el haz dentro de un módulo»

### MV-048 · 2026-11-20 · Sin título grande también en las pantallas con barra lateral interna

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-3, punto 2) «Quitarlo ahí y en todas las pantallas con barra lateral interna
  (Configuración, Listas y las demás): debajo del nombre del módulo van directo la barra lateral y el contenido. Revisa
  todas las pantallas internas de los 11 procesos».
- **Decisión:** completa MV-046: las opciones de una barra lateral interna tampoco llevan título grande.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 3.2: sin título en las pantallas con barra lateral interna»

### MV-049 · 2026-11-20 · Nadie elige qué módulos ver: cada persona ve lo que su rol permite

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/observaciones-4.md`, punto 1) «Que no exista ninguna opción para que la
  persona elija qué módulos o cajas ver. Cada persona ve siempre y solo lo que su rol le permite. Se queda el cambio de
  orden de las cajas dentro de la barra de cada proceso. Lo que ve cada rol lo define quien administra, en Sistema».
- **Decisión:** se quitan «Elegir módulos» (menú del avatar y al prender la barra) y la preferencia «Módulos de la
  barra», y se borra lo que habían guardado. Reemplaza lo que el repo original decidió en el plan 1.4f (D4) y 1.4g
  sobre ocultar módulos.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 4.1: sin elegir qué módulos ver»

### MV-050 · 2026-11-20 · La barra lateral solo se expande o se comprime

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-4, punto 2) «Que no exista la opción de cambiar el ancho de la barra lateral. Solo
  dos estados: expandida, con los nombres, a un ancho fijo; comprimida, solo los íconos. Se cambia con un botón, con
  una transición corta, y el sistema recuerda el último estado de cada persona».
- **Decisión:** lo dicho; reemplaza el borde arrastrable del repo original (plan 1.3d, D6).
- **Alcance:** cruza módulos
- **Estado:** reemplazada por MV-159
- **Commit:** el de «Observación 4.2: la barra lateral solo se expande o se comprime»

### MV-051 · 2026-11-20 · Las barras laterales siempre entran, sin barra de desplazamiento

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-4, punto 3) «Que entren siempre, ajustándose al alto: cada elemento y el espacio
  entre ellos con un máximo y un mínimo; primero se quita el aire, después se achica el ícono, nunca por debajo de unos
  28 px. Respaldo para el caso extremo: se puede desplazar sin que se dibuje la barra de desplazamiento, con un degradado
  suave que avisa que hay más. Vale para la principal y todas las internas. Con teclado, el elemento enfocado siempre se
  trae a la vista».
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 4.3: las barras laterales siempre entran»

### MV-052 · 2026-11-20 · La estrella de Mien en la barra lateral abre un globo con Mien resumido

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-4, punto 4) «Al presionar la estrella de la barra lateral principal, no se va a la
  página de Mien: se abre un globo pegado a la estrella con Mien resumido. No se puede olvidar ningún pendiente. Clic
  afuera, Esc u otro clic en la estrella lo cierran. Ctrl + clic abre Mien completo en una pestaña nueva. Desde el globo
  solo se mira y se salta: cada pendiente es un enlace al lugar donde se resuelve; no se aprueba ni se rechaza desde
  ahí».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente; la lista agrupada del globo, reemplazada por MV-129
- **Commit:** el de «Observación 4.4: el globo de Mien en la barra lateral»

### MV-053 · 2026-11-20 · La caja Techquk lleva el logo de Techquk con su nombre

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-4, punto 5) «La caja Techquk usa como ícono el logo completo de Techquk: el símbolo
  y su nombre TECHQUK. En el color de la franja Estratégicos, en un solo color. El nombre en Audiowide, el símbolo
  achatado al 85 %. Sale del mismo lugar que el logo del encabezado. Dentro de la caja, el logo con su nombre reemplaza
  al texto "Techquk". En la barra lateral: expandida, el símbolo y TECHQUK; comprimida, solo el símbolo».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 4.5: el logo de Techquk en su caja»

### MV-054 · 2026-11-20 · Ícono propio de «Gerencia de proyectos»: reloj, moneda y barras

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-4, punto 6) «Un reloj, una moneda con el signo de dólar y unas barras que suben: el
  plazo, el costo y el avance. Un solo color; la moneda puede ir rellena con el "$" calado».
- **Decisión:** ícono de línea, 24 × 24, trazo 1,9, un solo color: el reloj abierto abajo con dos agujas, la moneda
  rellena con el «$» calado abajo a la izquierda y tres barras que suben abajo a la derecha. Referencia en
  `docs/vibe/referencias/icono-gerencia-de-proyectos.png`.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 4.6: ícono de Gerencia de proyectos»

### MV-055 · 2026-11-21 · El ícono de la agenda, estilo aplicación: la hoja del día

- **Ficha:** `fichas/t1-agenda.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/observaciones-5.md`, punto 1; opción A del lienzo
  https://claude.ai/artifact/HjBp8UWVJRA7wrserWntJL) «Un ícono estilo aplicación, a todo color: la hoja del día. Banda
  turquesa con el día de la semana abreviado, el número del día grande y un relojito dorado. Cambia solo cada día, en la
  hora de Lima, en español. En modo claro, un borde fino gris cálido. 32 px en el muelle. No toma el color de ninguna
  franja ni del tema».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 5.1: la hoja del día de la agenda»

### MV-056 · 2026-11-22 · El logo de la caja Techquk, en el azul de Estratégicos

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-5, punto 2) «Que vaya en el azul de la franja Estratégicos: `#6F9BFF` en modo
  oscuro y azul noche en modo claro. El símbolo y el nombre, los dos en ese azul. Solo en la caja y en la barra lateral
  principal. Al pasar el mouse o elegida, más intenso, sin volverse blanco ni gris».
- **Decisión:** lo dicho; precisa MV-053.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 5.2: el logo de Techquk en azul»

### MV-057 · 2026-11-22 · Oportunidades: «Mis oportunidades» por defecto, «Embudo de oportunidades» y sin Lista ni Faja 3D

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-5, punto 3) «La vista Tarjetas pasa a llamarse "Mis oportunidades" y es siempre la
  que se abre por defecto. La vista Tablero pasa a llamarse "Embudo de oportunidades". Se eliminan las vistas "Lista" y
  "Faja 3D": sus pestañas, pantallas, rutas y el código que solo usaban ellas. Los enlaces que llevaban a esas vistas
  pasan a "Mis oportunidades". Quedan tres vistas: Mis oportunidades · Embudo de oportunidades · Línea de tiempo».
- **Decisión:** lo dicho. Reemplaza la D1 y la D11 de los planes 2.21c y 2.21d del repo original (Tablero de entrada;
  Lista y Faja 3D como vistas extra).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 5.3: Mis oportunidades y el Embudo»

### MV-058 · 2026-11-22 · El Embudo de oportunidades: el embudo clásico con sus gemas

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-5, punto 4; tablero «A refinada · el embudo con sus gemas», copia en
  `docs/vibe/pedidos/lienzos/embudo/Refinada.dc.html` y `Gema.dc.html`) «Cuatro cifras; a la izquierda, el embudo
  clásico con cuatro franjas que se angostan, cada una con su gema, nombre, talla y probabilidad, monto y cantidad, y
  entre franjas "61 % avanza"; debajo, Ganadas y Perdidas del año; a la derecha, el panel de la etapa elegida con su
  lista. Las gemas, con dibujo profesional, cada una más trabajada que la anterior; solo cambia su dibujo y se usan
  también donde ya aparecen».
- **Decisión:** lo dicho; reemplaza la botonera del Tablero (plan 2.21d, D3 a D6) y el dibujo de las gemas del plan 2.21c
  (D3).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 5.4: el Embudo con sus gemas»

### MV-059 · 2026-11-22 · Todos los colores siguen al ambiente

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-5, punto 5; columna «Propuesta» y componente «Escena» del lienzo, copia en
  `docs/vibe/pedidos/lienzos/ambiente/`) «Que todos los colores de todos los componentes se adapten al ambiente. Las
  superficies nacen del fondo con `color-mix(in oklch, …)`; los colores de las franjas mantienen su identidad pero se
  mezclan con un 12 a 14 % del tinte del ambiente, también el azul de resaltado; vidrio en lo que flota. No cambian los
  íconos de aplicación del muelle ni el logo del encabezado. Los colores de estado toman un toque leve y siguen
  distinguiéndose. Busca cada color escrito a mano. El contraste tiene que seguir cumpliendo en todos los ambientes».
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 5.5: los colores siguen al ambiente»

### MV-060 · 2026-11-22 · La Línea de tiempo: el cronograma refinado, con orden y filtros

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-5, punto 6; propuesta A «Cronograma refinado», copia en
  `docs/vibe/pedidos/lienzos/linea-de-tiempo/Main.dc.html`) «Una fila por oportunidad con su gema, nombre, cliente y
  monto; tramos redondeados por cada etapa, línea punteada desde hoy hasta un rombo dorado, coral y "venció" si ya
  pasó; línea "Hoy". Orden por defecto "Por urgencia" (vencidas, por vencer, a igual día mayor monto, sin fecha al
  final; sin ganadas ni perdidas) con un separador "3 vencidas"; otros órdenes; filtros en chips (buscador,
  vencimiento, etapa con su gema y Cerradas, responsable con Mías por defecto, rango del eje); las filas se deslizan al
  reordenarse».
- **Decisión:** lo dicho; reemplaza el estilo de la vista del plan 2.21d (D11).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 5.6: la Línea de tiempo con orden y filtros»

### MV-061 · 2026-11-22 · El Embudo muestra sus cifras una sola vez

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (`docs/vibe/pedidos/observaciones-6.md`, punto 1) «Aparecen dos filas de cifras. Se queda solo la
  fila de arriba, la de cinco; la de abajo se borra. Revisa que las otras vistas no tengan la misma duplicación».
- **Decisión:** el Embudo usa solo la fila de cinco cifras de la cabecera de las vistas; las otras dos vistas no
  duplicaban.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 6.1: las cifras del Embudo, una vez»

### MV-062 · 2026-11-22 · El muelle se puede mover y se pega al borde

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-6, punto 2) «El muelle se puede arrastrar a otro lugar de la pantalla. Se agarra
  desde cualquier parte que no sea un ícono; al soltarlo se pega al borde más cercano; arriba y abajo se pone
  horizontal; nunca tapa la barra lateral ni el encabezado; recuerda dónde lo dejó cada persona en ese navegador; doble
  clic en la zona de agarre lo devuelve a su lugar. El asistente se queda donde aparece hoy; el muelle, por defecto, un
  poco más arriba para que nunca se superpongan».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 6.2: el muelle se mueve»

### MV-063 · 2026-11-22 · El asistente vuelve a funcionar

- **Ficha:** `fichas/op-asistente.md`
- **Dijo Sebastián:** (observaciones-6, punto 3) «Hoy el personaje aparece, pero nada de su comportamiento funciona.
  Revísalo, arréglalo y comprueba cada punto: clic → chat; paseo con intención; globos (deja una forma de forzar una
  frase sin esperar las reglas); clic derecho → menú; y que siga funcionando después de navegar sin recargar. El
  comportamiento esperado es el de su ficha, que no cambia».
- **Decisión:** arreglado (la causa está en la ficha); se puede forzar una frase con `tqAsistente.probarFrase()`.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 6.3: el asistente vuelve a funcionar»

### MV-064 · 2026-11-22 · La carita del asistente: «Gota de miel», que se vuelve ámbar con el trabajo seguido

- **Ficha:** `fichas/op-asistente.md`
- **Dijo Sebastián:** (observaciones-6, punto 4; lienzos `docs/vibe/pedidos/lienzos/asistente/A.dc.html` y `C.dc.html`)
  «Más realista: volumen, luz y sombra, ojos con brillo, cejas y boca, y que cambie sus facciones de forma natural:
  parpadea a ratos, los ojos siguen el puntero, sonríe al saludar, mueve la boca al hablar, levanta las cejas al
  escuchar, entrecierra los ojos al dormir; cada cambio pasa suave. Diseño "A · Gota de miel". Después de 2 horas de
  actividad sin pausa, la miel se va oscureciendo hacia el ámbar de la propuesta C en unos 30 minutos; 15 minutos de
  ausencia la devuelven a miel; el cambio es continuo; con el ámbar completo, a veces invita a una pausa».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 6.4: la Gota de miel»

### MV-065 · 2026-11-22 · Doble clic en la estrella de Mien de la barra lateral abre la página de Mien

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-6, punto 5) «Un clic sigue abriendo el globo y Ctrl + clic Mien en otra pestaña.
  Doble clic lleva a la página de Mien, en la misma pestaña y sin recargar. El primer clic del doble clic no debe dejar el
  globo abierto ni hacerlo parpadear».
- **Decisión:** lo dicho; precisa MV-052.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 6.5: doble clic en la estrella de Mien»

### MV-066 · 2026-11-23 · «Leer ahora del OECE» con la API real de contrataciones abiertas, leída por páginas

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-6, punto 6) «La dirección vigente de la API … es
  `https://contratacionesabiertas.oece.gob.pe/api/v1/releasesAfter`. La API no acepta `since`. Se pide lo más reciente
  primero y se siguen las páginas (`links.next`) mientras los releases sigan siendo más nuevos que la fecha "desde" (por
  defecto, 3 días atrás), con un tope de páginas (por ejemplo 20). Al terminar, el aviso dice cuántas leyó, cuántas
  entraron y cuántas quedaron fuera por el filtro».
- **Decisión:** lo dicho. Se precisó al probarla: `releasesAfter` con `order=desc` no ordena por fecha (devuelve releases
  de 2024), así que se lee `/releases` del mismo servicio, que sí entrega lo más nuevo primero (20 por página); si la
  dirección configurada es `releasesAfter`, se cambia sola. Reemplaza el supuesto «dirección no confirmada» de la v2.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 6.6: Leer ahora del OECE con la API real»

### MV-067 · 2026-11-23 · «Personal asignado» en tarjetas, con foto de perfil o avatar por defecto

- **Ficha:** `fichas/t4-personal-tareo.md`
- **Dijo Sebastián:** (observaciones-6, punto 7) «Pasa a tarjetas en dos columnas (una en pantallas angostas), una por
  persona activa: arriba la foto de perfil en círculo, el nombre, "categoría · vínculo" y la habilitación SCTR como
  etiqueta (en coral si está vencida o no tiene); debajo sus 4 semanas como barritas de ocupación … gris si está en 0 %,
  en el color normal hasta 100 %, en coral con "sobreasignado" si pasa del 100 %. Arriba, el buscador por nombre … Un
  clic abre el panel deslizante con el detalle. El colaborador gana sexo (obligatorio) y foto (opcional, recortada
  cuadrada). Sin foto, un avatar por defecto de hombre y de mujer, ilustrados, en tonos neutros que sigan al ambiente.
  Nunca fotos de personas reales. El mismo avatar o foto donde aparezca esa persona».
- **Decisión:** lo dicho.
- **Alcance:** ficha (el sexo y la foto cruzan a Personas)
- **Estado:** vigente
- **Commit:** el de «Observación 6.7: Personal asignado en tarjetas con foto»

### MV-068 · 2026-11-23 · Gerencia de proyectos con Proyectos al centro, y sin «Volver al orden original»

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-6, punto 8) «Nuevo orden por defecto de las cajas de Gerencia de proyectos:
  Contratos · Subcontratos · Proyectos · Personal asignado · Tareo. Proyectos queda en el medio y es la que se abre al
  entrar; a la izquierda lo contractual y a la derecha lo de las personas. Cambia el orden original del sistema … borra el
  orden guardado de este proceso en la base de demo. Se quita el botón "Volver al orden original" en todos los procesos
  (y lo que solo él usa). Reordenar arrastrando sigue igual y se sigue guardando por persona».
- **Decisión:** lo dicho; precisa MV-035.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 6.8: Proyectos al centro y sin volver al orden original»

### MV-069 · 2026-11-23 · Tareo: la jornada de cada persona y el tareo que se rellena solo

- **Ficha:** `fichas/t4-personal-tareo.md`
- **Dijo Sebastián:** (observaciones-6, punto 9) «Al registrar o editar un colaborador se define su jornada: qué días
  trabaja y cuántas horas cada día. Viene propuesta según el vínculo (planilla: Lu a Vi 8 h y Sá 4 h = 48 h, la jornada
  máxima legal; eventual: vacía) … Al abrir una semana nueva de un proyecto, el sistema ya trae una línea por cada persona
  asignada a ese proyecto esa semana, con las horas de su jornada multiplicadas por su dedicación, repartidas por igual
  en sus días, en la partida donde tareó la semana anterior … Los feriados van en 0. A quien tiene el SCTR vencido no se
  le rellena: aparece en coral. Las líneas rellenadas se ven más suaves, con la marca "de la jornada", hasta que alguien
  las toca o se cierra la semana. Otros atajos: Copiar la semana anterior, Rellenar con la jornada, Llenar la fila».
- **Decisión:** lo dicho. Quedan por confirmar (en la ficha): la dedicación en el relleno, la partida de la semana
  anterior y las 48 h de planilla (los días que dio suman 44 h).
- **Alcance:** ficha (la jornada es un dato nuevo del colaborador)
- **Estado:** vigente
- **Commit:** el de «Observaciones 6.9 y 6.10: el tareo nuevo»

### MV-070 · 2026-11-23 · Tareo: la vista nueva

- **Ficha:** `fichas/t4-personal-tareo.md`
- **Dijo Sebastián:** (observaciones-6, punto 10; «aprobó todas estas mejoras») «1. Cuadrícula tipo hoja de cálculo …
  se escribe directo en la celda (Tab y Enter avanzan; Esc deshace la celda) y se guarda sola al salir … El formulario
  "Agregar horas" se va. 2. Foto o avatar de cada persona. 3. Tira de semanas del mes … el proyecto como chip. 4. Cuatro
  cifras arriba … 5. Avisos dentro de la cuadrícula: feriados, horas extra, "¿faltó?", SCTR vencido. 6. Ver por persona
  / por partida. 7. La persona en todos sus proyectos ("44 de 48 h"). 8. Cerrar con resumen. 9. Asistencia rápida desde
  el celular: Vino / Faltó, con un selector Semana / Hoy».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observaciones 6.9 y 6.10: el tareo nuevo»

### MV-071 · 2026-11-23 · Contratos: de tabla a tarjetas que avisan antes

- **Ficha:** `fichas/t2-contratos.md`
- **Dijo Sebastián:** (observaciones-6, punto 11; «aprobada completa») «Tarjetas en dos columnas, una por contrato …
  barra doble de plazo contra avance … hitos en miniatura … penalidad diaria y semáforo de la carta fianza. Orden por
  urgencia (borradores arriba como "Por completar" con "Completar y activar"; vencidos; carta fianza a 30 días; días
  restantes; culminados) y otros órdenes. Cinco cifras arriba … Filtros en chips … Segunda vista, "Calendario de
  vencimientos" … Clic: panel deslizante con el resumen y Aplicar penalidad, Registrar adenda y Registrar garantía;
  doble clic: la ficha completa. Avisos en Mien».
- **Decisión:** lo dicho.
- **Alcance:** ficha (los avisos tocan Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 6.11: Contratos en tarjetas que avisan antes»

### MV-072 · 2026-11-23 · Subcontratos: una tarjeta por subcontrato y la alarma de pagar de más

- **Ficha:** `fichas/t4-valorizaciones.md`
- **Dijo Sebastián:** (observaciones-6, punto 12; «aprobada completa») «Tarjetas en dos columnas, una por subcontrato …
  barra apilada del dinero: pagado · aprobado por pagar · por aprobar · por ejecutar … adelanto por amortizar y retención
  acumulada. Bandeja "Por aprobar" con su cuenta y el botón Aprobar. Alarma "le pagas más avance del que cobras" si el
  subcontratista va más de 10 puntos adelante … Cinco cifras arriba. Liberar retención (operación nueva) con el 100 % y
  su conformidad, registrada como acción con su permiso. Ficha del subcontrato (doble clic; un clic, el panel). Orden
  por urgencia y filtros en chips. Avisos en Mien».
- **Decisión:** lo dicho.
- **Alcance:** ficha (la alarma lee Valorizaciones y los avisos tocan Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 6.12: Subcontratos en tarjetas y la alarma de pagar de más»

### MV-073 · 2026-11-23 · El modo oscuro se activa al elegirlo y «Sistema» sigue al cielo en todo

- **Ficha:** `fichas/t3b-transicion-cielo.md`
- **Dijo Sebastián:** (observaciones-7, punto 7) «se puede pulsar "oscuro", pero la app no cambia a modo oscuro … Con
  "Sistema", la app se ve oscura a las 2:30 p. m. en Chiclayo … Haz que en "Sistema" mande el cielo en todos los
  lugares que deciden la clase dark, también después de navegar sin recargar».
- **Decisión:** lo dicho; confirma MV-012 y MV-013.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 7.7: el modo oscuro se activa y "Sistema" sigue al cielo»

### MV-074 · 2026-11-23 · Oportunidades en una sola lista: «Por calificar» es la primera etapa y hay filtro TIPO

- **Ficha:** `fichas/r1-oportunidades-vistas.md` (toca `t1-campanias.md` y `t1-licitaciones.md`)
- **Dijo Sebastián:** (observaciones-7, punto 1) «Se quitan [las pestañas Por calificar · Oportunidades · Licitaciones]:
  todo va en la lista de oportunidades y se separa con los filtros del costado. "Por calificar" es la primera etapa del
  embudo, antes de Prospecto … Elige una gema para esta etapa, anterior a "en bruto" … En "Por calificar" caen los leads
  (Calificar / Descartar) y las licitaciones por decidir (Participar / No participar) … Filtro nuevo "TIPO": Privada ·
  Licitación pública … Plazos de las licitaciones en la tarjeta … en coral a menos de 5 días. El orden por urgencia las
  considera … Los contadores de las pestañas pasan a ser los números junto a cada filtro … Convocatorias del SEACE sigue
  como caja aparte; Campañas también».
- **Decisión:** lo dicho. Reemplaza la parte de MV-023 que hacía de «Licitaciones» una pestaña y la de MV-024 que hacía
  de «Por calificar» una pestaña; `/leads` y `/licitaciones` llevan a Oportunidades con su filtro puesto.
- **Alcance:** cruza módulos (Oportunidades, Campañas y leads, Licitaciones)
- **Estado:** vigente
- **Commit:** el de «Observación 7.1: Oportunidades en una sola lista»

### MV-075 · 2026-11-23 · Sin espacio vacío bajo el nombre del proceso

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-7, punto 2) «Entre "¡Vamos por esas oportunidades!" / "CONSEGUIR EL NEGOCIO" y el
  contenido de la caja queda un espacio vacío grande. El contenido empieza justo debajo del nombre del proceso, con un
  respiro normal (como entre las demás secciones). Revisa que no pase lo mismo en las portadas de los otros procesos».
- **Decisión:** lo dicho, en todas las portadas de proceso.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 7.2: sin espacio vacío bajo el nombre del proceso»

### MV-076 · 2026-11-23 · La postulación se gestiona desde el sistema; el SEACE solo para el envío

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-7, punto 3) «quiero que se haga toda la gestión de postulación y demás desde nuestro
  sistema» … «todo el trabajo en el sistema y en el SEACE solo el envío, hecho por una persona. No se automatiza el
  portal con un robot ni se guardan credenciales del SEACE en el sistema». Diseño elegido: «A · Ruta por pasos», con la
  oferta económica desde el presupuesto.
- **Decisión:** lo dicho: los 8 pasos en la pestaña Licitación (participar, consultas, bases integradas, expediente,
  oferta, paquete, presentar, subsanación y resultado) y sus avisos en Mien.
- **Alcance:** negocio (cómo Techquk postula a licitaciones)
- **Estado:** vigente
- **Commit:** el de «Observación 7.3: la postulación por pasos»

### MV-077 · 2026-11-23 · Convocatorias del SEACE: guardar todo lo liviano, leer solo lo nuevo y reaccionar por eventos

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-7, punto 4) «Pasa a guardarse todo lo que publica el OECE, pero solo sus datos
  livianos … La bandeja muestra solo lo que coincide … Leer solo lo nuevo (lectura incremental) … En segundo plano cada
  hora … Al entrar … si la última lectura tiene más de 15 minutos, lanza otra por detrás y lo nuevo aparece solo …
  "Leer ahora" sigue … Si el OECE no responde, la pantalla sigue con lo guardado … Cada convocatoria nueva o actualizada
  dispara un evento … Filtrar · Priorizar · Avisar en Mien».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente; la lectura de cada hora y la lectura al entrar reemplazadas por MV-120
- **Commit:** el de «Observación 7.4: el SEACE se guarda entero y se lee solo lo nuevo»

### MV-078 · 2026-11-23 · Convocatorias del SEACE: la bandeja con detalle

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-7, punto 5) diseño elegido «B · Bandeja con detalle»: «Reemplaza la tabla de hoy.
  Funciona como un correo: decidir rápido, una por una» — buscador con «Buscar en todo el SEACE», chips de líneas de
  negocio y de «ver», lista compacta con ↑ ↓, detalle con cronograma, ganadores anteriores, responsable y etiquetas, y
  «Registrar como oportunidad»; configuración con «Líneas de negocio … cada una con sus palabras clave y sus palabras
  negativas … y su valor mínimo. Reemplaza el parámetro único de palabras clave», «¿Por qué no entró?», fuentes y el
  umbral de prioritaria.
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 7.5: la bandeja del SEACE con detalle»

### MV-079 · 2026-11-23 · Campañas con su retorno, Mis clientes y el Radar del PAC en espera

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-7, punto 6) «La caja Campañas se divide en secciones con chips arriba: Campañas · Mis
  clientes · Radar del PAC (el calendario del año queda para más adelante)». Campañas: cinco cifras, tarjeta con mini
  embudo, gasto real con el selector de imputación, margen de lo ganado (real o previsto), retorno, formulario y QR,
  WhatsApp, aviso en Mien. Mis clientes: tres grupos, «Ver la lista», «Crear campaña» con seguimiento «día 1 correo,
  día 3 WhatsApp, día 7 llamada, editable … cada paso se vuelve una tarea en Mien». Radar del PAC: «antes de
  construirlo, averigua si los datos abiertos del OECE … entregan los Planes Anuales … Detente y avísame».
- **Decisión:** lo dicho; el Radar del PAC espera la respuesta de Sebastián a la investigación.
- **Alcance:** cruza módulos (Campañas, Oportunidades, Proyectos, Postventa, Finanzas por el gasto, Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 7.6: Campañas con su retorno y Mis clientes»

### MV-080 · 2026-11-23 · Mis oportunidades en 3 columnas como máximo

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-8, punto 1) «Pasan a 3 columnas como máximo: 3 en pantallas anchas, 2 en medianas y 1 en angostas. Las tarjetas crecen para ocupar el ancho (la foto o ilustración de arriba mantiene su proporción)».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.1: Mis oportunidades en 3 columnas»

### MV-081 · 2026-11-23 · Embudo: «Por calificar» también abre su panel

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-8, punto 2) «Al pulsar «Por calificar» debe pasar lo mismo: el panel muestra lo que falta calificar … su gema, nombre, cuenta o contacto, origen … monto o valor referencial … cuánto lleva esperando («hace 3 días», en coral desde 3 días) … primero las licitaciones por decidir, por la fecha de su próximo plazo … luego los leads, del más antiguo al más nuevo … Calificar / Descartar … Participar / No participar … la cantidad y el total».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.2: el panel de «Por calificar» en el Embudo»

### MV-082 · 2026-11-23 · Mis oportunidades: el panel de filtros baja por su cuenta

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-8, punto 3) «El panel tiene su propio desplazamiento … Grupos plegables: Atención y Etapa abiertos; Tipo, Ejecutivo, Línea de solución y Cliente plegados, con la cantidad de filtros activos junto al título … Se recuerda qué grupos dejó abiertos cada persona. Cliente y Ejecutivo, si tienen más de 6 opciones: un buscador pequeño … y las 6 con más oportunidades primero, con «Ver todos». Arriba del panel, «Quitar filtros»».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.3: el panel de filtros baja por su cuenta»

### MV-083 · 2026-11-23 · Oportunidades sin título de página en sus vistas

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-8, punto 4) «Al pasar a la vista «Embudo de oportunidades» aparece el título de página … No debe salir … Revisa que tampoco salga en «Mis oportunidades» ni en «Línea de tiempo» … El botón «+ Nueva oportunidad» se queda, alineado a la derecha en la misma fila de las pestañas de vistas, y sin que lo tape el muelle».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.4: sin título en las vistas de Oportunidades»

### MV-084 · 2026-11-23 · Reordenar las cajas de un proceso no mueve nada más

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-8, punto 5) «Al reordenar solo deben moverse las cajas (con su animación de deslizar) y guardarse el nuevo orden por persona, sin recargar ni volver a pedir la página. Todo lo demás queda exactamente como estaba … Si la vista actual no queda en la dirección (URL), guárdala ahí».
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (navegación de todos los procesos)
- **Estado:** vigente
- **Commit:** el de «Observación 8.5: reordenar cajas sin recargar»

### MV-085 · 2026-11-23 · La caja sigue elegida mientras se esté en su módulo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-8, punto 6) «La caja de un módulo debe quedar elegida mientras la persona siga en ese módulo, en cualquiera de sus pantallas (lista, vistas, crear, editar, ficha, paneles), y solo cambiar cuando pase a otra caja o a otro proceso … también al volver con el botón «atrás» del navegador y después de navegar sin recargar».
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (navegación de todos los procesos)
- **Estado:** vigente
- **Commit:** el de «Observación 8.6: la caja sigue elegida en su módulo»

### MV-086 · 2026-11-23 · Paneles sólidos; lo de atrás oscurecido o desenfocado; el asistente se aparta

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-8, punto 7) «Paneles deslizantes con fondo sólido, no vidrio … la agenda también pasa a fondo sólido … los paneles que salen de un costado la oscurecen con una capa oscura pareja (negro al 40-45 %, sin el gris que lava todo de hoy); las ventanas que salen al medio … la desenfocan (blur) y la aclaran un poco, sin oscurecer … Cada línea de negocio en una caja con borde visible … Campos visibles … montos con formato de soles … Fuentes desactivadas legibles … El asistente no tapa los paneles».
- **Decisión:** lo dicho, para todo el sistema.
- **Alcance:** cruza módulos (todos los paneles deslizantes y ventanas; asistente; Convocatorias)
- **Estado:** reemplazada en parte por MV-088 (lo del asistente: ya no se esconde)
- **Commit:** el de «Observación 8.7: paneles sólidos y legibles»

### MV-087 · 2026-11-23 · La agenda nueva: «Mes con actividades», sólida sobre la pantalla desenfocada

- **Ficha:** `fichas/t1-agenda.md`
- **Dijo Sebastián:** (observaciones-8, punto 8) Diseño elegido «A · Mes con actividades»: «Ventana sólida (sin vidrio), centrada … la pantalla de atrás desenfocada (blur) y un poco aclarada, sin oscurecer … Encabezado: «Noviembre 2026», flechas …, «Hoy», el selector Año · Mes y «+ Registrar actividad». Las vistas Semana y Lista … no se construyen por ahora … El mes: … pastillas con hora y asunto … «+N más» … Hoy con su número en un círculo turquesa … Detalle del día … botón Hecha (pide «Qué pasó», como hoy) … «+ Actividad para este día»».
- **Decisión:** lo dicho; MV-025 y MV-026 siguen.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.8: la agenda nueva»

### MV-088 · 2026-11-23 · El asistente, siempre encima de todo

- **Ficha:** `fichas/r1-inicio-procesos.md` (toca `t1-agenda.md` y `op-asistente.md`)
- **Dijo Sebastián:** «el asistente siempre encima de todo es la única excepción».
- **Decisión:** el asistente queda siempre encima de todo: no se oscurece, no se desenfoca ni se esconde con paneles,
  ventanas o la agenda, y va incluso sobre el velo del cielo. Con un panel del costado se sigue corriendo al otro lado.
  Reemplaza la parte de MV-086 que lo escondía con las ventanas al medio.
- **Alcance:** cruza módulos (asistente; paneles y ventanas)
- **Estado:** vigente
- **Commit:** el de «Asistente siempre encima de todo»

### MV-089 · 2026-11-23 · Convocatorias del SEACE: filtros por región y por entidad

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-8, punto 9) «Como en LicitaLab, se puede acotar por región y por entidad, en dos lugares: En la configuración de la búsqueda … Regiones: chips con los departamentos del Perú; por omisión «Todas» … Entidades excluidas … En la bandeja … dos filtros rápidos con buscador, Región y Entidad, con la cantidad de cada opción … «¿Por qué no entró?» también explica estas dos reglas … con el botón «Traer igual a la bandeja» y, según el caso, «Agregar Cusco a la línea» o «Quitar la entidad de las excluidas»».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.9: región y entidad en Convocatorias»

### MV-090 · 2026-11-23 · Ver el proceso en el OECE, sus documentos y la nomenclatura copiada para el SEACE

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-8, punto 10) «Primero, investiga si el portal de contrataciones abiertas del OECE tiene una página pública de detalle por proceso … Si la tiene, el botón pasa a «Ver en el OECE» … Documentos directos … Muéstralos en el detalle … Si de todos modos hay que ir al buscador del SEACE: el botón «Buscar en el SEACE» copia la nomenclatura al portapapeles y abre el buscador, con un aviso corto … Lo mismo para los botones del SEACE de la postulación».
- **Decisión:** lo dicho: el OECE sí tiene página por proceso.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.10: Ver en el OECE y documentos del proceso»

### MV-091 · 2026-11-23 · La estrella de prioritaria dice por qué

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-8, punto 11) «la estrella dorada de las prioritarias, al pasar el puntero (y al tocarla en pantallas táctiles), dice el motivo: «Prioritaria: valor referencial alto» … o «Prioritaria: ya es cliente»; si son las dos, las dos».
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 8.11: la estrella dice por qué»

### MV-092 · 2026-11-23 · Ganadores anteriores parecidos y el histórico del OECE (ensayo primero)

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-8, punto 12) «Ganadores anteriores en esta entidad muestra los procesos pasados parecidos de esa misma entidad … Datos de demo … 2 o 3 procesos anteriores parecidos … Carga del histórico (una vez, con cuidado): las descargas masivas por año … En el MVP, una carga chica: solo 2025 y solo las regiones configuradas … En segundo plano … Leyendo por partes … Sin duplicados y retomable … En silencio … Primero un ensayo que solo cuenta … muéstrame esos números antes de la carga de verdad … Avance visible en la caja Sistema … con pausar y reanudar … Verificación … índice de texto de PostgreSQL (en español, sin importar tildes)».
- **Decisión:** lo dicho; la carga de verdad espera a que Sebastián vea los números del ensayo.
- **Alcance:** ficha (la carga toca Sistema)
- **Estado:** vigente
- **Commit:** el de «Observación 8.12: ganadores parecidos y el histórico del OECE (sin cargar)»

### MV-093 · 2026-11-23 · Los cambios de la persona se aplican en todas sus pestañas abiertas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-8, punto 13) «Debe aplicarse al instante en todas las pestañas abiertas de esa persona en ese navegador, sin recargarlas: el tema … las preferencias de «Mis preferencias» … el orden de las cajas de un proceso … y los grupos de filtros abiertos o plegados … el asistente en descanso o callado, y la posición del muelle … Lo que es de la pantalla … no se copia».
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (apariencia y preferencias)
- **Estado:** vigente
- **Commit:** el de «Observación 8.13: los cambios en todas las pestañas»

### MV-094 · 2026-11-23 · La Línea de tiempo y las pantallas nuevas siguen los colores del ambiente

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-8, punto 14) «Haz que la Línea de tiempo use las variables del ambiente … los colores de estado … con el toque leve del ambiente … Revisa todas las pantallas … buscando colores escritos a mano … Que no vuelva a pasar: anota en docs/convenciones/interfaz.md que toda pantalla nueva usa las variables del ambiente y nunca colores fijos».
- **Decisión:** lo dicho; regla en interfaz.md («Colores del ambiente en toda pantalla nueva»).
- **Alcance:** cruza módulos (apariencia de todas las pantallas)
- **Estado:** vigente
- **Commit:** el de «Observación 8.14: las pantallas nuevas siguen al ambiente»

### MV-095 · 2026-11-24 · Mis oportunidades, el Embudo y Convocatorias con el ancho normal de Proyectos

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-9, punto 1) «Que se vea como la portada de Proyectos … Las vistas Mis oportunidades y Embudo de oportunidades dejan de forzar el ancho completo … Convocatorias del SEACE también pasa al ancho normal … No cambian la Línea de tiempo ni Campañas … el paso de un ancho a otro es suave».
- **Decisión:** lo dicho.
- **Alcance:** ficha (Oportunidades; Convocatorias del SEACE)
- **Estado:** vigente
- **Commit:** el de «Observación 9.1: el ancho normal de Proyectos»

### MV-096 · 2026-11-24 · Un solo botón «+ Nuevo» en Oportunidades

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-9, punto 2) «Se juntan en un solo botón «+ Nuevo» con menú: Oportunidad (la principal) … Contacto por calificar … Licitación a mano … Lo que hace cada opción no cambia. Igual en las tres vistas de Oportunidades».
- **Decisión:** lo dicho.
- **Alcance:** ficha (Oportunidades)
- **Estado:** vigente
- **Commit:** el de «Observación 9.2: un solo botón «+ Nuevo»»

### MV-097 · 2026-11-24 · El canal de cada lead y la landing de Techquk como fuente

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-9, punto 3) «Todo lead … lleva su canal: Página web, WhatsApp, Instagram, Facebook, TikTok, LinkedIn, Referido, Feria o evento, Llamada, Correo, Otro. Es un catálogo … con su ícono … canal y campaña no son lo mismo … un grupo nuevo «Origen» … Los formularios de contacto de la página web de Techquk crean el lead solo … Protección contra spam: una clave secreta compartida con la landing, una verificación invisible (casilla trampa oculta) y un límite de envíos por minuto … una nota corta de cómo conectarla … una página de prueba … Aviso en Mien».
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (Oportunidades, Campañas, Directorio y catálogos)
- **Estado:** vigente
- **Commit:** el de «Observación 9.3: el canal de cada lead y la entrada desde la landing»

### MV-098 · 2026-11-24 · La vista «Canales» en Campañas

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-9, punto 4) «En la caja Campañas, junto a «Campañas» y «Mis clientes», una sección más: «Canales». Mide cómo rinde cada medio. Una tarjeta por canal … leads, calificados (y %), ganados, monto ganado, margen de lo ganado y, si el canal tiene gasto, costo por lead y retorno, con los mismos cálculos de Campañas … Orden por leads … Clic en una tarjeta: lleva a Oportunidades … con el filtro Etapa = Por calificar y Origen = ese canal … Cifras arriba … Datos de demo … Lo que no se construye todavía … va a ideas-para-despues.md».
- **Decisión:** lo dicho.
- **Alcance:** ficha (Campañas)
- **Estado:** vigente
- **Commit:** el de «Observación 9.4: la vista Canales en Campañas»

### MV-099 · 2026-11-24 · Oportunidades: diez mejoras para ganar con margen y no perder negocios

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-9, punto 5) «Margen previsto … una etiqueta … verde … coral … Sin barrita … El mínimo es un parámetro (crm.margen_minimo, 12 %) … Propuesta sin respuesta: 7 días … Aprobación de descuentos … Esperando aprobación … el permiso nuevo crm.cotizaciones.aprobar-margen … ¿Ya existe? … Por qué se perdió … Resumen y siguiente paso (IA) … Quién decide … Competidores … la vista nueva «Resultados» … ¿Por qué perdemos? … Pronóstico de cierres … Metas por ejecutivo».
- **Decisión:** lo dicho; el mínimo es el parámetro que ya existía (`crm.cotizacion_margen_minimo`), ahora en 12 %.
- **Alcance:** cruza módulos (Oportunidades, Cotizaciones, Mien, Directorio y catálogos)
- **Estado:** vigente
- **Commit:** el de «Observación 9.5 (parte 4): pérdidas, quién decide, resumen sugerido y Resultados»

### MV-100 · 2026-11-24 · Convocatorias del SEACE: configuración inicial guiada de la búsqueda

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-9, punto 6) «Se agrega un asistente de configuración inicial … al entrar … si no hay ninguna línea … y se puede volver a abrir desde «Búsqueda» … ventana al medio … pasos y barra de avance … ¿Qué vende la empresa? … ¿Dónde trabaja? … ¿Desde qué monto? … Vista previa … Guardar … De la empresa, no de cada persona … el permiso nuevo crm.convocatorias.configurar-busqueda … Cada cambio queda registrado … Sugerencias con IA (opcional)».
- **Decisión:** lo dicho.
- **Alcance:** ficha (t1-licitaciones); permiso nuevo e historial de cambios
- **Estado:** vigente
- **Commit:** el de «Observación 9.6: el asistente de configuración de la búsqueda»

### MV-101 · 2026-11-24 · Convocatorias del SEACE solo con datos reales y el resultado de cada lectura

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-9, punto 7) «En Convocatorias del SEACE no se inventan datos … Quita del demo las convocatorias inventadas … La bandeja, «Buscar en todo el SEACE», «Ganadores anteriores» y el «¿Cuánto bajar?» se llenan solo con lo leído del OECE … «X leídas · Y entraron a tu bandeja» … El OECE no respondió · reintentar … el detalle». Y al preguntarle qué hacer con lo que dependía de ellas, eligió «Borrar, pero cuidar las licitaciones»: los ganadores anteriores ficticios se quedan solo como dato de demo de las licitaciones de Oportunidades (nunca en la bandeja ni en «Buscar en todo el SEACE»).
- **Decisión:** lo dicho; los procesos anteriores ficticios quedan marcados como demo y solo los usan las licitaciones de demo.
- **Alcance:** ficha (t1-licitaciones); toca los seeders de demo
- **Estado:** vigente
- **Commit:** el de «Observación 9.7: Convocatorias solo con datos reales»

### MV-102 · 2026-11-24 · El modo desarrollo se puede prender y el interruptor «Datos de demo» usa dos bases

- **Ficha:** `fichas/t0-datos-demo.md`
- **Dijo Sebastián:** (observaciones-9, punto 8) «deja TECHQUK_MODO_DESARROLLO=true sin comentar en .env.example … Interruptor «Datos de demo» en la barra de desarrollo … Apagados: el sistema se ve como quedaría en una instalación real … Vale para todo el sistema, sin excepción … No debe borrar nada ni obligar a reconstruir la base … Propón la forma antes de construirla … y espera mi elección». Eligió: «A, dos bases. Con una condición: la configuración se mantiene igual en las dos bases (parámetros como el margen mínimo, la configuración de la búsqueda del SEACE, catálogos, usuarios, permisos y mis preferencias). Si la cambio en una, se copia a la otra. Lo que sí queda separado son los datos de trabajo (oportunidades, proyectos, gastos, etc.). Y en la barra de desarrollo que siempre se vea en qué base estoy.»
- **Decisión:** dos bases (la de siempre con la demo y `techquk_limpia`); la configuración se copia sola de una a otra; la barra muestra la base en uso.
- **Alcance:** cruza módulos (núcleo: modo desarrollo; datos de demo de todos los módulos)
- **Estado:** vigente
- **Commit:** el de «Observación 9.8: el modo desarrollo y el interruptor «Datos de demo»»

### MV-103 · 2026-11-24 · Campañas y Canales: contactos nuevos o ya registrados, y barras «N de X»

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-9, punto 9) «Contactos, sin barra: una línea «15 contactos llegaron · 11 nuevos · 4 ya registrados» … Se reconocen por mismo teléfono, mismo correo o mismo RUC … Un contacto ya registrado no se duplica: se une al que existe … Si ya tenía una oportunidad abierta, no se crea otra: se anota en su historial … Oportunidades, con barra … «3 de 15» … Ganadas … «1 de 3» … Al pasar el puntero por «ya registrados», la lista corta … «costo por contacto nuevo» al pasar el puntero».
- **Decisión:** lo dicho.
- **Alcance:** ficha (Campañas); el reconocimiento toca Directorio (contactos y cuentas)
- **Estado:** vigente
- **Commit:** el de «Observación 9.9: contactos nuevos o ya registrados y barras N de X»

### MV-104 · 2026-11-24 · Campañas: ficha de cada campaña, atajos de la tarjeta y «Registrar gasto» al medio

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-9, punto 10) «Clic en la tarjeta → la ficha de la campaña … Cabecera … Las cifras de la tarjeta en grande … Pestañas: Contactos … Oportunidades … Gastos … Seguimiento … Actividad … Atajos en cada tarjeta … cada uno abre una ventana al medio (no un panel lateral; decisión de Sebastián) … Contactos … Oportunidades … Ganadas … Presupuesto y gasto … Los atajos se ven como enlaces … «Registrar gasto» en una ventana al medio … con fecha, concepto, monto, comprobante (archivo opcional) y el selector de imputación que ya existe … Al guardar, la tarjeta y la ficha se actualizan sin recargar».
- **Decisión:** lo dicho.
- **Alcance:** ficha (Campañas)
- **Estado:** vigente
- **Commit:** el de «Observación 9.10: ficha de la campaña, atajos y gasto al medio»

### MV-105 · 2026-11-24 · Retorno real y retorno esperado, calculados al mirar

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-9, punto 11) «Retorno esperado … margen previsto × probabilidad de su etapa (si no tiene cotización, monto × probabilidad × el margen mínimo del parámetro …), dividido entre lo gastado. Se muestra en gris con la palabra «esperado» … Retorno real … margen de los proyectos ganados ÷ lo gastado, en verde (1× o más) o coral … Mientras el proyecto está en ejecución, usa su margen actual … Las dos a la vez … «9.1× · + 2.3× esperado» … Sin gasto registrado: «sin gasto» … Se calcula al mirar … Si alguna pantalla tarda más de lo normal por esto, dímelo antes de guardarlo en caché … «Por cada S/ 1 invertido volvieron S/ 9.10 de ganancia»».
- **Decisión:** lo dicho; se calcula al mirar (las pantallas no se pusieron lentas: Campañas ≈ 1.5 s, Canales ≈ 1.8 s, la ficha ≈ 1.3 s, como Proyectos ≈ 1.9 s), sin caché.
- **Alcance:** ficha (Campañas); lee Oportunidades y Proyectos por sus servicios
- **Estado:** vigente
- **Commit:** el de «Observación 9.11: retorno real y esperado»

### MV-106 · 2026-11-24 · «Mis clientes» pasa a llamarse «Volver a vender»

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-9, punto 12) «la sección «Mis clientes» (observación 7.6) se llama «Volver a vender» … Cambia el chip, el título, los textos, la ruta si lleva el nombre (con redirección desde la vieja) y las fichas; el tipo de campaña que nace de ahí se sigue llamando «Clientes». Orden de los chips: Campañas · Canales · Volver a vender».
- **Decisión:** lo dicho.
- **Alcance:** ficha (Campañas)
- **Estado:** vigente
- **Commit:** el de «Observación 9.12: «Mis clientes» pasa a «Volver a vender»»

### MV-107 · 2026-11-24 · Convocatorias del SEACE: prueba de punta a punta con datos reales

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-9, punto 13) «prueba con la app levantada y datos reales del OECE todo el circuito de Convocatorias del SEACE, paso por paso, y entrégame una lista corta con cada punto marcado funciona / no funciona (y, si no, qué pasaba y cómo lo arreglaste)».
- **Decisión:** lo dicho; lo que no funcionaba se arregló en la misma prueba.
- **Alcance:** ficha (t1-licitaciones)
- **Estado:** vigente
- **Commit:** el de «Observación 9.13: prueba de punta a punta de Convocatorias»

### MV-108 · 2026-12-02 · Almacén completo: kardex, series, conteos, kits, almacenes de obra y devoluciones

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-10, punto 1) kardex por ítem; portada con chips por almacén y stock mínimo; devolución de obra que baja el costo del proyecto; «las series usan las de Postventa, no crees otras»; conteo físico con aprobación cuando el ajuste pasa S/ 1,000; kits; almacenes de obra y transferencias (el costo cae en el proyecto al consumirse); devolución al proveedor con nota de crédito pendiente; venta de material; «no hay ingreso sin orden»; un permiso por movimiento.
- **Decisión:** lo dicho, más lo que S10 pide al cerrar: un proyecto no se cierra con stock en su almacén de obra.
- **Alcance:** cruza módulos (Compras, Proyectos, Postventa, Finanzas)
- **Estado:** vigente
- **Commit:** el de «Observación 10.1: Almacén completo»

### MV-109 · 2026-12-02 · Abastecer: ofertas por enlace, último precio, calificación, entregas, juntar, reposición, plan y acuerdos

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-10, punto 2) solicitud de oferta con enlace único sin cuenta que vence con el plazo y cuya respuesta entra sola al cuadro («en el MVP el enlace se copia» a mano; límite de envíos); último precio pagado con alerta si se aleja más de un % (parámetro, 10 %); calificación de proveedores que sale sola (a tiempo, atraso, devoluciones por fallas, precio contra el promedio, comprado en 12 meses) en el cuadro y en la ficha del proveedor, con comentario; «Mejor precio», «Mejor entrega» y recomendación, adjudicar a otro sigue pidiendo motivo; entregas atrasadas y por vencer (2 días, parámetro) con aviso en Mien, «Llamar al proveedor» y «Nueva fecha» con motivo que cuenta para la calificación; juntar requerimientos de varias obras en un cuadro y una orden, cada parte en su proyecto y partida; reposición automática bajo el mínimo (al máximo o al doble del mínimo, parámetro), en borrador y sin duplicarse; plan de compras desde el presupuesto y el cronograma, restando almacén y con el plazo habitual («si no hay cronograma por partida, usa la fecha de inicio del proyecto»); acuerdos de precio que se aplican solos, con usos y aviso un mes antes de vencer.
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (Compras, Almacén, Proyectos y Presupuestos, Mien, Directorio)
- **Estado:** vigente en parte (MV-209 cambia la pantalla de acuerdos; MV-217 quita la caja de Plan de compras)
- **Commit:** el de «Observación 10.2: Abastecer»

### MV-110 · 2026-12-02 · Facturación y cobranza: ficha de la factura, SIAF, descuentos, gestiones, cifras, conciliación, notas y factoring

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-10, punto 3) la ficha de una factura por cobrar con «Conformidad → Factura entregada → Devengado → Girado → Pagado» y el expediente SIAF; «investiga primero» si la Consulta Amigable se puede consultar «de forma automática y estable»; «si no se puede, las fases se marcan a mano con su fecha (y lo anotas). Dime qué encontraste antes de construir la consulta»; requisitos para cobrar desde una plantilla del contrato, lo que falta en coral y aviso en Mien; de lo facturado a lo que llega: detracción 4 %, retención del IGV 3 % «nunca las dos», penalidades, garantía retenida 10 % por cobrar al final con aviso; gestiones y compromisos de pago con aviso si vencen y recordatorio N días antes (5); Cobranzas con por cobrar, vencido, garantías, cobrarás este mes y el siguiente, días promedio de cobro (meta 45), antigüedad por tramos y tabla por cliente que filtran; conciliación bancaria (Excel/CSV primero) con coincide / probable / sin factura y «Confirmar los N», sin volver a proponer lo conciliado; estado de cuenta del cliente en PDF; notas de crédito y débito (XML o a mano) que ajustan lo por cobrar y el ingreso del proyecto; factoring con adelanto y costo financiero cargado al proyecto.
- **Decisión:** lo dicho. Hallazgo sobre el SIAF (avisado antes de construir): la única consulta por expediente del MEF pide captcha; la Consulta Amigable y los datos abiertos no tienen detalle por proveedor ni expediente; no hay API para privados. Las fases se marcan a mano.
- **Alcance:** cruza módulos (Facturación y cobranza, Finanzas, Contratos, Proyectos, Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 10.3: Facturación y cobranza»

### MV-111 · 2026-12-02 · Postventa: costo por proyecto, preventivo, técnico en el celular, QR, portal, encuesta, RMA, indicadores y soluciones anteriores

- **Ficha:** `fichas/t6-postventa.md`
- **Dijo Sebastián:** (observaciones-10, punto 4) cada visita en garantía (horas a su costo, repuestos, movilidad) «se carga al proyecto» del equipo y el margen real lo incluye, con tabla de margen al entregar y con postventa (coral si baja más de 2 puntos), «lo que se cobra (fuera de garantía) es ingreso, no costo»; planes de mantenimiento preventivo que crean solas sus visitas con lista de chequeo por tipo de equipo e informe en PDF (chequeos, hallazgos, fotos, firma), hallazgos que abren ticket, vencidas en coral con aviso en Mien; el técnico en el celular (su día, chequeo, fotos, materiales del almacén o de la camioneta, firma, «Cerrar visita»); QR por serie con página pública para reportar fallas y la historia si tiene sesión, etiquetas por lote; portal del cliente por enlace revocable; encuesta al cerrar el ticket (en el MVP el enlace se copia), resumen del trimestre y aviso a Gerencia con 2 o menos; RMA con seguimiento y equipo de respaldo; indicadores con meta 95 % y equipos con 3 o más fallas en 6 meses («Reclamar al fabricante» o «Cambiar equipo»); soluciones anteriores del mismo modelo y sugerencia de la IA («sugerido, lo decides tú»; en la demo ya sugeridas).
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (Postventa, Proyectos, Almacén, Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 10.4: Postventa»

### MV-112 · 2026-12-02 · SIAF: botón «Consultar en el MEF» con los datos para copiar

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (a la pregunta del SIAF, opción A) «A, con el botón».
- **Decisión:** en la ficha de la factura, un botón abre la consulta oficial del expediente en el MEF en otra pestaña y, al lado, el año, la unidad ejecutora de la entidad y el expediente SIAF, cada uno para copiar; la persona resuelve el captcha y anota la fase. La unidad ejecutora se guarda en el contrato. Completa MV-110 (las fases siguen a mano).
- **Alcance:** ficha (t5-finanzas)
- **Estado:** vigente
- **Commit:** el de «SIAF: botón para consultar el expediente en el MEF (MV-112)»

### MV-113 · 2026-12-02 · Oportunidades → Resultados: «¿Por qué perdemos?» en torta

- **Ficha:** `fichas/r1-oportunidades-vistas.md`
- **Dijo Sebastián:** (observaciones-11, punto 1) los motivos de pérdida en «un gráfico de torta (dona), que a Sebastián le resulta más natural»: cada motivo una porción con su color (el más frecuente en coral; luego ámbar, azul, verde, morado, turquesa, rosa y gris, siguiendo al ambiente), al lado la leyenda con color, nombre, cantidad, monto corto y porcentaje, y el monto exacto al pasar el mouse. «Se mantienen todos los motivos»: evaluó reducirlos a dos grupos y decidió dejarlos como están. «Contra quién perdemos», las metas y el pronóstico no cambian.
- **Decisión:** lo dicho (lo aplicó Sebastián en su copia; la constructora lo registra y revisa claro y oscuro). Reemplaza solo las barras de MV-099.
- **Alcance:** ficha (r1-oportunidades-vistas)
- **Estado:** vigente
- **Commit:** el de «Pedido: undécima tanda de observaciones» (código) y el de «Observación 11: registro y Personas» (registro)

### MV-114 · 2026-12-02 · Personal asignado y Tareo en una sola caja, «Personal en proyectos», con asignado contra tareado

- **Ficha:** `fichas/t4-personal-tareo.md`
- **Dijo Sebastián:** (observaciones-11, punto 2) una sola caja «Personal en proyectos» en Gerencia de proyectos, con dos pestañas arriba (Asignación y Tareo, como las vistas de Oportunidades); cada pestaña conserva su pantalla y sus permisos; las rutas `/asignacion` y `/tareo` se mantienen; las dos se titulan «Personal en proyectos». En cada tarjeta de Asignación, la semana pasada: «Sem 48 · 23/11 · Asignado 100 % · tareó 83 %» (horas como % de la jornada semanal; sin jornada, en horas); 20 puntos o más de diferencia en el total o en un proyecto (`DESVIO_TAREO`) → «no cuadra» en coral; «· sin cerrar» si la semana no está cerrada; sin asignación ni horas, no sale. En el panel de la persona, el mismo cruce proyecto por proyecto, el desviado en coral. Datos de demo con alguien que «no cuadra» y alguien que sí.
- **Decisión:** lo dicho (aplicado por Sebastián; la constructora lo registra, revisa claro y oscuro y agrega el caso de demo: Pedro repartió 50/50 pero tareó todo en la historia clínica).
- **Alcance:** ficha (t4-personal-tareo) y navegación (`Proceso::cajas()` de Gerencia de proyectos)
- **Estado:** vigente
- **Commit:** el de «Pedido: undécima tanda de observaciones» (código) y el de «Observación 11: registro y Personas» (demo y registro)

### MV-115 · 2026-12-02 · Tareo dentro de la barra de Gerencia de proyectos

- **Ficha:** `fichas/t4-personal-tareo.md`
- **Dijo Sebastián:** (observaciones-11, punto 3) al pasar a la pestaña Tareo la barra del proceso desaparecía; «que la barra se mantenga y marque “Personal en proyectos”». Regla general: «toda pantalla que sea pestaña o subpantalla de una caja conserva la barra de su proceso».
- **Decisión:** `'/tareo' => 'asignacion'` en `Proceso::rutasDentroDe()`, como Leads y Licitaciones dentro de Oportunidades; la regla general vale para todo el sistema.
- **Alcance:** cruza módulos (navegación del núcleo)
- **Estado:** vigente
- **Commit:** el de «Pedido: undécima tanda de observaciones» (código) y el de «Observación 11: registro y Personas» (registro)

### MV-116 · 2026-12-02 · Personas: demanda real, personal clave, selección por vacante y contratar con la habilitación completa

- **Ficha:** `fichas/t7-personas.md` (y `t4-personal-tareo.md` por la habilitación al tarear)
- **Dijo Sebastián:** (observaciones-11, punto 4, en este orden) 4.1 la demanda por categoría y por mes (los tres próximos) sumando los proyectos en preparación o en ejecución (horas de mano de obra de su presupuesto repartidas entre su inicio y su fin; insumo → su categoría), las asignaciones (quién se libera y cuándo) y las oportunidades abiertas por la probabilidad de su etapa, aparte y en tono suave («probable»); contra la gente activa (horas según su jornada) da la brecha en personas («En febrero faltan 2 técnicos»), de dónde sale al pasar el mouse y «Abrir vacante» con categoría, proyecto y fecha puestos. 4.2 cada ficha laboral junta certificaciones con vencimiento, experiencia (proyectos del tareo y de las asignaciones con cliente, fechas, horas y rol) y CV; «Hoja de personal clave» en PDF; en la postulación, el requisito «Certificados y experiencia del personal clave» deja elegir a las personas y adjunta sus hojas, con aviso coral si un certificado vence antes de la presentación. 4.3 la selección en tarjetas de dos columnas por vacante (categoría, proyecto o empresa, cantidad y cuántas faltan, desde cuándo, días abierta, embudo postulantes → entrevistados → contratados), por urgencia, con chips (abiertas, cubiertas, por proyecto) y panel deslizante con los candidatos (nombre, DNI, CV, entrevista, quién entrevistó, nota) y sus acciones (entrevistar, contratar, descartar con motivo de una lista); cubierta → se cierra sola. 4.4 al contratar, la ficha nace pidiendo SCTR, examen médico ocupacional, inducción y las certificaciones que marque su categoría; con algo faltante, «Habilitación incompleta» y no se tarea (salvo la autorización con motivo); aviso en Mien a RRHH. 4.5 la tabla de demanda con el estilo de la app: cifras arriba (activos, libres, faltan este mes, vacantes abiertas) y la demanda debajo con la brecha en coral, en claro y oscuro. La planilla real queda fuera hasta que el contador dé tasas y topes.
- **Decisión:** lo dicho. Reemplaza la demanda de 90 días de la v2 de t7-personas (ocupados la próxima semana contra vacantes abiertas).
- **Alcance:** cruza módulos (Personal, Presupuestos y Proyectos por las horas, Oportunidades por lo probable, Licitaciones por el personal clave, Mien)
- **Estado:** vigente; sus puntos 4.3 y 4.5 (pantalla de Demanda y selección) reemplazados por MV-117
- **Commit:** el de «Observación 11: registro y Personas»

### MV-117 · 2026-12-02 · Demanda y selección en una sola pantalla de tarjetas por necesidad

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-11, punto 4.3 y 4.5 corregidos; maqueta `lienzos/personas/demanda-seleccion.html`) «Demanda y selección pasa a ser UNA sola pantalla de tarjetas, como Gerencia de proyectos». «Cada tarjeta es una necesidad de gente que sale del cálculo de demanda del 4.1, y la vacante vive dentro de su tarjeta.» Cuatro cifras (faltan este mes, faltan en 90 días, vacantes abiertas, libres hoy), chips con su cantidad (Sin cubrir, Buscando, Probables, Cubiertas) y buscador, tarjetas en dos columnas por urgencia que se reacomodan al filtrar, borde del color de su estado; cada tarjeta con ícono de la categoría, «2 técnicos», proyecto u oportunidad, insignia, barra de cobertura («1 de 3 cubierto») y la fecha de inicio con los días que faltan (coral a menos de 30 sin cubrir). Estados: Sin vacante (coral; por qué falta y «Abrir vacante» ya lleno), Buscando (ámbar; días abierta y embudo en chips), Probable (gris; oportunidad con su probabilidad y el mes, sin botón hasta que se gane), Cubierta (verde; quién la cubrió y «falta SCTR» en ámbar si le falta habilitación). «Clic: panel con los candidatos y sus acciones; doble clic: ficha de la vacante.» «La tabla de demanda y la de candidatos de hoy se van.» «No rehagas el cálculo del 4.1 ni el 4.2.» Demo: una tarjeta de cada estado.
- **Decisión:** lo dicho. Reemplaza en MV-116 la tabla de demanda con cifras (4.5) y las tarjetas por vacante (4.3); el cálculo de la demanda (4.1), el personal clave (4.2) y la habilitación (4.4) siguen como en MV-116.
- **Alcance:** ficha (t7-personas)
- **Estado:** vigente
- **Commit:** el de «Observación 11.4.3: Demanda y selección en tarjetas (MV-117)»

### MV-118 · 2026-12-03 · El buscador del Catálogo funciona y ninguna búsqueda da error 500

- **Ficha:** `fichas/t1-catalogo.md`
- **Dijo Sebastián:** (observaciones-13, punto 6) escribir en el buscador del Catálogo («h») rompía la pantalla con «column reference "codigo" is ambiguous». «Que el buscador funcione: buscar y ordenar por productos.codigo y productos.descripcion. Regla general: en toda tabla cuya consulta une otra tabla, las columnas que se buscan u ordenan llevan el nombre de su tabla; revisar las demás pantallas con join y buscador por si tienen el mismo error, y que una búsqueda nunca dé un 500 (si algo falla, la tabla queda vacía con un aviso).»
- **Decisión:** lo dicho. Se revisaron todas las tablas con buscador: el mismo error estaba en Herramientas (Compras) y se corrigió igual.
- **Alcance:** cruza módulos (regla para toda tabla con buscador)
- **Estado:** vigente
- **Commit:** el de «Observación 13.6: buscador del Catálogo sin error (MV-118)»

### MV-119 · 2026-12-03 · Los sueldos solo con el permiso de planilla

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-13, punto 4.1, «lo urgente») «Hoy la columna “Remuneración” (y el régimen en la descripción) de Fichas laborales la ve cualquiera con “Ver personal”. Remuneración, régimen y todo dato de pago, solo con el permiso de planilla (PersonasService::PERMISO_PLANILLA), en esta pantalla y en cualquier otra que los muestre (panel de Asignación, tarjetas, exportaciones).» Demo: «un jefe de proyecto sin permiso de planilla que entra a Fichas laborales y no ve sueldos».
- **Decisión:** lo dicho; la liquidación de salida cuenta como dato de pago. El resto del punto 4 (la Planilla como pestaña de Fichas laborales) va en su propia entrada.
- **Alcance:** cruza módulos (permisos del núcleo, ADR 0016)
- **Estado:** vigente
- **Commit:** el de «Observación 13.4.1: sueldos solo con permiso de planilla (MV-119)»

### MV-120 · 2026-12-03 · El SEACE se lee en segundo plano, nunca al entrar

- **Ficha:** `fichas/t1-licitaciones.md`
- **Dijo Sebastián:** (observaciones-13, punto 1) al entrar a Convocatorias la pantalla leía del OECE dentro de la petición y «no se puede ir a otro módulo ni a otra ventana». «Que la lectura nunca frene la navegación y que siempre haya algo reciente … la lectura sigue siendo ir a preguntar; pero todo lo demás va por eventos.» 1) «Una lectura a las 7:50 …, luego cada 30 minutos hasta las 19:00, y una sola de madrugada. Sin solaparse. Zona horaria de Lima.» 2) «Al iniciar sesión, en segundo plano»: si tiene permiso de Convocatorias y la última lectura tiene más de 30 minutos, «trabajo en cola»; si ya hay una corriendo, no otra. 3) «Al terminar, avisa»: «Llegaron 3 convocatorias nuevas» en la campana a quienes tienen el permiso, y la bandeja abierta se actualiza sola. «La pantalla nunca lee al entrar: abre al instante con lo que hay, “Última lectura 07:52” y … “Actualizando…”. El botón “Leer ahora” también encola.» En local, el comando con que se levanta la app prende el programador y la cola, y el servidor atiende varias peticiones a la vez (PHP_CLI_SERVER_WORKERS); anotarlo en el README.
- **Decisión:** lo dicho. Reemplaza en MV-077 la lectura de cada hora y la lectura al entrar.
- **Alcance:** cruza módulos (horario de tareas, cola y avisos de la plataforma)
- **Estado:** vigente
- **Commit:** el de «Observación 13.1: el SEACE se lee en segundo plano (MV-120)»

### MV-121 · 2026-12-03 · Demanda y selección: «Pedir personal» y «Agregar candidato» donde corresponden

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-13, punto 3) «Nueva vacante» y «Agregar candidato» lado a lado parecían independientes, y en las tarjetas rojas decía «Abrir vacante»; «son los dos pasos de una contratación». «“Pedir personal” en lugar de “Nueva vacante” y de “Abrir vacante” …: en cada tarjeta roja (sin vacante), con la categoría, el proyecto, la cantidad y la fecha ya puestas; y arriba, vacío, para lo que el sistema no detecta (reemplazo por renuncia, un puesto de oficina). “Agregar candidato” sale de arriba y va dentro de cada tarjeta ámbar (buscando) y en su panel: ya sabe a qué vacante va, sin elegirla de una lista. En el formulario de “Pedir personal”, el título dice lo que se está pidiendo (“Pedir 2 técnicos para PRY-2026-0005”) y la vacante pasa a llamarse “pedido de personal” en las pantallas (la palabra “vacante” puede quedar en el código).»
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 13.3: Pedir personal y Agregar candidato en las tarjetas (MV-121)»

### MV-122 · 2026-12-03 · Personas y empresas: sin las dos cajas, con un menú a la izquierda

- **Ficha:** `fichas/r1-personas-empresas.md`
- **Dijo Sebastián:** (observaciones-13, punto 5) «Sin las dos cajas: se entra directo a la lista, en Clientes y entidades por defecto (y si la persona ya eligió una antes, la última que usó). Las dos opciones, una debajo de la otra, a la izquierda de la tabla, como un menú lateral angosto: ícono, nombre y su cantidad; la elegida resaltada (fondo suave y texto del color del proceso). La tabla ocupa el resto del ancho a la derecha. Las pestañas por tipo, los avisos de calidad, el buscador y los filtros de hoy siguen igual … Una empresa que es cliente y proveedor sigue apareciendo en las dos. En pantallas angostas, el menú pasa arriba de la tabla, una opción al lado de la otra.»
- **Decisión:** lo dicho. Reemplaza en MV-022 las dos cajas internas al entrar.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 13.5: Personas y empresas con menú a la izquierda (MV-122)»

### MV-123 · 2026-12-03 · El asistente se puede lanzar y rebota como bola de billar

- **Ficha:** `fichas/op-asistente.md`
- **Dijo Sebastián:** (observaciones-13, punto 2) «Que si la sueltas con impulso, salga disparada con la velocidad y la dirección del gesto, rebote en los bordes de la ventana como bola de billar y vaya frenando por roce hasta quedarse quieta.» La velocidad de «los últimos ~80 ms del arrastre»; baja, se queda; con tope. «Rebota con ~75 % de la velocidad», el roce la detiene «en uno o dos segundos con un tiro normal», en los cuatro bordes, «no se sale nunca», con requestAnimationFrame. «En el aire va con cara de sorpresa; en cada choque se aplasta un poco contra el borde y se recupera; si rebotó fuerte varias veces, al detenerse queda mareada un par de segundos (ojitos en espiral)». «Un clic sin arrastrar sigue abriendo el chat; con el chat abierto no se lanza; con movimiento reducido o animaciones apagadas, no hay vuelo. No debe terminar tapando el muelle de la derecha.»
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 13.2: el asistente se lanza y rebota (MV-123)»

### MV-124 · 2026-12-03 · La Planilla vive dentro de Fichas laborales

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-13, punto 4.2 a 4.5; reemplaza el punto 1 de la tanda 12, que no se construyó: «no quiere saltar de una pantalla a otra») «Dos cajas; la Planilla pasa a ser una pestaña de Fichas laborales.» 4.2 «Una caja, dos pestañas (como Asignación y Tareo …): Personas y Planilla. La pestaña Planilla solo aparece con el permiso de planilla. La caja “Planilla” sale del inicio y del mapa de procesos; su ruta lleva a la pestaña (y la barra del proceso Personas se mantiene, marcando Fichas laborales).» 4.3 «Clic en una persona: panel deslizante en la misma pantalla con foto, categoría, vínculo y estado de habilitación, y pestañas Datos (contrato, jornada, ingreso), Habilitación (SCTR, examen médico, inducción y certificaciones con vencimiento), Experiencia (proyectos …) y Pagos (solo con permiso de planilla …). Las acciones de hoy (foto, jornada, documento, salida) pasan al panel.» 4.4 «Pestaña Pagos del panel: sueldo y régimen vigentes con su historia de cambios; sus boletas mes a mes (periodo, neto, horas tareadas) que se abren como PDF sin salir de la pantalla; y vacaciones y CTS acumuladas, marcadas “ilustrativo” mientras la planilla sea de ejemplo.» 4.5 «Pestaña Planilla: lo que hoy es la pantalla de Planilla … Clic en una persona: se abre el mismo panel, ahí mismo, en su pestaña Pagos. Ningún enlace lleva a otra pantalla.» Supuesto suyo: «vacaciones y CTS proporcionales al tiempo hasta que el contador dé las reglas».
- **Decisión:** lo dicho. La historia de cambios del sueldo es una tabla propia y la planilla de cada mes usa el sueldo que regía ese mes.
- **Alcance:** cruza módulos (navegación del núcleo: `Proceso::cajas()` de Personas; permisos)
- **Estado:** vigente
- **Commit:** el de «Observación 13.4: la Planilla dentro de Fichas laborales (MV-124)»

### MV-125 · 2026-12-03 · Finanzas en cinco cajas con el estilo de la app, y el gráfico del flujo con zoom

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-13, punto 7) Finanzas «no se entiende»: seis cajas de tablas sueltas o vistas mínimas. «Que Finanzas cuente el camino del dinero que sale —llega la factura → se programa → se paga → se concilia con el banco → va al contador— con el mismo lenguaje visual de Gerencia de proyectos y Demanda y selección»; «de seis cajas a cinco»: 1. Por pagar (tablero de tres columnas que se arrastran, a Programado con fecha y cuenta, a Pagado con número de operación, orden guardado, panel de la factura), 2. Caja y bancos (tarjetas por cuenta, gráfico de barras del flujo con lo proyectado suave, la línea del saldo y el mes negativo en coral, movimientos con «Por conciliar» y «Conciliados»), 3. Fondos y rendiciones, 4. Servicios recurrentes, 5. Para el contador (una tarjeta por mes, estado, descargas y avisos). Sobre el lienzo (`lienzos/finanzas/finanzas.html`): «Así me gusta, constrúyelo; en el gráfico de barras que se puedan hacer zoom, acercar y alejar».
- **Decisión:** lo dicho, como el lienzo, con zoom en el gráfico (botones, rueda, pellizco y arrastrar). Reemplaza las seis cajas de Finanzas (MV-021 en lo que toca a Facturas de proveedor).
- **Alcance:** cruza módulos (navegación del núcleo: `Proceso::cajas()` de Finanzas; el flujo lo usan los tableros)
- **Estado:** en parte reemplazada por MV-154 (el gráfico de Caja y bancos es la curva de caja)
- **Commit:** el de «Observación 13.7: Finanzas en cinco cajas (MV-125)»

### MV-126 · 2026-12-03 · Mien responde «¿qué tengo que hacer hoy?», sobre un registro único de pendientes

- **Ficha:** `fichas/op-mien.md` (y `t8-tableros.md`)
- **Dijo Sebastián:** (observaciones-14, punto 1) en Mien «no se entiende nada»; «Mien como la mesa de trabajo de la mañana: bonito, cálido (el dorado de Mien como acento), pero profesional y que se entienda en segundos». Cabecera con saludo, por dónde empezar y anillo dorado de avance del día; la línea del día de 8:00 a 19:00 con la agenda y «ahora»; «Para hoy» agrupado por urgencia (URGENTE, ESTA SEMANA, PARA SABER), cada fila con su acción (dorada en las urgentes), que se hace ahí mismo o abre su panel, agrupando los muchos del mismo tipo «sin esconder ninguno»; «Cómo va lo tuyo» con cuatro cifras de su rol, tendencia o nota, píldora para elegir rol, y en cada cifra «De dónde sale» (fórmula en palabras con los números de hoy, el desglose fila por fila y su enlace; para Jefatura: en ejecución, avance valorizado ponderado al lado del plazo, partidas excedidas y penalidad en riesgo); «A vigilar» con máximo cinco alertas con barras. «Mien es el centro de control: ahí está todo lo pendiente, nada se queda fuera»: un registro de pendientes único en el núcleo que cada módulo llena; la regla para lo que venga en ARCHITECTURE.md y en cada ficha; un pendiente solo sale cuando se resuelve; los avisos de la campana que piden acción también aparecen; «Qué alimenta Mien» en Configuración; pie «Revisado hace un momento · N fuentes». Fuera las tres tarjetas y el tablero de rol con pestañas. Sobre el lienzo: «Así me gusta, constrúyelo».
- **Decisión:** lo dicho, como el lienzo `lienzos/mien/mien.html`. El inventario de tipos con lo que queda fuera y por qué: `docs/vibe/pedidos/inventario-pendientes-mien.md`. Reemplaza en MV-017 el tablero de rol debajo de las tarjetas.
- **Alcance:** cruza módulos (núcleo: registro de pendientes y regla de arquitectura; todos los módulos declaran sus tipos; Tableros)
- **Estado:** vigente
- **Commit:** el de «Observación 14.1: Mien, la mesa de trabajo de la mañana (MV-126)»

### MV-127 · 2026-12-03 · Mien: el color de una cifra dice si está bien o mal; «A vigilar» en frases

- **Ficha:** `fichas/op-mien.md`
- **Dijo Sebastián:** (observaciones-15, punto 10) «El color de una cifra dice si está bien o mal, nunca es adorno.
  Cifras en el color normal del texto; coral si es mala (margen negativo, partida excedida), ámbar si es de cuidado
  (penalidad en riesgo, por cobrar a más de 60 días); y la nota de abajo dice por qué en el mismo color (“perdiendo
  sobre lo vendido”). Una cifra mala lleva además el borde de su tarjeta en coral suave. El dorado nunca va en cifras
  ni en textos: queda solo para el anillo, la marca “ahora”, los botones urgentes y la píldora del rol.» «Sin “De dónde
  sale →” en cada tarjeta: toda la tarjeta se puede tocar … y una sola nota chica abajo del bloque.» «“A vigilar” en
  frases, sin barras que haya que descifrar»: partida excedida con «Gastó … · presupuesto …» y una etiqueta coral
  («+38 %» o «5.5 veces»), sin barra; subcontrato con etiqueta ámbar «pagas antes de cobrar» y dos barras con su
  rótulo adentro; las demás alertas, una frase que se entienda sola y, si hay barra, con su nombre adentro.
- **Decisión:** lo dicho. Afina MV-126 (cifras y «A vigilar»).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observaciones 15.10 y 15.8: Mien, cifras sin dorado, A vigilar en frases y la frase en azul (MV-127, MV-128)»

### MV-128 · 2026-12-03 · Mien: la frase de la cabecera con sangría y lo resaltado en azul

- **Ficha:** `fichas/op-mien.md`
- **Dijo Sebastián:** (observaciones-15, punto 8) «La frase con sangría: empieza un poco más a la derecha que el
  saludo (≈1.25 rem)». «Lo resaltado en azul (el azul principal de la app, primary-600; primary-400 en oscuro), en
  semibold: el número de pendientes y lo que hay que hacer primero. El resto de la frase sigue en gris suave. Lo mismo
  en el globo de Mien donde aplique.»
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observaciones 15.10 y 15.8: Mien, cifras sin dorado, A vigilar en frases y la frase en azul (MV-127, MV-128)»

### MV-129 · 2026-12-03 · El globo de Mien: solo los números

- **Ficha:** `fichas/op-mien.md`
- **Dijo Sebastián:** (observaciones-15, punto 4) el globo «es una segunda Mien en chiquito y se vuelve largo». «Una
  vista previa corta, que se lee en un segundo: arriba, el número de pendientes para hoy, grande, con su anillo dorado
  del avance del día (el mismo de Mien): “5 pendientes para hoy · 2 urgentes” (urgentes en coral; si no hay, “Nada
  pendiente para hoy” con la carita contenta). Debajo, las cuatro cifras importantes de su rol (… en 2 × 2 pequeñas,
  con sus colores), sin listas. Al pie, “Abrir Mien”. Clic en el número de pendientes o en una cifra abre Mien en ese
  bloque (o el panel “De dónde sale” de esa cifra). Ctrl + clic, en otra pestaña.» Se mantienen la puntita, clic
  afuera y Esc, y que los números salgan del mismo registro y las mismas cifras de Mien.
- **Decisión:** lo dicho. Reemplaza en MV-052 la lista agrupada del globo.
- **Alcance:** núcleo
- **Estado:** vigente
- **Commit:** el de «Observación 15.4: el globo de Mien, solo los números (MV-129)»

### MV-130 · 2026-12-03 · Esc cierra lo último que se abrió, en toda la app

- **Ficha:** `fichas/op-plataforma.md`
- **Dijo Sebastián:** (observaciones-15, punto 1) «En toda la app, Esc cierra lo último que se abrió, sea lo que sea:
  globos y nubes de ayuda o de detalle, menús desplegables, el panel deslizante de una tarjeta, las ventanas de
  acciones (si no hay nada escrito sin guardar; si lo hay, pregunta antes de descartar), el chat del asistente, el
  calendario y las herramientas del muelle, el buscador, la campana, los selectores y el menú del usuario.» «Una capa
  por vez: si hay una nube encima de un panel, el primer Esc cierra la nube y el segundo el panel.» «El foco vuelve al
  botón o la tarjeta que lo abrió.» «Una regla de la plataforma (un solo manejador en el núcleo que conoce la pila de
  lo abierto), no un arreglo pantalla por pantalla; lo que se construya después la cumple sola. Queda escrito en
  ARCHITECTURE.md.»
- **Decisión:** lo dicho. Reemplaza los manejadores de Esc que tenía cada panel.
- **Alcance:** plataforma (núcleo, todas las pantallas)
- **Estado:** vigente
- **Commit:** el de «Observación 15.1: Esc cierra lo último que se abrió (MV-130)»

### MV-131 · 2026-12-03 · Abrir en otra pestaña: desde Mien siempre, en lo demás con Ctrl + clic

- **Ficha:** `fichas/op-plataforma.md` (y `op-mien.md`)
- **Dijo Sebastián:** (observaciones-15, punto 3) «Desde Mien, todo lo que lleva a otra pantalla se abre en una
  pestaña nueva del navegador, por defecto: así Mien queda abierto como centro de control … Las acciones que se
  resuelven ahí mismo (Aprobar, Programar, el panel “De dónde sale”) no abren nada.» «En el resto de la app, Ctrl +
  clic (Cmd + clic en Mac) y el clic con la rueda del mouse abren en otra pestaña cualquier cosa que lleve a otra
  pantalla … El clic normal sigue igual.» «Todo lo que navega es un enlace de verdad (<a href>, con wire:navigate si
  se quiere) …; y en las tarjetas que se abren en panel con un clic y van a su ficha con doble clic, Ctrl + clic abre
  la ficha en otra pestaña.» «Regla de la plataforma, escrita en ARCHITECTURE.md.»
- **Decisión:** lo dicho.
- **Alcance:** plataforma (núcleo, todas las pantallas) y Mien
- **Estado:** vigente
- **Commit:** el de «Observación 15.3: abrir en otra pestaña (MV-131)»

### MV-132 · 2026-12-03 · Páginas por grupo en Mien; cambiar de página o de filtro actualiza solo esa parte

- **Ficha:** `fichas/op-plataforma.md` (y `op-mien.md`)
- **Dijo Sebastián:** (observaciones-15, punto 6) «Cada grupo de Mien con sus páginas: muestra 5 por grupo y, al pie
  de cada uno, “1–5 de 12” con flechas ‹ › (o puntitos si son pocas páginas). El título del grupo sigue mostrando el
  total.» «Solo cambia esa parte: al pasar de página en un grupo, solo ese grupo se actualiza, con una transición
  suave dentro de su caja …; la cabecera, el anillo, los otros grupos y las cifras no se mueven ni parpadean, y la
  página no salta de posición.» «Regla para todo el sistema: paginar, filtrar con chips, buscar, cambiar de pestaña
  interna, ordenar o abrir un panel actualiza solo la parte que cambia …, nunca la página entera: sin la animación de
  carga general, sin perder la posición del scroll ni lo escrito en otros campos. Mientras carga, un indicador chico en
  esa parte … La animación de carga general queda solo para cambiar de pantalla. Escrito en ARCHITECTURE.md.»
- **Decisión:** lo dicho.
- **Alcance:** Mien y plataforma (todas las pantallas)
- **Estado:** vigente
- **Commit:** el de «Observación 15.6: páginas por grupo en Mien y actualizar solo esa parte (MV-132)»

### MV-133 · 2026-12-03 · «Mi agenda» tiene buscador y chips; el calendario del muelle también busca

- **Ficha:** `fichas/t1-agenda.md`
- **Dijo Sebastián:** (observaciones-15, punto 2) «Buscador visible arriba de la tabla, que busca mientras se escribe
  (sin que importen tildes ni mayúsculas) en el asunto, lo que pasó (resultado), la oportunidad y la empresa o entidad
  relacionada. Lo encontrado se resalta.» «El filtro sale del ícono y pasa a chips al lado del buscador, con su
  cantidad: Pendientes · 15, Vencidas · 12, Hoy, Lo hecho, Todo; y chips por tipo (Llamada, Correo, Visita,
  Reunión…). Pendientes por defecto.» «La búsqueda y los chips se recuerdan al volver. Sin resultados: “No hay
  actividades con ‘…’” y el botón “Registrar actividad” con ese asunto ya puesto. Esc borra la búsqueda.» «Lo mismo
  vale para el calendario de la agenda del muelle: un buscador arriba que, mientras hay texto, muestra la lista de
  resultados; clic en uno lleva a su día.»
- **Decisión:** lo dicho. Reemplaza el filtro «Ver» de Mi agenda.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 15.2: Mi agenda con buscador y chips (MV-133)»

### MV-134 · 2026-12-03 · El buscador de arriba busca de verdad

- **Ficha:** `fichas/op-plataforma.md`
- **Dijo Sebastián:** (observaciones-15, punto 7) «Que sea la forma más rápida de llegar a cualquier cosa»: que
  encuentre, según los permisos, proyectos, contratos, oportunidades y cotizaciones, convocatorias del SEACE, personas y
  empresas (razón social, RUC, DNI), productos, requerimientos y órdenes, facturas de proveedor y emitidas,
  colaboradores, actividades, subcontratos, fondos, tickets, «y también pantallas (“planilla”, “tareo”, “flujo de
  caja”) y acciones (“registrar factura”, “pedir personal”)». «Al hacer clic o con Ctrl + K (o “/”) se abre una
  ventana centrada con el campo grande; busca mientras se escribe (sin que importen tildes ni mayúsculas, tolerando
  errores chicos de tipeo), resultados agrupados por tipo con su ícono, el texto encontrado resaltado y un dato de
  contexto … Máximo 5 por grupo con “Ver todos”. Vacío: las búsquedas y los registros recientes.» «Flechas para
  moverse, Enter abre, Ctrl + Enter en otra pestaña, Esc cierra.» «Resultados en menos de medio segundo … cada módulo
  declara qué se busca de lo suyo … Regla: todo módulo nuevo registra lo suyo en el buscador; escrito en
  ARCHITECTURE.md.» Datos de demo: «gore», «20481», «cámaras», «planilla» y «registrar» con resultados de varios tipos.
- **Decisión:** lo dicho. Reemplaza la búsqueda global de Filament.
- **Alcance:** plataforma (núcleo) y todos los módulos
- **Estado:** vigente
- **Commit:** el de «Observación 15.7: el buscador de arriba busca de verdad (MV-134)»

### MV-135 · 2026-12-03 · Anclar Mien: la lista del día al costado mientras se navega

- **Ficha:** `fichas/op-mien.md` (y `op-plataforma.md`)
- **Dijo Sebastián:** (observaciones-15, punto 5) «Poder anclar los pendientes de Mien a un costado de la pantalla,
  como pantalla compartida, y seguir navegando por los demás módulos con la lista siempre a la vista». «Botón
  “Anclar” (ícono de chincheta) en Mien y en el globo de Mien. Se abre una columna angosta a la derecha (≈320 px; se
  puede ensanchar arrastrando el borde) y el resto de la app se acomoda a su izquierda: no tapa nada. Queda anclada al
  cambiar de módulo y al recargar … Se puede plegar a una tira delgada con el número de pendientes y el anillo.»
  «Arriba, el anillo dorado del día y “3 de 7 hechos”; debajo, los pendientes de hoy … cada uno con una casilla, su
  ícono de módulo y su frase corta.» Se marca solo (al resolverse en su módulo: se tacha, el anillo avanza y baja a
  «Hechos hoy») o a mano («marcado por ti»); «Decidido por Sebastián: si el sistema todavía lo ve pendiente, al día
  siguiente vuelve a aparecer con la nota “Lo marcaste, pero sigue pendiente en Finanzas”; desmarcar lo devuelve en
  el momento». «Clic en un pendiente: abre su pantalla en el lado grande … y lo resalta (“estás aquí”). Su acción
  rápida … también se puede hacer desde la columna.» Lo nuevo entra con un destello. «En pantallas angostas (menos de
  ≈1200 px), anclada se vuelve un panel que se abre y cierra desde la estrella … Esc no la desancla.»
- **Decisión:** lo dicho.
- **Alcance:** ficha de Mien y plataforma (la columna vive en el diseño general de la app)
- **Estado:** vigente
- **Commit:** el de «Observación 15.5: anclar Mien al costado (MV-135)»

### MV-136 · 2026-12-03 · Mien: «Tu día» con el cielo de la hora y el clima

- **Ficha:** `fichas/op-mien.md` (y `op-plataforma.md`)
- **Dijo Sebastián:** (observaciones-15, punto 9) «La tarjeta de la línea del día de Mien … sigue siendo una línea de
  tiempo recta, pero con ambiente: su fondo es solo el cielo (sin paisaje …), que cambia según la hora real, el clima
  real y la ciudad de la persona (la de su sede; Chiclayo por defecto).» La hora pinta el cielo y mueve el astro según
  la salida y la puesta reales (amanecer y atardecer media hora alrededor; «en la mañana el cielo no es rojizo»),
  colores planos en dos franjas con transición suave, el sol con un halo que late en un arco; el clima lo cambia
  (soleado, nublado, llovizna); la pastilla «Tu día · Chiclayo · 12:32 · 28° · soleado»; encima la línea de tiempo con
  las citas en el dorado de Mien («hecha, círculo dorado lleno; pendiente, solo el borde; la próxima … más grande y
  con un pulso suave»), al marcarla hecha se llena con una animación; debajo las casillas. «Un servicio gratuito de
  pronóstico sin clave (por ejemplo, Open-Meteo), consultado desde el servidor cada 30 minutos por ciudad de sede y
  guardado en caché. Si no responde, la tarjeta usa solo la hora, sin mensaje de error. La ciudad, en la sede de la
  persona (configurable).» Sobre el lienzo `lienzos/mien/tu-dia.html`: «Así me gusta, constrúyelo».
- **Decisión:** lo dicho, como el lienzo. Reemplaza la línea del día de MV-126.
- **Alcance:** ficha de Mien y plataforma (servicio de clima por sede)
- **Estado:** vigente
- **Commit:** el de «Observación 15.9: «Tu día» con el cielo de la hora y el clima (MV-136)»

### MV-137 · 2026-12-03 · Mien anclada es pantalla compartida, también al cambiar de módulo

- **Ficha:** `fichas/op-mien.md` (y `op-plataforma.md`)
- **Dijo Sebastián:** (observaciones-16, punto 1) «Al cambiar de módulo, la columna queda encima del contenido (se
  superpone).» «Que la columna anclada actúe siempre como pantalla compartida, nunca encima: la reserva del espacio se
  vuelve a aplicar después de cada navegación … o mejor, que dependa de algo que la navegación no borra. Todo lo que
  hoy se pega al borde derecho de la ventana respeta el ancho de la columna: la barra de arriba …, los paneles
  deslizantes de las tarjetas, las ventanas de acciones, los avisos, el muelle, el chat del asistente y cualquier
  position: fixed; right: 0. Los paneles deslizantes salen desde el borde izquierdo de la columna … Al anclar,
  desanclar, plegar o ensanchar, el contenido se acomoda con una transición suave, sin saltos.»
- **Decisión:** lo dicho. Causa confirmada: `wire:navigate` copia los atributos del `<html>` de la página nueva y
  borraba la clase `tq-mien-anclado` y el ancho; el script del `<head>` no vuelve a correr. El estado pasa a
  `window.tqColumnaMien` y se vuelve a poner en el `<html>` apenas algo lo borra. Afina MV-135.
- **Alcance:** plataforma (núcleo, diseño general) y ficha de Mien
- **Estado:** vigente
- **Commit:** el de «Observación 16.1: Mien anclada es pantalla compartida en todas las pantallas (MV-137)»

### MV-138 · 2026-12-03 · Techquk, el lugar de Gerencia: su portada «Así va Techquk»

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-16, punto 2 y 2.1; diseño validado con una maqueta) «Que Techquk sea el lugar de
  Gerencia para ver la empresa entera y decidir (Mien es “lo mío de hoy”; Techquk es “la empresa”), con el lenguaje
  visual de la app: cifras arriba, chips con su cantidad, tarjetas, panel deslizante al clic, colores que dicen bien o
  mal (coral malo, ámbar de cuidado, verde bueno, el resto en el color normal del texto; el dorado nunca en cifras),
  toda cifra con su “De dónde sale” al tocarla. Claro y oscuro. Cinco cajas: ¿Cuánto se ganó?, Metas del año (nueva),
  Presupuesto de la empresa, Lo aprendido, Reglas del negocio.» Portada «Así va Techquk · 2026»: cuatro cifras del año
  con barra fina y nota (Vendido contra la meta, Facturado, Cobrado con lo de más de 60 días en ámbar, Margen real
  contra la meta), «La caja de los próximos 6 meses» con el mes bajo el colchón («el colchón es una regla del
  negocio») y «Lo que viene».
- **Decisión:** lo dicho. La entrada del proceso Techquk deja de llevar a su caja del medio: lleva a su portada.
- **Alcance:** cruza módulos (navegación del núcleo: `Proceso::cajas()` y `portada()`; Tableros, Finanzas)
- **Estado:** vigente; la portada aparte, reemplazada por MV-139 (es la primera caja)
- **Commit:** el de «Observación 16.2.1: la portada «Así va Techquk» (MV-138)»

### MV-139 · 2026-12-03 · «Así va Techquk» es una caja más, la primera

- **Ficha:** `fichas/op-techquk.md` (y `t5-finanzas.md`)
- **Dijo Sebastián:** (observaciones-16, punto 3) «Al entrar a cualquier caja … la barra del proceso solo muestra esas
  cinco y no hay cómo volver al resumen sin salir del proceso.» «“Así va Techquk” como caja propia, la primera de la
  barra del proceso (ícono de pulso o de tablero), con su ruta; se marca cuando se está en ella y siempre se puede
  volver con un clic desde cualquier caja del proceso. Al entrar al proceso Techquk se abre esa caja por defecto. La
  portada deja de tener un contenido distinto al de las cajas. Regla: todo proceso cuya portada tenga contenido propio
  lo pasa a una caja, para que nunca se pierda al navegar (revisar los demás procesos).»
- **Decisión:** lo dicho. Revisados los demás procesos: ninguno tenía portada con contenido propio (todos abren una
  caja). La regla queda en ARCHITECTURE.md.
- **Alcance:** navegación (núcleo: `Proceso::cajas()` y `cajaInicial()` de Techquk) y ficha de Resultados
- **Estado:** en parte reemplazada por MV-151 (el lugar de la caja: al medio, no la primera)
- **Commit:** el de «Observación 16.3: «Así va Techquk» es la primera caja del proceso (MV-139)»

### MV-140 · 2026-12-04 · «¿Cuánto se ganó?»: por qué se gana o se pierde

- **Ficha:** `fichas/t5-finanzas.md` (y `op-techquk.md`)
- **Dijo Sebastián:** (observaciones-16, punto 2.2, con el margen en dos tiempos del punto 5) «Arriba: Vendido del año,
  Costo real, Margen real, Proyectos en pérdida (coral).» «Chips de vista: Por proyecto (por defecto), Por tipo de
  negocio, Por entidad, Por año. Chips de filtro: Pierde dinero …, Bajo la meta, Sobre la meta, En ejecución,
  Cerrados.» Tarjetas en dos columnas con el margen en su color, la barra de costo sobre lo vendido y «Se fue en: …»;
  por grupo, una barra con su margen ponderado; clic en una tarjeta: el panel «Del margen presupuestado al real» con
  «Dónde se fue el margen» y los botones «Abrir el proyecto» y «Anotar lo aprendido». Y en el pedido de los puntos 4 a
  11: «en 2.2 la cifra de arriba es “Margen hoy → al cierre”, el chip “Pierde dinero” pasa a “Van a perder” (por el
  margen al terminar), y cada tarjeta muestra “hoy → al terminar” con su flecha».
- **Decisión:** lo dicho. El tipo de negocio es la línea de solución de la oportunidad (ya era un catálogo, con
  «Otro» para lo que no tiene). Reemplaza la tabla de «¿Cuánto se ganó?».
- **Alcance:** ficha (Finanzas; lee Presupuestos, Contratos, Oportunidades y las metas de Tableros)
- **Estado:** vigente
- **Commit:** el de «Observación 16.2.2: ¿Cuánto se ganó? con tarjetas, vistas y su panel (MV-140)»

### MV-142 · 2026-12-04 · Metas del año, caja nueva de Techquk

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-16, punto 2.3) «Metas del año (caja nueva): Gerencia fija por año la meta de
  ventas (S/), de margen (%), de cobranza (días o % a tiempo) y, si quiere, por tipo de negocio y por sede. Tarjetas
  con el avance de cada meta contra lo esperado a la fecha. Las metas alimentan las barras de la portada y los chips
  “Bajo/Sobre la meta”. Solo Gerencia las edita; queda el historial de cambios.»
- **Decisión:** lo dicho. La cobranza se mide en días promedio de cobro. La meta de días de Cobranzas pasa a salir de
  aquí (el parámetro queda de respaldo).
- **Alcance:** cruza módulos (navegación: caja `metas` en Techquk; Finanzas lee la meta de cobro)
- **Estado:** vigente
- **Commit:** el de «Observación 16.2.3: Metas del año (MV-142)»

### MV-143 · 2026-12-04 · Presupuesto de la empresa en tarjetas por rubro y sede

- **Ficha:** `fichas/t2-presupuesto-empresa.md`
- **Dijo Sebastián:** (observaciones-16, punto 2.4) «Arriba: Presupuesto del año, Gastado a la fecha (con “89 % · lo
  esperado 92 %”), el mes actual (gastado de su presupuesto), Rubros pasados (coral). Botones “Registrar gasto
  directo” y “Traspasar” arriba a la derecha; “Aprobar” donde corresponda. Chips por sede (Todas, Chiclayo, Lima…) y
  “Pasados”. Una tarjeta por rubro y sede en tres columnas: nombre, sede, una etiqueta con el % usado (coral si pasó el
  100 %, ámbar desde el 95 %, gris si no), una barra y “S/ gastado de S/ presupuestado”. Clic: panel con los meses del
  rubro (barras mensuales de presupuesto contra gasto), sus gastos directos y sus traspasos. “Ver como grilla de 12
  meses” deja la vista de hoy como alternativa.»
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 16.2.4: Presupuesto de la empresa en tarjetas (MV-143)»

### MV-144 · 2026-12-04 · Lo aprendido: lecciones que aparecen cuando hacen falta

- **Ficha:** `fichas/t9-cierre.md` (y `op-techquk.md`)
- **Dijo Sebastián:** (observaciones-16, punto 2.5) «Cada lección deja de ser texto suelto: tiene título corto, la causa
  elegida de un catálogo (Metrado, Plazo, Compras, Subcontrato, Cliente, Cobranza, Otro con texto), qué hacer la
  próxima vez, el proyecto y su tipo de negocio y entidad. Se crea al cerrar un proyecto o desde el panel de 2.2.»
  «Pantalla: buscador grande, chips por causa con su cantidad, tarjetas en dos columnas (causa, “usada N veces”,
  título en negrita, qué hacer, proyectos de origen).» «Lo importante: aparece cuando hace falta. Al presupuestar o
  cotizar algo parecido …, un aviso con borde dorado y foco: “Lo aprendido en 2 obras parecidas” con la lección más útil
  en una frase y los botones “Ver” y “No aplica”. La IA sugiere cuáles se parecen; la persona decide. Cada vez que
  alguien la abre, sube su “usada N veces”; “No aplica” se guarda para mejorar la sugerencia.»
- **Decisión:** lo dicho.
- **Alcance:** cruza módulos (Cierre; el aviso en Cotizaciones y Presupuestos; IA)
- **Estado:** vigente
- **Commit:** el de «Observación 16.2.5: Lo aprendido como lecciones (MV-144)»

### MV-145 · 2026-12-04 · Reglas del negocio en frases

- **Ficha:** `fichas/r1-inicio-procesos.md` (y `op-techquk.md`)
- **Dijo Sebastián:** (observaciones-16, punto 2.6) «Cada regla escrita como una frase en lenguaje humano, con sus
  valores resaltados en azul: “Una cotización con margen menor a 12 % necesita la aprobación de Gerencia.” “Una orden
  de compra mayor a S/ 20,000 la aprueba el jefe de proyecto; mayor a S/ 80,000, también Gerencia.” “Avisar a Tesorería
  cuando el saldo proyectado de un mes baje de S/ 50,000.”» «Chips por tema (Aprobaciones, Márgenes, Caja, Alertas,
  Personal…). Debajo de cada regla: quién la cambió, cuándo, el valor anterior y a cuántas cosas abiertas afecta hoy.
  Botón “Cambiar”: muestra antes de guardar qué va a cambiar (“2 cotizaciones abiertas pasarían a necesitar
  aprobación”). Historial completo.»
- **Decisión:** lo dicho. Las reglas viven en parámetros; la de las órdenes de compra pasa a controlar de verdad quién
  aprueba según el monto.
- **Alcance:** cruza módulos (núcleo: registro de reglas; Cotizaciones, Compras, Finanzas, Presupuestos)
- **Estado:** vigente
- **Commit:** el de «Observación 16.2.6: Reglas del negocio en frases (MV-145)»

### MV-141 · 2026-12-04 · Tres cálculos que engañaban: vendido del año, cobrado sin IGV y el margen en dos tiempos

- **Ficha:** `fichas/op-techquk.md` (y `t5-finanzas.md`, `op-mien.md`)
- **Dijo Sebastián:** (observaciones-16, punto 5) «Vendido del año = contratos firmados en el año (fecha de firma o de
  buena pro), sin IGV.» «Facturado y cobrado en la misma base, sin IGV; el IGV se puede ver en la nube de cada uno.»
  «Margen en dos tiempos, juntos en una sola cifra (decisión de Sebastián): proyectos en marcha “Hoy 6.2 % → al
  terminar 11.5 %”. Hoy = (valorizado a la fecha − costo real − penalidades) ÷ valorizado a la fecha. … Al terminar
  (proyectado) = (venta vigente − costo real a la fecha − costo por gastar − penalidades proyectadas) ÷ venta vigente;
  el costo por gastar sale de lo presupuestado que falta por ejecutar en cada partida (o lo comprometido si ya lo
  supera). Etiqueta “proyectado”. Color por el valor al terminar … y una flecha que dice si va mejorando o empeorando.
  Proyectos terminados: un solo número, el margen real final.» «En el año: “Hoy 9.8 % → al cierre del año 12.4 %”.»
  «Lo mismo en “¿Cuánto se ganó?” … y en las cifras de Mien con margen.»
- **Decisión:** lo dicho. El vendido y el margen del año salen de un solo cálculo (`ResultadosGerencia`) que usan la
  portada, «¿Cuánto se ganó?», Metas del año y Mien.
- **Alcance:** cruza módulos (Finanzas, Tableros, Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 16.5: vendido, cobrado y margen en dos tiempos (MV-141)»

### MV-146 · 2026-12-04 · Cada número importante dice de dónde sale, con números

- **Ficha:** `fichas/op-plataforma.md`
- **Dijo Sebastián:** (observaciones-16, punto 4; «regla permanente de Sebastián») «En todo el sistema, cada número
  importante … se puede tocar y abre una nube “De dónde sale” que lo explica con números y datos, no con texto: 1. La
  cuenta con los valores de hoy, en una línea, como ecuación … 2. Cada término en su fila: el nombre, el monto y de dónde
  viene (módulo y cuántos registros …), con enlace a esos registros ya filtrados. 3. El desglose que forma el número …,
  los más grandes primero, con “+ N más”. 4. El alcance en una línea chica: qué entra y qué no …, contra qué se compara …
  y a qué hora se calculó.» «Los números de la nube son siempre los valores reales del sistema en ese momento y cuadran
  siempre con la cifra (salen del mismo cálculo, no de otro); si un término es estimado o proyectado, lo dice con una
  etiqueta “proyectado”.» «Una pieza de la plataforma … y la nube es un solo componente para toda la app. Lo que ya
  tiene “De dónde sale” en texto (Mien, Así va Techquk) pasa a este formato. Regla escrita en ARCHITECTURE.md.»
- **Decisión:** lo dicho. La nube se abre como panel al costado.
- **Alcance:** plataforma (núcleo, componente único) y las pantallas con cifras
- **Estado:** en parte reemplazada por MV-153 (la cuenta: boleta hacia abajo, no ecuación en una línea)
- **Commit:** el de «Observación 16.4: la nube «De dónde sale» como pieza única (MV-146)»

### MV-147 · 2026-12-04 · Un enlace lleva justo a lo que nombra, no a una lista general

- **Ficha:** `fichas/op-plataforma.md` (y `op-techquk.md`; Contratos: abrir en garantías con la carta resaltada)
- **Dijo Sebastián:** (observaciones-16, punto 7) «Tocar “Cartas fianza por vencer” abre la nube “De dónde sale” con
  cada carta que vence en 30 días: contrato y entidad, tipo …, banco, monto, vence en N días (coral si faltan 7 o menos) y
  su acción (“Renovar” o “Ver”). Cada fila lleva al contrato abierto en su sección de garantías con esa carta resaltada.
  Si solo hay una, el clic va directo ahí.» «Lo mismo con las otras líneas de “Lo que viene” …» «Regla para todo el
  sistema: todo enlace que sale de una cifra, una alerta o un pendiente lleva a lo que nombra, ya filtrado o abierto en
  su sección, nunca a la lista general del módulo; y la URL guarda ese filtro. Escrito en ARCHITECTURE.md. Revisar los
  enlaces de Mien, del globo, de “A vigilar” y de las portadas.»
- **Decisión:** lo dicho. Las licitaciones en evaluación, como las cartas, abren su nube con cada una.
- **Alcance:** plataforma, portada Techquk y Contratos
- **Estado:** vigente
- **Commit:** el de «Observaciones 16.7 y 16.8: enlaces a lo que nombran, en otra pestaña (MV-147, MV-148)»

### MV-148 · 2026-12-04 · Lo que sale de una cifra, una nube, una alerta o un pendiente se abre en otra pestaña

- **Ficha:** `fichas/op-plataforma.md`
- **Dijo Sebastián:** (observaciones-16, punto 8; amplía 15.3) «Todo enlace que sale de una cifra, de una nube “De
  dónde sale”, de una alerta (“A vigilar”, avisos) o de un pendiente se abre siempre en una pestaña nueva, en Mien, en
  “Así va Techquk”, en las portadas de los procesos y en cualquier tablero; la pantalla de los números queda abierta.»
  «No cambia: la navegación normal … sigue en la misma pestaña …» «Esos enlaces llevan un ícono chico de “abre aparte”
  al pasar el mouse.» «Regla de la plataforma, escrita en ARCHITECTURE.md junto a la de 15.3.»
- **Decisión:** lo dicho. Amplía MV-131.
- **Alcance:** plataforma y las pantallas con cifras, nubes, alertas o pendientes
- **Estado:** vigente
- **Commit:** el de «Observaciones 16.7 y 16.8: enlaces a lo que nombran, en otra pestaña (MV-147, MV-148)»

### MV-149 · 2026-12-04 · Notas cortas debajo de cada cifra

- **Ficha:** `fichas/op-techquk.md` (y `op-mien.md`)
- **Dijo Sebastián:** (observaciones-16, punto 9) Las notas «mezclan varios datos y no se entienden». «Notas de una
  sola idea: Vendido: solo “85 % de la meta”. (La meta en soles y lo esperado a la fecha quedan en su nube.) Cobrado:
  solo “Falta cobrar S/ 830 k” (lo facturado que aún no se cobra, sin IGV). Lo que lleva más de 60 días queda en su nube.
  Facturado sigue con “77 % de lo vendido” y Margen con lo del punto 5.» «Regla para las cifras de las portadas y de
  Mien: la nota de abajo es una sola idea corta; el resto, en la nube.»
- **Decisión:** lo dicho; la regla queda en ARCHITECTURE.md junto a la de la nube.
- **Alcance:** ficha de la portada Techquk y Mien
- **Estado:** vigente
- **Commit:** las notas de la portada salieron con «Observación 16.5» (0dda630); las de Mien y la regla, con «Observación 16.9: notas cortas (MV-149)»

### MV-150 · 2026-12-04 · La caja de los próximos 6 meses como una cuenta

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-16, punto 6) «Un solo gráfico mezcla barras …, una línea … y una línea punteada …
  No se entiende.» «Arriba, en una línea: “hoy en el banco S/ 182 k · colchón S/ 50 k” y, si algún mes queda corto, una
  frase que lo dice directo en coral …» «Seis columnas, una por mes …, cada una como una cuenta: Entra + 240 k (verde
  oscuro), Sale − 190 k (coral oscuro), una rayita, Queda 232 k (más grande). “Queda” = lo del banco al empezar el mes +
  entra − sale. El mes bajo el colchón: tarjeta con fondo y borde coral suave y su “Queda” en coral; el que queda a
  menos del doble del colchón, su “Queda” en ámbar.» «Debajo, una línea delgada de apoyo … contra la línea punteada del
  colchón (rotulada “colchón 50 k”), el punto del mes corto en coral. Sin barras.» «Clic en un mes: la nube “De dónde
  sale” con las facturas que entran … y los pagos que salen …, cada lista con su total, y la cuenta del mes … Lo que aún
  no tiene factura se marca “proyectado”.»
- **Decisión:** lo dicho. El detalle de cada mes sale con las mismas reglas que el flujo de caja (`detalleDelMes`), así
  que cuadra con sus totales. Caja y bancos de Finanzas no cambia: su gráfico es otro (con zoom, MV-125).
- **Alcance:** ficha de la portada Techquk
- **Estado:** reemplazada por MV-154 (la caja como curva)
- **Commit:** el de «Observación 16.6: la caja de los próximos 6 meses como una cuenta (MV-150)»

### MV-151 · 2026-12-04 · «Así va Techquk» en medio de las cajas

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-16, punto 11) «que vaya en medio, como el centro del proceso. Orden: ¿Cuánto se
  ganó? · Metas del año · Así va Techquk · Presupuesto de la empresa · Lo aprendido · Reglas del negocio. Sigue
  abriéndose por defecto al entrar al proceso. Si la barra se parte en dos filas en pantallas angostas, «Así va
  Techquk» queda al centro de la primera.»
- **Decisión:** lo dicho. Con un número par de cajas por fila (4), «el centro» es la tercera. Si la persona arrastró la
  caja a otro lugar, manda su orden (MV-035) y no se centra. Reemplaza en MV-139 «la primera»; la regla de
  ARCHITECTURE.md se actualizó.
- **Alcance:** navegación (núcleo: `Proceso::cajas()` de Techquk y la barra del proceso)
- **Estado:** vigente
- **Commit:** el de «Observación 16.11: «Así va Techquk» en medio de las cajas (MV-151)»

### MV-152 · 2026-12-04 · Fin de año: el sistema le pide a Gerencia fijar lo del año siguiente

- **Ficha:** `fichas/op-techquk.md` (Metas del año), `fichas/t2-presupuesto-empresa.md`, `fichas/op-mien.md`
- **Dijo Sebastián:** (observaciones-16, punto 10) «que al acercarse el fin de año el sistema se lo pida como un
  pendiente de Mien …, a quien tenga el permiso de fijar metas: Desde el 15 de noviembre: pendiente “Para saber” …:
  “Fija las metas de 2027” con su acción “Fijar metas”. Pasa a “Esta semana” desde el 15 de diciembre y a “Urgente” si
  llega el 1 de enero sin metas (y entonces también un aviso en la campana). Sale solo cuando las metas del año
  siguiente están fijadas.» «La pantalla para fijarlas … viene con una sugerencia para cada meta, que el gerente acepta
  o cambia: ventas = lo vendido este año ajustado por lo que hay en camino; margen = el margen real de este año y la
  meta anterior; días de cobro = el promedio real de este año. Cada sugerencia con su “De dónde sale” … Al guardar,
  queda en el historial de cambios con el motivo “Metas del año”.» «Lo mismo para lo demás que se fija una vez al año
  (por ejemplo, el Presupuesto de la empresa del año siguiente) … La lista de “cosas que Gerencia fija cada año” queda
  en un solo lugar (Reglas del negocio) para que no se escape ninguna.»
- **Decisión:** lo dicho, sobre un registro único en el núcleo (cada módulo declara lo suyo; regla en ARCHITECTURE.md).
  Hoy son dos: las metas del año y el presupuesto de la empresa (este se prepara copiando el del año con un ajuste y
  se aprueba). Cómo se calcula cada sugerencia va en «Supuestos sin confirmar» de la ficha.
- **Alcance:** cruza módulos (núcleo, Mien, Metas del año, Presupuesto de la empresa, Reglas del negocio)
- **Estado:** vigente
- **Commit:** el de «Observación 16.10: fin de año, Gerencia fija lo del año siguiente (MV-152)»

### MV-153 · 2026-12-04 · La nube «De dónde sale»: la cuenta hacia abajo, como una boleta, y el porqué

- **Ficha:** `fichas/op-plataforma.md` (y la nube del margen en `fichas/op-techquk.md`)
- **Dijo Sebastián:** (observaciones-17, punto 1) «La cuenta hacia abajo, como una boleta: una línea por concepto, con
  su nombre a la izquierda y su monto a la derecha (cifras alineadas), el signo al inicio (+ / −), una raya, y el
  resultado en negrita con lo que significa (“= Pierdes S/ 118,077”, “= Ganas S/ 235,600”). Debajo, el porcentaje con
  su cuenta corta.» «Si la cifra tiene dos tiempos, dos boletas, una debajo de la otra, cada una con su título en
  palabras: “Hoy · lo hecho hasta ahora” (Valorizado, − Gastado, − Penalidades) y “Al terminar · cuando se acaben”
  (Venta total, − Gastado ya, − Falta gastar “proyectado”, − Penalidades).» «Nada que valga cero …» «Una frase final
  que dice el porqué, calculada con los números …» «“Lo que lo forma” … sigue debajo, con hoy y al terminar.»
- **Decisión:** lo dicho, en la pieza única de la nube (`Desglose::boleta`, `porque`), para todas las nubes. El margen
  (Así va Techquk, ¿Cuánto se ganó? y Mien, que ahora abre la misma nube) va con sus dos boletas; las demás nubes llevan
  su frase del porqué. Regla actualizada en ARCHITECTURE.md.
- **Alcance:** plataforma
- **Estado:** vigente
- **Commit:** el de «Observación 17.1: la nube como boleta, con el porqué (MV-153)»

### MV-154 · 2026-12-04 · La caja como una curva: lo esperado contra lo real, con el mes actual al centro

- **Ficha:** `fichas/op-techquk.md` (y Caja y bancos en `fichas/t5-finanzas.md`)
- **Dijo Sebastián:** (observaciones-17, punto 2, diseño validado) «reemplazar las columnas por una curva del saldo en
  el banco, mes a mes: Tres líneas: Real …; Esperado …; Proyectado desde hoy …» «Lo esperado se guarda: al empezar
  cada mes, el sistema guarda una foto de la proyección de caja de los meses que vienen …» «El colchón como una franja
  coral suave abajo …; una marca vertical dorada “hoy”.» «Una línea de tiempo continua a través de los años … El mes
  actual siempre al centro … flechas ‹ ›, arrastrar o deslizar …, y la rueda del mouse en horizontal …» «Pasar el mouse
  por un mes: una guía vertical y, debajo de la curva, cuatro datos …; y una frase … Clic en un mes: la nube …» «La
  frase de alerta … dicha como falta y sin signos menos …» «Lo proyectado incluye lo que se espera cobrar aunque aún no
  tenga factura: las valorizaciones futuras …, con el plazo de pago habitual de cada entidad (o 30 días …), y las cuotas
  pactadas de contratos; y en lo que sale, los compromisos sin factura (órdenes emitidas, planilla, servicios).»
  «Alcance: … Caja y bancos usa la misma curva y la misma proyección.»
- **Decisión:** lo dicho, con una sola proyección para toda la app y la foto del 1 de cada mes (tarea programada). Las
  cuotas pactadas no entran porque los contratos no las registran (supuesto en la ficha). Reemplaza MV-150 y, en Caja y
  bancos, el gráfico con zoom de MV-125.
- **Alcance:** cruza módulos (portada Techquk, Finanzas, la regla del colchón y Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 17.2: la caja como una curva, esperado contra real (MV-154)»

### MV-155 · 2026-12-10 · Personas y empresas: sin pestañas por tipo

- **Ficha:** `fichas/r1-personas-empresas.md`
- **Dijo Sebastián:** (observaciones-18, punto 1) «quitar esa barra en las dos vistas. La tabla muestra todas las fichas
  de la vista elegida, sin división.»
- **Decisión:** lo dicho. Reemplaza, en lo que toca, la D1 del plan 1.4m (pestañas por tipo con su cantidad) que MV-122
  había mantenido.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 18.1: Personas y empresas sin pestañas por tipo (MV-155)»

### MV-156 · 2026-12-10 · Fichas laborales: Colaboradores en tarjetas y Pagos del mes

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-18, punto 2, validado en una maqueta fuera del repositorio) «“Personas” pasa a
  llamarse “Colaboradores” y “Planilla” pasa a “Pagos del mes” … Rutas y permisos, iguales.» «Colaboradores en
  tarjetas, dos columnas … la foto redonda grande a la izquierda; el nombre en negrita; debajo “categoría · vínculo”; un
  chip de habilitación (verde “Habilitado”, ámbar “Vence el …” o “SCTR vence el …”, coral “Incompleta · faltan 4” o
  “Venció trabajos en altura”); y dónde está hoy … Sin sueldo, régimen, jornada, certificaciones ni experiencia.» «Clic
  en una tarjeta: el panel lateral derecho de siempre … sin cambios.» «Filtros en una sola franja arriba … buscador por
  nombre o DNI; selectores Categoría, Vínculo y Proyecto (con “Sin asignar”); y debajo chips sin cantidad: Activos · Habilitación
  incompleta · Por vencer (30 días) · Se fueron. El aviso suelto … se va. En “Se fueron”, … “Salió el dd/mm/aaaa ·
  motivo”.» «“Requisitos por categoría” … un enlace discreto arriba a la derecha.» «Pagos del mes: … el mes con flechas
  … y su estado …, con los botones que correspondan …; tres cifras …; la tabla por trabajador con su foto chica y las
  horas tareadas debajo del nombre …; y debajo “Costo real de las horas contra su costo estándar” por proyecto.»
- **Decisión:** lo dicho. Reemplaza, en lo que toca, la tabla de Fichas laborales y los nombres de las pestañas de
  MV-124 (el panel de la persona sigue igual).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 18.2: Fichas laborales en tarjetas y Pagos del mes (MV-156)»

### MV-157 · 2026-12-10 · «Margen hoy → al cierre»: la barra parte del centro

- **Ficha:** `fichas/op-techquk.md` (la misma barra en Mien y en Resultados)
- **Dijo Sebastián:** (observaciones-18, punto 3) «el punto medio de la barra es el 0 %. Negativo: crece desde el centro
  hacia la izquierda, en rojo. Positivo: desde el centro hacia la derecha, en verde. La meta, una marca fina en la mitad
  derecha. Escala simétrica: cada extremo es el mayor entre el doble de la meta y el valor del margen (meta 15 % → de
  −30 % a +30 %); lo que se pase llega al tope sin salirse. En todas las pantallas donde aparece la tarjeta (Mien, Así
  va Techquk, Resultados).»
- **Decisión:** lo dicho, en una sola pieza para las tres pantallas. Reemplaza la barra fina que arrancaba a la
  izquierda (MV-138) en la cifra del margen.
- **Alcance:** cruza módulos (portada Techquk, Mien, Resultados)
- **Estado:** vigente
- **Commit:** el de «Observación 18.3: la barra del margen parte del centro (MV-157)»

### MV-159 · 2026-12-10 · La barra lateral se muestra u oculta con la flecha; sin «Barra de módulos»

- **Ficha:** `fichas/r1-inicio-procesos.md` (regla en `docs/convenciones/interfaz.md`, «Barra lateral»)
- **Dijo Sebastián:** (observaciones-18, punto 5) «Quitar la opción “Barra de módulos” en todos sus lugares (interruptor,
  preferencia, acción, sus pruebas).» «La flecha solo hace aparecer o desaparecer la barra lateral, siempre angosta, con
  los íconos; nunca se ensancha. Los nombres se ven al pasar el mouse, como hoy en la angosta.» «Se recuerda por persona
  si la dejó visible u oculta; una cuenta nueva empieza visible. En el celular, sin barra, como hasta ahora.»
- **Decisión:** lo dicho. Reemplaza MV-050 (la barra se expandía o comprimía con el botón) y lo que quedaba del plan
  1.4f (interruptor en el menú del avatar, «Elegir módulos», cuenta nueva sin barra).
- **Alcance:** cruza módulos (toda la app)
- **Estado:** vigente
- **Commit:** el de «Observación 18.5: la flecha muestra u oculta la barra lateral, sin Barra de módulos (MV-159)»

### MV-158 · 2026-12-10 · Rojo solo para pérdidas claras y para lo vencido o bloqueante

- **Ficha:** `fichas/op-plataforma.md` (regla en `docs/convenciones/interfaz.md`, «Qué color lleva un dato»)
- **Dijo Sebastián:** (observaciones-18, punto 4) «Rojo (coral) solo en dos casos: (1) pérdida clara de dinero: margen
  negativo, proyecto que ya gastó más de lo que vendió, resultado o utilidad negativos, caja proyectada en negativo; (2)
  algo vencido o que bloquea: entrega atrasada, certificación vencida, habilitación incompleta, factura vencida sin
  cobrar.» «Ámbar: falta o se va atrasado frente a una meta o a lo esperado, sin pérdida ni nada vencido …» «Verde: se
  cumple o se va mejor de lo esperado.» «Gris o el color normal del texto: sin juicio.» «“Ventas del año” del caso pasa
  a ámbar (cifra, barra y texto); `ResultadosOportunidades`, que hoy pinta coral bajo el 50 % de la meta, pasa a ámbar;
  la barra del punto 3 es roja solo a la izquierda del 0.»
- **Decisión:** lo dicho, revisando cada lugar que decide el color de una cifra, barra o insignia (la lista está en la
  ficha). Lo que vence pronto pero todavía no vence es ámbar. Reemplaza, en lo que toca, las reglas de color anteriores
  (por ejemplo, la curva de caja bajo el colchón en coral de MV-154 pasa a ámbar; coral solo si el saldo es negativo).
- **Alcance:** cruza módulos (todo el sistema)
- **Estado:** vigente
- **Commit:** el de «Observación 18.4: rojo solo para pérdidas y lo vencido (MV-158)»

### MV-160 · 2026-12-10 · Cada módulo se viste con el color de su franja

- **Ficha:** `fichas/r1-inicio-procesos.md` (regla en `docs/convenciones/interfaz.md`, «Acento por franja»)
- **Dijo Sebastián:** (observaciones-18, punto 9) «Mandan las cinco franjas (no las áreas del código). Dentro de
  cualquier caja de una franja, su color es el color de acento de toda la pantalla: botón principal, pestaña activa,
  chips elegidos, enlaces, interruptores y casillas, borde del campo con foco, ícono activo de la barra lateral y las
  barras neutras …» «La franja de 4 px bajo la barra superior toma el color del módulo, con el mismo estilo de
  degradado … En el inicio, fuera de todo módulo, sigue con el degradado de la fecha de hoy.» «El acento sigue a la
  estación …» «No cambian: los colores que dicen algo (verde, ámbar, rojo; punto 4), el texto, los números y los fondos
  de las tarjetas.» «Reemplaza en `docs/convenciones/interfaz.md` la regla de que lo decorativo “nunca cambia los
  colores de botones o estados”: el acento por franja no es adorno, es identidad de navegación. Contraste AA de cada
  acento en claro y oscuro y en cada estación …, con su prueba.»
- **Decisión:** lo dicho. Amplía MV-033 (los colores por franja) y reemplaza en la convención la regla citada. La
  prueba, en este repo, es el comando `nucleo:contraste-acentos`.
- **Alcance:** cruza módulos (toda la app)
- **Estado:** vigente
- **Commit:** el de «Observación 18.9: cada módulo con el color de su franja (MV-160)»

### MV-161 · 2026-12-10 · Techquk: las barras neutras, de gris a azul

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-18, punto 8) «en todas las cajas del proceso Techquk, las barras que hoy son grises
  pasan al azul noche de su franja (Estratégicos), con la regla general del punto 9 y el contraste revisado contra la
  pista, en claro y oscuro. Solo la barra: números, montos y porcentajes quedan en su color. Las barras con juicio siguen
  el punto 4 (verde, ámbar, rojo).»
- **Decisión:** lo dicho: las barras neutras toman el acento de la franja (MV-160), que en Techquk es el azul noche.
- **Alcance:** cruza módulos (las cajas de Techquk: Así va, Metas, Presupuesto de la empresa, Lo aprendido, Reglas,
  ¿Cuánto se ganó?)
- **Estado:** vigente
- **Commit:** el de «Observación 18.8: las barras neutras de Techquk en azul noche (MV-161)»

### MV-162 · 2026-12-10 · «¿Cuánto se ganó?» se fusiona con «Así va Techquk»

- **Ficha:** `fichas/op-techquk.md` (y `fichas/t5-finanzas.md`)
- **Dijo Sebastián:** (observaciones-18, punto 6) «“¿Cuánto se ganó?” sale de `Proceso::cajas()` y del mapa de procesos.
  `/resultados` lleva a “Así va Techquk”, a la sección nueva; los enlaces que hoy apuntan ahí (Mien, avisos, paneles),
  también.» «La portada de Así va Techquk queda, en este orden: las cuatro cifras del año …; la caja de los próximos 6
  meses; lo que viene; y una sección nueva “Margen por proyecto” con todo lo de ¿Cuánto se ganó? …» «Sin cifras
  repetidas: … “Costo real” y los proyectos que van a perder van en una línea corta al inicio de la sección.» «Tocar la
  cifra del margen baja a la sección “Margen por proyecto”; su “De dónde sale” sigue igual.»
- **Decisión:** lo dicho. Sin la caja, Así va Techquk queda al medio de cinco (Metas, Presupuesto, Así va, Lo
  aprendido, Reglas). Reemplaza en lo que toca MV-140 (la caja ¿Cuánto se ganó?) y MV-138 (sus seis cajas).
- **Alcance:** cruza módulos (proceso Techquk, Finanzas, Mien y los enlaces)
- **Estado:** vigente
- **Commit:** el de «Observación 18.6: ¿Cuánto se ganó? pasa a ser Margen por proyecto en Así va Techquk (MV-162)»

### MV-163 · 2026-12-10 · Lo aprendido cubre todo el ciclo de la empresa

- **Ficha:** `fichas/t9-cierre.md`
- **Dijo Sebastián:** (observaciones-18, punto 7) «Cada lección tiene un origen: Proyecto · Oportunidad (ganada o
  perdida) · Licitación (descalificada o buena pro perdida) · Compras y proveedores · Postventa (garantías y
  reclamos).» «Dónde nace: al cerrar un proyecto y desde el panel del margen (como hoy); al ganar o perder una
  oportunidad, paso opcional “¿Qué aprendimos?” junto al motivo; al registrar el resultado de una licitación; en
  compras, al registrar una recepción con problema (atrasada, incompleta, mala calidad) y desde la ficha del proveedor;
  en postventa, al cerrar un ticket de garantía o reclamo; y desde la ficha de cualquiera de ellos con “Anotar lo
  aprendido”.» «Causas por origen en el catálogo (Listas), todas con “Otro” con texto …» «El aviso “Lo aprendido en N
  casos parecidos” sale también al crear o avanzar una oportunidad parecida …, al preparar el expediente de una
  licitación …, al elegir proveedor en una orden de compra … y al abrir un ticket de postventa … La IA sugiere y la
  persona decide.» «En la pantalla Lo aprendido, chips por origen … además de los de causa.»
- **Decisión:** lo dicho. El paso «¿Qué aprendimos?» va como franja en la ficha, justo después de ganar, perder,
  registrar el resultado o la recepción con problema, o cerrar el ticket (supuesto en la ficha). Amplía MV-144 (solo
  proyectos, solo al presupuestar o cotizar).
- **Alcance:** cruza módulos (Cierre, Oportunidades, Licitaciones, Compras, Postventa, Personas y empresas, Listas)
- **Estado:** vigente
- **Commit:** el de «Observación 18.7: lo aprendido cubre todo el ciclo de la empresa (MV-163)»

### MV-164 · 2026-12-10 · Sistema: el acento interno, azul con gris

- **Ficha:** `fichas/r1-inicio-procesos.md` (regla en `docs/convenciones/interfaz.md`, «Acento por franja»)
- **Dijo Sebastián:** «solo para el caso del modulo configuracion el color interno que sea una combinacion de azul y
  gris, a criterio tuyo que quede bien» y, al precisar, «modulo sistema es».
- **Decisión:** en el módulo Sistema (franja Plataforma), el acento de la pantalla (botón principal, pestaña activa,
  chips, enlaces, foco, la franja de 4 px) es azul pizarra (oklch 0.47/0.065, matiz 255; en oscuro, texto 0.78/0.06);
  el título «SISTEMA», sus cajas y la caja del inicio siguen grises, y juntos hacen la combinación. Reemplaza para
  Plataforma el gris de MV-160.
- **Alcance:** ficha
- **Estado:** reemplazada por MV-165
- **Commit:** el de «Sistema: acento azul pizarra, azul con gris (MV-164)»

### MV-165 · 2026-12-10 · Sistema con más vida: índigo y los colores de la marca

- **Ficha:** `fichas/r1-inicio-procesos.md` (regla en `docs/convenciones/interfaz.md`, «Acento por franja»)
- **Dijo Sebastián:** «dale un poco mas de vida porque se ve muy gris, osea algo coherente me entiendes? quizas una
  combinacion del turquesa, morado azul, no se, no necesarimanete una combinacion, sino usa me entiendes?»
- **Decisión:** el acento de Sistema es un índigo vivo, entre el azul noche y el morado de la marca (oklch 0.50/0.17,
  matiz 274; en oscuro, texto 0.77/0.12), en botones, pestañas, enlaces, foco, título «SISTEMA», sus cajas y el ícono
  activo de la barra lateral; la franja de 4 px va de turquesa a índigo y morado, los tres colores de la marca. La caja
  del inicio sigue gris. Reemplaza MV-164.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Sistema con más vida: índigo y la franja de la marca (MV-165)»

### MV-166 · 2026-12-10 · La franja Plataforma, en índigo también en el inicio

- **Ficha:** `fichas/r1-inicio-procesos.md` (regla en `docs/convenciones/interfaz.md`, «Acento por franja»)
- **Dijo Sebastián:** (mirando la caja «Sistema» de la franja Plataforma en el inicio, todavía gris) «aqui tambien se
  cambiaria no ?»
- **Decisión:** sí. La franja Plataforma deja el gris en todas partes: la caja del inicio (con su degradado de cada
  estación), el título «Plataforma» del inicio, el ícono activo de la barra lateral y las cajas del proceso Sistema van
  en el índigo de MV-165 (#4954C2 en claro, #9CAEFF en oscuro). Reemplaza el gris de Plataforma de MV-033.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «La franja Plataforma en índigo también en el inicio (MV-166)»

### MV-167 · 2026-12-11 · El proceso «Personas» pasa a llamarse «Recursos humanos»

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-19, punto 1) «el proceso se llama “Recursos humanos” (`Proceso::Personas` y su
  título grande, “RECURSOS HUMANOS”). Solo cambia el nombre: sus cajas, rutas, permisos, color de franja y lema (“La
  gente correcta en cada obra.”) quedan igual. Nombre completo, sin sigla, como los demás procesos.»
- **Decisión:** lo dicho; también en el nombre del proceso que muestran los pendientes de Mien. Reemplaza el nombre
  «Personas» del proceso de MV-016.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 19.1: el proceso Personas pasa a llamarse Recursos humanos (MV-167)»

### MV-168 · 2026-12-11 · «Fichas laborales» se parte en «Personal» y «Remuneraciones»

- **Ficha:** `fichas/t7-personas.md`
- **Dijo Sebastián:** (observaciones-19, punto 2) «cada pestaña pasa a ser una caja propia del proceso, sin pestañas
  dentro. “Colaboradores” pasa a ser la caja “Personal” … y “Pagos del mes” la caja “Remuneraciones” … Orden de las
  cajas, el del flujo: Demanda y selección · Personal · Remuneraciones. Remuneraciones se oculta entera a quien no
  tiene el permiso de planilla. Las rutas de hoy redirigen a las cajas nuevas; permisos, iguales. El panel de cada
  persona se sigue llamando ficha laboral, con su sección Pagos.»
- **Decisión:** lo dicho: `/personal` y `/remuneraciones`; `/fichas-laborales` y `/planilla` redirigen con su consulta.
  Reemplaza la caja de dos pestañas de MV-124 y los nombres de pestaña de MV-156.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 19.2: Fichas laborales se parte en Personal y Remuneraciones (MV-168)»

### MV-169 · 2026-12-11 · El ámbar se distingue del rojo, en todo el sistema

- **Ficha:** `fichas/op-plataforma.md` (regla en `docs/convenciones/interfaz.md`, «Qué color lleva un dato»)
- **Dijo Sebastián:** (observaciones-19, punto 5) «un ámbar que se vea ámbar (dorado oscuro, no naranja) y que se
  diferencie del coral a simple vista y también en luminosidad (no solo en tono): texto en modo claro del orden de
  `#946200` y barra del orden de `#D69A1E`; en oscuro, un dorado claro del orden de `#F2C25B`; contraste AA del texto
  contra su fondo. Unificar en un solo lugar todas las variables de ámbar del sistema … una prueba que vigile que ámbar
  y coral no se acerquen.»
- **Decisión:** lo dicho, con el texto en claro en #7D5300 (con #946200 la luminosidad casi igualaba al coral). Un solo
  lugar (`ColoresMarca` → `--tq-ambar*` y la paleta `warning`), y la vigilancia en `nucleo:contraste-acentos`. Reemplaza
  el tono de ámbar de MV-158 (la regla de cuándo es ámbar sigue igual).
- **Alcance:** cruza módulos (todo el sistema)
- **Estado:** vigente
- **Commit:** el de «Observación 19.5: el ámbar se distingue del rojo (MV-169)»

### MV-170 · 2026-12-11 · La barra del margen parte del centro también en Metas del año

- **Ficha:** `fichas/op-techquk.md` (regla en `docs/convenciones/interfaz.md`)
- **Dijo Sebastián:** (observaciones-19, punto 6) «la misma barra del 18.3 en toda tarjeta o meta de margen del sistema,
  sin excepción … Un solo componente para todas, para que una pantalla nueva no vuelva a la barra de antes; la sesión
  lista en la decisión dónde la cambió.»
- **Decisión:** la pieza `gerencia.barra-margen` (de MV-157) se usa ahora también en: Metas del año, «Margen al cierre»
  general y cada meta de margen por tipo de negocio o sede; y «Margen por proyecto», las barras por tipo de negocio,
  entidad y año. Ya estaba en Mien, Así va Techquk y la cifra del margen. Revisadas y sin barra de margen: las
  tarjetas de proyecto (su barra es costo sobre lo vendido) y «¿Cuánto puedo bajar?» de la licitación (su barra es el
  precio). Amplía MV-157.
- **Alcance:** cruza módulos (Techquk, Finanzas)
- **Estado:** vigente
- **Commit:** el de «Observación 19.6: la barra del margen parte del centro también en Metas del año (MV-170)»

### MV-171 · 2026-12-11 · Oportunidades › Resultados, más elegante; y su estilo como regla de los tableros

- **Ficha:** `fichas/r1-oportunidades-vistas.md` (y la mascota en `fichas/op-asistente.md`; regla en
  `docs/convenciones/interfaz.md`, «Tableros y pantallas de resultados»)
- **Dijo Sebastián:** (observaciones-19, punto 4, validado en una maqueta) «Tarjetas sin borde ni raya interna …»
  «Cifras: el título chico (12 px) y gris; el número grande (26 px, semibold, cifras tabulares) … Todos los montos con
  el mismo formato: “S/ 6.40 M”, “S/ 2.85 M”, “S/ 685k”. Las de aviso … solo con el número en ámbar.» «Periodo … como
  un control segmentado …» «“¿Por qué perdemos?”: dona de anillo delgado en tonos de un solo color, el de la franja …
  “Contra quién perdemos” … “Precio frente al nuestro” …» «“Metas del trimestre” … barra delgada (6 px) con una marca
  fina donde está la meta (la escala llega a 120 % …) … Al pie, el resumen del equipo …» «“Pronóstico de cierres”:
  barras angostas …» «La mascota nunca encima del contenido …: un lugar fijo …» «Regla …: este estilo … vale para todas
  las pantallas de resultados y tableros del sistema; la sesión las barre y lista en la decisión cuáles cambió.»
- **Decisión:** lo dicho. Pantallas alineadas al estilo: Oportunidades (la fila de cifras de sus cuatro vistas y
  Resultados), las de Techquk por su estilo compartido (Así va Techquk, Metas del año, Presupuesto de la empresa, Lo
  aprendido, Reglas del negocio, Margen por proyecto: sin bordes, ni de color), Demanda y selección y Remuneraciones.
  La mascota queda fija abajo a la izquierda (ya no se pasea). Reemplaza la torta en colores de MV-113 y el movimiento
  «con intención» del asistente.
- **Alcance:** cruza módulos (Oportunidades, Techquk, Recursos humanos, el asistente)
- **Estado:** vigente
- **Commit:** el de «Observación 19.4: Resultados más elegante y el estilo de los tableros (MV-171)»

### MV-172 · 2026-12-11 · Las familias de producto se ven y se administran en el Catálogo de productos

- **Ficha:** `fichas/r1-familias-catalogo.md`
- **Dijo Sebastián:** (observaciones-19, punto 7) «dentro de la caja Catálogo de productos (no en Listas …): 1. Un
  filtro por familia arriba de la lista, a la vista: un selector en árbol (familia › subfamilia); elegir una familia
  incluye sus subfamilias. 2. Un botón “Familias” (solo con el permiso de gestionar el catálogo) que abre en el panel
  lateral el árbol completo, con cuántos ítems activos tiene cada una, también las que no tienen ninguno. Ahí se crea
  una familia o una subfamilia, se renombra, se ordena y se desactiva. Una familia con ítems no se borra: se desactiva;
  desactivada ya no se ofrece en el selector del formulario y sus ítems la siguen mostrando. Cada acción, registrada …
  3. En el formulario de un ítem, junto al selector “Familia”, “Crear subfamilia” para no salir del alta.»
- **Decisión:** lo dicho, con seis acciones registradas bajo el permiso existente de gestionar el catálogo; además,
  Reactivar y Borrar (solo vacías), como supuestos en la ficha.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 19.7: las familias del catálogo se ven y se administran (MV-172)» (su seeder de demo
  entró antes, por error, en el de la observación 19.5)

### MV-173 · 2026-12-11 · Toda tarjeta de cifra abre su detalle, en todo el sistema

- **Ficha:** `fichas/op-plataforma.md` (regla en `docs/convenciones/interfaz.md`, «Toda cifra trae su detalle»)
- **Dijo Sebastián:** (observaciones-19, punto 3) «cada tarjeta que muestra un dato se puede presionar y abre el mismo
  panel lateral “De dónde sale”, con: 1. Cómo se calcula, en palabras simples … 2. La lista de lo que la compone …; al
  presionar una, se abre su ficha. 3. “Ver en la lista”, cuando la pantalla tiene una lista debajo: aplica el filtro
  equivalente y cierra el panel. Alcance: todas las tarjetas de cifras del sistema …; la sesión hace el barrido y lista
  en la decisión cuáles cambió. La tarjeta muestra que se puede presionar … Regla …: una cifra nueva siempre trae su
  detalle.»
- **Decisión:** lo dicho, con la pieza única de la nube (`Desglose` suma `enLista`) y un servicio `DesgloseCifras*` por
  módulo que usa el mismo cálculo que la cifra. Cifras que cambiaron:
  - Oportunidades: Embudo abierto, Ponderado, Cierran este mes, Atascadas (lista `?atencion[0]=atascadas`), Cierre
    estimado vencido (`?atencion[0]=cierre-vencido`); ficha: Días en la etapa, Si avanza.
  - Demanda y selección: Faltan este mes, Faltan en 90 días, Pedidos abiertos (`?filtro=buscando`), Libres hoy.
    Remuneraciones: Neto a pagar, Costo empresa, Horas contra el estándar. Tareo: Horas, Costo de la semana, Mano de
    obra (`?agrupar=partida`), Personas tareadas.
  - Contratos: Vigentes y Monto vigente (`?filtro=vigentes`), Penalidad en riesgo (`?filtro=vencidos`), Cartas fianza a
    30 días, Garantizado. Subcontratos: Vigentes, Comprometido, Por aprobar, Por pagar, Retenciones (sus filtros).
  - Presupuesto de la empresa: Presupuesto del año, Gastado a la fecha, el mes, Rubros pasados (`?chip=pasados`; antes
    aplicaba el chip directo).
  - Finanzas: Por pagar (Vencido, Vence esta semana, Programado, Pagado este mes), Fondos (Entregado y abierto, Por
    rendir, Abiertos +15 días, Rendido este mes), Cobranzas (Por cobrar, Vencido, Garantías retenidas, Cobrarás en el
    mes, Días promedio de cobro), Caja y bancos (cada cuenta, con su boleta entró − salió, y las cuatro cajas bajo la
    curva).
  - Almacén: Valor del stock, Reservado para obras, Bajo el mínimo, Devoluciones del mes, Último conteo. Postventa ›
    Servicio y costo: Tickets abiertos, Plazo cumplido, Respuesta promedio, Equipos que fallan seguido, Costo de
    postventa del año.
  - Campañas (Invertido, Contactos, Oportunidades, Ganado, Retorno), Canales, la ficha de campaña; el Resumen de la ficha
    del proyecto (Plazo, Contrato, Costo, partidas, Resultado real); Metas del año (Ventas, Margen, Días de cobro).
  - Ya lo tenían y se revisaron: Mien y su globo, Así va Techquk, Margen por proyecto.
  Sin detalle a propósito, con su porqué: en la ficha (supuestos). Amplía MV-146 (la nube única).
- **Alcance:** cruza módulos (todo el sistema)
- **Estado:** vigente
- **Commit:** el de «Observación 19.3: toda tarjeta de cifra abre su detalle (MV-173)»

### MV-174 · 2026-12-11 · Los avisos de una tarjeta van en una cinta diagonal sobre su portada

- **Ficha:** `fichas/op-plataforma.md` (y `fichas/r1-oportunidades-vistas.md`; regla en `docs/convenciones/interfaz.md`)
- **Dijo Sebastián:** (observaciones-20, punto 1) «Cuando una tarjeta cae en una de esas condiciones, su portada lleva
  una cinta en diagonal que la cruza por el medio, como un sello, con el nombre de la condición en mayúsculas …» «Si
  tiene más de una, aparecen todas … la más grave arriba … Hasta tres a la vista; si hay más, la última dice “+N más”.
  Con dos o tres, cada cinta usa una frase corta …» «La cinta va solo sobre la portada …» «Se quita la pastilla “●
  Costo”.» «La cinta sale de las mismas reglas del filtro …» «Mismo patrón en el resto del sistema: toda tarjeta con
  portada … Un solo componente de cinta para todas; la sesión lista en la decisión dónde lo aplicó y qué avisos muestra
  cada pantalla.» «Regla …: los avisos de una tarjeta con portada van en cinta diagonal, no en pastillas ni puntos.»
- **Decisión:** lo dicho, con la pieza `nucleo::filament.cintas`. Aplicada en: **Proyectos** (COSTO EN RIESGO /
  SOBRECOSTO y PLAZO VENCIDO / VENCIDO en coral; PARTIDAS EXCEDIDAS / EXCEDIDO y JEFE INACTIVO / SIN JEFE en ámbar; de
  `RegistroFiltrosSalud`) y **Oportunidades › Mis oportunidades** (CIERRE VENCIDO / VENCIDA y MARGEN NEGATIVO / PIERDE
  en coral; ATASCADA, MARGEN BAJO / BAJO MARGEN y SIN RESPUESTA en ámbar). Contratos y Subcontratos no tienen portada:
  quedan como están (supuesto en la ficha). Reemplaza la pastilla «● Costo» de la portada de Proyectos.
- **Alcance:** cruza módulos (Proyectos, Presupuestos, Oportunidades)
- **Estado:** vigente
- **Commit:** el de «Observación 20.1: los avisos en cintas diagonales sobre la portada (MV-174)»

### MV-175 · 2026-12-11 · Proyectos: filtrar por línea de solución y por origen

- **Ficha:** `fichas/r1-portada-proyectos.md`
- **Dijo Sebastián:** (observaciones-20, punto 2) «un grupo nuevo de filtro “Línea de solución” en la columna de
  filtros de Proyectos, con el mismo formato que los demás (casillas, con la cantidad de proyectos de cada línea; en
  gris las que tienen cero), varias a la vez. La línea de cada proyecto se toma de su oportunidad por el servicio de
  Oportunidades … Se combina con los otros filtros y con la búsqueda, y queda en la URL …» «otro grupo nuevo, “Origen”,
  con dos casillas y su cantidad: “De contrato” … e “Interno” … Como los internos no tienen línea, al elegir una línea
  quedan fuera solos; la línea no lleva una opción “Interno”.»
- **Decisión:** lo dicho.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 20.2: Proyectos filtra por línea de solución y por origen (MV-175)»

### MV-176 · 2026-12-11 · Tarjetas que pueden dar negativo: sin barra, con flecha de tendencia

- **Ficha:** `fichas/op-techquk.md` (regla en `docs/convenciones/interfaz.md`)
- **Dijo Sebastián:** (observaciones-20, punto 3) «Sin barra. Reemplaza en estas tarjetas la barra de las
  observaciones 18.3 y 19.6.» «Entre los dos números, una flecha de tendencia (dibujada …): hacia abajo si el proyectado
  es peor que hoy, hacia arriba si es mejor, y una raya horizontal si es igual. … roja cuando baja y en verde cuando sube
  (gris la raya).» «Color solo en el número de hoy … El proyectado va siempre en gris …» «el número de hoy es el grande y
  el proyectado el chico … hoy a la izquierda, la flecha en medio y el proyectado siempre a la derecha.» «La línea de
  abajo … en gris, con “de dónde sale” como enlace.» «Un solo componente para todas …»
- **Decisión:** lo dicho, con la pieza `gerencia.margen-tendencia`, en: Así va Techquk (Margen hoy → al cierre), Mien
  (Margen hoy → al cierre de Gerencia), Metas del año (Margen al cierre general, con hoy → al cierre; las metas de
  margen por tipo o sede, solo el número con su color, sin barra) y las tarjetas de proyecto de Margen por proyecto. Las
  filas por grupo de Margen por proyecto conservan la barra del centro (no son tarjetas). Reemplaza en estas tarjetas
  MV-157 y MV-170.
- **Alcance:** cruza módulos (Techquk, Mien, Finanzas)
- **Estado:** vigente
- **Commit:** el de «Observación 20.3: las cifras que pueden dar negativo, con flecha de tendencia (MV-176)»

### MV-177 · 2026-12-11 · Cotizaciones y Presupuestos: filtros a la izquierda y tarjetas, como Proyectos

- **Ficha:** `fichas/r1-portada-cotizaciones-presupuestos.md`
- **Dijo Sebastián:** (observaciones-20, punto 4, validado en una maqueta) «Columna de filtros a la izquierda, con
  casillas y su cantidad …» «Arriba de las tarjetas, en una línea: el buscador …, “Agrupar” … y “Ordenar” … Debajo, una
  línea gris …» «Tarjetas en dos columnas, sin borde, una por cotización o presupuesto, con su versión vigente …» «Clic
  en una tarjeta: el panel lateral derecho … las versiones como línea de tiempo … un recuadro de vínculo … y los botones
  “Abrir versión vigente” (o “Abrir presupuesto”) y “Nueva versión”. En Presupuestos, antes de las versiones, “Cómo se
  forma el total” …» «Se quitan el árbol de carpetas de Cotizaciones … y las pestañas por estado de las dos pantallas.
  Lo que hoy guarda la URL (`?carpeta=`, `?aviso=`, `?panel=insumos`) sigue funcionando …»
- **Decisión:** lo dicho (reglas de estado, versión vigente y notas, en la ficha). Reemplaza el árbol «Carpetas» y las
  pestañas por estado de las dos listas.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 20.4: Cotizaciones y Presupuestos con filtros y tarjetas (MV-177)»

### MV-178 · 2026-12-11 · Los contratos llevan la sigla CONTR

- **Ficha:** `fichas/t2-contratos.md`
- **Dijo Sebastián:** (observaciones-21, punto 1) «la sigla de los contratos es CONTR: «CONTR-2026-0003», con el mismo
  año y correlativo de hoy. Los contratos que ya existen … se renumeran a CONTR conservando su año y número, y se
  actualiza todo lo que muestra o espera «CT-» … Las demás siglas no cambian.»
- **Decisión:** lo dicho. Una migración renumera los contratos, pasa el contador de la serie de CT a CONTR (sigue en el
  mismo correlativo) y corrige los conceptos de caja guardados que citaban un contrato; los avisos («Penalidad ·
  CONTR-2026-0003») toman el código del contrato, así que cambian solos. Se corrigieron sembradores, fichas y los
  documentos de diseño (`docs/diseno/v4`); no se tocaron los prototipos originales de `docs/diseno/fuentes`, los planes
  completados ni el registro de decisiones, que son historia. Reemplaza la sigla CT de la numeración de contratos.
- **Alcance:** cruza módulos (Contratos, Finanzas, Mien, CRM)
- **Estado:** vigente
- **Commit:** el de «Observación 21.1: los contratos llevan la sigla CONTR (MV-178)»

### MV-182 · 2026-12-11 · El encabezado y el pie de los paneles, opacos

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-21, punto 5) «el encabezado y el pie de todo panel y modal con el mismo fondo opaco
  del panel (claro y oscuro), y una línea fina que los separe del contenido cuando hay desplazamiento. El contenido se
  desplaza por debajo sin que se vea a través. Una prueba que vigile que el encabezado y el pie no sean transparentes.»
- **Decisión:** lo dicho, para todos los paneles y ventanas desde el estilo global de paneles. La línea del encabezado
  aparece al bajar y la del pie mientras quede contenido debajo. En lugar de la prueba (este repositorio no lleva
  pruebas), el comando `php artisan nucleo:paneles-opacos` falla si alguna regla de los módulos les da fondo
  transparente. Se revisaron desplazados los paneles «Registrar gasto directo» y «Nueva cotización»: el contenido pasa
  por debajo del título y del pie sin verse a través. Reemplaza en MV-086 el encabezado y el pie transparentes.
- **Alcance:** cruza módulos (todos los paneles y ventanas)
- **Estado:** vigente
- **Commit:** el de «Observación 21.5: el encabezado y el pie de los paneles, opacos (MV-182)»

### MV-181 · 2026-12-11 · En Techquk, lo que falta para la meta y lo proyectado van en el azul de la franja

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-21, punto 4) «solo en las cajas del proceso Techquk … Números neutros … en el color
  normal del texto … Lo que falta para la meta, en el azul de la franja de Techquk … y no en ámbar … Lo proyectado, en
  ese mismo azul … El rojo queda solo para lo negativo …; verde para la meta cumplida. Fuera de Techquk no cambia nada.»
- **Decisión:** lo dicho, con un solo mecanismo para las cinco cajas: la raíz de la página lleva el proceso de la
  pantalla (`data-tq-proceso`, lo pone `AcentoDeFranja`) y cuatro variables globales (`--tq-falta-meta`,
  `--tq-falta-meta-barra`, `--tq-falta-meta-fondo`, `--tq-proyectado`) valen ámbar y gris por defecto y el acento de la
  franja (`--tq-acento-franja`) dentro de Techquk. El estilo de Gerencia y la pieza de tendencia del margen las leen, así
  que Presupuesto de la empresa, Lo aprendido y Reglas del negocio las heredan al marcar `data-tono="ambar"` o al usar
  esas variables (regla en `docs/convenciones/interfaz.md`, «Qué color lleva un dato»). En Metas del año, el monto de una
  meta general bajo la meta queda en el color del texto y «faltan N puntos» del margen va en azul. Reemplaza dentro de
  Techquk el ámbar de lo que falta (MV-158, observación 18.4) y el gris del proyectado (MV-176).
- **Alcance:** cruza módulos (Tableros, Finanzas, Presupuestos, Cierre, Núcleo)
- **Estado:** vigente
- **Commit:** el de «Observación 21.4: en Techquk, lo que falta y lo proyectado en azul (MV-181)»

### MV-191 · 2026-12-11 · Lo aprendido: el origen como eje y las causas debajo; toda lista de tarjetas con páginas

- **Ficha:** `fichas/t9-cierre.md` (también `fichas/t7-personas.md`)
- **Dijo Sebastián:** (observaciones-21, punto 14) «el origen como control segmentado… Es el filtro principal»; «debajo,
  las causas, más chicas y discretas… y solo las del origen elegido»; «Con páginas, no una lista que crece sin fin: 8
  tarjetas por página»; «toda lista de tarjetas del sistema se pagina igual (mismo componente, mismo pie)… nunca una
  lista infinita».
- **Decisión:** Lo aprendido: arriba, en una línea, el buscador y «Anotar una lección» en el azul de la franja; el
  origen como control segmentado de todo el ancho con su cantidad, el elegido relleno en azul; debajo, chips de causa
  con solo borde (el elegido, fondo azul suave), solo las del origen elegido y con su cantidad; con «Todo el ciclo», en
  filas por tipo (OBRA, COMERCIAL, COMPRAS, POSTVENTA) con su etiqueta chica; cambiar el origen limpia la causa. Una
  línea gris «14 lecciones · las más usadas primero» (o «· causa: Precio»). Tarjetas en dos columnas, sin borde, de la
  más usada a la menos usada, con el origen y de dónde salió al pie tras una línea fina; 8 por página. **Regla para todo
  el sistema** (en `docs/convenciones/interfaz.md`): un solo componente de páginas para las listas de tarjetas (en
  Núcleo, con la página en la dirección `?pagina=`), un solo pie («Mostrando 1–8 de 14» a la izquierda, «‹ Anterior · 1
  · 2 · Siguiente ›» a la derecha, la página actual en el azul de la franja); un filtro, un chip o la búsqueda vuelve a
  la página 1; el tamaño llena la pantalla sin pasar de unas cuatro filas. **Aplicado en:** Lo aprendido (8), Personal
  (8), Demanda y selección (6, tarjetas altas) y Reglas del negocio (4, MV-192). **Quedan para después:** Proyectos y
  Oportunidades ya tienen páginas con el pie de Filament (`?page=`) y pasan al pie común en su próxima vuelta; Contratos,
  Cotizaciones y Presupuestos (portadas) no se tocaron porque otros pedidos de esta tanda los cambian a la vez (filtro
  de periodo del punto 2); las tarjetas de Presupuesto de la empresa y de Margen por proyecto, pocas, quedan sin páginas.
- **Alcance:** cruza módulos (Núcleo, Cierre, Personal)
- **Estado:** vigente
- **Commit:** el de «Observación 21.14: Lo aprendido con el origen como eje y listas de tarjetas con páginas (MV-191)»

### MV-180 · 2026-12-11 · Así va Techquk: «Año contra año»

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-21, punto 3) «una sección «Año contra año» en Así va Techquk (debajo de lo que ya
  tiene, antes de «Margen por proyecto»): por cada año con datos, uno al lado del otro, vendido, facturado, cobrado,
  margen al cierre y cumplimiento de las metas del año … con el año en curso marcado como «a la fecha». Arriba, un
  gráfico simple de barras por año de vendido y cobrado, con el margen como línea … Cada número abre su «De dónde
  sale» … Si hay más de cinco años, se ven los últimos cinco y «Ver todos».»
- **Decisión:** lo dicho. Cada número es la cifra de arriba calculada para ese año, con su mismo «De dónde sale»; el
  cumplimiento de una meta abre el de la cifra que mide. Para que un año pasado diga lo suyo, un año ya pasado junta
  solo los proyectos que empezaron en él (antes sumaba también los que hoy siguen en ejecución); vale para todas las
  cifras por año y para Metas del año. El gráfico pone el margen en su propia banda arriba de las barras, sin segundo
  eje, con su valor escrito. Se sembraron metas de demo de 2024 y 2025 para ver el cumplimiento.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 21.3: Así va Techquk con «Año contra año» (MV-180)»

### MV-192 · 2026-12-11 · Reglas del negocio: una sola vista, en frases, con buscador y páginas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-21, punto 15) «Se quita el menú de la izquierda: una sola vista, centrada, con las
  reglas en frases»; «“Lo que Gerencia fija cada año” deja de ser un bloque de reglas: arriba, un aviso chico… solo
  cuando falta algo»; «Un buscador»; «“Ver como tabla”… solo para quien administra el sistema»; «4 reglas por página».
- **Decisión:** Reglas del negocio es una sola vista centrada, sin el menú de la izquierda. Arriba, un aviso chico
  (fondo azul suave, calendario) solo si falta fijar algo del año actual o el siguiente: «Falta fijar para 2027: el
  presupuesto de la empresa y las metas del año», cada uno enlace a su caja, y a la derecha «2026: todo fijado».
  Buscador en el tema, la frase y lo que afecta hoy. Chips por tema con su cantidad y, a la derecha, gris, «Ver como
  tabla», que abre las tablas técnicas (Aprobaciones y Parámetros del negocio) y solo aparece con el permiso que ya
  protege esas tablas (`catalogos.ver`). Cada regla en su tarjeta: tema chico en mayúsculas, la frase de 18 px con sus
  valores en el azul de la franja y negrita, a cuántas cosas afecta hoy (gris si a ninguna), y al pie, tras una línea
  fina, quién la cambió, cuándo, el valor anterior y el motivo, con «Historial · N» y «Cambiar» a la derecha («Cambiar»
  sigue mostrando qué va a cambiar). Cuatro reglas por página con el pie común (MV-191); buscar o cambiar de tema
  vuelve a la página 1. Reemplaza en esta pantalla las pestañas «En frases · Aprobaciones · Parámetros del negocio» de
  MV-145 y el bloque «Lo que Gerencia fija cada año» de MV-152 (el pendiente de fin de año en Mien sigue igual).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 21.15: Reglas del negocio en una sola vista, con buscador y páginas (MV-192)»

### MV-190 · 2026-12-12 · Margen por proyecto: tarjetas livianas y un detalle que explica dónde se fue el margen

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-21, punto 13; validado en una maqueta fuera del repositorio) «Tarjetas en tres
  columnas, sin barra, sin borde de color y sin la línea vendido/costo … el margen de hoy grande: rojo si es negativo,
  azul si es positivo pero bajo la meta, verde si cumple la meta … Al presionar, el panel lateral derecho … una frase
  que explica … Tres cifras en recuadros … «Del margen presupuestado al real», en puntos de margen … lo que resta, en
  rojo, se llena de derecha a izquierda; lo que suma y los dos totales, en azul … «Lo aprendido» … Pie fijo (opaco):
  «Abrir proyecto» y «Anotar lo aprendido».»
- **Decisión:** lo dicho. La cabecera y los chips de la sección no cambian. Los puntos de cada causa son su monto sobre
  la venta presupuestada y lo que no cuadra por el cambio de base va a la fila de la venta, así las filas suman exacto
  del presupuestado al cierre. La frase se arma con cómo va hoy, cuántos puntos se aleja de lo presupuestado y la causa
  que más resta. Las lecciones salen del servicio de lecciones (casos parecidos de la oportunidad del proyecto, o de
  su presupuesto). Reemplaza las tarjetas y el panel de MV-140 (y su «Se fue en» en ámbar o rojo de MV-162).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 21.13: Margen por proyecto con tarjetas livianas y su detalle (MV-190)»

### MV-179 · 2026-12-12 · El pasado se consulta donde vive el dato: un patrón de periodo para todo el sistema

- **Ficha:** `fichas/op-periodo.md`
- **Dijo Sebastián:** (observaciones-21, punto 2) «el histórico se queda en la misma base de datos»; «por defecto los
  chips «anterior · actual · siguiente» … al lado, un selector «Años anteriores» con todos los años que tienen datos en
  esa pantalla»; «Listas … por defecto muestran lo vivo … y se suma un filtro «Periodo» por año»; «El buscador de
  arriba (Ctrl K) encuentra cualquier código o nombre de cualquier año»; «Un año ya cerrado se ve pero no se edita»;
  «Un solo componente de periodo para todas las pantallas por año».
- **Decisión:** lo dicho. Pieza única `nucleo::filament.periodo` (el año en la URL, `?anio=`), regla en
  `docs/convenciones/interfaz.md`. Pantallas por año con el selector: Metas del año, Así va Techquk (con Margen por
  proyecto) y Presupuesto de la empresa. Año cerrado (menor que el de hoy) de solo lectura en Metas del año y
  Presupuesto de la empresa: se esconden sus acciones de edición y el servicio lo rechaza. Listas con lo vivo al
  entrar y filtro «Periodo»: Proyectos, Cotizaciones y Presupuestos (grupo en la columna de filtros), Contratos (chips
  «Cerrados» y «Anulados» y selector de año), Órdenes, Requerimientos, Facturas emitidas y Licitaciones (tablas).
  Quedan sin el patrón: Cobranzas y Por pagar, Oportunidades, Subcontratos, Tickets (ya entra con «Abiertos»),
  Campañas y Resultados de Oportunidades (su propio periodo mes/trimestre/año), Agenda e Histórico SEACE. El buscador
  de arriba no filtraba por año ni estado; se suman los presupuestos. Sin prueba automática (no hay `tests/`): se
  revisó con capturas y con el buscador desde artisan.
- **Alcance:** cruza módulos (Núcleo, Tableros, Presupuestos, Proyectos, Cotizaciones, Contratos, Compras, Finanzas,
  Licitaciones)
- **Estado:** vigente
- **Commit:** el de «Observación 21.2: pantallas por año con un solo selector de periodo y listas con filtro Periodo (MV-179)»

### MV-188 · 2026-12-12 · Así va Techquk: «Cobertura de la empresa»

- **Ficha:** `fichas/op-techquk.md`
- **Dijo Sebastián:** (observaciones-21, punto 11) «una cifra «Cobertura de la empresa»: suma de los gastos generales
  presupuestados (y los ejecutados) de los proyectos del año contra lo gastado en el presupuesto de la empresa, en
  porcentaje («los proyectos cubren el 78 % de lo que cuesta la empresa»), verde si cubre el 100 % o más, rojo si no
  cubre …; con su «De dónde sale» … que lista los proyectos y lo que aporta cada uno, y los rubros de la empresa. Entra
  también en «Año contra año».»
- **Decisión:** lo dicho, como quinta cifra de la fila de arriba de Así va Techquk y como fila de «Año contra año». El
  porcentaje usa los gastos generales presupuestados; los ejecutados van en su «De dónde sale». Los proyectos son los
  del margen del año; el gasto de la empresa, lo gastado en sus líneas ese año (el mismo de su pantalla).
- **Alcance:** cruza módulos (Tableros, Presupuestos)
- **Estado:** vigente
- **Commit:** el de «Observación 21.11: Así va Techquk con «Cobertura de la empresa» (MV-188)»

### MV-186 · 2026-12-12 · Los rubros del presupuesto de la empresa son un catálogo con su ícono

- **Ficha:** `fichas/t2-presupuesto-empresa.md`
- **Dijo Sebastián:** (observaciones-21, punto 9) «Un catálogo de rubros: nombre (único), descripción, ícono y activo»;
  «La IA sugiere el ícono por su nombre y la persona lo confirma o elige otro»; «Sin ícono elegido, uno genérico de
  gasto (billetera): nunca vacío»; «El set de íconos es uno solo para todo el sistema»; «un sembrador que corre en todo
  ambiente, también en producción».
- **Decisión:** tabla de rubros con nombre único, grupo, descripción, ícono, orden, activo y por defecto; las líneas
  del presupuesto y los gastos directos guardan la llave del rubro. Set único de 40 íconos en trazo en el núcleo
  (Heroicons donde existen, el resto dibujado igual). Al crear o renombrar, la IA (si hay clave) o las palabras del
  nombre sugieren el ícono, con la nota «Confírmalo o elige otro». Enlace «Rubros» en Presupuesto de la empresa que abre
  la lista en el panel lateral (crear, editar, subir y bajar, desactivar; borrar solo sin usos), con el permiso de
  formular. Catálogo inicial de 36 (los 35 pedidos más «Mermas y ajustes de inventario»), sembrado por DatabaseSeeder en
  todo ambiente. Los textos de antes pasan a su equivalente; «Servicios (luz, agua, internet, telefonía)» va entero a
  «Luz y agua» porque no se puede separar. Sin prueba automática (no hay `tests/`): se revisó la sugerencia en pantalla.
- **Alcance:** cruza módulos (Núcleo, Presupuestos, Campañas, Almacén)
- **Estado:** vigente
- **Commit:** el de «Observación 21.9: los rubros del presupuesto de la empresa son un catálogo con su ícono (MV-186)»

### MV-183 · 2026-12-12 · El gasto directo entra solo por donde se mueve la plata

- **Ficha:** `fichas/t2-presupuesto-empresa.md`
- **Dijo Sebastián:** (observaciones-21, punto 6) «Se quita «Registrar gasto directo» de Presupuesto de la empresa. Esa
  caja (Techquk) solo muestra y compara»; «El gasto directo entra solo por donde se mueve la plata»; «Ejecutado = lo
  pagado; nunca un número tipeado»; «ese control vive en el servicio del presupuesto de la empresa, que los cinco caminos
  llaman»; «`gastos_demo` deja de ser provisional»; «registrar un gasto en Finanzas lleva su propio permiso».
- **Decisión:** tabla definitiva `gastos_empresa` con origen (compra, fondo, campaña, postventa, Finanzas y, además,
  almacén para la merma de un conteo) y el documento que lo originó (código y enlace). Una sola entrada
  (`registrarGasto`) y un solo control (`control`: motivo si pasa el saldo de la sede en el mes) en el servicio del
  presupuesto de la empresa; Compras lo suma a los excesos de la orden, Fondos lo pide al aprobar el gasto de un fondo
  de la empresa (fondos sin proyecto, con sede; sus gastos con rubro y centro de costo), Campañas y Finanzas exigen
  además presupuesto en el mes (D4). Acción «Registrar gasto» en Finanzas › Por pagar con permiso
  `erp.finanzas.registrar-gasto`, comprobante con lectura de IA, y su pago en Tesorería. Ejecutado = lo pagado. Lo de
  `gastos_demo` pasó a la tabla nueva. Servicio con `gastadoDelAnio()` y `gastadoPorRubro()` para Así va Techquk.
- **Alcance:** cruza módulos (Presupuestos, Compras, Finanzas, Campañas, Postventa, Almacén, Tableros)
- **Estado:** vigente
- **Commit:** el de «Observación 21.6: el gasto directo entra solo por donde se mueve la plata (MV-183)»

### MV-184 · 2026-12-12 · Presupuesto de la empresa: el estado se dice claro

- **Ficha:** `fichas/t2-presupuesto-empresa.md`
- **Dijo Sebastián:** (observaciones-21, punto 7) «un chip de estado con su color más una línea en palabras, con la fecha
  escrita»; «Sin «(base)»»; «sin presupuesto: «Aún no hay presupuesto para 2026» con el botón «Formular» si tiene el
  permiso»; «Mismo criterio para cualquier subtítulo de estado con fecha en Techquk».
- **Decisión:** subtítulo con chip «Aprobado» (verde) o «Borrador» (gris) y «Presupuesto 2026, aprobado el 5 de enero de
  2026» / «Presupuesto 2026, todavía sin aprobar»; sin presupuesto, «Aún no hay presupuesto para 2027» y el botón de
  arriba se llama **Formular** (solo con el permiso y en un año abierto). No hay reformulación todavía: la frase de
  «reformulado el …» queda para cuando exista. Las demás cajas de Techquk no tienen subtítulo de estado con fecha.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 21.7: el estado del presupuesto de la empresa se dice claro (MV-184)»

### MV-185 · 2026-12-12 · Presupuesto de la empresa: tarjetas sin barras y un detalle mejor

- **Ficha:** `fichas/t2-presupuesto-empresa.md`
- **Dijo Sebastián:** (observaciones-21, punto 8) «Cada tarjeta, sin barra, con todo centrado»; «La tarjeta que se pasó
  no lleva borde de color: basta el rojo del número y de la línea»; el panel con «una frase que explica qué pasó»,
  «Tres cifras en recuadros», «Mes a mes en columnas», «Últimos gastos … su origen como chip» y «Traspasos»; «Pie fijo …
  «Ver gastos en la lista»».
- **Decisión:** tarjeta y panel de saldo como piezas del núcleo (las reutiliza la ficha del proyecto, 21.10), con un
  solo cálculo del % usado, de «Quedan / Se pasó por / Llegó al tope», de la frase (el mes desde el que el acumulado
  pasa al presupuesto y no vuelve a bajar) y de la nota de los meses. «Ver los N» y «Ver gastos en la lista» abren el
  panel con todos los gastos de la línea. Lo demás de la pantalla queda igual.
- **Alcance:** cruza módulos (Núcleo, Presupuestos)
- **Estado:** vigente
- **Commit:** el de «Observación 21.8: Presupuesto de la empresa con tarjetas sin barras y un detalle mejor (MV-185)»

### MV-189 · 2026-12-12 · «Traspasar» sale de arriba y queda dentro del panel de cada línea

- **Ficha:** `fichas/t2-presupuesto-empresa.md`
- **Dijo Sebastián:** (observaciones-21, punto 12) «Se quita «Traspasar» de la botonera de arriba»; «En el panel de una
  línea que se pasó o va justa (95 % o más): «Traspasar a esta línea» … sugiere de dónde sacar: las líneas con más saldo
  libre ese mes, con cuánto tiene cada una; un clic en una la pone como origen»; «En el panel de una línea con saldo de
  sobra: «Mover saldo a otra línea», con esta línea como origen»; «Por dentro, igual que hoy».
- **Decisión:** dos acciones en el pie del panel de la línea según su % usado (95 % o más recibe; menos, da). Saldo
  libre de una línea en un mes = presupuestado − gastado ese mes; se sugieren las seis con más saldo libre como opciones
  de un clic. Monto por omisión: lo que se pasó. Solo con el permiso de formular, en un año abierto y con el presupuesto
  aprobado. El traspaso es el de siempre (motivo obligatorio, no saca más de lo que hay, el total del año no cambia, queda
  en los traspasos de las dos líneas).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 21.12: «Traspasar» sale de arriba y queda en el panel de cada línea (MV-189)»

### MV-187 · 2026-12-12 · Las partidas de control de un proyecto, con el mismo estilo de tarjeta

- **Ficha:** `fichas/r1-partidas-en-tarjetas.md`
- **Dijo Sebastián:** (observaciones-21, punto 10) «las partidas de control (las del primer nivel del árbol del proyecto)
  en las mismas tarjetas del punto 8»; «con un ícono según el tipo de partida»; «al presionar, el mismo panel con su
  mes a mes, sus imputaciones (con su origen) y sus hijas (PC-02.01…) como lista»; «no comparten catálogo con los
  rubros de la empresa, solo el estilo y los íconos».
- **Decisión:** con el árbol aprobado, la pestaña entra en tarjetas de saldo (la tarjeta y el panel del núcleo de
  MV-185) por partida del primer nivel; «Ver el árbol» lleva a la tabla de siempre para editar. Ícono por tipo según su
  nombre y sus marcas (gastos generales, no presupuestados). El mes a mes reparte el presupuesto de la partida parejo en
  los meses del plazo del proyecto.
- **Alcance:** cruza módulos (Núcleo, Presupuestos, Proyectos)
- **Estado:** vigente
- **Commit:** el de «Observación 21.10: las partidas de control de un proyecto en tarjetas (MV-187)»

### MV-196 · 2026-12-15 · Los subcontratos llevan la sigla SUBCONTR

- **Ficha:** `fichas/t4-valorizaciones.md`
- **Dijo Sebastián:** (observaciones-22, punto 4) «la sigla de los subcontratos es SUBCONTR: «SUBCONTR-2026-0001», con el
  mismo año y correlativo de hoy (igual que CONTR en el punto 21.1)»; «Las demás siglas no cambian».
- **Decisión:** el número del subcontrato es `SUBCONTR-AAAA-NNNN`. Los que ya existen se renumeran conservando año y
  correlativo, el contador de la serie se mueve a la sigla nueva (sigue donde iba) y los textos guardados que citan
  «SC-AAAA-NNNN» (conceptos de caja) se corrigen. Mien y el buscador muestran el código guardado, así que no cambian
  aparte. Fichas y diseño v4 citan la sigla nueva.
- **Alcance:** ficha (toca Mien y el buscador)
- **Estado:** vigente
- **Commit:** el de «Observación 22.4: los subcontratos llevan la sigla SUBCONTR (MV-196)»

### MV-198 · 2026-12-15 · Pasar de un submódulo a otro con dos dedos en el pad, en círculo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-22, punto 6) «si con los dos dedos me voy a la derecha, que pase al submódulo de
  la derecha; si me muevo a la izquierda, al de la izquierda; si no hay submódulo a la izquierda, que pase al del otro
  extremo, como un círculo»
- **Decisión:** en las pantallas de los once procesos, el deslizamiento horizontal de dos dedos (y la rueda horizontal)
  pasa a la caja vecina en el orden en que se ven, en círculo; misma navegación que presionar la caja (sin recargar,
  marca la caja, cambia la dirección, «atrás» funciona); el contenido sale por un lado y entra por el otro en 250 ms.
  Un cambio por gesto, umbral de 120 px, solo si es claramente horizontal; no se dispara sobre algo que se desplaza de
  lado, en un campo de texto ni con una ventana o panel abiertos. El «atrás / adelante» por gesto del navegador se
  desactiva en esas pantallas. Una sola pieza en Plataforma y regla en `docs/convenciones/interfaz.md`.
- **Alcance:** cruza módulos (navegación de procesos en Plataforma; todas las cajas de proceso)
- **Estado:** vigente
- **Commit:** el de «Observación 22.6: pasar de submódulo con dos dedos en el pad (MV-198)»

### MV-195 · 2026-12-15 · Líneas de solución: un catálogo amplio, cada línea con su ícono SVG

- **Ficha:** `fichas/r1-lineas-solucion.md`
- **Dijo Sebastián:** (observaciones-22, punto 3) «Catálogo amplio de líneas, pensado para lo que un integrador
  tecnológico le vende al Estado en Perú»; «Cada línea se activa o desactiva»; «Siempre existe una línea genérica
  «Otra»»; «Las metas, filtros y selectores solo ofrecen las activas»; «Cada línea tiene su ícono, que se sube como
  archivo SVG»; «el sistema lo muestra en un solo color»; «máximo 100 KB; solo SVG»; «Si se sube uno con relleno de
  color, se avisa»; «Se puede reemplazar o quitar; sin ícono, la línea usa el genérico de contrato».
- **Decisión:** lo dicho, en Directorio y catálogos › Listas › Líneas de solución: tarjetas con el ícono en el recuadro
  turquesa, chips Activas · Desactivadas · Todas y «Nueva línea»; la ventana al centro con nombre, activa, el ícono
  (soltar o elegir, reemplazar, quitar) y la vista previa al instante en tres tamaños (franja de contrato, tarjeta,
  chip). Las doce líneas propuestas más «Otra» (del sistema, no se desactiva ni se borra); en la demo quedan activas
  seis y «Otra». Los íconos de la demo son de trazo, del mismo estilo. El servicio de líneas da el ícono de cualquier
  línea para Contratos y Subcontratos. La idea del CUBSO (punto 4) queda para después.
- **Alcance:** cruza módulos (catálogo de la plataforma; Oportunidades, Proyectos, Contratos, Subcontratos, Metas del
  año, Licitaciones, Leads y Catálogo de productos)
- **Estado:** vigente
- **Commit:** el de «Observación 22.3: líneas de solución con catálogo amplio y su ícono SVG (MV-195)»

### MV-193 · 2026-12-15 · Catálogo de productos: una tarjeta por familia y su ventana al centro

- **Ficha:** `fichas/r1-familias-catalogo.md` (y `fichas/t1-catalogo.md`)
- **Dijo Sebastián:** (observaciones-22, punto 1) «Portada en tarjetas, una por familia de primer nivel, en dos
  columnas, sin ícono»; «Cifras arriba … cada una con su “De dónde sale”»; «Chips … Todas · Con avisos ·
  Desactivadas»; «Al presionar una tarjeta, se abre una ventana al centro»; «un precio es “viejo” cuando su “vigente
  desde” tiene más de 90 días»; lienzos `catalogo-familias/` aprobados.
- **Decisión:** `/catalogo` deja la tabla agrupada, los filtros «Familia» y «Ver» y el botón «Familias» con su panel.
  En su lugar: cinco cifras (Ítems activos «en N familias», Sin precio en coral, Precio de más de 90 días y Sin código
  del Estado en ámbar —solo bienes—, Descontinuados), cada una con su «De dónde sale» que lista los ítems; chips Todas ·
  Con avisos · Desactivadas (las desactivadas solo con su chip); buscador «Buscar un producto o una familia» que muestra
  los productos que coinciden en renglones y las familias cuyo nombre coincide; botonera «Carga masiva de precios · +
  Nueva familia · + Nuevo ítem»; tarjetas de la misma altura con nombre, «N subfamilias», ítems activos, la línea de
  subfamilias («(desactivada)» en las desactivadas) y los avisos sumados en color o «Todo completo» en verde; pie común
  de páginas (MV-191). La ventana de una familia (fondo desenfocado, encabezado y pie opacos): resumen con colores,
  chips de subfamilias con su cantidad, buscador de la familia, renglones por urgencia (sin precio; precio viejo, el más
  viejo primero; luego el resto del más viejo al más nuevo) que abren la ficha, sin «Und» ni el número del código del
  Estado; pie con «Renombrar familia», «+ Subfamilia», menú «⋯» (ordenar/desactivar/borrar subfamilias, subir o bajar
  la familia, desactivar o reactivar, borrar si está vacía) y «+ Nuevo ítem en <familia>» con la familia ya elegida.
  Los avisos de tarjetas, ventana y cifras salen de un solo cálculo. Reemplaza de MV-172 el filtro en árbol, el botón
  «Familias» y su panel; sus reglas (dos niveles, nombres sin repetir, desactivar en vez de borrar) siguen.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 22.1: el catálogo de productos en tarjetas por familia con su ventana al centro (MV-193)»

### MV-199 · 2026-12-15 · Personal en proyectos mirado desde el proyecto

- **Ficha:** `fichas/t4-personal-tareo.md` (y `fichas/t7-personas.md`)
- **Dijo Sebastián:** (observaciones-22, punto 7) «me da la sensación de que es lo mismo que el módulo de RH»; eligió
  el cambio de vista «Personas · Tareo» en vez de poner los días en cada tarjeta: «va a cargarse mucho».
- **Decisión:** Personal en proyectos responde quién está en cada obra y cuánto cuesta. Columna de filtros vertical a
  la izquierda con «Limpiar» y buscador de persona: Proyecto de elección única (Todos y cada proyecto con su cantidad y
  aviso «N no cuadra» coral, «empieza el dd/mm», «sin personal esta semana» ámbar), Semana (esta y las tres
  siguientes), Avisos, Categoría y Estado del proyecto (en ejecución y por empezar marcados; cerrados para el pasado,
  regla 21.2). Cabecera del proyecto con código, cliente, contrato, jefe, estado, línea, semana, plazo y cuatro cifras
  con «De dónde sale» (personas, horas asignadas, tareado de la semana pasada, mano de obra contra lo presupuestado).
  Tarjetas de su gente en dos columnas y con páginas (MV-191): habilitación, % dedicado aquí esta semana en grande, 4
  semanas en barritas (coral si pasa de 100 %), otro proyecto o sin asignar, asignado contra tareado (MV-114); clic
  abre su ficha de RR. HH. al centro. «Nuevo colaborador» queda solo en Recursos humanos; aquí «+ Asignar persona» con
  el proyecto puesto. «Personas · Tareo» conserva los filtros; todo en la dirección; la vista Tareo con «Cerrar semana
  N», «Ver por Persona · Partida», resumen, hoy resaltado, futuros en gris, celdas coral y columnas Total y Asignado.
  Regla de interfaz: los filtros verticales van siempre a la izquierda. Reemplaza las pestañas Asignación · Tareo de
  MV-114, la tarjeta por persona de MV-067 y la tira de semanas y cifras del tareo de MV-070 (el resto sigue vigente).
- **Alcance:** cruza módulos (Personal en proyectos y Recursos humanos; regla de interfaz)
- **Estado:** vigente
- **Commit:** el de «Observación 22.7: Personal en proyectos mirado desde el proyecto (MV-199)»

### MV-194 · 2026-12-15 · Contratos y Subcontratos: la hoja, sus avisos en cintas, los filtros a la izquierda y la ficha en una ventana al centro

- **Ficha:** `fichas/t2-contratos.md` (y la de Subcontratos para su lado)
- **Dijo Sebastián:** (observaciones-22, punto 2) «La tarjeta de contrato tiene un estilo único, que se reconoce como
  contrato … una hoja con la esquina de arriba a la derecha doblada … un membrete separado por una línea punteada: el
  código … en letra de documento (serif) … una línea de firma»; «Avisos en cintas … que cruzan la mitad derecha del
  membrete como un sello, sin tapar el código»; «Filtros en una columna vertical a la izquierda (como Proyectos), con
  casillas y la cantidad de cada opción»; Subcontratos, «la hoja engrapada a su contrato» con tres esquinas dobladas,
  clip y «Depende de CONTR-…», el «45 % PAGADO» («este dato es muy útil ver a primera vista») y la barra en capas;
  «que el panel deslizante no se abra cuando se presione, sino la ficha completa en medio de todo»; «sí, en contratos
  también».
- **Decisión:** lo dicho, para Contratos y Subcontratos. Contratos: la hoja (membrete con código serif, n.° de la
  entidad y estado; cuerpo de hoy sin ícono de línea; pie con «Firmado el dd/mm/aaaa» o «Sin firmar» y la carta fianza
  con su punto); cintas PLAZO VENCIDO / VENCIDO y CON PENALIDAD / PENALIDAD en coral, ATRASADO (más de 10 puntos detrás
  del plazo) en ámbar, FIANZA POR VENCER / FIANZA en ámbar a 60 días o menos y en coral a 30 o menos o vencida;
  borrador, al día, culminado y anulado sin cinta; filtros a la izquierda (Estado con Por completar, Vigentes y
  Culminados marcados por defecto, Avisos con su punto, Línea de solución, Cliente con «Ver los N clientes», Año) con
  «Limpiar»; buscador y orden (Urgencia) arriba de las hojas; siguen las cifras, las vistas y los grupos. Un clic abre
  la ficha completa en una ventana al centro con lo de atrás desenfocado, «×» o Esc, dirección `/contratos/{id}` y
  «atrás»; sin panel deslizante ni doble clic; los botones del panel (Aplicar penalidad, Registrar adenda, Registrar
  garantía) y los de la ficha pasan a la hoja grande. Subcontratos: la hoja engrapada, su ficha `FichaSub` en la misma
  ventana (`/subcontratos/{id}`), cintas LE PAGAS DE MÁS / POR APROBAR / POR PAGAR, «% PAGADO» en lugar del avatar,
  barra en capas y filtros a la izquierda. Regla en `docs/convenciones/interfaz.md` («La hoja»). Reemplaza en
  Contratos el clic al panel y el doble clic a la ficha de MV-071, sus chips de filtro, y «la carta fianza en coral
  solo vencida» de la observación 18.4 (ahora coral a 30 días). «Con penalidad» se tomó como penalidad aplicada.
- **Alcance:** cruza módulos (Contratos, Subcontratos, cintas de Plataforma)
- **Estado:** vigente
- **Commit:** el de «Observación 22.2: los contratos como hojas, con cintas, filtros a la izquierda y su ficha al centro (MV-194)»

### MV-197 · 2026-12-15 · Subcontratos: corregir, adenda, anular y culminar

- **Ficha:** `fichas/t4-valorizaciones.md`
- **Dijo Sebastián:** (observaciones-22, punto 5) «misma lógica que el contrato: un documento vigente no se edita,
  cambia con una operación que queda en la historia»; «Editar mientras el subcontrato no tenga ninguna valorización»;
  «Adenda de subcontrato (con valorizaciones) … una partida no puede quedar por debajo de lo ya valorizado en ella»;
  «Anular, con motivo …, solo si no tiene ninguna valorización; libera lo comprometido»; «Culminar: con el 100 %
  aprobado; pasa a “Terminado”»; «Todas como acciones registradas con su permiso … “Editar”, “Adenda”, “Anular” y
  “Culminar” en el menú “⋯” según el estado».
- **Decisión:** lo dicho. Cuatro acciones registradas con su permiso (`erp.valorizaciones.editar-subcontrato`,
  `.adenda-subcontrato`, `.anular-subcontrato`, `.culminar-subcontrato`), en el menú ⋯ de la ficha (ventana al centro):
  Editar y Anular sin valorizaciones, Adenda con valorizaciones, Culminar con el 100 % aprobado y nada por aprobar.
  La adenda lleva número correlativo, fecha, motivo de una lista con «Otro» y, por línea, cuánto suma o quita (o una
  partida nueva del árbol); cambia el monto vigente y lo comprometido de cada partida con el servicio de imputaciones
  (destino de Presupuestos). Lo «ya valorizado» se guarda por línea en cada valorización. Si al culminar queda
  retención, la hoja la sigue mostrando y «Liberar retención» sigue disponible. Sin prueba automática (no hay
  `tests/`): se corrió cada operación con el ejecutor de acciones dentro de una transacción deshecha.
- **Alcance:** ficha (toca Presupuestos por lo comprometido en las partidas)
- **Estado:** vigente
- **Commit:** el de «Observación 22.5: subcontratos: corregir, adenda, anular y culminar (MV-197)»

### MV-204 · 2026-12-15 · Categorías de herramienta: una lista nueva con su ícono SVG

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-23, punto 5) «La categoría es una lista nueva»; «Va en Listas, como Líneas de
  solución»; «que se pueda subir SVG para los iconos»; «sí, obvio la 1» (subir el SVG, no una galería fija).
- **Decisión:** la categoría de una herramienta deja de ser la lista fija del código (eléctrica, trabajo en altura,
  vehículo, medición, manual) y pasa a Directorio y catálogos › Listas › Categorías de herramienta, con la misma
  pantalla que Líneas de solución: tarjetas con el ícono en el recuadro turquesa y cuántas herramientas tiene, chips
  Activas · Desactivadas · Todas, «Nueva categoría» y la ventana al centro para editarla. El ícono se sube como SVG con
  el mismo campo de MV-195 (hasta 100 KB, máscara en un solo color, vista previa al instante, aviso si trae colores);
  la vista previa muestra la tarjeta de una herramienta sin foto. Las herramientas existentes pasaron de su tipo a la
  categoría equivalente en la migración. Demo: Eléctricas, Trabajo en altura, Vehículos, Medición y prueba, Fibra óptica
  (con ícono) y Manuales (sin ícono, para ver el caso «solo nombre»).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 23.5: categorías de herramienta como lista con su ícono SVG (MV-204)»

### MV-201 · 2026-12-15 · La tarjeta de Campañas dice primero si valió la pena («el veredicto arriba»)

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-23, punto 2) «no entiende al toque lo que quiere decir»; «El contenido no cambia;
  cambia el estilo y el orden»; «El veredicto, en un recuadro de color: el retorno en grande … y al lado la frase que lo
  explica»; «El embudo dibujado como embudo»; «La plata en una sola línea»; «Avisos al pie, en ámbar con un punto».
  Lienzo `campanias-tarjetas/Main.dc.html`, columna «A · El veredicto arriba» (B y C descartadas).
- **Decisión:** lo dicho. De arriba hacia abajo: cabecera (nombre; «tipo · fechas»; estado en pastilla: Planificada,
  En curso en verde, Terminada en gris); el veredicto en un recuadro (retorno de 30 px y la frase: verde desde 1× «por
  cada S/ 1, volvieron S/ 9.10 de ganancia»; coral si menos, «todavía no vuelve nada de lo invertido» en 0× o «por cada
  S/ 1, volvieron S/ 0.40»; debajo, en gris, «+ 2.3× esperado de las 2 oportunidades que siguen abiertas»; sin gasto,
  «sin gasto» en gris sin color); al pasar el puntero, el detalle de MV-105 con el margen de lo ganado («(previsto)» si
  corresponde), que deja de ser renglón; el embudo en tres franjas centradas que se angostan, de turquesa claro a
  fuerte, la de ganadas en turquesa vivo o gris con 0, cada una abre su lista al medio (MV-103/MV-104) y «nuevos» muestra
  los ya registrados al pasar el puntero; la plata en una línea tras una raya fina («Invertido S/ 1,800.00 de S/
  2,500.00», coral si se pasó · «Ganado S/ 48,600.00»); avisos al pie en ámbar con un punto («2 contactos sin atender
  hace 3 días»); clic en el resto, la ficha. La cifra «Retorno» de arriba toma el mismo color. Dónde van los atajos
  (menú «⋯») queda como supuesto en la ficha.
- **Alcance:** ficha
- **Estado:** vigente en parte (MV-207 cambia la forma de la tarjeta; el contenido sigue)
- **Commit:** el de «Observación 23.2: tarjeta de campaña con el veredicto arriba (MV-201)»

### MV-203 · 2026-12-15 · Herramientas dentro de Almacén, como portada de tarjetas

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-23, punto 4) «¿no deberían estar las herramientas dentro de almacén?» y, vista la
  propuesta, «vale»; sobre el lienzo `Herramientas.dc.html`, «me gustan»; de las fotos, «si suben fotos pues que se
  acomode la tarjeta»; el nombre «bien puesto, para identificarla rápido».
- **Decisión:** Almacén › Herramientas: una pestaña de Almacén junto a Stock, cada una con su cantidad; sale la caja
  suelta «Herramientas» del inicio y de Abastecer, y la dirección antigua lleva a la pestaña. Portada de tarjetas con
  filtros en una columna a la izquierda: estado (Todas, Disponible, En obra, En mantenimiento, De baja, con su cantidad),
  dónde está (Almacén Central, cada almacén de obra, las obras y el Taller del proveedor), categoría y avisos
  (calibración vencida o por vencer, atrasadas); arriba buscador (nombre, código, marca, serie) y orden. La tarjeta:
  estado y código arriba; con foto, la foto arriba y la tarjeta crece (cuadrícula de altos distintos); sin foto, el
  ícono de su categoría en un recuadro al lado del nombre; si la categoría no tiene ícono, solo el nombre, más grande;
  categoría y marca; al pie dónde está y, en obra, quién la tiene y los días fuera (atrasada en ámbar). La foto se sube
  desde la tarjeta (botón con cámara) o desde la ficha, que se abre al centro. Se conservan Nueva herramienta, Enviar a
  obra y Volvió. Reemplaza la ubicación de MV-028 (caja propia en Abastecer); lo demás de MV-028 sigue.
- **Alcance:** cruza módulos (Almacén y Compras)
- **Estado:** vigente
- **Commit:** el de «Observación 23.4: Herramientas como pestaña de Almacén con portada de tarjetas (MV-203)»

### MV-205 · 2026-12-15 · Órdenes de compra con versiones

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-23, punto 6) «se tiene que editar y esperar aprobación, o sea el cambio se debe
  hacer rápido pero la aprobación debe hacerse». A las preguntas del agente sobre lo «por confirmar»: si la versión
  nueva puede bajar de lo ya recibido, «No puede bajar»; si cambiar solo la fecha pide una aprobación más liviana,
  «Misma aprobación»; cómo se avisa al proveedor, «Botón para enviarla».
- **Decisión:** modificar una orden aprobada (o recibida en parte) crea la versión siguiente en borrador con los datos
  de la vigente; el número no cambia (OC-2026-0050, versión 2) y la anterior no se edita. La vigente sigue mandando
  (recepciones, comprometido, lo que tiene el proveedor) hasta que la nueva se apruebe; al aprobarse, la nueva queda
  vigente, la anterior «reemplazada» y el comprometido de cada partida pasa al monto de la nueva (por la diferencia de
  cada línea, con el servicio de imputaciones, como MV-197 con las adendas). Toda versión pasa por la misma aprobación
  con su firmante según el monto (MV-145), aunque solo cambie la fecha; se puede observar (vuelve a borrador). Ninguna
  versión deja una línea por debajo de lo ya recibido ni quita una línea con recepciones: se rechaza al guardar y al
  aprobar, con el mensaje «"…" no puede bajar a 10: ya se recibieron 12.». La versión vigente muestra «Enviar al
  proveedor»: abre el correo del proveedor con el asunto, el total y el enlace de la versión, y queda anotado en la
  ficha y en la historia; nada se envía solo. La ficha de la orden pasa a ser la ficha de una versión, con
  «Comparar con la versión anterior» (lienzo `OrdenFicha.dc.html`), sus firmas, «Observar» y «Aprobar versión N».
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 23.6: órdenes de compra con versiones (MV-205)»

### MV-202 · 2026-12-15 · Campañas con periodo común, Canales que nunca queda vacía y Volver a vender con sus clientes

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-23, punto 3) en Canales «no ve nada»; «un solo selector de periodo "Este mes ·
  Trimestre · Año" que vale para las tres (por defecto Trimestre; queda en la dirección)»; Canales «en lista para
  comparar (no tarjetas)» y «nunca queda vacía»; Volver a vender con «tres tarjetas».
- **Decisión:** cabecera común de las tres vistas: cambio de vista segmentado con su cantidad, un solo periodo (por
  defecto Trimestre, en la dirección) y «+ Nueva campaña». Campañas: cinco cifras del periodo (invertido contra
  presupuestado, contactos y costo por contacto, oportunidades y %, ganado y en cuántos proyectos, retorno con lo
  esperado) y las tarjetas de MV-201 en dos columnas, cuatro por página (MV-191); la planificada dice «sin gasto ·
  todavía no empieza». Canales en lista: cuatro cifras (contactos y canales, calificados y %, el que trae más con sus
  ganados, el que rinde más en verde); una fila por canal con ícono, nombre y nota, barra en capas contactos →
  calificados → ganados en tres turquesas, ganado, gastado y costo por contacto, retorno en pastilla verde, coral o gris
  «sin gasto»; orden por contactos (se mantiene el selector); clic, Mis oportunidades con ese canal; al pie «Sin
  contactos en el trimestre: …». Si el periodo no tiene contactos se muestra el siguiente más amplio que tenga (mes →
  trimestre → año) con la franja «Este mes todavía no entró nadie por ningún canal, así que se muestra el trimestre» y
  «Ver solo este mes». Volver a vender: tres tarjetas con la oferta, el título, la cantidad y «podrían ser S/ …», los
  tres primeros clientes con su motivo y monto, «Ver los N ›» (ventana al centro) y «Crear campaña con estos».
  Causa verificada de Canales vacío: la vista arrancaba en «Este mes» y la demo había sembrado todos sus contactos en
  noviembre (el seeder los ponía «desde el 1 del mes en curso» al correr); en diciembre el mes no tenía ninguno y la
  pantalla quedaba vacía sin decir por qué. Ahora el periodo por defecto es el trimestre, la vista se amplía sola y la
  demo deja los contactos el mes pasado y ninguno en el mes en curso. Reemplaza de MV-098 la tarjeta por canal y su
  periodo propio por defecto «mes» (lo demás de MV-098 sigue).
- **Alcance:** ficha
- **Estado:** vigente en parte (MV-207 reemplaza la cabecera común, las cinco cifras y las dos columnas)
- **Commit:** el de «Observación 23.3: cabecera común con periodo, Canales en lista que nunca queda vacía y Volver a vender con sus clientes (MV-202)»

### MV-200 · 2026-12-15 · Un solo árbol Línea › Familia › Subfamilia: el producto conectado a su línea de solución

- **Ficha:** `fichas/r1-familias-catalogo.md` (v3); también `t1-catalogo.md` (v4), `r1-lineas-solucion.md` (v2) y
  `op-techquk.md` (v4)
- **Dijo Sebastián:** (observaciones-23, punto 1) «el producto DEBE estar conectado a su línea de solución»; «¿no es
  confuso tener dos etiquetas?»; decidido punto por punto (D1 a D7 y dónde se crean las líneas).
- **Decisión:** D1, una sola línea por producto, la de su «casa»; la línea de una venta la pone la oportunidad. D3, un
  solo árbol Línea › Familia › Subfamilia: la familia de primer nivel cuelga de una línea, el producto elige su lugar
  en el árbol y la línea sale de ahí (sale el selector suelto «Línea de solución»; el selector «Familia» muestra
  «Línea › Familia › Subfamilia»). D2, línea y familia obligatorias en el producto, siempre la de su familia (la guarda
  el servicio; «Cambiar de línea» una familia actualiza sus ítems en la misma operación); rama fija «Otra › General»;
  una línea desactivada no se ofrece para lo nuevo y lo que ya la tiene la conserva con «(desactivada)». Las líneas se
  crean solo en Listas › Líneas de solución; «+ Nueva familia» pide la línea (solo activas) con el enlace «¿No está la
  línea? Créala en Listas ›». La portada del Catálogo agrupa las tarjetas bajo su línea con su ícono y filtra por
  línea; la ventana de la familia muestra su línea. D4, una cotización mezcla líneas sin bloqueo: composición por línea
  en su ficha y sección «Por línea de producto» en Así va Techquk (margen por línea y mezcla de lo vendido, con «De
  dónde sale» y el selector de año). D5, cada renglón guarda su línea como foto; libres y del presupuesto toman la de
  la oportunidad y se pueden cambiar. D6, margen objetivo y mínimo opcionales por línea (0 a 99.99) en Listas; la
  cotización usa los de la línea de su oportunidad y un ítem nuevo el objetivo de la suya; si no hay, el global (25 % y
  22 %); los números reales siguen pendientes de Gerencia Comercial. D7, la lista de líneas es la de 22.3. C4: el
  resumen suma línea y familia; `buscar()` suma «línea preferida» (ordena sin excluir). Las pruebas que pide el punto
  no se escriben aquí (modo rápido): se verificó con chequeos artisan y quedan listadas en la ficha para el repo
  original.
- **Alcance:** cruza módulos (Catálogo, Listas/Núcleo, Cotizaciones, Oportunidades por la línea, Así va Techquk; costura C4)
- **Estado:** vigente
- **Commit:** el de «Observación 23.1: catálogo en un solo árbol Línea › Familia › Subfamilia, con la línea en cada renglón de la cotización (MV-200)»

### MV-206 · 2026-12-15 · Requerimientos y Órdenes: dos portadas con filtros a la izquierda y la ficha del requerimiento

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-23, punto 7) «los requerimientos pertenecen a un cierto proyecto generalmente… un
  requerimiento involucre varios productos o cosas pero se haga poco a poco, al final quedarían varios [órdenes], pero
  que se puedan unir»; eligió **verlas juntas** (no fusionarlas) y «que haya filtros… en la izquierda vertical…
  enlazados a un proyecto». Regla: cosas físicas con tarjetas y foto; documentos con versiones con carpetas y versiones.
- **Decisión:** dos portadas, cada una con su pregunta. **Requerimientos** (qué pidió la obra y cuánto falta): filtros
  a la izquierda (Proyecto primero, con «Gasto directo»; estado; avance; proveedor; avisos), y cada requerimiento como
  carpeta con sus órdenes en chips (número, versión, proveedor, estado; abren la orden) y el resumen por producto
  sumando todas sus órdenes (pedido, ordenado, recibido, falta, barra) con avisos por línea («Sin orden todavía»,
  «Faltan ordenar N», «Subió de 20 a 24 en la versión 2», entrega vencida). **Ficha del requerimiento**: cabecera con
  proyecto, quién pidió, para cuándo, quién aprobó y cuatro cifras (ordenado %, recibido %, órdenes, estimado frente a
  ordenado); «Despachar a obra» y «Ordenar lo que falta (N)»; Productos; Sus órdenes; a la derecha «Cómo queda cada
  partida», cuadros comparativos e historia. **Órdenes** (qué le pedimos a cada proveedor y en qué va): filtros
  (Proyecto, Estado con su cantidad, Proveedor, avisos, «Solo mías»), buscador y lista con orden y versión, proveedor y
  requerimiento, estado, total, entrega (vencida en ámbar) y recibido. La ficha de la versión es la de MV-205.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 23.7: Requerimientos y Órdenes como portadas con filtros y la ficha del requerimiento (MV-206)»

### MV-207 · 2026-12-16 · Campañas con la forma de las demás portadas: todo el control a la izquierda

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-24, punto 1) «la parte de campañas en el módulo conseguir negocio no me gusta
  como se ve hoy, no necesariamente solo por las tarjetas, un poco sí, pero en general no me gusta»; vista la
  propuesta: «ya, ese me gusta».
- **Decisión:** columna izquierda con la vista (Campañas, Canales, Volver a vender, cada una con su ícono y cantidad;
  la elegida en el morado del CRM), el periodo (Este mes · Trimestre · Año, por defecto Trimestre, para las tres) y,
  en Campañas, los filtros Estado, Resultado (Valió la pena, Todavía no vuelve, Con contactos sin atender) y Tipo. Una
  sola franja de resumen: el retorno en grande (verde desde 1×, coral si menos) con su frase, e Invertido, Contactos,
  Oportunidades y Ganado en chico, cada una con su «De dónde sale». Buscador y orden (Más recientes, Mejor retorno,
  Más contactos). Tarjetas de tres en fila con el veredicto, el embudo como una barra, invertido y ganado, y los
  avisos con un punto. Canales y Volver a vender toman la misma forma. Reemplaza la cabecera común y las cinco cifras
  de MV-202 y la forma de la tarjeta de MV-201.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.1: Campañas con vista, periodo y filtros a la izquierda, una sola franja de
  resumen y tarjetas de tres en fila (MV-207)»

### MV-208 · 2026-12-16 · El ícono de Recursos humanos: un hombre y una mujer, uno al lado del otro

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-24, punto 2) «el icono de recursos humanos que sea un hombre y una mujer uno al
  lado del otro»; sobre la primera propuesta, «la primera pero con más estilo, parece dibujo de niño»; después, «algo
  más de realismo»; eligió «la R1».
- **Decisión:** el proceso Recursos humanos usa el ícono propio `tq-hombre-mujer` (opción R1, línea con detalle: él
  delante con saco y corbata, ella un paso atrás con melena y flequillo), en `currentColor` y en su cuadrícula de 48 ×
  48, en el inicio, la barra lateral y todo lugar donde el proceso muestra su ícono. Reemplaza la carita sonriente.
  Ninguna otra pantalla usa ese dibujo.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.2: Recursos humanos con su ícono propio, un hombre y una mujer (MV-208)»

### MV-209 · 2026-12-16 · Acuerdos de precio con la forma de las demás portadas: filtros, franja y tarjetas

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 3) «en los acuerdos de precios es un submódulo de abastecer, ¿qué
  propuesta me das?»; vista la propuesta, «sí».
- **Decisión:** columna de filtros a la izquierda (Estado con su cantidad, Proveedor, Línea de solución, Avisos:
  Vencen en 30 días y Sin usar), buscador y orden (Vencen primero, por defecto; Más usados), una franja de resumen y
  una tarjeta por acuerdo, de tres en fila: ítem y proveedor, estado en pastilla, precio pactado en grande con su
  unidad, vigencia como barra con lo que queda, cuánto se usó, y los botones Renovar (vence pronto o venció: abre
  «Nuevo acuerdo» con el mismo proveedor, ítem y precio, desde el día siguiente) y Terminar. Lo que hace un acuerdo no
  cambia. El ahorro frente al precio promedio, que Sebastián también aprobó, se registra aparte cuando confirme de qué
  sale ese promedio. Reemplaza la tabla de MV-109.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.3: Acuerdos de precio con filtros a la izquierda, franja de resumen y tarjetas con
  Renovar y Terminar (MV-209)»

### MV-210 · 2026-12-16 · Íconos propios para Acuerdos de precio y Subcontratos; Contratos se queda

- **Ficha:** `fichas/t3-compras.md` y `fichas/t4-valorizaciones.md`
- **Dijo Sebastián:** (observaciones-24, punto 4) «el icono de acuerdos de precios con contratos es el mismo»; primero
  «debemos cambiar el de contratos», luego «mejor cambiemos el de acuerdos de precio»; «ya usa ese ícono» (la P1). Y
  «para subcontratos utiliza otro, tipo una carta con los 3 dobleces en las esquinas y su pin en la izquierda arriba»;
  «la s2».
- **Decisión:** Acuerdos de precio usa `tq-etiqueta-check` (P1: la etiqueta de precio con un check) y Subcontratos
  `tq-hoja-tachuela` (S2: la hoja con tres esquinas dobladas, dos líneas de texto y una tachuela inclinada arriba a la
  izquierda), en su caja, su pantalla y el buscador. Contratos conserva el documento con check. Son dibujos propios en
  `currentColor`.
- **Alcance:** cruza módulos (Compras y Valorizaciones)
- **Estado:** vigente
- **Commit:** el de «Observación 24.4: íconos propios para Acuerdos de precio y Subcontratos (MV-210)»

### MV-211 · 2026-12-16 · Herramientas: las tarjetas se centran en su fila, en vertical y en horizontal

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 5) «para este caso haz que las tarjetas más angostas se coloquen en
  medio»; al confirmar: «claro, porque manejas tipo filas y columnas, que se centren en forma vertical y horizontal,
  eso».
- **Decisión:** en cada fila de Almacén › Herramientas las tarjetas más bajas se centran en vertical frente a la más
  alta (la de foto), y la fila que no se llena queda centrada en el ancho. No se estiran: conservan su alto natural y
  el ancho de su columna.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.5: en Herramientas cada fila centra sus tarjetas, en vertical y en horizontal
  (MV-211)»

### MV-212 · 2026-12-16 · Un requerimiento puede pedir para varios proyectos: el proyecto va en cada línea

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 6) preguntó si un requerimiento podría involucrar uno o más proyectos
  y, entre seguir igual o llevar el proyecto a cada línea, eligió: «debería manejarse así, porque así se suele hacer»
  · «la 2».
- **Decisión:** el proyecto pasa de la cabecera a cada línea del requerimiento. Al crear se elige un proyecto por
  defecto (o ninguno: gasto directo) y cada línea puede cambiarlo; su imputación ofrece solo las partidas de su
  proyecto, o el centro de costo si no tiene. La cabecera dice los proyectos que toca; «Cómo queda cada partida» los
  agrupa; en la portada el requerimiento sale en la carpeta de cada proyecto contando solo sus líneas, con «también
  para …». Una orden que mezcla proyectos queda sin proyecto y cada línea con su partida.
- **Alcance:** cruza módulos (Almacén, Tableros, Mien y Buscador leen el proyecto de las líneas)
- **Estado:** vigente
- **Commit:** el de «Observación 24.6: un requerimiento puede pedir para varios proyectos, con el proyecto en cada
  línea (MV-212)»

### MV-213 · 2026-12-16 · El sistema sugiere los requerimientos, donde se piden

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 7) «quiero que el sistema recomiende los requerimientos»; vista la
  propuesta: «ya, sí me vacila».
- **Decisión:** al elegir un proyecto en Requerimientos sale arriba «El sistema sugiere pedir · esta semana y la
  próxima»: una fila por material del presupuesto que falta pedir (mismo cálculo del plan de compras), con su motivo;
  casillas, «Ahora no» y «Crear requerimiento con estos (N)», que abre el formulario ya lleno. Lo que hay en el
  Central se despacha, no se compra. Mien avisa los materiales por pedir esta semana. El sistema sugiere y una persona
  arma y envía: nunca se crea ni se envía solo.
- **Alcance:** ficha (y un tipo de pendiente nuevo en Mien)
- **Estado:** vigente
- **Commit:** el de «Observación 24.7: en Requerimientos el sistema sugiere qué pedir esta semana y la próxima, y
  avisa en Mien (MV-213)»

### MV-214 · 2026-12-16 · Almacén › Stock con el mismo armazón que las demás portadas, en lista

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 8) «ahora el submódulo almacén, hay que darle estilo, ¿será copiar
  alguno de los ya hechos? me refiero a la vista stock»; vista la propuesta: «me gusta».
- **Decisión:** Stock lleva los filtros a la izquierda (Almacén primero, Avisos, Línea de solución, Tipo), una franja
  de resumen, buscador también por serie, orden y una fila por ítem con su barra de libre y reservado. Arriba, Recibir
  (principal), Despachar a obra y «Más acciones» con el resto. Reemplaza las fichas de almacén, los nueve botones y la
  tabla de MV-108; las operaciones no cambian.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.8: Almacén › Stock en lista, con filtros a la izquierda, franja de resumen y Más
  acciones (MV-214)»

### MV-215 · 2026-12-16 · Almacén › Movimientos: la bitácora de todo lo que entra y sale

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 9) «¿qué vería en movimientos?»; vista la propuesta: «me gusta».
- **Decisión:** Almacén gana una tercera pestaña, Movimientos: todo lo que entra y sale de todos los almacenes,
  agrupado por día, con hora, tipo, de dónde a dónde, cantidad con signo, documento que lo originó (con enlace), quién
  y valor. Filtros por periodo, tipo, almacén, proyecto y quién; una franja con lo que entró, salió a obras, volvió y
  se ajustó; buscador y Exportar. Solo se mira: las operaciones siguen en los botones de arriba.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.9: Almacén › Movimientos, la bitácora de todo lo que entra y sale (MV-215)»

### MV-216 · 2026-12-16 · Acuerdos de precio: cuánto se ahorra, frente al promedio de compra sin acuerdo

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 3) vista la propuesta, «sí», incluido el ahorro. Preguntado de qué sale
  el precio promedio, eligió: «Órdenes sin acuerdo, 12 meses».
- **Decisión:** El precio pactado se compara con lo que se pagó por ese ítem en las órdenes sin acuerdo de los últimos
  12 meses; si no hay, con el promedio de sus ofertas; si tampoco, no se muestra ahorro. La franja muestra en grande y
  en verde lo ahorrado este año, «Comprado con acuerdos» pasa a cifra chica, cada tarjeta dice cuánto menos es que el
  promedio (o que no está ahorrando) y se puede ordenar por «Más ahorro». Completa MV-209.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.3: Acuerdos de precio dice cuánto se ahorra frente al precio promedio de compra
  (MV-216)»

### MV-217 · 2026-12-16 · Plan de compras sigue, sin caja propia en el inicio

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 7) preguntado qué hacer con la pantalla ahora que Requerimientos
  sugiere qué pedir, eligió: «Sigue, sin caja en el inicio».
- **Decisión:** La pantalla se conserva con su plan semana a semana, pero deja de ser una caja del inicio y una
  pestaña de Abastecer. Se abre desde «Ver el plan de compras completo ›» en las sugerencias de Requerimientos y desde
  la ficha del proyecto (Más › Plan de compras); por dentro cuenta como parte de Requerimientos. Cambia en parte
  MV-109.
- **Alcance:** cruza módulos (navegación de Abastecer)
- **Estado:** vigente
- **Commit:** el de «Observación 24.7: Plan de compras sigue, sin caja propia; y un requerimiento de varios proyectos
  lleva una sola aprobación (MV-217 y MV-218)»

### MV-218 · 2026-12-16 · Un requerimiento de varios proyectos se aprueba una sola vez

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-24, punto 6) preguntado si cada proyecto aprueba lo suyo, eligió: «Una sola
  aprobación».
- **Decisión:** El requerimiento entero se aprueba de una vez, aunque tenga líneas de varios proyectos. Confirma lo
  que ya hacía MV-212.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 24.7: Plan de compras sigue, sin caja propia; y un requerimiento de varios proyectos
  lleva una sola aprobación (MV-217 y MV-218)»

### MV-219 · 2026-12-16 · Un solo techo: filtros, buscador y botones a la misma altura

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 4, con una captura de Requerimientos) «no hagas eso, procura que se
  maneje solo una línea: el botón Nuevo requerimiento debería ir a la misma altura del buscador y del filtro, un
  solo techo… aplícalo para todo».
- **Decisión:** En toda portada o lista, la columna de filtros, el buscador y los botones empiezan a la misma
  altura. Los botones van a la derecha del buscador, de su mismo alto (44 px): el principal relleno, los demás en
  contorno y lo que no cabe en un menú «⋯». Las fichas no cambian.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 25.4: un solo techo en todas las portadas y listas, sin textos bajo el título
  (MV-219 y MV-220)»

### MV-220 · 2026-12-16 · Sin textos bajo el título en portadas y listas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 4) «y quita esos textos que pusiste, eso no».
- **Decisión:** En portadas y listas no va ninguna frase ni cuenta bajo el título; si la cifra importa, va en un
  filtro, una cifra o el botón. Se quedan las líneas con datos del registro en las fichas, el saludo del Inicio y el
  rol y la fecha de Mi tablero. Completa MV-039.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 25.4: un solo techo en todas las portadas y listas, sin textos bajo el título
  (MV-219 y MV-220)»

### MV-221 · 2026-12-16 · Página fija en todo el sistema: 9 tarjetas o 20 filas

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 2) «en oportunidades, la lista hacia abajo de las tarjetas de las
  oportunidades es muy larga, acórtala; hay que tener un largo predeterminado para todos».
- **Decisión:** Toda lista de tarjetas muestra 9 por página y toda lista en filas, 20, con el mismo pie. El número
  vive en un solo lugar y ninguna pantalla pone el suyo. En Oportunidades, las tarjetas «Por calificar» cuentan
  dentro de las 9. Cambia el tamaño de página de MV-191; el resto de MV-191 sigue.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 25.2: página fija en todo el sistema, 9 tarjetas o 20 filas (MV-221)»

### MV-222 · 2026-12-16 · Al bajar, la barra del proceso se encoge y queda pegada arriba

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 1) «quiero que, por ejemplo, estoy en un módulo, cuando baje y se
  oculten los íconos de los submódulos de la parte superior, quiero que se quede un remanente, pero solo el nombre»;
  «pero que tenga ese resaltado, o sea, es eso: que cuando baje, la caja solo muestre los nombres y todo lo demás
  sigue».
- **Decisión:** En toda pantalla de un proceso, cuando la barra de cajas sale de la vista, las mismas cajas se
  encogen y quedan pegadas bajo la barra superior: pierden solo el ícono y conservan orden, nombre completo, borde y
  resaltado. Al subir, vuelven a su tamaño. El contenido no se mueve.
- **Alcance:** cruza módulos
- **Estado:** reemplazada por MV-237 (la encogida ya no es una franja pegada: sube a la cabecera)
- **Commit:** el de «Observación 25.1: al bajar, la barra del proceso se encoge y queda pegada arriba, solo con los
  nombres (MV-222)»

### MV-223 · 2026-12-16 · La caja «Campañas» pasa a llamarse «Marketing»

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-25, punto 3) preguntado «el submódulo se llama Campañas y su primera vista
  también, ¿qué cambiamos?», eligió la opción recomendada: «Marketing».
- **Decisión:** El submódulo de Conseguir el negocio se llama Marketing en todo lo que se ve: caja del inicio, barra
  del proceso, título, pestaña del navegador, «De dónde sale» y origen en Mien y avisos. Adentro siguen Campañas ·
  Canales · Volver a vender, y cada campaña se sigue llamando campaña. La dirección, los permisos y el módulo del
  código no cambian.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.3: Campañas pasa a llamarse Marketing, en turquesa y con la paleta más calmada
  (MV-223 y MV-224)»

### MV-224 · 2026-12-16 · Marketing en el color de su franja y con la paleta más calmada

- **Ficha:** `fichas/t1-campanias.md`
- **Dijo Sebastián:** (observaciones-25, punto 3) «¿esta paleta de colores está bien?» y «te lo digo porque el color
  de ese módulo es turquesa».
- **Decisión:** Todo lo que iba en morado va en el turquesa de la franja, también en Oportunidades y Convocatorias.
  El verde queda solo para el resultado («En curso» va en turquesa suave); el veredicto, casi blanco con el número
  en color y la frase en gris oscuro; un solo aviso de «se pasó del presupuesto», al pie. Tarjetas de tres en fila.
  Aplica MV-160 y cambia en parte MV-207.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.3: Campañas pasa a llamarse Marketing, en turquesa y con la paleta más calmada
  (MV-223 y MV-224)»

### MV-225 · 2026-12-16 · Las líneas de solución, en un solo lugar de Listas

- **Ficha:** `fichas/r1-lineas-solucion.md`
- **Dijo Sebastián:** (observaciones-25, punto 6) «las líneas de solución aparecen dos veces en Directorio… eso no
  debe ser así»; preguntado dónde deben ir, eligió «Listas › pestaña Catálogos».
- **Decisión:** Se quita su pestaña aparte: las líneas son una caja más de Listas, en «Proyectos y obras», que abre
  su pantalla de tarjetas con ícono. Categorías de herramienta, igual. Cambia en parte MV-195 y MV-204 (dónde se
  entra, no la pantalla).
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observaciones 25.6 y 25.7: Listas en una sola cuadrícula, con motivos y líneas de solución como
  cajas (MV-225 a MV-227)»

### MV-226 · 2026-12-16 · Listas en una sola cuadrícula, sin columna izquierda

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 7, con una captura) ese menú «debería ir horizontal arriba, porque
  son dos»; preguntado, eligió la opción recomendada: todo en una sola cuadrícula.
- **Decisión:** Directorio › Listas es una sola pantalla: el buscador y todas las cajas por tema con su cantidad.
  Los motivos son un grupo con una caja por cada lista que declara el código; su tabla se abre en el panel con las
  mismas operaciones y «Otro» no se desactiva. El buscador encuentra cualquier lista sin acentos ni mayúsculas.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observaciones 25.6 y 25.7: Listas en una sola cuadrícula, con motivos y líneas de solución como
  cajas (MV-225 a MV-227)»

### MV-227 · 2026-12-16 · Las listas de Cobranza nacen en Listas

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 7, y el lienzo que vio) «Las listas nuevas de Cobranzas (tipos de
  gestión y motivos de no pago) nacen aquí, en el grupo que corresponda».
- **Decisión:** Tipos de gestión y Motivos de no pago son dos listas del grupo «Cobranza» de Directorio › Listas. La
  gestión de una factura toma su tipo de la primera y puede decir por qué no pagan con la segunda.
- **Alcance:** cruza módulos (Finanzas usa listas del núcleo)
- **Estado:** vigente
- **Commit:** el de «Observaciones 25.6 y 25.7: Listas en una sola cuadrícula, con motivos y líneas de solución como
  cajas (MV-225 a MV-227)»

### MV-228 · 2026-12-16 · El catálogo de productos vive solo en Almacén

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-25, punto 8) crear productos «me parece más natural hacerlo desde almacén»,
  pero «tener un catálogo de productos y almacén confunde como fuente de información»; preguntado dónde vive la
  lista única, eligió «solo en Almacén».
- **Decisión:** Directorio pierde la caja «Catálogo de productos» (queda Personas y empresas · Listas · Organigrama)
  y Almacén › Stock pasa a Almacén › Productos: todos los productos, con stock o sin él, y los servicios. Reemplaza
  dónde se ve el catálogo (MV-193 y la portada de MV-200) y la pestaña «Stock» de MV-214; las familias, la línea y
  los precios siguen con sus reglas. Quien solo ve el catálogo entra igual, sin los botones de mover stock.
- **Alcance:** cruza módulos (catálogo, almacén, cotizaciones, compras)
- **Estado:** vigente
- **Commit:** el de «Observación 25.8: una sola fuente de productos, Almacén › Productos, con su ficha única y el
  alta corta (MV-228 a MV-230)»

### MV-229 · 2026-12-16 · Una sola ficha por producto

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-25, punto 8, con la opción recomendada que aceptó) «Una sola ficha por
  producto, con lo que hoy está repartido»; «Lo que se edita se edita ahí; Recibir, Despachar y los demás solo
  mueven cantidades».
- **Decisión:** La ficha junta lo que es el producto (nombre, familia, línea, unidad, ficha técnica, foto, precio de
  referencia), cuánto hay en cada almacén y su kardex. Se edita ahí.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 25.8: una sola fuente de productos, Almacén › Productos, con su ficha única y el
  alta corta (MV-228 a MV-230)»

### MV-230 · 2026-12-16 · «+ Nuevo producto» corto, desde donde haga falta, con parecidos

- **Ficha:** `fichas/t3-compras.md`
- **Dijo Sebastián:** (observaciones-25, punto 8, con la opción recomendada que aceptó) «el mismo formulario corto
  (nombre, familia, unidad) desde Recibir, el requerimiento, la orden y la cotización, sin salir de la pantalla.
  Antes de crear, el sistema muestra los parecidos («¿es este?») para que no nazcan duplicados».
- **Decisión:** Un solo formulario corto en Almacén › Productos, al recibir, en el requerimiento, en la orden y en
  la cotización. Si hay parecidos, hay que elegir uno o decir que es otro antes de crear.
- **Alcance:** cruza módulos
- **Estado:** vigente
- **Commit:** el de «Observación 25.8: una sola fuente de productos, Almacén › Productos, con su ficha única y el
  alta corta (MV-228 a MV-230)»

### MV-231 · 2026-12-17 · Cobranzas por cliente, no por factura

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 9, lienzos `cobranzas/Cobranzas.dc.html` y
  `cobranzas/FichaCliente.dc.html`) «quiero que esta parte sea de lo mejor que hay en el sistema en el sentido de
  UI, y sobre todo que abarque todos los procesos que se manejan en Techquk y más aún para entidades privadas,
  públicas, etc.»; tarjetas por cliente, no por factura; quitó la barra de antigüedad de la tarjeta («confundía con
  la tira»).
- **Decisión:** La portada de Cobranzas es una tarjeta por cliente (3 por fila, página de 9): nombre que abre su
  ficha, una línea (cuántas facturas, contrato, crédito o consorcio), etiqueta del tipo (Entidad pública, Privado,
  Consorcio), lo que debe y los días de la más antigua (coral si venció); sin barra de antigüedad en la tarjeta.
  Botones Registrar gestión y Estado de cuenta. La lista de facturas por cobrar deja de ser la portada; la ficha de
  cada factura sigue igual.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.9: Cobranzas por cliente, con la tira de fases, el siguiente paso y la ficha del
  cliente (MV-231 a MV-236)»

### MV-232 · 2026-12-17 · Vistas Por cliente · Por etapa en caja vertical, con los filtros debajo

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 9, lienzos `cobranzas/Cobranzas.dc.html` y
  `cobranzas/FichaCliente.dc.html`) probó el interruptor arriba y dijo «como antes está mejor».
- **Decisión:** A la izquierda la caja de vistas vertical (Por cliente · Por etapa) y debajo los filtros: Tipo de
  cliente (Todos, Entidad pública, Privado, Consorcio), Antigüedad (Toda la deuda, 0–30, 31–60, 61–90, Más de 90),
  Gestión (Sin gestionar, Con promesa de pago, Promesa incumplida, Trabado por un requisito) y Moneda. Arriba, un
  solo techo: buscador (cliente, factura o expediente SIAF), «Enviar estados de cuenta» y «+ Registrar cobro». Por
  etapa: cinco columnas (Por entregar la factura, En trámite en la entidad, Por vencer, Con promesa, Vencido o
  trabado) con su cantidad, su total y una tarjeta chica por cliente.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.9: Cobranzas por cliente, con la tira de fases, el siguiente paso y la ficha del
  cliente (MV-231 a MV-236)»

### MV-233 · 2026-12-17 · El ámbar solo dice «atención, se está demorando»

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 9, lienzos `cobranzas/Cobranzas.dc.html` y
  `cobranzas/FichaCliente.dc.html`) preguntó qué significaba el ámbar de la barra de antigüedad; quedó solo para
  «atención».
- **Decisión:** La barra de antigüedad va sin ámbar: 0–30 turquesa claro, 31–60 turquesa medio, 61–90 turquesa
  oscuro, más de 90 coral; cada tramo filtra al tocarlo. El siguiente paso lleva su color: verde (el dinero ya
  viene), ámbar (atención: se está demorando), coral (trabado o promesa incumplida), turquesa (promesa o paso al
  día), gris (todavía no vence).
- **Alcance:** cruza módulos (regla de color)
- **Estado:** vigente
- **Commit:** el de «Observación 25.9: Cobranzas por cliente, con la tira de fases, el siguiente paso y la ficha del
  cliente (MV-231 a MV-236)»

### MV-234 · 2026-12-17 · La tira de 5 fases en la entidad, con la fase en curso parpadeando

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 9, lienzos `cobranzas/Cobranzas.dc.html` y
  `cobranzas/FichaCliente.dc.html`) «lo que ya se hizo el azul claro… lo que se está haciendo ese azul intenso pero
  que parpadee, como que está en ejecución»; los cinco nombres no caben.
- **Decisión:** En entidades públicas y consorcios, la tarjeta lleva la tira Conformidad · Factura entregada ·
  Devengado · Girado · Pagado: lo hecho en turquesa claro, la fase en ejecución en turquesa intenso que parpadea
  suave (quieta si el equipo pide menos movimiento), lo que falta en gris. Debajo solo el nombre de la fase en curso
  y «paso N de 5». Con varias facturas: «La más antigua · en curso: X» y una línea «+ N facturas: …» con dónde van
  las demás.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.9: Cobranzas por cliente, con la tira de fases, el siguiente paso y la ficha del
  cliente (MV-231 a MV-236)»

### MV-235 · 2026-12-17 · La ficha del cliente en Cobranzas

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 9, lienzos `cobranzas/Cobranzas.dc.html` y
  `cobranzas/FichaCliente.dc.html`) desde el nombre del cliente: sus facturas, el expediente, los requisitos, de lo
  facturado a lo que llega y las gestiones.
- **Decisión:** Miga hasta Cobranzas; nombre, tipo, RUC, si es agente de retención y el contacto; cifras Nos debe ·
  Llegará a la cuenta · Cobrado este año · Paga en promedio en N días. Facturas por cobrar desplegables: fases con
  su fecha («en curso» la que parpadea), expediente SIAF con «Consultar en el MEF», requisitos entregados o que
  faltan y «De lo facturado a lo que llega». A la derecha, Registrar gestión y la línea de tiempo de gestiones con
  los cambios de fase.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.9: Cobranzas por cliente, con la tira de fases, el siguiente paso y la ficha del
  cliente (MV-231 a MV-236)»

### MV-236 · 2026-12-17 · Registrar gestión con las dos listas y «+ Otra» sin salir

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-25, punto 9, lienzos `cobranzas/Cobranzas.dc.html` y
  `cobranzas/FichaCliente.dc.html`) «que [la tesorera] pueda agregar razones o acciones y que eso esté en una
  lista».
- **Decisión:** Registrar gestión muestra los Tipos de gestión (Llamada, Correo, Visita, Promesa de pago, Reclamo) y
  los Motivos de no pago (Trámite interno de la entidad, Falta un requisito, Sin presupuesto o sin saldo, Cambio de
  funcionario, Factura observada, Problema de liquidez) como botones de un toque; al final de cada una «+ Otra» / «+
  Otro motivo» agrega a la lista (Directorio › Listas › Cobranza) sin salir. Si es promesa de pago la fecha dice
  «Prometió pagar el»; si no, «Próximo paso el». El motivo queda guardado en cada gestión.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Observación 25.9: Cobranzas por cliente, con la tira de fases, el siguiente paso y la ficha del
  cliente (MV-231 a MV-236)»

### MV-237 · 2026-12-17 · Al bajar, los submódulos suben a la fila de la cabecera, a la altura del logo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 10, lienzo `barra-proceso/BarraEnCabecera.dc.html`) «me gusta que los
  submódulos se achaten quitando los logos cuando baje, pero que se pongan arriba del todo, a la misma altura del
  logo… me refiero a todo el sistema»; con el lienzo: «sí es eso, allí acomoda para que no se superponga al buscador
  o los demás».
- **Decisión:** Reemplaza la franja pegada de MV-222. Al bajar, las cajas encogidas (solo el nombre, la actual
  resaltada) pasan a la fila de la cabecera entre el logo y el buscador; la cabecera queda fija con su sombra; clic
  en un nombre va a ese submódulo. Al volver arriba vuelven las cajas grandes. Nunca se superponen con el logo, el
  buscador, la campana ni el avatar: si no caben, a) el buscador queda en la lupa con «Ctrl K», b) los nombres pasan
  a dos líneas (alto fijo, letra de 11 px), c) quedan la actual y las vecinas que entren y el resto va a «Más ▾». En
  todos los procesos; en el celular la fila se desliza de lado.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 25.10: al bajar, los submódulos encogidos suben a la cabecera, entre el logo y el
  buscador (MV-237)»

### MV-238 · 2026-12-17 · Toda la tarjeta abre lo suyo; la ficha lleva «‹ Volver a <portada>»

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 11, lienzos `cobranzas/`) «cualquier clic sobre la tarjeta debe
  redirigirte, y cuando esté ya en esa pestaña debe haber una forma intuitiva de volver»; y: «no todas las tarjetas
  abren una página… algunas abren una ventana al centro».
- **Decisión:** En todo el sistema, toda la tarjeta (o fila) abre lo suyo, no solo el nombre: al pasar el mouse se
  levanta un poco, el borde toma el color del área y el cursor es la mano; los botones de adentro hacen lo suyo y no
  la abren; Ctrl+clic abre en otra pestaña. Si abre una ficha: en la misma pestaña, con «‹ Volver a <portada>»
  arriba a la izquierda antes del título, que regresa a la portada con los mismos filtros, página y lugar (la flecha
  atrás del navegador hace lo mismo). Si abre una ventana al centro: sin «Volver»; se cierra con X, Esc o clic
  afuera.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 25.11: toda la tarjeta abre lo suyo y la ficha lleva «‹ Volver a …» con los filtros
  (MV-238)»

### MV-239 · 2026-12-17 · Ctrl + clic en un filtro alterna solo esa opción, como los segmentadores de Excel y Power BI

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-25, punto 12) «presionando Control más clic, si es la primera vez y ninguna otra
  opción está marcada, que no se marque lo que presionaste pero sí las otras; y si ya están seleccionadas otras
  opciones, que solamente desmarque la opción seleccionada»; y: «ese mecanismo ya es conocido, ese es el que quiero».
- **Decisión:** En todo filtro de varias opciones del sistema (las casillas de la columna izquierda), Ctrl + clic
  (Cmd en Mac) alterna solo esa opción entendiendo que nada marcado es «todas»: con nada marcado, quedan todas menos
  esa; con algo marcado, la quita si está y la pone si no está. El clic normal no cambia. Al pasar el mouse, el aviso
  «Ctrl + clic: todas menos esta»; si quedan todas menos una, el grupo lo dice («Todas menos Cámaras») con su
  «Limpiar». No aplica a filtros de una sola opción.
- **Alcance:** cruza módulos (todos los filtros)
- **Estado:** vigente
- **Commit:** el de «Observación 25.12: Ctrl + clic en un filtro alterna solo esa opción (MV-239)»

### MV-240 · 2026-12-17 · Una barra que filtra mide cuántas tarjetas abre, no cuánto dinero

- **Ficha:** `fichas/t5-finanzas.md` (la regla vale para todo el sistema: `docs/convenciones/interfaz.md`)
- **Dijo Sebastián:** (observaciones-26, punto 5, con una captura de la barra de antigüedad de Cobranzas) «el tamaño
  de cada barra debe ir en relación con el número de tarjetas asociadas».
- **Decisión:** En Cobranzas, cada tramo de la barra de antigüedad (0–30, 31–60, 61–90, más de 90 días) mide cuántos
  clientes aparecen al tocarlo, no cuánto deben; un cliente con deuda en dos tramos cuenta en los dos, igual que en el
  filtro de la izquierda. Debajo de cada tramo: «0–30 días · 4 clientes» y su monto. Regla para todo el sistema: toda
  barra partida que filtra al tocarla reparte su ancho según la cantidad de tarjetas o filas que abre cada parte, con
  el mismo número del filtro; el dinero va escrito debajo, no en el ancho.
- **Alcance:** cruza módulos (toda barra que filtra)
- **Estado:** vigente
- **Commit:** el de «Tanda 26.5: la barra de antigüedad de Cobranzas mide cuántos clientes abre cada tramo (MV-240)»

### MV-241 · 2026-12-17 · Alt + deslizar arriba o abajo cambia de módulo según la barra lateral

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 2) «si presiono Control y con los dos dedos me deslizo para arriba o
  hacia abajo en el touchpad, o con la rueda del ratón, que se cambie de módulo según la barra lateral de la
  izquierda»; se le explicó que Ctrl + rueda es el zoom del navegador y que pellizcar llega como Ctrl + rueda, y
  eligió la opción recomendada: Alt + deslizar.
- **Decisión:** Alt + rueda del ratón, o Alt + dos dedos arriba o abajo en el pad: hacia abajo el módulo siguiente de
  la barra lateral, hacia arriba el anterior, a su portada. Un módulo por gesto (deslizamiento claro y una pausa corta
  tras cambiar). Sin vuelta: en el primero hacia arriba no hace nada, en el último hacia abajo tampoco. Solo los
  módulos que la persona ve, en su orden. Mientras cambia, la barra marca el módulo nuevo y su nombre aparece un
  momento al centro. No actúa con una ventana o un panel abiertos, en un campo de texto ni sobre una lista o tablero
  que se desplaza por su cuenta. Ctrl + rueda y pellizcar siguen siendo el zoom. Es el par vertical de MV-198.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** reemplazada por MV-246 (la vuelta), MV-247 (el sentido con el touchpad) y MV-248 (Alt abre la ventana de módulos; de uno en uno con el clic derecho)
- **Commit:** el de «Tanda 26.2: Alt + rueda cambia de módulo según la barra lateral (MV-241)»

### MV-242 · 2026-12-17 · Facturas emitidas: «Listo para facturar», la lista por estado en SUNAT y Subir XML

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-26, punto 3, lienzos `cobranzas/FacturasEmitidas.dc.html` y
  `cobranzas/SubirXml.dc.html`) se le explicó el flujo (nace algo facturable → se emite en el facturador → se sube el
  XML → al confirmar pasa a Cobranzas y el origen queda facturado → si algo salió mal, nota de crédito o baja con
  motivo); vio los lienzos y dijo: «ya esa propuesta está bien, me gusta».
- **Decisión:** Facturas emitidas reemplaza la lista con «Facturar valorización». Un solo techo: filtros Estado en
  SUNAT (Todas, Aceptada, Con observaciones, Rechazada, Anulada, con punto de color), De dónde sale (Valorización,
  Hito con conformidad, Servicio mensual, Venta directa, Adicional, Adelanto), Cobranza (Por cobrar, Cobrada), Emitida
  en (este mes, últimos 3 meses, este año); buscador, «Nota de crédito» y «Subir XML» (el principal). Aviso en coral
  por cada factura rechazada por SUNAT con su motivo, «hasta corregirla, esa venta no existe y no se cobra» y
  «Corregir». «Listo para facturar»: cuántas y cuánto suman y una tarjeta por cosa facturable sin factura con «Subir
  su XML»; el servicio mensual que aún no toca, «Programada». Cuatro cifras: facturado en el mes (solo aceptadas;
  dólares al tipo de cambio de la emisión), notas de crédito del mes, detracción por llegar, con problemas en SUNAT.
  La lista en filas (20 por página) con Factura, Cliente, De dónde sale, Emisión, Total (la nota en rojo con «−»),
  SUNAT y Cobranza (Por cobrar, Cobrada, Aplicada, No se cobra); la fila abre la ficha. Subir XML en una ventana al
  centro: uno o varios XML (PDF opcional), un bloque por XML con su estado en SUNAT, lo que dice, de dónde sale
  sugerido (verde si coinciden cliente y monto; ámbar con la diferencia y tres opciones: una parte del hito, el
  completo con descuento con motivo, otro origen) y cuánto llega; «Confirmar N facturas». La sugerencia es una regla
  (mismo RUC, mismo monto, origen listo), no IA; el demo deja el estado SUNAT sembrado.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Tanda 26.3: Facturas emitidas con «Listo para facturar», estado en SUNAT y Subir XML (MV-242)»

### MV-243 · 2026-12-17 · La ficha de la factura: «Corregir o vender ▾», de dónde sale, la escalera, su cobranza y el historial

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-26, punto 4, lienzo `cobranzas/FichaFactura.dc.html`) «sí, me gusta».
- **Decisión:** La ficha de la factura se ve como el lienzo (lo que ya hacía MV-110 se conserva): «‹ Volver a Facturas
  emitidas», «Factura F001-…» con sus etiquetas de SUNAT y de cobranza, cliente (enlace a su ficha de Cobranzas), RUC,
  emisión y crédito; botones PDF, XML y CDR, «Corregir o vender ▾» (nota de crédito total o parcial con motivo; nota
  de débito; vender la factura con su descuento; Dar de baja en coral, anula ante SUNAT con motivo) y «+ Registrar
  cobro». Cuatro cifras: total facturado, llegará a la cuenta, cobrado y vence. De dónde sale con su contrato,
  proyecto, avance y enlace al origen; lo que dice la factura con sus líneas y la escalera base · IGV · total ·
  retención o detracción · llega. A la derecha: su cobranza con la tira de 5 fases de 25.9 y la frase del siguiente
  paso, «Ver en Cobranzas ›»; notas de crédito y débito; historial.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Tanda 26.4: la ficha de la factura con «Corregir o vender», la escalera, su cobranza y el
  historial (MV-243)»

### MV-244 · 2026-12-17 · Conciliación bancaria: cada movimiento del banco con su pareja, también los cargos

- **Ficha:** `fichas/t5-finanzas.md`
- **Dijo Sebastián:** (observaciones-26, punto 6, lienzo `cobranzas/Conciliacion.dc.html`) «ya está bien».
- **Decisión:** La conciliación se ve como el lienzo: las cuentas a la izquierda con «N por conciliar» o «al día» y
  los filtros Coinciden · Para revisar · Sin pareja y Entradas · Salidas; arriba el buscador y «Subir estado de
  cuenta»; la franja con el saldo según el banco, según el sistema y la diferencia (ámbar mientras haya movimientos
  por conciliar, verde con «Cuadrado» al llegar a cero); cada movimiento con lo que dice el banco, una flecha y su
  pareja con el porqué, en tres bloques: Coinciden (Confirmar, Cambiar y «Confirmar los N»), Para revisar («Es este
  cobro parcial», Elegir otro) y Sin pareja (un cargo del banco se registra como gasto directo con su centro de costo,
  por defecto Administración; un abono: Buscar factura o Saldo a favor, diciendo de quién es el RUC). Entran también
  los cargos: pagos a proveedores, planilla y comisiones. Lo conciliado queda «✓ Conciliado» y la diferencia baja en
  el momento.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Tanda 26.6: Conciliación bancaria con cada movimiento y su pareja, los cargos y la diferencia
  (MV-244)»

### MV-245 · 2026-12-17 · Valorizaciones: una tarjeta por contrato y su ficha mes a mes

- **Ficha:** `fichas/t4-valorizaciones.md`
- **Dijo Sebastián:** (observaciones-26, punto 7, lienzos `cobranzas/Valorizaciones.dc.html` y
  `cobranzas/FichaContratoVal.dc.html`) «ya está bien».
- **Decisión:** Valorizaciones tiene portada: filtros (valorización del mes, avance frente al plazo con ±2 puntos,
  línea de solución), buscador y «+ Nueva valorización», cuatro cifras (aprobadas por facturar, presentadas esperando
  a la entidad con su vencimiento, borradores del mes, adelantos por amortizar) y una tarjeta por contrato (2 por
  fila, toda la tarjeta abre su ficha) con la barra de avance y la marca de lo programado a hoy, la valorización del
  mes con la tira de 5 fases (Borrador, Presentada, Aprobada, Facturada, Cobrada) y la frase del siguiente paso (coral
  si la obra va atrasada: riesgo de penalidad). La ficha del contrato: «‹ Volver a Valorizaciones», obra, contrato,
  entidad, firma, plazo y enlace al proyecto; Registrar adelanto y «+ Valorización de <mes>»; cuatro cifras (monto,
  valorizado, adelanto directo con su carta fianza, cobrado); el gráfico «Avance frente al plazo» mes a mes; y las
  valorizaciones desplegables (la más reciente abierta) con su avance por partida, «Del avance al neto» e «Ir a
  facturarla» si está aprobada. El cálculo no cambia.
- **Alcance:** ficha
- **Estado:** vigente
- **Commit:** el de «Tanda 26.7: Valorizaciones con una tarjeta por contrato y su ficha mes a mes (MV-245)»

### MV-246 · 2026-12-17 · Alt + deslizar entre módulos da la vuelta

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 2.4) «si estoy en el último módulo, Sistema, y bajo con la rueda o el
  pad, que pase al primero, y lo mismo del primero al último».
- **Decisión:** Reemplaza a MV-241 solo en la vuelta; lo demás de MV-241 sigue igual. Desde el último módulo de la
  barra lateral, Alt + deslizar hacia abajo va al primero; desde el primero, hacia arriba va al último. Sigue siendo
  un módulo por gesto, solo entre los que la persona ve y en su orden.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.2: Alt + deslizar entre módulos da la vuelta (MV-246)»

### MV-247 · 2026-12-17 · Alt + deslizar entre módulos sigue la mano, también con el touchpad

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 2.5) «con el pad está al revés: si doy para abajo me sube, no quiero
  eso».
- **Decisión:** Reemplaza a MV-241 en el sentido del gesto. Mover la mano hacia abajo lleva al módulo de abajo en la
  barra lateral, con la rueda (girarla hacia uno) y con el touchpad (dos dedos hacia abajo). El sistema distingue la
  rueda (saltos grandes y parejos, de 100 o 120) del touchpad (muchos pasos chicos y continuos) e invierte el sentido
  solo para el touchpad, porque con el desplazamiento natural le llega al revés. Como respaldo, en el menú de la
  persona (avatar), «Gesto entre módulos con el touchpad: como mis dedos / al revés», guardada por persona, por si su
  touchpad no usa el desplazamiento natural.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.2: Alt + deslizar entre módulos sigue la mano y el touchpad se puede invertir
  desde el avatar (MV-247)»

### MV-248 · 2026-12-17 · Cambiar de módulo: de uno en uno con el clic derecho y la ventana de módulos con Alt; el aviso en el color de la franja

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8) «el color del recuadro con el nombre del módulo que aparece… si toca
  Mien debería ser dorado, y así para todos con su respectivo color»; «para desplazarse linealmente, con clic más
  anticlic más desplazarse; pero para que aparezca esa ventana tipo cuando te mueves entre apps en Windows, eso se
  activa con Alt… que aparezcan los íconos originales».
- **Decisión:** Manda sobre MV-241, MV-246 y MV-247 donde se cruzan; lo demás sigue (sigue la mano, da la vuelta, solo
  los módulos de la persona, no actúa en campos, ventanas o paneles). El aviso con el nombre del módulo lleva el color
  de la franja de ese módulo (Mien dorado, Misionales turquesa, Estratégicos azul noche, De Apoyo morado, Sistema
  índigo), texto blanco o el tono oscuro de la franja si el blanco no se lee, y el ícono del módulo a la izquierda.
  Con el clic y el clic derecho presionados y la rueda o dos dedos se pasa al módulo siguiente o anterior, uno por
  paso, sin abrir el menú del clic derecho. Con Alt aparece al centro, sobre la pantalla oscurecida, la fila de los
  íconos originales de los módulos en el color de su franja, el actual marcado; la rueda, los dos dedos o ← → mueven
  la marca; al soltar Alt se va al marcado, Esc cierra sin cambiar y clic en un ícono también lleva; con muchos
  módulos, dos filas; Alt solo soltado rápido no hace nada. Una sola pieza para todos los procesos; colores e íconos
  salen del registro de procesos.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** reemplazada por MV-249 (de uno en uno con el clic izquierdo) y MV-250 (la ventana de módulos del lienzo)
- **Commit:** el de «Observación 26.8: ventana de módulos con Alt, de uno en uno con el clic derecho y el aviso en el
  color de la franja (MV-248)»

### MV-249 · 2026-12-17 · De uno en uno con el clic izquierdo presionado + rueda o dos dedos

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.2) «para desplazarse linealmente, con clic más anticlic más
  desplazarse»; y lo corrigió: «que sea con clic izquierdo».
- **Decisión:** Reemplaza a MV-248 en el gesto de uno en uno (era el clic derecho). Con el clic izquierdo presionado y
  la rueda o dos dedos en el touchpad se pasa al módulo siguiente o anterior de la barra lateral, uno por paso y con
  una pausa corta para que un gesto largo no salte varios; sigue la mano (solo el touchpad se invierte, con la opción
  del menú del avatar), da la vuelta y recorre solo los módulos que la persona ve. No actúa en campos de texto, con
  una ventana al centro o un panel abiertos ni sobre listas con su propio desplazamiento. Un clic sin rueda sigue
  siendo un clic; si hubo desplazamiento, al soltar no se selecciona texto ni se activa lo que estaba bajo el cursor.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8: de uno en uno con el clic izquierdo + rueda o dos dedos (MV-249)»

### MV-250 · 2026-12-17 · La ventana de módulos con Alt, como el lienzo

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.5) eligió la propuesta A y pidió «algo más creativo, más bonito»;
  lienzos `lienzos/modulos-alt/VentanaModulos.dc.html` y `VentanaModulosClaro.dc.html`.
- **Decisión:** Reemplaza el diseño de la ventana de MV-248. Vidrio sobre la página difuminada; arriba «Ir a · mantén
  Alt y apunta con el ratón» y «Estás en <módulo>» con un punto que brilla; los módulos en islas por franja (tinte,
  borde y etiqueta de la franja), con los íconos originales del inicio y un punto bajo el módulo donde se está; abajo
  el elegido en grande (ícono, nombre, franja y descripción) y a la derecha cómo se usa. Animaciones: la ventana
  aparece con un fundido y crece un poco; el elegido se levanta y flota, su resplandor late, un anillo se expande y su
  dibujo da un saltito con giro al elegirlo; los demás un poco apagados. Con «reducir movimiento» nada se mueve.
  Colores, íconos, nombres y descripciones salen del registro de procesos.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8: la ventana de módulos con Alt como el lienzo, claro u oscuro, el ratón elige y
  flechas en cuatro direcciones (MV-250 a MV-253)»

### MV-251 · 2026-12-17 · Con Alt presionado la ventana se queda y el ratón elige

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.6) «con Alt presionado solo que permita mantener esa ventana, pero el
  ratón manda qué ícono se anima, se resalta… quiero las animaciones ahí».
- **Decisión:** Mientras Alt está presionado la ventana se queda; pasar el ratón sobre un ícono lo elige (la rueda,
  los dedos y las flechas también sirven, siguiendo la mano y dando la vuelta); al soltar Alt se entra al elegido; un
  clic también entra; Esc cierra sin cambiar. Aparece al mantener Alt un instante o con Alt + rueda; un Alt suelto y
  rápido no hace nada ni abre el menú del navegador.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8: la ventana de módulos con Alt como el lienzo, claro u oscuro, el ratón elige y
  flechas en cuatro direcciones (MV-250 a MV-253)»

### MV-252 · 2026-12-17 · La ventana de módulos sigue el modo claro u oscuro

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.8) «si es modo claro que sea claro y si es oscuro que sea oscuro esa
  ventana».
- **Decisión:** En modo oscuro, vidrio oscuro con los íconos en el tono claro de su franja; en modo claro, vidrio
  blanco, islas con el tinte claro de su franja, íconos en el color fuerte sobre cuadros blancos y texto oscuro. El
  elegido se ve igual en los dos.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8: la ventana de módulos con Alt como el lienzo, claro u oscuro, el ratón elige y
  flechas en cuatro direcciones (MV-250 a MV-253)»

### MV-253 · 2026-12-17 · Flechas en las cuatro direcciones en la ventana de módulos

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.9) «que permita navegar con las flechas también, y hay arriba y
  abajo; quizás hoy no, pero si agregaran más módulos, pues sí».
- **Decisión:** ← → mueven al ícono anterior o siguiente, dando la vuelta; ↑ ↓ pasan a la fila de arriba o de abajo,
  al ícono más cercano en esa columna, dando la vuelta. Con una sola fila (hoy, en pantalla ancha) ↑ ↓ no hacen nada.
  Las indicaciones muestran ← → ↑ ↓.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8: la ventana de módulos con Alt como el lienzo, claro u oscuro, el ratón elige y
  flechas en cuatro direcciones (MV-250 a MV-253)»

### MV-254 · 2026-12-17 · Arrastre vertical con el clic izquierdo: un módulo por arrastre

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.10) «cuando presiono clic izquierdo y me desplazo para arriba o abajo
  no me hace caso»; ofrecido Alt + dos dedos, respondió «en el touchpad, clic izquierdo más dos dedos».
- **Decisión:** Amplía MV-249 (no lo reemplaza: clic izquierdo + rueda sigue igual). Con el pad apretado, Windows no
  manda rueda sino arrastre; por eso también cuenta el arrastre vertical con el clic izquierdo apretado: unos 60 px en
  vertical, casi sin moverse de lado; hacia abajo, el módulo de abajo, sin invertir el sentido; un módulo por
  arrastre; da la vuelta. No cuenta si empieza sobre texto que se puede seleccionar, un campo, un enlace, un botón,
  algo que se arrastra o una barra de desplazamiento; sí sobre fondos, espacios vacíos, encabezados y la barra
  lateral. Al cumplirse se cancela la selección empezada y aparece el aviso del módulo. Alt + dos dedos sigue
  sirviendo.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8.10: el arrastre vertical con el clic izquierdo cambia de módulo (touchpad: clic
  + dos dedos) (MV-254)»

### MV-255 · 2026-12-17 · Clic izquierdo + dos dedos: rueda o arrastre, con modo de prueba

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.10) pidió construir que «en el touchpad, clic izquierdo apretado +
  dos dedos arriba o abajo cambia de módulo» y un modo de prueba temporal: «con ?gestos=prueba en la URL, muestra en
  una esquina un recuadro que diga en vivo qué eventos llegan… Sebastián lo abre, prueba con su touchpad y te dice qué
  ve; con eso se ajusta el umbral o la forma de detectarlo».
- **Decisión:** Amplía MV-249 y MV-254. El cambio de módulo con el botón izquierdo apretado se reconoce de dos formas:
  a) rueda con el botón apretado; b) arrastre vertical con el botón apretado (eventos de puntero), unos 60 px casi sin
  moverse de lado, con las mismas exclusiones de MV-254. En los dos: un módulo por gesto, hacia abajo el de abajo, da
  la vuelta y aparece el aviso. Modo de prueba temporal: con `?gestos=prueba` un recuadro en una esquina muestra en
  vivo la rueda (deltaY, buttons), los eventos de puntero (buttons, tipo) y si el gesto se cumplió o por qué no; se
  queda mientras dure la pestaña y `?gestos=no` lo quita. Se retira cuando el umbral quede ajustado.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente salvo el modo de prueba, reemplazado por MV-256
- **Commit:** el de «Observación 26.8.10: clic izquierdo + dos dedos por rueda o por arrastre (pointermove) y modo de
  prueba ?gestos=prueba (MV-255)»

### MV-256 · 2026-12-17 · Sin modo de prueba de gestos: el agente lo ajusta

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** «en el original hazlo nomas»; preguntado qué quería decir, eligió «Ajústalo tú aquí»: sin
  esperar su prueba, dejar el gesto como está y quitar el modo de prueba.
- **Decisión:** Reemplaza la parte de MV-255 sobre el modo de prueba `?gestos=prueba`: se quita. El gesto queda como
  en MV-255 (rueda con el botón izquierdo apretado o arrastre vertical de unos 60 px, casi sin moverse de lado), sin
  ajustes de umbral pendientes de su touchpad.
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8.10: sin modo de prueba; el gesto queda con rueda y arrastre (MV-256)»

### MV-257 · 2026-12-17 · Shift + dos dedos o Shift + rueda: de uno en uno

- **Ficha:** `fichas/r1-inicio-procesos.md`
- **Dijo Sebastián:** (observaciones-26, punto 8.11) probó clic izquierdo + dos dedos en su touchpad y «no funciona»;
  propuso Fn, «porque está al lado de la tecla Windows». Fn no llega al navegador; preguntado, eligió la recomendada:
  Shift.
- **Decisión:** Con Shift + dos dedos en el touchpad o Shift + rueda en el ratón se pasa al módulo de arriba o de
  abajo, con las mismas reglas que el clic + rueda: sigue a la mano (en el touchpad se invierte, con la opción del
  menú del avatar), un módulo por gesto, da la vuelta, aparece el aviso y no actúa en campos, ventanas ni paneles.
  Como con Shift el navegador manda el desplazamiento de lado, se toma el eje que traiga movimiento. Sobre algo que se
  desplaza de lado (una tabla ancha), Shift + rueda lo sigue desplazando y no cambia de módulo. Se quedan el clic +
  rueda, el arrastre con el clic y Alt + dos dedos; las indicaciones de la ventana suman «Shift + dos dedos: de uno en
  uno».
- **Alcance:** cruza módulos (toda la navegación)
- **Estado:** vigente
- **Commit:** el de «Observación 26.8.11: Shift + dos dedos o Shift + rueda cambia de módulo de uno en uno (MV-257)»

### MV-258 · 2026-12-17 · Un caso de punta a punta creado con los botones: demo:caso-completo

- **Ficha:** `fichas/op-caso-completo.md`
- **Dijo Sebastián:** (observaciones-26, punto 9) «¿podrías seguir un caso de punta a punta? Créalo en el sistema pero
  usando las botoneras… y ármame un documento para guiarme y ver lo que está, para saber que sí funciona»; eligió la
  opción recomendada: un comando que recorre el caso con las mismas acciones que usan los botones, y una guía.
- **Decisión:** El comando `php artisan demo:caso-completo` recorre el caso de la Municipalidad Distrital de Puerto
  Arena («Cámaras del parque central») llamando a las acciones registradas, como el usuario de desarrollo; nunca
  inserta filas por debajo; donde una pantalla no tiene su acción registrada usa el servicio que ella llama y se anota
  como atajo. Imprime cada paso con ✓ y su cifra o ✗ con la razón y sigue; al final, las direcciones de cada pantalla
  y la comprobación con las piezas de las pantallas. Todo marcado CASO-DEMO; `--de-nuevo` borra solo eso y lo vuelve a
  crear, sin migrate:fresh. Margen real esperado S/ 13,700.00 (20.3 %).
- **Alcance:** cruza módulos (todo el flujo)
- **Estado:** vigente
- **Commit:** el de «Observación 26.9: demo:caso-completo, un caso de punta a punta con las acciones de los botones
  (MV-258)»
