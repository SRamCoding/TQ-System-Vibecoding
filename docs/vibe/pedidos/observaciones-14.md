# Observaciones 14 (decimocuarta tanda)

Pedido de Sebastián, desde el 2026-12-03. Cada punto se registra como decisión en docs/traspaso/decisiones.md y
actualiza su ficha.

## 1. Mien: que responda «¿qué tengo que hacer hoy?»

Hoy: Sebastián dice que en Mien «no se entiende nada». Arriba, tres tarjetas sueltas que aporta cada módulo (Mi
agenda, Mis aprobaciones, Por aprobar margen), cada una por su lado; debajo, «el tablero de tu rol»
(MiTablero::seccionParaMien) con una pestaña por cada rol que la persona puede ver (Jefatura, Almacén, Tesorería,
Comercial, Gerencia), cuatro cifras y tres listas. Con varios permisos salen varios tableros. El tablero de rol usa
clases de estilo que la app no carga (grid-cols-*, uppercase, space-y-*), así que se ve desarmado. Nada dice qué
hacer hoy.

Se quiere: Mien como la mesa de trabajo de la mañana: bonito, cálido (el dorado de Mien como acento), pero
profesional y que se entienda en segundos. De lo urgente a lo que solo se mira:

1. Cabecera con saludo y anillo. Tarjeta ancha con borde dorado suave y un círculo dorado muy tenue de fondo en la
   esquina (decorativo). A la izquierda: fecha y hora en dorado («Jueves 3 de diciembre · 12:32»), el saludo según la
   hora («Buenos días / Buenas tardes / Buenas noches, Sebastián») y una frase que dice por dónde empezar: «Te
   quedan 5 cosas para hoy. Empieza por la aprobación de Ronal: lleva 2 días esperando» (la más urgente y por qué).
   A la derecha, un anillo de avance del día dorado («2/7 resueltos»), que se llena con una animación al entrar y
   avanza cada vez que se resuelve un pendiente.
2. La línea del día. Una barra de 8:00 a 19:00 con las citas de la agenda como puntos con su hora y nombre corto,
   lo transcurrido en dorado claro y una marca vertical «ahora» que avanza sola. Clic en una cita: su detalle.
   Reemplaza a la tarjeta «Mi agenda».
3. «Para hoy», agrupado por urgencia (columna ancha, a la izquierda): etiquetas pequeñas URGENTE · 2 (coral),
   ESTA SEMANA · 2, PARA SABER · 1. Cada pendiente es una fila-tarjeta redondeada: ícono de su módulo en un cuadrito
   del color de su urgencia, qué es en negrita («Aprobar margen de 9 %»), debajo en tenue su módulo y el detalle
   («Cotizaciones · COT-0041 · pidió Ronal hace 2 días»), y a la derecha su acción: en los urgentes, botón dorado
   lleno (Aprobar, Programar); en los demás, botón con borde (Revisar, Ver). La acción se hace ahí mismo o abre su
   panel; al resolverse, la fila se va con una animación corta y el anillo avanza. Al entrar, las filas aparecen una
   tras otra (≈90 ms entre cada una). Todos los pendientes accionables de la persona, de cualquier módulo y según
   sus permisos; «Mis aprobaciones» y «Por aprobar margen» dejan de ser tarjetas y pasan aquí. Sin pendientes:
   «Nada pendiente para hoy» con la carita contenta. Agrupa cuando hay muchos del mismo tipo («Aprobar 6 gastos de
   fondos» con un clic que los abre todos), para que la lista no se vuelva interminable, pero sin esconder ninguno.
4. «Cómo va lo tuyo» (columna derecha): cuatro cifras de su rol en tarjetas pequeñas de 2 × 2, cada una con un mini
   gráfico de tendencia (últimas semanas) o una nota corta («+1 esta semana»); los valores malos en coral o ámbar.
   Si la persona tiene varios roles, una píldora dorada «Jefatura ▾» para elegir (se recuerda el último), no varios
   tableros apilados. Para Jefatura, las cuatro son:
   - En ejecución: cuántos proyectos suyos están en ejecución.
   - Avance valorizado (no «avance físico»): lo valorizado aprobado o facturado de sus proyectos en ejecución ÷ la
     suma de sus montos vigentes sin IGV, ponderado por monto (no promedio simple), con ContratosService::avancePct
     como base. Siempre al lado del plazo transcurrido ponderado igual (tiempoPct): «63 % de avance · 70 % del
     plazo»; verde si el avance va por delante del plazo, ámbar si va hasta 10 puntos atrás, coral si va más atrás.
   - Partidas excedidas: partidas de control cuyo comprometido supera lo presupuestado.
   - Penalidad en riesgo: penalidad acumulada o proyectada de los contratos con atraso.
   Cada cifra se abre. Clic en cualquiera: panel deslizante «De dónde sale» con (a) la fórmula en palabras y con los
   números de hoy («Valorizado S/ 86,000 ÷ montos sin IGV S/ 140,000 = 61 %»), (b) el desglose fila por fila que la
   forma (cada proyecto con su monto, lo valorizado, su avance y su plazo; cada partida excedida con lo
   presupuestado, lo comprometido y el exceso; cada contrato con días de atraso, penalidad diaria y acumulada) y (c)
   desde cada fila, su panel o su ficha. Así nadie tiene que creer una cifra sin poder ver de dónde nace. Lo mismo
   para las cifras de los demás roles.
5. «A vigilar» (debajo, en la columna derecha): máximo cinco alertas que no son tareas, cada una con una barra que se
   lee sin pensar: una partida pasada de su línea del 100 % («PC-03.03 Instalación · 112 %»), un subcontrato con lo
   pagado contra lo cobrado («pagas 75 · cobras 41»), penalidad en riesgo. Si hay más, «Ver todas».

Estilo: esquinas redondeadas (16 px en las tarjetas grandes, 12 px en las filas), bordes finos, mucho aire, una sola
acción dorada por fila urgente, etiquetas de grupo en versalitas pequeñas, cifras con números alineados. El dorado
solo como acento (anillo, «ahora», botones urgentes, píldora), nunca de fondo grande. Animaciones cortas y suaves;
con movimiento reducido, sin animaciones.

Mien es el centro de control: ahí está todo lo pendiente, nada se queda fuera. Pedido de Sebastián: que cada persona
tenga la confianza de que en Mien encuentra todo lo que tiene pendiente, por mínimo que sea.
- Un registro de pendientes único (núcleo): cada módulo declara sus tipos de pendiente (qué es, para qué permiso o
  persona, desde qué estado, cuándo vence, cuál es su acción) y el registro los junta para cada persona. Todo lo que
  hoy espera la acción de alguien entra, por ejemplo: aprobaciones de cualquier tipo (márgenes, requerimientos,
  órdenes, valorizaciones de subcontratistas, gastos de fondos, permisos, adendas); facturas por programar, por
  pagar y vencidas; cobranzas vencidas; cotizaciones por enviar o sin respuesta; oportunidades sin actividad;
  convocatorias nuevas que coinciden con sus búsquedas; requisitos del expediente por vencer; tareo por cerrar;
  habilitaciones incompletas o documentos por vencer (SCTR, examen médico, certificaciones); candidatos por
  entrevistar y pedidos de personal sin cubrir; fondos por rendir; servicios por vencer; cartas fianza por vencer;
  hitos de contrato próximos; recepciones pendientes en almacén; tickets de postventa abiertos; meses sin exportar
  al contador; borradores propios abandonados (más de 7 días). Recorre todos los módulos y estados (por_aprobar,
  pendiente, por_programar, por_rendir, por_revisar, observado, vencido, borrador, etc.) y lista cada tipo; ninguno
  queda fuera sin una razón escrita.
- Regla para lo que venga: todo estado nuevo que espera la acción de alguien debe registrar su tipo de pendiente;
  queda escrito en ARCHITECTURE.md y en cada ficha.
- Nada se pierde: un pendiente solo sale de Mien cuando se resuelve en su módulo (o lo hace otra persona, y entonces
  sale para todos). Los avisos de la campana que piden acción también aparecen aquí.
- «Qué alimenta Mien» en Configuración (para el administrador): la lista de todos los tipos de pendiente, de qué
  módulo vienen, a quién le llegan y cuántos hay hoy; así se ve de un vistazo si algo no está entrando.
- Pie de Mien: «Revisado hace un momento · 24 fuentes» para que la persona sepa que está al día.

Fuera: las tres tarjetas sueltas de hoy, el tablero de rol con pestañas y sus listas largas (lo útil de esas listas
pasa a «Para hoy» o «A vigilar»). Todo en claro y oscuro, sin clases de estilo que la app no carga; en pantallas
angostas, los bloques uno debajo del otro (Para hoy primero).

Datos de demo: un usuario con varios roles que vea al menos cinco pendientes de módulos distintos (dos urgentes y un
grupo de varios del mismo tipo), el panel «De dónde sale» de cada cifra con su desglose, tres cosas en la agenda y
dos alertas a vigilar; otro usuario sin pendientes que vea el mensaje vacío.

Alcance: ficha de Mien, núcleo (un registro de «pendientes de Mien» que cada módulo llena, como hoy
RegistroTarjetasMien) y t8-tableros.
