FROM debian:12

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends nginx php-fpm php-cli openssh-server sudo supervisor zip unzip procps curl && rm -rf /var/lib/apt/lists/*

RUN useradd -m -s /bin/bash d.miller && echo "d.miller:V@ult2024!Secure" | chpasswd && chmod 750 /home/d.miller

RUN mkdir -p /run/sshd /run/php /opt/backup /var/www/dead-drop/uploads

COPY web/ /var/www/dead-drop/
COPY config/sshd_config /etc/ssh/sshd_config
COPY config/nginx.conf /etc/nginx/sites-available/default
COPY config/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY scripts/backup-maintenance /usr/local/sbin/backup-maintenance

RUN if [ -f /var/www/dead-drop/backups/bv-backup-20240314.tar.gz ]; then \
        cp /var/www/dead-drop/backups/bv-backup-20240314.tar.gz /opt/backup/bv-backup-20240314.tar.gz && \
        chown d.miller:d.miller /opt/backup/bv-backup-20240314.tar.gz && \
        chmod 644 /opt/backup/bv-backup-20240314.tar.gz && \
        rm -rf /var/www/dead-drop/backups; \
    fi

RUN printf "%s\n" 'echo "[BlackVault] Backup configuration loaded"' > /opt/backup/maintenance.conf && chown d.miller:d.miller /opt/backup/maintenance.conf && chmod 664 /opt/backup/maintenance.conf

RUN chown root:root /usr/local/sbin/backup-maintenance && chmod 755 /usr/local/sbin/backup-maintenance

RUN printf "%s\n" 'd.miller ALL=(root) NOPASSWD: /usr/local/sbin/backup-maintenance' > /etc/sudoers.d/d-miller && chmod 440 /etc/sudoers.d/d-miller && visudo -cf /etc/sudoers.d/d-miller

RUN chown -R www-data:www-data /var/www/dead-drop/uploads && chmod 777 /var/www/dead-drop/uploads

RUN ssh-keygen -A

RUN echo "D34dDr0p{1t5_34sy_4nyw4y5}" > /home/d.miller/user.txt && chown d.miller:d.miller /home/d.miller/user.txt && chmod 600 /home/d.miller/user.txt
RUN echo "D34dDr0p{r00t_15_4n0th3r_5t3p}" > /root/root.txt && chmod 600 /root/root.txt

EXPOSE 80 22

CMD ["/usr/bin/supervisord", "-n"]

RUN nginx -t && php-fpm8.2 -t && sshd -t
