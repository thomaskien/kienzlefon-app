"""Round-trip checks for the coupled App proxy, using synthetic local services."""
import http.cookiejar
import json
import os
from pathlib import Path
import secrets
import shutil
import socket
import subprocess
import tempfile
import threading
import time
import unittest
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.error import HTTPError
from urllib.request import Request, build_opener, HTTPCookieProcessor

ROOT = Path(__file__).resolve().parents[1]


@unittest.skipUnless(shutil.which("php"), "PHP required")
class PairedRoutingTest(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.stage = Path(tmp.name)
        self.token = secrets.token_hex(32)
        (self.stage / "token").write_text(self.token)
        (self.stage / "token").chmod(0o600)
        self.desk_token = secrets.token_hex(32)
        (self.stage / "token.workplace").write_text(self.desk_token)
        (self.stage / "token.workplace").chmod(0o600)
        self.station = "empfang-1"
        self.practice = []
        self.overviews = []
        self.caps = dict(call_control_version=2, directory_available=True,
                         workplace_bound=True, desk_available=True, reason_code=None)
        self.caps_status = 200
        self.number = "201"
        self.scope = dict(schema_version=1, pbx_id="praxis-a", remote_enabled=True, mode="all", client_ids=[])
        self.scope_status = 200
        self.calls = []
        self.jobs = {}
        fixtures = json.loads((ROOT / "docs/telefonie-v1/fixtures.json").read_text())["fixtures"]
        self.fixture = {item["name"]: item["body"] for item in fixtures}
        test = self

        class Middleware(BaseHTTPRequestHandler):
            def log_message(self, *args):
                pass

            def reply(self, code, data):
                self.send_response(code)
                self.end_headers()
                self.wfile.write(json.dumps(data).encode())

            def do_GET(self):
                if self.headers.get("Authorization") != "Bearer " + test.token:
                    return self.reply(401, {})
                if self.path.endswith("/workplaces"):
                    return self.reply(test.scope_status, test.scope)
                if self.path.endswith("/overview"):
                    test.overviews.append(dict(self.headers))
                    return self.reply(200, test.fixture["overview-current"])
                test.calls.append(("GET", dict(self.headers), self.path))
                job = test.jobs.get(self.path.rsplit("/", 1)[-1])
                self.reply(200, dict(request=job, error=None))

            def do_POST(self):
                data = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
                if self.path.startswith("/api/v1/practice/"):
                    if self.headers.get("Authorization") != "Bearer " + test.desk_token:
                        return self.reply(401, {})
                    action = self.path.rsplit("/", 1)[-1]
                    test.practice.append((action, dict(self.headers), data))
                    if action == "capabilities":
                        return self.reply(test.caps_status, test.caps)
                    if action == "desk":
                        return self.reply(200, dict(call_control_version=2, available=True, client_id=self.headers["X-Kienzlefon-Workplace"],
                                          extension=test.number, calls=[], extensions=[dict(id=test.number, own_phone=True)]))
                    return self.reply(200, dict(state="accepted", request_id=data["request_id"]))
                test.calls.append(("POST", dict(self.headers), self.path))
                job = dict(test.fixture["request-accepted"]["request"], **data)
                test.jobs[data["request_id"]] = job
                self.reply(202, dict(request=job, error=None))

        middleware = ThreadingHTTPServer(("127.0.0.1", 0), Middleware)
        self.addCleanup(middleware.server_close)
        thread = threading.Thread(target=middleware.serve_forever, daemon=True)
        thread.start()
        self.addCleanup(thread.join, 3)
        self.addCleanup(middleware.shutdown)
        self.config = dict(enabled=True, middleware_url=f"http://127.0.0.1:{middleware.server_port}",
                           token_file=str(self.stage / "token"), data_dir=str(self.stage), pbx_id="praxis-a", clients=[])
        self.write_config()
        with socket.socket() as port:
            port.bind(("127.0.0.1", 0))
            host = f"127.0.0.1:{port.getsockname()[1]}"
        self.url = "http://" + host
        self.browser = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()))
        server = subprocess.Popen(["php", "-d", f"session.save_path={self.stage}", "-d", "opcache.enable_cli=0",
                                   "-S", host, "-t", str(ROOT)],
                                  env={**os.environ, "KIENZLEFON_WORKPLACE_ID":"empfang-1",
                                       "KIENZLEFON_TELEPHONY_CONFIG":str(self.stage / "config.php")},
                                  stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        self.addCleanup(server.wait, 4)
        self.addCleanup(server.terminate)
        for _ in range(100):
            try:
                self.csrf = self.api("bootstrap")[1]["csrf_token"]
                break
            except OSError:
                time.sleep(0.03)
        else:
            self.fail("PHP-Testserver nicht bereit")

    def write_config(self):
        data = json.dumps(self.config).replace("'", "\\'")
        (self.stage / "config.php").write_text(
            f"<?php $_SERVER['KIENZLEFON_WORKPLACE_ID']='{self.station}'; return json_decode('{data}',true);")

    def api(self, action, command=None):
        headers = {}
        payload = None
        if command is not None:
            payload = json.dumps(command).encode()
            headers = {"Origin": self.url, "Content-Type": "application/json", "X-Kienzlefon-CSRF": self.csrf}
        headers.update({"X-Kienzlefon-Workplace":"forged", "X-Kienzlefon-Pbx-Id":"forged", "Authorization":"Bearer forged"})
        req = Request(self.url + "/telepraxis-telephony.php?action=" + action, data=payload, headers=headers)
        try:
            with self.browser.open(req, timeout=3) as res:
                return res.status, json.load(res)
        except HTTPError as error:
            with error:
                return error.code, json.load(error)

    def test_directory_without_binding_uses_only_base_access(self):
        self.caps.update(workplace_bound=False, desk_available=False, reason_code="workplace_unassigned")
        for self.station, pbx in [("", "praxis-a"), ("empfang-1", ""), ("empfang-1", "invalid value")]:
            self.config["pbx_id"] = pbx
            self.write_config()
            self.assertEqual(self.api("status&client_id=forged")[0], 200)
            self.assertEqual(self.api("capabilities", {"client_id":"forged","pbx_id":"forged"}),
                             (200, dict(self.caps, client_id=None)))
            self.assertEqual(self.api("desk", {"client_id":"empfang-1"})[0], 403)
        self.assertEqual(len(self.overviews), 3)
        for action, headers, body in self.practice:
            self.assertEqual(action, "capabilities")
            self.assertEqual(body, {"abfrage":"telefonie"})
        for headers in self.overviews + [h for _,h,_ in self.practice]:
            self.assertNotIn("X-Kienzlefon-Workplace", headers)
            self.assertNotIn("X-Kienzlefon-Pbx-Id", headers)

    def test_directory_pin_survives_reload_and_new_session(self):
        self.caps = dict(call_control_version=2, phone_selection="directory", phone_bound=False,
                         directory_available=True, desk_available=False, reason_code="phone_unselected",
                         permissions=["read","dial","transfer"], extension=None,
                         gdt_available=False, gdt_reason_code="gdt_unassigned")
        cap = self.api("capabilities", {"phone_extension":"987","client_id":"empfang-1"})[1]
        self.assertEqual(cap["phone_selection"],"directory")
        self.assertIsNone(cap["extension"])
        self.assertNotIn("client_id",cap)
        self.assertFalse(self.overviews)
        self.assertNotIn("X-Kienzlefon-Workplace",self.practice[-1][1])
        self.assertRegex(self.practice[-1][1]["X-Kienzlefon-User"],r"^[a-f0-9]{64}$")
        self.caps = dict(call_control_version=1)
        self.assertEqual(self.api("capabilities", {})[0],503)
        self.browser = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.csrf = self.api("bootstrap")[1]["csrf_token"]
        self.assertEqual(self.api("capabilities", {})[0],503)
        self.assertEqual(self.api("dial",dict(client_id="empfang-1"))[0],409)
        self.assertTrue(all(action=="capabilities" for action,_,_ in self.practice))

    def test_select_directory_number_without_fixed_workplace(self):
        self.station = ""
        self.write_config()
        phone = dict(phone_extension="201", call_control_version=2)
        self.assertEqual(self.api("desk", phone)[0], 409)
        self.assertEqual(self.api("capabilities", dict(phone, client_id="forged"))[1]["client_id"], "201")
        self.assertEqual(self.api("desk", phone)[1]["extension"], "201")
        request = dict(request_id="19eaf4fb-d03b-42da-bb52-d33575c82e6c", number="03055501", patient_number=57)
        self.assertEqual(self.api("patient", dict(request, **phone))[0], 200)
        self.assertEqual(self.practice[-1][2], dict(request, client_id="201"))
        for action, headers, body in self.practice:
            if action == "capabilities" and "X-Kienzlefon-Workplace" not in headers:
                self.assertNotIn("X-Kienzlefon-Pbx-Id",headers)
                self.assertEqual(body, {"abfrage":"telefonie"})
                continue
            self.assertEqual(headers["X-Kienzlefon-Workplace"], "201")
            self.assertEqual(headers["X-Kienzlefon-Pbx-Id"], "praxis-a")
            self.assertNotIn("phone_extension", body)
        self.assertEqual(self.api("capabilities", {"phone_extension":"not-a-number"})[0], 400)
        self.assertEqual(self.api("capabilities", {"phone_extension":"987654"})[0], 409)
        self.assertEqual(self.api("dial", dict(phone, client_id="forged"))[0], 403)
        self.number = "202"
        self.assertEqual(self.api("desk", phone)[0], 403)
        self.assertEqual(self.api("dial", dict(phone, **request))[0], 403)
        self.assertEqual(self.api("patient", dict(phone, **request))[0], 403)
        self.assertEqual([a for a,_,_ in self.practice if a in ("dial","patient")], ["patient"])

    def test_selected_phone_can_override_default_and_preserves_leading_zeroes(self):
        self.config["clients"] = [dict(id="desk", label="Empfang", extension="201")]
        self.write_config()
        routing = self.api("routing-access")
        self.assertEqual(routing, (200, {"client_id": None}))
        self.assertEqual(self.api("capabilities", {"phone_extension":"201"})[1]["client_id"], "desk")
        self.assertEqual(self.api("desk", {"phone_extension":"201"})[1]["client_id"], "desk")
        rows = self.fixture["overview-current"]["extensions"]
        rows.append(dict(rows[0], id="003", label="Hausbesuch"))
        self.number = "003"
        self.assertEqual(self.api("capabilities", {"phone_extension":"003"})[1]["client_id"], "003")
        self.assertEqual(self.api("desk", {"phone_extension":"003"})[1]["extension"], "003")
        self.assertEqual(self.api("capabilities", {"phone_extension":"3"})[0], 409)
        self.assertEqual(self.api("routing-access"), routing)

    def test_paired_phone_201_300_and_revoked_commands(self):
        self.assertEqual(self.api("capabilities", {}), (200, dict(self.caps, client_id=self.station)))
        for self.number in ("201","300"):
            self.assertEqual(self.api("desk", {})[1]["extension"], self.number)
        self.assertEqual(self.api("dial", {"client_id":"forged"})[0], 403)
        payload = dict(request_id="19eaf4fb-d03b-42da-bb52-d33575c82e6c", target_type="internal", target="201")
        self.assertEqual(self.api("dial", dict(payload, source_extension="forged", pbx_id="forged"))[0], 200)
        self.assertEqual(self.practice[-1][2], dict(payload, client_id=self.station))
        for action, headers, body in self.practice:
            if action == "capabilities" and "X-Kienzlefon-Workplace" not in headers:
                self.assertNotIn("X-Kienzlefon-Pbx-Id",headers)
                self.assertEqual(body, {"abfrage":"telefonie"})
                continue
            self.assertEqual(headers["X-Kienzlefon-Workplace"], self.station)
            self.assertEqual(headers["X-Kienzlefon-Pbx-Id"], "praxis-a")
            if action != "capabilities":
                self.assertEqual(body["client_id"], self.station)
        self.practice.clear()
        self.caps.update(workplace_bound=False, desk_available=False, reason_code="workplace_forbidden")
        for action in ("desk","dial","transfer","cancel","complete","patient","call-request","history",
                       "contacts","save-contact","remove-contact"):
            self.assertEqual(self.api(action, payload)[0], 403, action)
        self.assertTrue(all(action == "capabilities" for action,_,_ in self.practice))
        self.assertEqual(self.api("status")[0], 200)
        self.assertEqual(self.api("routing-access")[1]["client_id"], self.station)
        self.config["pbx_id"] = "other"
        self.write_config()
        self.assertEqual(self.api("desk", {})[0], 403)
        self.assertEqual(self.practice[-1][1]["X-Kienzlefon-Pbx-Id"], "other")

    def test_unavailable_malformed_and_ambiguous_never_downgrade(self):
        self.assertEqual(self.api("capabilities", {})[0], 200)
        self.caps.update(desk_available=False, reason_code="desk_unavailable")
        self.assertEqual(self.api("desk", {})[0], 503)
        self.caps.update(directory_available=False, reason_code="directory_unavailable")
        self.assertEqual(self.api("capabilities", {})[1]["directory_available"], False)
        self.assertEqual(self.api("dial", {})[0], 503)
        self.caps["desk_available"] = True
        self.assertEqual(self.api("capabilities", {})[0], 503)
        self.config.pop("pbx_id")
        self.write_config()
        for self.caps_status, self.caps in [(404, {}), (400, {"error":{"code":"unknown_client"}}),
                                            (200, {"call_control_version":1}), (200, {"call_control_version":2})]:
            self.assertGreaterEqual(self.api("dial", {"client_id":"empfang-1"})[0], 400)
        self.assertTrue(all(action == "capabilities" for action,_,_ in self.practice))

    def test_manual_versions_and_no_unconfirmed_legacy_command(self):
        self.config.pop("pbx_id")
        self.write_config()
        self.caps_status, self.caps = 404, {}
        self.assertEqual(self.api("dial", {"client_id":"empfang-1"})[0], 503)
        self.caps_status, self.caps = 400, {"error":{"code":"unknown_client"}}
        self.assertEqual(self.api("dial", {"client_id":"empfang-1"})[0], 503)
        self.assertNotIn("dial", [item[0] for item in self.practice])
        self.caps_status, self.caps = 200, {"call_control_version":1}
        self.assertEqual(self.api("capabilities", {})[1]["call_control_version"], 1)
        self.caps["call_control_version"] = 2
        self.assertIsNone(self.api("capabilities", {})[1]["client_id"])
        self.config["pbx_id"] = "praxis-a"
        self.write_config()
        self.assertEqual(self.api("desk", {})[1]["extension"], "201")

    def test_scope_and_command_follow_the_same_station(self):
        self.scope.update(mode="selected", client_ids=["empfang-1"])
        self.assertEqual(self.api("routing-access"), (200, {"client_id": "empfang-1"}))
        command = dict(self.fixture["routing-command"], client_id="empfang-1", extension="203")
        self.assertEqual(self.api("routing", command)[0], 202)
        request = "request&request_id=" + command["request_id"]
        self.assertEqual(self.api(request)[1]["request"]["client_id"], "empfang-1")
        self.assertEqual([method for method, _, _ in self.calls], ["POST", "GET"])
        for _, headers, _ in self.calls:
            self.assertEqual(headers["X-Kienzlefon-Pbx-Id"], "praxis-a")
            self.assertEqual(headers["X-Kienzlefon-Workplace"], "empfang-1")
        self.scope["client_ids"] = []
        self.assertIsNone(self.api("routing-access")[1]["client_id"])
        self.assertEqual(self.api(request)[0], 403)
        self.assertEqual(self.api("routing", command)[0], 403)
        self.assertEqual(len(self.calls), 2)

    def test_local_and_remote_restrictions_and_disconnected_scope(self):
        command = dict(self.fixture["routing-command"], client_id="empfang-1")
        self.config["workplace_mode"] = "selected"
        self.write_config()
        self.assertIsNone(self.api("routing-access")[1]["client_id"])
        self.assertEqual(self.api("routing", command)[0], 403)
        self.config["workplace_mode"] = "fon"
        self.write_config()
        self.scope["remote_enabled"] = False
        self.assertIsNone(self.api("routing-access")[1]["client_id"])
        self.scope["remote_enabled"] = True
        self.assertEqual(self.api("routing", dict(command, client_id="anderer-platz"))[0], 403)
        self.scope["pbx_id"] = "andere-praxis"
        self.assertEqual(self.api("routing-access")[0], 503)
        self.scope_status = 503
        self.assertEqual(self.api("routing", command)[0], 503)
        self.assertEqual(self.api("status")[0], 200)
        self.assertFalse(self.calls)
