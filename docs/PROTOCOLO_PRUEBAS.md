# Protocolo de Pruebas y Validación (QA)

## 1. Módulos Evaluados
- Validación de subida de imágenes de comprobantes.
- Encolamiento y ejecución de OCR en segundo plano.
- Reglas de negocio para validación de montos y series.

## 2. Matriz de Pruebas
| Caso | Escenario | Resultado Esperado |
|---|---|---|
| CP-01 | Ticket con imagen clara | Extracción correcta de monto y número |
| CP-02 | Ticket borroso o ilegible | Marcado como requiere revisión manual |
| CP-03 | Cambio de estado de viaje | Actualización de bitácora y permisos |
