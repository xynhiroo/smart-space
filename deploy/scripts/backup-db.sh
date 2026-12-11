#!/usr/bin/env bash
set -euo pipefail

# Contoh konfigurasi crontab harian pukul 02:00 WIB:
# 0 2 * * * /bin/bash /opt/smart-space/deploy/scripts/backup-db.sh >> /opt/smart-space/backups/cron.log 2>&1

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "${ROOT_DIR}"

if [ -f "${ROOT_DIR}/.env" ]; then
    set -a
    # shellcheck disable=SC1091
    source "${ROOT_DIR}/.env"
    set +a
fi

DB_DATABASE="${DB_DATABASE:-smart_space}"
DB_ROOT_PASSWORD="${DB_ROOT_PASSWORD:-}"
BACKUP_DIR="${ROOT_DIR}/backups"
LOG_FILE="${BACKUP_DIR}/backup.log"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP_FILE="${BACKUP_DIR}/smart_space_${TIMESTAMP}.sql.gz"

if [ -z "${DB_ROOT_PASSWORD}" ]; then
    echo "Error: DB_ROOT_PASSWORD belum diset di .env atau environment." >&2
    exit 1
fi

mkdir -p "${BACKUP_DIR}"

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "${LOG_FILE}"
}

log "Memulai backup database '${DB_DATABASE}' ke ${BACKUP_FILE}..."

if ! docker compose exec -T db mysqldump \
    -u root \
    -p"${DB_ROOT_PASSWORD}" \
    --single-transaction \
    --routines \
    --triggers \
    "${DB_DATABASE}" | gzip -c > "${BACKUP_FILE}"; then
    rm -f "${BACKUP_FILE}"
    log "GAGAL: mysqldump mengalami error."
    exit 1
fi

if [ ! -s "${BACKUP_FILE}" ]; then
    rm -f "${BACKUP_FILE}"
    log "GAGAL: berkas backup kosong."
    exit 1
fi

FILE_SIZE="$(du -h "${BACKUP_FILE}" | cut -f1)"
log "Backup berhasil dibuat (${FILE_SIZE})."

# Retensi otomatis: hapus backup lokal yang lebih lama dari 7 hari
DELETED_COUNT="$(find "${BACKUP_DIR}" -maxdepth 1 -type f -name "smart_space_*.sql.gz" -mtime +7 -print -delete | wc -l | tr -d ' ')"
log "Pembersihan retensi >7 hari selesai (${DELETED_COUNT} berkas dihapus)."

# --- Opsional: Sinkronisasi ke penyimpanan luar server (off-site) ---
# Aktifkan salah satu blok berikut jika rclone atau rsync sudah dikonfigurasi:
#
# rclone copy "${BACKUP_FILE}" remote:smart-space-backups/
# rsync -az "${BACKUP_FILE}" backup-user@backup-server:/srv/backups/smart-space/
