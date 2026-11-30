#!/usr/bin/env bash
# Preparação ÚNICA da VPS (Ubuntu 24.04) para o Sankaku Admin. Rode como root:
#   curl -fsSL https://raw.githubusercontent.com/franciscomduarte/sankaku_admin/main/deploy/server-setup.sh -o setup.sh
#   less setup.sh      # leia antes de rodar
#   DOMAIN=admin.sankaku.com.br CERT_EMAIL=voce@exemplo.com bash setup.sh
#
# O que faz: instala Nginx, PHP 8.4, PostgreSQL, Composer, Node; cria o usuário `deploy`,
# o banco, o vhost do domínio e o .env de produção (com APP_KEY e senha do banco gerados).
# O que NÃO faz: não mexe em firewall nem em sites/serviços já existentes na VPS.
set -euo pipefail

DOMAIN="${DOMAIN:?defina DOMAIN, ex.: admin.sankaku.com.br}"
CERT_EMAIL="${CERT_EMAIL:-}"
REPO="${REPO:-https://github.com/franciscomduarte/sankaku_admin.git}"
APP_DIR=/var/www/sankaku-admin
DB_NAME=sankaku_admin
DB_USER=sankaku_admin

[ "$(id -u)" -eq 0 ] || { echo "Rode como root."; exit 1; }
export DEBIAN_FRONTEND=noninteractive

echo "==> Pacotes"
apt-get update -y
apt-get install -y nginx postgresql git unzip curl ca-certificates gnupg software-properties-common certbot python3-certbot-nginx
add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-intl php8.4-bcmath
if ! command -v composer >/dev/null; then
  curl -fsSL https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi
if ! command -v node >/dev/null || [ "$(node -v | cut -d. -f1 | tr -d v)" -lt 20 ]; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
  apt-get install -y nodejs
fi

echo "==> Usuário de deploy"
id deploy >/dev/null 2>&1 || adduser --disabled-password --gecos "" deploy
usermod -aG www-data deploy
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
touch /home/deploy/.ssh/authorized_keys
chown deploy:deploy /home/deploy/.ssh/authorized_keys
chmod 600 /home/deploy/.ssh/authorized_keys
# só pode recarregar o PHP-FPM sem senha
echo 'deploy ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm' > /etc/sudoers.d/deploy-sankaku
chmod 440 /etc/sudoers.d/deploy-sankaku

echo "==> Banco (PostgreSQL só em localhost)"
DB_PASS_FILE=/root/.sankaku_admin_db_pass
if [ ! -f "$DB_PASS_FILE" ]; then
  openssl rand -hex 24 > "$DB_PASS_FILE"; chmod 600 "$DB_PASS_FILE"
fi
DB_PASS="$(cat "$DB_PASS_FILE")"
sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$ BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${DB_USER}') THEN
    CREATE ROLE ${DB_USER} LOGIN PASSWORD '${DB_PASS}';
  ELSE
    ALTER ROLE ${DB_USER} PASSWORD '${DB_PASS}';
  END IF;
END \$\$;
SQL
sudo -u postgres psql -tc "SELECT 1 FROM pg_database WHERE datname='${DB_NAME}'" | grep -q 1 \
  || sudo -u postgres createdb -O "${DB_USER}" -E UTF8 "${DB_NAME}"

echo "==> Código"
install -d -o deploy -g www-data /var/www
if [ ! -d "$APP_DIR/.git" ]; then
  sudo -u deploy git clone "$REPO" "$APP_DIR"
fi
chown -R deploy:www-data "$APP_DIR"

echo "==> .env de produção"
if [ ! -f "$APP_DIR/.env" ]; then
  sudo -u deploy cp "$APP_DIR/.env.example" "$APP_DIR/.env"
  sudo -u deploy bash -c "cd $APP_DIR && composer install --no-dev --no-interaction --optimize-autoloader && php artisan key:generate --force"
  sed -i \
    -e "s|^APP_ENV=.*|APP_ENV=production|" \
    -e "s|^APP_DEBUG=.*|APP_DEBUG=false|" \
    -e "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" \
    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" \
    -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" \
    "$APP_DIR/.env"
  grep -q '^SESSION_SECURE_COOKIE' "$APP_DIR/.env" || echo 'SESSION_SECURE_COOKIE=true' >> "$APP_DIR/.env"
  chown deploy:www-data "$APP_DIR/.env"; chmod 640 "$APP_DIR/.env"
fi

echo "==> Permissões de escrita do Laravel"
install -d -o deploy -g www-data -m 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R g+w "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

echo "==> Nginx"
cat > /etc/nginx/sites-available/sankaku-admin <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;
    client_max_body_size 5m;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ /\.(?!well-known).* { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/sankaku-admin /etc/nginx/sites-enabled/sankaku-admin
nginx -t && systemctl reload nginx

echo "==> Primeiro deploy"
sudo -u deploy bash "$APP_DIR/deploy/deploy.sh" origin/main

if [ -n "$CERT_EMAIL" ]; then
  echo "==> HTTPS (Let's Encrypt) — o DNS de ${DOMAIN} precisa já apontar para esta VPS"
  certbot --nginx -d "${DOMAIN}" -m "${CERT_EMAIL}" --agree-tos --no-eff-email --redirect -n
else
  echo "!! Sem CERT_EMAIL: HTTPS não configurado. Rode depois: certbot --nginx -d ${DOMAIN} -m SEU@EMAIL --agree-tos --redirect"
fi

cat <<FIM

Pronto. Falta:
  1. Colocar a chave PÚBLICA do deploy em /home/deploy/.ssh/authorized_keys
  2. Criar o primeiro admin:  sudo -u deploy php $APP_DIR/artisan sankaku:professor --admin
  3. Cadastrar os secrets no GitHub (DEPLOY_HOST, DEPLOY_USER=deploy, DEPLOY_SSH_KEY, DEPLOY_KNOWN_HOSTS)
FIM
