<?php
/*
 * Kienzlefon-App 4.0.0 · SMS-API 1 für das Praxisnetz.
 * SMS werden ausschließlich über die bestehende Queue und ihren Worker versendet.
 */
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

define('TELEPRAXIS_APP', true);
require_once __DIR__ . '/telepraxis-sms.php';
require_once __DIR__ . '/telepraxis-sms-queue.php';

function sms_api_fail(int $http, string $code): never
{
    throw new DomainException($code, $http);
}

function sms_api_private(string $ip): bool
{
    $bytes = @inet_pton(trim($ip));
    if ($bytes === false) return false;
    if (str_starts_with($bytes, str_repeat("\0", 10) . "\xff\xff")) $bytes = substr($bytes, 12);
    if (strlen($bytes) === 16) {
        return $bytes === inet_pton('::1') || (ord($bytes[0]) & 0xfe) === 0xfc;
    }
    return in_array(ord($bytes[0]), [10, 127], true)
        || (ord($bytes[0]) === 172 && (ord($bytes[1]) & 0xf0) === 16)
        || str_starts_with($bytes, "\xc0\xa8");
}

function sms_api_request(): array
{
    // Kein Login. Weiterleitungsheader können den Kreis erlaubter Absender nur verkleinern.
    if (!sms_api_private($_SERVER['REMOTE_ADDR'] ?? '')) sms_api_fail(403, 'network_forbidden');
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP'] as $header) {
        if (!isset($_SERVER[$header])) continue;
        foreach (explode(',', $_SERVER[$header]) as $ip) {
            if (!sms_api_private($ip)) sms_api_fail(403, 'network_forbidden');
        }
    }
    if (isset($_SERVER['HTTP_FORWARDED'])) sms_api_fail(403, 'network_forbidden');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        sms_api_fail(405, 'method_not_allowed');
    }
    if (($_SERVER['QUERY_STRING'] ?? '') !== '') sms_api_fail(400, 'invalid_request');
    $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $origin = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin'
        || (isset($_SERVER['HTTP_ORIGIN']) && strcasecmp($_SERVER['HTTP_ORIGIN'], $origin) !== 0)) {
        sms_api_fail(403, 'origin_forbidden');
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        sms_api_fail(415, 'json_required');
    }
    $raw = file_get_contents('php://input', false, null, 0, 16385);
    if ($raw === false || strlen($raw) > 16384) sms_api_fail(413, 'request_too_large');
    $data = json_decode($raw, true, 8);
    if (!is_array($data) || !is_string($data['op'] ?? null)) sms_api_fail(400, 'invalid_request');
    $fields = match ($data['op']) {
        'info' => [],
        'submit' => ['id', 'route', 'provider', 'recipient', 'message'],
        'status' => ['id', 'route'],
        'template_save' => isset($data['id']) ? ['id', 'revision', 'name', 'text'] : ['name', 'text'],
        'template_delete' => ['id', 'revision'],
        default => sms_api_fail(400, 'unknown_operation'),
    };
    if (count($data) !== count($fields) + 1) sms_api_fail(400, 'invalid_request');
    foreach ($fields as $key) {
        if ($key === 'revision') {
            if (!is_int($data[$key] ?? null) || $data[$key] < 1) sms_api_fail(400, 'invalid_request');
        } elseif (!is_string($data[$key] ?? null) || str_contains($data[$key], "\0")) {
            sms_api_fail(400, 'invalid_request');
        }
    }
    if (isset($data['id'])) $data['id'] = strtolower($data['id']);
    foreach (['id', 'route'] as $key) {
        if (isset($data[$key]) && !preg_match('/^[a-f0-9]{32}$/D', $data[$key])) {
            sms_api_fail(400, 'invalid_' . $key);
        }
    }
    return $data;
}

/** Deutsche Mobilfunkblöcke und Längen, ohne Funkruf, Kurznummern und Mehrfachziele. */
function sms_api_mobile(string $input): string
{
    $compact = preg_replace('~[ /-]~', '', trim($input));
    $number = preg_replace('/^(?:\+49|0049)(?:\(0\))?|^0(?!0)/', '+49', $compact);
    if (!preg_match('/^\+49(?:15[0-9]{9}|160[0-8][0-9]{6}|1609[0-9]{7}|16[23][0-9]{7}|176[0-9]{8}|17[0-57-9][0-9]{7})$/D', $number)) {
        sms_api_fail(422, 'invalid_recipient');
    }
    return $number;
}

/** Die API legt bei einer fehlenden oder veralteten Queue niemals eine Ersatzqueue an. */
function sms_api_queue(array $settings, bool $write): ?PDO
{
    if (empty($settings['queue']['database_path'])) return null;
    return tp_sms_queue_open($settings, false, !$write, true);
}

function sms_api_state(array $settings, ?PDO $db): array
{
    $mode = $settings['default_provider'] ?? 'none';
    $provider = in_array($mode, ['seven', 'fritz'], true) ? $mode : null;
    $reason = $mode === 'none' ? 'sms_disabled' : 'queue_disabled';
    $runtime = null;
    $limit = (int)($settings['sms']['max_text_length'] ?? 612);
    if ($mode === 'queue') {
        $reason = 'queue_missing';
        $provider = $settings['queue']['delivery_provider'] ?? null;
        if (!in_array($provider, ['seven', 'fritz'], true)) {
            $reason = 'provider_unavailable';
            $provider = null;
        }
    }
    if ($db) {
        $runtime = $db->query('SELECT * FROM sms_queue_runtime WHERE singleton=1')->fetch();
        if (!$runtime || !preg_match('/^[a-f0-9]{32}$/D', $runtime['route'])) sms_api_fail(503, 'queue_unavailable');
        if ($mode === 'queue' && $provider !== null) {
            $age = time() - (int)$runtime['heartbeat'];
            $reason = match (true) {
                $age < 0, $age > 90, !$runtime['can_send'] => 'worker_unavailable',
                !$runtime[$provider . '_ready'] => 'provider_unavailable',
                default => null,
            };
            if ((int)$runtime['max_length'] > 0) {
                $limit = $limit > 0 ? min($limit, (int)$runtime['max_length']) : (int)$runtime['max_length'];
            }
        }
    }
    if ($limit <= 0) $limit = 1600;
    return [
        'ready' => $reason === null, 'reason_code' => $reason, 'route' => $runtime['route'] ?? null,
        'provider' => $provider, 'max_text_length' => $provider === 'fritz' ? min(70, $limit) : $limit,
        'length_unit' => $provider === 'fritz' ? 'utf16' : 'codepoints',
    ];
}

function sms_api_text(string $text, array $state): void
{
    if (trim($text) === '') sms_api_fail(422, 'empty_text');
    $length = $state['length_unit'] === 'utf16' ? strlen(tp_sms_utf16le($text)) / 2 : tp_sms_text_length($text);
    if ($length > $state['max_text_length']) sms_api_fail(422, 'text_too_long');
}

/** Vorlagen bleiben auch bei einem Anbieterwechsel oder stillstehendem Worker verfügbar. */
function sms_api_templates_db(array $settings, bool $write): ?PDO
{
    $directory = dirname(tp_sms_credentials_path());
    // Ältere manuelle Installationen verwenden eine relative Konfigurationsdatei.
    if ($directory === __DIR__ && !empty($settings['queue']['database_path'])) {
        $directory = tp_sms_queue_database_location($settings)['directory'];
    }
    $location = tp_sms_queue_database_location(['queue' => ['database_path' => $directory . '/sms-templates.sqlite']]);
    if (!$location['exists'] && !$write) return null;
    $umask = umask(0077);
    try {
        $db = new PDO('sqlite:' . $location['path'], null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($write) {
            $db->exec('CREATE TABLE IF NOT EXISTS templates (
                id TEXT PRIMARY KEY, name TEXT NOT NULL, text TEXT NOT NULL, revision INTEGER NOT NULL
            )');
        }
        return $db;
    } finally {
        umask($umask);
    }
}

function sms_api_templates(array $settings, array $state, array $body): array
{
    $op = $body['op'];
    $db = sms_api_templates_db($settings, $op !== 'info');
    if ($op === 'info') {
        return ['templates' => $db ? $db->query('SELECT id,name,text,revision FROM templates ORDER BY rowid')->fetchAll() : []];
    }
    if ($op === 'template_delete') {
        $delete = $db->prepare('DELETE FROM templates WHERE id=? AND revision=?');
        $delete->execute([$body['id'], $body['revision']]);
        if ($delete->rowCount() !== 1) sms_api_fail(409, 'template_conflict');
        return ['deleted' => true];
    }

    $name = trim($body['name']);
    if ($name === '' || tp_sms_text_length($name) > 80 || preg_match('/[\x00-\x1F]/', $name)) {
        sms_api_fail(422, 'invalid_name');
    }
    $text = $body['text'];
    sms_api_text($text, $state);
    if (isset($body['id'])) {
        $id = $body['id'];
        $revision = $body['revision'] + 1;
        $update = $db->prepare('UPDATE templates SET name=?, text=?, revision=revision+1 WHERE id=? AND revision=?');
        $update->execute([$name, $text, $id, $body['revision']]);
        if ($update->rowCount() !== 1) sms_api_fail(409, 'template_conflict');
    } else {
        $id = bin2hex(random_bytes(16));
        $revision = 1;
        $db->prepare('INSERT INTO templates(id,name,text,revision) VALUES(?,?,?,1)')->execute([$id, $name, $text]);
    }
    return ['template' => compact('id', 'name', 'text', 'revision')];
}

function sms_api_info(array $settings, array $body): array
{
    try {
        $state = sms_api_state($settings, sms_api_queue($settings, false));
    } catch (Throwable $error) {
        $state = sms_api_state($settings, null);
        if (($settings['default_provider'] ?? '') === 'queue') $state['reason_code'] = 'queue_unavailable';
    }
    try {
        $result = sms_api_templates($settings, $state, $body);
        return $body['op'] === 'info' ? $state + $result + ['templates_available' => true] : $result;
    } catch (DomainException $error) {
        throw $error;
    } catch (Throwable $error) {
        if ($body['op'] !== 'info') sms_api_fail(503, 'templates_unavailable');
        return $state + ['templates_available' => false, 'templates' => []];
    }
}

/** Route, Wiederholung und Einreihung im selben SQLite-Snapshot prüfen. */
function sms_api_job(array $settings, array $body): array
{
    $submit = $body['op'] === 'submit';
    $db = sms_api_queue($settings, $submit);
    if (!$db) sms_api_fail(503, sms_api_state($settings, null)['reason_code']);
    $db->exec($submit ? 'BEGIN IMMEDIATE' : 'BEGIN');
    try {
        $state = sms_api_state($settings, $db);
        if ($body['route'] !== $state['route']) sms_api_fail(409, 'route_changed');
        $request = hash('sha256', 'kienzlesms:' . $body['id']);
        $job = tp_sms_queue_find_request($db, $request);
        if ($job && $job['source_file'] !== 'kienzlesms') sms_api_fail(409, 'id_conflict');
        $http = 200;
        if ($submit) {
            $number = sms_api_mobile($body['recipient']);
            $provider = $body['provider'];
            $message = $body['message'];
            if ($job) {
                if ($job['delivery_provider'] !== $provider || $job['message'] !== $message || $job['recipient'] !== $number) {
                    sms_api_fail(409, 'id_conflict');
                }
            } else {
                if (!$state['ready']) sms_api_fail(503, $state['reason_code']);
                if ($provider !== $state['provider']) sms_api_fail(409, 'provider_changed');
                sms_api_text($message, $state);
                tp_sms_queue_store_job($db, $provider, $number, $message, [
                    'source_file' => 'kienzlesms', 'workplace' => '', 'request_id' => $request,
                ]);
                $job = tp_sms_queue_find_request($db, $request);
                $http = 202;
            }
        }
        if (!$job) sms_api_fail(404, 'job_not_found');
        // Terminaler Status: updated_at wird beim Bestätigen gesetzt. Journalbereinigung
        // verändert ausschließlich die separate Löschaufgabe.
        $result = ['provider' => $job['delivery_provider'], 'status' => $job['status'],
            'accepted_at' => $job['status'] === 'accepted' ? $job['updated_at'] : null];
        $db->exec('COMMIT');
        return [$http, $result];
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }
}

try {
    $body = sms_api_request();
    $settings = tp_sms_load_settings();
    [$http, $data] = match ($body['op']) {
        'submit', 'status' => sms_api_job($settings, $body),
        default => [200, sms_api_info($settings, $body)],
    };
    $response = ['ok' => true, 'api_version' => 1] + $data;
} catch (DomainException $error) {
    $http = $error->getCode();
    $response = ['ok' => false, 'api_version' => 1, 'error' => $error->getMessage()];
} catch (Throwable $error) {
    $http = 503;
    $response = ['ok' => false, 'api_version' => 1, 'error' => 'queue_unavailable'];
}
http_response_code($http);
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
