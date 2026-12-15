#!/usr/bin/env bash
# v1.2 – gemeinsame Paketliste und Modulschnittstelle 1 für den Universalinstaller.
# v1.1 – lokales Komponentenpaket mit dem Audio-Helfer für den SSH-Abholer.
set -euo pipefail

if [[ $# != 2 || $1 != --output || $2 != /* ]]; then
  echo "Aufruf: bash scripts/pack.sh --output /absoluter/pfad/kienzlefon-app.tar.gz" >&2
  exit 2
fi
CDPATH= cd -P -- "$(dirname -- "$0")/.."
exec python3 -IB - "$2" <<'PY'
import os
import runpy
import sys
import tarfile
import tempfile
from pathlib import Path

component = "kienzlefon-app"
root = Path.cwd()
output = Path(sys.argv[1])
check = root / "scripts/app_modul.py"
if check.resolve() != check or not check.is_file():
    sys.exit("Paketdatei fehlt: scripts/app_modul.py")
module = runpy.run_path(str(check))
try:
    module["inspect_package"](root, syntax=False)
except module["Problem"] as error:
    sys.exit(str(error))
files = (root / "scripts/app-dateien.txt").read_text(encoding="utf-8").splitlines()

for name in files:
    path = root / name
    if path.resolve() != path or not path.is_file() or not path.stat().st_size:
        sys.exit(f"Paketdatei fehlt, ist leer oder ein Symlink: {name}")
    if output.resolve() == path:
        sys.exit(f"Ausgabe würde eine Paketdatei überschreiben: {name}")

# Only publish a complete archive. No macOS resource forks or checkout owners.
with tempfile.TemporaryDirectory(dir=output.parent, prefix=".kienzlefon-app-") as temp:
    staged = Path(temp) / "archive.tar.gz"
    with tarfile.open(staged, "w:gz", format=tarfile.USTAR_FORMAT, dereference=True) as archive:
        top = tarfile.TarInfo(component)
        top.type = tarfile.DIRTYPE
        top.mode = 0o755
        archive.addfile(top)
        for name in files:
            item = archive.gettarinfo(name, arcname=f"{component}/{name}")
            item.uid = item.gid = 0
            item.uname = item.gname = "root"
            item.mode = 0o755 if name.endswith(".sh") else 0o644
            with open(name, "rb") as stream:
                archive.addfile(item, stream)
    os.replace(staged, output)
print(f"Paket erstellt: {output}")
PY
