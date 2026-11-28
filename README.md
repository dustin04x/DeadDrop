# DEAD DROP

**DEAD DROP** is an intentionally vulnerable, beginner-friendly Linux CTF (Capture The Flag) machine inspired by VulNyx-style boot-to-root challenges. It simulates an abandoned corporate file-sharing server operated by the fictional organization **BlackVault Systems**.

---

## Overview

| Attribute | Details |
| :--- | :--- |
| **Machine Name** | DEAD DROP |
| **Difficulty** | Easy / Beginner |
| **Category** | Boot-to-Root / Web / Privilege Escalation |
| **Target OS** | Alpine Linux 3.24.4 (x86_64) |
| **Init / Process Supervisor** | OpenRC |
| **Services Exposed** | HTTP (Nginx / PHP 8.5-FPM), SSH (OpenSSH) |
| **Intended Flags** | `user.txt` (`/home/d.miller/user.txt`), `root.txt` (`/root/root.txt`) |

---

## Scenario

BlackVault Systems decommissioned node `BV-SRV-04`, an internal file exchange endpoint used by operations personnel to stage system archives and field reports. While automated monitoring and corporate SSO integrations were shut down during deprecation, the server daemon processes and dropzone endpoints were left running unattended. 

An administrative handover note and temporary operational files were left unpurged on the node, providing security testers an initial foothold into the host environment.

---

## High-Level Attack Chain

> [!NOTE]
> The summary below provides a conceptual overview without spoiling exact commands. For the full solution walkthrough, see [writeup/README.md](writeup/README.md).

1. **Reconnaissance & Service Enumeration**: Identify open network ports and inspect HTTP response headers exposing node metadata and service states.
2. **Directory & Asset Discovery**: Enumerate web application endpoints to locate legacy administrative archives and file ingestion interfaces.
3. **Information Disclosure & Credential Retrieval**: Extract deprecated operational handover documentation containing internal operator credentials.
4. **Initial Access via SSH**: Establish a remote interactive terminal session using the recovered operator account.
5. **Local Privilege Escalation**: Audit sudo permissions granted to the operator, examine root-executed maintenance utilities, and leverage misconfigured configuration file permissions to obtain administrative execution.

---

## Target Features & Architecture

- **Web Gateway (`web/`)**: A dark-themed corporate portal featuring node status metrics, an employee authentication gateway, and a direct payload dropzone.
- **Process Supervisor (`config/supervisord.conf`)**: Runs Nginx, PHP 8.2-FPM, and OpenSSH concurrently in a non-systemd container environment.
- **Web Server Configuration (`config/nginx.conf`)**: Configured with strict access controls (blocking direct `/backups/` web access) and FastCGI routing to PHP-FPM.
- **SSH Daemon Configuration (`config/sshd_config`)**: Restricts SSH access to user `d.miller` with password authentication enabled on port 22.
- **Maintenance Automation (`scripts/backup-maintenance`)**: A root-owned administrative script executed via `sudo` with `NOPASSWD`.

---

## Repository Structure

```text
dead-drop/
├── config/
│   ├── nginx.conf               # Nginx virtual host configuration
│   ├── sshd_config              # OpenSSH daemon configuration
│   └── supervisord.conf         # Supervisor configuration for multi-process management
├── scripts/
│   └── backup-maintenance       # Administrative shell script invoked via sudo
├── testing/
│   └── test_web.php             # Automated test suite for web application logic
├── web/
│   ├── assets/
│   │   ├── app.js               # Frontend UI scripts & upload handlers
│   │   └── style.css            # Custom CSS for BlackVault portal
│   ├── backups/
│   │   └── bv-backup-20240314.tar.gz  # Deprecated backup archive
│   ├── index.php                # Gateway landing page & activity log
│   ├── login.php                # Employee portal login interface
│   ├── upload.php               # Corporate payload dropzone
│   └── uploads/                 # Storage directory for uploaded files
├── Dockerfile                   # Container build recipe
├── docker-compose.yml           # Compose service definition with port mappings
├── vm/                          # Alpine Linux VM build scripts & skel
│   ├── build-vm.sh              # Automated VM image build
│   ├── test-vm.sh               # VM validation test suite (15 checks)
│   ├── README.md                # VM import/boot/network guide
│   └── skel/                    # Provisioning skeleton (scripts, configs)
├── dist/                        # Built VM artifacts (gitignored binaries)
│   ├── dead-drop.qcow2          # QEMU disk image
│   ├── dead-drop.img.xz         # Compressed raw disk image
│   ├── dead-drop.ova            # VirtualBox appliance
│   └── SHA256SUMS               # Checksums of all artifacts
├── CONTRIBUTING.md              # Guidelines for reporting bugs and contributing
├── LICENSE                      # MIT License
├── README.md                    # Project landing page & documentation
└── writeup/
    └── README.md                # Step-by-step walkthrough & solution guide
```

---

## Lab Security Warning

> [!CAUTION]
> **Intentionally Vulnerable Environment**: DEAD DROP contains deliberate security flaws designed for educational testing and CTF practice.
> - Run this container exclusively in an isolated virtual lab or strictly bound to `127.0.0.1`.
> - Do not expose the container ports to untrusted public networks or production infrastructure.

---

## Project Status

> [!IMPORTANT]
> **Current Status**: Alpine Linux VM packaged + Docker development build.
>
> DEAD DROP is available as a bootable, distributable Alpine Linux 3.24.4 VM
> (`.qcow2`, `.img.xz`, `.ova`) built with `alpine-make-vm-image`. Release
> assets and checksums are published on GitHub at
> https://github.com/dustin04x/DeadDrop/releases/tag/v1.0.0.
>
> A Docker-based deployment is also preserved in the repository root
> (`Dockerfile`, `docker-compose.yml`) for container-based testing.

---

## Prerequisites

- **Docker Engine**: Version 20.10 or newer
- **Docker Compose**: Version 2.0 or newer
- **VM hypervisor** (for VM build): QEMU/KVM, `qemu-img`, `xorriso`, VirtualBox (`VBoxManage`)
- **Host Tools (for testing)**: `curl`, `ssh`, web browser, network scanner (e.g., `nmap`)

---

## Setup & Deployment Instructions

All build and management commands below are executed from the **host machine** terminal inside the `dead-drop/` directory.

### 1. Build and Start the Lab

To build the container image and launch the background services:

```bash
docker compose up -d --build
```

### 2. Verify Service Health

Check that the container is running and inspect forwarded ports:

```bash
docker compose ps
```

Expected output:
```text
NAME        IMAGE                 COMMAND                  SERVICE     CREATED         STATUS         PORTS
dead-drop   dead-drop-dead-drop   "/usr/bin/supervisor…"   dead-drop   Up 2 minutes    127.0.0.1:2222->22/tcp, 127.0.0.1:8080->80/tcp
```

Check supervisor logs to confirm all three internal services (`nginx`, `php-fpm`, `sshd`) started successfully:

```bash
docker compose logs -f
```

### 3. Local Access Information

By default, ports are securely bound to `127.0.0.1` on the host:

| Service | Internal Port | Host Port | Connection URL / Command |
| :--- | :--- | :--- | :--- |
| **HTTP (Web)** | `80` | `8080` | [http://127.0.0.1:8080](http://127.0.0.1:8080) |
| **SSH (Terminal)** | `22` | `2222` | `ssh -p 2222 d.miller@127.0.0.1` |

### 4. Container Management Commands

- **Stop container**:
  ```bash
  docker compose down
  ```
- **Stop container and delete volumes**:
  ```bash
  docker compose down -v
  ```
- **Force clean rebuild**:
  ```bash
  docker compose build --no-cache
  docker compose up -d
  ```
- **Spawn a shell inside the container (troubleshooting/audit)**:
  ```bash
  docker exec -it dead-drop /bin/bash
  ```

---

## Solution Walkthrough

For complete documentation covering all reconnaissance steps, enumeration techniques, credential analysis, and root privilege escalation, refer to:

👉 [**Full Solution Walkthrough (writeup/README.md)**](writeup/README.md)

---

## Credits & License

- Designed and developed by **BlackVault CTF Labs / Community Contributors**.
- Distributed under the [MIT License](LICENSE).
