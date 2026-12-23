"""Kienzlefon-App 4.1.1 – gemeinsame Modulschnittstelle 1.

Der Bash-Einstieg übergibt den bereits geladenen Einzel-Updater als Bibliothek.
Lesende Befehle legen weder ein Register noch eine Sperr- oder Statusdatei an.
4.1.1 · Offene Anrufe nach Rückrufnummer gruppieren und Nebenstellenliste fixieren.
4.0.1 · SMS-Dienst für die Praxis-App einrichten und prüfen.
4.0.0 · Gemeinsame SMS-Vorlagen und SMS-API im Webroot.
3.9.10 · Aktenaufruf über die gewählte Nebenstelle.
3.9.9 · Lokale GDT-Freigabe der T2med-Middleware bei App-Aktionen prüfen.
"""
from __future__ import annotations

import argparse
import contextlib
import json
import os
import pwd
import re
import runpy
import shutil
import signal
import stat
import subprocess
import sys
import tempfile
from pathlib import Path

PACKAGE = Path(__file__).resolve().parents[1]
MODULE = "kienzlefon-app"
VERSION = "4.1.1"
ENTRY = "kienzlefon-app-installieren.sh"
TARGET = "zielserver-vorbereiten-v1.8.sh"
CHANNEL = "quellserver-benutzer-erzeugen-v1.8.sh"
NGINX = "quellserver-vorbereiten-nginx-v1.2.sh"
FEATURES = ("app", "abholer", "abrufkanal", "formularempfang")
ROLES = {"app": {"app"}, "app-abholer": {"app", "abholer"},
         "kanal": {"abrufkanal"}, "formular": {"abrufkanal", "formularempfang"}}
ACTIONS = ("installieren", "konfigurieren", "update")
EMPTY = {"modul": MODULE, "version": None, "funktionen": {}}
NUMBER = r"[0-9]+(?:\.[0-9]+){0,3}(?:-[a-zA-Z0-9][a-zA-Z0-9.-]*)?(?:\+[a-zA-Z0-9.-]+)?"
PRACTICE = re.compile("[a-z][a-z0-9-]{0,28}")
FETCH = "telepraxis_fetch_and_decrypt_"
HELP = """Kienzlefon-App 4.1.1 · Modulschnittstelle 1
Ohne Argumente öffnet sich die interaktive Einrichtung.
--status | --pruefen | --update | --konfigurieren
--installieren oder --konfigurieren mit --rollenplan app|app-abholer|kanal|formular --praxis NAME"""


class Problem(Exception):
    def __init__(self, message, code=3):
        super().__init__(message)
        self.code = code


def require(condition, message, code=3):
    if not condition:
        raise Problem(message, code)


def practice(name):
    require(isinstance(name, str) and PRACTICE.fullmatch(name)
            and name not in ("root", "www-data", "state"), "Praxiskennung fehlt oder ist ungültig.")
    return name


def file_ok(path):
    require(not path.is_symlink() and (not path.exists() or path.is_file()),
            f"Keine reguläre Datei: {path.name}")
    return path.is_file() and path.stat().st_size > 0


def read_json(path, limit=65536):
    require(file_ok(path) and path.stat().st_size <= limit, f"Ungültige Datei: {path.name}")
    try:
        value = json.loads(path.read_bytes())
    except (ValueError, RecursionError):
        raise Problem(f"Ungültiges JSON in {path.name}.") from None
    require(isinstance(value, dict), f"JSON-Objekt erwartet: {path.name}")
    return value


def protected(path, directory=False):
    st = path.lstat()
    require((stat.S_ISDIR if directory else stat.S_ISREG)(st.st_mode)
            and st.st_uid == os.geteuid() and not st.st_mode & 0o022,
            f"Nicht administrativ geschützter Pfad: {path.name}")


def directory(path, mode=0o755):
    if not path.exists():
        path.mkdir(mode=mode, parents=True, exist_ok=True)
        path.chmod(mode)
    protected(path, True)


def sync(path):
    fd = os.open(path, os.O_RDONLY | os.O_NOFOLLOW)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


def atomic_json(path, data):
    protected(path.parent, True)
    if path.exists() or path.is_symlink():
        protected(path)
    with tempfile.NamedTemporaryFile(dir=path.parent, delete=False) as handle:
        temp = Path(handle.name)
        try:
            handle.write((json.dumps(data, sort_keys=True, ensure_ascii=False) + "\n").encode())
            handle.flush()
            os.fchmod(handle.fileno(), 0o600)
            os.fsync(handle.fileno())
            os.replace(temp, path)
            sync(path.parent)
        finally:
            temp.unlink(missing_ok=True)


def answer(prompt):
    try:
        return input(prompt).strip()
    except EOFError:
        raise Problem("Eingabe abgebrochen.", 2) from None


def confirm(message):
    require(answer(message + " [j/N] ").lower() in ("ja", "j"), "Umstellung abgebrochen.", 2)


def admin():
    require(os.geteuid() == 0, "Bitte als root starten.")


def one(pattern, text, label):
    values = re.findall(pattern, text, re.M)
    require(len(values) == 1, f"{label} ist nicht eindeutig feststellbar.")
    return values[0]


def app_version(path):
    return one(r"""^\s*const\s+TELEPRAXIS_APP_VERSION\s*=\s*['"](""" + NUMBER +
               r""")['"]\s*;""", path.read_text(), "App-Version")


def inspect_package(root, syntax=True):
    meta = read_json(root / "modul.json")
    require(meta == {"modul": MODULE, "version": VERSION, "schnittstelle": 1, "installer": ENTRY,
                     "funktionen": list(FEATURES), "abhaengigkeiten": {}, "kompatibilitaet": {}}
            and type(meta["schnittstelle"]) is int, "Manifest und Installer passen nicht zusammen.")
    listing = root / "scripts/app-dateien.txt"
    require(listing.resolve() == listing and file_ok(listing), "Die Paketliste fehlt.")
    files = listing.read_text().splitlines()
    required = {ENTRY, TARGET, CHANNEL, NGINX, "modul.json", "scripts/app_modul.py", "scripts/app-dateien.txt",
                "scripts/telefonie-einrichten.py", "scripts/asterisk-nebenstellen.py", "scripts/gdt_freigabe.py", "scripts/pack.sh",
                "scripts/sms_dienst.py",
                "config/kienzlefon-app-asterisk.service", "kienzlefon-app-update-v1.0.sh",
                "telepraxis-app.php", "telepraxis-telephony.php", "telepraxis-telephony-schema.json",
                "telepraxis-telephony.js", "telepraxis-receive.php", "kontakt.php", "telepraxis_fetch_and_decrypt.sh",
                "telepraxis-audio-delivery.py", "sms-config.php", "telepraxis-rufnummern.service",
                "telepraxis-rufnummern.timer", "config/telephony-config.example.php", "docs/INSTALLER.md",
                "docs/APP-UPDATE.md", "docs/SMS-API-1.md", "config/telepraxis-sms-worker.service", "config/sms-queue-web.example.json",
                "config/sms-queue-worker.example.json",
                *("telepraxis-sms" + suffix + ".php" for suffix in
                  ("", "-queue", "-api", "-worker", "-journal", "-receive-store", "-receive", "-inspect"))}
    require(len(files) == len(required) and set(files) == required, "Paketliste unvollständig oder verändert.")
    for name in files:
        path = root / name
        require(path.resolve() == path and file_ok(path), f"Paketdatei fehlt oder ist verlinkt: {name}")
        if not syntax:
            continue
        if name.endswith(".json"):
            read_json(path, 2097152)
        elif name.endswith(".py"):
            try:
                compile(path.read_bytes(), name, "exec")
            except SyntaxError:
                raise Problem(f"Python-Syntaxfehler in {name}.") from None
        else:
            tool = {".sh": ["bash", "-n"], ".php": ["php", "-l"], ".js": ["node", "--check"]}.get(path.suffix)
            if tool and shutil.which(tool[0]):
                require(subprocess.run([*tool, path], capture_output=True).returncode == 0,
                        f"Syntaxprüfung fehlgeschlagen: {name}")
    require(app_version(root / "telepraxis-app.php") == VERSION, "Paket und App-Version widersprechen sich.")
    return meta


def version_key(version):
    require(isinstance(version, str) and len(version) <= 96 and re.fullmatch(NUMBER, version), "Versionsnummer unklar.")
    parts, sep, suffix = version.split("+")[0].partition("-")
    nums = [int(x) for x in parts.split(".")]
    parts = tuple((1, int(s)) if s.isdigit() else (0, s.lower()) for s in re.findall(r"\d+|\D+", suffix))
    return (*nums, *([0] * (4-len(nums))), not sep, parts)


def features(status):
    return {key for key, enabled in status["funktionen"].items() if enabled}


def status(version, name, active):
    return {"modul": MODULE, "version": version, "praxis": practice(name),
            "funktionen": {key: key in active for key in FEATURES},
            "abhaengigkeiten": {}, "kompatibilitaet": {}}


def check_calls(root=Path("/")):
    # No PBX changes. Do not interrupt the local web/phone controls during calls or faxes.
    if not (root / "run/asterisk/asterisk.ctl").exists():
        if not shutil.which("asterisk") or not shutil.which("systemctl"):
            return
        state = subprocess.run(["systemctl", "is-active", "asterisk.service"], capture_output=True, text=True)
        if state.stdout.strip() in ("inactive", "failed", "unknown"):
            return
    try:
        result = subprocess.run(["asterisk", "-rx", "core show channels count"],
                                capture_output=True, text=True, timeout=6)
    except (OSError, subprocess.SubprocessError):
        raise Problem("Asterisk-Kanalstatus nicht verfügbar.", 4) from None
    require(result.returncode == 0 and re.search(r"(?m)^\s*0 active channels?\s*$", result.stdout),
            "Asterisk-Kanäle sind belegt oder unklar. Nach Gespräch oder Fax erneut versuchen.", 4)


class Module:
    def __init__(self, updater, root=Path("/"), package=PACKAGE):
        self.up = updater
        self.root = root
        self.package = package
        self.web = root / "var/www/html"
        self.srv = root / "srv/telepraxis"
        self.bin = root / "usr/local/bin"
        self.units = root / "etc/systemd/system"
        self.registry = root / "var/lib/kienzle"
        self.record = self.registry / (MODULE + ".json")
        self.installed = root / "usr/local/lib/kienzlefon-app/modul.json"
        self.pending = self.registry / ".kienzlefon-app.update"
        self.backups = root / "var/backups/kienzlefon-app"
        self.telephony = root / "etc/kienzlefon-app/telephony-config.php"
        self.in_transaction = False

    def form_files(self, name):
        return [self.web / f"{stem}-{name}.php" for stem in ("telepraxis-receive", "kontakt")]

    def fetch_files(self, name):
        return (self.bin / f"{FETCH}{name}.sh", self.units / f"telepraxis-fetch-and-decrypt-{name}.service")

    def inventory(self, *, candidate=None):
        """Read installed program files, never run installed PHP or source a channel script."""
        app = self.web / "telepraxis-app.php"
        names = set()
        for pattern, prefix in [("telepraxis-receive-*.php", "telepraxis-receive-"), ("kontakt-*.php", "kontakt-")]:
            for path in self.web.glob(pattern):
                name = path.stem[len(prefix):]
                if prefix.startswith("telepraxis") or (self.srv / name / ".ssh/authorized_keys").exists():
                    names.add(practice(name))
        if self.srv.is_dir():
            for home in self.srv.iterdir():
                if home.name == "state" or not home.is_dir():
                    continue
                if ((home / ".ssh/authorized_keys").exists() and (home / "inbox").is_dir()
                        and (not app.exists() or (home / "inbox/.kienzlefon-ack").is_dir())):
                    require(not home.is_symlink(), "Verlinktes Abrufverzeichnis.")
                    names.add(practice(home.name))
        installed = None
        if candidate is None and (self.installed.exists() or self.installed.is_symlink()):
            protected(self.installed)
            installed = read_json(self.installed)
            require(installed.get("modul") == MODULE, "Installierte Modulkennung ist unklar.")
        if app.exists() or app.is_symlink():
            require(not names and file_ok(app), "App und Abrufkanal sind nicht eindeutig getrennt.")
            version = app_version(app)
            inbox = one(r"""^\s*const\s+TELEPRAXIS_INBOX_DIR\s*=\s*['"]([^'"]+)['"]\s*;""",
                        app.read_text(), "Installierter Posteingang")
            name = practice(Path(inbox).parent.name)
            require(inbox == str(self.srv / name / "inbox") and (self.srv / name / "inbox").is_dir(),
                    "Lokaler Posteingang oder Praxiskennung ist unklar.")
            active = {"app"}
            scripts = {p.stem[len(FETCH):] for p in self.bin.glob(FETCH + "*.sh")}
            services = {p.stem[len("telepraxis-fetch-and-decrypt-"):]
                        for p in self.units.glob("telepraxis-fetch-and-decrypt-*.service")}
            require(scripts == services and all(re.fullmatch(r"[a-z_][a-z0-9_-]*", s) for s in scripts),
                    "Abholer und seine Dienstdateien sind unvollständig oder ungültig.")
            for channel in scripts:
                require(all(file_ok(p) for p in self.fetch_files(channel)), "Unvollständiger Abholer.")
                active.add("abholer")
        elif names:
            require(len(names) == 1, "Mehrere Abrufkanäle lassen sich keiner einzelnen Praxis zuordnen.")
            name = names.pop()
            home = self.srv / name
            keys = home / ".ssh/authorized_keys"
            require(file_ok(keys) and (home / "inbox").is_dir(), "Unvollständiger SSH-Abrufkanal.")
            active = {"abrufkanal"}
            pages = self.form_files(name)
            if any(p.exists() or p.is_symlink() for p in pages):
                require(all(file_ok(p) for p in pages), "Unvollständiger Formularempfang.")
                active.add("formularempfang")
            # An SSH account alone cannot prove which installer created it.
            version = candidate or (installed or {}).get("version")
            if not version and self.record.exists():
                protected(self.record)
                saved = read_json(self.record)
                if saved.get("modul") == MODULE and saved.get("praxis") == name:
                    version = saved.get("version")
            require(version, "Abrufkanal erkannt, die installierte Version ist nicht belegt.")
        else:
            leftovers = (self.web / "telepraxis-sms.php", self.record, self.installed)
            require(not any(p.exists() or p.is_symlink() for p in leftovers)
                    and not any(self.bin.glob(FETCH + "*.sh"))
                    and not any(self.units.glob("telepraxis-fetch-and-decrypt-*.service")),
                    "Installationsreste ohne vollständiges Modul gefunden.")
            return dict(EMPTY)
        version_key(version)
        result = status(version, name, active)
        if installed:
            require(installed.get("version") == version, "Installierte Version und Moduldatei weichen ab.")
            for field in ("abhaengigkeiten", "kompatibilitaet"):
                rules = installed.get(field, {})
                require(isinstance(rules, dict) and not rules, "Unbekannte installierte Modulregeln.")
                result[field] = rules
        return result

    def plan(self, before):
        location = os.environ.get("KIENZLE_PLAN")
        if location is None:
            return None
        path = Path(location)
        require(path.is_absolute(), "KIENZLE_PLAN muss ein absoluter Pfad sein.")
        plan = read_json(path, 1024**2)
        require({"installer","standort","registriert","bestand","schritte"} <= set(plan)
                and version_key(plan.get("installer")) >= version_key("1.13")
                and plan.get("standort") in (None, "praxis", "internet")
                and isinstance(plan.get("bestand"), dict) and isinstance(plan.get("registriert"), list)
                and isinstance(plan.get("schritte"), list) and all(isinstance(s, dict) for s in plan["schritte"]),
                "Ungültiger Installationsplan.")
        steps = [s for s in plan["schritte"] if s.get("modul") == MODULE]
        require(len(steps) == 1, "Der Plan muss genau einen App-Schritt enthalten.")
        step = steps[0]
        action = step.get("aktion")
        required = {"modul", "aktion", "version", "archiv", "sha256", "quelle"}
        if action == "installieren" or "rollenplan" in step:
            required.update(("rollenplan", "praxis"))
        require(set(step) == required and action in ACTIONS and step["version"] == VERSION
                and isinstance(step["archiv"], str) and step["archiv"].endswith(".tar.gz")
                and isinstance(step["sha256"], str) and re.fullmatch("[a-f0-9]{64}", step["sha256"])
                and isinstance(step["quelle"], str), "App-Schritt oder Paketversion ungültig.")
        require(plan["bestand"].get(MODULE, EMPTY) == before,
                "Der aktuelle App-Bestand weicht vom bestätigten Plan ab.")
        if MODULE in plan["registriert"]:
            require(read_json(self.record) == before, "Die registrierte App hat sich geändert.")
        role = step.get("rollenplan")
        name = step.get("praxis")
        if "rollenplan" in step:
            require(action != "update" and isinstance(role, str) and role in ROLES, "Unzulässiger Rollenplan.")
            practice(name)
            require(plan["standort"] != "internet" or role in ("kanal", "formular"),
                    "Die Praxis-App gehört nicht auf den Internetserver.")
            require(features(before) <= ROLES[role], "Ein Ergänzungsplan darf keine Rolle abschalten.")
        for item in [plan["bestand"].get("kienzlefon", {}), *plan["schritte"]]:
            require(isinstance(item, dict), "Ungültiger Bestand im Plan.")
            if item.get("modul") == "kienzlefon" and item.get("praxis"):
                require(item["praxis"] == (name or before.get("praxis")), "Abweichende Praxiskennung in Fon.")
        # No local Fon, Fax or Middleware is mandatory for any App role. They may follow us.
        return action, role, name

    def prerequisites(self, role, *, fresh=False):
        commands = {"bash", "python3", "systemctl", "runuser", "id"}
        if fresh:
            commands.update(("useradd", "usermod", "groupadd", "install"))
        if role in ("app", "app-abholer"):
            commands.update(("php", "openssl"))
            if not (fresh and shutil.which("apt-get")):
                self.up.check_runtime()
        if role == "app-abholer":
            commands.add("flock")
            if not shutil.which("apt-get") or not fresh:
                commands.update(("ssh-keygen", "ssh", "scp", "jq"))
                require(subprocess.run([sys.executable, "-IB", self.package / self.up.FETCH_HELPER, "--help"],
                                       capture_output=True).returncode == 0,
                        "Der Abholer benötigt python3-cryptography.")
        if role in ("kanal", "formular"):
            commands.update(("sshd", "sha256sum", "ssh-keygen"))
        if role == "formular":
            commands.add("openssl")
            if not fresh or not shutil.which("apt-get"):
                commands.add("php")
        missing = sorted(tool for tool in commands if shutil.which(tool) is None)
        require(not missing, "Voraussetzungen fehlen: " + ", ".join(missing))
        require((self.root / "run/systemd/system").is_dir(), "Laufendes systemd erforderlich.")
        if role in ("kanal", "formular"):
            require(any(subprocess.run(["systemctl", "is-active", "--quiet", item],
                                       capture_output=True).returncode == 0
                        for item in ("ssh.service", "sshd.service", "ssh.socket")), "OpenSSH ist nicht aktiv.")
        if role and (role.startswith("app") or (role == "formular" and not fresh)):
            self.up.detect_web_service(None)
        if role:
            try:
                entry = pwd.getpwnam(self.name)
            except KeyError:
                require(fresh, "Der vorhandene Kanalbenutzer fehlt.")
            else:
                require(entry.pw_uid != 0 and entry.pw_dir == str(self.srv / self.name),
                        "Der Benutzer ist bereits mit einem anderen Home belegt.")
            for path in (self.srv, self.srv / self.name, self.srv / self.name / "inbox",
                         self.srv / self.name / ".ssh", self.srv / self.name / "config",
                         self.srv / "state", self.srv / "state" / self.name):
                require(not path.is_symlink(), "Verlinktes Daten- oder SSH-Verzeichnis.")

    def verify(self, actual, *, upgrading=False):
        name = actual["praxis"]
        active = features(actual)
        home = self.srv / name
        inbox = home / "inbox"
        require(not home.is_symlink() and not inbox.is_symlink() and inbox.is_dir()
                and not home.stat().st_mode & 0o022, "Unsicheres Home oder fehlende Inbox.")
        def access(user, flag, path):
            require(subprocess.run(["runuser", "-u", user, "--", "test", flag, path],
                                   capture_output=True).returncode == 0, "Zugriffsprüfung fehlgeschlagen: " + path.name)
        access(name, "-w", inbox)
        if "app" in active:
            for filename in self.up.WEB_FILES:
                path = self.web / filename
                # The updater supplies these files for installations predating telephony and the queue.
                if upgrading and filename not in self.up.WEB_FILES[:3] and not path.exists() and not path.is_symlink():
                    continue
                require(file_ok(path), "Webdatei fehlt: " + filename)
                access("www-data", "-r", path)
                if filename.endswith(".php"):
                    self.up.lint_php("php", path)
            access("www-data", "-w", inbox)
            if self.telephony.exists():
                self.up.lint_php("php", self.telephony)
                print("Telefonwahl und Gesprächssteuerung werden in der Websitzung geprüft. Rufgruppen nutzen das Dienstrecht der Installation.")
        if "abholer" in active:
            for script in self.bin.glob(FETCH + "*.sh"):
                require(subprocess.run(["bash", "-n", script], capture_output=True).returncode == 0,
                        "Abholer-Syntax unklar.")
                user = script.stem[len(FETCH):]
                unit = self.fetch_files(user)[1]
                self.up.require_loaded_service(unit.name)
                keys = []
                for setting in ("SSH_IDENTITY_FILE", "PRIVATE_KEY_FILE"):
                    raw = one(r"^" + setting + r"""=['"]([^'"]+)['"]\s*$""", script.read_text(), setting)
                    key = Path(raw)
                    if not key.is_absolute():
                        cwd = one(r"^WorkingDirectory=(/[^\n]+)$", unit.read_text(), "Arbeitsverzeichnis")
                        key = Path(cwd) / key
                    require(file_ok(key) and not key.stat().st_mode & 0o077, "Privater Abholerschlüssel fehlt oder ist ungeschützt.")
                    access(user, "-r", key)
                    keys.append(key)
                require(not keys[0].samefile(keys[1]), "SSH- und Inhaltsverschlüsselung erfordern getrennte Schlüssel.")
            helper = self.bin / self.up.FETCH_HELPER
            if not upgrading or helper.exists() or helper.is_symlink():
                require(file_ok(helper), "Audio-Helfer fehlt.")
        if "abrufkanal" in active:
            auth = home / ".ssh/authorized_keys"
            require(not auth.parent.is_symlink() and not auth.parent.stat().st_mode & 0o022
                    and not auth.stat().st_mode & 0o022 and (inbox / ".kienzlefon-ack").is_dir(),
                    "SSH-Rechte oder Quittungsverzeichnis ungültig.")
            require(subprocess.run(["runuser", "-u", name, "--", "ssh-keygen", "-lf", auth],
                                   capture_output=True).returncode == 0, "SSH-Schlüssel nicht lesbar.")
            access(name, "-w", inbox / ".kienzlefon-ack")
        if "formularempfang" in active:
            access("www-data", "-w", inbox)
            access("www-data", "-w", self.srv / "state" / name)
            for path in self.form_files(name):
                self.up.lint_php("php", path)
                access("www-data", "-r", path)
            require(subprocess.run(["php", "-r", 'exit(extension_loaded("pdo_sqlite") && '
                                    'function_exists("openssl_seal") ? 0 : 1);'], capture_output=True).returncode == 0,
                    "Formularempfang braucht PHP mit SQLite und OpenSSL.")

    def begin(self, targets, running=(), created=(), disabled=None, restarted=()):
        """A durable undo record precedes the first stop or replacement."""
        require(not self.pending.exists(), "Es liegt bereits eine offene Änderung vor.", 4)
        check_calls(self.root)
        directory(self.registry)
        metadata = [("meta/modul.json", self.installed), ("meta/status.json", self.record)]
        for _, path in [*targets, *metadata]:
            file_ok(path)
            require(path.parent.resolve() == path.parent, "Verlinktes Zielverzeichnis.")
        backup, manifest = self.up.create_backup(self.backups, [*targets, *metadata])
        for entry in manifest.values():
            if entry["existed"]:
                sync(backup / entry["backup"])
        sync(backup / "manifest.json")
        for folder in backup.iterdir():
            if folder.is_dir():
                sync(folder)
        sync(backup)
        sync(backup.parent)
        atomic_json(self.pending, {"backup": backup.name, "sha256": self.up.sha256(backup / "manifest.json"),
                                  "running": list(running), "restarted": list(restarted),
                                  "created": list(created), "disabled": disabled, "before": self.before})
        self.in_transaction = True
        print("Private Sicherung:", backup, flush=True)

    def gdt(self, checking):
        helper = runpy.run_path(str(self.package / "scripts/gdt_freigabe.py"))
        try:
            print(helper["ensure"](self.root, repair=not checking))
        except helper["GdtError"] as exc:
            raise Problem(f"GDT-Prüfung fehlgeschlagen. {exc}") from None

    def finish(self):
        actual = self.inventory(candidate=VERSION)
        require(actual == self.expected, "Installationsstand nach Änderung weicht vom Ziel ab.")
        self.verify(actual)
        journal = read_json(self.pending)
        disabled = journal.get("disabled")
        for service in [*self.new_services, *journal["running"], *journal["restarted"]]:
            if disabled and disabled[0] == service:
                continue
            require(self.up.is_service_active(service), "Ein erwarteter Dienst ist nicht aktiv: " + service)
        if "app" in features(actual):
            self.gdt(False)
        directory(self.installed.parent)
        atomic_json(self.installed, self.meta)
        require(self.inventory() == actual, "Modulprüfung nach Aktivierung fehlgeschlagen.")
        atomic_json(self.record, actual)
        require(read_json(self.record) == self.inventory(), "Status konnte nicht bestätigt werden.")
        self.pending.unlink()
        self.in_transaction = False
        sync(self.registry)

    def recover(self):
        try:
            protected(self.pending)
            journal = read_json(self.pending)
            name = journal["backup"]
            require(re.fullmatch(r"[0-9]{8}T[0-9]{6}Z-[a-zA-Z0-9_-]+", name), "Sicherungsname ungültig.")
            backup = self.backups / name
            for folder in (self.backups, backup):
                protected(folder, True)
                require(not folder.stat().st_mode & 0o077, "Ungeschützte Sicherung.")
            protected(backup / "manifest.json")
            require(self.up.sha256(backup / "manifest.json") == journal["sha256"], "Sicherungsmanifest verändert.")
            manifest = read_json(backup / "manifest.json", 1048576)["files"]
            require({"meta/status.json","meta/modul.json"} <= set(manifest), "Unvollständige Sicherung.")
            for key, entry in manifest.items():
                target = Path(entry["path"])
                require(target.is_relative_to(self.root) and target.resolve() == target,
                        "Ungültiger Wiederherstellungspfad.")
                if entry["existed"]:
                    original = backup / key
                    require(entry["backup"] == key and original.resolve().is_relative_to(backup)
                            and file_ok(original) and self.up.sha256(original) == entry["sha256"],
                            "Sicherung beschädigt.")
            for unit in journal["created"]:
                self.up.validate_service_name(unit, "Neue Unit")
                if (self.units / unit).exists():
                    self.up.command_systemctl(["disable", "--now", unit])
            for service in journal["running"]:
                self.up.stop_service(self.up.validate_service_name(service, "Dienst"))
            errors = self.up.restore_backup(backup, manifest)
            require(not errors, "Dateien konnten nicht wiederhergestellt werden.")
            for entry in manifest.values():
                path = Path(entry["path"])
                require((file_ok(path) and self.up.sha256(path) == entry["sha256"])
                        if entry["existed"] else not path.exists(), "Rückprüfung der Sicherung fehlgeschlagen.")
            if journal["created"] or journal.get("disabled"):
                self.up.command_systemctl(["daemon-reload"])
            if journal.get("disabled"):
                unit, enabled = journal["disabled"]
                if enabled in ("enabled", "enabled-runtime"):
                    self.up.command_systemctl(["enable", *(["--runtime"] if enabled == "enabled-runtime" else []), unit])
            for service in reversed(journal["running"]):
                self.up.start_service(service)
            for service in journal["restarted"]:
                # The setup scripts only try-restart running web services after group changes.
                self.up.validate_service_name(service, "Webdienst")
                if not self.up.is_service_active(service):
                    self.up.start_service(service)
            require(self.inventory() == journal["before"], "Vorheriger Stand nicht bestätigt.")
            self.pending.unlink()
            self.in_transaction = False
            sync(self.registry)
        except BaseException:
            raise Problem("Wiederherstellung fehlgeschlagen. Private Sicherung und Dienstzustände manuell prüfen.", 6) from None
        raise Problem("Vorheriger Programmstand und Dienstzustände wiederhergestellt. Bitte erneut starten.", 5)

    def web_update(self, checking):
        args = ["--source-dir", str(self.package), "--webroot", str(self.web),
                "--backup-dir", str(self.backups), "--check" if checking else "--yes"]
        if "abholer" in features(self.before):
            args.extend(["--fetch-dir", str(self.bin)])
        self.up.main(args, module=self)

    @contextlib.contextmanager
    def prepared_forms(self):
        # Keep the entire channel configuration, including RSA, PSK, OTP, rate and cipher settings.
        receiver, contact = self.form_files(self.name)
        template = (self.package / "telepraxis-receive.php").read_text()
        block = r"(?ms)^// ======= Konfiguration =======.*?^// ======= /Konfiguration ======="
        local = one(block, receiver.read_text(), "Empfängerkonfiguration")
        require(len(re.findall(block, template)) == 1, "Vorlage ohne eindeutigen Konfigurationsblock.")
        receive = re.sub(block, lambda _: local, template)
        form = (self.package / "kontakt.php").read_text()
        original = contact.read_text()
        for pattern in (r"^\$OTP_DB\s*=.*?;\s*$", r"^[ \t]*const\s+endpoint\s*=.*?;[ \t]*$"):
            value = one(pattern, original, "Formulareinstellung")
            form, count = re.subn(pattern, lambda _: value, form, flags=re.M)
            require(count == 1, "Formularvorlage ohne eindeutige Einstellung.")
        with tempfile.TemporaryDirectory(prefix="app-kanal-") as tmp:
            files = {}
            for path, data in ((receiver, receive), (contact, form)):
                candidate = Path(tmp) / path.name
                candidate.write_text(data)
                self.up.lint_php("php", candidate)
                files[path] = candidate
            yield files

    def channel_update(self, checking):
        forms = "formularempfang" in features(self.before)
        with self.prepared_forms() if forms else contextlib.nullcontext({}) as files:
            service, running = self.up.detect_web_service(None) if forms else (None, False)
            if checking:
                return
            self.begin([("web/" + p.name, p) for p in files], [service] if running else [])
            if running:
                self.up.stop_service(service)
            for path, candidate in files.items():
                self.up.atomic_copy(candidate, path, path.stat())
                require(self.up.sha256(path) == self.up.sha256(candidate), "Formularprüfung fehlgeschlagen.")
            if running:
                self.up.start_service(service)
            self.finish()

    def setup(self, role, extending):
        app = "app" in ROLES[role]
        script = TARGET if app else CHANNEL
        option = {"app": "--no-fetch", "app-abholer": "--with-fetch",
                  "kanal": "--ssh-only", "formular": "--with-forms"}[role]
        env = os.environ.copy()
        env.pop("KIENZLE_PLAN", None)
        env["KIENZLE_APP_TEILSCHRITT"] = ("abholer" if app else "formular") if extending else ""
        cmd = ["bash", "-c", 'source "$1"; shift; main "$@"', "app-setup",
               self.package / script, "--source-dir", self.package, "--user", self.name, option]
        code = subprocess.run(cmd, env=env).returncode
        require(not code, "Einrichtung nicht abgeschlossen.", code if code in (2, 3, 4) else 1)

    def install(self, role, extending, checking):
        paths = []
        if role == "formular":
            paths.extend(self.form_files(self.name))
        if "app" in ROLES[role] and not extending:
            paths.extend(self.web / name for name in self.up.WEB_FILES)
            paths.extend(self.units / name for name in self.up.LOOKUP_UNITS)
            self.new_services.append(self.up.LOOKUP_TIMER)
        if role == "app-abholer":
            script, service = self.fetch_files(self.name)
            paths.extend([script, service, self.bin / self.up.FETCH_HELPER])
            self.new_services.append(service.name)
        if not extending and role in ("kanal", "formular"):
            paths.append(self.srv / self.name / ".ssh/authorized_keys")
        require(not any(p.exists() or p.is_symlink() for p in paths),
                "Bestehende Programmdateien gefunden. Einrichtung würde den Bestand überschreiben.")
        if checking:
            return
        if role == "formular":
            web_present = (self.root / "run/php").is_dir() or subprocess.run(
                ["systemctl", "is-active", "--quiet", "apache2.service"], capture_output=True).returncode == 0
            if not shutil.which("php") or not web_present:
                confirm("Die nginx-/PHP-Webbasis mit HTTPS für den Formularempfang jetzt einrichten?")
                check_calls(self.root)
                require(not subprocess.run(["bash", self.package / NGINX]).returncode,
                        "Einrichtung der Webbasis fehlgeschlagen.", 1)
        restarted = []
        if role == "formular" or ("app" in ROLES[role] and not extending):
            web, active = self.up.detect_web_service(None)
            if active:
                restarted.append(web)
            nginx = self.up.command_systemctl(["show", "--property=ActiveState", "--value", "nginx.service"],
                                               allowed=(0, 4))
            if nginx.stdout.strip() == "active":
                restarted.append("nginx.service")
        self.begin([("setup/" + p.name, p) for p in paths], created=self.new_services, restarted=restarted)
        self.setup(role, extending)
        self.finish()

    def disable(self, role):
        # A combined role plan can only add functions. A standalone reduction requires
        # a fresh decision every time, including after an interrupted transaction.
        if role == "app":
            script, unit = self.fetch_files(self.name)
            require(list(self.bin.glob(FETCH + "*.sh")) == [script],
                    "Mehrere oder abweichende Abholer. Automatische Abschaltung gesperrt.")
            require(file_ok(unit), "Der Abholdienst fehlt.")
            running = self.up.is_service_active(unit.name)
            enabled = self.up.command_systemctl(["is-enabled", unit.name], allowed=(0, 1)).stdout.strip()
            require(enabled in ("disabled", "enabled", "enabled-runtime"), "Unklarer Dienstzustand.")
            confirm("Abholer abschalten? Neue verschlüsselte Lieferungen bleiben auf dem Quellserver. "
                    "Die Praxis erhält sie nicht mehr. Die lokale Inbox und Schlüssel bleiben erhalten.")
            helper = self.bin / self.up.FETCH_HELPER
            targets = [("fetch/" + script.name, script), ("systemd/" + unit.name, unit)]
            # Only remove the unmodified package helper of the sole remaining fetch service.
            if file_ok(helper) and self.up.sha256(helper) == self.up.sha256(self.package / helper.name):
                targets.append(("fetch/" + helper.name, helper))
            self.begin(targets,
                       [unit.name] if running else [], disabled=(unit.name, enabled))
            self.up.stop_service(unit.name)
            if enabled != "disabled":
                self.up.command_systemctl(["disable", *(["--runtime"] if enabled == "enabled-runtime" else []), unit.name])
            for _, path in targets:
                path.unlink()
            self.up.command_systemctl(["daemon-reload"])
        else:
            pages = self.form_files(self.name)
            service, running = self.up.detect_web_service(None)
            confirm("Formularempfang abschalten? Der Formularlink und der IONOS-Endpunkt nehmen keine "
                    "neuen Anfragen mehr an. SSH-Abrufkanal und gespeicherte Lieferungen bleiben erhalten.")
            self.begin([("web/" + p.name, p) for p in pages], [service] if running else [])
            if running:
                self.up.stop_service(service)
            for path in pages:
                path.unlink()
            if running:
                self.up.start_service(service)
        self.finish()

    def configuration(self):
        active = features(self.before)
        choices = {"0": ("Abbrechen", None), "1": ("Installation prüfen und Status bestätigen", "check")}
        if "app" in active:
            choices["1"] = ("Installation prüfen, lokale GDT-Freigabe bei Bedarf reparieren und Status bestätigen", "check")
            if "abholer" not in active:
                choices["2"] = ("SSH-Abholer und Entschlüssler ergänzen", "app-abholer")
            else:
                choices["2"] = ("Öffentliche Schlüssel anzeigen und SSH-Abholer prüfen", "fetch-access")
            choices["3"] = ("Externe Middleware verbinden", "extern")
            choices["4"] = ("Lokale Asterisk-Anzeige einrichten", "asterisk")
            choices["5"] = ("Nebenstellenanzeige prüfen", "pruefen")
            choices["6"] = ("SMS-Dienst einrichten und konfigurieren", "sms")
        elif "formularempfang" not in active:
            choices["2"] = ("Formularempfang und Verschlüsseler ergänzen", "formular")
        else:
            choices["2"] = ("Webbasis mit nginx und HTTPS einrichten", "nginx")
        print("\n".join(f"{key}  {value[0]}" for key, value in choices.items()))
        chosen = choices.get(answer("Auswahl > "), ("", None))[1]
        require(chosen, "Keine Änderung gewählt.", 2)
        return chosen

    def check_fetch_access(self):
        # Read only literal settings. The installed fetch script belongs to the channel user.
        script, _ = self.fetch_files(self.name)
        require(file_ok(script), "Kein Abholer für diese Praxiskennung.")
        source = script.read_text()
        def setting(key):
            return one(rf"""^{key}=['"]([^'"\n]+)['"]\s*$""", source, key)
        home = self.srv / self.name
        remote = setting("REMOTE_USER")
        require(setting("REMOTE_DIR") == f"/srv/telepraxis/{remote}/inbox"
                and setting("SSH_IDENTITY_FILE") == str(home / ".ssh/telepraxis_fetch_key")
                and setting("PRIVATE_KEY_FILE") == str(home / "telepraxis_decrypt_private.pem"),
                "Abweichende Kanal- oder Schlüsselpfade. Bitte den bestehenden Abholer separat prüfen.")
        require(file_ok(home / "telepraxis_decrypt_private.pem"),
                "Privater RSA-Schlüssel fehlt. Bitte aus der Sicherung wiederherstellen.")
        cmd = ["bash", "-c", 'source "$1"; shift; setup_fetch_access "$@"', "app-fetch-check",
               self.package / TARGET, self.name, home, setting("REMOTE_HOST"), remote, setting("SSH_PORT")]
        code = subprocess.run(cmd).returncode
        require(not code, "SSH-Prüfung nicht abgeschlossen. Dienstzustand unverändert.", code if code in (2,3) else 1)

    def configure(self, selection):
        if selection == "fetch-access":
            self.check_fetch_access()
            self.gdt(False)
            return
        self.verify(self.before)
        if selection == "sms":
            require("app" in features(self.before), "Der SMS-Dienst benötigt die Praxis-App.")
            helper = runpy.run_path(str(self.package / "scripts/sms_dienst.py"))
            try:
                helper["Service"](self).menu(answer, confirm)
            except helper["SmsError"] as exc:
                raise Problem(str(exc), exc.code) from None
        elif selection == "nginx":
            check_calls(self.root)
            require(not subprocess.run(["bash", self.package / NGINX]).returncode,
                    "Webbasis nicht eingerichtet.", 1)
        elif selection in ("extern", "asterisk", "pruefen"):
            args = [sys.executable, "-IB", self.package / "scripts/telefonie-einrichten.py", selection]
            if selection == "extern":
                path = answer("Pfad zur privaten Schlüsseldatei mit .workplace und .lookup daneben "
                              "(Enter für manuelle Eingabe des Basiszugangs) > ")
                if path:
                    require(Path(path).is_absolute(), "Bitte den vollständigen Dateipfad angeben.")
                    args.extend(["--token-file", path])
            if selection != "pruefen":
                check_calls(self.root)
            rc = subprocess.run(args).returncode
            require(rc == 0, "Telefonieeinrichtung nicht abgeschlossen.", rc if rc in (2,3,4,5,6) else 1)
        self.verify(self.before)
        if "app" in features(self.before):
            self.gdt(False)
        directory(self.registry)
        atomic_json(self.record, self.before)

    def action(self, request, checking):
        action, role, name = request
        before = self.before
        old = features(before)
        self.new_services = []
        if action == "installieren":
            require(not old, "Installation bereits vorhanden. Bitte konfigurieren oder aktualisieren.")
            self.name = practice(name)
            require(role in ROLES, "Rollenplan fehlt.")
        else:
            require(old, "Keine bestehende Installation.")
            self.name = before["praxis"]
            require(name is None or practice(name) == self.name, "Praxiskennung stimmt nicht überein.")
            if action == "update":
                require(not role and name is None, "--update akzeptiert keinen Rollenplan.")
                require(version_key(before["version"]) <= version_key(VERSION), "Kein Downgrade möglich.")
                require(old <= set(self.meta["funktionen"]), "Update würde eine Funktion verlieren.")
            if action == "konfigurieren":
                require(before["version"] == VERSION, "Bitte zuerst die passende App-Version installieren.")
        current = next((r for r, f in ROLES.items() if old == f), None)
        self.prerequisites(role or current, fresh=not old or bool(role and ROLES[role] > old))
        if action == "konfigurieren" and role is None and not checking:
            selection = self.configuration()
            if selection in ROLES:
                return self.action((action, selection, self.name), False)
            return self.configure(selection)
        target = ROLES[role] if role else old
        if action == "konfigurieren" and old > target and not checking:
            self.expected = status(VERSION, self.name, target)
            return self.disable(role)
        require(old <= target, "Rollenpläne ergänzen Funktionen. Das Abschalten bestehender Rollen ist gesperrt.", 2)
        self.expected = status(VERSION, self.name, target)
        if action == "update":
            self.verify(before, upgrading=True)
            if "app" in old:
                self.web_update(checking)
            else:
                self.channel_update(checking)
        elif target != old:
            if old:
                self.verify(before)
            self.install(role, bool(old), checking)
        elif checking:
            self.verify(before, upgrading=version_key(before["version"]) < version_key(VERSION))
        else:
            self.configure("check")

    def menu(self):
        print("Kienzlefon-App", VERSION)
        if self.before["version"]:
            print("Installiert", self.before["version"], "·", self.before["praxis"])
            key = answer("1  Prüfen    2  Aktualisieren    3  Konfigurieren    0  Abbrechen > ")
            require(key in ("1","2","3"), "Abgebrochen.", 2)
            return ("pruefen", "update", "konfigurieren")[int(key)-1], None, None
        print("1  Praxis-App ohne Abholer\n2  Praxis-App mit Abholer und Entschlüssler\n"
              "3  SSH-Abrufkanal für Fon\n4  Verschlüsseler mit Formularempfang\n0  Abbrechen")
        key = answer("Auswahl > ")
        require(key in ("1","2","3","4"), "Abgebrochen.", 2)
        return "installieren", tuple(ROLES)[int(key)-1], practice(answer("Praxiskennung > "))

    def command(self, args):
        if args in (["--hilfe"], ["--help"], ["-h"]):
            print(HELP)
            return
        if args == ["--status"]:
            require(not self.pending.exists() and not self.pending.is_symlink(),
                    "Offene Wiederherstellung. Modul ohne Parameter starten.", 4)
            print(json.dumps(self.inventory(), ensure_ascii=False))
            return
        legacy_update = args[:1] == ["--alt-update"]
        if legacy_update:
            require(args[1:] in ([], ["--check"], ["--yes"]), "Ungültige Argumente für den Einzel-Updater.")
            if len(args) == 1:
                confirm("App-Update mit Übernahme der Einstellungen jetzt installieren?")
            args = ["--pruefen" if "--check" in args else "--update"]
        checking = args == ["--pruefen"]
        require(checking or not args or args[0] in ("--installieren", "--konfigurieren", "--update",
                "--alt-app", "--alt-kanal"), HELP)
        if not checking:
            admin()
        if self.pending.exists() or self.pending.is_symlink():
            require(not checking, "Offene Wiederherstellung. Modul ohne Parameter starten.", 4)
            check_calls(self.root)
            self.recover()
        self.before = self.inventory()
        self.meta = inspect_package(self.package)
        planned = self.plan(self.before)
        if not args:
            require(not planned, "Bei einem Installationsplan ist eine Aktion erforderlich.")
            request = self.menu()
            checking = request[0] == "pruefen"
        elif checking:
            request = planned or ("pruefen", None, None)
        elif args[0].startswith("--alt-"):
            request = self.legacy_setup(args)
        elif len(args) == 1:
            request = args[0][2:], None, None
        else:
            require(len(args) == 5 and args[0] != "--update" and args[1] == "--rollenplan"
                    and args[2] in ROLES and args[3] == "--praxis", "Ungültige Rollenargumente.")
            request = args[0][2:], args[2], practice(args[4])
        require(not planned or planned == request, "Aufruf und KIENZLE_PLAN weichen voneinander ab.")
        if checking and (planned or self.before["version"]):
            check_calls(self.root)
        if legacy_update and checking:
            request = ("update", None, None)
        if request[0] == "pruefen" and not self.before["version"]:
            self.prerequisites(None)
        else:
            self.action(request, checking)
            if checking and "app" in (ROLES[request[1]] if request[1] else features(self.before)):
                self.gdt(True)
        if checking:
            print("Prüfung erfolgreich. Keine Änderungen.")
        else:
            print("Installationsstand geprüft und gespeichert.")

    def legacy_setup(self, args):
        app = args[0] == "--alt-app"
        options = ("--with-fetch", "--no-fetch") if app else ("--with-forms", "--ssh-only")
        parser = argparse.ArgumentParser(allow_abbrev=False)
        group = parser.add_mutually_exclusive_group()
        for flag in options:
            group.add_argument(flag, dest="choice", action="store_const", const=flag)
        parser.add_argument("--user")
        opts = parser.parse_args(args[1:])
        choice = opts.choice
        if not choice and sys.stdin.isatty():
            key = answer(("1 Mit Abholer, 2 ohne Abholer" if app else "1 Mit Formular, 2 nur SSH") + " [1] > ")
            require(key in ("","1","2"), "Abgebrochen.", 2)
            choice = options[int(key or 1)-1]
        role = ("app" if app else "kanal") if choice == options[1] else ("app-abholer" if app else "formular")
        return "installieren", role, practice(opts.user or answer("Kanalbenutzer > "))


def run(updater, args):
    module = Module(updater)
    try:
        # Use the persistent parent as the lock, not a removable flag file.
        with contextlib.ExitStack() as stack:
            if args == ["--alt-update", "--check"] or (args and args[0] in ("--status", "--pruefen", "--help", "-h", "--hilfe")):
                module.command(args)
            else:
                admin()
                # The registry may not exist yet. Do not create it on cancellation or conflict.
                base = module.registry.parent
                stack.enter_context(updater.acquire_lock(base if base.is_dir() else module.root))
                if module.registry.exists() or module.registry.is_symlink():
                    protected(module.registry, True)
                try:
                    module.command(args)
                except BaseException as exc:
                    if module.in_transaction:
                        if isinstance(exc, (Problem, updater.UpdateError)):
                            print(str(exc), file=sys.stderr)
                        signal.signal(signal.SIGINT, signal.SIG_IGN)
                        signal.signal(signal.SIGTERM, signal.SIG_IGN)
                        module.recover()
                    raise
        return 0
    except Problem as exc:
        print(str(exc), file=sys.stderr)
        return exc.code
    except updater.UpdateInterrupted:
        return 2
    except updater.UpdateError as exc:
        print(str(exc), file=sys.stderr)
        return 4 if "bereits ein Updater" in str(exc) or "Uebergang" in str(exc) else 3
    except (KeyboardInterrupt, EOFError):
        return 2
    except (OSError, ValueError, subprocess.SubprocessError):
        print("Modulprüfung oder Installation fehlgeschlagen. Bitte Pfade und Dienste prüfen.", file=sys.stderr)
        return 1
