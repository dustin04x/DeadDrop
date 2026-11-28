#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$ROOT/build"
DIST_DIR="$ROOT/dist"
BASE_URL="https://cloudfront.debian.net/cdimage/cloud/bookworm/latest"
BASE_IMAGE="debian-12-genericcloud-amd64.qcow2"
VM_NAME="DEAD-DROP-Export"

need() {
    command -v "$1" >/dev/null 2>&1 || {
        echo "Missing dependency: $1" >&2
        exit 1
    }
}

for cmd in curl sha512sum grep tar xorriso qemu-img qemu-system-x86_64 VBoxManage; do
    need "$cmd"
done

if [[ ! -d "$ROOT/web" || ! -d "$ROOT/config" || ! -f "$ROOT/scripts/backup-maintenance" ]]; then
    echo "Run this from the DEAD DROP repository; expected web/, config/, and scripts/backup-maintenance." >&2
    exit 1
fi

if VBoxManage list vms | grep -Fq "\"$VM_NAME\""; then
    echo "VirtualBox VM '$VM_NAME' already exists. Rename/remove that VM in VirtualBox before rebuilding." >&2
    exit 1
fi

mkdir -p "$BUILD_DIR" "$DIST_DIR"

echo "[1/7] Downloading official Debian 12 cloud image..."
curl -fL --retry 3 "$BASE_URL/$BASE_IMAGE" -o "$BUILD_DIR/$BASE_IMAGE"
curl -fL --retry 3 "$BASE_URL/SHA512SUMS" -o "$BUILD_DIR/SHA512SUMS"
(
    cd "$BUILD_DIR"
    grep "  $BASE_IMAGE\$" SHA512SUMS | sha512sum -c -
)

echo "[2/7] Packaging the existing DEAD DROP project..."
tar -czf "$BUILD_DIR/dead-drop-source.tar.gz" \
    -C "$ROOT" web config scripts/backup-maintenance

echo "[3/7] Preparing cloud-init seed..."
cp "$ROOT/scripts/cloud-init-userdata.sh" "$BUILD_DIR/user-data"
cat > "$BUILD_DIR/meta-data" <<'EOF'
instance-id: dead-drop-build-001
local-hostname: dead-drop
EOF

xorriso -as mkisofs \
    -output "$BUILD_DIR/seed.iso" \
    -volid cidata -joliet -rock \
    "$BUILD_DIR/user-data" \
    "$BUILD_DIR/meta-data" \
    "$BUILD_DIR/dead-drop-source.tar.gz"

echo "[4/7] Creating the 20 GiB VM disk..."
cp "$BUILD_DIR/$BASE_IMAGE" "$BUILD_DIR/DEAD-DROP.qcow2"
qemu-img resize "$BUILD_DIR/DEAD-DROP.qcow2" 20G

rm -f "$BUILD_DIR/firstboot.log" "$BUILD_DIR/qemu.pid"
echo "[5/7] Booting QEMU and provisioning Debian (this can take several minutes)..."
qemu-system-x86_64 \
    -name DEAD-DROP-build \
    -machine q35,accel=kvm \
    -cpu host \
    -m 4096 -smp 2 \
    -drive "file=$BUILD_DIR/DEAD-DROP.qcow2,if=virtio,format=qcow2" \
    -drive "file=$BUILD_DIR/seed.iso,media=cdrom,readonly=on" \
    -netdev user,id=net0 \
    -device virtio-net-pci,netdev=net0 \
    -display none \
    -serial "file:$BUILD_DIR/firstboot.log" \
    -monitor none \
    -no-reboot \
    -daemonize \
    -pidfile "$BUILD_DIR/qemu.pid"

QEMU_PID="$(cat "$BUILD_DIR/qemu.pid")"
DEADLINE=$((SECONDS + 900))
while kill -0 "$QEMU_PID" 2>/dev/null; do
    if (( SECONDS >= DEADLINE )); then
        echo "Provisioning timed out after 15 minutes. Recent serial output:" >&2
        tail -n 80 "$BUILD_DIR/firstboot.log" 2>/dev/null || true
        kill "$QEMU_PID" 2>/dev/null || true
        exit 1
    fi
    sleep 5
done

if ! grep -q "DEAD DROP provisioning complete" "$BUILD_DIR/firstboot.log"; then
    echo "Provisioning did not report completion. Recent serial output:" >&2
    tail -n 100 "$BUILD_DIR/firstboot.log" 2>/dev/null || true
    echo "Inspect build/firstboot.log and build again after fixing the issue." >&2
    exit 1
fi

echo "[6/7] Creating raw IMG and VirtualBox VDI..."
qemu-img convert -p -f qcow2 -O raw \
    "$BUILD_DIR/DEAD-DROP.qcow2" "$DIST_DIR/DEAD-DROP.img"

VBoxManage convertfromraw \
    "$DIST_DIR/DEAD-DROP.img" \
    "$DIST_DIR/DEAD-DROP.vdi" \
    --format VDI --variant Standard

echo "[7/7] Creating VirtualBox VM and exporting OVA..."
VBoxManage createvm --name "$VM_NAME" --ostype Debian_64 \
    --register --basefolder "$BUILD_DIR/virtualbox"

VBoxManage modifyvm "$VM_NAME" \
    --memory 4096 --cpus 2 \
    --ioapic on --boot1 disk --boot2 none --boot3 none --boot4 none \
    --nic1 nat \
    --natpf1 "dead-drop-http,tcp,127.0.0.1,8080,,80" \
    --natpf1 "dead-drop-ssh,tcp,127.0.0.1,2222,,22"

VBoxManage storagectl "$VM_NAME" --name SATA --add sata --controller IntelAhci
VBoxManage storageattach "$VM_NAME" --storagectl SATA \
    --port 0 --device 0 --type hdd --medium "$DIST_DIR/DEAD-DROP.vdi"

VBoxManage export "$VM_NAME" \
    --output "$DIST_DIR/DEAD-DROP.ova" \
    --manifest

echo
echo "Build completed."
echo "Artifacts:"
ls -lh "$DIST_DIR/DEAD-DROP.img" "$DIST_DIR/DEAD-DROP.vdi" "$DIST_DIR/DEAD-DROP.ova"
echo
echo "Local VirtualBox VM: $VM_NAME"
echo "Start it with: VBoxManage startvm '$VM_NAME' --type headless"
echo "Web test:       http://127.0.0.1:8080"
echo "SSH test:       ssh -p 2222 d.miller@127.0.0.1"
echo "The VM uses NAT with host forwarding bound to localhost."
