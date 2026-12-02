# Ficha · Postventa: series, tickets y suscripciones (flujo 8)

- **Estado:** en curso (v2, décima tanda; la v1 quedó aprobada)
- **Versión:** v2
- **Tramo de la ruta:** fuera de la ruta original (MV-015)
- **Aprobada:** 2026-11-20 · etiqueta `aprobado/t6-postventa-v1`
- **Fuentes del diseño:** `docs/diseno/v4/parte-4-flujo-08.md`; `parte-8-criterios-aceptacion.md` (F8: la serie DS8K…4415).

## Qué hace

Después de la entrega llegan los reclamos, y el flujo empieza siempre por identificar el equipo: su **número de serie**
dice a quién se compró, cuándo entró al almacén, a qué proyecto se despachó, dónde se instaló y hasta cuándo tiene
garantía (la de Techquk y la del fabricante). Los **tickets** se ordenan por el vencimiento de su nivel de servicio (8,
24 o 72 horas según la prioridad), no por su creación. En garantía del fabricante, se gestiona con él; fuera de
garantía, no se atiende sin cotización aceptada y vuelve al CRM como oportunidad. Cada **visita técnica** registra
horas y materiales. Las **suscripciones** que Techquk vende (monitoreo, respaldo en nube) muestran su margen por mes y
su disponibilidad contra la meta.

## Decisiones de Sebastián

- **MV-015** (ficha) · Entra al MVP. **MV-009** (general) · Aprobada sin revisión.
- **MV-111** (cruza módulos) · Postventa completa: costo por proyecto, preventivo con informe, técnico en el celular, QR,
  portal, encuesta, RMA con respaldo, indicadores y soluciones anteriores con IA.

## Pantallas y navegación

- **Inicio:** cajas «Postventa» y «Suscripciones» (ERP).
- **Postventa · tickets** `/postventa`: ticket (prioridad), cliente, equipo (reclamo debajo), garantía (vigente, del
  fabricante, vencida), «SLA vence en» (rojo a menos de 4 h o vencido) y estado. Filtro Ver: Abiertos, Míos, Por vencer
  SLA, Con fabricante, Cerrados. En cada fila: Visita, Estado y, fuera de garantía, **Cotizar** (abre la oportunidad
  nueva). Arriba: **Rastrear serie** y **Nuevo ticket** (serie recomendada, cliente, equipo si no hay serie, reclamo,
  prioridad).
- **Rastreo de serie** `/rastreo-serie?serie=…`: buscador (serie completa o su final) y la vida del equipo en cinco
  columnas: Compra (orden y proveedor), Ingreso (fecha y ubicación), Despacho (fecha y proyecto), Instalada (dónde),
  Garantía (estado y fechas).
- **Cartera de suscripciones** `/suscripciones`: suscripción, cliente, cobro y costo mensual con su margen,
  disponibilidad real contra la meta (rojo si no la cumple), renovación.
- **Postventa** suma tres cajas: **Mantenimiento preventivo** (`/mantenimiento`), **En campo** (`/campo`) y **Servicio y
  costo** (`/postventa/servicio`). Clic en un ticket de la lista abre su **ficha** (`/postventa/ticket/{id}`).
- **Ficha del ticket:** título «código · reclamo»; subtítulo prioridad, plazo, serie, lugar, cliente, garantía. Botones
  «Programar visita» (cuándo, técnico, lugar), «Resolver» (solución) y «Enviar al fabricante (RMA)» (fabricante, guía,
  fecha). Cajas: fallas parecidas del modelo con su solución y «La IA sugiere…» (o «Pedir sugerencia a la IA»); RMA con
  sus pasos (enviado, en reparación, devuelto o reemplazado con serie nueva, instalado) y el equipo de respaldo
  («Prestar», «Volvió»); visitas (con costo y si fue al proyecto); encuesta («Copiar enlace» o la respuesta).
- **Servicio y costo:** cifras (tickets abiertos, plazo cumplido contra meta, respuesta y solución promedio, equipos que
  fallan seguido, costo de postventa del año); tabla «El margen real, con la postventa adentro» (margen al entregar,
  visitas, costo en garantía, margen con postventa, coral si bajó más de 2 puntos); equipos que fallan una y otra vez con
  «Reclamar al fabricante» y «Cambiar equipo»; satisfacción del trimestre (promedio, respondieron, por técnico, notas bajas).
- **Mantenimiento preventivo:** planes (cliente, alcance, lugar, frecuencia, técnico, próxima o «vencida hace N d» en
  coral, modalidad); informes con «Informe PDF». Botones «Portal del cliente» (enlace para copiar, revocar), «Listas de
  chequeo» (plantilla por tipo de equipo, una línea por chequeo) y «+ Plan» (cliente, proyecto, alcance, cada N meses,
  modalidad: incluido, por visita con precio o suscripción; lista de chequeo; primera visita; lugar; técnico).
- **En campo** (para el celular): técnico y día (anterior y siguiente); sus visitas por hora con estado, prioridad y
  horas que le quedan, tipo, título, cliente y lugar. **La visita** (`/campo/visita/{id}`): lista de chequeo con casillas,
  fotos (antes o después, desde la cámara), materiales («+ Material»: de qué almacén o la camioneta, qué, cantidad, serie),
  firma del cliente en la pantalla con su nombre y cargo, «Cerrar visita» (horas, movilidad, hallazgos o qué se hizo,
  ticket resuelto con su solución, o abrir ticket por los hallazgos del preventivo).
- **Páginas públicas:** `/e/{qr}` (QR del equipo: «Reportar una falla» con la serie puesta; con sesión lleva a la historia
  de la serie), `/portal/{token}` (tickets y en qué van, equipos y garantías, próximos mantenimientos, informes para
  descargar, reportar una falla de sus equipos), `/encuesta/{token}` (1 a 5 estrellas y comentario).
- **Ficha del proyecto → Más → «Etiquetas QR de sus equipos»** (`/postventa/etiquetas/{proyecto}`, para imprimir).
- **Mien:** mantenimientos vencidos (quien atiende) y clientes con nota baja (permiso de Gerencia).

## Operaciones

| Operación | Campos | Valida | Qué produce |
|---|---|---|---|
| (servicio) Ingresar series | producto, series, orden, fecha, ubicación | serie única | series «en almacén» |
| (servicio) Instalar | serie, proyecto, fecha, lugar, meses de garantía (24) y del fabricante | la serie existe | «instalada», con su garantía desde la instalación |
| Nuevo ticket | serie, cliente, equipo, reclamo, prioridad (alta 8 h, media 24 h, baja 72 h) | — | `TK-NNNN` con su garantía calculada; abierto, o «por cotizar» si la garantía venció |
| Visita | fecha, técnico, horas, materiales, qué se hizo | — | visita; el ticket pasa a «en atención» |
| Estado | estado, solución | — | — |
| Cotizar | monto estimado | fuera de garantía | oportunidad «Reparación fuera de garantía · TK-…» en prospecto, enlazada al ticket |

## Datos

Tablas nuevas `series`, `tickets_postventa`, `visitas_tecnicas` y `suscripciones`. Permisos `erp.postventa.ver` y
`.atender`.

## Reglas y números

- Garantía hoy: vigente si no venció la de Techquk; «del fabricante» si venció la de Techquk pero no la del fabricante;
  si no, vencida.
- Demo (v4 F8): **DS8K7731024415** · compra de la Plaza de Armas · ingreso 12/09/2026 en Central A-03 · despacho
  30/09/2026 a PRY-2026-0003 · instalada en el poste 3 · **garantía hasta el 30/09/2028**. 5 tickets: el switch del
  hospital (vigente, alta), la PTZ de Valle Norte (vencida, por cotizar), el NVR de la clínica (con el fabricante), la
  cámara del poste 3 (en atención, con una visita de 2.5 h) y uno resuelto de la UGEL. 3 suscripciones (el monitoreo
  de la red del GORE no cumple su disponibilidad y se renueva el 31/12/2026).
- **Costo de una visita** = horas × `postventa.costo_hora` (45.00) + materiales al costo promedio + movilidad. En garantía
  (ticket con garantía vigente o del fabricante, o plan «incluido») se imputa (comprometido y ejecutado) a la partida de
  garantía del proyecto (la que se llama «garantía» o, si no hay, gastos generales); si no, a gasto directo de Operaciones.
- **Margen al entregar** = (margen real + costo de postventa en garantía) / facturado; **con postventa** = margen real /
  facturado; coral si la diferencia pasa 2 puntos.
- **Planes:** siempre una visita programada (la próxima, 09:00); al cerrarla, próxima = hoy + frecuencia y se programa
  la siguiente. Vencida = su fecha pasó sin cerrarse. El preventivo no se cierra sin firma; al cerrarlo se numera el
  informe (MP-AAAA-NNNN).
- **Indicadores (6 meses):** respuesta = primera visita programada menos apertura; solución = resuelto menos apertura;
  plazo cumplido = resueltos dentro de su plazo / resueltos, meta `postventa.meta_plazo_pct` (95). Fallas repetidas:
  `postventa.fallas_repetidas` (3) tickets en `postventa.meses_fallas` (6) meses.
- **Encuesta:** nace al resolver el ticket (enlace único), se responde una vez, nota 1 a 5; trimestre = desde el inicio
  del trimestre; nota ≤ 2 avisa a quien tiene `erp.postventa.gerencia`.
- **RMA:** al enviar, la serie pasa a «en reparación» y el ticket a «con fabricante». Si se reemplaza, nace la serie nueva
  con la garantía de la vieja y la vieja pasa a baja; al instalar, la nueva toma su lugar y el respaldo vuelve solo.
  Respaldo: series marcadas como respaldo en el almacén; prestar es una salida del almacén y volver, una entrada.
- **Reporte público:** nombre, teléfono (6 a 20 dígitos y signos), qué pasa y foto opcional; abre ticket de prioridad
  media con la serie; límite de envíos por dirección y casilla trampa.

## Supuestos sin confirmar

- Las series se cargan por servicio (la recepción de una orden todavía no las pide; el almacén no exige elegirlas al
  despachar).
- Las horas y materiales de la visita no se imputan como costo; las suscripciones no generan facturas.
- La garantía de Techquk es de 24 meses desde la instalación por omisión.
- (MV-111) Costo hora del técnico S/ 45.00 (parámetro).
- (MV-111) Fuera de garantía, el costo de la visita va a gasto directo de Operaciones; lo cobrado entra por su cotización.
- (MV-111) Si el proyecto ya no acepta costos (cerrado), la postventa en garantía va a gasto directo de Operaciones.
- (MV-111) La camioneta es un almacén más (tipo «móvil»).
- (MV-111) «Respuesta» se mide hasta la primera visita programada.
- (MV-111) Las etiquetas QR incluyen solo equipos instalados o despachados.

## Atajos tomados

- Estados como texto, sin acciones registradas; consultas directas en las pantallas.
- (MV-111) Estados de visitas, planes y RMA como texto; la firma se guarda como imagen en la base; fotos y reportes en el
  disco local sin revisar virus.
- (MV-111) Los enlaces de encuesta y portal no se envían: se copian (punto de extensión: WhatsApp o correo).
- (MV-111) Indicadores y margen por proyecto se calculan al mirar.

## Dónde está en el código

`app/Modules/Erp/Postventa/` (provider, migración, `Services/PostventaService.php`, `Filament/Pages/` con Tickets,
Rastreo y Suscripciones, vista `rastreo`); datos en `DemoSeeder::postventa()`.

## Cambios desde la versión anterior

- **v2** (décima tanda, MV-111): costo de postventa por proyecto, mantenimiento preventivo con informe, el técnico en el
  celular, QR, portal, encuesta, RMA con respaldo, indicadores y soluciones anteriores con IA. Tablas nuevas
  `plantillas_chequeo` (configuración, igual en las dos bases), `planes_mantenimiento`, `visita_materiales`, `rmas`,
  `portales_cliente`; columnas nuevas en `visitas_tecnicas` (plan, tipo, estado, programada, lugar, título, chequeo,
  hallazgos, fotos, firma, firmado por, movilidad, costo, en garantía, informe; ticket opcional), `tickets_postventa`
  (origen, reporta, foto, sugerencia de IA, encuesta, cerrado por, acción repetida) y `series` (qr, es respaldo). Código
  en `Postventa/Services/{CampoService,ServicioService}.php`, páginas `FichaTicket`, `ServicioPostventa`, `Mantenimiento`,
  `Campo`, `VisitaCampo`, rutas públicas en `routes/web.php`. Demo en `PostventaCasosSeeder`.
