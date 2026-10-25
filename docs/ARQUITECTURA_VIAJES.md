# Arquitectura del Módulo de Despachos y Viajes

## 1. Alcance
Este módulo controla el ciclo de vida de los viajes programados en la flota de transporte.

## 2. Flujo del Proceso
- Programación de salida y registro de unidades.
- Asignación de tripulación (conductor principal y auxiliar).
- Verificación del estado de combustible y kilometraje.
- Cierre de planilla de viaje e integración con liquidación de tickets.

## 3. Estado de Viajes
- \PROGRAMADO\: Viaje creado en el sistema.
- \EN_RUTA\: Unidad en tránsito confirmada por conductor.
- \FINALIZADO\: Llegada a terminal y entrega de planilla.
