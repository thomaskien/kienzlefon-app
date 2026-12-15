<?php
/** App 3.9.5 · Persönliche Telefonwahl und unabhängiger GDT-Aufruf über die Middleware. */
declare(strict_types=1);

ini_set('display_errors', '0');

function kft_reply($body, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function kft_error(string $code, string $message, int $status): never
{
    kft_reply(['error' => [
        'code' => $code, 'message' => $message, 'retryable' => $status >= 500,
        'current_revision' => null, 'current_pbx_epoch' => null,
    ]], $status);
}

function kft_require(bool $condition): void
{
    if (!$condition) throw new UnexpectedValueException('Telefonie-Daten entsprechen nicht dem Vertrag.');
}

function kft_datetime(string $value, bool $dateOnly): bool
{
    $ymd = '(\d{4})-(\d{2})-(\d{2})';
    $time = 'T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)';
    return preg_match('/^' . $ymd . ($dateOnly ? '' : $time) . '$/D', $value, $parts) === 1
        && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
}

/** Project only the fields described by the bundled contract, then check constraints. */
function kft_project($value, array $schema, array $defs, bool $strict = false)
{
    if (isset($schema['$ref'])) {
        return kft_project($value, $defs[basename($schema['$ref'])], $defs, $strict);
    }
    if (isset($schema['anyOf'])) {
        $valid = false;
        foreach ($schema['anyOf'] as $alternative) {
            try {
                $selected = kft_project($value, $alternative, $defs, $strict);
                $valid = true;
                break;
            } catch (UnexpectedValueException $error) {
                // Try the next alternative.
            }
        }
        kft_require($valid);
        if (count($schema) === 1) return $selected;
    }
    if (array_key_exists('const', $schema)) kft_require($schema['const'] === $value);
    if (isset($schema['enum'])) kft_require(in_array($value, $schema['enum'], true));
    if (isset($schema['not'])) kft_require(!kft_matches($value, $schema['not'], $defs));
    foreach ($schema['allOf'] ?? [] as $rule) {
        if (isset($rule['if'])) {
            $branch = kft_matches($value, $rule['if'], $defs) ? 'then' : 'else';
            if (isset($rule[$branch])) kft_project($value, $rule[$branch], $defs);
        } else {
            kft_project($value, $rule, $defs);
        }
    }
    $type = $schema['type'] ?? null;
    kft_require(match ($type) {
        'object' => $value instanceof stdClass,
        'array' => is_array($value),
        'boolean' => is_bool($value),
        'string' => is_string($value),
        'integer' => is_int($value),
        'null' => $value === null,
        default => true,
    });
    if (is_string($value)) {
        if (isset($schema['pattern'])) kft_require(preg_match('~' . $schema['pattern'] . '~D', $value) === 1);
        if (isset($schema['format'])) kft_require(kft_datetime($value, $schema['format'] === 'date'));
        if (isset($schema['minLength']) || isset($schema['maxLength'])) {
            $length = preg_match_all('/./us', $value);
            kft_require($length !== false && $length >= ($schema['minLength'] ?? 0)
                && $length <= ($schema['maxLength'] ?? PHP_INT_MAX));
        }
    }
    if (is_int($value)) kft_require($value >= ($schema['minimum'] ?? PHP_INT_MIN) && $value <= ($schema['maximum'] ?? PHP_INT_MAX));
    if (is_array($value) && isset($schema['items'])) {
        kft_require(count($value) >= ($schema['minItems'] ?? 0) && count($value) <= ($schema['maxItems'] ?? PHP_INT_MAX));
        return array_map(static fn($item) => kft_project($item, $schema['items'], $defs, $strict), $value);
    }
    if ($value instanceof stdClass) {
        foreach ($schema['required'] ?? [] as $key) kft_require(property_exists($value, $key));
        if (isset($schema['properties'])) {
            if ($strict && ($schema['additionalProperties'] ?? true) === false) {
                kft_require(array_diff_key(get_object_vars($value), $schema['properties']) === []);
            }
            $projected = new stdClass();
            foreach ($schema['properties'] as $key => $property) {
                if (property_exists($value, $key)) $projected->$key = kft_project($value->$key, $property, $defs, $strict);
            }
            return $projected;
        }
    }
    return $value;
}

function kft_matches($value, array $schema, array $defs): bool
{
    try {
        kft_project($value, $schema, $defs);
        return true;
    } catch (UnexpectedValueException $error) {
        return false;
    }
}

function kft_unknown_permission(string $reason): stdClass
{
    return (object)['can_enable' => false, 'can_disable' => false,
        'enable_reason' => $reason, 'disable_reason' => $reason];
}

function kft_overview(stdClass $overview, int $transit): stdClass
{
    $live = $overview->live_counters;
    $routing = $overview->routing_control;
    $groups = array_column($routing->groups, 'available', 'id');
    kft_require(count($groups) === 2);
    if ($routing->available) {
        kft_require(explode(':', $routing->revision)[1] === $routing->pbx_epoch);
    }
    if ($live->status === 'current' && $routing->available) kft_require($live->pbx_epoch === $routing->pbx_epoch);
    if ($live->status === 'current' && ($live->age_ms += $transit) >= 10000) {
        $live->status = 'unavailable';
        $live->reason_code = 'stale';
        $live->waiting = $live->ivr = $live->ai = $live->age_ms = $live->as_of = null;
    }
    if ($routing->available && ($routing->age_ms += $transit) >= 10000) {
        $routing->available = false;
        $routing->reason_code = 'stale';
        $routing->revision = $routing->age_ms = $routing->as_of = null;
    }
    $seen = [];
    foreach ($overview->extensions as $ext) {
        kft_require(!isset($seen[$ext->id]));
        $seen[$ext->id] = true;
        if ($ext->state_age_ms !== null && ($ext->state_age_ms += $transit) >= 10000) {
            $ext->state = 'unknown';
        }
        foreach ($groups as $group => $available) {
            if (!$routing->available) {
                $ext->routing->$group = null;
                $ext->routing->permissions->$group = kft_unknown_permission('state_unknown');
            } elseif ($ext->routing->$group === null || !$available || $routing->enabled !== true || $overview->source !== 'live') {
                $reason = $ext->routing->$group === null ? 'state_unknown' : (!$available ? 'route_unavailable' : 'global_disabled');
                $ext->routing->permissions->$group = kft_unknown_permission($reason);
            }
        }
    }
    return $overview;
}

function kft_outside_webroot($file, ?string $root): bool
{
    if (!is_string($file) || !is_file($file) || is_link($file)) return false;
    $real = realpath($file);
    return $real !== false && ($root === null || !str_starts_with($real, $root . DIRECTORY_SEPARATOR));
}

function kft_middleware(string $url, string $token, ?string $payload, array $routingHeaders = []): array
{
    $curl = curl_init($url);
    $data = '';
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Kienzlefon-Display: 1', 'Authorization: Bearer ' . $token, 'Content-Type: application/json', ...$routingHeaders],
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROXY => '',
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 8,
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$data): int {
            if (strlen($data) + strlen($chunk) > 2097152) return 0;
            $data .= $chunk;
            return strlen($chunk);
        },
    ]);
    if ($payload !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
    }
    $started = hrtime(true);
    $success = curl_exec($curl);
    $age = (int)ceil((hrtime(true) - $started) / 1000000);
    $errno = curl_errno($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    unset($curl);
    if ($success === false) {
        if (defined('TELEPRAXIS_LOOKUP_JOB')) throw new RuntimeException('Middleware nicht erreichbar.');
        if ($errno === CURLE_OPERATION_TIMEDOUT) kft_error('upstream_timeout', 'Zeitüberschreitung bei der Middleware.', 504);
        if ($errno === CURLE_WRITE_ERROR) kft_error('state_unavailable', 'Middleware-Antwort ist unbrauchbar.', 503);
        kft_error('upstream_unreachable', 'Middleware ist nicht erreichbar.', 503);
    }
    return [$status, $age, json_decode($data, false, 16)];
}

function kft_same_origin(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    $local = parse_url($protocol . '://' . ($_SERVER['HTTP_HOST'] ?? ''));
    $supplied = parse_url($origin);
    return ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== 'cross-site' && is_array($local) && is_array($supplied)
        && isset($local['host'], $supplied['host'], $supplied['scheme'])
        && $protocol === $supplied['scheme'] && strcasecmp($local['host'], $supplied['host']) === 0
        && ($local['port'] ?? ($protocol === 'https' ? 443 : 80)) === ($supplied['port'] ?? ($protocol === 'https' ? 443 : 80))
        && !isset($supplied['user']) && !isset($supplied['pass']);
}

/** Null denotes a legacy installation. A failed scope lookup never grants access. */
function kft_routing_access(array $config, array $clients, string $workplace, string $url, string $token, array $defs): ?array
{
    $pbx = $config['pbx_id'] ?? '';
    if ($pbx === '') return null;
    kft_require(kft_matches($pbx, $defs['PbxId'], $defs));
    [$status, , $scope] = kft_middleware($url . '/api/v1/extension-routing/workplaces', $token, null);
    if ($status === 501 && ($scope->error->code ?? null) === 'not_supported') return null;
    kft_require($status === 200 && ($scope->schema_version ?? null) === 1 && ($scope->pbx_id ?? null) === $pbx
        && is_bool($scope->remote_enabled ?? null) && in_array($scope->mode ?? null, ['all','selected'], true)
        && is_array($scope->client_ids ?? null) && ($scope->mode !== 'all' || $scope->client_ids === []));
    foreach ($scope->client_ids as $id) kft_require(kft_matches($id, $defs['ClientId'], $defs));
    $mode = $config['workplace_mode'] ?? 'fon';
    kft_require(in_array($mode, ['fon', 'all', 'selected'], true));
    $localAllowed = ($mode !== 'selected' && $clients === []) || isset($clients[$workplace]);
    $allowed = $scope->remote_enabled && $localAllowed
        && ($scope->mode === 'all' || in_array($workplace, $scope->client_ids, true));
    return ['client_id' => $allowed ? $workplace : null, 'pbx_id' => $pbx];
}

/** The installation already provisions a private, writable config directory per inbox. */
function kft_phone_db(array $config, bool $existingOnly = false): ?PDO
{
    $base = $config['data_dir'] ?? null;
    if ($base === null) {
        if (!defined('TELEPRAXIS_APP')) define('TELEPRAXIS_APP', true);
        require_once __DIR__ . '/telepraxis-sms.php';
        $base = dirname(tp_sms_credentials_path());
    }
    if ($existingOnly && !file_exists($base . '/telefonie.sqlite')) return null;
    $dir = realpath($base);
    $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__);
    kft_require($dir !== false && $root !== false && is_dir($dir) && !is_link($base));
    foreach ([$root, __DIR__] as $public) {
        kft_require($dir !== $public && !str_starts_with($dir, $public . '/'));
    }
    $path = $dir . '/telefonie.sqlite';
    kft_require(!is_link($path) && (!file_exists($path) || is_file($path)));
    $creating = !is_file($path);
    if ($existingOnly && $creating) return null;
    $previous = umask(0077);
    try {
        $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        // The installer sets default ACLs on the config directory. Restrict a new database before writing.
        if ($creating) kft_require(chmod($path, 0600));
        $db->exec('PRAGMA busy_timeout=1800');
        $db->exec('PRAGMA secure_delete=ON');
        $db->exec('CREATE TABLE IF NOT EXISTS directory_mode (pbx TEXT PRIMARY KEY)');
        $db->exec('CREATE TABLE IF NOT EXISTS contacts (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, numbers TEXT NOT NULL, revision INTEGER NOT NULL)');
        $db->exec("CREATE TABLE IF NOT EXISTS calls (
            pbx TEXT NOT NULL, extension TEXT NOT NULL, call_id TEXT NOT NULL, started INTEGER NOT NULL,
            number TEXT NOT NULL, name TEXT NOT NULL, kind TEXT NOT NULL,
            PRIMARY KEY (pbx,extension,call_id))");
        $db->exec('CREATE INDEX IF NOT EXISTS calls_time ON calls(started)');
        $db->exec('DELETE FROM calls WHERE started < ' . (time() - 30 * 86400));
        return $db;
    } finally {
        umask($previous);
    }
}

function kft_contacts(PDO $db, string $action, stdClass $data): never
{
    $id = $data->id ?? null;
    $revision = $data->revision ?? null;
    if ($action !== 'contacts' && ($action === 'remove-contact' || $id !== null)
        && (!is_int($id) || !is_int($revision) || $id < 1 || $revision < 1)) {
        kft_error('invalid_request', 'Ungültiger Kontakt.', 400);
    }
    if ($action === 'save-contact') {
        $name = is_string($data->name ?? null) ? trim($data->name) : '';
        if ($name === '' || strlen($name) > 512 || preg_match('/[\x00-\x1f\x7f]/', $name)
            || !is_array($data->numbers ?? null) || !$data->numbers) {
            kft_error('invalid_request', 'Bitte Name und Rufnummer eintragen.', 400);
        }
        $numbers = [];
        foreach ($data->numbers as $input) {
            $number = is_string($input) ? preg_replace('~[\s()./-]+~', '', $input) : '';
            if (!preg_match('/^\+?\d{1,32}$/D', $number)) {
                kft_error('invalid_request', 'Bitte jede Rufnummer prüfen.', 400);
            }
            if (!in_array($number, $numbers, true)) $numbers[] = $number;
        }
        $values = [$name, json_encode($numbers, JSON_THROW_ON_ERROR)];
        if ($id === null) {
            $db->prepare('INSERT INTO contacts(name,numbers,revision) VALUES(?,?,1)')->execute($values);
        } else {
            $change = $db->prepare('UPDATE contacts SET name=?,numbers=?,revision=revision+1 WHERE id=? AND revision=?');
            $change->execute([...$values, $id, $revision]);
        }
    } elseif ($action === 'remove-contact') {
        $change = $db->prepare('DELETE FROM contacts WHERE id=? AND revision=?');
        $change->execute([$id, $revision]);
    }
    if (isset($change) && !$change->rowCount()) {
        kft_error('conflict', 'Der Kontakt wurde zwischenzeitlich geändert oder gelöscht. Bitte neu öffnen.', 409);
    }
    $contacts = [];
    foreach ($db->query('SELECT * FROM contacts') as $row) {
        $contacts[] = ['id'=>(int)$row['id'], 'revision'=>(int)$row['revision'], 'name'=>$row['name'],
            'numbers'=>json_decode($row['numbers'], true, flags:JSON_THROW_ON_ERROR)];
    }
    kft_reply(['contacts'=>$contacts]);
}

/** Store only public peer data from the authenticated desk. Multiple tabs can observe the same call. */
function kft_observe(PDO $db, string $pbx, stdClass $desk): void
{
    if (!$desk->calls && empty($desk->outgoing) && empty($desk->events)) return;
    $ext = $desk->extension;
    $db->beginTransaction();
    $upsert = $db->prepare("INSERT INTO calls(pbx,extension,call_id,started,number,name,kind)
        VALUES(?,?,?,?,?,?,?) ON CONFLICT(pbx,extension,call_id) DO UPDATE SET
        started = MIN(started,excluded.started),
        number = CASE WHEN number = '' OR (excluded.kind = 'outgoing' AND excluded.number <> '') THEN excluded.number ELSE number END,
        name = CASE WHEN excluded.name <> '' THEN excluded.name ELSE name END,
        kind = CASE WHEN kind = 'outgoing' OR excluded.kind = 'outgoing' THEN 'outgoing'
                    WHEN kind = 'answered' OR excluded.kind = 'answered' THEN 'answered'
                    WHEN kind = 'elsewhere' OR excluded.kind = 'elsewhere' THEN 'elsewhere'
                    WHEN kind = 'missed' THEN kind ELSE excluded.kind END");
    foreach ($desk->outgoing ?? [] as $job) {
        if (empty($job->call_id)) continue;
        $started = strtotime($job->created_at ?? '') ?: time();
        $upsert->execute([$pbx,$ext,$job->call_id,$started,$job->number ?? '','','outgoing']);
    }
    foreach ($desk->calls as $call) {
        $name = $call->name ?? '';
        $names = array_filter(array_column($call->treffer ?? [], 'name'));
        if ($names && ($name === '' || count($names) > 1)) $name = implode(' oder ', $names);
        $kind = $call->state === 'connected' ? 'answered' : 'offered';
        $upsert->execute([$pbx,$ext,$call->id,time(),$call->peer_number ?? $call->number ?? '',$name,$kind]);
    }
    // A very short offer may only appear as an event. Events carry no peer number.
    foreach ($desk->events ?? [] as $event) {
        if (($event->extension ?? '') !== $ext || !in_array($event->role ?? '', ['employee','consult_target'], true)) continue;
        if (in_array($event->phase, ['connected','consulting','target_connected','returned'], true)) $kind = 'answered';
        elseif ($event->phase === 'leg_ended') $kind = match ($event->reason ?? '') {
            'answered_elsewhere' => 'elsewhere', 'state_lost','unknown' => 'offered', default => 'missed',
        };
        elseif (in_array($event->phase, ['dialing','ringing','answered'], true)) $kind = 'offered';
        else continue;
        $started = strtotime($event->at ?? '') ?: time();
        $upsert->execute([$pbx,$ext,$event->call_id,$started,'','',$kind]);
    }
    $db->commit();
}

function kft_history(PDO $db, string $pbx, stdClass $desk): never
{
    $query = $db->prepare('SELECT call_id,started,number,name,kind FROM calls
        WHERE pbx=? AND extension=? AND started>=? ORDER BY started DESC, rowid DESC');
    $query->execute([$pbx,$desk->extension,time() - 30 * 86400]);
    $rows = [];
    $active = array_column($desk->calls, 'id');
    foreach ($query as $row) {
        if (in_array($row['call_id'], $active, true)) continue;
        if ($row['kind'] === 'offered') {
            $row['kind'] = ($desk->call_control_version ?? 1) === 2 ? 'unknown' : 'missed';
        }
        $rows[] = ['started'=>(int)$row['started'], 'number'=>$row['number'], 'name'=>$row['name'], 'kind'=>$row['kind']];
    }
    kft_reply(['extension'=>$desk->extension, 'entries'=>$rows]);
}

function kft_capabilities(string $url, string $token, array $headers, bool $legacyAllowed): array
{
    [$status, , $result] = kft_middleware($url . '/api/v1/practice/capabilities', $token, '{"abfrage":"telefonie"}', $headers);
    // A legacy unknown_client only permits a read-only AMI desk check. A 404 is ambiguous.
    if ($legacyAllowed && $status === 400 && ($result->error->code ?? '') === 'unknown_client') {
        return ['call_control_version'=>1, 'verify_legacy'=>true];
    }
    kft_require($status === 200 && !isset($result->error) && !property_exists($result, 'phone_selection') && in_array($result->call_control_version ?? null, [1,2], true));
    $caps = ['call_control_version'=>$result->call_control_version];
    $fields = ['directory_available', 'workplace_bound', 'desk_available', 'reason_code'];
    $flags = array_intersect_key((array)$result, array_flip($fields));
    if (!$flags) return $caps; // Manual configuration.
    kft_require($result->call_control_version === 2 && count($flags) === count($fields)
        && is_bool($result->directory_available) && is_bool($result->workplace_bound) && is_bool($result->desk_available)
        && (!$result->workplace_bound || $headers !== []));
    $reasons = !$result->directory_available ? ['directory_unavailable']
        : (!$result->workplace_bound ? ['workplace_unassigned','workplace_forbidden']
            : ($result->desk_available ? [null] : ['desk_unavailable']));
    kft_require(in_array($result->reason_code, $reasons, true)
        && (!$result->desk_available || ($result->directory_available && $result->workplace_bound)));
    return $caps + $flags;
}

function kft_token($path, ?string $root): string
{
    kft_require(kft_outside_webroot($path, $root) && (fileperms($path) & 0777) === 0600);
    $token = @file_get_contents($path, false, null, 0, 67);
    kft_require(is_string($token) && preg_match('/^[a-fA-F0-9]{64}(?:\r?\n)?$/D', $token) === 1);
    return trim($token);
}

/** Resolve only a public extension. Never use a browser-supplied client ID as a credential. */
function kft_resolve_phone(string $number, string $url, string $baseToken, array $clients, array $defs): string
{
    [$status, $age, $result] = kft_middleware($url . '/api/v1/telephony/overview', $baseToken, null);
    kft_require($status === 200);
    $view = kft_overview(kft_project($result, $defs['Overview'], $defs), $age);
    foreach ($view->extensions as $ext) {
        if ($ext->id !== $number) continue;
        // Existing named clients may use a different ID for the same GDT number.
        $mapped = array_values(array_filter($clients, static fn($c) => $c->extension === $ext->id));
        if (count($mapped) === 1) return $mapped[0]->id;
        if (count($mapped) > 1 && ($clients[$number]->extension ?? null) !== $number) {
            kft_error('client_forbidden', 'Für dieses Telefon gibt es keine eindeutige Zuordnung.', 409);
        }
        return $ext->id;
    }
    kft_error('phone_unknown', 'Die gewählte Nebenstelle ist nicht mehr im Verzeichnis.', 409);
}

function kft_verify_phone($desk, ?string $client, ?string $selected): void
{
    kft_require(($desk->call_control_version ?? null) === 2 && ($desk->client_id ?? null) === $client);
    if (($desk->available ?? false) !== true) kft_error('desk_unavailable', 'Telefonstatus nicht verfügbar.', 503);
    $own = array_values(array_filter($desk->extensions ?? [], static fn($ext) => ($ext->own_phone ?? false) === true));
    if (count($own) !== 1 || ($own[0]->id ?? null) !== ($desk->extension ?? null)
        || ($selected !== null && $desk->extension !== $selected)) {
        kft_error('client_forbidden', 'Die Anlage bestätigt die gewählte Nebenstelle nicht.', 403);
    }
}

// In directory mode a phone belongs to the authenticated user or, without a
// personal login, to this PHP session. Never use a display name as a credential.
function kft_server_value(string $key): string
{
    $value = $_SERVER[$key] ?? getenv($key);
    return is_string($value) ? $value : '';
}

function kft_user_id(string $pbx, string $token, string $auth, ?string $context): string
{
    return hash_hmac('sha256', "app-phone\0".$pbx."\0".($auth === '' ? "session:".$context : "account:".$auth), $token);
}

function kft_directory_caps(stdClass $result, ?string $expected, int $revision): array
{
    kft_require(($result->call_control_version ?? null) === 2 && ($result->phone_selection ?? null) === 'directory'
        && is_array($result->permissions ?? null) && !array_diff($result->permissions, ['read','dial','transfer'])
        && is_bool($result->directory_available ?? null) && is_bool($result->desk_available ?? null)
        && property_exists($result,'extension') && $result->extension === $expected
        && ($result->phone_bound ?? null) === ($expected !== null)
        && $result->desk_available === ($expected !== null && $result->directory_available)
        && property_exists($result,'reason_code') && is_bool($result->gdt_available ?? null)
        && property_exists($result,'gdt_reason_code') && ($result->gdt_available ? $result->gdt_reason_code === null
            : in_array($result->gdt_reason_code,['gdt_unassigned','gdt_ambiguous'],true)));
    $reason = !$result->directory_available ? 'directory_unavailable' :
        (!in_array('read',$result->permissions,true) ? 'phone_forbidden' : ($expected === null ? 'phone_unselected' : null));
    kft_require($result->reason_code === $reason);
    // In particular, never pass through selection from select-phone.
    return ['phone_revision'=>$revision] + array_intersect_key((array)$result, array_flip([
        'call_control_version','phone_selection','permissions','directory_available','extension',
        'phone_bound','desk_available','reason_code','gdt_available','gdt_reason_code'
    ]));
}

function kft_directory_error(string $code, int $status): never
{
    $message = match ($code) {
        'phone_removed' => 'Nebenstelle entfernt oder neu angelegt. Bitte erneut auswählen.',
        'selection_changed' => 'Telefonwahl geändert. Bitte die Nebenstelle erneut auswählen.',
        'phone_forbidden' => 'Telefonsteuerung nicht freigegeben.',
        'phone_unselected' => 'Bitte ein Telefon auswählen.',
        'gdt_unassigned' => 'Für diesen Rechner ist kein GDT-Ziel eingerichtet.',
        'gdt_ambiguous' => 'Das GDT-Ziel dieses Rechners ist nicht eindeutig.',
        'invalid_target' => 'Dieses Rufziel ist nicht freigegeben.',
        'extension_busy' => 'Das Telefon ist belegt.',
        'call_conflict' => 'Der Gesprächsstand hat sich geändert.',
        'revision_conflict', 'pbx_restarted' => 'Anlagenstatus geändert. Telefon wird erneut geprüft.',
        'unauthenticated' => 'Telefoniezugang nicht bestätigt.',
        'request_not_found' => 'Telefonauftrag nicht gefunden.',
        default => 'Telefonfunktion derzeit nicht verfügbar.',
    };
    kft_error($code, $message, in_array($status,[400,401,403,404,409,503,504],true) ? $status : 503);
}

function kft_directory_public(mixed $value): void
{
    if (!is_object($value) && !is_array($value)) return;
    foreach ($value as $key=>$child) {
        kft_require(!in_array($key, ['selection','user','session','_owner','instance_id','client_id',
            'source_extension','mobile','token','authorization','installation_id'],true));
        kft_directory_public($child);
    }
}

// Recheck the session after network I/O. A late reply must not revoke a newer
// choice, even when the new phone has the same number as the previous one.
function kft_directory_lock(string $pbx, string $csrf, array $phone): void
{
    session_start();
    if (($_SESSION['telephony_csrf'] ?? null) !== $csrf || ($_SESSION['kft_directory'][$pbx] ?? null) !== $phone) {
        session_write_close();
        kft_directory_error('selection_changed',409);
    }
}

function kft_directory(array $config, string $url, string $token, string $pbx, string $csrf,
                       string $action, string $operation, stdClass $data, array $defs): never
{
    $auth = kft_server_value('KIENZLEFON_AUTH_USER');
    $gdt = kft_server_value('KIENZLEFON_GDT_EXTENSION');
    if (!kft_matches($gdt,$defs['ExtensionId'],$defs)) $gdt = '';
    session_start();
    if (($_SESSION['telephony_csrf'] ?? null) !== $csrf) kft_error('csrf_failed','Telefonie-Sitzung abgelaufen.',403);
    $prior = $_SESSION['kft_directory'][$pbx] ?? [];
    $context = $auth === '' ? ($prior['anonymous'] ?? bin2hex(random_bytes(32))) : null;
    $user = kft_user_id($pbx,$token,$auth,$context);
    if (($prior['user'] ?? null) !== $user) {
        $prior = ['user'=>$user,'anonymous'=>$context,'revision'=>($prior['revision'] ?? 0)+1];
        $_SESSION['kft_directory'][$pbx] = $prior;
        unset($_SESSION['kft_phones'][$pbx]);
    }
    $_SESSION['kft_v2'] = true;
    session_write_close();
    $revision = $prior['revision'];
    $ext = $prior['extension'] ?? null;
    $select = $action === 'select-phone';
    $release = $action === 'release-phone';
    $patient = $action === 'patient';
    $probe = $action === 'capabilities';
    if (!$probe && ($data->phone_revision ?? null) !== $revision) kft_directory_error('selection_changed',409);
    $headers = ['X-Kienzlefon-Pbx-Id: '.$pbx, 'X-Kienzlefon-User: '.$user];
    if (($patient || $probe || $select || $release) && $gdt !== '') $headers[] = 'X-Kienzlefon-GDT-Extension: '.$gdt;
    if ($select) {
        $ext = $data->extension ?? null;
        if (!is_string($ext) || !kft_matches($ext,$defs['ExtensionId'],$defs)) kft_error('invalid_request','Ungültige Nebenstelle.',400);
    } elseif (!$patient) {
        if (!$probe && ($data->extension ?? null) !== $ext) kft_directory_error('selection_changed',409);
        if ($ext !== null) $headers[] = 'X-Kienzlefon-Selection: '.$prior['selection'];
        elseif (!$probe) kft_directory_error('phone_unselected',409);
    }
    $payload = $probe ? ['abfrage'=>'telefonie'] : [];
    if (!$patient && $ext !== null) $payload['extension'] = $ext;
    $payload += kft_fields($operation,$data,2);
    [$status, , $result] = kft_middleware($url.'/api/v1/practice/'.$operation, $token,
        json_encode($payload,JSON_THROW_ON_ERROR), $headers);
    kft_directory_lock($pbx,$csrf,$prior);
    if ($status !== 200 || !is_object($result) || isset($result->error)) {
        $code = $result->error->code ?? 'state_unavailable';
        if (!is_string($code) || !preg_match('/^[a-z_]{1,48}$/D',$code)) $code = 'state_unavailable';
        if (!$patient && !$select && ($code === 'selection_changed' || $code === 'phone_removed'
            || ($code === 'phone_forbidden' && ($probe || $operation === 'desk')))) {
            unset($prior['selection'],$prior['extension']);
            $prior['revision']++;
            $_SESSION['kft_directory'][$pbx] = $prior;
        }
        session_write_close();
        kft_directory_error($code,$status);
    }
    if ($probe || $select || $release) {
        $caps = kft_directory_caps($result,$release ? null : $ext,$revision);
        if ($select) {
            kft_require($caps['desk_available'] && $caps['reason_code'] === null && is_string($result->selection ?? null)
                && preg_match('/^[a-f0-9]{64}$/D',$result->selection));
            $prior['selection'] = $result->selection;
            $prior['extension'] = $ext;
        }
        if ($release) {
            unset($prior['selection'],$prior['extension']);
            if ($auth === '') {
                $prior['anonymous'] = bin2hex(random_bytes(32));
                $prior['user'] = kft_user_id($pbx,$token,'',$prior['anonymous']);
            }
        }
        if (!$probe) {
            $caps['phone_revision'] = ++$prior['revision'];
            $_SESSION['kft_directory'][$pbx] = $prior;
        }
        session_write_close();
        kft_reply($caps);
    }
    session_write_close();
    kft_directory_public($result);
    if ($patient) {
        kft_require($gdt !== '' && ($result->gdt_extension ?? null) === $gdt
            && isset($data->request_id) && ($result->request_id ?? null) === $data->request_id);
        kft_reply($result);
    }
    kft_require(($result->extension ?? null) === $ext);
    $scope = 'directory:'.hash('sha256',$pbx."\0".$user."\0".$prior['selection']);
    if ($operation === 'desk') {
        kft_require(is_array($result->calls ?? null) && is_array($result->extensions ?? null));
        kft_verify_phone($result,null,$ext);
        kft_store_desk($config,$scope,$action,$data,$result);
    } else {
        kft_require(isset($data->request_id) && ($result->request_id ?? null) === $data->request_id);
        if ($operation === 'dial' && ($result->state ?? '') === 'accepted' && !empty($result->call_id)) {
            kft_store_dial($config,$scope,$result,$result);
        }
    }
    kft_reply($result);
}

function kft_fields(string $operation, stdClass $data, int $version): array
{
    $fields = match ($operation) {
        'dial' => $version === 2 ? ['request_id','target_type','target'] : ['request_id','number'],
        'transfer' => ['request_id','call_id','mode','target_type','target'],
        'complete','cancel' => ['request_id','transfer_id'],
        'patient' => ['request_id','number','patient_number'],
        'request' => ['request_id'],
        default => []
    };
    return array_intersect_key((array)$data, array_flip($fields));
}

function kft_store_dial(array $config, string $scope, stdClass $job, stdClass $result): void
{
    try {
        kft_observe(kft_phone_db($config), $scope, (object)['extension'=>$job->extension, 'calls'=>[], 'outgoing'=>[$job]]);
    } catch (Throwable) {
        // A storage error must never turn a submitted dial into a failed command.
        $result->storage_available = false;
    }
}

function kft_store_desk(array $config, string $scope, string $action, stdClass $data, stdClass $result): void
{
    try {
        $db = kft_phone_db($config);
        kft_observe($db,$scope,$result);
        if (in_array($action,['contacts','save-contact','remove-contact'],true)) kft_contacts($db,$action,$data);
        if ($action === 'history') kft_history($db,$scope,$result);
    } catch (Throwable) {
        if ($action !== 'desk') kft_error('storage_unavailable', 'Telefoniespeicher nicht verfügbar.', 503);
        $result->storage_available = false;
    }
}

function kft_handle(): never
{
    $action = $_GET['action'] ?? '';
    $endpoints = ['bootstrap' => '', 'routing-access' => '', 'status' => '/api/v1/telephony/overview', 'routing' => '/api/v1/extension-routing',
        'request' => '/api/v1/extension-routing/requests/'];
    $contacts = in_array($action, ['contacts','save-contact','remove-contact'], true);
    $desk = $contacts || in_array($action, ['capabilities','select-phone','release-phone','desk','dial','patient','transfer','cancel','complete','call-request','history'], true);
    if ($desk) {
        $operation = match ($action) {
            'call-request' => 'request', 'contacts','save-contact','remove-contact','history' => 'desk',
            default => $action
        };
        $endpoints[$action] = '/api/v1/practice/' . $operation;
    }
    if (!is_string($action) || !isset($endpoints[$action])) kft_error('not_found', 'Telefonie-Aktion unbekannt.', 404);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $allowed = ($desk || $action === 'routing') ? 'POST' : 'GET';
    if ($method !== $allowed) {
        header('Allow: ' . $allowed);
        kft_error('method_not_allowed', 'Methode nicht erlaubt.', 405);
    }
    $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__) ?: null;
    $configPath = getenv('KIENZLEFON_TELEPHONY_CONFIG') ?: '/etc/kienzlefon-app/telephony-config.php';
    if (!kft_outside_webroot($configPath, $root)) kft_error('not_supported', 'Telefonie ist nicht eingerichtet.', 501);
    $config = require $configPath;
    if (($config['enabled'] ?? false) !== true) kft_error('not_supported', 'Telefonie ist deaktiviert.', 501);
    $schema = json_decode((string)@file_get_contents(__DIR__ . '/telepraxis-telephony-schema.json'), true);
    $defs = $schema['$defs'] ?? [];
    kft_require(isset($defs['Overview'], $defs['RoutingCommand']));
    $clients = [];
    foreach ($config['clients'] ?? [] as $client) {
        $client = kft_project((object)$client, $defs['AppClient'], $defs, true);
        kft_require(!isset($clients[$client->id]));
        $clients[$client->id] = $client;
    }
    session_start([
        'cookie_httponly' => true, 'cookie_samesite' => 'Strict',
        'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
    $routingAction = in_array($action, ['routing-access', 'routing', 'request'], true);
    $workplace = '';
    if ($routingAction && !empty($config['pbx_id'])) {
        // The editable Telefon field cannot attest a routing identity.
        // A deployment can bind a named station in the web server (never an HTTP header).
        $workplace = $_SERVER['KIENZLEFON_WORKPLACE_ID'] ?? getenv('KIENZLEFON_WORKPLACE_ID');
        if ($workplace === false || $workplace === '') {
            $_SESSION['kft_routing_station'] ??= 'app-' . bin2hex(random_bytes(16));
            $workplace = $_SESSION['kft_routing_station'];
        }
        kft_require(kft_matches($workplace, $defs['ClientId'], $defs));
    }
    if ($action === 'bootstrap') {
        $_SESSION['telephony_csrf'] ??= bin2hex(random_bytes(32));
        $csrf = $_SESSION['telephony_csrf'];
        session_write_close();
        $boot = ['schema_version' => 1, 'csrf_token' => $csrf, 'clients' => array_values($clients)];
        if (($_GET['display'] ?? null) === '1') {
            $boot['workplace_actions'] = isset($config['token_file']) && is_readable($config['token_file'] . '.workplace');
        }
        kft_reply($boot);
    }
    $csrf = $_SESSION['telephony_csrf'] ?? null;
    $directoryMode = isset($_SESSION['kft_directory'][$config['pbx_id'] ?? '']);
    $v2Session = !empty($_SESSION['kft_v2']);
    $phones = $_SESSION['kft_phones'][$config['pbx_id'] ?? ''] ?? [];
    session_write_close();
    if ($action === 'routing-access' && empty($config['pbx_id'])) kft_reply(['legacy' => true]);
    if ($routingAction && !empty($config['pbx_id']) && !is_string($csrf)) {
        kft_error('csrf_failed', 'Telefonie-Sitzung abgelaufen.', 403);
    }
    if (isset($config['asterisk_snapshot'])) {
        if ($action !== 'status') kft_error('not_supported', 'Die lokale Nebenstellenanzeige ist schreibgeschützt.', 501);
        $snapshot = $config['asterisk_snapshot'];
        if (!kft_outside_webroot($snapshot, $root)) kft_error('state_unavailable', 'Asterisk-Status fehlt.', 503);
        $raw = @file_get_contents($snapshot, false, null, 0, 2097153);
        kft_require(is_string($raw) && strlen($raw) <= 2097152);
        $view = kft_project(json_decode($raw, false, 16), $defs['Overview'], $defs);
        $generated = new DateTimeImmutable($view->generated_at);
        $age = (int)ceil((microtime(true) - (float)$generated->format('U.u')) * 1000);
        if ($age < 0 || $age >= 10000) kft_error('state_unavailable', 'Asterisk-Status ist veraltet.', 503);
        kft_reply(kft_overview($view, $age));
    }
    $path = $endpoints[$action];
    $body = null;
    if ($action === 'routing' || $desk) {
        if (!kft_same_origin()) kft_error('forbidden_origin', 'Fremder Web-Ursprung.', 403);
        if (!is_string($csrf) || !hash_equals($csrf, $_SERVER['HTTP_X_KIENZLEFON_CSRF'] ?? '')) {
            kft_error('csrf_failed', 'Telefonie-Sitzung abgelaufen.', 403);
        }
        if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
            kft_error('json_required', 'JSON wird erwartet.', 415);
        }
        $raw = (string)file_get_contents('php://input', false, null, 0, 8193);
        if (strlen($raw) > 8192) kft_error('payload_too_large', 'Telefonie-Auftrag ist zu groß.', 413);
        if ($desk) {
            $data = json_decode($raw);
            if (!is_object($data)) kft_error('invalid_request', 'Ungültiger Telefonauftrag.', 400);
        } else {
            try {
                $command = kft_project(json_decode($raw, false, 16), $defs['RoutingCommand'], $defs, true);
                kft_require(explode(':', $command->expected_revision)[1] === $command->pbx_epoch);
            } catch (UnexpectedValueException $error) {
                kft_error('invalid_request', 'Ungültiger Telefonie-Auftrag.', 400);
            }
        }
        $body = $raw;
    } elseif ($action === 'request') {
        $id = $_GET['request_id'] ?? '';
        if (!kft_matches($id, $defs['UUID'], $defs)) kft_error('invalid_request', 'Ungültige Auftrags-ID.', 400);
        $path .= $id;
    }
    $url = $config['middleware_url'] ?? '';
    $parsed = is_string($url) ? parse_url($url) : false;
    kft_require(is_array($parsed) && in_array($parsed['scheme'] ?? null, ['http', 'https'], true)
        && isset($parsed['host']) && !array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parsed)));
    $tokenPath = $config['token_file'] ?? null;
    if ($desk && is_string($tokenPath)) $tokenPath .= '.workplace';
    $token = kft_token($tokenPath, $root);
    kft_require(function_exists('curl_init'));
    $url = rtrim($url, '/');
    $headers = [];
    $access = null;
    if ($desk) {
        // Detect directory mode before resolving any legacy bookmark or station.
        $pbx = $config['pbx_id'] ?? '';
        if (is_string($pbx) && kft_matches($pbx,$defs['PbxId'],$defs)) {
            if (!$directoryMode && ($action === 'capabilities' || in_array($action,['select-phone','release-phone'],true))) {
                [$probeStatus, , $probe] = kft_middleware($url.'/api/v1/practice/capabilities',$token,'{"abfrage":"telefonie"}');
                kft_require($probeStatus === 200 && is_object($probe) && !isset($probe->error)
                    && in_array($probe->call_control_version ?? null,[1,2],true));
                if (property_exists($probe,'phone_selection')) {
                    kft_directory_caps($probe,null,0);
                    $db = kft_phone_db($config);
                    $db->prepare('INSERT OR IGNORE INTO directory_mode(pbx) VALUES(?)')->execute([$pbx]);
                    $directoryMode = true;
                }
            }
            if (!$directoryMode && ($db = kft_phone_db($config,true))) {
                $known = $db->prepare('SELECT 1 FROM directory_mode WHERE pbx=?');
                $known->execute([$pbx]);
                $directoryMode = (bool)$known->fetchColumn();
                $known->closeCursor();
            }
            if ($directoryMode) kft_directory($config,$url,$token,$pbx,$csrf,$action,$operation,$data,$defs);
        }
        if (in_array($action,['select-phone','release-phone'],true) || isset($data->phone_revision)) {
            kft_directory_error('selection_changed',409);
        }
        // An existing server binding remains a default until the user chooses a phone.
        $station = $_SERVER['KIENZLEFON_WORKPLACE_ID'] ?? getenv('KIENZLEFON_WORKPLACE_ID');
        $selected = $data->phone_extension ?? null;
        if ($selected !== null) {
            if (!is_string($selected) || ($selected !== '' && !kft_matches($selected, $defs['ExtensionId'], $defs))) {
                kft_error('invalid_request', 'Ungültige Nebenstelle.', 400);
            }
            $station = null;
            if ($selected !== '' && kft_matches($pbx, $defs['PbxId'], $defs)) {
                $station = $action === 'capabilities'
                    ? kft_resolve_phone($selected, $url, kft_token($config['token_file'], $root), $clients, $defs)
                    : ($phones[$selected] ?? null);
                if ($station === null) kft_error('session_changed', 'Bitte die Nebenstelle erneut bestätigen.', 409);
            }
        }
        if (is_string($station) && kft_matches($station, $defs['ClientId'], $defs)
            && is_string($pbx) && kft_matches($pbx, $defs['PbxId'], $defs)) {
            $headers = ['X-Kienzlefon-Pbx-Id: ' . $pbx, 'X-Kienzlefon-Workplace: ' . $station];
        }
        $caps = kft_capabilities($url, $token, $headers, $selected === null && !$v2Session && $pbx === '' && ($data->call_control_version ?? 1) === 1);
        $version = $caps['call_control_version'];
        $remember = $action === 'capabilities' && $selected !== null && $headers && ($caps['workplace_bound'] ?? true);
        if ($version === 2 && (!$v2Session || $remember)) {
            // Pin v2 across reloads without holding the PHP session lock while contacting the middleware.
            session_start();
            if (($_SESSION['telephony_csrf'] ?? null) !== $csrf) kft_error('csrf_failed', 'Telefonie-Sitzung abgelaufen.', 403);
            $_SESSION['kft_v2'] = true;
            if ($remember) $_SESSION['kft_phones'][$pbx][$selected] = $station;
            session_write_close();
        }
        if ($version === 1 && ($v2Session || $selected !== null)) kft_error('session_changed', 'Telefonie-Version hat sich geändert.', 409);
        if ($version === 1) $headers = [];
        $bound = $headers !== [] && ($caps['workplace_bound'] ?? true);
        $client = $version === 2 ? ($bound ? $station : null) : ($data->client_id ?? '');
        $verifyLegacy = $caps['verify_legacy'] ?? false;
        unset($caps['verify_legacy']);
        if ($action === 'capabilities') {
            kft_reply($caps + ['client_id'=>$version === 2 ? $client : null]);
        }
        if ($version === 2 && (!$bound || !($caps['desk_available'] ?? true))) {
            $reason = $caps['reason_code'] ?? 'workplace_unassigned';
            $unavailable = in_array($reason, ['directory_unavailable','desk_unavailable'], true);
            kft_error($reason, $unavailable ? 'Telefonstatus nicht verfügbar.' : 'Kein freigegebenes Telefon zugeordnet.', $unavailable ? 503 : 403);
        }
        if (!is_string($client) || !kft_matches($client, $defs['ClientId'], $defs)) {
            kft_error('invalid_request', 'Bitte das registrierte Telefon auswählen.', 400);
        }
        if ($version === 2 && isset($data->client_id) && $data->client_id !== $client) {
            kft_error('client_forbidden', 'Der Arbeitsplatz stimmt nicht mit dieser Sitzung überein.', 403);
        }
        if (($data->call_control_version ?? $version) !== $version) {
            kft_error('session_changed', 'Die Telefonzuordnung hat sich geändert. Bitte neu laden.', 409);
        }
        if ($selected !== null && !in_array($operation, ['desk','request'], true)) {
            // A named mapping may have changed since the last poll. Check before dialing or writing GDT.
            [$checkStatus, , $check] = kft_middleware($url . '/api/v1/practice/desk', $token,
                json_encode(['client_id'=>$client], JSON_THROW_ON_ERROR), $headers);
            kft_require($checkStatus === 200);
            kft_verify_phone($check, $client, $selected);
        }
        if ($verifyLegacy && $operation !== 'desk') {
            [$legacyStatus, , $legacy] = kft_middleware($url . '/api/v1/practice/desk', $token,
                json_encode(['client_id'=>$client], JSON_THROW_ON_ERROR));
            kft_require($legacyStatus === 200 && ($legacy->client_id ?? null) === $client
                && ($legacy->call_control_version ?? 1) === 1 && is_array($legacy->calls ?? null)
                && kft_matches($legacy->extension ?? null, $defs['ExtensionId'], $defs));
        }
        $payload = ['client_id'=>$client] + kft_fields($operation,$data,$version);
        if ($operation === 'request' && $version !== 2) kft_error('not_supported', 'Auftragsabfrage nicht verfügbar.', 501);
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
    }
    if ($routingAction) {
        $access = kft_routing_access($config, $clients, $workplace, $url, $token, $defs);
        if ($action === 'routing-access') kft_reply($access === null ? ['legacy' => true] : ['client_id' => $access['client_id']]);
        if ($access !== null) {
            if ($access['client_id'] === null || ($action === 'routing' && $command->client_id !== $workplace)) {
                kft_error('client_forbidden', 'Diese Sitzung ist für Rufgruppen nicht freigegeben.', 403);
            }
            $headers = ['X-Kienzlefon-Pbx-Id: ' . $access['pbx_id'], 'X-Kienzlefon-Workplace: ' . $workplace];
        } elseif ($action === 'routing' && !isset($clients[$command->client_id])) {
            kft_error('client_forbidden', 'Keine Freigabe zum Ändern der Rufgruppen.', 403);
        }
    }
    [$status, $age, $result] = kft_middleware($url . $path, $token, $body, $headers);
    if ($desk) {
        if ($status < 200 || $status >= 300 || !is_object($result)) {
            $message = is_string($result->error ?? null) ? $result->error : ($result->error->message ?? 'Telefonfunktion nicht verfügbar.');
            kft_error($result->error->code ?? 'workplace_error', $message, in_array($status, [400,401,403,404,409,501,503,504], true) ? $status : 503);
        }
        if ($operation === 'dial' && isset($result->extension, $result->number, $result->request_id)
            && ($version === 1 || (($result->state ?? '') === 'accepted' && !empty($result->call_id)))
            && ($result->client_id ?? null) === $client && $result->request_id === ($data->request_id ?? null)) {
            // Save the public target immediately, even if the browser closes before the next desk poll.
            // Legacy desk lacks outgoing[]. Its originate channel uses kf-<request_id> as Linkedid.
            $job = clone $result;
            if ($version === 1) $job->call_id = 'kf-' . $result->request_id;
            kft_store_dial($config,$pbx,$job,$result);
        }
        if ($operation === 'desk') {
            kft_require(($result->client_id ?? null) === $client && is_string($result->extension ?? null)
                && kft_matches($result->extension, $defs['ExtensionId'], $defs) && is_array($result->calls ?? null)
                && ($result->call_control_version ?? 1) === $version);
            if ($version === 2 && ($result->available ?? false) === true) {
                kft_verify_phone($result, $client, $selected);
            }
            if ($version === 2 && ($result->available ?? false) !== true) {
                if ($action === 'desk') kft_reply(['client_id'=>$client,'call_control_version'=>2,'available'=>false]);
                kft_error('state_unavailable', 'Telefonstatus nicht verfügbar.', 503);
            }
            kft_store_desk($config,$pbx,$action,$data,$result);
        }
        kft_reply($result, $status);
    }
    if ($status === 401 || ($status === 403 && in_array($result->error->code ?? '', ['forbidden_network', 'forbidden_origin'], true))) {
        kft_error('upstream_authentication_failed', 'Middleware lehnt den Dienstzugang ab.', 503);
    }
    if ($action === 'status' && $status === 200) {
        $view = kft_overview(kft_project($result, $defs['Overview'], $defs), $age);
        if (($_GET['display'] ?? null) === '1') $view->ai_enabled = ($result->ai_enabled ?? false) === true;
        kft_reply($view);
    }
    if ($status === 404 && !($result instanceof stdClass) && $action !== 'request') {
        kft_error('not_supported', 'Middleware unterstützt diese Telefonie-Schnittstelle noch nicht.', 501);
    }
    kft_require(in_array($status, [200, 202, 400, 403, 404, 405, 409, 413, 415, 501, 503, 504], true));
    if (is_object($result) && property_exists($result, 'request')) {
        $answer = kft_project($result, $defs['CommandResponse'], $defs);
        if ($answer->request !== null) {
            kft_require(($answer->error == $answer->request->error)
                && explode(':', $answer->request->expected_revision)[1] === $answer->request->pbx_epoch
                && ($answer->request->result_revision === null || explode(':', $answer->request->result_revision)[1] === $answer->request->pbx_epoch)
                && ($action !== 'request' || $answer->request->request_id === $id)
                && ($action !== 'routing' || $answer->request->request_id === $command->request_id)
                && ($access !== null ? $answer->request->client_id === $workplace : isset($clients[$answer->request->client_id])));
        }
        kft_reply($answer, $status);
    }
    kft_require($status >= 400);
    kft_reply(kft_project($result, $defs['ErrorResponse'], $defs), $status);
}

/** Process only open local entries. Network I/O never holds the shared inbox lock. */
function tp_lookup_numbers(array $entry): array
{
    $numbers = [];
    $payload = tp_payload($entry);
    foreach (['telefon', 'anrufer_id', 'id'] as $field) {
        $raw = $payload[$field] ?? null;
        if (!is_string($raw) || !preg_match('~^\+?[\d\s()./-]+$~D', trim($raw))) continue;
        $number = preg_replace('~[\s()./-]+~', '', trim($raw));
        if (!preg_match('/^\+?\d{5,17}$/D', $number)) continue;
        $number = preg_replace('/^(\+49|0049)0(?=\d)/', '$1', $number);
        if (str_starts_with($number, '00')) $number = '+' . substr($number, 2);
        elseif (str_starts_with($number, '0')) $number = '+49' . substr($number, 1);
        elseif (str_starts_with($number, '49') && strlen($number) >= 9 && $number[2] !== '0') $number = '+' . $number;
        $numbers[$number][] = $field;
    }
    return $numbers;
}

function tp_saved_lookups(array $entry): array
{
    $rows = $entry['app']['rufnummernaufloesung'] ?? null;
    return is_array($rows) ? array_column($rows, null, 'nummer') : [];
}

function tp_lookup_open(?array $entry): bool
{
    return $entry !== null && empty($entry['app']['deleted'])
        && in_array($entry['app']['status'] ?? 'neu', ['neu', 'in_bearbeitung'], true);
}

function tp_lookup_needs_names(array $row): bool
{
    if (!empty($row['namensfelder_geprueft'])) return false;
    foreach ($row['treffer'] ?? [] as $hit) {
        if (!isset($hit['vorname'], $hit['nachname'])) return true;
    }
    return false;
}

/** Enrich the original matches without changing their membership, order or timestamp. */
function tp_lookup_add_names(array $row, array $matches): array
{
    foreach ($row['treffer'] as &$hit) {
        if (isset($hit['vorname'], $hit['nachname'])) continue;
        $same = array_values(array_filter($matches, static fn($p) =>
            isset($p->vorname, $p->nachname) && $p->name === ($hit['name'] ?? null)
            && $p->patientennummer === ($hit['patientennummer'] ?? null)
            && ($p->patientennummer !== null || $p->geburtsdatum === ($hit['geburtsdatum'] ?? null))));
        if (count($same) === 1) {
            $hit['vorname'] = $same[0]->vorname;
            $hit['nachname'] = $same[0]->nachname;
        }
    }
    unset($hit);
    $row['namensfelder_geprueft'] = true;
    return $row;
}

function tp_resolve_inbox(): void
{
    $configPath = getenv('KIENZLEFON_TELEPHONY_CONFIG') ?: '/etc/kienzlefon-app/telephony-config.php';
    if (!kft_outside_webroot($configPath, __DIR__)) return;
    $config = require $configPath;
    if (empty($config['enabled']) || empty($config['token_file']) || empty($config['middleware_url'])) return;
    // Expire the existing phone history even when no browser is polling the desk.
    try { kft_phone_db($config, true); } catch (Throwable) { /* Independent of the inbox lookup. */ }
    $tokenPath = $config['token_file'] . '.lookup';
    if (!is_file($tokenPath)) return;
    $url = parse_url($config['middleware_url']);
    if (!kft_outside_webroot($tokenPath, __DIR__) || (fileperms($tokenPath) & 0777) !== 0600 ||
        !isset($url['host']) || !in_array($url['scheme'] ?? '', ['http','https'], true) ||
        array_intersect(['user','pass','fragment','query'], array_keys($url))) throw new RuntimeException('Konfiguration ungültig.');
    $token = trim((string)file_get_contents($tokenPath, false, null, 0, 67));
    if (!preg_match('/^[a-f0-9]{64}$/Di', $token)) throw new RuntimeException('Lesezugang ungültig.');
    $worker = fopen(__FILE__, 'rb');
    if (!$worker || !flock($worker, LOCK_EX | LOCK_NB)) return;
    $failed = false;
    $nameFieldsAvailable = null;
    $lookupUrl = rtrim($config['middleware_url'], '/') . '/api/v1/practice/lookup';
    foreach (glob(TELEPRAXIS_INBOX_DIR . '/*.json') ?: [] as $path) {
        if (is_link($path) || !is_file($path)) continue;
        $entry = tp_read_json_file($path);
        if ($entry === null || !empty($entry['app']['deleted'])) continue;
        $open = tp_lookup_open($entry);
        $saved = tp_saved_lookups($entry);
        $entryNumbers = tp_lookup_numbers($entry);
        $numbers = $open ? $entryNumbers : [];
        foreach ($saved as $number => $row) {
            if (tp_lookup_needs_names($row)) $numbers[$number] ??= $row['nummernfelder'] ?? [];
        }
        if ($open && array_diff_key($entryNumbers, $saved)) {
            $lock = tp_inbox_lock();
            try {
                clearstatcache(true, $path);
                $latest = !is_link($path) && is_file($path) ? tp_read_json_file($path) : null;
                if (!tp_lookup_open($latest) || tp_lookup_numbers($latest) !== $entryNumbers) continue;
                $saved = tp_saved_lookups($latest);
                foreach (array_diff_key($entryNumbers, $saved) as $number => $fields) {
                    $saved[$number] = ['nummer'=>(string)$number, 'nummernfelder'=>$fields, 'quelle'=>'T2med',
                        'stand'=>null, 'status'=>'ausstehend', 'treffer'=>[]];
                }
                if (!is_array($latest['app'] ?? null)) $latest['app'] = [];
                $latest['app']['rufnummernaufloesung'] = array_values($saved);
                tp_write_entry_atomic($path, $latest);
                $entry = $latest;
            } finally { flock($lock, LOCK_UN); fclose($lock); }
        }
        foreach ($numbers as $number => $fields) {
            $number = (string)$number;
            $legacy = isset($saved[$number]) && tp_lookup_needs_names($saved[$number]);
            if (!$legacy && (!$open || (isset($saved[$number]) && ($saved[$number]['status'] ?? '') !== 'ausstehend'))) continue;
            if ($legacy && $nameFieldsAvailable === null) {
                [$probeStatus, , $probe] = kft_middleware($lookupUrl, $token, '{"abfrage":"namensfelder"}');
                $nameFieldsAvailable = $probeStatus === 200 && ($probe->namensfelder ?? false) === true;
            }
            if ($legacy && !$nameFieldsAvailable) continue;
            [$status, , $result] = kft_middleware($lookupUrl, $token, json_encode(['number'=>$number]));
            if ($status === 400) {
                $outcome = 'keine_externe_nummer';
                $matches = [];
            } else {
                if (!in_array($status, [200,503,504], true)) throw new RuntimeException('Lesezugang nicht verfügbar.');
                $outcome = ['resolved'=>'ein_treffer','ambiguous'=>'mehrere_treffer','not_found'=>'kein_treffer'][$result->status ?? ''] ?? null;
                if ($status !== 200 || !$outcome || !is_array($result->treffer ?? null)) { $failed = true; continue; }
                $matches = $result->treffer;
                $nameFieldsAvailable = ($result->namensfelder ?? false) === true;
            }
            $lock = tp_inbox_lock();
            try {
                clearstatcache(true, $path);
                $latest = is_file($path) && !is_link($path) ? tp_read_json_file($path) : null;
                if ($latest === null || !empty($latest['app']['deleted']) || (!$legacy && !tp_lookup_open($latest))
                    || ($entry['id'] ?? null) !== ($latest['id'] ?? null) || ($entry['received_at'] ?? null) !== ($latest['received_at'] ?? null)
                    || tp_lookup_numbers($latest) !== $entryNumbers) continue;
                $items = tp_saved_lookups($latest);
                if ($legacy) {
                    if (($items[$number] ?? null) !== $saved[$number]) continue;
                    if ($status !== 400 && !$nameFieldsAvailable) continue;
                    $items[$number] = tp_lookup_add_names($saved[$number], $matches);
                } else {
                    $items[$number] = ['nummer'=>$number, 'nummernfelder'=>$fields, 'quelle'=>'T2med',
                        'stand'=>tp_now_iso(), 'status'=>$outcome, 'treffer'=>$matches];
                }
                $latest['app']['rufnummernaufloesung'] = array_values($items);
                tp_write_entry_atomic($path, $latest);
            } finally { flock($lock, LOCK_UN); fclose($lock); }
        }
    }
    if ($failed) throw new RuntimeException('Offene Auflösungen werden nachgeholt.');
}

if (defined('TELEPRAXIS_LOOKUP_JOB')) return;
try {
    kft_handle();
} catch (Throwable $error) {
    kft_error('state_unavailable', 'Telefonie derzeit nicht verfügbar.', 503);
}
