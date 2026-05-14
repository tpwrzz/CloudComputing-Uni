#!/bin/bash
# =============================================================
#  deploy.sh — Установка и настройка Todo App на Amazon EC2
#  Запускать с правами sudo: sudo bash deploy.sh
# =============================================================

set -e  # остановиться при любой ошибке

APP_DIR="/var/www/html"
SRC_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "==> [1/5] Updating packages..."
dnf update -y

echo "==> [2/5] Installing Apache, PHP, PHP-PDO MySQL..."
dnf install -y httpd php php-mysqlnd php-pdo mariadb105

echo "==> [3/5] Copying app files to $APP_DIR..."
cp "$SRC_DIR/config.php" "$APP_DIR/config.php"
cp "$SRC_DIR/index.php"  "$APP_DIR/index.php"
chown -R apache:apache "$APP_DIR"
chmod -R 755 "$APP_DIR"

echo "==> [4/5] Starting Apache and enabling on boot..."
systemctl enable httpd
systemctl restart httpd

echo "==> [5/5] Done!"
echo ""
echo "  ✅ App deployed to: http://$(curl -s http://169.254.169.254/latest/meta-data/public-ipv4)/"
echo ""
echo "  ⚠️  Don't forget to set your RDS endpoints in /var/www/html/config.php"
echo "     DB_MASTER_HOST  = your master RDS endpoint"
echo "     DB_REPLICA_HOST = your read replica endpoint"
echo "     DB_USER / DB_PASS = your credentials"
