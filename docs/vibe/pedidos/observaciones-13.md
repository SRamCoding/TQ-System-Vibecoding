# Observaciones 13 (decimotercera tanda)

Pedido de Sebastián, desde el 2026-12-03. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Convocatorias del SEACE: leer en segundo plano, nunca al entrar

Hoy: al entrar a Convocatorias del SEACE por primera vez (por ejemplo, la primera sesión del día), la pantalla se pone
a leer del OECE dentro de la misma petición (leerAlEntrar → leerSiHaceFalta si la última lectura tiene más de 15
minutos). Mientras lee, no se puede ir a otro módulo ni a otra ventana: todo queda cargando hasta que termina. La
lectura de cada hora (seace:leer) solo corre si el programador de tareas está prendido.

Se quiere: que la lectura nunca frene la navegación y que siempre haya algo reciente. El SEACE no avisa cuando publica
(son datos abiertos, no hay forma de que nos «empujen»), así que la lectura sigue siendo ir a preguntar; pero todo lo
demás va por eventos. Una mezcla de tres cosas:
1. Horario de oficina. Una lectura a las 7:50 (para que a las 8 esté todo fresco), luego cada 30 minutos hasta las
   19:00, y una sola de madrugada. Sin solaparse (withoutOverlapping). Zona horaria de Lima.
2. Al iniciar sesión, en segundo plano. Si entra alguien con permiso de Convocatorias y la última lectura tiene más de
   30 minutos, se lanza la lectura como trabajo en cola (no dentro de la petición). Si ya hay una corriendo, no se
   lanza otra (el candado de hoy). El usuario sigue navegando sin notar nada.
3. Al terminar, avisa. La lectura nueva dispara un evento: aviso en la campana («Llegaron 3 convocatorias nuevas») a
   quienes tienen el permiso, y la bandeja, si está abierta, se actualiza sola.
La pantalla nunca lee al entrar: abre al instante con lo que hay, «Última lectura 07:52» y, si hay una lectura en
curso, un indicador chico «Actualizando…» que se va solo al terminar. El botón «Leer ahora» también encola la lectura
en vez de esperarla.
Para el desarrollo: que el comando con que se levanta la app en local prenda también el programador de tareas y el
trabajador de la cola, y que el servidor atienda varias peticiones a la vez (PHP_CLI_SERVER_WORKERS), para que se
comporte como en el servidor de Techquk. Anotarlo en el README.
Datos de demo: que se vea «Última lectura» y, al forzar una lectura, el indicador «Actualizando…» mientras navegas a
otro módulo sin trabarse.
Alcance: ficha t1-licitaciones y plataforma (horario de tareas, cola, avisos).

## 2. El asistente se puede lanzar y rebota como bola de billar

Hoy: la carita se arrastra y, al soltarla, se queda donde la dejaste (asistente.blade.php, pointerup).
Se quiere: que si la sueltas con impulso, salga disparada con la velocidad y la dirección del gesto, rebote en los
bordes de la ventana como bola de billar y vaya frenando por roce hasta quedarse quieta.
- Lanzar o soltar: la velocidad sale de los últimos ~80 ms del arrastre. Si es baja, se queda donde la soltaste (como
  hoy); si pasa un umbral, se lanza. Velocidad máxima con tope, para que no cruce la pantalla en un parpadeo.
- Física: cada rebote pierde parte de la fuerza (rebota con ~75 % de la velocidad), el roce la frena de a poco (se
  detiene en uno o dos segundos con un tiro normal). Rebota en los cuatro bordes de la ventana visible; no se sale
  nunca. Movimiento fluido (requestAnimationFrame), sin trabar la página.
- Cómo lo vive la carita: en el aire va con cara de sorpresa; en cada choque se aplasta un poco contra el borde y se
  recupera; si rebotó fuerte varias veces, al detenerse queda mareada un par de segundos (ojitos en espiral) y luego
  vuelve a lo normal. Al quedar quieta se comporta como hoy tras soltarla.
- Lo que no cambia: un clic sin arrastrar sigue abriendo el chat; con el chat abierto no se lanza; con movimiento
  reducido o animaciones apagadas, no hay vuelo. No debe terminar tapando el muelle de la derecha: si se detiene
  encima, se corre un poco hacia afuera.
Alcance: ficha op-asistente; solo el cliente, sin servidor ni base.

## 3. Demanda y selección: botones que se entiendan

Hoy: arriba están «Nueva vacante» y «Agregar candidato» lado a lado, como si fueran independientes; en las tarjetas
rojas, «Abrir vacante». Son los dos pasos de una contratación: primero se pide gente (la vacante) y después se anotan
los que postulan a ese pedido (los candidatos).
Se quiere:
- «Pedir personal» en lugar de «Nueva vacante» y de «Abrir vacante» (hacen lo mismo, se llaman igual): en cada
  tarjeta roja (sin vacante), con la categoría, el proyecto, la cantidad y la fecha ya puestas; y arriba, vacío, para
  lo que el sistema no detecta (reemplazo por renuncia, un puesto de oficina).
- «Agregar candidato» sale de arriba y va dentro de cada tarjeta ámbar (buscando) y en su panel: ya sabe a qué
  vacante va, sin elegirla de una lista.
- En el formulario de «Pedir personal», el título dice lo que se está pidiendo («Pedir 2 técnicos para
  PRY-2026-0005») y la vacante pasa a llamarse «pedido de personal» en las pantallas (la palabra «vacante» puede
  quedar en el código).
Alcance: ficha t7-personas.

## 4. La Planilla vive dentro de Fichas laborales

Reemplaza el punto 1 de la tanda 12 (que no se construyó): Sebastián no quiere saltar de una pantalla a otra.
Hoy: el proceso Personas tiene tres cajas (Fichas laborales, Demanda y selección, Planilla). Se quiere: dos cajas; la
Planilla pasa a ser una pestaña de Fichas laborales.
1. Los sueldos dejan de verse sin permiso (lo urgente). Hoy la columna «Remuneración» (y el régimen en la
   descripción) de Fichas laborales la ve cualquiera con «Ver personal». Remuneración, régimen y todo dato de pago,
   solo con el permiso de planilla (PersonasService::PERMISO_PLANILLA), en esta pantalla y en cualquier otra que los
   muestre (panel de Asignación, tarjetas, exportaciones).
2. Una caja, dos pestañas (como Asignación y Tareo en «Personal en proyectos»): Personas y Planilla. La pestaña
   Planilla solo aparece con el permiso de planilla. La caja «Planilla» sale del inicio y del mapa de procesos; su
   ruta lleva a la pestaña (y la barra del proceso Personas se mantiene, marcando Fichas laborales).
3. Pestaña Personas: la lista de hoy. Clic en una persona: panel deslizante en la misma pantalla con foto, categoría,
   vínculo y estado de habilitación, y pestañas Datos (contrato, jornada, ingreso), Habilitación (SCTR, examen
   médico, inducción y certificaciones con vencimiento), Experiencia (proyectos, del punto 11.4.2) y Pagos (solo con
   permiso de planilla; sin él, la pestaña no aparece). Las acciones de hoy (foto, jornada, documento, salida) pasan
   al panel.
4. Pestaña Pagos del panel: sueldo y régimen vigentes con su historia de cambios; sus boletas mes a mes (periodo,
   neto, horas tareadas) que se abren como PDF sin salir de la pantalla; y vacaciones y CTS acumuladas, marcadas
   «ilustrativo» mientras la planilla sea de ejemplo.
5. Pestaña Planilla: lo que hoy es la pantalla de Planilla (el mes de todos: calcular, revisar, cerrar, PLAME,
   boletas). Clic en una persona: se abre el mismo panel, ahí mismo, en su pestaña Pagos. Ningún enlace lleva a otra
   pantalla: todo se ve dentro de Fichas laborales.
Datos de demo: un jefe de proyecto sin permiso de planilla que entra a Fichas laborales y no ve sueldos, ni la
pestaña Pagos, ni la pestaña Planilla; una persona con tres boletas y un cambio de sueldo.
Supuestos a confirmar: vacaciones y CTS proporcionales al tiempo hasta que el contador dé las reglas.
Alcance: ficha t7-personas, navegación (Proceso::cajas() de Personas) y permisos (núcleo, ADR 0016).

## 5. Personas y empresas: sin las dos cajas, con un menú a la izquierda

Hoy: al entrar a Directorio y catálogos → Personas y empresas salen dos cajas internas («Clientes y entidades» y
«Proveedores y colaboradores», MV-022); recién al elegir una aparece la lista con esas dos como pestañas arriba
(papeles-pestanas). Se quiere:
- Sin las dos cajas: se entra directo a la lista, en Clientes y entidades por defecto (y si la persona ya eligió una
  antes, la última que usó).
- Las dos opciones, una debajo de la otra, a la izquierda de la tabla, como un menú lateral angosto: ícono, nombre y
  su cantidad; la elegida resaltada (fondo suave y texto del color del proceso). La tabla ocupa el resto del ancho a
  la derecha.
- Las pestañas por tipo, los avisos de calidad, el buscador y los filtros de hoy siguen igual, dentro del lado de la
  tabla. Una empresa que es cliente y proveedor sigue apareciendo en las dos.
- En pantallas angostas, el menú pasa arriba de la tabla, una opción al lado de la otra.
Alcance: ficha r1-personas-empresas.

## 6. Error al buscar en el Catálogo de productos

Hoy: escribir en el buscador del Catálogo (por ejemplo «h», /catalogo?search=h) rompe la pantalla con un error 500:
column reference "codigo" is ambiguous. La consulta de la tabla une productos con familias_producto as f
(CatalogoResource.php, línea ~101) y las dos tienen codigo; la columna codigo es searchable() sin decir de qué tabla.
Se quiere: que el buscador funcione: buscar y ordenar por productos.codigo y productos.descripcion. Regla general: en
toda tabla cuya consulta une otra tabla, las columnas que se buscan u ordenan llevan el nombre de su tabla; revisar
las demás pantallas con join y buscador por si tienen el mismo error, y que una búsqueda nunca dé un 500 (si algo
falla, la tabla queda vacía con un aviso).
Alcance: ficha del catálogo.

## 7. Finanzas: ordenar el proceso y darle el estilo de la app

Hoy: Finanzas «no se entiende». Seis cajas (Facturas de proveedor, Tablero de pagos, Flujo de caja y conciliación,
Rendiciones, Servicios con vigencia, Para el contador) que son tablas sueltas de Filament o vistas mínimas: el flujo
de caja es una tabla de meses sin gráfico, «Para el contador» es una lista de viñetas, el tablero de pagos se mueve
con botones y usa clases de estilo que no se cargan. No se ve el camino del dinero ni qué hay que hacer hoy. Las usa
sobre todo Tesorería (Lisset).
Se quiere: que Finanzas cuente el camino del dinero que sale —llega la factura → se programa → se paga → se concilia
con el banco → va al contador— con el mismo lenguaje visual de Gerencia de proyectos y Demanda y selección: cuatro
cifras arriba, chips de filtro con su cantidad, tarjetas, panel deslizante al clic, colores por estado (coral
vencido, ámbar por vencer, azul programado, verde pagado o conciliado), montos en S/ con cifras alineadas. Sin tablas
sueltas salvo listas de movimientos. De seis cajas a cinco:
1. Por pagar (une Facturas de proveedor y Tablero de pagos). Cifras: vencido, vence esta semana, programado, pagado
   este mes. Un tablero en tres columnas (Por programar, Programado, Pagado) con tarjetas que se arrastran de una
   columna a otra; dentro de «Por programar», Lisset ordena arrastrando y ese orden se guarda. Cada tarjeta:
   proveedor, número, proyecto, monto, vencimiento con días («vence en 3 días», coral si venció) y aviso si el cruce
   de tres vías no cuadra. Al pasar a Programado pide la fecha y la cuenta; al pasar a Pagado, el número de
   operación. Clic: panel con la factura (detalle, orden, guía, PDF, notas de crédito). «Registrar factura» y «Leer
   factura por XML» arriba.
2. Caja y bancos (une Flujo de caja y Conciliación). Arriba, una tarjeta por cuenta con su saldo de hoy y cuántos
   movimientos faltan conciliar. Debajo, un gráfico de barras del flujo por mes (ingresos y egresos, con lo
   proyectado en tono suave y la línea del saldo acumulado; el mes en que el saldo se vuelve negativo, marcado en
   coral). Debajo, los movimientos de la cuenta elegida con chips «Por conciliar» y «Conciliados»; conciliar es un
   clic en la fila.
3. Fondos y rendiciones. Una tarjeta por fondo entregado (a quién, para qué proyecto, monto, gastado, saldo, días
   abierto, una barra de lo gastado) y su estado (abierto, por rendir, rendido). Clic: panel con sus gastos, cada uno
   con su foto o comprobante y Aprobar / Observar. «Entregar fondo» arriba; «Registrar gasto» y «Leer nota por foto»
   dentro del panel del fondo.
4. Servicios recurrentes (hoy «Servicios con vigencia»: alquileres, seguros, SCTR, internet). Tarjetas por servicio
   con su monto por periodo, próximo pago y vencimiento del contrato; coral si vence en menos de 30 días; botón
   «Orden del periodo» en la tarjeta.
5. Para el contador. Una tarjeta por mes (los últimos seis) con lo que lleva: cuántas ventas, compras y movimientos,
   el total de cada uno y su estado (pendiente, exportado el 05/12 por quién). Descargar los tres archivos desde la
   tarjeta. Aviso si el mes tiene algo sin conciliar o facturas sin XML antes de exportar.
Portada del proceso: con la barra de Finanzas y sus cinco cajas, como los demás procesos. Todo en claro y oscuro, y
que ninguna vista use clases de estilo que la app no carga.
Datos de demo: facturas en las tres columnas (una vencida, una por vencer, una con cruce que no cuadra), dos cuentas
con movimientos por conciliar, un mes del flujo con saldo negativo proyectado, un fondo por rendir con gastos por
aprobar, un servicio por vencer, un mes exportado y uno pendiente.
Alcance: ficha t5-finanzas y navegación (Proceso::cajas() de Finanzas). Cambio grande: si hace falta, lienzo antes
de construir.
