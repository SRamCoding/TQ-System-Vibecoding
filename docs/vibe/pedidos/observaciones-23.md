# Observaciones 23 (vigésima tercera tanda)

Pedido de Sebastián, desde el 2026-12-15. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. El catálogo de productos conectado a las líneas de solución: un solo árbol Línea › Familia › Subfamilia

Pedido de Sebastián: «el producto DEBE estar conectado a su línea de solución». Analizado y decidido punto por punto
(D1 a D7 y la regla de dónde se crean las líneas).

Hoy (vibecoding): `productos.linea_solucion_id` existe pero es opcional, y el formulario del ítem tiene un selector
«Línea de solución» suelto, aparte de «Familia». Las familias (MV-172) son dos niveles (familia › subfamilia) sin
relación con las líneas. Las líneas son el catálogo amplio de Listas (22.3, MV-195). C4 (`CatalogoService::buscar()`
y `resumen()`, `ResumenProducto`, `CatalogoEnMemoria`) no trae la línea. Las líneas de una cotización no guardan
línea. El margen objetivo (25 %) y el mínimo (22 %) son parámetros globales. En el repo original, `productos` ni
siquiera tiene la columna (migración del plan 2.60: «llegan con la tarea completa del catálogo»).

Se quiere:

1. **D1 · Una sola línea por producto: la de su «casa»** (a qué negocio pertenece; quién define su margen y mantiene
   su precio), no dónde se vendió. Sin tabla intermedia. La línea de una **venta** la pone la oportunidad: un switch
   PoE es de Redes y cableado aunque se venda en una oportunidad de Videovigilancia, y esa venta cuenta para
   Videovigilancia.
2. **D3 · Un solo árbol: Línea › Familia › Subfamilia** (Sebastián: «¿no es confuso tener dos etiquetas?»). Las
   familias de primer nivel cuelgan de una línea de solución (`familias_producto` suma la línea, obligatoria en las de
   primer nivel; las subfamilias la toman de su familia). El producto **no elige la línea aparte**: elige su lugar en
   el árbol (su subfamilia) y la línea sale de ahí. Se quita el selector suelto «Línea de solución» del formulario del
   ítem; el selector «Familia» muestra «Línea › Familia › Subfamilia». Ejemplos: Videovigilancia › Cámaras › Domo;
   Redes y cableado › Switches › PoE; Energía › UPS; Cómputo y servidores › Computadoras; Centro de datos › Servidores
   de rack. Las familias de la demo que mezclan negocios se parten (por ejemplo, «Cómputo › Servidores» → «Centro de
   datos › Servidores de rack» y «Cómputo y servidores › Computadoras»).
3. **D2 · Obligatoria.** `productos.linea_solucion_id` pasa a `NOT NULL` (regla 5) y siempre es la de su familia: la
   guarda el servicio del catálogo al crear el ítem o al moverlo de familia (no se elige a mano; si la familia cambia de
   línea, sus ítems se actualizan en la misma operación). Todo producto tiene familia (deja de existir «Sin familia»).
   Para lo que no encaja en ninguna línea: rama fija **«Otra › General»**. Si una línea se desactiva, sus familias ya no
   se ofrecen para ítems nuevos, pero los ítems que ya están la conservan y se ve «(desactivada)». Factories y
   sembradores: toda familia con línea y todo ítem con familia; los de la demo se reparten en el árbol nuevo.
4. **Dónde se crean las líneas: solo en Directorio y catálogos › Listas › Líneas de solución** (22.3), nunca desde el
   Catálogo de productos ni en el código. En el Catálogo se crean **familias y subfamilias dentro de una línea que ya
   existe**: «+ Nueva familia» pide primero la línea (solo activas); si no está, el selector muestra el enlace «¿No está
   la línea? Créala en Listas ›» (solo con el permiso de crear líneas).
5. **El Catálogo en tarjetas (22.1)** sigue con una tarjeta por familia, ahora **agrupadas bajo el nombre de su
   línea** (encabezado con el ícono de la línea, MV-195); el filtro y las cifras pueden filtrarse por línea. La ventana
   de la familia muestra arriba su línea.
6. **D4 · Una cotización puede mezclar productos de varias líneas: no se bloquea nada.** Solo se analiza:
   - en la ficha de la cotización, su **composición por línea** (una barra con cuánto de su monto es de cada línea de
     producto);
   - en «Así va Techquk», una sección **«Por línea de producto»**: margen por línea de producto (de los renglones de
     cotizaciones aceptadas) y la **mezcla de lo vendido** («de cada S/ 100 vendidos en Videovigilancia, S/ 18 fueron
     de Redes y S/ 7 de Energía»: línea de la oportunidad contra línea del renglón), cada cifra con su «De dónde
     sale» (MV-173) y con el selector de periodo (21.2). Si la sesión ve un mejor lugar, una sola pregunta.
7. **D5 · La línea queda como foto en cada renglón de la cotización**, igual que el precio y el costo: al agregar un
   producto se copia su línea al renglón (`linea_solucion_id` en `cotizacion_lineas`, obligatoria). Si después el
   producto cambia de rama, lo vendido no se mueve. Los renglones libres y los que vienen del presupuesto toman la línea
   de la oportunidad, y se puede cambiar.
8. **D6 · Margen por línea preparado, sin decidir números.** `lineas_solucion` suma margen objetivo y margen mínimo
   (opcionales, 0 a 99.99), editables en la ventana de la línea (Listas). La cotización toma el objetivo y el mínimo de
   la línea de **su oportunidad**; un producto nuevo toma como margen objetivo de partida el de **su línea**; si la
   línea no tiene, se usa el parámetro global de hoy (25 % y 22 %). Sin nada cargado, todo funciona como ahora. Los
   números reales los decide Gerencia Comercial (sigue en `pendientes.md`).
9. **D7 · La lista de líneas no frena nada:** es la de 22.3; si Gerencia define otra, se cargan, desactivan y mueven
   familias de rama sin tocar el sistema.
10. **C4:** `ResumenProducto` suma la línea (id y nombre, obligatoria) y la familia (nombre con su ruta);
    `CatalogoService::buscar()` suma un parámetro opcional «línea preferida»: con él, los productos de esa línea salen
    primero, sin excluir a los demás; el selector de productos de la cotización lo usa con la línea de la oportunidad.
    `CatalogoEnMemoria::agregar()` suma la línea con un valor por defecto. Presupuesto no cambia.

Datos de demo que deben verse: el árbol con al menos cinco líneas con familias (Videovigilancia, Redes y cableado,
Energía, Cómputo y servidores, Centro de datos) y «Otra › General»; una línea desactivada con un ítem que la conserva;
una cotización aceptada de Videovigilancia con switches (Redes) y una UPS (Energía) para que la composición y la mezcla
se vean; una línea con margen propio cargado y las demás usando el global.

Traspaso al repo original (anotar en la ficha, para cuando se importe): cambia la costura C4 (se registra en el ADR
0020); la migración de `productos` nace con `linea_solucion_id` y `familia_producto_id` `NOT NULL` (ADR 0010, aún
editables); pruebas a escribir allá: la base rechaza un producto sin línea o sin familia; la línea del producto es la
de su familia y se actualiza al moverlo; `resumen()` devuelve línea y familia; `buscar()` con línea preferida ordena sin
excluir; la cotización copia la línea al agregar un producto y no la cambia si después cambia la del producto; un
renglón libre toma la de la oportunidad; el margen sale de la línea y, si no tiene, del global; el selector muestra la
línea desactivada que el ítem ya tiene; arquitectura en verde (Catálogo no lee modelos de Oportunidades); escenarios
del v4 con los mismos números.

Alcance: cruza módulos (Catálogo, Listas/Núcleo, Cotizaciones, Oportunidades por la línea, Así va Techquk; costura C4).
