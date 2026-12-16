"""Echte PHP-Queue im temporären Praxisordner, simuliertes systemd, kein SMS-Versand."""
import contextlib
import importlib.util
import io
import json
import os
from pathlib import Path
import shutil
import sqlite3
import subprocess
import tempfile
import time
import unittest
from unittest import mock

from test_app_update import load_updater
from test_modul_1 import REAL_MODULE, ROOT, api

spec = importlib.util.spec_from_file_location("sms_dienst", ROOT / "scripts/sms_dienst.py")
sms = importlib.util.module_from_spec(spec)
spec.loader.exec_module(sms)


class SmsDienstTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name).resolve()
        self.up = load_updater()
        self.m = REAL_MODULE(self.up, self.root)
        self.m.before = api.status(api.VERSION, "praxis", {"app"})
        self.s = sms.Service(self.m)
        self.cfg = self.s.config
        self.db = self.cfg.with_name("sms-queue.sqlite")
        for folder in (self.cfg.parent, self.m.web, self.m.units, self.s.folder.parent):
            folder.mkdir(parents=True, mode=0o755)
        self.cfg.parent.chmod(0o2770)
        self.save({"default_provider": "fritz", "queue": {"delivery_provider": "fritz"},
                   "keep": {"untouched": True}, "fritzbox": {"host": "router.invalid",
                   "username": "dummy", "password": "do-not-print"}})
        for file in ("sms-config.php", "telepraxis-sms.php", "telepraxis-sms-queue.php"):
            (self.m.web / file).write_text((ROOT / file).read_text().replace(
                "'sms-credentials.json'", repr(str(self.cfg))))
        self.active = self.enabled = False
        self.up.command_systemctl = self.systemctl
        self.up.manual_worker_running = lambda path: False
        self.events = []
        self.s.account = mock.Mock(return_value=os.getgid())
        self.stack = contextlib.ExitStack()
        self.addCleanup(self.stack.close)
        original = subprocess.run

        def local(cmd, *args, **kwargs):
            if cmd[0] == "runuser":
                target = list(cmd[cmd.index("--") + 1:])
                if cmd[2] == "www-data":
                    if os.geteuid() == 0:
                        state = sms.web_settings(*target[3:])
                        return subprocess.CompletedProcess(cmd, 0, json.dumps(state).encode())
                else:
                    self.assertEqual(cmd[2:7], ["telepraxis-sms", "-g", "telepraxis-sms", "-G", "tp-praxis"])
                    self.assertEqual(target[-1], "--init")
                    target[0] = shutil.which("php")
                cmd = target
            self.assertNotIn(cmd[0], ("systemctl", "useradd", "usermod"))
            return original(cmd, *args, **kwargs)
        self.stack.enter_context(mock.patch.object(subprocess, "run", side_effect=local))
        self.output = self.stack.enter_context(contextlib.redirect_stdout(io.StringIO()))

    def save(self, data):
        self.cfg.write_text(json.dumps(data))
        self.cfg.chmod(0o660)

    def tearDown(self):
        for private in ("do-not-print", "Testinhalt", "0123456789"):
            self.assertNotIn(private, self.output.getvalue())

    def systemctl(self, args, allowed=(0,)):
        command = args[0]
        if command == "show":
            property_name = args[1].split("=")[-1]
            result = {"LoadState": "loaded" if self.s.unit.exists() else "not-found",
                      "FragmentPath": str(self.s.unit), "DropInPaths": "",
                      "ActiveState": "active" if self.active else "inactive"}[property_name]
        elif command == "is-enabled":
            result = "enabled" if self.enabled else "disabled"
        else:
            result = ""
            self.events.append(command)
            if command == "start":
                self.active = True
                self.php('tp_sms_queue_heartbeat($s, true);')
            elif command == "enable":
                self.enabled = True
            elif command == "disable":
                self.assertIn("--now", args)
                self.enabled = self.active = False
            else:
                self.assertEqual(command, "daemon-reload")
        return subprocess.CompletedProcess(args, 0, result)

    def php(self, body):
        prefix = """define('TELEPRAXIS_APP',true);
            require 'telepraxis-sms.php'; require 'telepraxis-sms-queue.php';
            $s=tp_sms_load_settings();"""
        subprocess.run(["php", "-r", prefix + body], check=True, cwd=self.m.web,
                       capture_output=True, timeout=10)

    def enqueue(self, number=7):
        data = json.loads(self.cfg.read_bytes())
        data["queue"]["database_path"] = str(self.db)
        self.save(data)
        self.php(f"""for($i=0;$i<{number};$i++)
            tp_sms_queue_enqueue($s, '0123456789', 'Testinhalt');""")

    def snapshot(self):
        with contextlib.closing(sqlite3.connect(self.db.as_uri() + "?mode=ro", uri=True)) as cx:
            return (cx.execute("select route from sms_queue_runtime").fetchone(),
                    cx.execute("select id,request_id,status from sms_queue order by enqueue_order").fetchall())

    def choose(self, *inputs):
        with mock.patch("builtins.input", side_effect=inputs) as prompts:
            self.s.menu(api.answer, api.confirm)
        return prompts.call_args_list

    def test_existing_seven_wait_until_explicit_consent(self):
        self.enqueue()
        before = self.snapshot()
        self.assertEqual(len(before[1]), 7)
        for decline in ("n", "", EOFError):
            with self.assertRaises(api.Problem):
                self.choose("1", decline)
            self.assertFalse(self.events)
            self.s.account.assert_not_called()
        self.choose("4")
        self.choose("4")
        self.assertNotIn("start", self.events)
        self.assertFalse(self.enabled)
        self.assertEqual(before, self.snapshot())
        status = subprocess.run(["php", self.s.folder / sms.WORKER, "--config", self.cfg, "--status"],
                                check=True, capture_output=True, text=True)
        self.assertIn("pending: 7", status.stdout)
        self.output.write(status.stdout + status.stderr)
        prompts = self.choose("1", "ja")
        self.assertIn("7 wartende SMS", prompts[-1].args[0])
        self.assertEqual(self.events.count("start"), 1)
        self.assertEqual(self.s.state(), (True, True))
        self.assertEqual(before, self.snapshot())
        self.assertEqual(self.s.read()["pending"], 7)
        self.assertEqual(self.s.read()["mode"], "queue")
        self.choose("2", "ja")
        self.assertEqual(self.s.state(), (False, False))
        self.assertEqual(self.snapshot(), before)

    def test_fresh_setup_preserves_settings_and_uses_shared_files(self):
        previous = json.loads(self.cfg.read_bytes())
        group_mode = self.cfg.parent.stat().st_mode
        self.choose("3")
        self.assertFalse(self.events or self.db.exists())
        self.choose("1")
        self.assertTrue(self.db.is_file())
        self.assertEqual(self.db.stat().st_mode & 0o777, 0o660)
        self.assertEqual(self.cfg.stat().st_mode & 0o777, 0o660)
        self.assertEqual(self.cfg.parent.stat().st_mode, group_mode)
        previous["queue"]["database_path"] = str(self.db)
        previous["default_provider"] = "queue"
        self.assertEqual(json.loads(self.cfg.read_bytes()), previous)
        unit = self.s.unit.read_text()
        self.assertIn("User=telepraxis-sms", unit)
        self.assertIn("SupplementaryGroups=tp-praxis", unit)
        self.assertIn("ReadWritePaths=" + str(self.cfg.parent), unit)
        self.assertIn("--config " + str(self.cfg), unit)
        self.assertNotIn("do-not-print", unit)
        self.assertEqual(set(self.up.WORKER_FILES), {p.name for p in self.s.folder.iterdir()})
        self.assertEqual(self.s.state(), (True, True))
        self.choose("3")
        self.assertIn("SMS-API bereit", self.output.getvalue())
        with self.assertRaises(api.Problem):
            self.choose("2", "n")
        self.assertTrue(self.active and self.enabled)
        self.choose("2", "ja")
        self.assertFalse(self.enabled or self.active)

    def test_real_idle_worker_reads_same_queue_without_test_sms(self):
        # Empty database, no receive mode. Only the service manager is simulated.
        self.choose("4")
        self.assertEqual(self.snapshot()[1], [])
        real_settings = self.s.read()
        with subprocess.Popen(["php", self.s.folder / sms.WORKER, "--config", self.cfg],
                              cwd=self.s.folder, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as proc:
            try:
                self.active = True
                self.s.ready(real_settings, int(time.time()) - 1)
                self.assertEqual(self.s.read()["ready"], ["fritz"])
                self.assertEqual(self.snapshot()[1], [])
            finally:
                proc.terminate()
                proc.wait(timeout=6)

    def test_account_creation_and_supplementary_group_check(self):
        from types import SimpleNamespace
        service_user = SimpleNamespace(pw_uid=999, pw_gid=995, pw_shell="/usr/sbin/nologin")
        group = SimpleNamespace(gr_gid=123)
        stat_info = SimpleNamespace(st_gid=123, st_mode=0o2770)
        with mock.patch.object(sms.pwd, "getpwnam", side_effect=[KeyError(), service_user]), \
                mock.patch.object(sms.grp, "getgrnam", return_value=group), \
                mock.patch.object(sms.grp, "getgrgid", return_value=SimpleNamespace(gr_gid=995, gr_name=sms.ACCOUNT)), \
                mock.patch.object(sms.subprocess, "run", return_value=subprocess.CompletedProcess([], 0)) as run, \
                mock.patch.object(Path, "stat", return_value=stat_info):
            self.assertEqual(sms.Service.account(self.s), 123)
            self.assertIn("--no-create-home", run.call_args.args[0])
            self.assertIn("/usr/sbin/nologin", run.call_args.args[0])

    def test_not_configured_can_initialize_but_never_start(self):
        self.save({})
        self.choose("4")
        self.assertTrue(self.db.is_file())
        with self.assertRaisesRegex(sms.SmsError, "Zugangsdaten"):
            self.choose("1")
        self.assertNotIn("start", self.events)
        self.assertNotIn("default_provider", json.loads(self.cfg.read_bytes()))

    def test_seven_provider_without_queue_path(self):
        self.save({"default_provider":"seven","seven":{"api_key":"do-not-print"}})
        self.choose("1")
        self.assertEqual(self.s.read()["provider"], "seven")
        self.assertTrue(self.enabled)

    def test_changed_queue_blocks_activation(self):
        self.enqueue()
        init = self.s.initialize
        def added():
            init()
            self.php("tp_sms_queue_enqueue($s, '0123456789', 'Testinhalt');")
        self.s.initialize = added
        with self.assertRaisesRegex(sms.SmsError, "geändert"):
            self.choose("1", "j")
        self.assertNotIn("start", self.events)
        self.assertEqual(self.s.read()["pending"], 8)

    def test_missing_heartbeat_stops_service_and_keeps_direct_provider(self):
        with mock.patch.object(self.s, "ready", side_effect=sms.SmsError("Bereitschaft")):
            with self.assertRaisesRegex(sms.SmsError, "Bereitschaft"):
                self.choose("1")
        self.assertEqual(self.events[-1], "disable")
        self.assertEqual(self.s.state(), (False, False))
        self.assertEqual(self.s.read()["mode"], "fritz")

    def test_stale_heartbeat_never_ready(self):
        self.enqueue()
        self.php("tp_sms_queue_heartbeat($s,true);")
        with contextlib.closing(sqlite3.connect(self.db)) as cx:
            cx.execute("update sms_queue_runtime set heartbeat=?", (int(time.time()) - 100,))
            cx.commit()
        self.assertEqual(self.s.read()["ready"], [])

    def test_own_unit_symlinks_invalid_config_and_ambiguous_jobs_fail_closed(self):
        self.s.unit.write_text("custom")
        with self.assertRaisesRegex(sms.SmsError, "Eigene"):
            self.choose("1")
        self.s.unit.unlink()
        self.db.symlink_to(self.cfg)
        with self.assertRaises(sms.SmsError):
            self.choose("1")
        self.db.unlink()
        self.enqueue()
        with contextlib.closing(sqlite3.connect(self.db)) as cx:
            cx.execute("update sms_queue set status='sending'")
            cx.commit()
        with self.assertRaisesRegex(sms.SmsError, "Ungeklärter"):
            self.choose("1")
        self.cfg.write_text("{")
        with self.assertRaises(sms.SmsError):
            self.choose("1")
        self.assertFalse(self.events)


if __name__ == "__main__":
    unittest.main()
