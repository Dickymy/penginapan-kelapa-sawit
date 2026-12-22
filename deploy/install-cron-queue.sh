#!/usr/bin/env bash
# Pasang Laravel Scheduler (cron) + Queue Worker (systemd) sebagai www-data.
# Jalankan:  sudo bash /var/www/html/deploy/install-cron-queue.sh
set -euo pipefail

if [[ $EUID -ne 0 ]]; then
  echo "Jalankan dengan sudo:  sudo bash $0" >&2
  exit 1
fi

APP=/var/www/html
SRC="$APP/deploy"

echo "==> Memasang scheduler cron (/etc/cron.d/laravel-scheduler)"
install -m 0644 -o root -g root "$SRC/laravel-scheduler.cron" /etc/cron.d/laravel-scheduler

echo "==> Memasang queue worker (systemd)"
install -m 0644 -o root -g root "$SRC/laravel-queue.service" /etc/systemd/system/laravel-queue.service
systemctl daemon-reload
systemctl enable --now laravel-queue.service

echo "==> Memastikan folder storage bisa ditulis www-data"
chown -R www-data:www-data "$APP/storage"
chmod -R ug+rwX "$APP/storage"

echo
echo "==> Status queue worker"
systemctl --no-pager --full status laravel-queue.service | head -n 12 || true
echo
echo "==> Jadwal Laravel"
sudo -u www-data php "$APP/artisan" schedule:list
echo
echo "Selesai. Cek log worker:  journalctl -u laravel-queue -f"
