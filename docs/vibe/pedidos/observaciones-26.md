# Observaciones 26 (vigésima sexta tanda)

Pedido de Sebastián, desde el 2026-12-17, en una conversación de diseño en claude.ai. Cada punto se registra como
decisión en docs/traspaso/decisiones.md y actualiza su ficha. Lo marcado **por confirmar** se pregunta antes de
construir (una pregunta, con la recomendada). Se construye después de la tanda 25.

## 1. El clic normal de un filtro sigue sumando y quitando; Ctrl + clic es el atajo de 25.12

Al cerrar 25.12 (Ctrl + clic como en los segmentadores de Excel y Power BI) quedó una pregunta: en Excel y Power BI el
clic normal marca **solo** esa opción. Sebastián: «hazlo como veas conveniente». Se eligió:

1. **El clic normal no cambia:** marca o desmarca esa opción y suma a las que ya estén (la casilla de siempre). Es lo
   que la gente ya conoce del sistema y no obliga a aprender un atajo para elegir dos opciones.
2. **Ctrl + clic** es el atajo de 25.12: con nada marcado, «todas menos esta»; con algo marcado, alterna solo esa.
3. Para «solo esta» sin atajos: al pasar el mouse por una opción aparece a su derecha un enlace chico **«solo»** que
   deja marcada únicamente esa (como el «Solo» de muchos filtros). El aviso de 25.12 queda: «Ctrl + clic: todas menos
   esta».

Esto es elección del agente, no de Sebastián: va en «Supuestos sin confirmar» de la ficha, no en el registro.

## 2. Alt + deslizar arriba o abajo cambia de módulo (según la barra lateral)

Sebastián: «si presiono Control y con los dos dedos me deslizo para arriba o hacia abajo en el touchpad, o con la
rueda del ratón, que se cambie de módulo según la barra lateral de la izquierda». Se le explicó que Ctrl + rueda es el
zoom del navegador y que pellizcar en el touchpad llega como Ctrl + rueda (no se distinguen); eligió la opción
recomendada: **Alt + deslizar**.

1. **Alt + rueda del ratón, o Alt + dos dedos arriba/abajo en el touchpad:** hacia abajo, el módulo siguiente de la
   barra lateral; hacia arriba, el anterior. Lleva a la portada de ese módulo. Es el par vertical de MV-198 (dos dedos
   de lado = submódulos).
2. **Un módulo por gesto:** hace falta un deslizamiento claro (no un roce) y, tras cambiar, una pausa corta antes de
   aceptar otro, para que un deslizamiento largo no salte tres módulos.
3. Mientras cambia, la barra lateral marca el módulo nuevo y aparece un momento su nombre en el centro (el mismo
   aviso que el gesto de submódulos).
4. **Da la vuelta** (Sebastián: «si estoy en el último módulo, Sistema, y bajo con la rueda o el pad, que pase al
   primero, y lo mismo del primero al último»): desde el último, hacia abajo va al primero; desde el primero, hacia
   arriba va al último.
5. **Dirección según la mano, no según el desplazamiento** (Sebastián: «con el pad está al revés: si doy para abajo me
   sube, no quiero eso»). En el touchpad, Windows trae el desplazamiento «natural» (deslizar los dedos hacia abajo sube
   la página), así que el navegador recibe lo contrario de lo que hace la mano. Regla: **mover la mano hacia abajo
   lleva al módulo de abajo** en la barra lateral, con la rueda (girarla hacia uno) y con el touchpad (dos dedos hacia
   abajo).
   - El sistema distingue la rueda del touchpad por cómo llegan los saltos (la rueda da saltos grandes y parejos, de
     100 o 120; el touchpad da muchos pasos chicos y continuos) e **invierte el sentido solo para el touchpad**.
   - Como respaldo, en el menú de la persona (avatar) una opción «Gesto entre módulos con el touchpad: como mis dedos /
     al revés», guardada por persona, por si su touchpad no usa el desplazamiento natural.
6. Solo recorre los módulos que la persona ve en su barra (los de sus permisos), en el mismo orden.
7. No actúa con una ventana al centro o un panel abierto, ni con el cursor dentro de un campo de texto, una lista con
   su propia barra de desplazamiento o un tablero que se desplaza; ahí Alt + rueda no hace nada especial. Ctrl + rueda
   y pellizcar siguen siendo el zoom.

## 3. Facturación y cobranza › Facturas emitidas: «Listo para facturar», la lista por estado en SUNAT y Subir XML

Sebastián sigue mejorando Facturación y cobranza (25.9 fue Cobranzas). Se le explicó de qué trata y el flujo (nace algo
facturable → se emite en el facturador → se sube el XML → al confirmar pasa a Cobranzas y el origen queda facturado →
si algo salió mal, nota de crédito o baja con motivo). Vio los lienzos y dijo: **«ya esa propuesta está bien, me
gusta»**. Lienzos: `lienzos/cobranzas/FacturasEmitidas.dc.html` y `lienzos/cobranzas/SubirXml.dc.html` (datos
inventados). Ficha: `t5-finanzas` (hoy `/facturas-emitidas` es una lista con «Facturar valorización»: se reemplaza).

1. **Portada, un solo techo (25.4):** filtros a la izquierda: **Estado en SUNAT** (Todas, Aceptada, Con observaciones,
   Rechazada, Anulada, con su punto de color), **De dónde sale** (Valorización, Hito con conformidad, Servicio
   mensual, Venta directa, Adicional, Adelanto), **Cobranza** (Por cobrar, Cobrada), **Emitida en** (este mes,
   últimos 3 meses, este año). Arriba: buscador (factura, cliente, proyecto o valorización), **Nota de crédito** y
   **Subir XML** (el principal).
2. **Aviso en coral** por cada factura **rechazada** por SUNAT, arriba de todo: número, cliente, el motivo que devuelve
   SUNAT, «hasta corregirla, esa venta no existe y no se cobra» y el botón **Corregir**.
3. **«Listo para facturar»:** cuántas y cuánto suman («S/ X ya ganados que todavía no se piden») y una tarjeta por
   cada cosa facturable que aún no tiene factura: valorización aprobada, hito con acta de conformidad, venta directa
   entregada con guía, adicional, adelanto. Cada una con su origen, cliente, monto, desde cuándo y **«Subir su XML»**.
   El **servicio mensual** que todavía no toca facturar aparece como **«Programada»** con su fecha.
4. **Cuatro cifras:** Facturado en el mes (solo aceptadas; las de dólares al tipo de cambio del día de emisión), Notas
   de crédito del mes, **Detracción por llegar** (a la cuenta del Banco de la Nación) y **Con problemas en SUNAT**
   (rechazadas y observadas).
5. **La lista en filas** (son muchas: página de 20, 25.2): Factura (o nota), Cliente, De dónde sale, Emisión, Total
   (una nota de crédito en rojo y con «−»), **SUNAT** (etiqueta: verde aceptada, ámbar con observaciones, coral
   rechazada, gris anulada) y **Cobranza** (Por cobrar, Cobrada, Aplicada para una nota, «No se cobra» si fue
   rechazada). Clic en la fila: la ficha de la factura (25.11), que se diseña después.
6. **Subir XML, ventana al centro** (25.11: se cierra con X, Esc o clic afuera): zona para **arrastrar uno o varios
   XML** (el PDF es opcional: si no se sube, el sistema arma uno). Un bloque por XML con: el archivo y su estado en
   SUNAT; **lo que dice el XML** (cliente, RUC, emisión, base, IGV 18 %, total); **de dónde sale, sugerido**: en verde
   si coincide cliente y monto («mismo cliente y mismo monto que la valorización aprobada hace 2 días»), en ámbar si
   el monto no coincide, con la diferencia y tres opciones: **es una parte del hito** (queda el resto por facturar),
   **es el hito completo con descuento** (pide el motivo) o **es de otro origen**; y **cuánto llega** («retiene
   S/ X (3 %); a la cuenta llegan S/ Y», o la detracción). Pie: «Al confirmar, cada factura pasa a Cobranzas y su
   origen queda como facturado», **Cancelar** y **Confirmar N facturas**.
7. La sugerencia de origen es una regla (mismo RUC, mismo monto, origen listo para facturar), no IA: la persona
   siempre confirma. La consulta a SUNAT en el demo deja resultados ya puestos (regla 7 de AGENTS.md).

## 4. La ficha de la factura

Clic en una fila de Facturas emitidas (26.3). Sebastián: «sí, me gusta». Lienzo: `lienzos/cobranzas/FichaFactura.dc.html`
(la factura del hospital, S/ 142,300.00). Reemplaza la ficha de MV-110 en cómo se ve; lo que ya hace se conserva.

1. **Encabezado:** «‹ Volver a Facturas emitidas» (25.11), «Factura F001-…» con sus etiquetas (estado en SUNAT y de
   cobranza), cliente (enlace a su ficha de Cobranzas), RUC, emisión y crédito. Botones: **PDF**, **XML y CDR**,
   **«Corregir o vender ▾»** (menú: Nota de crédito, total o parcial con motivo; Nota de débito, intereses o un cargo
   pactado; Vender la factura (factoring), con su descuento; **Dar de baja**, en coral, anula ante SUNAT con motivo) y
   **+ Registrar cobro**.
2. **Cuatro cifras:** Total facturado (base + IGV), **Llegará a la cuenta** (ya sin retención o detracción), Cobrado y
   **Vence** (fecha y en cuántos días).
3. **De dónde sale:** el origen (valorización, hito, servicio mensual, venta directa…) con su contrato, el proyecto
   (enlace), el avance y «Ver la valorización» (o el origen que sea).
4. **Lo que dice la factura:** sus líneas (en una valorización, las partidas del mes) y la escalera base · IGV · total
   · retención o detracción · llega.
5. **Columna derecha:** **Su cobranza** con la misma tira de 5 fases de 25.9 (lo hecho claro, lo en curso parpadea) y
   la frase del siguiente paso, más «Ver en Cobranzas ›»; **Notas de crédito y débito** (o «Ninguna…»); **Historial**
   (XML subido, aceptada por SUNAT, entregada, cambios del MEF, cobros).

## 5. Una barra que filtra mide cuántas tarjetas abre, no cuánto dinero

Sebastián, con una captura de la barra de antigüedad de Cobranzas (25.9): «el tamaño de cada barra debe ir en
relación con el número de tarjetas asociadas». Lienzo actualizado: `lienzos/cobranzas/Cobranzas.dc.html`.

1. **Cobranzas:** cada tramo de la barra de antigüedad (0–30, 31–60, 61–90, más de 90) mide **cuántos clientes**
   (tarjetas) aparecen al tocarlo, no cuánto deben. Un cliente con deuda en dos tramos cuenta en los dos, igual que
   en el filtro de la izquierda. Debajo de cada tramo: «0–30 días · 4 clientes» y su monto.
2. **Regla para todo el sistema:** toda barra partida que filtra al tocarla reparte su ancho según la cantidad de
   tarjetas o filas que abre cada parte, y el número coincide con el del filtro de la izquierda. El dinero va escrito
   debajo, no en el ancho.

## 6. Facturación y cobranza › Conciliación bancaria: cada movimiento del banco con su pareja

Se le explicó el flujo (subir el estado de cuenta → el sistema busca la pareja de cada movimiento → confirmar los que
coinciden → resolver los que no tienen pareja → la diferencia baja a cero) y vio el lienzo: **«ya está bien»**.
Lienzo: `lienzos/cobranzas/Conciliacion.dc.html` (datos inventados; los botones funcionan). Ficha: `t5-finanzas`
(hoy Conciliación ya empareja abonos con facturas: cambia cómo se ve y se suman los cargos y lo que no tiene pareja).

1. **Un solo techo (25.4).** A la izquierda, la caja de **cuentas** (BCP soles, Interbank dólares, Banco de la Nación
   de detracciones…), cada una con «N por conciliar» o «al día»; debajo, filtros: Coinciden · Para revisar · Sin
   pareja (con su punto de color y cantidad) y Tipo: Entradas (abonos) · Salidas (cargos). Arriba: buscador (glosa,
   monto, cliente o proveedor) y **Subir estado de cuenta** (el principal).
2. **Franja:** saldo **según el banco** (con su fecha), saldo **según el sistema** y la **Diferencia** en su recuadro:
   ámbar con «N movimientos por conciliar» mientras haya, y **verde con «Cuadrado: el banco y el sistema dicen lo
   mismo»** cuando llega a cero. Debajo: cuándo se subió el estado de cuenta y cuántos movimientos trae.
3. **Cada movimiento es una fila de dos lados:** a la izquierda **lo que dice el banco** (fecha, la glosa tal cual en
   letra de máquina, el monto: entradas en verde, salidas en rojo con «−»); una flecha; a la derecha **su pareja** en
   el sistema y **por qué** («monto exacto de lo que llega y su RUC en la glosa», «estaba programado para hoy en Por
   pagar»…).
4. **Tres bloques:**
   - **Coinciden** (verde): cobros de facturas, pagos a proveedores, planilla. Cada uno con **Confirmar** y
     **Cambiar**, y arriba **«Confirmar los N»**.
   - **Para revisar** (ámbar): se parece pero no es igual (un pago parcial: «debe S/ 28,500.00, quedarían
     S/ 13,500.00»). Botones: **«Es este cobro parcial»** y **Elegir otro**.
   - **Sin pareja** (coral): no hay nada en el sistema. Para cargos del banco (ITF, comisión) se ofrece **Registrar**
     como gasto directo con su centro de costo (por defecto Administración; toda línea de costo tiene destino). Para un
     abono sin factura: **Buscar factura** o **Saldo a favor** del cliente (si el RUC es de un cliente, se dice quién).
5. **Al confirmar o registrar**, la fila queda «✓ Conciliado» en verde, los cobros pasan a Cobranzas, los pagos a Por
   pagar, y la diferencia y los contadores bajan en el momento.

## 7. Facturación y cobranza › Valorizaciones: una tarjeta por contrato y su ficha mes a mes

Se le explicó qué es una valorización y su flujo (Borrador → Presentada → Aprobada → Facturada → Cobrada) y vio los
lienzos: **«ya está bien»**. Lienzos: `lienzos/cobranzas/Valorizaciones.dc.html` y
`lienzos/cobranzas/FichaContratoVal.dc.html`. Ficha: `t4-valorizaciones` (hoy `/valorizaciones?contrato=…` es una
tabla por contrato; el cálculo —avance por partida, reajuste K, amortizaciones, retención, penalidad, neto— no cambia:
cambia cómo se ve).

1. **Portada `/valorizaciones` (sin contrato), un solo techo:** filtros Valorización del mes (Todas, Borrador,
   Presentada, Aprobada por facturar, Facturada), **Avance frente al plazo** (Adelantada, A tiempo, Atrasada: más o
   menos de 2 puntos), Línea de solución. Arriba: buscador (contrato, entidad u obra) y **+ Nueva valorización**.
   Cuatro cifras: Aprobadas por facturar, Presentadas esperando a la entidad (con la fecha en que vence su plazo),
   Borradores del mes (hasta cuándo se presentan), Adelantos por amortizar.
2. **Una tarjeta por contrato que valoriza** (2 por fila; toda la tarjeta abre su ficha, 25.11): código, entidad,
   obra, monto; **barra de avance con una marca de lo que debería llevar a hoy** (programado) y «Adelantada / A tiempo
   / Atrasada N puntos»; la valorización del mes con la **tira de 5 fases** de 25.9 (lo hecho claro, lo en curso
   parpadea: en borrador parpadea «Borrador», presentada parpadea «Aprobada», aprobada parpadea «Facturada»…), y la
   frase del siguiente paso con su color (coral si la obra va atrasada: «riesgo de penalidad»).
3. **Ficha del contrato** (la de hoy con `?contrato=`): «‹ Volver a Valorizaciones»; título de la obra, contrato,
   entidad, firma, plazo y enlace al proyecto; botones **Registrar adelanto** y **+ Valorización de <mes>**. Cuatro
   cifras: Monto del contrato, Valorizado (% y cuánto falta), **Adelanto directo** (por amortizar y cuándo vence su
   carta fianza), Cobrado. Gráfico **«Avance frente al plazo»** mes a mes: barra gris lo programado acumulado, barra
   turquesa lo real (coral suave si quedó por debajo).
4. **Valorizaciones mes a mes, desplegables** (la más reciente abierta): nombre y mes, avance del mes y acumulado, tira
   de fases con su frase, **Neto a facturar**. Abierta: **Avance por partida** (precio contractual, % antes, % este
   mes, monto) y **«Del avance al neto»**: avance del mes, + reajuste (K), − amortización del adelanto, − amortización
   de materiales y − retención si aplican, − penalidad, = neto (con IGV). Si está aprobada: **«Ir a facturarla»**
   (lleva a Facturas emitidas, donde ya está en «Listo para facturar», 26.3).
5. Los montos del demo cuadran entre pantallas: la valorización aprobada es la misma que muestra «Listo para facturar»,
   la facturada es la factura de la ficha 26.4 y su depósito es el de la Conciliación 26.6.

## 8. Cambiar de módulo: de uno en uno con los botones del ratón, y con una ventana tipo Alt+Tab con Alt

Sebastián amplía 26.2: «el color del recuadro con el nombre del módulo que aparece… si toca Mien debería ser dorado, y
así para todos con su respectivo color»; «para desplazarse linealmente, con clic más anticlic más desplazarse; pero para
que aparezca esa ventana tipo cuando te mueves entre apps en Windows, eso se activa con Alt… que aparezcan los íconos
originales». **Manda sobre 26.2 donde se crucen**; lo demás de 26.2 sigue (sigue a la mano, da la vuelta, solo los
módulos de la persona, no actúa dentro de campos, ventanas o paneles).

1. **El aviso con el nombre del módulo** que aparece al cambiar lleva **el color de la franja de ese módulo**
   (MV-160): Mien dorado, Misionales turquesa, Estratégicos azul noche, De Apoyo morado, Sistema índigo. Fondo del
   color y texto en blanco (o el tono oscuro de la franja si el blanco no se lee, como en el dorado), con el ícono del
   módulo a la izquierda.
2. **De uno en uno, sin teclado:** con el **clic izquierdo presionado** y la rueda o dos dedos en el touchpad, se
   pasa al módulo siguiente o anterior (un módulo por paso, como 26.2). Sebastián lo corrigió: «que sea con clic
   izquierdo» (no el derecho). Al soltar, no se selecciona texto ni se activa lo que estaba bajo el cursor si hubo
   desplazamiento; un clic normal, sin rueda, sigue siendo un clic.
3. **Con Alt, la ventana de módulos (como Alt+Tab de Windows):** al mantener **Alt** un instante (o al girar la rueda
   con Alt presionado) aparece al centro, sobre la pantalla oscurecida, una fila con **los íconos originales de los
   módulos** (los de la barra lateral), cada uno en su recuadro con el color de su franja, en el orden de la barra. El
   módulo actual aparece marcado (más grande, con borde y su nombre debajo).
   - Con Alt presionado, la rueda o los dos dedos **mueven la marca** de un ícono al siguiente (sigue a la mano, da la
     vuelta); también las flechas ← →.
   - **Al soltar Alt** se va al módulo marcado. **Esc** cierra sin cambiar. Clic en un ícono también lleva.
   - Si hay muchos módulos, la fila pasa a dos filas; nunca sale de la pantalla.
   - Alt solo y soltado rápido, sin moverse, no hace nada (y no debe abrir el menú del navegador).
5. **Diseño de la ventana (Sebastián eligió la propuesta A y pidió «algo más creativo, más bonito»; lienzo
   `lienzos/modulos-alt/VentanaModulos.dc.html`):** vidrio oscuro sobre la página difuminada; arriba «Ir a · mantén
   Alt y apunta con el ratón» y, a la derecha, «Estás en <módulo>» con un punto que brilla. Los módulos van en
   **islas por franja** (Lo tuyo dorado, Estratégicos lavanda, Misionales turquesa, De apoyo morado, Plataforma
   índigo), cada isla con su tinte, su borde y su etiqueta con un punto que brilla; los íconos originales en el tono
   claro de su franja, sobre un cuadrado de vidrio. Un punto blanco bajo el módulo en el que estás. Abajo, el
   **elegido en grande**: su ícono, su nombre, su franja en su color y su descripción; a la derecha, cómo se usa.
6. **El ratón manda** (Sebastián: «con Alt presionado solo que permita mantener esa ventana, pero el ratón manda qué
   ícono se anima, se resalta… quiero las animaciones ahí»): mientras Alt está presionado la ventana se queda; **pasar
   el ratón** sobre un ícono lo elige (la rueda, los dedos y las flechas también siguen sirviendo); **al soltar Alt**
   se entra al elegido; un clic también entra.
7. **Animaciones:** la ventana entra con un fundido y un pequeño crecimiento; el ícono elegido **se levanta, flota
   suave arriba y abajo**, se rellena con el degradado de su color con aro blanco y resplandor que **late**, un **anillo
   que se expande** a su alrededor, y su dibujo da un **saltito con giro** al ser elegido; el resto queda un poco
   apagado. Con «reducir movimiento» del equipo, nada se mueve: queda resaltado y quieto.
8. **Sigue el tema** (Sebastián: «si es modo claro que sea claro y si es oscuro que sea oscuro esa ventana»): en modo
   oscuro, el vidrio oscuro con los íconos en el tono claro de su franja; en **modo claro**, vidrio blanco sobre la
   página apenas oscurecida, islas con el tinte claro de su franja, íconos en el color fuerte de su franja sobre
   cuadrados blancos, textos oscuros. El elegido se ve igual en los dos (degradado de su color, aro y resplandor).
   Lienzo del claro: `lienzos/modulos-alt/VentanaModulosClaro.dc.html` (la misma pieza con `modo="claro"`).
9. **Flechas en las cuatro direcciones** (Sebastián: «que permita navegar con las flechas también, y hay arriba y abajo;
   quizás hoy no, pero si agregaran más módulos, pues sí»): con Alt presionado, **← →** mueven al ícono anterior o
   siguiente (dan la vuelta) y **↑ ↓** pasan a la fila de arriba o de abajo, al ícono más cercano en esa columna. Hoy
   los 12 módulos caben en una fila y ↑ ↓ no hacen nada; cuando no quepan (más módulos o pantalla angosta), las islas
   bajan a una segunda fila y ↑ ↓ funcionan entre filas (y dan la vuelta de la última a la primera). Las indicaciones
   de abajo muestran ← → ↑ ↓.
10. **En el touchpad, clic izquierdo + dos dedos: se detecta como arrastre, no como rueda** (Sebastián: «cuando
    presiono clic izquierdo y me desplazo para arriba o abajo no me hace caso»; se le ofreció Alt + dos dedos y
    respondió «en el touchpad, clic izquierdo más dos dedos»). Con el pad apretado, Windows no manda desplazamiento
    (rueda) al navegador: lo convierte en **arrastre** (el cursor se mueve con los dedos y el botón sigue apretado).
    Por eso, además de clic izquierdo + rueda (ratón), el sistema reconoce el **arrastre vertical con el clic
    izquierdo apretado**:
    - cuenta si el cursor se mueve claramente en vertical (al menos unos 60 px, casi sin moverse de lado) mientras el
      botón sigue apretado; hacia abajo, el módulo de abajo (sigue a la mano, sin inversión: el arrastre ya va con los
      dedos); un módulo por arrastre; da la vuelta;
    - **no** cuenta si el arrastre empezó sobre texto que se puede seleccionar, un campo, un enlace, un botón, algo que
      se arrastra (tarjetas de un tablero, filas que se reordenan) o una barra de desplazamiento: ahí el arrastre sigue
      haciendo lo suyo. Sí cuenta sobre fondos, espacios vacíos, encabezados y la barra lateral;
    - al cumplirse, se cancela la selección de texto que se haya empezado y aparece el aviso del módulo (ítem 1).
    Alt + dos dedos (la ventana) sigue sirviendo también en el touchpad.
11. **Shift + dos dedos, de uno en uno** (Sebastián probó clic izquierdo + dos dedos en su touchpad y «no funciona»;
    propuso Fn, «porque está al lado de la tecla Windows». Fn no llega al navegador: la maneja el teclado. Se le
    preguntó y eligió la recomendada: **Shift**). Con **Shift + dos dedos** en el touchpad (o Shift + rueda en el
    ratón) se pasa al módulo de arriba o de abajo, uno por gesto, siguiendo a la mano y dando la vuelta, igual que el
    clic + rueda.
    - Ojo: con Shift el navegador convierte el desplazamiento vertical en horizontal (llega en `deltaX` y no en
      `deltaY`); se toma el eje que traiga movimiento.
    - Si el cursor está sobre algo que se desplaza de lado (una tabla ancha), Shift + rueda sigue desplazándolo de lado
      y no cambia de módulo.
    - Clic izquierdo + rueda (ratón) y el arrastre con el clic (26.8.10) se quedan; Alt + dos dedos (la ventana)
      también. Las indicaciones de la ventana suman «Shift + dos dedos: de uno en uno».
4. Para la ficha: es la misma pieza para todos los procesos; los colores e íconos salen del registro de procesos, no se
   escriben a mano.

## 9. Un caso de punta a punta creado con los botones: `php artisan demo:caso-completo`

Sebastián: «¿podrías seguir un caso de punta a punta? Créalo en el sistema pero usando las botoneras… y ármame un
documento para guiarme y ver lo que está, para saber que sí funciona». Se le preguntó cómo (el agente de diseño no
tiene acceso a su app) y eligió la opción recomendada: **un comando que recorre el caso con las mismas acciones que
usan los botones, y una guía**. La guía (con las cifras exactas y los 20 pasos) está en claude.ai: «Caso de punta a
punta: cámaras del parque de Puerto Arena».

1. **El comando** `php artisan demo:caso-completo` ejecuta el caso **llamando a las acciones registradas** (las mismas
   clases que ejecutan los botones: `CrearCuenta`, `CrearOportunidad`, `CalificarOportunidad`, `CrearPresupuesto`,
   `AgregarPartidaPresupuesto`, `CrearCotizacion`, `EnlazarPresupuestoCotizacion`, `EmitirCotizacion`,
   `AceptarCotizacion`, `GanarOportunidad`, las del contrato, requerimiento, cuadro comparativo, orden, recepción,
   tareo, factura de proveedor, pago, valorización, subir XML, cobro, conciliación y cierre), como el usuario de
   desarrollo y con sus permisos. **Nunca** inserta filas por debajo: si un paso falla en el comando, fallaría en la
   pantalla. Si una pantalla no tiene su acción registrada (lógica todavía en Filament), se anota como atajo y se usa
   el servicio que llama esa pantalla.
2. **Salida:** cada paso numerado como en la guía, con ✓ y la cifra que dejó («9 · Órdenes: S/ 29,300.00 y
   S/ 12,400.00 · comprometido S/ 41,700.00 ✓») o ✗ con el error; al final, las URL de cada pantalla del caso
   (oportunidad, presupuesto, cotización, proyecto, contrato, requerimiento, órdenes, almacén, tareo, por pagar,
   valorizaciones, facturas, cobranzas, conciliación) y la tabla de la comprobación final.
3. **El caso** (datos inventados, todo marcado `CASO-DEMO`): Municipalidad Distrital de Puerto Arena (entidad, agente
   de retención), oportunidad «Cámaras del parque central», línea Videovigilancia. Presupuesto de costo
   S/ 54,000.00: 01 Cámaras y grabación S/ 30,000.00, 02 Red y energía S/ 12,000.00, 03 Instalación y pruebas
   S/ 9,000.00 (mano de obra), gastos generales S/ 3,000.00. Cotización aceptada S/ 67,500.00 sin IGV (margen 20 %);
   contrato S/ 79,650.00 con IGV, con carta fianza. Real: orden 1 (12 cámaras IP × S/ 1,850.00 + grabador
   S/ 7,100.00 = S/ 29,300.00), orden 2 S/ 12,400.00 (excede la partida 02 en 3.3 %: se aprueba con motivo), tareo
   150 h × S/ 62.00 = S/ 9,300.00 en la partida 03, gastos generales S/ 2,800.00 (comisión de la carta fianza por Por
   pagar y movilidad por una rendición). Costo real S/ 53,800.00. Valorización 1 (60 %, neto S/ 47,790.00, retención
   S/ 1,433.70, llega S/ 46,356.30) y 2 (40 %, S/ 31,860.00, retención S/ 955.80, llega S/ 30,904.20); cada una con su
   factura por XML de ejemplo (en el repo, generado por el comando, estado SUNAT ya sembrado) y su cobro conciliado con
   un estado de cuenta de ejemplo. Cierre con lo aprendido. **Margen real S/ 13,700.00 (20.3 %).**
4. `--de-nuevo` borra **solo** lo marcado `CASO-DEMO` (en orden inverso, por los servicios de anular donde existan) y
   lo vuelve a crear; no toca nada más ni hace `migrate:fresh`.
5. Las cifras de la comprobación final las calcula la misma pieza que usan las pantallas («Resultado real», «Margen por
   proyecto»): el comando no las recalcula a su modo.
6. Si un paso no se puede hacer porque falta algo en el sistema, el comando lo dice (✗ con la razón) y sigue con lo que
   pueda; eso es justo lo que Sebastián quiere saber.
