# DEAD DROP — Alpine VM (VulNyx-style Boot-to-Root)

DEAD DROP is an intentionally vulnerable, beginner-friendly Linux CTF machine
inspired by VulNyx-style boot-to-root challenges. It simulates an abandoned
corporate file-sharing server operated by the fictional organization
**BlackVault Systems**.

This directory contains the **Alpine Linux VM build** of DEAD DROP, packaged as
a distributable virtual appliance.

## Challenge identity

| Attribute | Details |
|-----------|---------|
| Machine name | DEAD DROP |
| Difficulty | Easy / Beginner |
| Category | Boot-to-Root / Web / Privilege Escalation |
| Target OS | Alpine Linux 3.24.4 (x86_64) |
| Init system | OpenRC |
| Services exposed | HTTP (Nginx + PHP-FPM), SSH (OpenSSH) |
| Web root | /var/www/dead-drop |
| SSH account | d.miller / V@ult2024!Secure |

## Intended attack chain (preserved)

1. Web reconnaissance & directory discovery.
2. Discover an unrestricted PHP file upload (`/upload.php`).
3. Upload a PHP payload and obtain RCE as the Nginx/PHP worker account (`nginx`).
4. Discover the internal backup archive via RCE (`/opt/backup/bv-backup-20240314.tar.gz`).
5. Extract SSH credentials for `d.miller` from `operator_notes.txt`.
6. Connect over SSH as `d.miller`.
7. Discover the sudo misconfiguration (`NOPASSWD: /usr/local/sbin/backup-maintenance`).
8. `backup-maintenance` sources `/opt/backup/maintenance.conf`, which is writable by `d.miller`.
9. Exploit the writable sourced config to obtain root.
10. Retrieve the root flag.

## Deliverables (in `dist/`)

| Artifact | Description |
|----------|-------------|
| `dead-drop.qcow2` | QEMU disk image (qcow2) |
| `dead-drop.img` | Raw disk image |
| `dead-drop.ova` | VirtualBox appliance (OVA) |
| `SHA256SUMS` | SHA-256 checksums of the three artifacts above |

## Build

The complete build is automated by `vm/build-vm.sh`. It:

1. Downloads and verifies the official Alpine Linux 3.24.4 package repositories.
2. Builds a bootable Alpine VM disk image using `alpine-make-vm-image`.
3. Installs nginx, php85-fpm, openssh-server, sudo, bash, shadow, curl, openrc.
4. Deploys the existing DEAD DROP web application (`web/`, `config/`, `scripts/backup-maintenance`).
5. Configures Nginx + PHP-FPM, SSH, users, flags, sudoers, and the privilege-escalation path.
6. Enables all services at boot via OpenRC.
7. Converts the image to raw `.img`, builds a VirtualBox `.ova`, and generates `SHA256SUMS`.

Run from the repository root:

```
./vm/build-vm.sh
```

Requires: `sudo`, `qemu-img`, `qemu-system-x86_64`, `xorriso`, `VBoxManage`, `curl`, `sha256sum`.
The build downloads the Alpine package index from
`http://dl-cdn.alpinelinux.org/alpine/v3.24/` (main + community).

## Network configuration

The VM uses **DHCP** (`eth0`) by default. It is intended for isolated lab
networks (VirtualBox Host-Only / Internal Network, or QEMU user-mode
networking with port forwarding). **Do not expose it directly to the public
internet.**

### QEMU (user-mode networking with host port forwarding)

Choose temporary host-side ports (do not assume 8080/2222 are free):

```
qemu-system-x86_64 -machine q35,accel=kvm -cpu host -m 768M -smp 1 \
  -drive file=dist/dead-drop.qcow2,if=virtio,format=qcow2 \
  -netdev user,id=net0,hostfwd=tcp:127.0.0.1:18080-:80,hostfwd=tcp:127.0.0.1:12222-:22 \
  -device virtio-net-pci,netdev=net0 -display none
```

- HTTP: `http://127.0.0.1:18080`
- SSH: `ssh -p 12222 d.miller@127.0.0.1` (password: `V@ult2024!Secure`)

KVM acceleration is used automatically when `/dev/kvm` is available.

### VirtualBox

Import `dist/dead-drop.ova` into VirtualBox (File → Import Appliance). The
appliance uses NAT by default. To reach the VM from the host, configure port
forwarding on the VM's NAT adapter:

- Host Port `18080` → Guest Port `80` (HTTP)
- Host Port `12222` → Guest Port `22` (SSH)

For an isolated lab, switch the adapter to **Host-Only Adapter** or
**Internal Network** instead of NAT. The VM obtains its IP via DHCP.

## Access details

| Service | Guest port | Example (QEMU port forward) |
|---------|-----------|------------------------------|
| HTTP (Nginx + PHP-FPM) | 80 | http://127.0.0.1:18080 |
| SSH (OpenSSH) | 22 | ssh -p 12222 d.miller@127.0.0.1 |

SSH credentials: `d.miller` / `V@ult2024!Secure`

## Validation

Run the automated test script (boots the QCOW2 in QEMU and verifies every
stage of the challenge):

```
./vm/test-vm.sh
```

It checks: boot/persistence, Nginx/PHP-FPM/SSH at boot, HTTP/SSH reachability,
homepage/login/upload/backup endpoints, PHP RCE as the `nginx` worker,
backup archive credentials, SSH login, `sudo -l`, writable
`maintenance.conf`, privilege escalation to root, and both flags.

## VM resources

- vCPUs: 1
- RAM: 768 MiB
- Disk: 8 GiB (qcow2, sparse)

## Lab security warning

DEAD DROP contains deliberate security flaws (unrestricted PHP upload,
internal credential-bearing backup, writable sourced sudo config). Run it
exclusively in an isolated virtual lab. Do not expose its ports to untrusted
or public networks.

## Docker implementation

The original Docker-based implementation is preserved in the repository root
(`Dockerfile`, `docker-compose.yml`, `web/`, `config/`). This VM build does
not modify or remove it.
