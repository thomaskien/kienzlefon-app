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
        self.routing_headers = []
        self.commands = []
        self.scope_status = 200
        self.calls = []
        self.jobs = {}
        fixtures = json.loads((ROOT / "docs/telefonie-v1/fixtures.json").read_text())["fixtures"]
        self.fixture = {item["name"]: item["body"] for item in fixtures}
        view = self.fixture["overview-current"]
        self.scope = dict(schema_version=2, scope="installation", pbx_id="praxis-a",
                          pbx_epoch=view["routing_control"]["pbx_epoch"], generated_at=view["generated_at"],
                          granted=True, remote_enabled=True, migration_required=False, reason_code=None,
                          routing_control=view["routing_control"],
                          extensions=[{k: row[k] for k in ("id","routing")} for row in view["extensions"]])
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
                if self.path == "/api/v2/extension-routing/access":
                    test.routing_headers.append(dict(self.headers))
                    return self.reply(test.scope_status, test.scope)
                if self.path.endswith("/overview"):
                    test.overviews.append(dict(self.headers))
                    return self.reply(200, test.fixture["overview-current"])
                test.calls.append(("GET", dict(self.headers), self.path))
                job = test.jobs.get(self.path.rsplit("/", 1)[-1])
                self.reply(200, dict(schema_version=2, request=job, error=None))

            def do_POST(self):
                data = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
                if self.path.startswith("/api/v1/practice/"):
                    if self.headers.get("Authorization") != "Bearer " + test.desk_token:
                        return self.reply(401, {})
                    action = self.path.rsplit("/", 1)[-1]
                    test.practice.append((action, dict(self.headers), data))
                    if action == "capabilities":
                        return self.reply(test.caps_status, test.caps)
                    if action == "select-phone":
                        return self.reply(200, dict(test.caps, extension=data["extension"], phone_bound=True,
                                          desk_available=True, reason_code=None, selection="c"*64))
                    if action == "patient" and hasattr(test,"gdt_result"):
                        return self.reply(200, test.gdt_result)
                    if action == "desk":
                        return self.reply(200, dict(call_control_version=2, available=True, client_id=self.headers["X-Kienzlefon-Workplace"],
                                          extension=test.number, calls=[], extensions=[dict(id=test.number, own_phone=True)]))
                    return self.reply(200, dict(state="accepted", request_id=data["request_id"]))
                test.calls.append(("POST", dict(self.headers), self.path))
                job = dict(test.fixture["request-accepted"]["request"], **data)
                test.commands.append(data)
                job.pop("client_id")
                test.jobs[job["request_id"]] = job
                self.reply(202, dict(schema_version=2, request=job, error=None))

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

    def test_gdt_requires_selected_mode_and_matching_receipt(self):
        self.caps = dict(call_control_version=2, phone_selection="directory", phone_bound=False,
                         directory_available=True, desk_available=False, reason_code="phone_unselected",
                         permissions=["read"], extension=None, gdt_available=True, gdt_reason_code=None)
        rev = self.api("capabilities", {})[1]["phone_revision"]
        selected = self.api("select-phone",dict(extension="0201",phone_revision=rev))[1]
        self.assertFalse(selected["gdt_available"])  # Unrelated GDT target on older middleware.
        self.assertEqual(selected["gdt_reason_code"],"gdt_update_required")
        request = dict(extension="0201",phone_revision=selected["phone_revision"],number="03055501",
                       patient_number=57,request_id="19eaf4fb-d03b-42da-bb52-d33575c82e6c")
        self.assertEqual(self.api("patient",request)[0],409)
        self.assertFalse(any(action=="patient" for action,_,_ in self.practice))
        self.caps.update(gdt_mode="selected_extension",extension="0201",phone_bound=True,
                         desk_available=True,reason_code=None)
        self.assertTrue(self.api("capabilities",{})[1]["gdt_available"])
        receipt = dict(status="sent",request_id=request["request_id"],gdt_extension="0201")
        for wrong in [dict(status="demo"),dict(gdt_extension="201"),dict(request_id="other")]:
            self.gdt_result = {**receipt,**wrong}
            status,result = self.api("patient",request)
            self.assertEqual((status,result["error"]["code"]),(503,"gdt_unconfirmed"))
        self.gdt_result = receipt
        self.assertEqual(self.api("patient",request)[0],200)
        actions = [(h,d) for a,h,d in self.practice if a=="patient"]
        self.assertEqual(len(actions),4)
        for headers,data in actions:
            self.assertNotIn("X-Kienzlefon-GDT-Extension",headers)
            self.assertEqual(headers["X-Kienzlefon-Selection"],"c"*64)
            self.assertEqual(data,{k:v for k,v in request.items() if k!="phone_revision"})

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
        self.assertTrue(routing[1]["granted"])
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
        self.assertTrue(self.api("routing-access")[1]["granted"])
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

    def test_installation_access_without_phone_or_workplace(self):
        self.station = ""
        self.config.update(workplace_mode="selected", clients=[])
        self.write_config()
        (self.stage / "token.workplace").unlink()
        status, access = self.api("routing-access")
        self.assertEqual(status, 200, access)
        self.assertTrue(access["granted"])
        self.assertNotIn("client_id", access)
        self.assertNotIn("pbx_id", access)
        cmd = dict(extension="300", route="specialist", member=True)
        status, result = self.api("routing", cmd)
        self.assertEqual(status, 202, result)
        self.assertEqual(self.commands, [cmd])
        self.assertNotIn("client_id", result["request"])
        key = result["request"]["request_id"]
        self.assertEqual(self.api("request&request_id=" + key), (200, result))
        self.assertEqual([(m,p) for m,_,p in self.calls], [
            ("POST","/api/v2/extension-routing"), ("GET","/api/v2/extension-routing/requests/" + key)])
        for headers in self.routing_headers + [h for _,h,_ in self.calls]:
            self.assertEqual(headers["Authorization"], "Bearer " + self.token)
            self.assertEqual(headers["X-Kienzlefon-Pbx-Id"], "praxis-a")
            self.assertNotIn("X-Kienzlefon-Workplace", headers)
            self.assertNotIn("X-Kienzlefon-User", headers)
        self.assertFalse(self.practice)

    def test_invalid_routing_input_never_reaches_middleware(self):
        cmd = dict(extension="300", route="normal", member=True)
        for extra in [dict(client_id="forged"),dict(request_id=self.fixture["routing-command"]["request_id"]),
                      dict(member=1),dict(extension=300),dict(route="ROT"),dict(expected_revision="old")]:
            self.assertEqual(self.api("routing",dict(cmd, **extra))[0],400,extra)
        self.assertEqual(self.api("routing", self.fixture["routing-command"])[0],400)
        self.assertEqual(self.api("request&request_id=invalid")[0],400)
        self.csrf = "bad-token"
        self.assertEqual(self.api("routing",cmd)[0],403)
        self.assertFalse(self.calls)

    def test_invalid_or_legacy_access_never_grants_rights(self):
        good = self.scope
        self.scope = dict(good, granted=False, extensions=[], reason_code="routing_forbidden")
        status, denied = self.api("routing-access")
        self.assertEqual(status, 200, denied)
        self.assertFalse(denied["granted"])
        self.assertEqual(denied["extensions"], [])
        for changes in [dict(pbx_id="other"),dict(schema_version=1),dict(scope="workplace"),
                        dict(migration_required=True),dict(client_ids=[]),dict(installation_id="secret"),
                        dict(granted=False,reason_code="routing_forbidden"),dict(reason_code="global_disabled"),
                        dict(extensions=good["extensions"]*2),
                        dict(routing_control=dict(good["routing_control"],age_ms=10000))]:
            self.scope = dict(good, **changes)
            self.assertEqual(self.api("routing-access")[0],503,changes)
        self.scope_status = 404
        self.assertEqual(self.api("routing-access")[0],501)
        self.assertEqual(self.api("status")[0],200)
        self.config.pop("pbx_id")
        self.write_config()
        self.assertEqual(self.api("routing-access")[0],501)
        self.assertEqual(self.api("routing",dict(extension="201",route="normal",member=False))[0],501)
        self.assertFalse(self.calls)

    def test_routing_result_must_match_returned_request_id(self):
        _, result = self.api("routing",dict(extension="201",route="normal",member=True))
        key = result["request"]["request_id"]
        self.jobs[key]["request_id"] = "11111111-1111-4111-8111-111111111111"
        self.assertEqual(self.api("request&request_id=" + key)[0],503)
