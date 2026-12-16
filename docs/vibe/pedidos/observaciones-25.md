# Observaciones 25 (vigésima quinta tanda)

Pedido de Sebastián, desde el 2026-12-16, en una conversación de diseño en claude.ai. Cada punto se registra como
decisión en docs/traspaso/decisiones.md y actualiza su ficha. Lo marcado **por confirmar** se pregunta antes de
construir (una pregunta, con la recomendada).

## 1. La barra del proceso, al bajar, se encoge: las mismas cajas, solo con el nombre

Sebastián: «quiero que, por ejemplo, estoy en un módulo, cuando baje y se oculten los íconos de los submódulos de la
parte superior, quiero que se quede un remanente, pero solo el nombre». Ante una primera propuesta de una tira de
pestañas distinta, aclaró: «pero que tenga ese resaltado, o sea, es eso: que cuando baje, la caja solo muestre los
nombres y todo lo demás sigue». Vista la propuesta: «anótalo para la siguiente tanda». Lienzo:
`lienzos/barra-proceso/BarraProceso.dc.html` (panel 2; datos inventados). Ficha: `r1-inicio-procesos` (la barra del
proceso; convive con el gesto de dos dedos de MV-198).

1. **En toda pantalla de un proceso** (todos los módulos, no solo Abastecer), cuando al bajar la barra del proceso
   —las cajas de los submódulos con su ícono y nombre— sale de la vista, **las mismas cajas se encogen y quedan pegadas
   arriba**, bajo la barra superior.
2. **Encogidas pierden solo el ícono:** conservan su orden, su nombre, su borde y **el resaltado de la caja actual**
   (el mismo azul de hoy, texto blanco). Si un nombre no cabe, pasa a dos líneas; no se corta con «…».
3. **Todo lo demás sigue igual:** el contenido de la pantalla no se mueve ni cambia; la barra encogida va encima, con
   una sombra suave para separarla. Al volver arriba, las cajas recuperan su tamaño con ícono (sin salto: el cambio
   es suave).
4. **Clic en una caja encogida** va a ese submódulo, igual que la caja grande. El gesto de dos dedos entre submódulos
   (MV-198) sigue funcionando.
5. En el celular, la barra encogida se desplaza de lado si no caben todas (declara `overflow-x: auto`, para que el
   gesto la respete).

## 2. Un largo fijo para toda lista de tarjetas: Oportunidades se acorta

Sebastián: «en oportunidades, la lista hacia abajo de las tarjetas de las oportunidades es muy larga, acórtala; hay que
tener un largo predeterminado para todos». Hoy MV-191 pagina toda lista de tarjetas con el mismo pie, pero cada
pantalla elige su tamaño y quedaron muy distintos: **Mis oportunidades 24** y **Proyectos 24** (ocho filas de tres),
Herramientas 12, Campañas y Acuerdos 9, Cotizaciones, Presupuestos, Contratos, Catálogo, Personas y Lo aprendido 8,
Requerimientos, Subcontratos y Necesidades 6.

1. **Un solo largo para todas las listas de tarjetas: 9 por página** (tres filas de tres), en un solo lugar del
   componente de MV-191 (`PaginaDeTarjetas`), sin que cada pantalla ponga su número. Mis oportunidades y Proyectos
   pasan de 24 a 9; las demás, a 9.
2. **Las listas en filas** (no tarjetas: Órdenes, Almacén › Stock, Movimientos, Ítems) también tienen un largo fijo
   común: **20 filas por página**, con el mismo pie.
3. **Las tarjetas «Por calificar»** de Mis oportunidades (solo en la primera página) cuentan dentro de las 9.
4. Se actualiza MV-191 en `docs/convenciones/interfaz.md` («el tamaño de página llena la pantalla sin pasar de unas
   cuatro filas») por la regla fija: 9 tarjetas o 20 filas, en todo el sistema.
5. **Por confirmar** solo si en alguna pantalla 9 se ve corto o raro (por ejemplo, una de dos columnas): recomendado
   dejar 9 igual, para que todo el sistema mida lo mismo.
