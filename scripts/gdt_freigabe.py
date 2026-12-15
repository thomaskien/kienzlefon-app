"""GDT-Prüfung 1.0 für die lokale Praxis-App. T2med liefert Pfade und Freigabeplan."""
from __future__ import annotations

import contextlib
import fcntl
import json
import os
from pathlib import Path
import pwd
import re
import shutil
import stat
import subprocess
import tempfile

SERVICE = "kienzlefon-t2med"
SHARE = "kienzlefon-GDT"
INCLUDE = "/etc/samba/kienzlefon-t2med.conf"
PHP = "/usr/bin/php"


class GdtError(Exception):
    pass


def require(condition, message):
    if not condition:
        raise GdtError(message)


def trusted(path, directory=False):
    st = path.lstat()
    require((stat.S_ISDIR if directory else stat.S_ISREG)(st.st_mode)
            and st.st_uid == os.geteuid() and not st.st_mode & 0o022 and path.resolve() == path,
            f"Ungeschützter oder verlinkter Pfad {path.name}.")


def run(*args, data=None, reason, timeout=30):
    try:
        result = subprocess.run(args, input=data, capture_output=True, timeout=timeout,
                                env=dict(os.environ, LC_ALL="C", DEBIAN_FRONTEND="noninteractive"))
    except (OSError, subprocess.TimeoutExpired):
        raise GdtError(reason) from None
    require(result.returncode == 0, reason)
    return result.stdout.decode(), result.stderr.decode(errors="replace")


@contextlib.contextmanager
def locks(root, repair):
    with contextlib.ExitStack() as stack:
        if repair:
            trusted(root / "run", True)
            for name in ("kienzlefon-app-telephony.lock", "kienzle-samba.lock"):
                path = root / "run" / name
                fd = os.open(path, os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600)
                stack.callback(os.close, fd)
                trusted(path)
                try:
                    fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
                except BlockingIOError:
                    raise GdtError("Eine andere Telefonie- oder Samba-Einrichtung läuft.") from None
        yield


def paths(root, installer):
    config = root / "etc/kienzlefon-t2med/config.toml"
    if not os.path.lexists(config):
        config = config.with_suffix(".json")
    trusted(config.parent, True)
    trusted(config)
    trusted(installer / "configure.php")
    text, _ = run("runuser", "-u", SERVICE, "--", PHP, installer / "configure.php", "paths", config,
                  reason="T2med konnte die konfigurierten GDT-Ziele nicht lesen.")
    lines = text.splitlines()
    require(lines and re.fullmatch(r"/[A-Za-z0-9._/-]+", lines[0]) and ".." not in lines[0]
            and len(Path(lines[0]).parts) >= 3 and not lines[0].startswith("//")
            and all(re.fullmatch(r"[a-z0-9][a-z0-9_-]{0,63}", name) for name in lines[1:]),
            "Ungültige GDT-Pfade in T2med.")
    return lines[0], lines[1:]


def folders(base, targets, repair):
    missing = 0
    for path in [base, *(base / name for name in targets)]:
        require(not path.is_symlink() and path.resolve() == path, "Verlinktes GDT-Verzeichnis.")
        if not path.exists():
            missing += 1
            if not repair:
                continue
            if path == base:
                trusted(base.parent, True)
                user = pwd.getpwnam(SERVICE)
                require(user.pw_uid != 0, "Ungültiges T2med-Dienstkonto.")
                base.mkdir(mode=0o700)
                fd = os.open(base, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
                try:
                    os.fchown(fd, user.pw_uid, user.pw_gid)
                    os.fchmod(fd, 0o770)
                finally:
                    os.close(fd)
            else:
                # The guest-writable share must never be traversed as root for creation.
                run("runuser", "-u", SERVICE, "--", "mkdir", "-m", "0770", "--", path,
                    reason="T2med kann ein fehlendes GDT-Ziel nicht anlegen.")
        require(path.is_dir() and not path.is_symlink(), "Ein GDT-Ziel ist kein echtes Verzeichnis.")
        run("runuser", "-u", SERVICE, "--", "test", "-r", path, "-a", "-w", path, "-a", "-x", path,
            reason=f"Dem T2med-Dienst fehlen Lese-, Schreib- oder Zugriffsrechte auf {path.name}.")
    return missing


def effective(path):
    output, diagnostic = run("testparm", "-s", path, reason="Samba-Konfiguration ist ungültig oder testparm fehlt.")
    roles = set(re.findall(r"^\s*Server role:\s*(\S+)", diagnostic, re.M))
    return output, next(iter(roles)) if len(roles) == 1 else ""


def parameter(path, key, share=False):
    section = ["--section-name=" + SHARE] if share else []
    result, _ = run("testparm", "-s", *section, "--parameter-name=" + key, path,
                    reason=f"Samba-Einstellung für {key} nicht lesbar.")
    return result.strip()


def other_sections(text):
    # Compare canonical Samba output, ignoring only the managed share and include references.
    sections = {}
    current = ""
    for line in text.splitlines():
        line = line.strip()
        if line.startswith("[") and line.endswith("]"):
            current = line[1:-1].lower()
        if current == SHARE.lower() or not line or line.partition("=")[0].strip().lower() == "include":
            continue
        sections.setdefault(current, []).append(line)
    return sections


def verify(path, expected_root, previous):
    now, _ = effective(path)
    require(other_sections(previous) == other_sections(now),
            "Globale Samba-Einstellungen oder andere Freigaben würden sich ändern.")
    require(parameter(path, "path", True) == expected_root
            and parameter(path, "force user", True) == SERVICE
            and parameter(path, "read only", True).lower() == "no"
            and parameter(path, "guest ok", True).lower() == "yes"
            and parameter(path, "guest only", True).lower() == "yes",
            "Die wirksame GDT-Freigabe entspricht nicht den T2med-Vorgaben.")


# Reuse T2med's own collision, guest and standalone checks. If only the managed
# file is lost, test the exact content the existing include would receive.
PLANNER = r"""
use Kienzlefon\Installer\Samba as S;
require $argv[1];
[$main,$managed,$effective,$root,$include,$map,$role,$reported] = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
$existing = $managed ?? (S\hasInclude($main, $include) ? S\managedShare($root) : null);
$plan = S\plan($main,$existing,$effective,$root,$include,$map,$role,false,$reported);
echo json_encode([$plan['main'],$plan['managed']], JSON_THROW_ON_ERROR);
"""


def plan(installer, main, before, gdt, current, role):
    helper = installer / "samba.php"
    trusted(helper)
    header = r"^\s*\[\s*kienzlefon-GDT\s*\]"
    require(not re.search(header, before[0], re.I | re.M)
            and (before[1] is not None or not re.search(header, current, re.I | re.M)),
            "Eine andere Freigabe [kienzlefon-GDT] ist bereits eingerichtet.")
    guest = parameter(main, "map to guest")
    configured_role = parameter(main, "server role")
    require(guest.lower() == "bad user", "Samba benötigt für T2med „map to guest = Bad User“. Globale Einstellungen bleiben erhalten.")
    require(configured_role.lower() == "standalone server" or
            (configured_role.lower() == "auto" and role == "ROLE_STANDALONE"),
            "Samba ist kein bestätigter Standalone-Server. Serverrolle prüfen.")
    values = [*before, current, gdt, INCLUDE, guest, configured_role, role]
    result, _ = run(PHP, "-r", PLANNER, helper, data=json.dumps(values).encode(),
                    reason="T2med kann [kienzlefon-GDT] oder kienzlefon-t2med.conf nicht eindeutig übernehmen. Bestand prüfen.")
    return json.loads(result)


def snapshot(main, include):
    trusted(main.parent, True)
    trusted(main)
    if os.path.lexists(include):
        trusted(include)
        managed = include.read_bytes().decode()
    else:
        managed = None
    return main.read_bytes().decode(), managed


def active():
    run("systemctl", "is-active", "--quiet", "smbd.service",
        reason="Samba ist nicht aktiv. Dienststatus auf dem Middleware-Server prüfen.")


def ensure_active(repair):
    try:
        active()
    except GdtError:
        run("systemctl", "is-enabled", "--quiet", "smbd.service",
            reason="Samba ist deaktiviert oder maskiert. Dienststatus auf dem Middleware-Server prüfen.")
        if not repair:
            return False
        run("systemctl", "start", "smbd.service", reason="Samba konnte nicht gestartet werden.")
        active()
    return True


def reload_samba():
    run("systemctl", "reload", "smbd.service", reason="Samba konnte die GDT-Freigabe nicht neu laden.")
    active()


def connect():
    if not shutil.which("smbclient"):
        return "Konfiguration und Dienst geprüft. SMB-Verbindung ohne smbclient nicht getestet."
    run("smbclient", "//127.0.0.1/" + SHARE, "-N", "-U", "%", "-c", "quit",
        reason="Die GDT-Freigabe ist über lokales SMB nicht erreichbar.")
    return "Lokale SMB-Verbindung geprüft."


def staged(path, text, original=None):
    with path.open("xb") as f:
        f.write(text.encode())
        f.flush()
        if original:
            st = original.stat()
            os.fchown(f.fileno(), st.st_uid, st.st_gid)
            shutil.copystat(original, path)
        else:
            os.fchmod(f.fileno(), 0o644)
        os.fsync(f.fileno())


def restore_share(main, include, before, proposed, previous, gdt):
    adding_file = before[1] is None
    changing_main = before[0] != proposed[0]
    with tempfile.TemporaryDirectory(prefix=".gdt-", dir=main.parent) as temp:
        stage = Path(temp)
        candidate = stage / main.name
        if adding_file:
            staged(stage / include.name, proposed[1])
            staged(candidate, proposed[0].replace(INCLUDE, str(stage / include.name)))
        else:
            staged(candidate, proposed[0])
        if changing_main:
            staged(stage / "new", proposed[0], main)
            os.utime(stage / "new")
            staged(stage / "original", before[0], main)
        verify(candidate, gdt, previous)
        require(snapshot(main, include) == before, "Samba-Konfiguration wurde zwischenzeitlich geändert.")
        installed_main = installed_include = False
        try:
            if adding_file:
                os.link(stage / include.name, include)
                installed_include = True
            if changing_main:
                require(snapshot(main, include) == (before[0], proposed[1] if adding_file else before[1]),
                        "Samba-Konfiguration wurde zwischenzeitlich geändert.")
                os.replace(stage / "new", main)
                installed_main = True
            verify(main, gdt, previous)
            reload_samba()
            return connect()
        except BaseException:
            require(snapshot(main, include) == (proposed[0] if installed_main else before[0],
                                                proposed[1] if installed_include else before[1]),
                    "Samba wurde parallel geändert. Keine fremden Änderungen zurückgesetzt.")
            if installed_main:
                os.replace(stage / "original", main)
            if installed_include:
                include.unlink()
            reload_samba()
            raise


def check_local(root, app, repair):
    trusted(app, True)
    trusted(app / ".kienzlefon-installed")
    installer = app / "installer"
    trusted(installer, True)
    gdt, targets = paths(root, installer)
    base = root / gdt.lstrip("/")
    main, include = root / "etc/samba/smb.conf", root / INCLUDE.lstrip("/")
    fresh = not (root / "usr/sbin/smbd").is_file() and not shutil.which("smbd")
    if fresh:
        prior = None
        if os.path.lexists(main):
            prior = snapshot(main, include)
            plan(installer, main, prior, gdt, *effective(main))
        if not repair:
            return "GDT · Samba fehlt und wird bei der Einrichtung benötigt."
        run("apt-get", "install", "-y", "--no-upgrade", "samba", "smbclient", timeout=600,
            reason="Samba und smbclient konnten nicht installiert werden.")
        require(prior is None or snapshot(main, include) == prior,
                "Samba-Konfiguration wurde bei der Paketinstallation geändert. Bestand prüfen.")
    require(os.path.lexists(main), "Die Samba-Hauptkonfiguration fehlt. Bestehende Samba-Installation prüfen.")
    before = snapshot(main, include)
    current, role = effective(main)
    proposed = plan(installer, main, before, gdt, current, role)
    change = before[0] != proposed[0] or before[1] is None
    if not change:
        verify(main, gdt, current)
    missing = folders(base, targets, repair)
    if fresh:
        run("systemctl", "enable", "--now", "smbd.service", reason="Samba konnte nicht aktiviert werden.")
    running = ensure_active(repair)
    if not repair and (missing or change or not running):
        return (f"GDT · Reparatur erforderlich. Fehlende Verzeichnisse {missing}, "
                f"Freigabe {'unvollständig' if change else 'vorhanden'}, Samba {'aktiv' if running else 'gestoppt'}.")
    if change:
        result = restore_share(main, include, before, proposed, current, gdt)
    else:
        try:
            result = connect()
        except GdtError:
            if not repair:
                return "GDT · SMB-Verbindung fehlgeschlagen. Samba muss neu geladen und erneut geprüft werden."
            reload_samba()
            result = connect()
    return f"GDT · {len(targets)} Ziele geprüft, {missing} Verzeichnisse ergänzt. Freigabe {'wiederhergestellt' if change else 'geprüft'}. {result}"


def ensure(root, repair):
    app = root / "opt/kienzlefon-t2med"
    if not os.path.lexists(app / ".kienzlefon-installed"):
        require(not os.path.lexists(app), "Lokale Middleware ohne Installationskennung. T2med-Installation prüfen.")
        return "GDT · Keine lokale T2med-Middleware. Freigabe auf dem Middleware-Server prüfen."
    try:
        with locks(root, repair):
            return check_local(root, app, repair)
    except (OSError, ValueError, KeyError) as exc:
        raise GdtError("Lokale T2med- und Samba-Dateien oder Dienstkonto prüfen.") from exc
