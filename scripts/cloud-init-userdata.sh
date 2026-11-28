#!/bin/bash
set -Eeuo pipefail
exec > >(tee -a /var/log/dead-drop-provision.log) 2>&1

export DEBIAN_FRONTEND=noninteractive

echo "[DEAD DROP] Starting native Debian provisioning..."

SEED_DIR="/var/lib/cloud/seed/nocloud"
if [[ ! -f "$SEED_DIR/dead-drop-source.tar.gz" ]]; then
    mkdir -p /mnt/cidata
    mounted=0
    for device in /dev/disk/by-label/cidata /dev/sr0 /dev/sr1; do
        if [[ -e "$device" ]] && mount -o ro "$device" /mnt/cidata 2>/dev/null; then
            SEED_DIR="/mnt/cidata"
            mounted=1
            break
        fi
    done
    if [[ "$mounted" -ne 1 || ! -f "$SEED_DIR/dead-drop-source.tar.gz" ]]; then
        echo "[DEAD DROP] Cannot locate the NoCloud source archive." >&2
        exit 1
    fi
fi

apt-get update
apt-get install -y --no-install-recommends \
    nginx php-fpm php-cli openssh-server sudo zip unzip procps curl ca-certificates

mkdir -p /var/www/dead-drop/uploads /opt/backup /run/sshd
mkdir -p /tmp/dead-drop-source
tar -xzf "$SEED_DIR/dead-drop-source.tar.gz" -C /tmp/dead-drop-source

cp -a /tmp/dead-drop-source/web/. /var/www/dead-drop/
if [[ -f /var/www/dead-drop/backups/bv-backup-20240314.tar.gz ]]; then
    cp /var/www/dead-drop/backups/bv-backup-20240314.tar.gz /opt/backup/bv-backup-20240314.tar.gz
    chown d.miller:d.miller /opt/backup/bv-backup-20240314.tar.gz 2>/dev/null || true
    chmod 0644 /opt/backup/bv-backup-20240314.tar.gz
    rm -rf /var/www/dead-drop/backups
fi
cp /tmp/dead-drop-source/config/nginx.conf /etc/nginx/sites-available/default
cp /tmp/dead-drop-source/config/sshd_config /etc/ssh/sshd_config
install -o root -g root -m 0755 \
    /tmp/dead-drop-source/scripts/backup-maintenance \
    /usr/local/sbin/backup-maintenance

# Recreate the intentionally vulnerable challenge operator account.
if ! id d.miller >/dev/null 2>&1; then
    useradd -m -s /bin/bash d.miller
fi
echo 'd.miller:V@ult2024!Secure' | chpasswd
chmod 0750 /home/d.miller

# The intended privilege-escalation weakness: root runs this script,
# which sources a configuration file writable by d.miller.
printf '%s\n' 'echo "[BlackVault] Backup configuration loaded"' > /opt/backup/maintenance.conf
chown d.miller:d.miller /opt/backup/maintenance.conf
chmod 0664 /opt/backup/maintenance.conf

cat > /etc/sudoers.d/d-miller <<'SUDOERS'
d.miller ALL=(root) NOPASSWD: /usr/local/sbin/backup-maintenance
SUDOERS
chmod 0440 /etc/sudoers.d/d-miller
visudo -cf /etc/sudoers.d/d-miller

# Preserve the PHP application's expected environment variables in PHP-FPM.
cat >> /etc/php/8.2/fpm/pool.d/www.conf <<'FPMENV'

; DEAD DROP application environment
env[OPERATOR_USER] = d.miller
env[OPERATOR_PASS] = V@ult2024!Secure
FPMENV

chown -R www-data:www-data /var/www/dead-drop/uploads
chmod 0777 /var/www/dead-drop/uploads

# Recreate the challenge flags on the native VM.
log "Creating challenge flags..."
printf '%s\n' 'D34dDr0p{1t5_34sy_4nyw4y5}' > /home/d.miller/user.txt
chown d.miller:d.miller /home/d.miller/user.txt
chmod 0600 /home/d.miller/user.txt

printf '%s\n' 'D34dDr0p{r00t_15_4n0th3r_5t3p}' > /root/root.txt
chown root:root /root/root.txt
chmod 0600 /root/root.txt

# Generate host keys for this VM rather than retaining image defaults.
rm -f /etc/ssh/ssh_host_*
ssh-keygen -A

nginx -t
php-fpm8.2 -t
sshd -t

systemctl enable nginx
systemctl enable php8.2-fpm
systemctl enable ssh
systemctl restart php8.2-fpm
systemctl restart nginx
systemctl restart ssh

echo "[DEAD DROP] provisioning complete"
sync
sleep 3
systemctl poweroff
