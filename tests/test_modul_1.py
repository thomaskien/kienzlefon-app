"""Schnittstelle 1 im temporären Dateisystem. Keine Archive, Server oder echten Dienste."""
import contextlib
import importlib.util
import io
import json
import os
from pathlib import Path
import shutil
import stat
import subprocess
import tempfile
import unittest
from unittest import mock

from test_app_package import PAYLOAD, invoke_installer
from test_app_update import load_updater, digest_tree

ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location("app_modul", ROOT / "scripts/app_modul.py")
api = importlib.util.module_from_spec(spec)
spec.loader.exec_module(api)
REAL_MODULE = api.Module


class Commands(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name).resolve()
        self.package = self.root / api.MODULE
        for name in PAYLOAD:
            dest = self.package / name
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(ROOT / name, dest)
        self.env = mock.patch.dict(os.environ)
        self.env.start()
        self.addCleanup(self.env.stop)
        os.environ.pop("KIENZLE_PLAN", None)

    def test_module_directory_and_bash_from_other_directory(self):
        self.assertEqual(set((self.package / "scripts/app-dateien.txt").read_text().splitlines()), PAYLOAD)
        meta = api.inspect_package(self.package)
        self.assertEqual(meta["version"], "4.1.1")
        self.assertEqual(meta["schnittstelle"], 1)
        self.assertEqual(set(meta["funktionen"]), set(api.FEATURES))
        before = digest_tree(self.package)
        # Real Bash entry and actual host inventory, read-only even on an installed system.
        result = subprocess.run(["bash", self.package / meta["installer"], "--status"],
                                cwd=self.root, stdin=subprocess.DEVNULL, capture_output=True, text=True)
        self.assertEqual(result.returncode, 0, result.stderr)
        self.assertEqual(json.loads(result.stdout)["modul"], api.MODULE)
        self.assertEqual(len(result.stdout.splitlines()), 1)
        self.assertEqual(digest_tree(self.package), before)
        (self.package / "telepraxis-telephony.js").unlink()
        with self.assertRaises(api.Problem):
            api.inspect_package(self.package, syntax=False)

    def test_known_roles_and_version_limits(self):
        for name in ("root", "state", "www-data", "AB", "a" * 30, "1praxis", "a.b"):
            with self.assertRaises(api.Problem):
                api.practice(name)
        self.assertEqual(api.practice("a" * 29), "a" * 29)
        self.assertLess(api.version_key("3.9.2-test.2"), api.version_key("3.9.2-test.10"))
        self.assertLess(api.version_key("3.9.2-test.3"), api.version_key("3.9.2"))
        self.assertLess(api.version_key("3.9.2"), api.version_key("3.10"))
        self.assertEqual(api.version_key("3.9.2+abc"), api.version_key("3.9.2.0"))


class ModuleTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = Path(self.tmp.name).resolve()
        self.up = load_updater()
        self.m = REAL_MODULE(self.up, self.root)
        self.m.srv = self.root / "srv"
        self.m.web = self.root / "web"
        self.m.bin = self.root / "bin"
        self.m.units = self.root / "units"
        self.m.units.mkdir()
        self.up.SYSTEMD_DIR = self.m.units
        self.m.prerequisites = mock.Mock()
        self.m.setup = self.setup_host
        self.running = {"php8.2-fpm.service"}
        self.enabled = set()
        self.up.command_systemctl = self.systemctl
        self.up.detect_web_service = lambda _: ("php8.2-fpm.service", "php8.2-fpm.service" in self.running)
        self.events = []
        self.failure = None
        self.inputs = ""
        tools = self.root / "tools"
        tools.mkdir()
        runuser = tools / "runuser"
        runuser.write_text('#!/bin/bash\nshift 3\nexec "$@"\n')
        runuser.chmod(0o755)
        stack = contextlib.ExitStack()
        self.addCleanup(stack.close)
        stack.enter_context(mock.patch.dict(os.environ, PATH=str(tools) + os.pathsep + os.environ["PATH"]))
        os.environ.pop("KIENZLE_PLAN", None)
        stack.enter_context(mock.patch.object(api, "Module", return_value=self.m))
        stack.enter_context(mock.patch.object(api, "admin"))
        stack.enter_context(mock.patch.object(self.up.signal, "signal"))
        stack.enter_context(mock.patch.object(api, "inspect_package", return_value=api.inspect_package(ROOT, False)))

    def systemctl(self, args, allowed=(0,)):
        cmd, name = args[0], args[-1]
        self.events.append(tuple(args))
        value = ""
        if cmd == "show":
            if "--property=LoadState" in args:
                value = "loaded" if (self.m.units / name).is_file() else "not-found"
            else:
                value = "active" if name in self.running else "inactive"
        elif cmd == "is-enabled":
            value = "enabled" if name in self.enabled else "disabled"
        elif cmd == "enable":
            self.enabled.add(name)
        elif cmd == "disable":
            self.enabled.discard(name)
            if "--now" in args:
                self.running.discard(name)
        elif cmd == "start":
            if self.failure == name:
                self.failure = None
                raise self.up.UpdateError("Start fehlgeschlagen")
            self.running.add(name)
        elif cmd == "stop":
            self.running.discard(name)
        else:
            self.assertEqual(cmd, "daemon-reload")
        return subprocess.CompletedProcess(args, 0, value + "\n")

    def setup_host(self, role, extending):
        script, flag, step = {
            "app": (api.TARGET, "--no-fetch", ""),
            "app-abholer": (api.TARGET, "--with-fetch","abholer"),
            "kanal": (api.CHANNEL, "--ssh-only",""),
            "formular": (api.CHANNEL, "--with-forms","formular"),
        }[role]
        with mock.patch.dict(os.environ, KIENZLE_APP_TEILSCHRITT=step if extending else ""):
            result = invoke_installer(ROOT / script, self.root, ["--source-dir",ROOT,"--user",self.m.name,flag], self.inputs)
        self.assertEqual(result.returncode, 0, result.stderr)
        self.enabled.update(self.m.new_services)
        self.running.update(self.m.new_services)

    def call(self, *args, answers=(), code=0):
        out, err = io.StringIO(), io.StringIO()
        with contextlib.redirect_stdout(out), contextlib.redirect_stderr(err), mock.patch("builtins.input", side_effect=answers):
            result = api.run(self.up, list(args))
        self.assertEqual(result, code, out.getvalue()+err.getvalue())
        return out.getvalue(), err.getvalue()

    def plan(self, action, role=None):
        state = self.m.inventory()
        step = dict(modul=api.MODULE, version=api.VERSION, aktion=action,
                    archiv=f"{api.MODULE}-{api.VERSION}.tar.gz", sha256="d"*64, quelle="lokal")
        if role:
            step.update(rollenplan=role, praxis="praxis")
        plan = dict(installer="1.13", standort="praxis" if role else None,
                    bestand={api.MODULE:state} if state["version"] else {},
                    registriert=[api.MODULE] if self.m.record.exists() else [], schritte=[step])
        path = self.root / "plan.json"
        path.write_text(json.dumps(plan))
        os.environ["KIENZLE_PLAN"] = str(path)
        return path

    def assert_status(self, role):
        out, err = self.call("--status")
        self.assertFalse(err)
        expected = api.status(api.VERSION, "praxis", api.ROLES[role])
        self.assertEqual(json.loads(out), expected)
        self.assertEqual(json.loads(self.m.record.read_text()), expected)
        self.assertEqual(stat.S_IMODE(self.m.record.stat().st_mode), 0o600)
        self.assertNotIn("TestApp", out)

    def app(self):
        self.inputs = "TestApp\nTestSMS\n"
        self.call("--installieren", "--rollenplan","app","--praxis","praxis")
        self.assert_status("app")

    def test_sms_option_only_for_app_and_not_in_automatic_preflight(self):
        for role in ("kanal", "formular", "app", "app-abholer"):
            self.m.before = api.status(api.VERSION, "praxis", api.ROLES[role])
            with contextlib.redirect_stdout(io.StringIO()), mock.patch("builtins.input", return_value="6"):
                if "app" in api.ROLES[role]:
                    self.assertEqual(self.m.configuration(), "sms")
                else:
                    with self.assertRaises(api.Problem):
                        self.m.configuration()
        self.app()
        self.plan("konfigurieren")
        self.call("--pruefen")
        self.assertFalse(any("telepraxis-sms-worker.service" in event for event in self.events))
        self.call("--konfigurieren", answers=["6","0"], code=2)
        self.assertTrue(any("telepraxis-sms-worker.service" in event for event in self.events))
        self.assertFalse(any(event[0] == "start" and "telepraxis-sms-worker.service" in event
                             for event in self.events))
        self.assert_status("app")

    def test_gdt_on_app_operations_only_and_readonly_preflight(self):
        with mock.patch.object(self.m, "gdt") as check:
            self.app()
            check.assert_called_once_with(False)
            check.reset_mock()
            self.call("--status")
            check.assert_not_called()
            self.call("--pruefen")
            self.call("--konfigurieren", answers=["1"])
            self.call("--update")
            self.assertEqual(check.call_args_list, [mock.call(True), mock.call(False), mock.call(False)])

    def legacy(self):
        self.app()
        self.m.record.unlink()
        self.m.installed.unlink()
        app = self.m.web / "telepraxis-app.php"
        app.write_text(app.read_text().replace(api.VERSION,"3.9.1"))
        self.assertEqual(self.m.inventory()["version"], "3.9.1")
        return app

    def test_menu_no_plan_and_legacy_direct(self):
        self.assertEqual(json.loads(self.call("--status")[0]), api.EMPTY)
        self.call(answers=["0"],code=2)
        self.inputs = "TestApp\nTestSMS\n"
        self.call(answers=["1", "praxis"])
        self.assert_status("app")
        before = digest_tree(self.root)
        self.call("--installieren","--rollenplan","app","--praxis","praxis", code=3)
        self.assertEqual(digest_tree(self.root),before)
        self.call("--konfigurieren",answers=["1"])
        self.assert_status("app")

    def test_planned_fresh_app_with_fetch(self):
        self.plan("installieren", "app-abholer")
        self.inputs = "source.example\nabruf\n22\nTestApp\nTestSMS\nja\nja\n"
        self.call("--pruefen")
        self.call("--installieren", "--rollenplan", "app-abholer", "--praxis", "praxis")
        self.assert_status("app-abholer")
        self.assertIn("telepraxis-fetch-and-decrypt-praxis.service", self.running)

    def test_existing_fetch_menu_checks_channel_without_restarting_it(self):
        self.inputs = "source.example\nabruf\n2222\nTestApp\nTestSMS\nja\nja\n"
        self.call("--installieren", "--rollenplan", "app-abholer", "--praxis", "praxis")
        self.running.discard("telepraxis-fetch-and-decrypt-praxis.service")
        self.plan("konfigurieren")
        channels = []
        original = subprocess.run
        def capture(cmd, *args, **kwargs):
            if "app-fetch-check" in cmd:
                channels.append(cmd[-5:])
                return subprocess.CompletedProcess(cmd, 0)
            return original(cmd, *args, **kwargs)
        with mock.patch.object(subprocess, "run", side_effect=capture):
            self.call("--pruefen")
            self.assertFalse(channels)
            before = digest_tree(self.root)
            output, _ = self.call("--konfigurieren", answers=["2"])
            self.assertIn("Öffentliche Schlüssel anzeigen", output)
            self.assertEqual(channels, [["praxis",self.m.srv/"praxis","source.example","abruf","2222"]])
            self.assertEqual(before, digest_tree(self.root))
            self.assertNotIn("telepraxis-fetch-and-decrypt-praxis.service", self.running)
            script, _ = self.m.fetch_files("praxis")
            script.write_text(script.read_text().replace("telepraxis_fetch_key", "anderer_schluessel"))
            self.call("--konfigurieren", answers=["2"], code=3)
            self.assertEqual(len(channels), 1)

    def test_planned_fresh_channel_with_forms(self):
        self.plan("installieren", "formular")
        (self.root / "run/php").mkdir(parents=True)
        key = self.root / "key"
        subprocess.run(["ssh-keygen", "-q", "-t", "ed25519", "-N", "", "-f", key], check=True)
        rsa = subprocess.run(["openssl", "genrsa", "2048"], capture_output=True, check=True).stdout
        pem = subprocess.run(["openssl", "rsa", "-pubout"], input=rsa, capture_output=True, check=True).stdout
        self.inputs = key.with_suffix(".pub").read_text() + pem.decode() + "A\n"
        self.call("--pruefen")
        self.call("--installieren", "--rollenplan", "formular", "--praxis", "praxis")
        self.assert_status("formular")
        self.assertNotIn("PUBLIC KEY", self.m.record.read_text())

    def test_setup_failure_recovers_previously_active_web_service(self):
        def fail_web_restart(*args):
            self.running.discard("php8.2-fpm.service")
            raise api.Problem("Neustart fehlgeschlagen", 1)
        self.m.setup = fail_web_restart
        self.call("--installieren", "--rollenplan", "app", "--praxis", "praxis", code=5)
        self.assertEqual(self.running, {"php8.2-fpm.service"})
        self.assertFalse(self.m.record.exists())

    def test_combined_install_readonly_plan_and_fetch_extension(self):
        plan = self.plan("installieren","app")
        before = digest_tree(self.root)
        self.call("--pruefen")
        self.assertEqual(digest_tree(self.root), before)
        self.call("--installieren","--rollenplan","app","--praxis","andere",code=3)
        self.app()
        plan = self.plan("konfigurieren","app-abholer")
        web = digest_tree(self.m.web)
        self.inputs = "source.example\nabruf\n22\nja\nja\n"
        self.call("--pruefen")
        self.call("--konfigurieren","--rollenplan","app-abholer","--praxis","praxis")
        self.assert_status("app-abholer")
        self.assertEqual(web, digest_tree(self.m.web))
        del os.environ["KIENZLE_PLAN"]
        self.call("--konfigurieren","--rollenplan","app","--praxis","praxis",answers=[""],code=2)
        self.assert_status("app-abholer")
        self.running.discard("telepraxis-fetch-and-decrypt-praxis.service")
        self.call("--update")
        self.assertNotIn("telepraxis-fetch-and-decrypt-praxis.service", self.running)
        self.assert_status("app-abholer")
        self.call("--konfigurieren","--rollenplan","app","--praxis","praxis",answers=["ja"])
        self.assert_status("app")
        key = self.m.srv / "praxis/telepraxis_decrypt_private.pem"
        original_key = key.read_bytes()
        self.call("--konfigurieren","--rollenplan","app-abholer","--praxis","praxis")
        self.assert_status("app-abholer")
        self.assertEqual(key.read_bytes(), original_key)

    def test_legacy_update_rejects_unexpected_arguments_before_changing_files(self):
        self.legacy()
        before = digest_tree(self.root)
        self.call("--alt-update","--unbekannt",code=3)
        self.call("--alt-update","--check")
        self.assertEqual(digest_tree(self.root),before)
        self.call("--alt-update","--yes")
        self.assert_status("app")

    def test_legacy_update_settings_and_paused_services(self):
        app = self.legacy()
        self.running.clear()
        self.enabled.clear()
        external = self.m.srv / "praxis/config/private"
        external.write_text("unchanged")
        self.plan("update")
        before = digest_tree(self.root)
        self.call("--pruefen")
        self.assertEqual(digest_tree(self.root),before)
        self.call("--update","--rollenplan","app","--praxis","praxis", code=3)
        self.call("--update")
        self.assert_status("app")
        self.assertFalse(self.running or self.enabled)
        self.assertIn("TestApp", app.read_text())
        self.assertEqual(external.read_text(),"unchanged")

    def test_update_failure_rolls_back_everything(self):
        self.legacy()
        before = digest_tree(self.m.web)
        running = self.running.copy()
        self.failure = "php8.2-fpm.service"
        self.call("--update",code=5)
        self.assertEqual(digest_tree(self.m.web), before)
        self.assertEqual(self.running, running)
        self.assertFalse(self.m.pending.exists())
        self.assertFalse(self.m.record.exists())
        self.assertEqual(self.m.inventory()["version"],"3.9.1")

    def test_pre_telephony_installation_supplies_only_missing_additions(self):
        app = self.legacy()
        app.write_text(app.read_text().replace("3.9.1", "3.6"))
        for filename in self.up.WEB_FILES[3:]:
            (self.m.web / filename).unlink()
        original = digest_tree(self.root)
        self.call("--pruefen")
        self.assertEqual(digest_tree(self.root), original)
        self.plan("update")
        self.call("--pruefen")
        self.call("--update")
        self.assert_status("app")
        self.assertIn("TestApp", app.read_text())
        self.assertTrue(all((self.m.web / file).is_file() for file in self.up.WEB_FILES))

    def test_interrupted_transaction_recovery(self):
        app = self.legacy()
        self.m.before = self.m.inventory()
        self.m.begin([("web/telepraxis-app.php",app)], ["php8.2-fpm.service"])
        self.running.remove("php8.2-fpm.service")
        app.write_text("interrupted")
        self.m.in_transaction = False
        for flag in ("--status","--pruefen"):
            self.call(flag,code=4)
            self.assertEqual(app.read_text(), "interrupted")
        self.call("--update",code=5)
        self.assertEqual(self.m.inventory(),self.m.before)
        self.assertIn("php8.2-fpm.service", self.running)
        self.call("--update")
        self.assert_status("app")

    def test_broken_backup_blocks_resume(self):
        app = self.legacy()
        self.m.before = self.m.inventory()
        self.m.begin([("web/telepraxis-app.php",app)])
        self.m.in_transaction = False
        next(self.m.backups.glob("*/web/telepraxis-app.php")).write_text("broken")
        self.call("--update",code=6)
        self.assertTrue(self.m.pending.exists())

    def test_unknown_channel_version_does_not_invent_release(self):
        home = self.m.srv / "praxis"
        (home/".ssh").mkdir(parents=True)
        (home/"inbox").mkdir()
        (home/".ssh/authorized_keys").write_text("synthetic")
        out,err = self.call("--status",code=3)
        self.assertFalse(out)
        self.assertIn("Version",err)

    def test_channel_extension_and_update(self):
        self.m.web.mkdir()
        (self.root/"run/php").mkdir(parents=True)
        key = self.root/"key"
        subprocess.run(["ssh-keygen","-q","-t","ed25519","-N","","-f",key], check=True)
        self.inputs = (self.root/"key.pub").read_text()
        self.call("--alt-kanal","--ssh-only","--user","praxis")
        self.assert_status("kanal")
        auth = self.m.srv / "praxis/.ssh/authorized_keys"
        original = auth.read_bytes()
        self.call("--update")
        self.inputs = subprocess.run(["openssl", "genrsa","2048"],capture_output=True,check=True).stdout
        self.inputs = subprocess.run(["openssl","rsa","-pubout"],input=self.inputs,capture_output=True,check=True).stdout.decode()+"A\n"
        self.call("--konfigurieren","--rollenplan","formular","--praxis","praxis")
        self.assert_status("formular")
        self.assertEqual(original,auth.read_bytes())
        pages = self.m.form_files("praxis")
        before = [p.read_bytes() for p in pages]
        self.call("--konfigurieren","--rollenplan","kanal","--praxis","praxis",answers=["nein"],code=2)
        self.assertEqual(before,[p.read_bytes() for p in pages])
        self.call("--update")
        self.assertEqual(before,[p.read_bytes() for p in pages])
        self.assert_status("formular")
        self.plan("konfigurieren","kanal")
        self.call("--pruefen",code=3)
        self.assertEqual(before,[p.read_bytes() for p in pages])
        del os.environ["KIENZLE_PLAN"]
        self.call("--konfigurieren","--rollenplan","kanal","--praxis","praxis",answers=["ja"])
        self.assert_status("kanal")
        self.assertEqual(original,auth.read_bytes())
        self.assertTrue(all(not p.exists() for p in pages))

    def test_refuse_downgrade_and_mismatched_configuration(self):
        app = self.legacy()
        self.call("--konfigurieren","--rollenplan","app-abholer","--praxis","praxis",code=3)
        app.write_text(app.read_text().replace("3.9.1", api.VERSION + ".1"))
        before = digest_tree(self.root)
        self.call("--update",code=3)
        self.assertEqual(before,digest_tree(self.root))

    def test_incomplete_or_ambiguous_live_status_is_not_success(self):
        app = self.legacy()
        app.write_text(app.read_text() + "\nconst TELEPRAXIS_APP_VERSION = '1.0';\n")
        self.call("--status",code=3)
        self.assertFalse(self.m.record.exists())

    def test_config_preserves_workplace_mapping(self):
        self.legacy()
        self.m.telephony.parent.mkdir(parents=True)
        saved = "<?php return ['pbx_id'=>'demo', 'workplace_mode'=>'selected'];"
        self.m.telephony.write_text(saved)
        self.call("--update")
        self.assertEqual(self.m.telephony.read_text(), saved)
        self.assertNotIn("pbx_id", self.m.record.read_text())

    def test_busy_pbx_prevents_change_even_with_timer_paused(self):
        self.legacy()
        self.running.clear()
        ctl = self.root/"run/asterisk/asterisk.ctl"
        ctl.parent.mkdir(parents=True)
        ctl.touch()
        tool = self.root/"tools/asterisk"
        tool.write_text("#!/bin/sh\necho '2 active channels'\n")
        tool.chmod(0o755)
        before = digest_tree(self.root)
        self.call("--update",code=4)
        self.assertEqual(before,digest_tree(self.root))

    def test_plan_rejects_mismatch_and_unexpected_arguments(self):
        path = self.plan("installieren","app")
        data = json.loads(path.read_text())
        for change in (dict(version="3.9.1"),dict(praxis="root"),dict(rollenplan="fax"),dict(aktion="update")):
            path.write_text(json.dumps(dict(data,schritte=[dict(data["schritte"][0], **change)])))
            self.call("--pruefen",code=3)
        self.assertFalse(self.m.record.exists())


if __name__ == "__main__":
    unittest.main()
