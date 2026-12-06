#!/usr/bin/env bash
# NFRQ-04: Respaldo automático cada 24h en destino separado del volumen de datos
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/var/backups/tienda-angelas}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
FILENAME="tienda_angelas_${TIMESTAMP}.sql.gz"
LOG_FILE="${BACKUP_DIR}/backup_history.log"

mkdir -p "${BACKUP_DIR}"
START_TS=$(date +%s)

PGPASSWORD="${DB_PASSWORD}" pg_dump \
  -h "${DB_HOST:-db}" \
  -p "${DB_PORT:-5432}" \
  -U "${DB_USERNAME:-angelas_user}" \
  -d "${DB_DATABASE:-tienda_angelas}" \
  --format=plain --no-owner --no-acl | gzip > "${BACKUP_DIR}/${FILENAME}"

END_TS=$(date +%s)
DURATION=$((END_TS - START_TS))
SIZE=$(du -h "${BACKUP_DIR}/${FILENAME}" | cut -f1)

echo "[$(date -Iseconds)] OK file=${FILENAME} size=${SIZE} duration=${DURATION}s" >> "${LOG_FILE}"

# Limpieza de respaldos antiguos
find "${BACKUP_DIR}" -type f -name "tienda_angelas_*.sql.gz" -mtime +"${RETENTION_DAYS}" -delete
