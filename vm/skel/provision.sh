#!/bin/sh
#
# DEAD DROP - Alpine VM provisioning script
# Runs inside the chroot of the target Alpine image (via alpine-make-vm-image
# --script-chroot). The script's own directory is bind-mounted at /mnt, which
# holds dead-drop-source.tar.gz (the existing web application).
#
set -eu

log() { echo "[dead-drop-provision] $*"; }

log "Starting DEAD DROP provisioning on Alpine $(cat /etc/alpine-release)"

# -----------------------------------------------------------
# Ensure community repository is available
# -----------------------------------------------------------
REPO_VER="$(cut -d. -f1-2 /etc/alpine-release)"
if ! grep -q 'community' /etc/apk/repositories 2>/dev/null; then
    echo "http://dl-cdn.alpinelinux.org/alpine/${REPO_VER}/community" >> /etc/apk/repositories
fi
apk update

# -----------------------------------------------------------
# Install challenge packages
# -----------------------------------------------------------
log "Installing challenge packages..."
apk add --no-cache \
    nginx \
    php85 \
    php85-fpm \
    php85-cli \
    php85-session \
    openssh-server \
    sudo \
    bash \
    shadow \
    curl \
    ca-certificates \
    zip \
    unzip \
    openrc

# php85-session's shared extension is not placed by a plain apk add in the
# build chroot; force-reinstall so session.so is present on disk.
apk add --force --no-cache php85-session

# -----------------------------------------------------------
# Directory structure
# -----------------------------------------------------------
log "Creating directory structure..."
mkdir -p /var/www/dead-drop/uploads
mkdir -p /opt/backup
mkdir -p /usr/local/sbin
mkdir -p /run/nginx
mkdir -p /run/php85-fpm
mkdir -p /run/sshd
mkdir -p /etc/nginx/conf.d

# -----------------------------------------------------------
# Deploy DEAD DROP web application
# -----------------------------------------------------------
log "Deploying web application..."
mkdir -p /tmp/ddsrc
tar -xzf /mnt/dead-drop-source.tar.gz -C /tmp/ddsrc
cp -a /tmp/ddsrc/web/. /var/www/dead-drop/
if [ -f /var/www/dead-drop/backups/bv-backup-20240314.tar.gz ]; then
    cp /var/www/dead-drop/backups/bv-backup-20240314.tar.gz /opt/backup/bv-backup-20240314.tar.gz
    chown d.miller:d.miller /opt/backup/bv-backup-20240314.tar.gz 2>/dev/null || true
    chmod 0644 /opt/backup/bv-backup-20240314.tar.gz
    rm -rf /var/www/dead-drop/backups
fi
cat > /etc/ssh/sshd_config <<'SSHD'
Port 22
AddressFamily any
ListenAddress 0.0.0.0
PermitRootLogin no
PasswordAuthentication yes
KbdInteractiveAuthentication no
AllowUsers d.miller
X11Forwarding no
PrintMotd no
Subsystem sftp /usr/lib/ssh/sftp-server
SSHD
install -o root -g root -m 0755 /tmp/ddsrc/scripts/backup-maintenance /usr/local/sbin/backup-maintenance

# -----------------------------------------------------------
# PHP-FPM pool configuration (Alpine: php81)
# -----------------------------------------------------------
log "Configuring PHP-FPM..."
cat > /etc/php85/php-fpm.d/www.conf <<'FPM'
[www]
listen = /run/php-fpm85.sock
listen.owner = nginx
listen.group = nginx
listen.mode = 0660
user = nginx
group = nginx
pm = dynamic
pm.max_children = 5
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
chdir = /
env[OPERATOR_USER] = d.miller
env[OPERATOR_PASS] = "V@ult2024!Secure"
FPM

# -----------------------------------------------------------
# Nginx configuration
# -----------------------------------------------------------
log "Configuring Nginx..."
cat > /etc/nginx/nginx.conf <<'NGINX'
user nginx;
worker_processes 1;

error_log /var/log/nginx/error.log warn;
pid /run/nginx.pid;

events {
    use epoll;
    worker_connections 1024;
}

http {
    include /etc/nginx/mime.types;
    default_type application/octet-stream;

    access_log /var/log/nginx/access.log;

    sendfile on;
    keepalive_timeout 65;

    include /etc/nginx/conf.d/*.conf;
}
NGINX

# Nginx site config: serves the DEAD DROP app and routes PHP to PHP-FPM
cat > /etc/nginx/conf.d/default.conf <<'NGINXSITE'
server {
    listen 80 default_server;
    server_name _;

    root /var/www/dead-drop;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location /backups/ {
        deny all;
        return 403;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php-fpm85.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\. {
        deny all;
    }
}
NGINXSITE

# Alpine's default mime.types may not exist; create minimal if missing
if [[ ! -f /etc/nginx/mime.types ]]; then
    cat > /etc/nginx/mime.types <<'MIME'
types {
    text/html                             html htm shtml;
    text/css                              css;
    text/xml                              xml;
    image/gif                             gif;
    image/jpeg                            jpeg jpg;
    application/javascript                js;
    application/x-httpd-php               php;
    application/octet-stream              bin dat tar.gz;
}
default_type application/octet-stream;
MIME
fi

# -----------------------------------------------------------
# Permissions on uploads (intentionally writable for the vuln)
# -----------------------------------------------------------
log "Setting upload permissions..."
chown -R nginx:nginx /var/www/dead-drop/uploads
chmod 0777 /var/www/dead-drop/uploads

# -----------------------------------------------------------
# Create d.miller user (shadow utilities; adduser may reject dots)
# -----------------------------------------------------------
log "Creating d.miller user..."
if ! id d.miller >/dev/null 2>&1; then
    useradd -m -s /bin/bash d.miller
fi
echo 'd.miller:V@ult2024!Secure' | chpasswd
chmod 0750 /home/d.miller
chown d.miller:d.miller /home/d.miller
if [ -f /opt/backup/bv-backup-20240314.tar.gz ]; then
    chown d.miller:d.miller /opt/backup/bv-backup-20240314.tar.gz
fi

# -----------------------------------------------------------
# Privilege-escalation path: writable sourced config + sudo
# -----------------------------------------------------------
log "Setting up privilege escalation path..."
printf '%s\n' 'echo "[BlackVault] Backup configuration loaded"' > /opt/backup/maintenance.conf
chown d.miller:d.miller /opt/backup/maintenance.conf
chmod 0664 /opt/backup/maintenance.conf

cat > /etc/sudoers.d/d-miller <<'SUDOERS'
d.miller ALL=(root) NOPASSWD: /usr/local/sbin/backup-maintenance
SUDOERS
chmod 0440 /etc/sudoers.d/d-miller

# -----------------------------------------------------------
# Challenge flags
# -----------------------------------------------------------
log "Creating challenge flags..."
printf '%s\n' 'D34dDr0p{1t5_34sy_4nyw4y5}' > /home/d.miller/user.txt
chown d.miller:d.miller /home/d.miller/user.txt
chmod 0600 /home/d.miller/user.txt

printf '%s\n' 'D34dDr0p{r00t_15_4n0th3r_5t3p}' > /root/root.txt
chown root:root /root/root.txt
chmod 0600 /root/root.txt

# -----------------------------------------------------------
# SSH host keys
# -----------------------------------------------------------
log "Generating SSH host keys..."
rm -f /etc/ssh/ssh_host_*
ssh-keygen -A

# -----------------------------------------------------------
# Networking: DHCP on eth0 (Alpine OpenRC)
# -----------------------------------------------------------
log "Configuring networking..."
cat > /etc/network/interfaces <<'NET'
auto lo
iface lo inet loopback

auto eth0
iface eth0 inet dhcp
NET

# -----------------------------------------------------------
# Enable services at boot via OpenRC
# -----------------------------------------------------------
log "Enabling services at boot..."
rc-update add networking default
rc-update add nginx default
rc-update add php-fpm85 default
rc-update add sshd default

# -----------------------------------------------------------
# Validate configuration syntax
# -----------------------------------------------------------
log "Validating configuration..."
nginx -t 2>&1 || true
php-fpm85 -t 2>&1 || true
sshd -t 2>&1 || true

log "DEAD DROP provisioning complete."
