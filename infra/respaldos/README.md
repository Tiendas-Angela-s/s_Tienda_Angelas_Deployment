# Política de Respaldos y Restauración (NFRQ-04 / PNF-04)

- Frecuencia: Diario a las 02:00 AM (`America/Lima`) vía `php artisan angelas:backup-database`.
- Destino: Volumen separado `pg_backups` (`/var/backups/tienda-angelas`), independiente de `pg_data`.
- Validación QA: Ejecutar `./restore.sh <archivo.sql.gz>` y contrastar conteos y saldos por puesto registrando duración y antigüedad de la copia.
