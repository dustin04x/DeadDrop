#!/usr/bin/env bash
#
# DEAD DROP - Alpine VM Build Script
#
# Builds a bootable VulNyx-style Alpine Linux VM (DEAD DROP CTF machine)
# using the official alpine-make-vm-image tool, then exports QCOW2, raw IMG,
# and VirtualBox OVA artifacts with SHA256 checksums.
#
# Produces (in dist/):
#   dead-drop.qcow2   - QEMU disk image
#   dead-drop.img     - Raw disk image
#   dead-drop.ova     - VirtualBox appliance
#   SHA256SUMS        - Checksums for the final artifacts
#
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$ROOT/build"
DIST_DIR="$ROOT/dist"
VM_DIR="$ROOT/vm"

QCOW_NAME="dead-drop.qcow2"
IMG_NAME="dead-drop.img"
OVA_NAME="dead-drop.ova"
OVA_VM_NAME="DEAD-DROP"
IMAGE_SIZE="3G"

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"
}

need() {
    command -v "$1" >/dev/null 2>&1 || {
        echo "Missing dependency: $1" >&2
        exit 1
    }
}

# Host tools required
for cmd in sudo qemu-img qemu-system-x86_64 xorriso VBoxManage sha256sum; do
    need "$cmd"
done

# alpine-make-vm-image (bundled in build/)
AMI="$BUILD_DIR/alpine-make-vm-image"
if [[ ! -x "$AMI" ]]; then
    echo "alpine-make-vm-image not found at $AMI" >&2
    exit 1
fi

# Repository sanity
if [[ ! -d "$ROOT/web" || ! -d "$ROOT/config" || ! -f "$ROOT/scripts/backup-maintenance" ]]; then
    echo "Run this from the DEAD DROP repository; expected web/, config/, scripts/backup-maintenance." >&2
    exit 1
fi

# Rebuild source tarball (idempotent)
tar -czf "$VM_DIR/skel/dead-drop-source.tar.gz" -C "$ROOT" web config scripts/backup-maintenance

# Clean any previous VirtualBox VM
if VBoxManage list vms | grep -Fq "\"$OVA_VM_NAME\""; then
    log "Removing existing VirtualBox VM '$OVA_VM_NAME'..."
    VBoxManage controlvm "$OVA_VM_NAME" poweroff 2>/dev/null || true
    sleep 2
    VBoxManage unregistervm "$OVA_VM_NAME" --delete 2>/dev/null || true
fi

mkdir -p "$BUILD_DIR" "$DIST_DIR"

rm -f "$BUILD_DIR/$QCOW_NAME"

log "[1/5] Building Alpine VM disk image with alpine-make-vm-image..."

# NOTE: -c --script-chroot binds vm/skel at /mnt inside the image and chroots
# into the image before running provision.sh. provision.sh can read
# /mnt/dead-drop-source.tar.gz. All package/user/service changes target the
# image filesystem.
sudo "$AMI" \
    --arch x86_64 \
    --branch v3.24 \
    --boot-mode BIOS \
    --image-format qcow2 \
    --image-size "$IMAGE_SIZE" \
    --kernel-flavor virt \
    --serial-console \
    --packages "nginx php85 php85-fpm php85-cli php85-session openssh-server sudo bash shadow curl ca-certificates zip unzip openrc" \
    --repositories-file "$VM_DIR/skel/repositories" \
    --script-chroot \
    -- "$BUILD_DIR/$QCOW_NAME" "$VM_DIR/skel/provision.sh"

log "QCOW2 image built: $BUILD_DIR/$QCOW_NAME"

# Copy QCOW2 to dist
cp "$BUILD_DIR/$QCOW_NAME" "$DIST_DIR/$QCOW_NAME"

log "[2/5] Converting QCOW2 to raw IMG..."
qemu-img convert -f qcow2 -O raw \
    "$DIST_DIR/$QCOW_NAME" "$DIST_DIR/$IMG_NAME"

log "[3/5] Creating VirtualBox VM and exporting OVA..."
# Clean previous export artifacts and VirtualBox VM state
rm -f "$DIST_DIR/$OVA_NAME" "$DIST_DIR/dead-drop.vdi"
if VBoxManage list vms | grep -Fq "\"$OVA_VM_NAME\""; then
    VBoxManage controlvm "$OVA_VM_NAME" poweroff 2>/dev/null || true
    sleep 2
    VBoxManage unregistervm "$OVA_VM_NAME" --delete 2>/dev/null || true
fi

VBoxManage createvm --name "$OVA_VM_NAME" --ostype Linux_64 \
    --register --basefolder "$BUILD_DIR/virtualbox"

VBoxManage modifyvm "$OVA_VM_NAME" \
    --memory 768 --cpus 1 \
    --ioapic on --boot1 disk --boot2 none --boot3 none --boot4 none \
    --nic1 nat

VBoxManage storagectl "$OVA_VM_NAME" --name SATA --add sata --controller IntelAhci
VBoxManage convertfromraw \
    "$DIST_DIR/$IMG_NAME" \
    "$DIST_DIR/dead-drop.vdi" \
    --format VDI --variant Standard
VBoxManage storageattach "$OVA_VM_NAME" --storagectl SATA \
    --port 0 --device 0 --type hdd --medium "$DIST_DIR/dead-drop.vdi"

VBoxManage export "$OVA_VM_NAME" \
    --output "$DIST_DIR/$OVA_NAME" \
    --manifest

if command -v xz >/dev/null 2>&1; then
    log "Compressing raw IMG to xz..."
    xz -k -f -T0 "$DIST_DIR/$IMG_NAME"
fi

log "[4/5] Generating SHA256SUMS..."
(
    cd "$DIST_DIR"
    if [[ -f "$IMG_NAME.xz" ]]; then
        sha256sum "$QCOW_NAME" "$IMG_NAME" "$IMG_NAME.xz" "$OVA_NAME" > SHA256SUMS
    else
        sha256sum "$QCOW_NAME" "$IMG_NAME" "$OVA_NAME" > SHA256SUMS
    fi
)

log "[5/5] Build complete."
log "Artifacts in $DIST_DIR:"
ls -lh "$DIST_DIR/$QCOW_NAME" "$DIST_DIR/$IMG_NAME" "$DIST_DIR/$OVA_NAME" "$DIST_DIR/SHA256SUMS"
echo
echo "QEMU launch (with host port forwarding):"
echo "  qemu-system-x86_64 -machine q35,accel=kvm -cpu host -m 768M -smp 1 \\"
echo "    -drive file=\$PWD/dist/dead-drop.qcow2,if=virtio,format=qcow2 \\"
echo "    -netdev user,id=net0,hostfwd=tcp:127.0.0.1:8080-:80,hostfwd=tcp:127.0.0.1:2222-:22 \\"
echo "    -device virtio-net-pci,netdev=net0 -display none -serial stdio"
echo
echo "SSH test: ssh -p 2222 d.miller@127.0.0.1  (password: V@ult2024!Secure)"
echo "Web test: http://127.0.0.1:8080"
