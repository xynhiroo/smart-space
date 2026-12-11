#!/usr/bin/env bash
set -euo pipefail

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
AUTO_YES=false
BACKUP_FILE=""

for arg in "$@"; do
    case "${arg}" in
        --yes|-y)
            AUTO_YES=true
            ;;
        *)
            BACKUP_FILE="${arg}"
            ;;
    esac
done

if [ -z "${BACKUP_FILE}" ]; then
    echo "Penggunaan: $0 <path-ke-file.sql.gz> [--yes]" >&2
    exit 1
fi

if [ ! -f "${BACKUP_FILE}" ] || [ ! -s "${BACKUP_FILE}" ]; then
    echo "Error: Berkas backup '${BACKUP_FILE}' tidak ditemukan atau kosong." >&2
    exit 1
fi

if [ -z "${DB_ROOT_PASSWORD}" ]; then
    echo "Error: DB_ROOT_PASSWORD belum diset di .env atau environment." >&2
    exit 1
fi

if [ "${AUTO_YES}" = false ]; then
    echo "PERINGATAN: Pemulihan ini akan menimpa isi database '${DB_DATABASE}' dari '${BACKUP_FILE}'."
    read -r -p "Lanjutkan pemulihan? [y/N] " confirm
    case "${confirm}" in
        [yY]|[yY][eE][sS]) ;;
        *)
            echo "Pemulihan dibatalkan."
            exit 0
            ;;
    esac
fi

echo "Memulihkan database '${DB_DATABASE}' dari ${BACKUP_FILE}..."
gunzip -c "${BACKUP_FILE}" | docker compose exec -T db mysql -u root -p"${DB_ROOT_PASSWORD}" "${DB_DATABASE}"

TABLE_COUNT="$(docker compose exec -T db mysql -N -s -u root -p"${DB_ROOT_PASSWORD}" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '${DB_DATABASE}';")"

if [ -z "${TABLE_COUNT}" ] || [ "${TABLE_COUNT}" -eq 0 ]; then
    echo "Error: Verifikasi gagal — jumlah tabel di '${DB_DATABASE}' adalah 0." >&2
    exit 1
fi

echo "Pemulihan berhasil. Jumlah tabel terverifikasi di '${DB_DATABASE}': ${TABLE_COUNT}."
