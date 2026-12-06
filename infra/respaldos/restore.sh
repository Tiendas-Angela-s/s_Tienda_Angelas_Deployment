#!/usr/bin/env bash
# PNF-04: Verificación y restauración de respaldo en base de datos de prueba
set -euo pipefail

if [ $# -lt 1 ]; then
  echo "Uso: $0 <archivo_respaldo.sql.gz> [db_destino]"
  exit 1
fi

BACKUP_FILE="$1"
TARGET_DB="${2:-${DB_DATABASE:-tienda_angelas}_restore_test}"
START_TS=$(date +%s)

echo "Creando base temporal ${TARGET_DB}..."
PGPASSWORD="${DB_PASSWORD}" psql -h "${DB_HOST:-db}" -U "${DB_USERNAME:-angelas_user}" -d postgres \
  -c "DROP DATABASE IF EXISTS ${TARGET_DB};"
PGPASSWORD="${DB_PASSWORD}" psql -h "${DB_HOST:-db}" -U "${DB_USERNAME:-angelas_user}" -d postgres \
  -c "CREATE DATABASE ${TARGET_DB};"

echo "Restaurando ${BACKUP_FILE}..."
gunzip -c "${BACKUP_FILE}" | PGPASSWORD="${DB_PASSWORD}" psql -h "${DB_HOST:-db}" -U "${DB_USERNAME:-angelas_user}" -d "${TARGET_DB}" > /dev/null

END_TS=$(date +%s)
echo "Restauración completada en $((END_TS - START_TS))s. Verificando saldos por puesto:"
PGPASSWORD="${DB_PASSWORD}" psql -h "${DB_HOST:-db}" -U "${DB_USERNAME:-angelas_user}" -d "${TARGET_DB}" \
  -c "SELECT p.nombre, COUNT(e.id) AS variantes, SUM(e.saldo) AS saldo_total, SUM(e.reservado) AS reservado_total FROM existencias e JOIN puestos p ON p.id = e.puesto_id GROUP BY p.nombre;"
