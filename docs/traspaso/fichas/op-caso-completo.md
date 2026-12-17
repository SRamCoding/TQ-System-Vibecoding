# Ficha · Caso de punta a punta creado con los botones (`demo:caso-completo`)

- **Estado:** en curso
- **Versión:** v1 (observaciones-26, punto 9; MV-258)
- **Tramo de la ruta:** transversal (prueba del flujo completo)
- **Aprobada:** —
- **Fuentes del diseño:** `docs/vibe/pedidos/observaciones-26.md` punto 9; la guía de claude.ai «Caso de punta a punta: cámaras del parque de Puerto Arena» (no estuvo al alcance del agente: los 20 pasos se armaron con las cifras del punto 9).

## Qué hace

Un comando que recorre un caso entero, de la cuenta al cierre, como lo haría una persona con los botones: crea la
Municipalidad Distrital de Puerto Arena, la oportunidad «Cámaras del parque central», su presupuesto, la cotización,
la gana, arma partidas, compra, recibe, tarea, paga, valoriza, factura por XML, concilia los cobros y cierra. Imprime
cada paso con ✓ y la cifra que dejó, o ✗ con la razón (y sigue), las direcciones de cada pantalla del caso y una
comprobación final con las mismas piezas de cálculo que usan las pantallas. Sirve para saber qué funciona de punta a
punta y qué falta.

## Decisiones de Sebastián

- **MV-258** (cruza módulos) · Un comando que recorre el caso con las mismas acciones que usan los botones, marcado `CASO-DEMO`, con `--de-nuevo`; si un paso falla dice por qué y sigue.

## Pantallas y navegación

No tiene pantalla: `php artisan demo:caso-completo` (o `--de-nuevo` para borrar solo el caso y crearlo otra vez; `-v`
muestra dónde falló cada ✗). Al final imprime las direcciones de la oportunidad, el presupuesto, la cotización, el
proyecto, el contrato, el requerimiento, las órdenes, el almacén, el tareo, Por pagar, las valorizaciones del contrato,
Facturas emitidas, las dos facturas, Cobranzas, Conciliación y el margen por proyecto de Techquk.

## Operaciones

Los 20 pasos, con lo que llama cada uno (acción registrada = el botón; «servicio» = la pantalla aún no tiene acción
registrada y se llama al servicio que ella usa):

| Paso | Qué hace | Cómo |
|---|---|---|
| 1 Cuenta | Municipalidad (RUC 20609988771), entidad pública, gobierno local, decisora, agente de retención | `crm.cuentas.crear`, `nucleo.parties.agregar-contacto`, `nucleo.parties.editar-tributarios` |
| 2 Oportunidad | «Cámaras del parque central», Videovigilancia, S/ 67,500.00; calificada con certificación presupuestal (PDF de ejemplo) | `crm.oportunidades.crear`, `…oportunidad.calificar` |
| 3 Presupuesto | Partidas 01 30,000.00 · 02 12,000.00 · 03 9,000.00 · 04 gastos generales 3,000.00; utilidad 25 % | `erp.presupuestos.crear-presupuesto`, `agregar-titulo-presupuesto`, `agregar-partida-presupuesto` |
| 4 Cotización | Enlazada al presupuesto, emitida: S/ 67,500.00 sin IGV, margen 20 % | `crm.cotizaciones.crear`, `enlazar-presupuesto`, `cotizacion.emitir`, `oportunidad.enviar_propuesta` |
| 5 Ganada | Negociar, aceptar (buena pro), ganar: proyecto y contrato S/ 79,650.00 | `oportunidad.negociar`, `cotizacion.aceptar`, `oportunidad.ganar` |
| 6 Partidas de control | PC-01 30,000.00, PC-02 12,000.00, PC-03 9,000.00, PC-04 3,000.00 (gastos generales), aprobado | `erp.presupuestos.crear-arbol`, `agregar-partida`, `fijar-presupuestado`, `arbol.aprobar` |
| 7 Contrato | Firma y carta fianza S/ 7,965.00 con comisión S/ 1,200.00 (OS a gastos generales) | servicio de Contratos |
| 8 Requerimientos | Equipos (12 cámaras × 1,850.00 + grabador 7,100.00) y red 12,400.00 (aprobado con motivo) | servicio de Compras |
| 9 Órdenes | Cuadros comparativos, adjudicación y aprobación (la red con motivo de exceso 3.3 %) | servicio de Compras |
| 10 Recepción | Todo recibido en obra | servicio de Compras |
| 11 Tareo | 150 h × S/ 62.00 en PC-03 | servicio de Personal |
| 12 Por pagar | Facturas del proveedor y pagos | servicio de Finanzas |
| 13 Gastos generales | Movilidad S/ 1,600.00 por una rendición (más la comisión del paso 7) | servicio de Finanzas |
| 14 y 17 Valorizaciones | 60 % y 40 %: presentar y aprobar | servicio de Valorizaciones |
| 15 y 18 Facturas | XML de ejemplo leído y confirmado como en «Subir XML» | servicio de Facturas emitidas |
| 16 y 19 Cobros | Estado de cuenta de ejemplo (CSV) importado y confirmado como en Conciliación | servicio de Conciliación |
| 20 Cierre | Cerrar el proyecto y anotar lo aprendido | `erp.proyectos.proyecto.cerrar`, servicio de Cierre |

## Estados

No tiene estados propios. Cada paso corre en una transacción: si falla, se deshace solo ese paso.

## Datos

Ninguna tabla nueva. Lo creado lleva la marca `CASO-DEMO` (notas de la cuenta, descripción de la oportunidad, nombre
del presupuesto, requerimientos y archivo de los estados de cuenta) y los archivos de ejemplo quedan en
`storage/app/caso-demo/` (dos XML, dos CSV y un PDF).

## Reglas y números

Esperado al final: vendido y facturado S/ 67,500.00 sin IGV; costo real S/ 53,800.00 (29,300.00 + 12,400.00 +
9,300.00 + 2,800.00); margen real S/ 13,700.00 (20.3 %). Valorización 1: 60 % = S/ 40,500.00 sin IGV, S/ 47,790.00 con
IGV, retención 3 % S/ 1,433.70, llegan S/ 46,356.30. Valorización 2: 40 % = S/ 27,000.00, S/ 31,860.00 con IGV,
retención S/ 955.80, llegan S/ 30,904.20. La comprobación usa `FinanzasService::resultado` y `DineroDelProyecto`.

Resultado de la corrida del 17/12/2026: 17 ✓ de 20. Lo que falta en el sistema:

- **Tareo (paso 11):** no hay categoría de personal de S/ 62.00 la hora (van de 12.00 a 55.00) ni pantalla para
  crearla o cambiar su costo; PC-03 queda en 0 y el costo real en S/ 44,500.00.
  Anotado en `docs/vibe/ideas-para-despues.md` (Recursos humanos y tareo): sin decidir si se construye aquí en una
  tanda siguiente o queda para el repo original.
- **Cobros (pasos 16 y 19):** a un contrato público en soles el sistema le aplica detracción del 4 % (S/ 1,911.60 y
  S/ 1,274.40) en vez de la retención del 3 % del agente de retención; espera S/ 45,878.40 y S/ 30,585.60, el abono del
  banco no coincide y la factura queda por cobrar.

## Supuestos sin confirmar

- Los gastos generales del presupuesto van como partida 04 de S/ 3,000.00 (costo directo S/ 54,000.00, gastos
  generales 0 %, utilidad 25 %): el presupuesto calcula los gastos generales como un porcentaje con dos decimales del
  costo directo y con S/ 51,000.00 ningún porcentaje da S/ 3,000.00 exactos.
- Gastos generales reales S/ 2,800.00 = comisión de la carta fianza S/ 1,200.00 + movilidad S/ 1,600.00 (el punto 9
  da solo el total).
- Proveedores inventados: Visión Segura del Sur (gana el cuadro de equipos), Enlace Total Perú (pierde) y Redes y
  Energía Arena; jefa de proyecto Rosa Quispe Herrera; fechas de agosto a diciembre de 2026.
- La numeración de los 20 pasos es del agente (la guía de claude.ai no estuvo a su alcance).

## Atajos tomados

- Pasos 7 a 19 llaman a los servicios que usan las pantallas porque Contratos, Compras, Personal, Finanzas,
  Valorizaciones, Facturas emitidas, Conciliación y Cierre aún no tienen sus acciones registradas.
- `--de-nuevo` borra el caso siguiendo las llaves foráneas desde la municipalidad, sus proveedores, el proyecto, el
  presupuesto y los estados de cuenta marcados, no por los servicios de anular (casi ninguno borra).
- El validador de SUNAT queda en modo simulado durante el comando (nunca se llama a SUNAT con datos de demo).
- El paso 20 cierra aunque los cobros no salieran: el sistema no bloquea el cierre por facturas por cobrar.

## Dónde está en el código

`app/Modules/Nucleo/Console/CasoCompleto.php`, registrado en `NucleoServiceProvider`.

## Cambios desde la versión anterior

- **v1** (2026-12-17): primera versión, MV-258.
