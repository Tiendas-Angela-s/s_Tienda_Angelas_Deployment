# Plan de Pruebas de Flujos Críticos y Calidad (Sección 6.4 y 6.5)

## Pruebas Críticas Implementadas en `backend/tests/Feature/CriticalFlowsTest.php`
- **PC-01 (CU-017, CU-012):** Última unidad concurrente; solo una venta se confirma y stock queda en 0.
- **PC-02 (CU-017, CU-025):** Reintento con misma `clave_operacion` devuelve la venta existente sin duplicar egreso ni correlativo.
- **PC-03 (CU-022, CU-023):** Corrección de venta (2 -> 1 und) dentro de plazo `T` y caja abierta; rechazo fuera de plazo o caja cerrada.
- **PC-04 (CU-011):** Reserva de 2 de 5 und (disponible=3); recepción exacta deja origen=3, destino=+2; reintento idempotente.
- **PC-05 (CU-011):** Discrepancia (recibe 1 de 2) pasa a `en_revision` sin alterar destino; resolución administrativa auditada.
- **PC-06 (CU-023, CU-024):** Apertura S/50 + venta efectivo S/30 + venta digital S/20 - gasto efectivo S/10 => esperado S/70; conteo S/68 => faltante S/2.
- **PC-07 (CU-032..CU-036):** Bloqueo de sesión operativa concurrente por cuenta, cambio de puesto, intento fallido sin contraseña y restricción de historial para vendedora.
- **PC-08 (CU-019, CU-041):** Línea neta S/80, costo histórico S/50, gasto S/10 => ganancia neta S/20 y margen de producto 37.5%.
- **PC-09 (CU-014, CU-015):** Precedencia de mínimo, agotamiento, prioridad M/L, cierre por reposición y estancamiento a 7 días sin alterar precios.
