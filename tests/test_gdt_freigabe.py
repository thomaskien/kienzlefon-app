"""T2med 1.8.2 PHP helpers, private test files, simulated Samba and systemd."""
import configparser
import importlib.util
import os
from pathlib import Path
import shutil
import stat
import tempfile
import unittest
from unittest import mock

ROOT = Path(__file__).resolve().parents[1]
MW = Path(os.environ.get("T2MED_TEST_ROOT", ROOT.parent / "T2med-asterisk"))
spec = importlib.util.spec_from_file_location("gdt", ROOT / "scripts/gdt_freigabe.py")
gdt = importlib.util.module_from_spec(spec)
spec.loader.exec_module(gdt)
PHP = shutil.which("php")
ORIGINAL = "[global]\n    map to guest = Bad User\n    server role = auto\n\n[Fax]\n    path = /srv/fax\n    read only = yes\n"
LINK = "    include = " + gdt.INCLUDE + "\n"
LINKED = ORIGINAL.replace("[Fax]", LINK + "[Fax]")


@unittest.skipUnless(PHP and (MW / "vendor/autoload.php").is_file(), "Lokale T2med-Testquelle mit PHP erforderlich")
class Shares(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name).resolve()
        self.base = self.root / "srv/kienzlefon-GDT"
        self.base.mkdir(parents=True)
        self.main = self.root / "etc/samba/smb.conf"
        self.main.parent.mkdir(parents=True)
        self.main.write_text(ORIGINAL)
        self.main.chmod(0o640)
        self.include = self.root / gdt.INCLUDE[1:]
        (self.root / "run").mkdir()
        app = self.root / "opt/kienzlefon-t2med"
        self.installer = app / "installer"
        self.installer.mkdir(parents=True)
        (app / ".kienzlefon-installed").touch()
        for file in ("configure.php", "samba.php"):
            shutil.copyfile(MW / "installer" / file, self.installer / file)
        (app / "vendor").symlink_to(MW / "vendor", target_is_directory=True)
        self.config = self.root / "etc/kienzlefon-t2med/config.toml"
        self.config.parent.mkdir()
        shutil.copyfile(MW / "config.example.toml", self.config)
        self.calls = []
        self.failure = ""
        self.has_server = True
        self.original_run = gdt.run
        self.patch = self.enterContext(mock.patch.object(gdt, "run", side_effect=self.simulate))
        self.enterContext(mock.patch.object(gdt, "PHP", PHP))
        self.enterContext(mock.patch.object(gdt.shutil, "which", side_effect=lambda name: name != "smbd" or self.has_server))
        self.managed, _ = self.original_run(PHP, "-r", r'require $argv[1]; echo Kienzlefon\Installer\Samba\managedShare("/srv/kienzlefon-GDT");',
                                            self.installer / "samba.php", reason="T2med-Testvorlage")

    def simulate(self, *args, **kwargs):
        self.calls.append(args)
        if args[0] == PHP:
            return self.original_run(*args, **kwargs)
        if args[0] == "runuser":
            self.assertEqual(args[1:4], ("-u", gdt.SERVICE, "--"))
            if args[4] == PHP:
                return self.original_run(*args[4:], **kwargs)
            if args[4] == "mkdir":
                args[-1].mkdir(mode=0o770)
            else:
                self.assertEqual(args[4], "test")
                self.assertTrue(args[-1].is_dir())
                if self.failure == "rights":
                    raise gdt.GdtError(kwargs["reason"])
        elif args[0] == "testparm":
            source = args[-1]
            text = source.read_text()
            parser = configparser.ConfigParser(interpolation=None)
            parser.read_string(text)
            include = parser.get("global", "include", fallback=None)
            if include:
                file = self.include if include == gdt.INCLUDE else Path(include)
                self.assertTrue(file.is_relative_to(self.root))
                if file.exists():
                    text += file.read_text()
                    parser.read_string(file.read_text())
            if len(args) == 3:
                if self.failure == "foreign" and source != self.main:
                    text = text.replace("/srv/fax", "/srv/other")
                if self.failure == "parallel" and source != self.main:
                    self.main.write_text(ORIGINAL + "# concurrent edit\n")
                # testparm dumps effective settings, omitting comments.
                output = "\n".join(line for line in text.splitlines() if not line.lstrip().startswith(("#", ";")))
                return output, "Server role: ROLE_STANDALONE\n"
            key = args[-2].split("=", 1)[1]
            return parser.get(gdt.SHARE if len(args) == 5 else "global", key, fallback=""), ""
        elif args[0] == "systemctl":
            if args[1] == self.failure:
                self.failure = ""
                raise gdt.GdtError(kwargs["reason"])
        elif args[0] == "apt-get":
            self.main.write_text(ORIGINAL)
            self.has_server = True
        elif args[0] == "smbclient":
            if self.failure == "connect":
                raise gdt.GdtError(kwargs["reason"])
            self.assertTrue(self.include.is_file())
            self.assertIn(LINK, self.main.read_text())
        else:
            self.fail(f"unexpected {args[0]}")
        return "", ""

    def check(self, repair=True):
        return gdt.ensure(self.root, repair)

    def test_missing_include_directive_preserves_other_shares_and_data(self):
        self.include.write_text(self.managed)
        target = self.base / "empfang-1"
        target.mkdir()
        original = target / "AUFRUFi.gdt"
        original.write_bytes(b"synthetic")
        self.assertIn("Reparatur", self.check(False))
        self.assertEqual(list((self.root / "run").iterdir()), [])
        self.assertEqual(self.main.read_text(), ORIGINAL)
        self.assertIn("wiederhergestellt", self.check())
        self.assertEqual(self.main.read_text(), LINKED)
        self.assertEqual(stat.S_IMODE(self.main.stat().st_mode), 0o640)
        self.assertEqual(original.read_bytes(), b"synthetic")
        self.check()
        self.assertEqual(self.calls.count(("systemctl", "reload", "smbd.service")), 1)

    def test_missing_managed_file_and_target(self):
        self.main.write_text(LINKED)
        self.check()
        self.assertEqual(self.main.read_text(), LINKED)
        self.assertEqual(self.include.read_text(), self.managed)
        self.assertTrue((self.base / "empfang-1").is_dir())

    def test_create_both_and_root(self):
        self.base.rmdir()
        service = mock.Mock(pw_uid=999, pw_gid=999)
        with mock.patch.object(gdt.pwd, "getpwnam", return_value=service), mock.patch.object(os, "fchown"):
            self.check()
        self.assertEqual(self.main.read_text(), LINKED)
        self.assertEqual(self.include.read_text(), self.managed)
        self.assertEqual(stat.S_IMODE(self.base.stat().st_mode), 0o770)
        self.assertTrue((self.base / "empfang-1").is_dir())
        self.assertIn("SMB-Verbindung geprüft", self.check(False))

    def test_share_even_before_first_target(self):
        source = self.config.read_text()
        self.config.write_text(source[:source.index("[clients.empfang-1]")] + "[clients]\n" + source[source.index("[patients]"):])
        self.assertIn("0 Ziele", self.check())
        self.assertEqual(self.include.read_text(), self.managed)
        self.assertFalse(any(self.base.iterdir()))

    def test_custom_path_and_leading_zeroes(self):
        self.config.write_text(self.config.read_text().replace("/srv/kienzlefon-GDT", "/srv/Praxis")
                               .replace('directory = "empfang-1"', 'directory = "003"'))
        dest = self.base.parent / "Praxis"
        dest.mkdir()
        self.check()
        self.assertTrue((dest / "003").is_dir())
        self.assertIn("path = /srv/Praxis", self.include.read_text())
        self.assertFalse(any(self.base.iterdir()))

    def test_fresh_samba_only_during_write(self):
        self.main.unlink()
        self.has_server = False
        self.assertIn("Samba fehlt", self.check(False))
        self.assertFalse(self.main.exists())
        self.check()
        self.assertEqual(self.main.read_text(), LINKED)
        self.assertEqual(sum(cmd[0] == "apt-get" for cmd in self.calls), 1)

    def test_failure_restores_prior_state(self):
        for fault in ("reload", "connect", "rights", "foreign"):
            self.failure = fault
            with self.subTest(fault=fault), self.assertRaises(gdt.GdtError):
                self.check()
            self.assertEqual(self.main.read_text(), ORIGINAL)
            self.assertFalse(self.include.exists())

    def test_inactive_enabled_service_is_started_only_during_repair(self):
        self.failure = "is-active"
        self.assertIn("gestoppt", self.check(False))
        self.assertNotIn(("systemctl", "start", "smbd.service"), self.calls)
        self.failure = "is-active"
        self.check()
        self.assertIn(("systemctl", "start", "smbd.service"), self.calls)

    def test_parallel_edit_is_preserved(self):
        self.failure = "parallel"
        with self.assertRaises(gdt.GdtError):
            self.check()
        self.assertIn("concurrent edit", self.main.read_text())
        self.assertFalse(self.include.exists())

    def test_unreachable_share_is_reported_then_rechecked(self):
        self.check()
        self.calls.clear()
        self.failure = "connect"
        self.assertIn("fehlgeschlagen", self.check(False))
        self.assertNotIn(("systemctl", "reload", "smbd.service"), self.calls)
        with self.assertRaises(gdt.GdtError):
            self.check()
        self.assertIn(("systemctl", "reload", "smbd.service"), self.calls)
        self.assertEqual(self.include.read_text(), self.managed)

    def test_incompatible_samba_never_changes_global_options(self):
        for source in (ORIGINAL.replace("Bad User", "Never"), ORIGINAL.replace("auto", "member server")):
            self.main.write_text(source)
            with self.assertRaises(gdt.GdtError):
                self.check()
            self.assertEqual(self.main.read_text(), source)
            self.assertFalse(self.include.exists())

    def test_conflicts_and_symlinks_are_never_overwritten(self):
        for extra in ("[kienzlefon-GDT]\n    path = /other\n", ""):
            self.main.write_text(ORIGINAL + extra)
            if not extra:
                self.include.write_text("foreign")
            with self.assertRaises(gdt.GdtError):
                self.check()
            self.assertEqual(self.main.read_text(), ORIGINAL + extra)
        self.assertEqual(self.include.read_text(), "foreign")
        self.include.unlink()
        (self.base / "empfang-1").symlink_to(self.root)
        with self.assertRaises(gdt.GdtError):
            self.check()
        self.assertFalse(self.include.exists())

    def test_exclusion_and_no_local_middleware(self):
        with gdt.locks(self.root, True), self.assertRaises(gdt.GdtError):
            self.check()
        (self.installer.parent / ".kienzlefon-installed").unlink()
        with self.assertRaises(gdt.GdtError):
            self.check()
        self.installer.parent.rename(self.root / "other")
        self.assertIn("Keine lokale", self.check())
        self.assertEqual(self.calls, [])
