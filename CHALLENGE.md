# DEAD DROP — Attacker Challenge Description

**Target:** DEAD DROP (BlackVault corporate file-sharing server, node BV-SRV-04)
**Difficulty:** Easy
**Goal:** Retrieve the user flag and the root flag.

## Scenario

BlackVault Systems decommissioned node `BV-SRV-04`, an internal file exchange
endpoint used by operations personnel to stage system archives and field
reports. While automated monitoring and corporate SSO integrations were shut
down during deprecation, the server daemon processes and dropzone endpoints
were left running unattended.

An administrative handover note and temporary operational files were left
unpurged on the node, providing an initial foothold into the host environment.

## Target

- **OS:** Alpine Linux 3.24.4 (x86_64), OpenRC init
- **Web:** Nginx + PHP-FPM on port 80
- **SSH:** OpenSSH on port 22 (user `d.miller` only)
- **Web root:** `/var/www/dead-drop`
- **Credentials:** `d.miller` / `V@ult2024!Secure`

## Flags

- **User flag:** `D34dDr0p{1t5_34sy_4nyw4y5}` — `/home/d.miller/user.txt`
- **Root flag:** `D34dDr0p{r00t_15_4n0th3r_5t3p}` — `/root/root.txt`

## Hints (intentional weaknesses)

- The web upload endpoint (`/upload.php`) accepts any file type, including
  `.php`, and stores them in `/uploads/` inside the web root. Uploaded PHP
  files are executed by PHP-FPM, providing initial remote code execution.
- Operational backup archives are staged locally on the internal filesystem in
  `/opt/backup/` (containing handover notes with operator credentials),
  accessible once an initial local foothold is established via RCE. Direct
  external web access to backups is blocked.
- The maintenance script `/usr/local/sbin/backup-maintenance` is runnable by
  `d.miller` via `sudo` without a password, and it sources
  `/opt/backup/maintenance.conf`, which is writable by `d.miller`.

## Lab safety

Run this machine only in an isolated virtual lab (host-only / internal
network or QEMU user-mode port forwarding bound to localhost). Do not expose
it to the public internet.
