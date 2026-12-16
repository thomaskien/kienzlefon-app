"""4.0.1 – SMS-Versanddienst der Praxis-App einrichten, prüfen und deaktivieren.

Nur die Installation von Programmen, Dienstkonto und Unit läuft als root.
Der Webbenutzer liest und ändert seine eigene Konfiguration. Die SQLite-
Initialisierung läuft mit den Gruppen und Rechten des späteren Workers.
"""
from __future__ import annotations

import contextlib
import grp
import hashlib
import json
import os
from pathlib import Path
import pwd
import re
import sqlite3
import stat
import subprocess
import sys
import tempfile
import time

ACCOUNT = "telepraxis-sms"
UNIT = "telepraxis-sms-worker.service"
WORKER = "telepraxis-sms-worker.php"
LABELS = {"fritz": "FRITZ!Box", "seven": "seven.io"}
MARKER = "# Verwaltet vom Kienzlefon-App-Installer (SMS-Versand)\n"


class SmsError(Exception):
    code = 3


class Cancelled(SmsError):
    code = 2


def check(ok, message):
    if not ok:
        raise SmsError(message)


def write_atomic(path, data, mode, previous=None):
    with tempfile.NamedTemporaryFile(dir=path.parent, delete=False) as handle:
        temp = Path(handle.name)
        try:
            handle.write(data)
            handle.flush()
            os.fchmod(handle.fileno(), mode)
            os.fsync(handle.fileno())
            if previous is not None:
                check(not path.is_symlink() and path.read_bytes() == previous,
                      "Die Einstellungen wurden gleichzeitig geändert. Bitte erneut prüfen.")
            os.replace(temp, path)
        finally:
            temp.unlink(missing_ok=True)


def queue_state(db):
    result = dict(pending=0, last=0, sending=0, providers=[], heartbeat=0, ready=[])
    check(not db.is_symlink(), "Verlinkte Queue kann nicht verwendet werden.")
    if not db.exists():
        return result
    check(db.is_file() and not db.stat().st_mode & 0o007 and os.access(db, os.R_OK | os.W_OK),
          "Die Datenbank muss geschützt und für die Web-App les- und schreibbar sein.")
    with contextlib.closing(sqlite3.connect(db.as_uri() + "?mode=ro", uri=True, timeout=2)) as conn:
        conn.execute("PRAGMA trusted_schema=OFF")
        conn.execute("BEGIN")
        check(conn.execute("PRAGMA user_version").fetchone()[0] in (1, 2, 3),
              "Unbekanntes Queue-Format. Die Datei bleibt erhalten.")
        result["pending"], result["last"] = conn.execute(
            "SELECT count(*),coalesce(max(enqueue_order),0) FROM sms_queue WHERE status='pending'").fetchone()
        result["sending"] = conn.execute("SELECT count(*) FROM sms_queue WHERE status='sending'").fetchone()[0]
        result["providers"] = [row[0] for row in conn.execute(
            "SELECT DISTINCT delivery_provider FROM sms_queue WHERE status='pending' ORDER BY 1")]
        check(all(p in LABELS for p in result["providers"]), "Unbekannter Zustellweg in der Queue.")
        if conn.execute("SELECT 1 FROM sqlite_master WHERE type='table' AND name='sms_queue_runtime'").fetchone():
            row = conn.execute("SELECT heartbeat,can_send,fritz_ready,seven_ready "
                               "FROM sms_queue_runtime WHERE singleton=1").fetchone()
            if row:
                result["heartbeat"] = row[0]
                if row[1] and 0 <= time.time() - row[0] <= 90:
                    result["ready"] = [k for k, flag in zip(("fritz", "seven"), row[2:]) if flag]
    return result


def web_settings(path, alternate, operation="read", expected=""):
    """Wird als www-data ausgeführt. Nur Zähler und Betriebsdaten zurückgeben."""
    check(path.resolve() == path and path.is_file() and path.stat().st_size <= 1024**2
          and not path.stat().st_mode & 0o007 and not path.parent.stat().st_mode & 0o007,
          "Geschützte SMS-Konfiguration nicht gefunden. Bitte die SMS-Einstellungen prüfen.")
    raw = path.read_bytes()
    settings = json.loads(raw)
    check(isinstance(settings, dict), "Ungültige SMS-Konfiguration.")
    queue = settings.setdefault("queue", {})
    check(isinstance(queue, dict), "Ungültige Queue-Einstellungen.")
    mode = settings.get("default_provider", "none")
    provider = queue.get("delivery_provider", mode if mode in LABELS else "fritz")
    check(provider in LABELS and mode in (*LABELS, "queue", "none"), "Zustellweg in sms-config.php prüfen.")
    target = queue.get("database_path", "")
    check(isinstance(target, str), "Ungültiger Queue-Pfad.")
    db = Path(target or path.with_name("sms-queue.sqlite"))
    check(db.is_absolute() and db.parent in (path.parent, alternate) and db.resolve() == db
          and db not in (path, path.with_name("sms-templates.sqlite"))
          and (not target or target == str(db)), "Abweichender Queue-Pfad. Bitte bestehende Einrichtung prüfen.")
    if db.parent.exists():
        check(db.parent.is_dir() and not db.parent.stat().st_mode & 0o007
              and os.access(db.parent, os.W_OK | os.X_OK), "Das Queue-Verzeichnis ist nicht gemeinsam beschreibbar.")
    state = queue_state(db)
    if operation in ("prepare", "activate"):
        check(hashlib.sha256(raw).hexdigest() == expected, "SMS-Einstellungen haben sich geändert. Erneut prüfen.")
        queue.update(database_path=str(db), delivery_provider=provider)
        if operation == "activate":
            settings["default_provider"] = mode = "queue"
        if settings != json.loads(raw):
            data = (json.dumps(settings, ensure_ascii=False, indent=4) + "\n").encode()
            write_atomic(path, data, 0o660, previous=raw)
            raw = data

    def valid(value):
        return isinstance(value, str) and value.strip() and not value.strip().startswith("###CHANGE_ME")

    fritz = settings.get("fritzbox", {})
    configured = []
    if valid(fritz.get("host", "fritz.box")) and valid(fritz.get("username")) and valid(fritz.get("password")):
        configured.append("fritz")
    if valid(settings.get("seven", {}).get("api_key")):
        configured.append("seven")
    return dict(state, mode=mode, provider=provider, configured=configured,
                receive=settings.get("receive", {}).get("enabled", False) is True,
                alternate=db.parent == alternate, exists=db.exists(),
                digest=hashlib.sha256(raw).hexdigest())


if __name__ == "__main__":
    # Kein Dateizugriff als Administrator auf Queue oder Zugangsdaten.
    try:
        if os.geteuid() == 0:
            sys.exit(1)
        print(json.dumps(web_settings(Path(sys.argv[1]), Path(sys.argv[2]), *sys.argv[3:])))
    except SmsError as exc:
        sys.exit(str(exc))
    except (OSError, ValueError, TypeError, AttributeError, sqlite3.Error):
        sys.exit("SMS-Konfiguration oder Queue nicht lesbar. Pfad, Format und Zugriffsrechte prüfen.")


def protected(path, directory=False):
    st = path.lstat()
    check(path.resolve() == path and st.st_uid == os.geteuid() and not st.st_mode & 0o022
          and (stat.S_ISDIR if directory else stat.S_ISREG)(st.st_mode),
          "Ungeschützter oder verlinkter Installationspfad für den SMS-Dienst.")


class Service:
    def __init__(self, module):
        self.m = module
        self.up = module.up
        self.name = module.before["praxis"]
        self.group = "tp-" + self.name
        self.config = module.srv / self.name / "config/sms-credentials.json"
        self.alternate = module.root / "var/lib/telepraxis-sms"
        self.folder = module.root / "opt/telepraxis-sms"
        self.unit = module.units / UNIT

    def read(self, operation="read", expected=""):
        for filename in ("telepraxis-sms.php", "sms-config.php"):
            source = (self.m.web / filename).read_text()
            paths = re.findall(r"""(?m)^\s*const\s+TP_SMS_CREDENTIALS_FILE\s*=\s*['"]([^'"]+)['"]\s*;""", source)
            check(paths == [str(self.config)], "Die Web-App und die SMS-Konfiguration müssen denselben Praxispfad verwenden.")
        # Das Paketverzeichnis kann nur root zugänglich sein. Helfer über stdin starten.
        proc = subprocess.run(["runuser", "-u", "www-data", "--", sys.executable, "-IB", "-",
                               self.config, self.alternate, operation, expected],
                              input=Path(__file__).read_bytes(), capture_output=True, timeout=12, cwd="/")
        if proc.returncode:
            raise SmsError(proc.stderr.decode(errors="replace").strip() or "SMS-Einstellungen nicht lesbar.")
        return json.loads(proc.stdout)

    def state(self):
        def show(prop):
            return self.up.command_systemctl(["show", "--property=" + prop, "--value", UNIT],
                                             allowed=(0, 4) if prop == "LoadState" else (0,)).stdout.strip()
        load = show("LoadState")
        check(load in ("loaded", "not-found"), "Der SMS-Dienst ist maskiert oder fehlerhaft.")
        check(not self.unit.is_symlink(), "Verlinkte SMS-Dienstdatei. Bitte manuell prüfen.")
        if self.unit.exists():
            protected(self.unit)
            check(self.unit.read_text() in (self.unit_text(False), self.unit_text(True)),
                  "Eigene SMS-Dienstkonfiguration gefunden. Sie wird nicht überschrieben.")
        else:
            check(load == "not-found", "Ein anderer SMS-Dienst ist bereits eingerichtet.")
        if load == "not-found":
            return False, False
        check(show("FragmentPath") == str(self.unit) and not show("DropInPaths"),
              "Abweichende SMS-Unit oder Ergänzung gefunden. Bestehende Einrichtung bleibt erhalten.")
        enabled = self.up.command_systemctl(["is-enabled", UNIT], allowed=(0, 1)).stdout.strip()
        check(enabled in ("enabled", "disabled"), "Autostart des SMS-Dienstes ist unklar.")
        return self.up.is_service_active(UNIT), enabled == "enabled"

    def account(self):
        try:
            user = pwd.getpwnam(ACCOUNT)
        except KeyError:
            result = subprocess.run(["useradd", "--system", "--user-group", "--no-create-home",
                                     "--home-dir", "/nonexistent", "--shell", "/usr/sbin/nologin", ACCOUNT],
                                    capture_output=True)
            check(result.returncode == 0, "Dienstkonto telepraxis-sms konnte nicht angelegt werden.")
            user = pwd.getpwnam(ACCOUNT)
        try:
            primary = grp.getgrgid(user.pw_gid)
            group = grp.getgrnam(self.group)
        except KeyError:
            raise SmsError("Die Dienstgruppe oder Praxisgruppe fehlt.") from None
        check(user.pw_uid != 0 and user.pw_shell in ("/usr/sbin/nologin", "/sbin/nologin", "/bin/false")
              and primary.gr_name == ACCOUNT and primary.gr_gid != 0,
              "Vorhandenes Konto telepraxis-sms ist kein passendes Dienstkonto.")
        check(group.gr_gid != 0 and group.gr_gid == self.config.parent.stat().st_gid
              and self.config.parent.stat().st_mode & stat.S_ISGID,
              "Praxisgruppe oder Gruppenvererbung im Konfigurationsverzeichnis prüfen.")
        return group.gr_gid

    def unit_text(self, alternate):
        folder = self.alternate if alternate else self.config.parent
        text = (self.m.package / "config" / UNIT).read_text()
        check(text.count("/etc/telepraxis-sms/worker.json") == 1
              and text.count("ReadWritePaths=/var/lib/telepraxis-sms") == 1,
              "Die Vorlage für den SMS-Dienst ist unvollständig.")
        return MARKER + text.replace("/etc/telepraxis-sms/worker.json", str(self.config)).replace(
            "ReadWritePaths=/var/lib/telepraxis-sms",
            f"SupplementaryGroups={self.group}\nReadWritePaths={folder}")

    def install(self, state):
        if not self.folder.parent.exists() and not self.folder.parent.is_symlink():
            protected(self.folder.parent.parent, True)
            self.folder.parent.mkdir(mode=0o755)
            self.folder.parent.chmod(0o755)
        protected(self.folder.parent, True)
        protected(self.unit.parent, True)
        if self.folder.exists() or self.folder.is_symlink():
            protected(self.folder, True)
            check(self.unit.exists() or not any(self.folder.iterdir()),
                  "Vorhandene Worker-Installation ohne zugehörige Unit bleibt erhalten.")
        group = self.account()
        if state["alternate"] and not self.alternate.exists():
            protected(self.alternate.parent, True)
            self.alternate.mkdir(mode=0o700)
            os.chown(self.alternate, 0, group)
            self.alternate.chmod(0o2770)
        if not self.folder.exists():
            self.folder.mkdir(mode=0o755)
            self.folder.chmod(0o755)
        for file in self.up.WORKER_FILES:
            dest = self.folder / file
            if dest.exists() or dest.is_symlink():
                protected(dest)
        unit = self.unit_text(state["alternate"]).encode()
        # Eine unterbrochene Installation kann über denselben Menüpunkt fortgesetzt werden.
        write_atomic(self.unit, unit, 0o644)
        for file in self.up.WORKER_FILES:
            write_atomic(self.folder / file, (self.m.package / file).read_bytes(), 0o644)
        self.up.command_systemctl(["daemon-reload"])
        self.up.require_loaded_service(UNIT)
        self.state()

    def initialize(self):
        cmd = ["runuser", "-u", ACCOUNT, "-g", ACCOUNT, "-G", self.group, "--", "/usr/bin/php",
               self.folder / WORKER, "--config", self.config, "--init"]
        proc = subprocess.run(cmd, capture_output=True, cwd="/", timeout=20)
        check(proc.returncode == 0, "Initialisierung als Dienstkonto fehlgeschlagen. Gruppenrechte und Queue prüfen.")

    def ready(self, settings, start):
        for _ in range(40):
            state = self.read()
            check(state["digest"] == settings["digest"], "SMS-Einstellungen während des Starts geändert.")
            if state["heartbeat"] >= start and state["provider"] in state["ready"]:
                check(self.up.is_service_active(UNIT), "SMS-Dienst nach dem Start nicht mehr aktiv.")
                return
            time.sleep(.25)
        raise SmsError("Keine aktuelle Versandbereitschaft des Workers. Dienst und Zugangsdaten prüfen.")

    def deactivate(self):
        self.up.command_systemctl(["disable", "--now", UNIT])
        check(self.state() == (False, False), "SMS-Dienst konnte nicht vollständig deaktiviert werden.")

    def setup(self, state, active, enabled, confirm, *, start):
        check(not state["receive"], "Separat eingerichteter SMS-Empfang bleibt unverändert. Dienst manuell prüfen.")
        check(not state["sending"] or active, "Ungeklärter laufender Auftrag. Vor Aktivierung manuell prüfen.")
        if start:
            missing = {state["provider"], *state["providers"]} - set(state["configured"])
            check(not missing, "Bitte zuerst die Zugangsdaten in sms-config.php für " +
                  " und ".join(LABELS[k] for k in sorted(missing)) + " speichern.")
            if state["pending"]:
                confirm(f"{state['pending']} wartende SMS werden beim Start versendet. Versand freigeben?")
        else:
            check(not active and not enabled, "Bitte den Dienst vor der Einrichtung ohne Start deaktivieren.")
        if active or enabled:
            self.deactivate()
        check(not self.up.manual_worker_running(self.folder / WORKER), "Ein anderer SMS-Worker läuft noch.")
        self.install(state)
        prepared = self.read("prepare", state["digest"])
        self.initialize()
        current = self.read()
        check(current["exists"] and current["digest"] == prepared["digest"]
              and all(state[k] == current[k] for k in ("pending", "last", "providers"))
              and not current["sending"], "Queue oder Einstellungen geändert. Dienst bleibt aus. Erneut prüfen.")
        if not start:
            print("SMS-Dienst eingerichtet. Queue initialisiert, kein Start und kein Autostart.")
            return
        started = int(time.time())
        if current["ready"]:
            started = max(started, current["heartbeat"] + 1)
        try:
            self.up.start_service(UNIT)
            self.ready(current, started)
            self.up.command_systemctl(["enable", UNIT])
            check(self.state() == (True, True), "Dienst oder Autostart nicht aktiv.")
            self.read("activate", current["digest"])
        except BaseException:
            self.deactivate()
            print("SMS-Dienst gestoppt. Vor erneutem Start den Versandstatus prüfen.")
            raise
        print("SMS-Dienst aktiv und versandbereit. Autostart eingeschaltet. Standard-Provider ist Queue.")

    def menu(self, answer, confirm):
        active, enabled = self.state()
        print("SMS-Dienst", "aktiv" if active else "inaktiv", "· Autostart", "an" if enabled else "aus")
        try:
            state = self.read()
        except SmsError as error:
            print(error)
            state = None
        if state:
            ready = active and state["mode"] == "queue" and state["provider"] in state["ready"]
            print("Queue", "vorhanden" if state["exists"] else "noch nicht angelegt",
                  "· Wartende SMS", state["pending"], "· Im Versand", state["sending"])
            print("Zustellweg", LABELS[state["provider"]], "· SMS-API", "bereit" if ready else "nicht bereit")
        print("1  SMS-Dienst einrichten und aktivieren oder neu starten (Standard-Provider Queue)\n"
              "2  SMS-Dienst und Autostart deaktivieren\n3  Nur Status prüfen\n"
              "4  Nur einrichten, ohne Start und ohne Autostart\n0  Abbrechen")
        choice = answer("Auswahl > ")
        if choice in ("1", "4"):
            check(state is not None, "Die SMS-Einstellungen müssen zuerst geprüft werden.")
            self.setup(state, active, enabled, confirm, start=choice == "1")
        elif choice == "2":
            if active or enabled:
                confirm("SMS-Dienst stoppen und Autostart deaktivieren? Neue Queue-Aufträge bleiben liegen.")
                self.deactivate()
            print("SMS-Dienst und Autostart aus. Die Queue bleibt erhalten. Neue Queue-Aufträge warten.")
        elif choice == "3":
            check(state is not None, "Prüfung der SMS-Konfiguration fehlgeschlagen.")
        else:
            raise Cancelled("SMS-Einrichtung abgebrochen.")
