# Inventario de tipos de pendiente de Mien (observación 14.1, MV-126)

Recorrido de todos los módulos y estados (2026-12-03). Cada fila: módulo · pendiente (de qué estado o fecha nace) · a
quién le llega · acción que lo resuelve · clave en el registro. La lista viva (con cuántos hay hoy) está en
Configuración → «Qué alimenta Mien» (`/configuracion/que-alimenta-mien`).

## Lo que entra a Mien

| Módulo | Pendiente (de dónde nace) | A quién le llega | Acción | Clave |
|---|---|---|---|---|
| Aprobaciones | Firma pendiente de una ronda abierta (cotización por margen, y lo que se agregue) | quien firma ese paso | Aprobar (ahí mismo) | `nucleo.firma` |
| Aprobaciones | Autoaprobación sin revisar | `catalogos.ver` (no a quien se autoaprobó) | Revisar | `nucleo.autoaprobacion` |
| Sistema | Solicitud de permiso pendiente | `roles.gestionar` | Revisar | `nucleo.solicitud-permiso` |
| Sistema | Ticket de ayuda sin atender o en curso | `roles.gestionar` | Atender | `nucleo.ticket-ayuda` |
| Avisos | Aviso de la campana sin leer que lleva a algo | la persona avisada | Ver (lo marca leído) | `nucleo.aviso` |
| Agenda | Actividades vencidas, de hoy y por vencer | el responsable | Revisar | `agenda` (fuente de antes) |
| Oportunidades | Propuesta enviada sin respuesta | el ejecutivo | Revisar | `propuestas-sin-respuesta` |
| Oportunidades | Abierta con el cierre estimado vencido | el ejecutivo | Actualizar | `oportunidades.cierre-vencido` |
| Cotizaciones | Aprobada sin emitir | el ejecutivo de la oportunidad | Emitir | `cotizaciones.aprobada-sin-emitir` |
| Cotizaciones | Emitida que vence en 7 días | el ejecutivo | Ver | `cotizaciones.por-vencer` |
| Campañas | Leads de campaña sin atender; leads de la web | `crm.campanias.gestionar` | Revisar | `campanias`, `leads-web` |
| Campañas | Lead contactado sin convertir ni descartar | quien lo tiene asignado | Ver | `campanias.lead-contactado` |
| Conseguir el negocio | Convocatoria nueva en la bandeja (las prioritarias una por una, el resto juntas) | su responsable o `crm.licitaciones.ver` | Ver | `licitaciones.convocatoria-nueva` |
| Conseguir el negocio | Avisos del SEACE (nuevas y cambios de fecha, 3 días) | `crm.licitaciones.ver` | Revisar | `convocatorias` |
| Conseguir el negocio | Licitación registrada por decidir (participar o no) | su responsable o `crm.licitaciones.gestionar` | Decidir | `licitaciones.por-decidir` |
| Licitaciones | Paso de la postulación, presentación cercana, subsanación, documento que vence | `crm.licitaciones.gestionar` | Revisar | `licitaciones` |
| Licitaciones | Presentada sin resultado | su responsable | Registrar | `licitaciones.sin-resultado` |
| Presupuestos | Árbol de partidas en borrador | `erp.presupuestos.arbol.aprobar` | Revisar | `presupuestos.arbol-por-aprobar` |
| Contratos | Contrato en borrador por activar | `erp.contratos.gestionar` | Activar | `contratos.por-activar` |
| Contratos | Carta fianza por vencer, contrato que vence o venció, contrato atrasado | `erp.contratos.ver` | Revisar | `contratos` |
| Contratos | Hito sin fecha real en 14 días o vencido | el jefe del proyecto (o `erp.contratos.ver` si no tiene) | Ver | `contratos.hito-proximo` |
| Contratos | Carta fianza solicitada sin recibir | `erp.contratos.gestionar` | Registrar | `contratos.garantia-solicitada` |
| Contratos | Culminado sin liquidar | `erp.contratos.gestionar` | Liquidar | `contratos.por-liquidar` |
| Compras | Requerimiento por aprobar | `erp.compras.aprobar` | Revisar | `compras.requerimiento-por-aprobar` |
| Compras | Orden en borrador por aprobar | `erp.compras.aprobar` | Revisar | `compras.orden-por-aprobar` |
| Compras | Cuadro comparativo sin adjudicar | `erp.compras.comprar` | Adjudicar | `compras.cuadro-abierto` |
| Compras | Solicitud de oferta vencida sin respuesta | `erp.compras.comprar` | Recordar | `compras.oferta-vencida` |
| Abastecer | Entregas atrasadas o en riesgo, reposiciones en borrador, acuerdos de precio por vencer | `erp.compras.comprar` | Revisar | `abastecer` |
| Abastecer | Herramienta que no volvió | `erp.compras.ver` | Ver | `compras.herramienta-no-volvio` |
| Almacén | Conteo por aprobar | `almacen.aprobar-ajuste` | Revisar | `conteos-por-aprobar` |
| Almacén | Conteo en curso sin cerrar | quien lo empezó | Cerrar | `almacen.conteo-en-curso` |
| Almacén | Despacho pendiente (requerimiento aprobado) | `erp.compras.comprar` | Despachar | `almacen.despacho` |
| Personal en proyectos | Tareo de una semana pasada sin cerrar | el jefe del proyecto (o `erp.personal.cerrar`) | Cerrar | `personal.tareo-por-cerrar` |
| Personas | Habilitación incompleta o vencida | `erp.personal.planilla` | Revisar | `personas` |
| Personas | Planilla de un mes pasado en borrador | `erp.personal.planilla` | Revisar | `personal.planilla-borrador` |
| Personas | Candidato por entrevistar o decidir | `erp.personal.planilla` | Revisar | `personal.candidato-por-entrevistar` |
| Personas | Pedido de personal sin candidatos | `erp.personal.planilla` | Ver | `personal.pedido-sin-candidatos` |
| Valorizaciones | Valorización en borrador | `erp.valorizaciones.gestionar` | Revisar | `valorizaciones.borrador` |
| Valorizaciones | Subcontrato por aprobar (3 días o más) y subcontrato que se paga de más | `erp.valorizaciones.ver` | Revisar | `subcontratos` |
| Facturación y cobranza | Valorización aprobada sin facturar | `erp.finanzas.facturar` | Facturar | `valorizaciones.sin-facturar` |
| Facturación y cobranza | Giradas, compromisos vencidos, requisitos que faltan, por vencer, garantías por reclamar | `erp.finanzas.facturar` | Revisar | `cobranza` |
| Facturación y cobranza | Venta de material por facturar | `erp.finanzas.facturar` | Facturar | `almacen.venta-por-facturar` |
| Finanzas | Factura por programar vencida o que vence esta semana | `erp.finanzas.pagar` | Programar (ahí mismo) | `finanzas.por-programar` |
| Finanzas | Pago programado para esta semana | `erp.finanzas.pagar` | Pagar | `finanzas.programado-semana` |
| Finanzas | Gasto de fondo por aprobar | `erp.finanzas.pagar` | Aprobar (ahí mismo) | `finanzas.gasto-por-aprobar` |
| Finanzas | Fondo abierto hace más de 15 días | `erp.finanzas.pagar` | Ver | `finanzas.fondo-por-rendir` |
| Finanzas | Servicio recurrente cuyo contrato vence en 30 días | `erp.finanzas.pagar` | Ver | `finanzas.servicio-por-vencer` |
| Finanzas | Mes anterior sin exportar al contador | `erp.finanzas.ver` | Ver | `finanzas.mes-sin-exportar` |
| Finanzas | Abonos del banco por identificar | `erp.finanzas.facturar` | Revisar | `finanzas.extracto-por-revisar` |
| Finanzas | Movimientos por conciliar | `erp.finanzas.pagar` | Ver | `finanzas.por-conciliar` |
| Finanzas | Nota de crédito por recibir (devolución a proveedor) | `erp.finanzas.pagar` | Registrar | `almacen.nota-credito` |
| Postventa | Ticket abierto, en atención, con fabricante o por cotizar | su responsable (o `erp.postventa.atender` si no tiene) | Atender | `postventa.ticket-abierto` |
| Postventa | Visita preventiva vencida; nota baja en la encuesta | `erp.postventa.atender` / `erp.postventa.gerencia` | Revisar | `postventa` |
| Postventa | RMA sin cerrar | `erp.postventa.atender` | Ver | `postventa.rma-abierto` |
| Postventa | Mantenimiento que toca en 7 días | `erp.postventa.atender` | Programar | `postventa.plan-por-programar` |
| Postventa | Suscripción por renovar en 30 días | `erp.postventa.ver` | Ver | `postventa.suscripcion-por-renovar` |
| Cierre | Proyecto cerrado sin lecciones | `erp.cierre.gestionar` | Escribir | `cierre.sin-lecciones` |

## Lo que queda fuera y por qué

- **Estados terminales** (aceptada, rechazada, vencida, anulada, ganada, perdida, buena pro, liquidado, cobrado,
  pagado, atendido, recibida, facturada, rendido, cerrado, contratado, descartado, cubierta, concedida…): ya no
  esperan a nadie.
- **Transiciones que hace el sistema** (cotización que vence, se devuelve o se reemplaza; proyecto que inicia
  ejecución; presupuesto ofertado con su cotización): nadie tiene que hacerlas.
- **Alertas técnicas al administrador** (efecto fallido, IA, respaldo, huérfanos, correo no enviado, tipo de cambio,
  traspaso): ya llegan a la campana; si llevan a una acción, entran como `nucleo.aviso`.
- **Partidas al límite o excedidas, subcontrato que se paga de más, penalidad en riesgo**: no son tareas; van a «A
  vigilar» (el subcontrato pagado de más también llega por `subcontratos`).
- **Sugerencias de IA por revisar**: hoy ningún módulo las produce (la tabla está vacía). Cuando un módulo registre su
  proceso de IA, declara su tipo.
- **Procesos técnicos** (cargas del histórico del SEACE, ejecuciones de salud, reservas de efectos): no son de una
  persona.
- **Fechas de fin de vigencia** (roles, contactos, permisos por ámbito, asignaciones, precios, garantía de series): marcan
  el fin, no piden nada.
- **Listas de verificación compuestas** (pendientes de una salida, verificaciones del cierre): cada ítem ya es su propio
  pendiente (tareo, órdenes, fondos…).
- **Factoring vigente, KPI del tablero, márgenes, caja**: son cifras, no tareas («Cómo va lo tuyo»).
- **Cuenta con ejecutivo inactivo, oportunidad estancada, jefe de proyecto inactivo, partida sin responsable,
  requerimiento rechazado del solicitante, retención de subcontrato por liberar, visita programada de un técnico
  (texto, no usuario), respaldo prestado sin devolver, equipo que falla seguido, penalidades pendientes de una factura,
  garantía por devolver tras el cierre**: candidatos claros que quedan para la siguiente pasada (anotados como
  supuesto en la ficha `op-mien`); hoy se ven en su módulo.
