# Observaciones 17 (decimoséptima tanda)

Pedido de Sebastián, desde el 2026-12-04. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. La nube «De dónde sale»: la cuenta hacia abajo, como una boleta, y el porqué

Hoy (MV-146): la nube del margen («Margen hoy → al cierre») pone las dos cuentas en una sola línea de ecuación:
«Hoy ( 0 + −118,077 ) ÷ ( 0 + 3,098,813 ) = −3.8 % → al cierre ( 0 + −577,176 ) ÷ ( 0 + 3,815,006 ) = −15.1 %».
Sebastián no la entiende: los «0 +» son los proyectos terminados (ninguno este año), las dos cuentas van pegadas y no
dice por qué al cierre es peor que hoy.

Se quiere, en todas las nubes del sistema:
1. La cuenta hacia abajo, como una boleta: una línea por concepto, con su nombre a la izquierda y su monto a la
   derecha (cifras alineadas), el signo al inicio (+ / −), una raya, y el resultado en negrita con lo que significa
   («= Pierdes S/ 118,077», «= Ganas S/ 235,600»). Debajo, el porcentaje con su cuenta corta («118,077 ÷ 3,098,813 =
   −3.8 %»). Cada concepto, con su origen y su «Ver» como hoy.
2. Si la cifra tiene dos tiempos, dos boletas, una debajo de la otra, cada una con su título en palabras:
   «Hoy · lo hecho hasta ahora» (Valorizado, − Gastado, − Penalidades) y «Al terminar · cuando se acaben»
   (Venta total, − Gastado ya, − Falta gastar «proyectado», − Penalidades).
3. Nada que valga cero: si un término es 0 (por ejemplo «Terminados: 0 proyectos»), no se muestra en la cuenta; a lo
   sumo una línea chica al final («Ningún proyecto terminado este año»).
4. Una frase final que dice el porqué, calculada con los números: en el margen, «Te falta cobrar S/ 716 k y te falta
   gastar S/ 1,174 k: la pérdida va a crecer» (o «…: el margen va a mejorar» si es al revés); y «Casi todo viene de
   PRY-2026-0001 · Red de datos» cuando un proyecto pesa más de la mitad. En las demás nubes, la frase que corresponda
   (qué término pesa más, contra qué se compara).
5. «Lo que lo forma» (el desglose por proyecto) sigue debajo, con hoy y al terminar.

Alcance: plataforma (componente único de la nube, Desglose) y cada cálculo que arma su cuenta (empezar por el margen
de Así va Techquk y ¿Cuánto se ganó?, y revisar todas las nubes que ya existen).

## 2. La caja como una curva: lo esperado contra lo real, con el mes actual al centro

Hoy (MV-150): seis columnas (este mes y los cinco siguientes) con Entra / Sale / Queda, blancas o coral; la frase «En
febrero te quedarías con − S/ 139 k: S/ 189 k menos que el colchón» no se entiende; y de enero a mayo «Entra + 0»: solo
cuentan las facturas ya emitidas, no lo que se va a facturar en los proyectos en marcha.

Se quiere (diseño validado por Sebastián): reemplazar las columnas por una curva del saldo en el banco, mes a mes:
1. Tres líneas: Real (negra continua: el saldo real al cierre de cada mes pasado, y el de hoy); Esperado (azul
   punteada: lo que se había proyectado para ese mes); Proyectado desde hoy (negra de puntos: a dónde va el saldo si
   todo sigue como va). Leyenda arriba con las tres.
2. Lo esperado se guarda: al empezar cada mes, el sistema guarda una foto de la proyección de caja de los meses que
   vienen; «Esperado» de un mes es lo que decía esa foto. Así se puede comparar después lo planeado con lo que pasó.
3. El colchón como una franja coral suave abajo con su línea punteada («bajo el colchón»); el punto de un mes que cae
   ahí, en coral. Una marca vertical dorada «hoy».
4. Una línea de tiempo continua a través de los años (no se corta en diciembre ni en enero): en el eje, cada mes con
   su nombre corto y, al cambiar de año, una marca vertical tenue con el año («2026 | 2027»). El mes actual siempre al
   centro, con los meses pasados a la izquierda y los que vienen a la derecha (por defecto cinco a cada lado). Se
   navega de izquierda a derecha: flechas ‹ › a los costados, arrastrar o deslizar con el dedo, y la rueda del mouse
   en horizontal; se mueve de a un mes, con transición suave. Hacia atrás, hasta el primer mes con datos; hacia
   adelante, hasta donde haya proyección (12 meses). Un botón «Hoy» vuelve a centrar el mes actual. Fuera de la
   vista, las líneas siguen (no se cortan al navegar).
5. Pasar el mouse por un mes: una guía vertical y, debajo de la curva, cuatro datos: el saldo (real, hoy o
   proyectado), lo esperado, la diferencia (verde si fue mejor, coral si peor) y entra · sale del mes (verde si entró
   más de lo que salió, coral si no); y una frase: «En octubre terminaste con S/ 230 k, S/ 40 k menos de lo que se
   esperaba» / «Hoy tienes S/ 256 k…» / «Si todo sigue como va, en febrero tendrías S/ 210 k…». Clic en un mes: la
   nube «De dónde sale» (boleta, punto 1) con las facturas que entran y los pagos que salen.
6. La frase de alerta, si algún mes proyectado queda corto, dicha como falta y sin signos menos: «En febrero te
   faltan S/ 139 k: tienes que pagar S/ 926 k y vas a tener S/ 787 k. Para no bajar del colchón, consigue S/ 189 k
   antes.» o «En marzo te quedarías con S/ 30 k, S/ 20 k menos que el colchón».
7. Lo proyectado incluye lo que se espera cobrar aunque aún no tenga factura: las valorizaciones futuras de los
   proyectos en marcha según su cronograma o su avance (lo que falta valorizar repartido hasta su fin), con el plazo
   de pago habitual de cada entidad (o 30 días si no hay historia), y las cuotas pactadas de contratos; y en lo que
   sale, los compromisos sin factura (órdenes emitidas, planilla, servicios). En la nube, cada uno con su etiqueta
   «proyectado».

Datos de demo: al menos seis meses pasados con real y esperado (uno mejor y uno peor que lo esperado), proyección de
12 meses con cobros futuros de valorizaciones, y un mes que caiga bajo el colchón.

Alcance: ficha de la portada Techquk y Finanzas (Caja y bancos usa la misma curva y la misma proyección).
