"""Lokale HTTP-Tests des SMS-Vertrags mit temporärer Queue und simuliertem Versand."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import closing
import json
from pathlib import Path
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import unittest
from urllib.request import Request, urlopen
from urllib.error import HTTPError

ROOT = Path(__file__).resolve().parents[1]
API = 'telepraxis-sms-api.php'
PREFIX = """
define('TELEPRAXIS_APP', true);
require 'telepraxis-sms.php';
require 'telepraxis-sms-queue.php';
$s=tp_sms_load_settings();
"""
NUMBER = '+4917612345678'


class SmsApiTests(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name).resolve()
        self.web = self.root / 'web'
        self.web.mkdir()
        self.queue = self.root / 'outbox.sqlite'
        self.settings = self.root / 'config.json'
        self.log = self.root / 'server.log'
        self.logfile = self.log.open('wb')
        self.addCleanup(self.logfile.close)
        for name in (API, 'telepraxis-sms-queue.php', 'telepraxis-sms.php', 'telepraxis-sms-worker.php'):
            shutil.copyfile(ROOT / name, self.web / name)
        sms = self.web / 'telepraxis-sms.php'
        sms.write_text(sms.read_text().replace("'sms-credentials.json'", repr(str(self.settings))))
        self.config = {
            'default_provider': 'queue', 'sms': {'max_text_length': 612},
            'queue': {'database_path': str(self.queue), 'delivery_provider': 'fritz'},
        }
        self.configure()
        self.url = self.start_server()

    def start_server(self):
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            addr = sock.getsockname()
            address = '%s:%s' % addr
        proc = subprocess.Popen(['php', '-S', address], cwd=self.web, stdin=subprocess.DEVNULL,
                                stdout=self.logfile, stderr=self.logfile)

        def stop():
            if proc.poll() is None:
                proc.terminate()
            proc.wait(timeout=5)

        self.addCleanup(stop)
        for _ in range(100):
            with socket.socket() as sock:
                if sock.connect_ex(addr) == 0:
                    return 'http://' + address + '/' + API
            time.sleep(.02)
        self.fail('PHP-Testserver nicht bereit')

    def configure(self):
        self.settings.write_text(json.dumps(self.config))

    def php(self, code):
        return subprocess.run(['php', '-r', PREFIX + code], cwd=self.web, capture_output=True,
                              text=True, timeout=10, check=True).stdout

    def heartbeat(self):
        self.php("""
            $s['fritzbox']=['host'=>'router.invalid','username'=>'stub','password'=>'stub'];
            $s['seven']=['api_key'=>'stub'];
            tp_sms_queue_heartbeat($s,true);
        """)

    def call(self, body, expected=200, *, headers=None, url=None):
        data = json.dumps(body).encode() if body is not None else None
        req = Request(url or self.url, data, {'Content-Type': 'application/json', **(headers or {})})
        try:
            response = urlopen(req, timeout=8)
        except HTTPError as exc:
            response = exc
        with response:
            result = json.load(response)
            self.assertEqual(response.status, expected, result)
            self.assertEqual(result['ok'], expected < 400)
            self.assertEqual(result['api_version'], 1)
            self.assertIn('no-store', response.headers['Cache-Control'])
            return result

    def info(self):
        return self.call({'op': 'info'})

    def submit(self):
        self.heartbeat()
        info = self.info()
        self.assertTrue(info['ready'], info)
        return {'op': 'submit', 'route': info['route'], 'provider': info['provider'],
                'id': 'a' * 32, 'recipient': NUMBER, 'message': 'Testinhalt nur lokal'}

    def test_availability_and_no_implicit_creation(self):
        self.assertEqual(self.info()['reason_code'], 'queue_missing')
        self.assertFalse(self.queue.exists())
        self.php("tp_sms_queue_open($s,true);")
        self.assertEqual(self.info()['reason_code'], 'worker_unavailable')
        self.php("tp_sms_queue_heartbeat($s,true);")
        self.assertEqual(self.info()['reason_code'], 'provider_unavailable')
        job = self.submit()
        self.assertEqual(self.info()['max_text_length'], 70)
        self.heartbeat()
        self.assertEqual(self.info()['route'], job['route'])
        with closing(sqlite3.connect(self.queue)) as conn:
            conn.execute('UPDATE sms_queue_runtime SET heartbeat=1')
            conn.commit()
        self.assertEqual(self.call(job, 503)['error'], 'worker_unavailable')
        for mode, reason in [('none', 'sms_disabled'), ('seven', 'queue_disabled')]:
            self.config['default_provider'] = mode
            self.configure()
            self.assertEqual(self.info()['reason_code'], reason)
            self.assertEqual(self.call(job, 503)['error'], reason)
        self.assertEqual(self.php("echo tp_sms_queue_status_counts($s)['pending'];"), '0')

    def test_two_http_processes_retry_status_and_conflict(self):
        job = self.submit()
        status = {key: job[key] for key in ('id', 'route')} | {'op': 'status'}
        self.assertEqual(self.call(status, 404)['error'], 'job_not_found')
        second = self.start_server()

        def run(url):
            with urlopen(Request(url, json.dumps(job).encode(), {'Content-Type': 'application/json'}), timeout=5) as r:
                body = json.load(r)
                self.assertEqual(body['status'], 'pending')
                self.assertIsNone(body['accepted_at'])
                return r.status

        with ThreadPoolExecutor(4) as pool:
            codes = list(pool.map(run, [self.url, second] * 4))
        self.assertEqual(sorted(codes), [200] * 7 + [202])
        self.assertEqual(self.call(job | {'recipient': '0176 12345678'})['status'], 'pending')
        for change in ({'message': 'anderer Text'}, {'provider': 'seven'}, {'recipient': '017612345679'}):
            self.assertEqual(self.call(job | change, 409)['error'], 'id_conflict')
        with closing(sqlite3.connect(self.queue)) as conn:
            self.assertEqual(conn.execute('SELECT source_file,recipient,workplace FROM sms_queue').fetchall(),
                             [('kienzlesms', NUMBER, '')])
        self.assertFalse((self.web / 'inbox').exists())
        self.php("tp_sms_queue_enqueue($s,'0','Karte',['source_file'=>'x.json','request_id'=>str_repeat('a',32)]);")
        self.php("""$s['fritzbox']=['host'=>'router.invalid','username'=>'stub','password'=>'stub'];
            tp_sms_queue_process_one($s,static fn()=>['ok'=>true,'details'=>['message_uid'=>'fake']]);""")
        result = self.call(status)
        self.assertEqual(result['status'], 'accepted')
        self.assertRegex(result['accepted_at'], r'^\d{4}-\d\d-\d\dT.*Z$')
        self.config['queue']['delivery_provider'] = 'seven'
        self.configure()
        self.assertEqual(self.call(job), result)
        self.assertEqual(self.call(job | {'id': 'b'*32}, 409)['error'], 'provider_changed')
        self.config['default_provider'] = 'none'
        self.configure()
        self.assertEqual(self.call(status), result)
        self.assertEqual(self.call(job), result)
        for value in (NUMBER, job['message'], 'password', 'stub'):
            self.assertNotIn(value, json.dumps(result) + self.log.read_text())

    def test_validation_and_private_transport(self):
        self.call(None, 405)
        self.call({'op': 'info'}, 403, headers={'Origin': 'http://stranger.invalid'})
        self.call({'op': 'info'}, 403, headers={'X-Forwarded-For': '203.0.113.1'})
        self.call({'op': 'info'}, 403, headers={'Sec-Fetch-Site': 'cross-site'})
        self.call({'op': 'info'}, 415, headers={'Content-Type': 'text/plain'})
        self.call({'op': 'info'}, 400, url=self.url + '?test=1')
        self.call({'op': 'unknown'}, 400)
        job = self.submit()
        for change in ({'id': 'ABC'}, {'patient': 1234}, {'recipient': 123}, {'client_id': 'a'}, {'route': None}):
            self.call(job | change, 400)
        self.assertEqual(self.call(job | {'route': 'c' * 32}, 409)['error'], 'route_changed')
        for number in ['0305550100', '01681234567', '+49176123', '01761234567', '004317612345678',
                       '0176abc12345678', '017612345678,01701234567', '300']:
            self.assertEqual(self.call(job | {'recipient': number}, 422)['error'], 'invalid_recipient')
        for text in ['  ', 'a'*71, '😀'*36]:
            self.call(job | {'message': text}, 422)
        self.call(job | {'message': '😀'*35, 'recipient': '0049 (0)176 12345678'}, 202)
        self.config['queue']['delivery_provider'] = 'seven'
        self.config['sms']['max_text_length'] = 100
        self.configure()
        seven = self.submit() | {'id': 'c' * 32}
        self.assertEqual(self.info()['length_unit'], 'codepoints')
        self.call(seven | {'message': '😀'*101}, 422)
        self.call(seven | {'message': '😀'*100}, 202)

    def test_templates_independent_of_queue_drafts_and_revision_conflicts(self):
        self.assertEqual(self.info()['templates'], [])
        save = {'op': 'template_save', 'name': 'Rückruf', 'text': 'Bitte anrufen.'}
        item = self.call(save)['template']
        self.assertEqual(item['revision'], 1)
        self.assertEqual(self.info()['templates'], [item])
        edit = save | item | {'text': 'Geändert'}
        updated = self.call(edit)['template']
        self.assertEqual(updated['revision'], 2)
        self.assertEqual(self.call(edit, 409)['error'], 'template_conflict')
        remove = {'op': 'template_delete', 'id': item['id'], 'revision': 1}
        self.call(remove, 409)
        self.assertEqual(self.info()['templates'], [updated])
        self.assertTrue(self.call(remove | {'revision': 2})['deleted'])
        self.assertEqual(self.info()['templates'], [])
        self.call(edit, 409)
        self.call(save | {'name': ' '}, 422)
        self.call(save | {'text': 'x' * 71}, 422)
        self.assertFalse(self.queue.exists())
        self.assertEqual(json.loads(self.settings.read_text()), self.config)
        self.assertFalse(list(self.web.glob('*.sqlite*')))

    def test_provider_pause_and_uncertain_are_shared_with_card_jobs(self):
        job = self.submit()
        self.call(job, 202)
        times = self.php("""
          $s['fritzbox']=['host'=>'router.invalid','username'=>'stub','password'=>'stub'];
          tp_sms_queue_enqueue($s,'0','Karte',['source_file'=>'example.json']);
          $times=[];
          $sender=static function()use(&$times){
             $times[]=hrtime(true);
             throw new RuntimeException('mock timeout');
          };
          for ($i=0;$i<3;$i++) tp_sms_queue_process_one($s,$sender);
          echo json_encode($times);
        """)
        first, second = json.loads(times)
        self.assertGreaterEqual(second - first, 300000000)
        result = self.call(job)
        self.assertEqual(result['status'], 'uncertain')
        self.assertIsNone(result['accepted_at'])
        self.assertEqual(self.php("echo tp_sms_queue_status_counts($s)['pending'];"), '0')
        self.assertEqual(self.php("echo tp_sms_queue_status_counts($s)['uncertain'];"), '2')

    def test_stopped_worker_and_missing_queue_do_not_trigger_fallback(self):
        job = self.submit()
        self.php('tp_sms_queue_heartbeat($s,false);')
        self.assertEqual(self.call(job, 503)['error'], 'worker_unavailable')
        self.queue.rename(self.root / 'old.sqlite')
        self.assertEqual(self.call(job, 503)['error'], 'queue_missing')
        self.assertFalse(self.queue.exists())
        self.heartbeat()
        self.assertEqual(self.call(job, 409)['error'], 'route_changed')
        self.assertEqual(self.php("echo tp_sms_queue_status_counts($s)['pending'];"), '0')

    def test_seven_local_gateway_rejects_ambiguous_success_without_retry(self):
        # Der echte Worker ruft ausschließlich die lokale Attrappe auf.
        self.config['queue']['delivery_provider'] = 'seven'
        self.config['seven'] = {'api_key': 'stub', 'endpoint': self.url.replace(API, 'gateway.php')}
        self.configure()
        (self.web / 'gateway.php').write_text("""<?php
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['to']) || empty($_POST['text'])) exit;
            file_put_contents(__DIR__ . '/attempts', '1', FILE_APPEND);
            echo file_get_contents(__DIR__ . '/result.json');
        """)
        for i, (code, success, debug, state) in enumerate([
                ('100', True, False, 'accepted'), ('100', False, False, 'uncertain'),
                ('400', True, False, 'uncertain'), ('100', True, True, 'uncertain')]):
            (self.web / 'result.json').write_text(json.dumps({
                'success': code, 'messages': [{'success': success}], 'debug': debug}))
            job = self.submit() | {'id': '%032x' % i}
            self.call(job, 202)
            run = subprocess.run(['php', 'telepraxis-sms-worker.php', '--config', self.settings, '--once'],
                                 cwd=self.web, capture_output=True, timeout=5)
            self.assertEqual(run.returncode, 0 if state == 'accepted' else 1)
            status = self.call({'op': 'status', 'route': job['route'], 'id': job['id']})
            self.assertEqual(status['status'], state)
            self.assertEqual(bool(status['accepted_at']), state == 'accepted')
            self.assertEqual(status, self.call(job))
            self.assertEqual((self.web / 'attempts').read_text(), '1' * (i+1))

    def test_failed_or_interrupted_job_never_creates_a_second_attempt(self):
        job = self.submit()
        self.call(job, 202)
        self.php("tp_sms_queue_process_one($s,static function(){exit(7);});")
        self.assertEqual(self.call(job)['status'], 'failed')
        next_job = job | {'id': 'e'*32}
        self.call(next_job, 202)
        with closing(sqlite3.connect(self.queue)) as conn:
            conn.execute("UPDATE sms_queue SET status='sending' WHERE status='pending'")
            conn.commit()
        self.assertEqual(self.call(next_job)['status'], 'sending')
        self.php("tp_sms_queue_process_one($s,static function(){exit(7);});")
        self.assertEqual(self.call(next_job)['status'], 'uncertain')
        self.assertEqual(self.php("echo tp_sms_queue_status_counts($s)['pending'];"), '0')

    def test_worker_running_publishes_only_configured_provider(self):
        self.config['seven'] = {'api_key': 'stub', 'endpoint': 'http://127.0.0.1:1'}
        self.config['queue']['delivery_provider'] = 'seven'
        self.config['queue']['poll_interval_seconds'] = .1
        self.configure()
        with subprocess.Popen(['php', 'telepraxis-sms-worker.php', '--config', self.settings], cwd=self.web,
                              stdout=subprocess.DEVNULL, stderr=self.logfile) as proc:
            try:
                for _ in range(50):
                    if self.info()['ready']:
                        break
                    time.sleep(.05)
                self.assertTrue(self.info()['ready'])
            finally:
                proc.terminate()
                proc.wait(timeout=4)


if __name__ == '__main__':
    unittest.main()
