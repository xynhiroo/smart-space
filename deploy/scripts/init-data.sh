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
START_DATE="${1:-2026-09-07}"
END_DATE="${2:-2027-01-22}"

if [ -z "${DB_ROOT_PASSWORD}" ]; then
    echo "Error: DB_ROOT_PASSWORD belum diset di .env atau environment." >&2
    exit 1
fi

echo "[1/5] Menunggu layanan MySQL siap..."
for i in $(seq 1 30); do
    if docker compose exec -T db mysqladmin ping -h localhost -u root -p"${DB_ROOT_PASSWORD}" --silent >/dev/null 2>&1; then
        echo "MySQL siap."
        break
    fi
    if [ "${i}" -eq 30 ]; then
        echo "Error: MySQL tidak siap dalam batas waktu." >&2
        exit 1
    fi
    sleep 2
done

echo "[2/5] Menjalankan migrasi database Laravel..."
docker compose exec -T backend php artisan migrate --force

echo "[3/5] Menjalankan seeder master data dan akun..."
docker compose exec -T backend php artisan db:seed --force

echo "[4/5] Membangkitkan data okupansi simulasi via ai-service..."
docker compose exec -T ai-service python -m app.generator --set dev --start "${START_DATE}" --end "${END_DATE}" --database "${DB_DATABASE}" --allow-any-database

echo "[5/5] Menunggu ai-service siap lalu menjalankan klasifikasi awal..."
for i in $(seq 1 15); do
    if docker compose exec -T backend php -r "exit(@file_get_contents('http://ai-service:8001/health') === false ? 1 : 0);" >/dev/null 2>&1; then
        break
    fi
    if [ "${i}" -eq 15 ]; then
        echo "Error: ai-service tidak merespons /health." >&2
        exit 1
    fi
    sleep 2
done

docker compose exec -T backend php artisan analitik:klasifikasi "${START_DATE}" "${END_DATE}"

echo "Inisialisasi data Smart Space selesai."
