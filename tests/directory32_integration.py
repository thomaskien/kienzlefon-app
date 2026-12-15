"""App → T2med → Fon with installation-wide routing, loopback only, synthetic calls.
Point PYTHONPATH to the middleware tests/integration and KIENZLEFON_SOURCE to Fon.
"""
import http.cookiejar
from dataclasses import replace
import json
import os
from pathlib import Path
import socket
import subprocess
import time
import unittest
from urllib.error import HTTPError
from urllib.request import build_opener, HTTPCookieProcessor, Request

import test_directory32 as contract

APP = Path(os.environ.get("KIENZLEFON_APP_TEST_ROOT", Path(__file__).resolve().parents[1]))


class AppDirectory(unittest.TestCase):
    # Reuse the call/bridge scenarios but drive practice requests through PHP.
    for name in ("phone_key", "stop", "event", "bridge", "incoming", "desk", "setup_link", "start",
                 "test_group_blind", "test_attended", "test_both_directions", "test_busy",
                 "test_session_and_ownership", "test_read_only_and_reconnect", "test_install_new_phone_in_fon_only_and_replace",
                 "test_stale_revision_and_known_external_number"):
        locals()[name] = getattr(contract.DirectoryMode, name)

    def setUp(self):
        self.browsers = {}
        self.proxy = None
        contract.DirectoryMode.setUp(self)

    def launch(self):
        self.settings = self.root / "app-proxy.php"
        self.configure()
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            host = "127.0.0.1:" + str(sock.getsockname()[1])
        self.origin = "http://" + host
        self.proxy = subprocess.Popen(
            ["php", "-d", "opcache.enable_cli=0", "-d", "session.save_path=" + str(self.root), "-S", host, "-t", str(APP)],
            env=dict(os.environ, KIENZLEFON_TELEPHONY_CONFIG=str(self.settings)),
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        self.addCleanup(self.proxy.wait, 5)
        self.addCleanup(self.proxy.terminate)

    def configure(self, gdt="", user=""):
        self.settings.write_text("<?php "
            "$_SERVER['KIENZLEFON_AUTH_USER']='" + user + "'; "
            "$_SERVER['KIENZLEFON_GDT_EXTENSION']='" + gdt + "'; return ['enabled'=>true,'pbx_id'=>'praxis',"
            "'middleware_url'=>'" + self.url + "','token_file'=>__DIR__.'/app','data_dir'=>__DIR__,"
            "'clients'=>[]];")

    def fetch(self, who, action, body=None):
        self.calls.synced = time.monotonic()
        if self.proxy is None:
            self.launch()
        if who not in self.browsers:
            self.browsers[who] = [build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar())), None]
            def init():
                try:
                    self.browsers[who][1] = self.fetch(who, "bootstrap")[1]["csrf_token"]
                    return True
                except OSError:
                    return False
            contract.wait_for(init)
        browser, csrf = self.browsers[who]
        headers = {"Origin":self.origin, "X-Kienzlefon-User":"a"*64, "X-Kienzlefon-Selection":"b"*64,
                   "X-Kienzlefon-Pbx-Id":"other", "X-Kienzlefon-Workplace":"forged", "X-Kienzlefon-GDT-Extension":"201"}
        if body is not None:
            headers.update({"Content-Type":"application/json","X-Kienzlefon-CSRF":csrf})
        req = Request(self.origin+"/telepraxis-telephony.php?action="+action,headers=headers,
                      data=None if body is None else json.dumps(body).encode())
        try:
            response = browser.open(req, timeout=12)
        except HTTPError as err:
            response = err
        with response:
            data = response.read().decode()
            status = response.status
        for secret in [self.mobile,*self.tokens.values(),'"selection"', '"session"', '"instance_id"', '"_owner"']:
            self.assertNotIn(secret, data)
        return status, json.loads(data)

    def raw(self, action, body, who="laptop", selection="", **extra):
        if action == "desk" and isinstance(selection, int):
            return self.fetch(who,action,dict(body,phone_revision=selection))
        return contract.DirectoryMode.raw(self, action, body, who, selection, **extra)

    def choose(self, who, extension):
        status,cap = self.fetch(who,"capabilities",{"abfrage":"telefonie","phone_extension":"987"})
        self.assertEqual(status,200,cap)
        self.assertEqual(cap['phone_selection'],'directory')
        status,result = self.fetch(who,"select-phone",dict(extension=extension,phone_revision=cap["phone_revision"]))
        self.assertEqual(status,200,result)
        self.assertEqual(result["extension"],extension)
        self.choices[who] = (extension,result["phone_revision"])
        return result

    def api(self, action, body=None, seat="laptop", auth="app.workplace", **kwargs):
        if not auth:
            if action == "telephony/overview":
                return self.fetch("observer","status")
            return contract.base.CallsV2.api(self,action,body,seat,auth,**kwargs)
        ext, revision = self.choices[seat]
        data = dict(body or {})
        self.assertEqual(data.pop("client_id",seat),seat)
        return self.fetch(seat,"call-request" if action=="request" else action,dict(data,extension=ext,phone_revision=revision))

    def test_lost_reply(self):
        self.lose = True
        key = contract.new_id()
        status,job = self.api("dial",dict(target_type="external",target="02331999999",request_id=key))
        self.assertEqual((status,job.get("state")),(200,"unknown"),job)
        self.start()
        self.assertEqual(self.desk()["requests"][0]["state"],"accepted")
        status,ack=self.api("request", {"request_id":key})
        self.assertEqual((status,ack.get("state"),ack.get("request_id")),(200,"accepted",key),ack)
        self.assertEqual(len([r for r in self.routes if r[0]=="POST"]),1)
        self.assertEqual(len(self.actions),1)

    def test_isolated_history_tabs_and_gdt(self):
        old = self.choices['laptop'][1]
        patient = dict(number="0233198877",patient_number=123,request_id=contract.new_id())
        self.assertTrue(self.fetch("laptop","capabilities",{})[1]["gdt_available"])
        request = dict(target_type="external", target="02331999999", request_id=contract.new_id())
        status,job = self.api("dial",request)
        self.assertEqual(status,200)
        # Active calls are not redial entries until the leg has ended.
        self.calls.event(dict(event="OriginateResponse",channelid="kf3-"+job["call_id"],response="Failure",reason="3"))
        self.assertEqual(len(self.api("history")[1]["entries"]),1)
        self.assertEqual(self.api("history",seat="second")[1]["entries"],[])
        self.assertEqual(self.fetch("laptop","capabilities",{})[1]["phone_revision"],old)
        self.choose("laptop","201")
        self.choose("laptop","300")
        self.assertEqual(self.fetch("laptop","dial",dict(request,extension="300",phone_revision=old))[0],409)
        self.assertEqual(len(self.actions),1)
        self.assertEqual(self.api("history")[1]["entries"],[])
        self.assertEqual(self.fetch("laptop","patient",dict(patient,extension="300",phone_revision=old))[0],409)
        self.assertEqual(list((self.root/"gdt").iterdir()),[])
        self.configure("201")  # An obsolete server setting must never redirect the selected 300.
        status,result = self.api("patient",patient)
        self.assertEqual((status,result["status"],result["gdt_extension"],result["request_id"]),
                         (200,"sent","300",patient["request_id"]))
        self.assertTrue((self.root/"gdt"/"300"/"AUFRUFi.gdt").is_file())
        self.assertFalse((self.root/"gdt"/"201").exists())
        self.assertEqual(self.desk()["extension"],"300")
        status,cap=self.api("release-phone")
        self.assertEqual((status,cap["phone_bound"]),(200,False))
        self.assertFalse(cap["gdt_available"])
        self.assertEqual(self.api("desk")[0],409)
        self.assertEqual(self.desk("second")["extension"],"300")

    def test_installation_routing_without_phone(self):
        from kienzlefon.telephony_policy import Membership, RoutingPolicy
        groups = {number: {route: Membership(True, number == "201", True, True)
                           for route in ("normal", "specialist")} for number in ("201", "300")}
        self.fon.config = replace(self.fon.config, routing_policy=RoutingPolicy(True, groups))
        def tick():
            self.fon.controller.refresh(self.fon.config)
            self.calls.epoch = self.fon.epoch = self.fon.journal.load()["epoch"]
        tick()
        self.config["app_access"].update(workplace_mode="selected", allowed_clients=[])
        self.setup_link()
        for route in ("normal", "specialist"):
            for member in (True, False):
                status, access = self.fetch("first", "routing-access")
                self.assertEqual(status, 200, access)
                self.assertTrue(access["granted"] and access["routing_control"]["available"])
                self.assertEqual(access["scope"], "installation")
                self.assertEqual({row["id"] for row in access["extensions"]}, {"201","300"})
                self.assertTrue(all(set(row) == {"id","routing"} for row in access["extensions"]))
                cmd = dict(extension="300", route=route, member=member)
                status, result = self.fetch("first", "routing", cmd)
                self.assertIn(status, (200, 202), result)
                self.assertNotIn("client_id", result["request"])
                tick()
                path = "request&request_id=" + result["request"]["request_id"]
                status, result = self.fetch("second", path)
                self.assertEqual(status, 200, result)
                self.assertEqual(result["request"]["state"], "applied", result)
                self.assertEqual("300" in self.plant.members[route], member)
            status, result = self.fetch("second", "routing", dict(extension="201", route=route, member=False))
            self.assertEqual(result["error"]["code"], "last_member", (status, result))
            self.assertIn("201", self.plant.members[route])
        cmd = dict(extension="300", route="normal", member=True)
        cfg = self.fon.config
        groups["300"]["normal"] = Membership(True, False, False, True)
        tick()
        self.assertEqual(self.fetch("first", "routing", cmd)[1]["error"]["code"], "admin_locked")
        self.fon.config = replace(cfg, routing_policy=replace(cfg.routing_policy, remote_enabled=False))
        self.assertFalse(self.fetch("second", "routing-access")[1]["remote_enabled"])
        self.assertEqual(self.fetch("first", "routing", cmd)[1]["error"]["code"], "global_disabled")
        self.fon.config = cfg
        self.fon.links.administer(cfg, "approve", self.installation, None, web_changes={"permissions":{"routing":False}})
        status, denied = self.fetch("second", "routing-access")
        self.assertEqual(status, 200, denied)
        self.assertFalse(denied["granted"])
        self.assertEqual(denied["extensions"], [])
        self.assertEqual(self.fetch("first", "routing", cmd)[0], 403)
        self.assertEqual(self.fetch("second", path)[0], 403)
        self.assertNotIn("300", self.plant.members["normal"])
        self.assertEqual(self.choices, {})

    def test_routing_is_independent_of_revoked_directory_access(self):
        def routing():
            status, data = self.fetch("second","routing-access")
            self.assertEqual(status, 200, data)
            self.assertNotIn("client_id", data)
            self.assertTrue(data["granted"])
        routing()
        self.choose("second","201")
        routing()
        cfg = self.fon.config
        row, = self.fon.links.overview(cfg)
        self.fon.links.administer(cfg,"approve",self.installation,row["revision"],
                                  self.scopes,directory_allowed=False)
        contract.wait_for(lambda: not self.raw("capabilities",dict(abfrage="telefonie"))[1].get("permissions"))
        self.assertEqual(self.api("desk",seat="second")[0],403)
        self.assertEqual(self.api("dial",dict(target_type="internal",target="300",request_id=contract.new_id()),seat="second")[0],409)
        routing()
        self.assertEqual(self.actions,[])

    def test_authenticated_account_switch_and_second_login(self):
        self.configure(user="user1")
        self.assertEqual(self.api("desk")[0],409)
        self.choose("laptop","300")
        self.assertIsNone(self.fetch("new","capabilities",{})[1]["extension"])
        self.assertEqual(self.desk()["extension"],"300")
        self.choose("new","201")
        self.assertEqual(self.api("desk")[1]["error"]["code"],"selection_changed")
        self.assertEqual(self.desk("new")["extension"],"201")
        self.configure(user="user2")
        self.assertIsNone(self.fetch("new","capabilities",{})[1]["extension"])
        self.assertEqual(self.api("desk",seat="new")[0],409)
        self.assertEqual(self.actions,[])

    def test_gdt_follows_confirmed_phone_without_configured_clients(self):
        root = self.root/"gdt"
        self.assertEqual(self.config["clients"],{})
        cap = self.fetch("third","capabilities",{})[1]
        self.assertFalse(cap["phone_bound"])
        self.assertFalse(cap["gdt_available"])
        self.assertEqual(cap["gdt_mode"],"selected_extension")
        patient = dict(number="0233198877",patient_number=123,request_id=contract.new_id())
        no_phone = dict(patient,phone_revision=cap["phone_revision"],extension="201")
        self.assertEqual(self.fetch("third","patient",no_phone)[1]["error"]["code"],"gdt_unassigned")
        for extension,other in (("201","300"),("300","201")):
            chosen = self.choose("third",extension)
            self.assertTrue(chosen["gdt_available"])
            data = dict(patient,request_id=contract.new_id(),extension=extension,phone_revision=chosen["phone_revision"])
            self.assertEqual(self.fetch("third","patient",dict(data,extension=other))[0],409)
            self.assertNotEqual(self.fetch("third","patient",dict(data,patient_number=999))[0],200)
            self.assertFalse((root/extension).exists())
            reply = self.fetch("third","patient",data)
            self.assertEqual((reply[0],reply[1].get("gdt_extension")),(200,extension),reply)
            target = root/extension/"AUFRUFi.gdt"
            self.assertIn(b"3000123\r\n",target.read_bytes())
            self.assertEqual(self.api("release-phone",seat="third")[1]["gdt_available"],False)
            self.assertEqual(self.fetch("third","patient",data)[0],409)
        self.assertEqual(self.actions,[])

    def test_gdt_unavailable_does_not_change_phone(self):
        (self.root/"gdt"/"300").symlink_to(self.root, target_is_directory=True)
        status,data = self.api("patient",dict(number="0233198877",patient_number=123,request_id=contract.new_id()))
        self.assertEqual((status,data["error"]["code"]),(503,"gdt_unavailable"))
        self.assertFalse((self.root/"AUFRUFi.gdt").exists())
        self.assertEqual(self.desk()["extension"],"300")

    def test_reconnect_after_interruption(self):
        self.plant.connected = False
        contract.wait_for(lambda: not self.raw("capabilities",dict(abfrage="telefonie"))[1]["directory_available"])
        self.assertEqual(self.api("desk")[0],503)
        self.plant.connected = True
        contract.wait_for(lambda: self.raw("capabilities",dict(abfrage="telefonie"))[1]["directory_available"])
        self.assertEqual(self.desk()["extension"],"300")
        self.assertEqual(self.actions,[])


if __name__ == "__main__":
    unittest.main()
