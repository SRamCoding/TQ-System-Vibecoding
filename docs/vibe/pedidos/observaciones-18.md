# Observaciones 18 (decimoctava tanda)

Pedido de Sebastián, desde el 2026-12-10. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Personas y empresas: sin pestañas por tipo

Hoy: arriba de la tabla de Personas y empresas (proceso «Directorio y catálogos») hay una barra de pestañas por tipo con
su cantidad: «Todos · Cliente · Entidad pública» en la vista Clientes y «Todos · Colaborador · Proveedor» en la vista
Proveedores (`getTabs()` de `ListarParties`).

Se quiere: quitar esa barra en las dos vistas. La tabla muestra todas las fichas de la vista elegida, sin división.

## 2. Fichas laborales: tarjetas en dos columnas, filtros a la vista y pestañas con nombres nuevos

Hoy: Fichas laborales es una tabla de ocho columnas (foto, persona, remuneración, jornada, habilitación,
certificaciones, experiencia, salida) que repite lo que ya está en el panel; los textos largos parten las filas, la
columna Salida va vacía en la vista normal, el filtro «Ver» está escondido y no hay buscador. Antes de la primera
persona se apilan una barra vacía con el embudo y la fila «Filtros activos».

Se quiere (Sebastián lo validó en una maqueta fuera del repositorio; esta descripción manda):
1. Pestañas: «Personas» pasa a llamarse «Colaboradores» y «Planilla» pasa a «Pagos del mes» (la palabra «planilla»
   ya es un vínculo de la persona y se confundía). Rutas y permisos, iguales.
2. Colaboradores en tarjetas, dos columnas, con el ancho de contenido que tiene hoy la pantalla (no a todo el ancho).
   Cada tarjeta, solo: la foto redonda grande a la izquierda; el nombre en negrita; debajo «categoría · vínculo»
   («Técnico · eventual»); un chip de habilitación (verde «Habilitado», ámbar «Vence el …» o «SCTR vence el …», coral
   «Incompleta · faltan 4» o «Venció trabajos en altura»); y dónde está hoy («En PRY-2026-0003» o «Sin asignar»). Sin
   sueldo, régimen, jornada, certificaciones ni experiencia en la tarjeta.
3. Clic en una tarjeta: el panel lateral derecho de siempre (Datos, Habilitación, Experiencia, Pagos con su permiso),
   sin cambios.
4. Filtros en una sola franja arriba de las tarjetas, sin la barra vacía ni la fila «Filtros activos»: buscador por
   nombre o DNI; selectores Categoría, Vínculo (planilla / eventual) y Proyecto (con «Sin asignar»); y debajo chips
   sin cantidad: Activos (el de entrada) · Habilitación incompleta · Por vencer (30 días) · Se fueron. El aviso suelto
   «N documentos vencen en 30 días» se va (lo reemplaza el chip). En «Se fueron», la tarjeta cambia la línea de
   asignación por «Salió el dd/mm/aaaa · motivo».
5. «Requisitos por categoría» deja de ser un botón grande: un enlace discreto arriba a la derecha.
6. Pagos del mes: el contenido de la planilla de hoy con el lenguaje de la app: arriba el mes con flechas para
   cambiarlo y su estado («Abierta» / «Cerrada»), con los botones que correspondan (Calcular, Cerrar planilla,
   Exportar a PLAME, Asientos); tres cifras (Neto a pagar con el número de trabajadores, Costo empresa, Horas contra el
   estándar con su diferencia); la tabla por trabajador con su foto chica y las horas tareadas debajo del nombre,
   régimen, remuneración, aporte, neto, EsSalud, costo empresa y «Boleta»; y debajo «Costo real de las horas contra
   su costo estándar» por proyecto.

## 3. «Margen hoy → al cierre»: la barra parte del centro

Hoy: la barra de la tarjeta arranca en el extremo izquierdo; con un margen de −15.1 % se ve casi vacía y no se nota
que es negativo ni cuánto.

Se quiere: el punto medio de la barra es el 0 %. Negativo: crece desde el centro hacia la izquierda, en rojo.
Positivo: desde el centro hacia la derecha, en verde. La meta, una marca fina en la mitad derecha. Escala simétrica:
cada extremo es el mayor entre el doble de la meta y el valor del margen (meta 15 % → de −30 % a +30 %); lo que se
pase llega al tope sin salirse. En todas las pantallas donde aparece la tarjeta (Mien, Así va Techquk, Resultados;
`AsiVaTechquk`, `CifrasMien`).

## 4. Rojo solo para pérdidas claras y para lo vencido o bloqueante, en todo el sistema

Hoy: el rojo (coral) se usa también para ir atrasado frente a una meta. Ejemplo: «Ventas del año», S/ 2.55 M, 57 % de
la meta cuando lo esperado a hoy es 94 %, sale en rojo; no es una pérdida, es que falta.

Se quiere, como regla de `docs/convenciones/interfaz.md` y revisando cada lugar que decide el color de una cifra,
barra o insignia:
- Rojo (coral) solo en dos casos: (1) pérdida clara de dinero: margen negativo, proyecto que ya gastó más de lo que
  vendió, resultado o utilidad negativos, caja proyectada en negativo; (2) algo vencido o que bloquea: entrega
  atrasada, certificación vencida, habilitación incompleta, factura vencida sin cobrar.
- Ámbar: falta o se va atrasado frente a una meta o a lo esperado, sin pérdida ni nada vencido (ventas bajo la meta,
  margen positivo pero bajo la meta, presupuesto que se consume más rápido de lo previsto).
- Verde: se cumple o se va mejor de lo esperado.
- Gris o el color normal del texto: sin juicio.
Ejemplos: «Ventas del año» del caso pasa a ámbar (cifra, barra y texto); `ResultadosOportunidades`, que hoy pinta
coral bajo el 50 % de la meta, pasa a ámbar; la barra del punto 3 es roja solo a la izquierda del 0.

## 5. La barra lateral se muestra u oculta con la flecha; se quita «Barra de módulos»

Hoy: hay una opción «Mostrar barra de módulos» (interruptor del menú, preferencia `barra_modulos` de Navegación,
acción `MostrarBarraModulos`) y, aparte, la flecha de arriba a la izquierda junto al logo expande la barra lateral a
su versión ancha con nombres (`sidebarCollapsibleOnDesktop`).

Se quiere:
1. Quitar la opción «Barra de módulos» en todos sus lugares (interruptor, preferencia, acción, sus pruebas).
2. La flecha solo hace aparecer o desaparecer la barra lateral, siempre angosta, con los íconos; nunca se ensancha.
   Los nombres se ven al pasar el mouse, como hoy en la angosta.
3. Se recuerda por persona si la dejó visible u oculta; una cuenta nueva empieza visible. En el celular, sin barra,
   como hasta ahora.

## 6. «¿Cuánto se ganó?» se fusiona con «Así va Techquk»

Hoy (MV-138, MV-140): son dos cajas del proceso Techquk que se parecen (las dos abren con el margen); no se entiende
para qué está cada una.

Se quiere:
1. «¿Cuánto se ganó?» sale de `Proceso::cajas()` y del mapa de procesos. `/resultados` lleva a «Así va Techquk», a
   la sección nueva; los enlaces que hoy apuntan ahí (Mien, avisos, paneles), también.
2. La portada de Así va Techquk queda, en este orden: las cuatro cifras del año (vendido contra la meta, facturado,
   cobrado, margen con la barra del punto 3); la caja de los próximos 6 meses; lo que viene; y una sección nueva
   «Margen por proyecto» con todo lo de ¿Cuánto se ganó?: chips de vista (por proyecto, tipo de negocio, entidad,
   año), filtros (Van a perder, Bajo la meta, Sobre la meta, En ejecución, Cerrados), tarjetas en dos columnas con
   «hoy → al terminar» y «Se fue en…», y su panel «Del margen presupuestado al real» con «Anotar lo aprendido».
3. Sin cifras repetidas: el margen ya está arriba; «Costo real» y los proyectos que van a perder van en una línea
   corta al inicio de la sección («Costo real S/ X · 2 proyectos van a perder»).
4. Tocar la cifra del margen baja a la sección «Margen por proyecto»; su «De dónde sale» sigue igual.

## 7. Lo aprendido cubre todo el ciclo de la empresa

Hoy (MV-144): las lecciones solo nacen de proyectos (al cerrarlos o desde el panel del margen), con causas de obra, y
el aviso solo sale al presupuestar o cotizar.

Se quiere:
1. Cada lección tiene un origen: Proyecto · Oportunidad (ganada o perdida) · Licitación (descalificada o buena pro
   perdida) · Compras y proveedores · Postventa (garantías y reclamos). Sigue con título, causa, qué hacer la
   próxima vez, tipo de negocio y entidad, cliente o proveedor.
2. Dónde nace: al cerrar un proyecto y desde el panel del margen (como hoy); al ganar o perder una oportunidad, paso
   opcional «¿Qué aprendimos?» junto al motivo; al registrar el resultado de una licitación; en compras, al registrar
   una recepción con problema (atrasada, incompleta, mala calidad) y desde la ficha del proveedor; en postventa, al
   cerrar un ticket de garantía o reclamo; y desde la ficha de cualquiera de ellos con «Anotar lo aprendido».
3. Causas por origen en el catálogo (Listas), todas con «Otro» con texto: de obra (las de hoy: Metrado, Plazo,
   Compras, Subcontrato, Cliente, Cobranza); comerciales (Precio, Propuesta técnica, Requisitos de las bases, Tiempo
   para preparar la propuesta, Relación con el cliente, Competencia); de compras (Proveedor incumplió, Calidad del
   material, Precio de compra mal estimado, Entrega atrasada); de postventa (Falla del equipo, Instalación, Uso del
   cliente).
4. El aviso «Lo aprendido en N casos parecidos» sale también al crear o avanzar una oportunidad parecida (mismo cliente
   o entidad, o mismo tipo de negocio), al preparar el expediente de una licitación de la misma entidad o tipo, al
   elegir proveedor en una orden de compra (lecciones de ese proveedor o tipo de material) y al abrir un ticket de
   postventa de un equipo o cliente parecido. La IA sugiere y la persona decide («Ver» / «No aplica»).
5. En la pantalla Lo aprendido, chips por origen (Proyectos · Oportunidades · Licitaciones · Compras · Postventa)
   además de los de causa.

## 8. Techquk: las barras neutras, de gris a azul

Hoy: en Presupuesto de la empresa (y otras cajas de Techquk) las barras sin juicio son grises (ejemplo: «Alquiler y
mantenimiento de local · Sede principal Valle Norte · 92 %», S/ 71,500.00 de S/ 78,000.00).

Se quiere: en todas las cajas del proceso Techquk, las barras que hoy son grises pasan al azul noche de su franja
(Estratégicos), con la regla general del punto 9 y el contraste revisado contra la pista, en claro y oscuro. Solo la
barra: números, montos y porcentajes quedan en su color. Las barras con juicio siguen el punto 4 (verde, ámbar, rojo).

## 9. Cada módulo se viste con el color de su franja

Hoy (MV-033): cada franja del inicio tiene su color (Misionales turquesa, Estratégicos azul noche, De Apoyo morado,
Plataforma gris, Mien dorado), pero solo se ve en la caja del inicio, el ícono y nombre del módulo en la barra lateral
y el título del proceso. Botones, pestañas, chips, enlaces y foco van siempre en el mismo azul, y la franja de 4 px
bajo la barra superior no depende del módulo.

Se quiere:
1. Mandan las cinco franjas (no las áreas del código). Dentro de cualquier caja de una franja, su color es el color de
   acento de toda la pantalla: botón principal, pestaña activa, chips elegidos, enlaces, interruptores y casillas,
   borde del campo con foco, ícono activo de la barra lateral y las barras neutras (las que hoy son grises o del azul
   de la app). Ejemplo: en Oportunidades (Misionales, turquesa), la pestaña activa «Mis oportunidades» y el botón
   «+ Nuevo», hoy en azul violeta, pasan a turquesa, como ya lo están el título «CONSEGUIR EL NEGOCIO», la caja
   «Oportunidades» y su ícono en la barra lateral; las cifras ámbar «9» de Atascadas y «4» de Cierre estimado vencido
   no cambian (tienen juicio).
2. La franja de 4 px bajo la barra superior toma el color del módulo, con el mismo estilo de degradado que ya tiene,
   armado en los tonos de esa franja. La barra superior en sí (del logo al avatar) no cambia. En el inicio, fuera de
   todo módulo, sigue con el degradado de la fecha de hoy.
3. El acento sigue a la estación, como hoy los tonos de cada área (`EstiloEstacion`): si en verano el morado pasa a
   coral, el acento de De Apoyo también.
4. No cambian: los colores que dicen algo (verde, ámbar, rojo; punto 4), el texto, los números y los fondos de las
   tarjetas.
5. Reemplaza en `docs/convenciones/interfaz.md` la regla de que lo decorativo «nunca cambia los colores de botones o
   estados»: el acento por franja no es adorno, es identidad de navegación. Contraste AA de cada acento en claro y
   oscuro y en cada estación (cuidado especial con el gris de Plataforma y el dorado de Mien en botones), con su
   prueba.
