#!/bin/sh
set -e

PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Auto-seed MySQL database on first boot if `users` table does not exist yet
if [ -n "$MYSQLHOST" ] && [ -n "$MYSQLDATABASE" ] && [ -f /var/www/html/dbtrading_seed.sql ]; then
  echo "[R88] Checking MySQL database ${MYSQLDATABASE} at ${MYSQLHOST}:${MYSQLPORT:-3306}..."
  for i in 1 2 3 4 5 6; do
    if mysqladmin ping --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" "-p${MYSQLPASSWORD}" --silent 2>/dev/null; then
      break
    fi
    echo "[R88] Waiting for MySQL ($i/6)..."
    sleep 2
  done

  HAS_USERS=$(mysql --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" "-p${MYSQLPASSWORD}" -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${MYSQLDATABASE}' AND table_name='users';" 2>/dev/null || echo "0")
  if [ "$HAS_USERS" = "0" ]; then
    echo "[R88] First boot detected — importing dbtrading_seed.sql..."
    mysql --skip-ssl -h "$MYSQLHOST" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" "-p${MYSQLPASSWORD}" "$MYSQLDATABASE" < /var/www/html/dbtrading_seed.sql || echo "[R88] Warning: seed import returned non-zero"
    echo "[R88] Database seed complete!"
  else
    echo "[R88] Database already initialized."
  fi
  # Ensure primary admin accounts & latest schema migrations stay synced on Railway MySQL 9 (each statement separate so it never aborts)
  MYSQL_CMD="mysql --skip-ssl -h $MYSQLHOST -P ${MYSQLPORT:-3306} -u ${MYSQLUSER:-root} -p${MYSQLPASSWORD} $MYSQLDATABASE"
  $MYSQL_CMD -e "UPDATE users SET role = 'admin' WHERE LOWER(email) IN ('mjrpalacol@gmail.com', 'reighvenkieth18@gmail.com');" 2>/dev/null || true
  $MYSQL_CMD -e "ALTER TABLE tbl_orderinfo ADD COLUMN paymentStatus VARCHAR(32) NOT NULL DEFAULT 'Pending' AFTER paymentMethod;" 2>/dev/null || true
  $MYSQL_CMD -e "ALTER TABLE tbl_orderinfo ADD COLUMN paymongo_session_id VARCHAR(120) NULL AFTER paymentStatus;" 2>/dev/null || true
  $MYSQL_CMD -e "ALTER TABLE tbl_contact_messages ADD COLUMN inquiry_status VARCHAR(32) NOT NULL DEFAULT 'Received' AFTER message;" 2>/dev/null || true
  $MYSQL_CMD -e "ALTER TABLE tbl_contact_messages ADD COLUMN status_updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;" 2>/dev/null || true
  $MYSQL_CMD -e "CREATE TABLE IF NOT EXISTS tbl_user_wallets (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, provider VARCHAR(32) NOT NULL, account_number VARCHAR(30) NOT NULL, linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_user_provider (user_id, provider)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;" 2>/dev/null || true
  $MYSQL_CMD -e "UPDATE tbl_inventoryinfo SET itemCateg = 'Aluminum' WHERE LOWER(itemCateg) LIKE '%stainless%';" 2>/dev/null || true
fi

# Remove seed SQL from webroot so it cannot be downloaded publicly
rm -f /var/www/html/dbtrading_seed.sql

exec apache2-foreground
