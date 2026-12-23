<?php
/*
 * telepraxis-app.php
 * Version: 4.1.1
 *
 * Fortgeführter Changelog (niemals entfernen, nur ergänzen):
 * - v4.1.1: Die Nebenstellenliste lässt sich per Checkbox dauerhaft offen halten.
 *   Der Browser merkt sich die Einstellung. Bei fixierter Liste schaltet T nur die Tastenkürzel um.
 * - v4.1.0: Offene Anrufe mit gleicher Rückrufnummer in der Ansicht zusammenfassen.
 *   - Übersicht mit Anrufzahl, Namenshinweis und gemeinsamer Dringlichkeitsanzeige.
 *   - Anrufe in der Bearbeitung nach Eingangszeit anzeigen und neue Nachrichten hervorheben.
 *   - Namen, Teilanliegen, Kommentare, SMS, Dringlichkeit und Abschluss bleiben je Anruf getrennt.
 *   - Gemeinsames Öffnen, Zurücksetzen, Drucken und Kopieren ohne Zusammenführen der Dateien.
 * - v4.0.4: Ein Lesezeichen mit arbeitsplatz ohne benutzer behält den aktuellen Benutzer bei.
 *   Ein im selben Tab per Link vorgegebener Name hat bis zum Speichern oder Öffnen der App ohne Vorgaben Vorrang.
 * - v4.0.3: Bei Vorgängen in Bearbeitung zeigt die Übersicht alle gespeicherten Kommentare direkt in Karten und Tabellen an.
 *   - Kommentare bleiben nach „Zurücksetzen“, „Fertig“ und „Wiederherstellen“ in der jeweiligen Übersicht sichtbar.
 * - v4.0.2: Nummern mit Kopierknopf und Anrufhinweis. Die Telefonwahl bleibt beim Eintragen oder Wechseln des Benutzers erhalten.
 *   - Feste Zähler für aktuelle Anrufer und Warteschleife. Neue Reihenfolge, farbige Tageszählung und orange Warnleiste bei fehlenden Angaben.
 *   - „Dringend“ zählt nur aktive, noch nicht abgeschlossene Vorgänge.
 *   - In der mittleren Spalte stehen dringende Vorgänge zuerst, danach neue und zuletzt die übrigen Vorgänge in Bearbeitung.
 * - v4.0.1: SMS-Dienst im App-Installer einrichten, starten und prüfen.
 * - v4.0.0: Gemeinsame SMS-Vorlagen mit Bearbeitung und Zeichenzähler.
 *   Die SMS-API für Kienzlesms nutzt den bestehenden Versandworker.
 * - v3.9.10: Der Aktenaufruf verwendet die bestätigte Nebenstelle als GDT-Ziel.
 *   Die Middleware legt den nummerierten Unterordner bei Bedarf beim Schreiben an.
 * - v3.9.9: Karten in „Abgeschlossen“ behalten die für ihren Inhalt nötige Höhe.
 *   Normal und ROT nutzen das Rufgruppenrecht der Installation. Der Installer
 *   prüft die GDT-Freigabe bei lokaler T2med-Middleware und ergänzt fehlende Einträge.
 * - v3.9.8: Bookmark-Links enthalten wieder die gewählte Nebenstelle.
 *   Die App prüft sie vor der Übernahme über die Middleware.
 * - v3.9.7: Der Installer zeigt beide öffentlichen Schlüssel an und prüft
 *   den SSH-Zugang zum Quellserver vor dem ersten Start des Abholers.
 * - v3.9.6: Meldungen über fehlgeschlagene Anrufe und Vermittlungsergebnisse
 *   verschwinden nach 30 Sekunden oder per ×. Laufende Rücksprachen bleiben bedienbar.
 * - v3.9.5: Persönliche Telefonwahl aus dem Fon-Verzeichnis mit T2med 1.8.
 *   Getrennter GDT-Aufruf und nur die gewählte Nummer in der Kopfzeile.
 * - v3.9.4: Telefon aus dem Nebenstellenverzeichnis wählen und lokal merken.
 *   Die automatische Aktualisierung erhält unveränderte Karten, Tabellen, Zähler und Nebenstellen.
 * - v3.9.3: Nebenstellen unabhängig von der Telefonzuordnung anzeigen. Gesprächssteuerung mit T2med 1.6.2 absichern.
 * - v3.9.3: Telefonbuch, Wahlfeld und Wahlwiederholung belegen zwei Nebenstellenfelder. Rechter Ring ausgefüllt.
 * - v3.9.2: Gemeinsame Modulschnittstelle 1 für Einrichtung, Status, Bestandsprüfung und Updates.
 * - v3.9.1: V öffnet das Telefonbuch auch bei aktiver Nebenstellenauswahl. B wählt die elfte Kachel.
 * - v3.9: Gesprächssteuerung für Kienzlefon 3.0, Wahlfeld, Wahlwiederholung und gemeinsames Telefonbuch.
 *   Direkte Vermittlung und Rücksprache auch mit externen Zielen. Tasten für Nebenstellen und Navigation in „Neu“.
 * - v3.8.4: Nebenstellen sind numerisch sortiert. Dezente Statusfarben und eine gemeinsame Zeile für Name und Nummer sparen Platz.
 *   Die Anrufanzeige richtet Status, Namensknöpfe, Rufnummer und Vermittlung mit gleichmäßigen Abständen aus.
 * - v3.8.3: Das Feld für das eigene Telefon heißt „Telefon“. Gespeicherte Zuordnungen und Lesezeichen mit arbeitsplatz bleiben kompatibel.
 * - v3.8.2: Rufgruppen-Haken verwenden die Arbeitsplatzfreigabe der gekoppelten Telefonanlage. Der App-Server bestätigt Praxis und Arbeitsplatz beim Schalten und beim Ergebnisabruf.
 * - v3.8.1: T2med-Namen einzeilig als „Nachname, Vorname“. Rufnummern nutzen bei Bedarf eine eigene Zeile und zeigen bei Kürzung die ganze Nummer im Tooltip.
 * - v3.8: Gelbe Klingel- und grüne Gesprächsbubble öffnen die gewählte T2med-Akte. Mehrere Treffer sind mit „oder“ getrennt.
 *   Bei bekanntem Namen steht die Rufnummer dahinter in Klammern, bei unbekanntem Anrufer allein.
 * - v3.8: Geöffnetes Hamburger-Menü über Nebenstellen und Papierkorbpfeil gelegt.
 * - v3.8: Kategorie auf Karten oben rechts neben „Auswählen“ angeordnet. T klappt die Nebenstellen auf und zu.
 * - v3.8: Arbeitsplatztelefonie mit Vermittlung, Tastaturwahl und einmaliger T2med-Rufnummernauflösung für offene Vorgänge.
 * - 2026-11-19 (v3.7): Papierkorb schützt Vorgänge in Bearbeitung und nummeriert belegte Zieldateinamen beim Verschieben und Wiederherstellen.
 * - 2026-11-19 (v3.7): Einzeilige Zählerleiste mit platzabhängiger Anzeige. Gesetzte Benutzer- und Platzfelder werden in der Kopfzeile ausgeblendet.
 * - v3.7 (2026-11-18)
 *   - Mehrfach-Anliegen v1 mit Teilabschlüssen und einem zuständigen Bearbeiter pro Vorgang.
 *   - Audio-Beilagen aus der Inbox und verzögertes Laden des separaten Papierkorbs.
 *   - Kompakte Telefonieübersicht und optionale Rufgruppensteuerung über Vertrag 1.0.2.
 * - Feature-Branch recording-miniplayer (unveröffentlicht; Version bleibt 3.6):
 *   - Ein einklappbarer HTML5-Player pro Kienzlefon-WAV-Segment, auch bei mehreren Medikamenten.
 *   - Optionale statische recordings/-Freigabe; Audioelemente bleiben bei Polling-Updates erhalten.
 * - v3.6 (2026-10-12)
 *   - Optionale T2med-Middleware über Einstellungen im Dateikopf: Telefonnummer wählt, kleiner „Akte“-Knopf öffnet die Patientenakte.
 *   - Benutzer und Platz getrennt in Kopfzeile und Menü: Benutzer ist Bearbeiter, Platz wird als client_id an die Middleware übergeben.
 *   - Benutzerbezogene Vorgänge, Kommentare und SMS; vorhandene Bearbeiterangaben bleiben als Rückfallwerte erhalten.
 *   - Bookmarks mit benutzer und/oder arbeitsplatz; bei Teil-Bookmarks bleibt das andere Feld bewusst leer. Beide Angaben werden separat im Browser gespeichert.
 * - v3.5 (2026-09-29)
 *   - SMS-Funktionen als neue App-Version freigegeben: persistente Versandqueue, eigenständiger Empfangsworker und sichere Routerbereinigung.
 *   - Weitere SMS zum zuletzt angelegten offenen Vorgang als farbige chronologische Kommentare mit Benachrichtigungston; automatische Bestätigung nur für die erste SMS je Vorgang und nur an vollständige deutsche Rufnummern.
 *   - Gemeinsame Inbox-Sperre und atomare Dateischreibvorgänge für App und Worker; bestehende Vorgänge, Kommentare und Papierkorb bleiben erhalten.
 * - 2026-09-29 (Version unverändert: 3.4.2)
 *   - Benachrichtigungston auch für neue SMS-Kommentare in bestehenden Vorgängen; bekannte SMS lösen beim Polling keinen weiteren Ton aus.
 * - 2026-09-29 (Version unverändert: 3.4.2)
 *   - Weitere eingegangene SMS farbig im chronologischen Kommentarverlauf dargestellt; gemeinsame Inbox-Sperre und atomare Änderungen schützen vor gleichzeitigen Worker-Zugriffen.
 * - 2026-09-29 (Version unverändert: 3.4.2)
 *   - SMS-Queue als dritten aktiven Versandweg integriert; Webanfragen speichern Aufträge ohne Routerwartezeit, Versandstatus erscheint bei der Karte.
 * - 2026-09-29 (Version unverändert: 3.4.2)
 *   - Produktname in Kopfzeile und Browsertitel auf "kienzlefon app" umgestellt; Dateinamen und technische Bezeichner bleiben unverändert.
 * - v3.4.2 (2026-07-11)
 *   - Eigene Kategorie "Termin" ergänzt; Termine werden wie Überweisungen sortiert und zeigen Terminwunsch/Grund als Haupttext.
 *   - Webformular-Termine werden nun als typ "termin" statt als "sonstiges" verarbeitet.
 * - v3.4.1 (2026-06-25)
 *   - Adminpasswortvergleich toleriert versehentliche Leerzeichen/Zeilenumbrueche aus Installer-Patches.
 * - v3.4 (2026-06-25)
 *   - SMS-Integration für Karten in „In Bearbeitung“ ergänzt: SMS-Button nur bei vorhandener Rückrufnummer, aufklappbares SMS-Feld analog zum Kommentarfeld und Eintrag der versendeten SMS als Kommentar.
 *   - SMS-Versand über separate Funktionsdatei telepraxis-sms.php angebunden, damit die App-Datei schlank bleibt; der Versand läuft per AJAX mit Sendestatus, damit das Interface während der FRITZ!Box-Wartezeit bedienbar bleibt.
 * - v3.3.2 (2026-06-25)
 *   - Darstellungsfix für die rechte Spalte: Vorschautexte in der Tabellenansicht „Abgeschlossen“ werden nun wie in „Neu“ begrenzt; lange ununterbrochene Inhalte brechen in Tabellen- und Kartenvorschauen sauber um.
 * - v3.3.1 (2026-04-14)
 *   - Ausblendelogik der oberen Leiste korrigiert: Der linke Titelblock und das Hamburger-Menü rechts bleiben nun immer sichtbar; bei Platzmangel werden ausschließlich der Mittelteil mit den Statuschips und die zusätzliche Schaltfläche „Abgeschlossen anzeigen“ ausgeblendet.
 * - v3.3 (2026-04-14)
 *   - Im Bereich „In Bearbeitung“ wurde der Löschknopf wie besprochen entfernt; Karten dort bieten nun kein direktes Löschen mehr an.
 *   - Für Löschaktionen in „Abgeschlossen“ wurden Rückfragen ergänzt: sowohl Einzelaktionen als auch Sammelaktionen fragen nun vor dem Verschieben in den Papierkorb nach.
 *   - „Abgeschlossen anzeigen“ wurde zusätzlich wieder in die obere Leiste direkt links neben das Hamburger-Menü aufgenommen; die Anzeige ist mit der Menü-Checkbox synchronisiert und blendet sich bei Platzmangel aus.
 * - v3.2 (2026-04-14)
 *   - Papierkorb-Pfeilknopf neu positioniert: bei geschlossenem Papierkorb als frei schwebender Overlay-Button mittig am unteren Fensterrand ohne Platzreservierung, bei geöffnetem Papierkorb direkt in dessen Titelleiste.
 *   - Pfeilrichtung des Papierkorb-Knopfes an den Zustand angepasst: geschlossen zeigt nach oben, geöffnet nach unten.
 *   - Platz-Bereich im Hamburger-Menü ohne Umbruch nach „Speichern“ verdichtet; die Aktionszeile mit Speichern, Bookmark-Link und Öffnen bleibt nun zusammen.
 * - v3.1 (2026-04-14)
 *   - Platz-Placeholder auf „z.B. "Julia", "anm-li" oder "Dr. Meier"“ angepasst.
 *   - Platz-Eingabefeld ohne gesetzten Platz so verbreitert, dass der Placeholder vollständig sichtbar bleibt.
 *   - „Papierkorb anzeigen“ wird im Hamburger-Menü nur noch bei aktivem Admin-Zugang eingeblendet.
 *   - Zusätzlicher Papierkorb-Pfeilknopf ergänzt; Kopfzeile optisch verfeinert: nur „telepraxis-app“ ist hervorgehoben, Versions-/Autorenzeile wirkt dezenter.
 * - v3.0 (2026-04-14)
 *   - Oberes User-Interface platzsparend neu aufgebaut: eine einzeilige Kopfzeile mit Titel links, responsiver Statuszusammenfassung in der Mitte und Hamburger-Menü rechts; die Statuspunkte werden bei Platzmangel von hinten ausgeblendet und umbrechen nie.
 *   - Platz-Konzept überarbeitet: Wenn kein Platz gesetzt ist, erscheint das Eingabefeld als zweite Zeile oberhalb des Inhalts; bei gesetztem Platz bleibt die Eingabe nur noch im Hamburger-Menü verfügbar.
 *   - Hamburger-Menü ergänzt und strukturiert: Platz inkl. Bookmark-Link/Öffnen, Admin-Bereich, einzelne Anzeige-/Ton-Optionen sowie die Zähler für Neu, Dringend, In Bearbeitung und Abgeschlossen.
 *   - Placeholder für Platz auf „z.B. "Julia" oder "anmeldung-links" oder "Dr. Meier"“ erweitert.
 * - v2.9 (2026-04-02)
 *   - Darstellung in „In Bearbeitung“ weiter stabilisiert: Karten wachsen nun auch bei langen Kommentaren zuverlässig bis zum tatsächlichen Inhaltsende; Flex-Shrinking wurde für die Karten in der linken Spalte unterbunden.
 *   - Kommentartexte, mehrzeilige Inhalte und das Kommentarfeld erzwingen nun bei langen Wörtern oder eingefügten Blöcken saubere Umbrüche statt das Layout zu sprengen.
 *   - In der Tabellenansicht von „Neu“ wird die Vorschau nun auf drei Zeilen begrenzt; der vollständige Text bleibt per Tooltip verfügbar.
 * - v2.8 (2026-04-02)
 *   - Druckfunktion für Karten in Bearbeitung robust neu umgesetzt; der Druckdialog wird nun über ein verstecktes Druck-iframe ausgelöst statt über ein fragiles Popup-Fenster.
 *   - Karten in „Neu“ wachsen nun auch bei schmalem Fenster mit umbrechenden Button-Zeilen sauber mit; die starre Höhenbegrenzung wurde entfernt.
 *   - Karten in „In Bearbeitung“ wachsen beim geöffneten Kommentarfeld wieder sauber mit; automatische Abstände am unteren Kartenende werden dort nicht mehr erzwungen.
 *   - In „Neu“ wurde der Kopfzeilen-Button „Alle auswählen“ wie besprochen entfernt.
* - v2.7 (2026-04-02)
*   - Mitte, Abgeschlossen und Papierkorb wurden wieder auf den besprochenen Funktionsstand gebracht und sind nun erneut zwischen Karten- und Tabellenansicht umschaltbar, inklusive Checkboxen, Sammelaktionen und lokaler Speicherung der Ansichtsart.
*   - Tabellenansichten wurden platzsparend überarbeitet: Checkbox ohne Text, Name überall linksbündig, Eingangszeit unter dem Namen, Vorschautext immer sichtbar, Telefonspalte entfernt; Tabellenzeilen sind umrandet und farblich analog zu den Karten.
*   - Bereich „In Bearbeitung“ wurde stabilisiert: Kommentarfelder behalten bei Polling Fokus, Text und Cursorposition; „Fertig“ steht links; Druck- und Zwischenablage-Aktionen sind als Symbol-Buttons umgesetzt.
*   - Druckfunktion und Zwischenablageausgabe repariert; beide nutzen den vollständigen Karteninhalt als reinen Text inklusive deutlichem DRINGEND-Hinweis, Gesprächszusammenfassung, übermittelter Telefonnummer und Kommentaren.
*   - Neuer Button „Bookmark-Link“ beim Feld „Platz“: kopiert den platzbezogenen Link in die Zwischenablage; danach erscheint zusätzlich „Öffnen“.
*   - Browsertitel zeigt wieder dynamisch die Anzahl neuer Vorgänge; der Benachrichtigungston erfolgt nun viermal hintereinander, der letzte Ton dreifach lang.
 * - v2.5 (2026-04-02)
 *   - Bereich „In Bearbeitung“ erhielt eine Kommentarfunktion mit 3-zeiligem Eingabefeld, Speicherung beliebig vieler Kommentare im JSON mit Zeitstempel und Platz sowie Anzeige aller Kommentare unterhalb der übermittelten Telefonnummer.
 *   - Sichtbare UI-Bezeichnung „Arbeitsplatz“ wurde durchgängig zu „Platz“ umgestellt; interne Feld- und Variablennamen bleiben unverändert.
 *   - Karten in Bearbeitung erhielten die Zusatzaktionen „Kommentar“, „Drucken“ und „Karte in die Zwischenablage“.
 *   - Druck- und Zwischenablageausgabe umfassen nun die komplette Karte inklusive deutlichem Dringend-Hinweis, Gesprächszusammenfassung, übermittelter Telefonnummer und vorhandener Kommentare.
 * - v2.0 (2026-03-31)
 *   - Darstellungsbug in der linken Spalte behoben: Karten in Bearbeitung wachsen nun zuverlässig vollständig mit dem Inhalt, auch bei längeren Detailblöcken und Button-Reihen.
 * - v1.9 (2026-03-31)
 *   - Zustand aufgeklappter Gesprächszusammenfassungen wird nun pro Karte im Browser gemerkt und bleibt trotz Polling-Refresh erhalten.
 *   - Namenskopie im Header robuster umgesetzt; Klick auf den Namen kopiert wie besprochen „Nachname, Vorname JJJJ“.
 *   - Klick auf das Geburtsdatum kopiert nun immer das Geburtsdatum in die Zwischenablage.
 *   - In der linken Spalte wird die Namenszeile innerhalb der Karte linksbündig dargestellt.
 * - v1.8 (2026-03-31)
 *   - Karten in Bearbeitung wachsen nun immer mit dem Inhalt; keine fixe Begrenzung der Detailhöhe.
 *   - Block „Zusammenfassung des Gesprächs“ in Bearbeitung zunächst eingeklappt; Klick auf die Überschrift öffnet den Text im gleichen umrandeten Bereich.
 * - v1.7 (2026-03-31)
 *   - Header wieder auf den besprochenen Stand aus v1.5 zurückgeführt: vollständiger umrandeter Kopf über die ganze Kartenbreite.
 *   - Kategorien auf die besprochenen Anzeige-Kategorien festgelegt: Rückruf, Sonstiges, Rezept, Überweisung.
 *   - Geburtsdatum im Kopf nicht mehr fett dargestellt.
 *   - Parser/UI um aktuelle Request-Typen und Felder erweitert, inklusive id/anrufer_id als übermittelte Telefonnummer.
 *   - In Bearbeitung: neuer Block „Zusammenfassung des Gesprächs“ und Anzeige „Übermittelte Telefonnummer“ am Kartenende.
 *   - Vorschautext in Mitte/Abgeschlossen/Papierkorb nutzt zusammenfassung als Fallback, wenn typspezifische Felder leer sind.
 * - v1.6 (2026-03-31)
 *   - Unterstützung neuer Typen/Felder aus dem Telefonassistenten ergänzt.
 * - v1.5 (2026-03-30)
 *   - Bei in Bearbeitung steht „bei Arbeitsplatz“ in der untersten Headerzeile zwischen Dringend-Symbol und Eingangsdatum.
 * - v1.4 (2026-03-30)
 *   - Kategorie wieder umrandet, nicht fett; Body linksbündig; Karten minimal vergrößert; kompakte Texte mit Ellipsis und Tooltip.
 * - v1.3 (2026-03-30)
 *   - Kopf wieder als durchgehend umrandeter Vollbreiten-Header mit drei Zeilen umgesetzt.
 * - v1.2 (2026-03-30)
 *   - Namenszeile im Header mit Kopierfunktion und globaler Dringend-Sortierung ergänzt.
 * - v1.1 (2026-03-30)
 *   - Karteninhalt verschlankt und Button-Sets je Spalte angepasst.
 * - v1.0 (2026-03-30)
 *   - Erstversion als Ein-Datei-Webapp für JSON-Dateien aus ./inbox.
 */

declare(strict_types=1);

if (!(PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--resolve-inbox')) {
    session_start(PHP_SAPI === 'cli' ? [] : ['cookie_httponly'=>true, 'cookie_samesite'=>'Strict', 'use_strict_mode'=>true,
        'cookie_secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
date_default_timezone_set('Europe/Berlin');

define('TELEPRAXIS_APP', true);
require_once __DIR__ . '/telepraxis-sms.php';

const TELEPRAXIS_APP_NAME = 'kienzlefon app';
const TELEPRAXIS_APP_VERSION = '4.1.1';
const TELEPRAXIS_INBOX_DIR = __DIR__ . DIRECTORY_SEPARATOR . 'inbox';
const TELEPRAXIS_POLL_INTERVAL_MS = 5000;
const TELEPRAXIS_DEFAULT_TIMEZONE = 'Europe/Berlin';
const TELEPRAXIS_ADMIN_PASSWORD = 'bitte-aendern';
const TELEPRAXIS_WORKPLACE_MAXLEN = 64;
const TELEPRAXIS_USER_MAXLEN = 64;

// Optionale kienzlefon-t2med-Anbindung. Hier aktivieren und die eigene Basisadresse
// eintragen, z.B. http://middleware.example:8765 (ohne /waehlen oder Parameter).
// Die Telefonkennung aus der Kopfzeile ist die client_id; telefon kommt aus dem Vorgang.
const TELEPRAXIS_T2MED_ENABLED = false;
const TELEPRAXIS_T2MED_BASE_URL = '';

// Optional: URL-Pfad zum Webserver-Symlink auf den Kienzlefon-Ready-Spool.
// Beispiel: 'recordings' (relativ zur telepraxis-app.php). Leer = Player aus.
const TELEPRAXIS_RECORDINGS_BASE_URL = '';
const TELEPRAXIS_AUDIO_RETENTION_DAYS = 0;

function tp_now_iso(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(TELEPRAXIS_DEFAULT_TIMEZONE)))->format(DATE_ATOM);
}

function tp_h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tp_json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function tp_is_admin_enabled(): bool
{
    return tp_admin_password_value() !== '';
}

function tp_admin_password_value(): string
{
    return trim((string)TELEPRAXIS_ADMIN_PASSWORD);
}

function tp_is_admin(): bool
{
    return !empty($_SESSION['telepraxis_admin']) && $_SESSION['telepraxis_admin'] === true;
}

function tp_get_csrf_token(): string
{
    if (empty($_SESSION['telepraxis_csrf']) || !is_string($_SESSION['telepraxis_csrf'])) {
        $_SESSION['telepraxis_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['telepraxis_csrf'];
}

function tp_require_csrf(): void
{
    $token = (string)($_POST['csrf'] ?? '');
    if ($token === '' || !hash_equals(tp_get_csrf_token(), $token)) {
        tp_json_response(['ok' => false, 'error' => 'Ungültiger CSRF-Token.'], 400);
    }
}

function tp_sanitize_workplace(?string $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    $value = preg_replace('/[^a-zA-Z0-9_-]+/', '', $value) ?? '';
    return substr($value, 0, TELEPRAXIS_WORKPLACE_MAXLEN);
}

function tp_sanitize_user(?string $value): string
{
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$value) ?? '';
    $chars = preg_split('//u', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return implode('', array_slice($chars, 0, TELEPRAXIS_USER_MAXLEN));
}

function tp_normalize_phone(?string $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    $value = preg_replace('/[^\d+]/', '', $value) ?? '';
    if ($value === '') {
        return '';
    }

    if (strpos($value, '+49') === 0) {
        return '0' . substr($value, 3);
    }
    if (strpos($value, '0049') === 0) {
        return '0' . substr($value, 4);
    }
    if (strpos($value, '49') === 0 && (strlen($value) < 3 || $value[0] !== '0')) {
        return '0' . substr($value, 2);
    }
    if ($value[0] === '+') {
        return ltrim($value, '+');
    }
    return $value;
}

function tp_valid_tel_href(?string $value): string
{
    $normalized = tp_normalize_phone($value);
    if ($normalized === '') {
        return '';
    }
    return preg_match('/^[0-9]+$/', $normalized) ? $normalized : '';
}

function tp_format_datetime(?string $value, bool $practiceTime = false): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($value);
        if ($practiceTime) $date = $date->setTimezone(new DateTimeZone(TELEPRAXIS_DEFAULT_TIMEZONE));
        return $date->format('d.m.Y H:i');
    } catch (Throwable $e) {
        return $value;
    }
}

function tp_read_json_file(string $path): ?array
{
    if (!is_file($path)) {
        return null;
    }

    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return null;
    }

    try {
        if (!flock($fh, LOCK_SH)) {
            fclose($fh);
            return null;
        }
        $raw = stream_get_contents($fh) ?: '';
        flock($fh, LOCK_UN);
        fclose($fh);
    } catch (Throwable $e) {
        @flock($fh, LOCK_UN);
        @fclose($fh);
        return null;
    }

    if ($raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function tp_entry_default_app(array $entry): array
{
    $received = (string)($entry['received_at'] ?? tp_now_iso());
    return [
        'status' => 'neu',
        'dringend' => false,
        'deleted' => false,
        'status_updated_at' => $received,
        'status_updated_arbeitsplatz' => '',
        'last_action' => 'created',
        'completed_at' => null,
        'deleted_at' => null,
        'deleted_arbeitsplatz' => null,
        'in_bearbeitung_at' => null,
        'comments' => [],
    ];
}

function tp_ensure_entry_app(array $entry): array
{
    $defaults = tp_entry_default_app($entry);
    if (!isset($entry['app']) || !is_array($entry['app'])) {
        $entry['app'] = [];
    }
    if (!array_key_exists('status_updated_benutzer', $entry['app'])) {
        $entry['app']['status_updated_benutzer'] = tp_sanitize_user((string)($entry['app']['status_updated_arbeitsplatz'] ?? ''));
    }
    if (!array_key_exists('deleted_benutzer', $entry['app'])) {
        $entry['app']['deleted_benutzer'] = $entry['app']['deleted_arbeitsplatz'] ?? null;
    }
    $entry['app'] = array_merge($defaults, $entry['app']);

    if (!in_array($entry['app']['status'], ['neu', 'in_bearbeitung', 'abgeschlossen'], true)) {
        $entry['app']['status'] = 'neu';
    }
    $entry['app']['dringend'] = (bool)$entry['app']['dringend'];
    $entry['app']['deleted'] = (bool)$entry['app']['deleted'];
    $entry['app']['comments'] = tp_normalize_comments($entry['app']['comments'] ?? []);
    $entry['app']['bearbeiter'] = $entry['app']['status'] === 'in_bearbeitung'
        ? tp_sanitize_user((string)($entry['app']['bearbeiter'] ?? $entry['app']['status_updated_benutzer']))
        : '';
    return $entry;
}

function tp_normalize_comments($comments): array
{
    if (!is_array($comments)) {
        return [];
    }

    $normalized = [];
    foreach ($comments as $comment) {
        if (!is_array($comment)) {
            continue;
        }
        $isSms = ($comment['kind'] ?? '') === 'sms_received'
            && preg_match('/^[a-f0-9]{64}$/D', (string)($comment['sms_received_key'] ?? ''));
        $text = $isSms ? (string)($comment['text'] ?? '') : trim((string)($comment['text'] ?? ''));
        if ($text === '') {
            continue;
        }
        $item = [
            'text' => $text,
            'created_at' => (string)($comment['created_at'] ?? tp_now_iso()),
            'workplace' => tp_sanitize_workplace((string)($comment['workplace'] ?? '')),
        ];
        if (array_key_exists('benutzer', $comment)) {
            $item['benutzer'] = tp_sanitize_user((string)$comment['benutzer']);
        }
        if ($isSms) {
            $item['kind'] = 'sms_received';
            $item['sms_received_key'] = (string)$comment['sms_received_key'];
            $item['sms_sender'] = (string)($comment['sms_sender'] ?? '');
        }
        $normalized[] = $item;
    }

    return $normalized;
}

function tp_payload(array $entry): array
{
    return isset($entry['payload']) && is_array($entry['payload']) ? $entry['payload'] : [];
}

function tp_entry_typ(array $entry): string
{
    $typ = (string)($entry['typ'] ?? '');
    if ($typ === '' && isset($entry['payload']['typ'])) {
        $typ = (string)$entry['payload']['typ'];
    }
    return strtolower(trim($typ));
}

function tp_payload_value(array $payload, array $keys): string
{
    foreach ($keys as $key) {
        if (isset($payload[$key]) && is_scalar($payload[$key]) && trim((string)$payload[$key]) !== '') {
            return trim((string)$payload[$key]);
        }
    }
    return '';
}

function tp_anliegen_id($value): bool
{
    return is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $value) === 1;
}

/** Returns null for a legacy case and a structure with editable IDs for v1 cases. */
function tp_anliegen(array $entry): ?array
{
    $payload = tp_payload($entry);
    if (($entry['typ'] ?? null) !== 'mehrere_anliegen' && ($payload['typ'] ?? null) !== 'mehrere_anliegen') {
        return null;
    }
    $items = $payload['anliegen_liste'] ?? null;
    $valid = ($entry['typ'] ?? null) === 'mehrere_anliegen'
        && ($payload['typ'] ?? null) === 'mehrere_anliegen'
        && ($payload['anliegen_schema_version'] ?? null) === 1
        && tp_anliegen_id($payload['_kienzlefon']['vorgang_id'] ?? null)
        && is_array($items) && array_is_list($items) && count($items) >= 2;
    $parts = [];
    $ids = [];
    foreach (is_array($items) ? $items : [] as $item) {
        if (!is_array($item)) {
            $valid = false;
            if (is_string($item) && trim($item) !== '') {
                $parts[] = ['id' => '', 'label' => 'Anliegen', 'body' => $item, 'done' => false, 'completed_by' => '', 'completed_at' => ''];
            }
            continue;
        }
        $id = $item['anliegen_id'] ?? null;
        $type = $item['typ'] ?? null;
        $idValid = tp_anliegen_id($id);
        if (!$idValid || isset($ids[$id]) || !is_string($type) || trim($type) === '') {
            $valid = false;
        }
        if ($idValid) $ids[$id] = true;
        $type = is_string($type) ? trim($type) : '';
        $category = tp_entry_category_key(['typ' => $type]);
        $label = $category === 'rueckruf' && !preg_match('/^(rueckruf|fallback)_/', $type)
            ? ($type ?: 'Anliegen') : tp_category_label($category);
        $texts = [];
        foreach ($item as $key => $value) {
            if ($key === 'anliegen_id' || $key === 'typ' || !is_scalar($value) || trim((string)$value) === '') continue;
            $texts[] = (string)$value;
        }
        $done = $idValid ? ($entry['app']['anliegen_status'][$id] ?? null) : null;
        $parts[] = [
            'id' => $idValid ? $id : '', 'label' => $label,
            'body' => implode("\n", $texts),
            'done' => is_array($done),
            'completed_by' => (string)($done['benutzer'] ?? ''),
            'completed_at' => tp_format_datetime((string)($done['completed_at'] ?? '')),
        ];
    }
    return ['valid' => $valid, 'parts' => $parts,
        'complete' => $valid && count(array_filter($parts, static fn($part) => $part['done'])) === count($parts)];
}

function tp_require_bearbeiter(array $entry, string $user): void
{
    if ($entry['app']['status'] === 'in_bearbeitung' && $entry['app']['bearbeiter'] !== ''
        && $entry['app']['bearbeiter'] !== $user) {
        throw new DomainException('Der Vorgang ist bei einem anderen Bearbeiter. Bitte Ansicht aktualisieren.');
    }
}

function tp_entry_callback_phone_raw(array $entry): string
{
    return tp_payload_value(tp_payload($entry), ['telefon']);
}

// Nur eindeutige Rückrufnummern verknüpfen, niemals die ersatzweise angezeigte Anrufer-ID.
function tp_callback_key(array $entry): string
{
    $raw = tp_entry_callback_phone_raw($entry);
    if (!preg_match('/^\+?[\d ()\/.\x{00a0}-]+$/uD', $raw)) return '';
    $number = preg_replace('/[^\d+]/', '', $raw);
    if (!is_string($number)) return '';
    if (preg_match('/^(?:\+|00)?49(0?[1-9]\d+)$/D', $number, $match)) {
        $number = '0' . ltrim($match[1], '0');
    } elseif (str_starts_with($number, '+')) {
        $number = '00' . substr($number, 1);
    }
    return preg_match('/^(?:00)?[0-9]{5,15}$/D', $number) && trim($number, '0') !== '' ? $number : '';
}

function tp_entry_category_key(array $entry): string
{
    $typ = tp_entry_typ($entry);
    if ($typ === 'rezeptbestellung' || strpos($typ, 'rezept') !== false) {
        return 'rezept';
    }
    if ($typ === 'ueb_req' || strpos($typ, 'ueberweisung') !== false || strpos($typ, 'überweisung') !== false) {
        return 'ueberweisung';
    }
    if ($typ === 'termin') {
        return 'termin';
    }
    if ($typ === 'sonstiges') {
        return 'sonstiges';
    }
    return 'rueckruf';
}

function tp_category_label(string $key): string
{
    switch ($key) {
        case 'rezept':
            return 'Rezept';
        case 'ueberweisung':
            return 'Überweisung';
        case 'termin':
            return 'Termin';
        case 'sonstiges':
            return 'Sonstiges';
        default:
            return 'Rückruf';
    }
}

function tp_category_order(string $key): int
{
    switch ($key) {
        case 'rueckruf':
        case 'sonstiges':
            return 0;
        case 'ueberweisung':
        case 'termin':
            return 1;
        case 'rezept':
            return 2;
        default:
            return 9;
    }
}

function tp_birth_year(?string $birthDate): string
{
    $birthDate = trim((string)$birthDate);
    if ($birthDate === '') {
        return '';
    }
    if (preg_match('/^\d{2}\.\d{2}\.(\d{4})$/', $birthDate, $m)) {
        return $m[1];
    }
    if (preg_match('/^(\d{4})-\d{2}-\d{2}$/', $birthDate, $m)) {
        return $m[1];
    }
    return '';
}

function tp_person_strings(array $payload): array
{
    $firstName = tp_payload_value($payload, ['vorname']);
    $lastName = tp_payload_value($payload, ['nachname']);
    $singleName = tp_payload_value($payload, ['name']);
    $birthDate = tp_payload_value($payload, ['geburtsdatum']);

    $nameMain = '';
    if ($lastName !== '' || $firstName !== '') {
        $nameMain = trim($lastName . ', ' . $firstName, ' ,');
    } elseif ($singleName !== '') {
        $nameMain = $singleName;
    }

    $display = $nameMain;
    if ($nameMain !== '' && $birthDate !== '') {
        $display .= ' ' . $birthDate;
    }

    $copy = $nameMain;
    $year = tp_birth_year($birthDate);
    if ($copy !== '' && $year !== '') {
        $copy .= ' ' . $year;
    }

    return [
        'name_main' => $nameMain,
        'name_extra' => in_array($singleName, [$nameMain, trim($firstName . ' ' . $lastName)], true) ? '' : $singleName,
        'birth_date' => $birthDate,
        'display' => $display,
        'copy' => $copy,
    ];
}

function tp_build_main_text(array $entry): string
{
    $payload = tp_payload($entry);
    $typ = tp_entry_typ($entry);

    $summary = tp_payload_value($payload, ['zusammenfassung']);
    $medikamente = tp_payload_value($payload, ['medikamente']);
    $fachrichtung = tp_payload_value($payload, ['fachrichtung']);
    $grund = tp_payload_value($payload, ['grund']);
    $anliegen = tp_payload_value($payload, ['anliegen']);

    if ($typ === 'rezeptbestellung' || strpos($typ, 'rezept') !== false) {
        return $medikamente !== '' ? $medikamente : ($summary !== '' ? $summary : '—');
    }

    if ($typ === 'ueb_req') {
        $parts = [];
        if ($fachrichtung !== '') {
            $parts[] = $fachrichtung;
        }
        if ($grund !== '') {
            $parts[] = $grund;
        }
        if ($parts !== []) {
            return implode(' – ', $parts);
        }
        return $summary !== '' ? $summary : '—';
    }

    if ($typ === 'termin') {
        return $grund !== '' ? $grund : ($anliegen !== '' ? $anliegen : ($summary !== '' ? $summary : '—'));
    }

    if (in_array($typ, ['rueckruf_tel_grund', 'rueckruf_details', 'fallback_name_tel_grund', 'fallback_vn_nn_grund'], true)) {
        return $grund !== '' ? $grund : ($summary !== '' ? $summary : '—');
    }

    if ($typ === 'sonstiges') {
        return $anliegen !== '' ? $anliegen : ($summary !== '' ? $summary : '—');
    }

    if ($typ === 'rueckruf_min') {
        return $summary !== '' ? $summary : 'Bitte zurückrufen.';
    }

    if ($typ === 'fallback_id_zusammenfassung') {
        return $summary !== '' ? $summary : '—';
    }

    return $summary !== '' ? $summary : ($grund !== '' ? $grund : ($anliegen !== '' ? $anliegen : '—'));
}

function tp_sms_queue_comments(string $fileName): array
{
    static $settings = null;
    static $unavailable = false;
    try {
        if ($unavailable) {
            throw new RuntimeException('Queue nicht erreichbar.');
        }
        if ($settings === null) {
            $settings = tp_sms_load_settings();
        }
        if (trim((string)($settings['queue']['database_path'] ?? '')) === '') {
            return [];
        }
        require_once __DIR__ . '/telepraxis-sms-queue.php';
        $jobs = tp_sms_queue_for_source($settings, $fileName);
        $comments = [];
        foreach ($jobs as $job) {
            $labels = [
                'pending' => 'zum Versand vorgemerkt',
                'sending' => 'wird gesendet',
                'accepted' => ($job['delivery_provider'] ?? 'fritz') === 'seven'
                    ? 'an seven.io übergeben' : 'an FRITZ!Box übergeben',
                'failed' => 'fehlgeschlagen – bitte prüfen',
                'uncertain' => 'Versand unklar – vor erneutem Versand prüfen',
            ];
            $label = $labels[$job['status']] ?? 'Status unbekannt – bitte prüfen';
            $comments[] = [
                'text' => 'SMS an ' . (string)$job['recipient'] . ' · ' . $label . ":\n" . (string)$job['message'],
                'created_at' => (string)$job['created_at'],
                'created_at_display' => tp_format_datetime((string)$job['created_at']),
                'workplace' => (string)$job['workplace'],
                // Die bestehende Queue-Spalte workplace transportiert weiterhin den Autor.
                'benutzer' => (string)$job['workplace'],
                'sms_job_id' => (string)$job['id'],
                'sms_status' => (string)$job['status'],
            ];
        }
        return $comments;
    } catch (Throwable $error) {
        $unavailable = true;
        return [[
            'text' => 'SMS-Queue-Status derzeit nicht verfügbar. Bereits vorgemerkte SMS nicht erneut absenden.',
            'created_at' => '', 'created_at_display' => '', 'workplace' => '',
        ]];
    }
}

function tp_audio_directory(array $entry, string $fileName): ?string
{
    $id = tp_payload($entry)['_kienzlefon']['vorgang_id'] ?? null;
    if (!tp_anliegen_id($id) || $fileName !== $id . '.json') return null;
    $root = TELEPRAXIS_INBOX_DIR . DIRECTORY_SEPARATOR . $id;
    $audio = $root . DIRECTORY_SEPARATOR . 'audio';
    if (is_link($root) || is_link($audio)) {
        throw new RuntimeException('Das Begleitverzeichnis der Aufnahmen ist ungültig.');
    }
    return $audio;
}

function tp_audio_due(string $directory): bool
{
    $created = @filemtime($directory);
    return TELEPRAXIS_AUDIO_RETENTION_DAYS > 0 && $created !== false
        && $created + TELEPRAXIS_AUDIO_RETENTION_DAYS * 86400 <= time();
}

/** The caller holds the shared inbox lock. */
function tp_remove_audio(array $entry, string $fileName): array
{
    $directory = tp_audio_directory($entry, $fileName);
    if ($directory === null) return $entry;
    if (is_dir($directory)) {
        $files = @scandir($directory);
        if ($files === false) throw new RuntimeException('Aufnahmen konnten nicht gelöscht werden. Bitte erneut versuchen.');
        foreach ($files as $name) {
            if (!preg_match('/\.wav$/iD', $name)) continue;
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            if (!is_file($path) || is_link($path) || !@unlink($path)) {
                throw new RuntimeException('Aufnahmen konnten nicht vollständig gelöscht werden. Bitte erneut versuchen.');
            }
        }
        tp_sync_entry_directory($directory);
        if (@rmdir($directory)) @rmdir(dirname($directory));
    }
    $entry['app']['audio_deleted_at'] ??= tp_now_iso();
    return $entry;
}

function tp_audio_path(array $entry, string $fileName, string $name): ?string
{
    if (!empty($entry['app']['deleted']) || !empty($entry['app']['audio_deleted_at'])
        || tp_audio_failed($entry) || !preg_match('/^[A-Za-z0-9_-]+\.wav$/D', $name)) return null;
    $directory = tp_audio_directory($entry, $fileName);
    if ($directory === null || !is_dir($directory) || tp_audio_due($directory)) return null;
    $path = $directory . DIRECTORY_SEPARATOR . $name;
    return is_file($path) && !is_link($path) ? $path : null;
}

function tp_audio_failed(array $entry): bool
{
    $audio = tp_payload($entry)['_kienzlefon']['audio_beilage'] ?? null;
    return ($audio['schema_version'] ?? null) === 1 && ($audio['status'] ?? null) === 'fehler'
        && ($audio['fehlercode'] ?? null) === 'audio_uebergabe_fehlgeschlagen';
}

function tp_stream_audio(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    $file = $_GET['file'] ?? null;
    $segment = $_GET['segment'] ?? null;
    $handle = false;
    try {
        if (is_string($file) && is_string($segment) && basename($file) === $file) {
            $path = tp_inbox_file_path($file);
            $entry = is_link($path) ? null : tp_read_json_file($path);
            if ($entry !== null) {
                foreach (tp_recording_segments($entry, $file) as $clip) {
                    if ($clip['file'] === 'audio/' . $segment) {
                        $audio = tp_audio_path($entry, $file, $segment);
                        if ($audio !== null) $handle = @fopen($audio, 'rb');
                        break;
                    }
                }
            }
        }
    } catch (RuntimeException $error) {
        // Filesystem details stay on the server.
    }
    session_write_close();
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if (!is_resource($handle)) {
        http_response_code(404);
        exit;
    }
    $size = fstat($handle)['size'] ?? 0;
    if ($size <= 0) {
        fclose($handle);
        http_response_code(404);
        exit;
    }
    $start = 0;
    $end = $size - 1;
    header('Content-Type: audio/wav');
    header('Accept-Ranges: bytes');
    $range = $_SERVER['HTTP_RANGE'] ?? '';
    if ($range !== '') {
        $valid = preg_match('/^bytes=(\d{0,18})-(\d{0,18})$/D', $range, $match)
            && ($match[1] !== '' || $match[2] !== '');
        if ($valid && $match[1] === '') {
            $start = max(0, $size - (int)$match[2]);
        } elseif ($valid) {
            $start = (int)$match[1];
            if ($match[2] !== '') $end = min($end, (int)$match[2]);
        }
        if (!$valid || $end < $start || fseek($handle, $start) !== 0) {
            header('Content-Range: bytes */' . $size);
            http_response_code(416);
            fclose($handle);
            exit;
        }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    $remaining = $end - $start + 1;
    header('Content-Length: ' . $remaining);
    while ($method === 'GET' && $remaining > 0 && !feof($handle) && !connection_aborted()) {
        $chunk = fread($handle, min(65536, $remaining));
        if ($chunk === false || $chunk === '') break;
        echo $chunk;
        $remaining -= strlen($chunk);
    }
    fclose($handle);
    exit;
}

function tp_recording_segments(array $entry, string $fileName): array
{
    if (!empty($entry['app']['deleted']) || !empty($entry['app']['audio_deleted_at']) || tp_audio_failed($entry)) return [];
    $base = trim(TELEPRAXIS_RECORDINGS_BASE_URL);
    $legacyEnabled = $base !== '' && preg_match('~^/?[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*$~D', $base);

    $payload = tp_payload($entry);
    $meta = $payload['_kienzlefon'] ?? null;
    if (!is_array($meta) || !isset($meta['audio']) || !is_array($meta['audio'])) {
        return [];
    }

    $callId = pathinfo($fileName, PATHINFO_FILENAME);
    if (!tp_anliegen_id($callId) || ($meta['vorgang_id'] ?? null) !== $callId) {
        return [];
    }
    try {
        $localDirectory = tp_audio_directory($entry, $fileName);
    } catch (RuntimeException $error) {
        return [];
    }
    $hasLocal = $localDirectory !== null && is_dir($localDirectory);
    if ($hasLocal && tp_audio_due($localDirectory)) return [];
    $parts = [];
    $anliegen = tp_anliegen($entry);
    if ($anliegen !== null && $anliegen['valid']) {
        foreach ($anliegen['parts'] as $i => $item) {
            $parts[$item['id']] = ($i + 1) . '. ' . $item['label'];
        }
    }

    $labels = [
        'vorname' => 'Vorname',
        'nachname' => 'Nachname',
        'geburtsdatum' => 'Geburtsdatum',
        'telefon' => 'Rückrufnummer',
        'fachrichtung' => 'Fachrichtung',
        'grund' => 'Grund',
        'anliegen' => 'Anliegen',
    ];
    $segments = [];
    $seen = [];
    foreach ($meta['audio'] as $audio) {
        if (!is_array($audio) || ($audio['datei_vorhanden'] ?? true) === false
            || ($audio['status'] ?? '') === 'empty') {
            continue;
        }
        $relative = $audio['datei'] ?? null;
        if (!is_string($relative) || !preg_match('~^audio/([a-zA-Z0-9_-]+\.wav)$~D', $relative, $match)
            || isset($seen[$relative])) {
            continue;
        }
        $seen[$relative] = true;
        $field = (string)($audio['feld'] ?? '');
        if ($field === 'medikamente') {
            $index = filter_var($audio['index'] ?? null, FILTER_VALIDATE_INT);
            $label = $index !== false && $index > 0 ? "Medikament $index" : 'Medikament';
        } else {
            $label = $labels[$field] ?? 'Aufnahme ' . (count($segments) + 1);
        }
        if (isset($audio['anliegen_id'])) {
            if (!is_string($audio['anliegen_id']) || !isset($parts[$audio['anliegen_id']])) continue;
            $label = $parts[$audio['anliegen_id']] . ' · ' . $label;
        }
        if ($hasLocal) {
            if (tp_audio_path($entry, $fileName, $match[1]) === null) continue;
            $url = '?ajax=audio&file=' . rawurlencode($fileName) . '&segment=' . rawurlencode($match[1]);
        } elseif ($legacyEnabled && preg_match('/^[0-9]{8}_[0-9]{6}_[0-9]{6}$/D', $callId)) {
            $url = rtrim($base, '/') . '/' . rawurlencode($callId) . '/audio/' . rawurlencode($match[1]);
        } else {
            continue;
        }
        $segments[] = [
            'file' => $relative,
            'label' => $label,
            'url' => $url,
        ];
    }

    return $segments;
}

function tp_build_entry_view(array $entry, string $fileName): array
{
    $entry = tp_ensure_entry_app($entry);
    $payload = tp_payload($entry);
    $categoryKey = tp_entry_category_key($entry);
    $person = tp_person_strings($payload);

    $summary = tp_payload_value($payload, ['zusammenfassung']);
    $callbackPhoneRaw = tp_entry_callback_phone_raw($entry);
    $displayPhoneRaw = tp_payload_value($payload, ['telefon']);
    $transmittedPhoneRaw = tp_payload_value($payload, ['id', 'anrufer_id']);
    if ($displayPhoneRaw === '') {
        $displayPhoneRaw = $transmittedPhoneRaw;
    }

    $body = tp_build_main_text($entry);
    $anliegen = tp_anliegen($entry);
    if ($anliegen !== null && $anliegen['parts'] !== []) {
        $partsText = implode("\n\n", array_map(static fn($part) => $part['label'] . ': ' . $part['body'], $anliegen['parts']));
        $body = $anliegen['valid'] || $body === '—' ? $partsText : $body . "\n\n" . $partsText;
    }
    $comments = [];
    foreach (($entry['app']['comments'] ?? []) as $comment) {
        if (!is_array($comment)) {
            continue;
        }
        $comments[] = [
            'text' => (string)($comment['text'] ?? ''),
            'created_at' => (string)($comment['created_at'] ?? ''),
            'created_at_display' => tp_format_datetime((string)($comment['created_at'] ?? '')),
            'workplace' => tp_sanitize_workplace((string)($comment['workplace'] ?? '')),
            'benutzer' => tp_sanitize_user((string)($comment['benutzer'] ?? $comment['workplace'] ?? '')),
            'kind' => (string)($comment['kind'] ?? ''),
            'sms_received_key' => (string)($comment['sms_received_key'] ?? ''),
            'sms_sender' => (string)($comment['sms_sender'] ?? ''),
        ];
    }

    $comments = array_merge($comments, tp_sms_queue_comments($fileName));
    usort($comments, static function (array $left, array $right): int {
        return (strtotime($left['created_at']) ?: 0) <=> (strtotime($right['created_at']) ?: 0);
    });

    return [
        'id' => (string)($entry['id'] ?? pathinfo($fileName, PATHINFO_FILENAME)),
        'file' => $fileName,
        'received_at' => (string)($entry['received_at'] ?? ''),
        'received_at_display' => tp_format_datetime((string)($entry['received_at'] ?? ''), true),
        'type' => tp_entry_typ($entry),
        'category_key' => $categoryKey,
        'category_label' => $anliegen === null ? tp_category_label($categoryKey) : 'Mehrere Anliegen',
        'category_order' => tp_category_order($categoryKey),
        'status' => (string)$entry['app']['status'],
        'urgent' => (bool)$entry['app']['dringend'],
        'deleted' => (bool)$entry['app']['deleted'],
        'rufnummernaufloesung' => $entry['app']['rufnummernaufloesung'] ?? [],
        'person_name' => $person['name_main'],
        'person_name_extra' => $person['name_extra'],
        'person_birth_date' => $person['birth_date'],
        'person_display' => $person['display'],
        'person_copy' => $person['copy'],
        'body' => $body,
        'anliegen' => $anliegen,
        'summary' => $summary,
        'telephone_display' => tp_normalize_phone($displayPhoneRaw),
        'telephone_href' => tp_valid_tel_href($displayPhoneRaw),
        'telephone_raw' => $displayPhoneRaw,
        'sms_phone_display' => tp_normalize_phone($callbackPhoneRaw),
        'sms_phone_href' => tp_valid_tel_href($callbackPhoneRaw),
        'sms_phone_raw' => $callbackPhoneRaw,
        'callback_key' => tp_callback_key($entry),
        'transmitted_phone_display' => tp_normalize_phone($transmittedPhoneRaw) !== '' ? tp_normalize_phone($transmittedPhoneRaw) : $transmittedPhoneRaw,
        'transmitted_phone_href' => tp_valid_tel_href($transmittedPhoneRaw),
        'transmitted_phone_raw' => $transmittedPhoneRaw,
        'last_updated_at' => (string)($entry['app']['status_updated_at'] ?? ''),
        'last_updated_display' => tp_format_datetime((string)($entry['app']['status_updated_at'] ?? '')),
        'last_workplace' => (string)($entry['app']['status_updated_arbeitsplatz'] ?? ''),
        'last_user' => $entry['app']['bearbeiter'] ?: tp_sanitize_user((string)($entry['app']['status_updated_benutzer'] ?? '')),
        'deleted_at_display' => tp_format_datetime((string)($entry['app']['deleted_at'] ?? '')),
        'deleted_workplace' => (string)($entry['app']['deleted_arbeitsplatz'] ?? ''),
        'deleted_user' => tp_sanitize_user((string)($entry['app']['deleted_benutzer'] ?? '')),
        'comments' => $comments,
        'recordings' => tp_recording_segments($entry, $fileName),
        'audio_failed' => tp_audio_failed($entry),
    ];
}

function tp_trash_directory(bool $create = false): string
{
    $path = TELEPRAXIS_INBOX_DIR . DIRECTORY_SEPARATOR . 'papierkorb';
    clearstatcache(true, $path);
    if ($create && !is_dir($path) && !is_link($path)) {
        $oldUmask = umask(0007);
        try {
            @mkdir($path, 0770);
        } finally {
            umask($oldUmask);
        }
    }
    if (is_link($path) || (file_exists($path) && !is_dir($path)) || ($create && !is_dir($path))) {
        throw new RuntimeException('Papierkorb-Verzeichnis nicht verfügbar.');
    }
    return $path;
}

/** SMS jobs and interrupted SMS exports refer to their case by its filename. */
function tp_filename_has_sms_jobs(string $name, array $settings): bool
{
    if (trim((string)($settings['queue']['database_path'] ?? '')) === '') return false;
    require_once __DIR__ . '/telepraxis-sms-queue.php';
    return tp_sms_queue_for_source($settings, $name) !== [];
}

function tp_reserve_move_destination(string $source, string $destination, array $entry): string
{
    $from = @stat(dirname($source));
    $directory = dirname($destination);
    $to = @stat($directory);
    if ($from === false || $to === false || $from['dev'] !== $to['dev']) {
        throw new RuntimeException('Inbox und Papierkorb müssen auf demselben Dateisystem liegen.');
    }
    $stem = pathinfo($destination, PATHINFO_FILENAME);
    $candidate = $destination;
    $settings = null;
    for ($number = 1; ; $number++) {
        if ($number > 1) {
            $suffix = '-' . $number . '.json';
            $name = substr($stem, 0, 255 - strlen($suffix)) . $suffix;
            $sibling = dirname($source) . DIRECTORY_SEPARATOR . $name;
            if (file_exists($sibling) || is_link($sibling) || tp_filename_has_sms_jobs($name, $settings)) continue;
            $candidate = $directory . DIRECTORY_SEPARATOR . $name;
        }
        $reservation = @fopen($candidate, 'xb');
        if ($reservation !== false) {
            fclose($reservation);
            return $candidate;
        }
        clearstatcache(true, $candidate);
        if (!file_exists($candidate) && !is_link($candidate)) {
            throw new RuntimeException('Zieldatei konnte nicht angelegt werden.');
        }
        if ($number === 1) {
            $settings = tp_sms_load_settings();
            if (isset($entry['sms']['received_key'])
                || in_array('sms_received', array_column($entry['app']['comments'] ?? [], 'kind'), true)
                || tp_filename_has_sms_jobs(basename($source), $settings)) {
                throw new DomainException('Gleicher Dateiname mit verknüpftem SMS-Verlauf. Bitte die Zuordnung prüfen.');
            }
        }
    }
}

/** Move records marked as deleted by older versions. Keep failed moves readable for admins. */
function tp_migrate_deleted_entries(array $paths): array
{
    $remaining = [];
    $lock = tp_inbox_lock();
    try {
        foreach ($paths as $path) {
            clearstatcache(true, $path);
            $entry = is_link($path) ? null : tp_read_json_file($path);
            if ($entry === null || empty($entry['app']['deleted'])) {
                continue;
            }
            $reserved = null;
            try {
                $normalized = tp_ensure_entry_app($entry);
                $destination = tp_trash_directory(true) . DIRECTORY_SEPARATOR . basename($path);
                $reserved = tp_reserve_move_destination($path, $destination, $normalized);
                $updated = tp_remove_audio($normalized, basename($path));
                if ($updated['app']['audio_deleted_at'] ?? null) tp_write_entry_atomic($path, $updated);
                if (!@rename($path, $reserved)) {
                    throw new RuntimeException('Altvorgang konnte nicht in den Papierkorb verschoben werden.');
                }
                $reserved = null;
            } catch (RuntimeException | DomainException $e) {
                $remaining[$path] = $entry;
            } finally {
                if ($reserved !== null) @unlink($reserved);
            }
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    return $remaining;
}

function tp_list_entries(bool $includeDeleted = false, ?string &$trashWarning = null): array
{
    if (!is_dir(TELEPRAXIS_INBOX_DIR)) {
        return [];
    }

    $paths = glob(TELEPRAXIS_INBOX_DIR . DIRECTORY_SEPARATOR . '*.json') ?: [];
    rsort($paths, SORT_STRING);

    $entries = [];
    $legacyDeleted = [];
    foreach ($paths as $path) {
        $data = is_link($path) ? null : tp_read_json_file($path);
        if (!is_array($data)) {
            continue;
        }
        if (!empty($data['app']['deleted'])) {
            $legacyDeleted[] = $path;
            continue;
        }
        if (TELEPRAXIS_AUDIO_RETENTION_DAYS > 0 && empty($data['app']['audio_deleted_at'])) {
            try {
                $directory = tp_audio_directory($data, basename($path));
                if ($directory !== null && tp_audio_due($directory)) {
                    $data = tp_update_file(basename($path), static function (array $entry) use ($path): array {
                        return tp_remove_audio($entry, basename($path));
                    });
                }
            } catch (RuntimeException $error) {
                error_log('kienzlefon app: Audiofrist konnte nicht ausgeführt werden.');
            }
        }
        $entries[] = tp_build_entry_view($data, basename($path));
    }
    $remaining = $legacyDeleted === [] ? [] : tp_migrate_deleted_entries($legacyDeleted);
    if ($includeDeleted) {
        $trash = tp_trash_directory();
        if (is_dir($trash) && !is_readable($trash)) {
            throw new RuntimeException('Papierkorb-Verzeichnis nicht lesbar.');
        }
        foreach (glob($trash . DIRECTORY_SEPARATOR . '*.json') ?: [] as $path) {
            $data = is_link($path) ? null : tp_read_json_file($path);
            if ($data !== null) {
                $data = tp_ensure_entry_app($data);
                $data['app']['deleted'] = true;
                $entries[] = tp_build_entry_view($data, basename($path));
            }
        }
        foreach ($remaining as $path => $data) {
            $archived = $trash . DIRECTORY_SEPARATOR . basename($path);
            if (!file_exists($archived) && !is_link($archived)) {
                $entries[] = tp_build_entry_view($data, basename($path));
            } else {
                $trashWarning = 'Ein älterer gelöschter Vorgang liegt noch in der Inbox. Bitte gleichnamige Dateien in Inbox und Papierkorb prüfen.';
            }
        }
    }
    return $entries;
}

function tp_collect_stats(array $entries): array
{
    $stats = ['neu' => 0, 'in_bearbeitung' => 0, 'abgeschlossen' => 0, 'deleted' => 0, 'urgent' => 0, 'total' => 0];
    foreach ($entries as $entry) {
        $stats['total']++;
        if (!empty($entry['deleted'])) {
            $stats['deleted']++;
            continue;
        }
        if (isset($stats[$entry['status']])) {
            $stats[$entry['status']]++;
        }
        if (!empty($entry['urgent']) && $entry['status'] !== 'abgeschlossen') {
            $stats['urgent']++;
        }
    }
    return $stats;
}

function tp_inbox_file_path(string $fileName): string
{
    $safeFile = basename($fileName);
    if (!preg_match('/^[A-Za-z0-9._-]+\.json$/', $safeFile)) {
        throw new RuntimeException('Ungültiger Dateiname.');
    }

    return TELEPRAXIS_INBOX_DIR . DIRECTORY_SEPARATOR . $safeFile;
}

/** Stable lock shared with the SMS worker, including atomic replacements and purge. */
function tp_inbox_lock()
{
    $path = TELEPRAXIS_INBOX_DIR . DIRECTORY_SEPARATOR . '.telepraxis-inbox.lock';
    clearstatcache(true, $path);
    if (is_link($path) || (file_exists($path) && !is_file($path))) {
        throw new RuntimeException('Inbox-Sperre nicht verfügbar.');
    }
    $oldUmask = umask(0007);
    try {
        $lock = @fopen($path, 'c+b');
    } finally {
        umask($oldUmask);
    }
    if (!is_resource($lock)) {
        throw new RuntimeException('Inbox-Sperre nicht verfügbar.');
    }
    $opened = fstat($lock);
    $current = @lstat($path);
    if (!is_array($opened) || !is_array($current) || is_link($path)
        || ($opened['mode'] & 0170000) !== 0100000
        || $opened['dev'] !== $current['dev'] || $opened['ino'] !== $current['ino']) {
        fclose($lock);
        throw new RuntimeException('Inbox-Sperre nicht verfügbar.');
    }
    if (!flock($lock, LOCK_EX)) {
        fclose($lock);
        throw new RuntimeException('Inbox-Sperre fehlgeschlagen.');
    }
    return $lock;
}

function tp_write_entry_atomic(string $path, array $entry): void
{
    $json = json_encode($entry, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('JSON konnte nicht gespeichert werden.');
    }
    $json .= "\n";
    $directoryPath = dirname($path);
    $tempPath = $directoryPath . DIRECTORY_SEPARATOR . '.app-' . bin2hex(random_bytes(16)) . '.tmp';
    $handle = false;
    try {
        $oldUmask = umask(0007);
        try {
            $handle = @fopen($tempPath, 'x+b');
        } finally {
            umask($oldUmask);
        }
        if (!is_resource($handle)) {
            throw new RuntimeException('Vorgang konnte nicht gespeichert werden.');
        }
        $offset = 0;
        while ($offset < strlen($json)) {
            $written = @fwrite($handle, substr($json, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException('Vorgang konnte nicht gespeichert werden.');
            }
            $offset += $written;
        }
        $mode = @fileperms($path);
        if ($mode === false || !@chmod($tempPath, $mode & 0777) || !@fflush($handle)
            || (function_exists('fsync') && !@fsync($handle))) {
            throw new RuntimeException('Vorgang konnte nicht gespeichert werden.');
        }
        fclose($handle);
        $handle = false;
        if (!@rename($tempPath, $path)) {
            throw new RuntimeException('Vorgang konnte nicht gespeichert werden.');
        }
        tp_sync_entry_directory($directoryPath);
    } finally {
        if (is_resource($handle)) {
            fclose($handle);
        }
        if (is_file($tempPath)) {
            @unlink($tempPath);
        }
    }
}

function tp_sync_entry_directory(string $path): void
{
    if (!function_exists('fsync')) {
        return;
    }
    $directory = @fopen($path, 'rb');
    if (!is_resource($directory)) {
        throw new RuntimeException('Speicherung konnte nicht bestätigt werden. Bitte Ansicht aktualisieren.');
    }
    try {
        if (!@fsync($directory)) {
            throw new RuntimeException('Speicherung konnte nicht bestätigt werden. Bitte Ansicht aktualisieren.');
        }
    } finally {
        fclose($directory);
    }
}

function tp_update_file(string $fileName, callable $mutator, ?bool $moveToTrash = null, ?string &$resultFile = null): array
{
    $active = tp_inbox_file_path($fileName);
    $lock = tp_inbox_lock();
    $reserved = null;
    try {
        $path = $active;
        $destination = null;
        if ($moveToTrash === false) {
            $trash = tp_trash_directory() . DIRECTORY_SEPARATOR . basename($active);
            if (file_exists($trash) || is_link($trash)) {
                $path = $trash;
                $destination = $active;
            }
        }
        clearstatcache(true, $path);
        if (is_link($path) || !is_file($path)) {
            throw new RuntimeException('Datei nicht gefunden.');
        }
        $decoded = tp_read_json_file($path);
        if (!is_array($decoded)) {
            throw new RuntimeException('JSON konnte nicht gelesen werden.');
        }
        $decoded = tp_ensure_entry_app($decoded);
        if ($moveToTrash === null && $decoded['app']['deleted']) {
            throw new RuntimeException('Vorgang befindet sich im Papierkorb.');
        }
        if ($moveToTrash === true && $decoded['app']['status'] === 'in_bearbeitung') {
            throw new DomainException('Vorgänge in Bearbeitung können nicht gelöscht werden.');
        }
        if ($moveToTrash === true) {
            $destination = tp_trash_directory(true) . DIRECTORY_SEPARATOR . basename($active);
        }
        if ($moveToTrash === false && $destination === null && !$decoded['app']['deleted']) {
            throw new DomainException('Vorgang befindet sich bereits in der Inbox.');
        }
        if ($destination !== null) {
            $reserved = tp_reserve_move_destination($path, $destination, $decoded);
        }
        $updated = $mutator($decoded);
        if (!is_array($updated)) {
            throw new RuntimeException('Interner Fehler beim Aktualisieren.');
        }
        tp_write_entry_atomic($path, $updated);
        $resultFile = basename($path);
        if ($reserved !== null) {
            if (!@rename($path, $reserved)) {
                if ($updated['app']['audio_deleted_at'] ?? null) {
                    $decoded['app']['audio_deleted_at'] = $updated['app']['audio_deleted_at'];
                }
                tp_write_entry_atomic($path, $decoded);
                throw new RuntimeException('Vorgang konnte nicht verschoben werden.');
            }
            $resultFile = basename($reserved);
            $reserved = null;
            tp_sync_entry_directory(dirname($destination));
            tp_sync_entry_directory(dirname($path));
        }
        return $updated;
    } finally {
        if ($reserved !== null) @unlink($reserved);
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function tp_action_response(array $entry, string $file): void
{
    tp_json_response([
        'ok' => true,
        'entry' => tp_build_entry_view($entry, $file),
        'csrf' => tp_get_csrf_token(),
    ]);
}

function tp_apply_status(array $entry, string $status, string $workplace, string $user): array
{
    $entry = tp_ensure_entry_app($entry);
    $entry['app']['status'] = $status;
    $entry['app']['bearbeiter'] = $status === 'in_bearbeitung' ? $user : '';
    $entry['app']['status_updated_at'] = tp_now_iso();
    $entry['app']['status_updated_arbeitsplatz'] = $workplace;
    $entry['app']['status_updated_benutzer'] = $user;
    $entry['app']['last_action'] = 'status_' . $status;

    if ($status === 'in_bearbeitung') {
        $entry['app']['in_bearbeitung_at'] = tp_now_iso();
    }
    if ($status === 'abgeschlossen') {
        $entry['app']['completed_at'] = tp_now_iso();
    }
    return $entry;
}

// Die Liste der Anrufe existiert nur für diesen Klick. Erst alle Zustände unter
// der gemeinsamen Inbox-Sperre prüfen, dann jede Datei separat aktualisieren.
function tp_set_call_status(array $calls, string $mode, string $workplace, string $user): void
{
    if (count($calls) < 2 || !in_array($mode, ['open', 'reset', 'continue'], true)) {
        throw new DomainException('Ungültige Anrufauswahl.');
    }
    $lock = tp_inbox_lock();
    try {
        $number = null;
        $updates = [];
        $owned = false;
        $seen = [];
        foreach ($calls as $call) {
            $file = $call['file'] ?? null;
            if (!is_string($file) || basename($file) !== $file || isset($seen[$file])) {
                throw new DomainException('Ungültige Anrufauswahl.');
            }
            $seen[$file] = true;
            $path = tp_inbox_file_path($file);
            clearstatcache(true, $path);
            $entry = !is_link($path) && is_file($path) ? tp_read_json_file($path) : null;
            if ($entry === null) throw new DomainException('Ein Anruf ist nicht mehr verfügbar.');
            $entry = tp_ensure_entry_app($entry);
            $key = tp_callback_key($entry);
            $number ??= $key;
            $app = $entry['app'];
            $mine = $app['status'] === 'in_bearbeitung' && $app['bearbeiter'] === $user;
            $owned = $owned || $mine;
            if ($key === '' || $key !== $number || $app['deleted'] || $app['status'] === 'abgeschlossen'
                || ($call['status'] ?? '') !== $app['status'] || ($call['owner'] ?? '') !== $app['bearbeiter']) {
                throw new DomainException('Die Anrufe haben sich inzwischen geändert. Bitte erneut prüfen.');
            }
            if ($mode !== 'open') tp_require_bearbeiter($entry, $user);
            if ($mode === 'reset' ? $app['status'] !== 'neu' : !$mine) {
                $updates[$path] = $entry;
            }
        }
        if ($mode !== 'open' && !$owned) {
            throw new DomainException('Die Anrufe sind nicht mehr in Ihrer Bearbeitung.');
        }
        $status = $mode === 'reset' ? 'neu' : 'in_bearbeitung';
        foreach ($updates as $path => $entry) {
            tp_write_entry_atomic($path, tp_apply_status($entry, $status, $workplace, $user));
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function tp_append_comment(array $entry, string $text, string $workplace, string $lastAction, string $user): array
{
    $entry = tp_ensure_entry_app($entry);
    if (!isset($entry['app']['comments']) || !is_array($entry['app']['comments'])) {
        $entry['app']['comments'] = [];
    }
    $entry['app']['comments'][] = [
        'text' => $text,
        'created_at' => tp_now_iso(),
        'workplace' => $workplace,
        'benutzer' => $user,
    ];
    $entry['app']['status_updated_at'] = tp_now_iso();
    $entry['app']['status_updated_arbeitsplatz'] = $workplace;
    $entry['app']['status_updated_benutzer'] = $user;
    $entry['app']['last_action'] = $lastAction;
    return $entry;
}

function tp_handle_api(): void
{
    $action = (string)($_REQUEST['ajax'] ?? $_POST['action'] ?? '');

    if ($action === 'audio') {
        tp_stream_audio();
    }

    if ($action === 'list') {
        $isAdmin = tp_is_admin();
        $csrf = tp_get_csrf_token();
        session_write_close();
        try {
            $entries = tp_list_entries($isAdmin && ($_GET['trash'] ?? '') === '1', $trashWarning);
        } catch (RuntimeException $e) {
            tp_json_response(['ok' => false, 'error' => $e->getMessage()], 500);
        }
        tp_json_response([
            'ok' => true,
            'entries' => $entries,
            'stats' => tp_collect_stats($entries),
            'trash_warning' => $trashWarning,
            'is_admin' => $isAdmin,
            'csrf' => $csrf,
        ]);
    }

    if ($action === 'admin_login') {
        tp_require_csrf();
        $password = (string)($_POST['password'] ?? '');
        if (!tp_is_admin_enabled()) {
            tp_json_response(['ok' => false, 'error' => 'Admin-Zugang ist deaktiviert.'], 403);
        }
        if (!hash_equals(tp_admin_password_value(), $password)) {
            tp_json_response(['ok' => false, 'error' => 'Admin-Passwort ist falsch.'], 403);
        }
        $_SESSION['telepraxis_admin'] = true;
        tp_json_response(['ok' => true, 'message' => 'Admin-Zugang aktiviert.', 'csrf' => tp_get_csrf_token()]);
    }

    if ($action === 'admin_logout') {
        tp_require_csrf();
        unset($_SESSION['telepraxis_admin']);
        tp_json_response(['ok' => true, 'message' => 'Admin-Zugang beendet.', 'csrf' => tp_get_csrf_token()]);
    }

    tp_require_csrf();
    $file = (string)($_POST['file'] ?? '');
    $workplace = tp_sanitize_workplace((string)($_POST['workplace'] ?? ''));
    // Alte Clients können weiterhin workplace als Bearbeiter senden. Ein explizit
    // leeres Benutzerfeld der neuen App darf jedoch niemals den Platz übernehmen.
    $user = tp_sanitize_user((string)($_POST['benutzer'] ?? $workplace));
    if ($user === '' && in_array($action, ['set_call_status', 'set_status', 'set_anliegen', 'toggle_urgent', 'soft_delete', 'add_comment', 'send_sms', 'restore', 'purge'], true)) {
        tp_json_response(['ok' => false, 'error' => 'Bitte zuerst einen Benutzer eintragen.'], 400);
    }

    try {
        if ($action === 'set_call_status') {
            $calls = json_decode((string)($_POST['calls'] ?? ''), true);
            tp_set_call_status(is_array($calls) ? $calls : [], (string)($_POST['mode'] ?? ''), $workplace, $user);
            tp_json_response(['ok' => true, 'csrf' => tp_get_csrf_token()]);
        }

        if ($action === 'set_status') {
            $status = (string)($_POST['status'] ?? '');
            if (!in_array($status, ['neu', 'in_bearbeitung', 'abgeschlossen'], true)) {
                tp_json_response(['ok' => false, 'error' => 'Ungültiger Status.'], 400);
            }
            $updated = tp_update_file($file, function (array $entry) use ($status, $workplace, $user): array {
                if ($status !== 'in_bearbeitung') tp_require_bearbeiter($entry, $user);
                $anliegen = tp_anliegen($entry);
                if ($status === 'abgeschlossen' && $anliegen !== null
                    && ($entry['app']['status'] !== 'in_bearbeitung' || !$anliegen['complete'])) {
                    throw new DomainException('Bitte zuerst alle Teilanliegen erledigen.');
                }
                return tp_apply_status($entry, $status, $workplace, $user);
            });
            tp_action_response($updated, $file);
        }

        if ($action === 'set_anliegen') {
            $id = $_POST['anliegen_id'] ?? null;
            $done = $_POST['done'] ?? null;
            if (!tp_anliegen_id($id) || !in_array($done, ['0', '1'], true)) {
                tp_json_response(['ok' => false, 'error' => 'Ungültiges Teilanliegen.'], 400);
            }
            $updated = tp_update_file($file, function (array $entry) use ($id, $done, $user): array {
                tp_require_bearbeiter($entry, $user);
                $anliegen = tp_anliegen($entry);
                if ($entry['app']['status'] !== 'in_bearbeitung' || !$anliegen || !$anliegen['valid']
                    || !in_array($id, array_column($anliegen['parts'], 'id'), true)) {
                    throw new DomainException('Dieses Teilanliegen kann derzeit nicht geändert werden.');
                }
                if (!is_array($entry['app']['anliegen_status'] ?? null)) $entry['app']['anliegen_status'] = [];
                if ($done === '1') {
                    $entry['app']['anliegen_status'][$id] ??= ['benutzer' => $user, 'completed_at' => tp_now_iso()];
                } else {
                    unset($entry['app']['anliegen_status'][$id]);
                }
                return $entry;
            });
            tp_action_response($updated, $file);
        }

        if ($action === 'toggle_urgent') {
            $updated = tp_update_file($file, function (array $entry) use ($workplace, $user): array {
                $entry = tp_ensure_entry_app($entry);
                $entry['app']['dringend'] = !$entry['app']['dringend'];
                $entry['app']['status_updated_at'] = tp_now_iso();
                $entry['app']['status_updated_arbeitsplatz'] = $workplace;
                $entry['app']['status_updated_benutzer'] = $user;
                $entry['app']['last_action'] = $entry['app']['dringend'] ? 'urgent_on' : 'urgent_off';
                return $entry;
            });
            tp_action_response($updated, $file);
        }

        if ($action === 'soft_delete') {
            $updated = tp_update_file($file, function (array $entry) use ($file, $workplace, $user): array {
                $entry = tp_ensure_entry_app($entry);
                $entry = tp_remove_audio($entry, basename($file));
                $entry['app']['deleted'] = true;
                $entry['app']['deleted_at'] = tp_now_iso();
                $entry['app']['deleted_arbeitsplatz'] = $workplace;
                $entry['app']['deleted_benutzer'] = $user;
                $entry['app']['status_updated_at'] = tp_now_iso();
                $entry['app']['status_updated_arbeitsplatz'] = $workplace;
                $entry['app']['status_updated_benutzer'] = $user;
                $entry['app']['last_action'] = 'soft_delete';
                return $entry;
            }, true, $resultFile);
            tp_action_response($updated, $resultFile);
        }

        if ($action === 'add_comment') {
            $commentText = trim((string)($_POST['comment_text'] ?? ''));
            if ($commentText === '') {
                tp_json_response(['ok' => false, 'error' => 'Kommentar fehlt.'], 400);
            }
            $updated = tp_update_file($file, function (array $entry) use ($workplace, $commentText, $user): array {
                tp_require_bearbeiter($entry, $user);
                return tp_append_comment($entry, $commentText, $workplace, 'add_comment', $user);
            });
            tp_action_response($updated, $file);
        }

        if ($action === 'send_sms') {
            $smsText = trim((string)($_POST['sms_text'] ?? ''));
            if ($smsText === '') {
                tp_json_response(['ok' => false, 'error' => 'SMS-Text fehlt.'], 400);
            }

            $safeFile = basename($file);
            $path = tp_inbox_file_path($safeFile);
            $entry = tp_read_json_file($path);
            if (!is_array($entry)) {
                tp_json_response(['ok' => false, 'error' => 'Datei konnte nicht gelesen werden.'], 400);
            }
            $entry = tp_ensure_entry_app($entry);
            $view = tp_build_entry_view($entry, $safeFile);
            if (!empty($view['deleted']) || $view['status'] !== 'in_bearbeitung') {
                tp_json_response(['ok' => false, 'error' => 'SMS nur für Karten in Bearbeitung möglich.'], 400);
            }
            if ($view['last_user'] !== '' && $view['last_user'] !== $user) {
                tp_json_response(['ok' => false, 'error' => 'SMS nur durch den aktuell bearbeitenden Benutzer möglich.'], 400);
            }

            $callbackRaw = tp_entry_callback_phone_raw($entry);
            $recipient = tp_valid_tel_href($callbackRaw);
            if ($recipient === '') {
                tp_json_response(['ok' => false, 'error' => 'Keine gültige Rückrufnummer für SMS vorhanden.'], 400);
            }

            $requestId = (string)($_POST['sms_request_id'] ?? '');
            if ($requestId !== '' && !preg_match('/^[a-f0-9]{32,64}$/D', $requestId)) {
                tp_json_response(['ok' => false, 'error' => 'Ungültige SMS-Auftragskennung.'], 400);
            }
            // Queue-Schema beibehalten: workplace ist dort die Autorenspalte.
            $context = ['source_file' => $safeFile, 'workplace' => $user];
            if ($requestId !== '') {
                $context['request_id'] = $requestId;
            }
            // Nach CSRF-Prüfung Sitzungsdaten sichern und die Sitzung freigeben.
            // Auch direkte Provider dürfen andere Anfragen dieses Browsers nicht blockieren.
            $csrfToken = tp_get_csrf_token();
            session_write_close();
            $smsResult = tp_sms_send_default($recipient, $smsText, $context);
            if (($smsResult['provider'] ?? '') === 'none') {
                tp_json_response(['ok' => false, 'error' => 'SMS-Versand ist deaktiviert.'], 400);
            }

            if (!empty($smsResult['queued'])) {
                // Der Queue-Auftrag ist zugleich der dauerhafte SMS-Verlauf.
                // Keine zweite Schreiboperation in der Vorgangsdatei nach erfolgreichem Enqueue.
                tp_json_response([
                    'ok' => true,
                    'message' => !empty($smsResult['duplicate'])
                        ? 'SMS-Auftrag bereits vorhanden. Der aktuelle Status steht bei der Karte.'
                        : 'SMS zum Versand vorgemerkt.',
                    'provider' => 'queue',
                    'queued' => true,
                    'job_id' => (string)$smsResult['job_id'],
                    'csrf' => $csrfToken,
                ], 202);
            }

            $commentText = 'SMS an Rückrufnummer ' . (tp_normalize_phone($callbackRaw) ?: $recipient) . ":\n" . $smsText;
            $updated = tp_update_file($safeFile, function (array $entry) use ($workplace, $commentText, $user): array {
                return tp_append_comment($entry, $commentText, $workplace, 'send_sms', $user);
            });
            tp_json_response([
                'ok' => true,
                'message' => 'SMS gesendet und als Kommentar gespeichert.',
                'entry' => tp_build_entry_view($updated, $safeFile),
                'provider' => (string)($smsResult['provider'] ?? ''),
                'csrf' => $csrfToken,
            ]);
        }

        if ($action === 'restore') {
            if (!tp_is_admin()) {
                tp_json_response(['ok' => false, 'error' => 'Admin erforderlich.'], 403);
            }
            $updated = tp_update_file($file, function (array $entry) use ($workplace, $user): array {
                $entry = tp_ensure_entry_app($entry);
                $entry['app']['deleted'] = false;
                $entry['app']['deleted_at'] = null;
                $entry['app']['deleted_arbeitsplatz'] = null;
                $entry['app']['deleted_benutzer'] = null;
                $entry['app']['status_updated_at'] = tp_now_iso();
                $entry['app']['status_updated_arbeitsplatz'] = $workplace;
                $entry['app']['status_updated_benutzer'] = $user;
                $entry['app']['bearbeiter'] = $entry['app']['status'] === 'in_bearbeitung' ? $user : '';
                $entry['app']['last_action'] = 'restore';
                return $entry;
            }, false, $resultFile);
            tp_action_response($updated, $resultFile);
        }

        if ($action === 'purge') {
            if (!tp_is_admin()) {
                tp_json_response(['ok' => false, 'error' => 'Admin erforderlich.'], 403);
            }
            $active = tp_inbox_file_path($file);
            $lock = tp_inbox_lock();
            try {
                $trash = tp_trash_directory() . DIRECTORY_SEPARATOR . basename($active);
                $inTrash = file_exists($trash) || is_link($trash);
                $path = $inTrash ? $trash : $active;
                $entry = is_link($path) ? null : tp_read_json_file($path);
                if (!is_array($entry)) {
                    tp_json_response(['ok' => false, 'error' => 'Datei konnte nicht gelesen werden.'], 400);
                }
                $entry = tp_ensure_entry_app($entry);
                if (!$inTrash && empty($entry['app']['deleted'])) {
                    tp_json_response(['ok' => false, 'error' => 'Endlöschung nur aus dem Papierkorb erlaubt.'], 400);
                }
                if (!@unlink($path)) {
                    tp_json_response(['ok' => false, 'error' => 'Datei konnte nicht endgültig gelöscht werden.'], 500);
                }
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
            tp_json_response(['ok' => true, 'message' => 'Datei endgültig gelöscht.', 'csrf' => tp_get_csrf_token()]);
        }

        tp_json_response(['ok' => false, 'error' => 'Unbekannte Aktion.'], 400);
    } catch (DomainException $e) {
        tp_json_response(['ok' => false, 'error' => $e->getMessage()], 409);
    } catch (Throwable $e) {
        tp_json_response(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--resolve-inbox') {
    define('TELEPRAXIS_LOOKUP_JOB', true);
    require __DIR__ . '/telepraxis-telephony.php';
    try { tp_resolve_inbox(); exit(0); }
    catch (Throwable) { fwrite(STDERR, "Rufnummernsuche vorübergehend nicht verfügbar.\n"); exit(1); }
}
if (isset($_REQUEST['ajax']) || isset($_POST['action'])) {
    tp_handle_api();
}

$practiceConfig = getenv('KIENZLEFON_TELEPHONY_CONFIG') ?: '/etc/kienzlefon-app/telephony-config.php';
$workplaceActions = false;
$pairedTelephony = !empty($_SESSION['kft_v2']);
if (!is_link($practiceConfig) && is_readable($practiceConfig) && !str_starts_with((string)realpath($practiceConfig), __DIR__ . '/')) {
    $practice = require $practiceConfig;
    $pairedTelephony = $pairedTelephony || (($practice['enabled'] ?? false) && !empty($practice['pbx_id']));
    $workplaceActions = ($practice['enabled'] ?? false) && isset($practice['token_file']) && is_readable($practice['token_file'] . '.workplace');
}
$initialWorkplace = tp_sanitize_workplace((string)($_GET['arbeitsplatz'] ?? ''));
$initialUser = tp_sanitize_user((string)($_GET['benutzer'] ?? ''));
$csrfToken = tp_get_csrf_token();
$adminEnabled = tp_is_admin_enabled();
$isAdmin = tp_is_admin();
?><!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title><?= tp_h(TELEPRAXIS_APP_NAME) ?> v<?= tp_h(TELEPRAXIS_APP_VERSION) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        :root {
            --bg: #f4f6f9;
            --panel: #ffffff;
            --panel-border: #d7dce3;
            --text: #1c2430;
            --muted: #677487;
            --green-bg: #eef8ef;
            --yellow-bg: #fff8dd;
            --gray-bg: #f0f2f5;
            --red: #c34c4c;
            --shadow: 0 8px 18px rgba(17, 28, 45, 0.08);
            --radius: 14px;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--panel-border);
        }
        .topbar:has(.menu-panel:not([hidden])) { z-index: 40; }
        .topbar.incomplete { background: #ffdaaa; border-bottom-color: #e7aa5d; }
        .topbar.incomplete .topbar-title-meta { color: #704111; }
        .topbar-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            min-width: 0;
            flex-wrap: wrap;
        }
        .topbar-title {
            display: inline-flex;
            align-items: baseline;
            gap: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 0 0 auto;
            min-width: 0;
            max-width: min(72vw, 720px);
        }
        .topbar-title-app {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--text);
            flex: 0 0 auto;
        }
        .topbar-title-meta {
            font-size: 0.96rem;
            font-weight: 400;
            color: var(--muted);
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
        }
        .topbar-summary {
            flex: 1 1 0;
            min-width: 0;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            white-space: nowrap;
        }
        .summary-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--panel);
            border: 1px solid var(--panel-border);
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 0.84rem;
            color: var(--muted);
            flex: 0 0 auto;
            white-space: nowrap;
        }
        .topbar-summary .summary-chip { max-width: 100%; color: var(--text); }
        .summary-chip svg {
            flex: none; width: 1.1em; height: 1.1em; fill: none; stroke: currentColor;
            stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
        }
        .topbar-summary .summary-chip strong {
            color: inherit; font-variant-numeric: tabular-nums; min-width: calc(3ch + 1px); text-align: right;
        }
        .topbar-summary .identity-chip strong {
            min-width: 0; max-width: 14ch; overflow: hidden; text-overflow: ellipsis;
        }
        .topbar-summary .is-set { background: #d3f3dc; border-color: #8dcea1; color: #104c2b; }
        .topbar-summary .is-alert { background: #ffd5d5; border-color: #ef9696; color: #8b161b; }
        .topbar-summary [data-summary-key="heute"] strong { min-width: calc(4ch + 1px); font-weight: 700; }
        .topbar-summary [data-level] { color: #000; border-color: rgba(0,0,0,.14); }
        .topbar-summary [data-level="1"] { background: #E0F7FA; }
        .topbar-summary [data-level="2"] { background: #80DEEA; }
        .topbar-summary [data-level="3"] { background: #81D4FA; }
        .topbar-summary [data-level="4"] { background: #64B5F6; }
        .topbar-summary [data-level="5"] { background: #2196F3; }
        .topbar-summary [data-level="6"] { background: #1565C0; color: #fff; }
        .topbar-summary [data-level="7"] { background: #3949AB; color: #fff; }
        .topbar-summary [data-level="8"] { background: #000; color: #fff; }
        .telephony-panel { padding: 0 14px 6px; container-type:inline-size; }
        .telephony-panel summary { cursor: pointer; color: var(--muted); font-size: 0.84rem; width: fit-content; }
        .telephony-panel summary:has(#extensions-pinned:checked) { cursor: default; }
        #extensions-pinned { width: 14px; height: 14px; margin: 0 0 0 6px; vertical-align: middle; cursor: pointer; }
        .telephony-extensions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
        .telephony-extension {
            position:relative; flex:0 1 11rem; min-width:0; max-width:100%;
            border:1px solid var(--panel-border); border-radius:10px; padding:5px 9px;
            font-size:0.82rem; background:var(--gray-bg);
        }
        .telephony-extension[data-state="idle"] { background:var(--green-bg); }
        .telephony-extension[data-state="ringing"] { background:#fff0d9; }
        .telephony-extension[data-state="dialing"] { background:#e2edff; }
        .telephony-tools { width:100%; }
        .telephony-tools,.telephony-tools .dial-tools { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:6px; }
        .telephony-tools .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; }
        @container (min-width:calc(22rem + 6px)) {
            .telephony-extensions { display:grid; grid-template-columns:repeat(auto-fill,11rem); }
            .telephony-tools { grid-column:-3 / -1; }
        }
        @media (max-width:23rem) {
            .telephony-tools .btn { padding-inline:4px; gap:4px; }
        }
        .phone-pad { display:grid; grid-template-columns:repeat(3,4px); gap:3px; }
        .phone-pad i { width:4px; height:4px; border-radius:50%; background:currentColor; }
        .telephony-tools kbd,.phone-sheet kbd { font:600 .8rem system-ui; color:#334967; border-radius:5px; background:#e6edf7; padding:2px 6px; }
        .phone-sheet { padding:20px; width:min(32rem,96vw); max-width:100vw; max-height:96dvh; border:1px solid var(--panel-border);
            border-radius:16px; background:var(--panel); color:var(--text); box-shadow:0 12px 40px #17243530; }
        .phone-sheet::backdrop { background:#0f22384d; }
        .phone-sheet[open],.phone-sheet form { display:flex; flex-direction:column; gap:16px; }
        .phone-sheet[data-page="book"],.phone-sheet[data-page="history"] { width:100vw; height:100dvh; max-height:100dvh;
            border:0; border-radius:0; background:var(--bg); padding:clamp(12px,2vw,28px); }
        .phone-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .phone-row strong { margin-right:auto; font-size:1.15rem; overflow-wrap:anywhere; }
        .phone-sheet input { padding:10px 12px; min-width:0; border:1px solid var(--panel-border); font:inherit; border-radius:9px; }
        .phone-sheet .phone-search { flex:1 1 12rem; }
        .phone-sheet .phone-grid { display:grid; gap:12px; grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr));
            align-content:start; overflow:auto; padding:4px; margin:-4px; }
        .phone-tile { display:flex; border:1px solid var(--panel-border); border-radius:12px; background:var(--panel); min-width:0; }
        .phone-tile .choose { padding:15px; flex:1; min-width:0; text-align:left; color:inherit; border:0; background:none;
            font:inherit; border-radius:12px; cursor:pointer; display:grid; grid-template-columns:auto 1fr; gap:5px 12px; align-items:start; }
        .phone-tile .choose:hover,.phone-sheet .btn:hover { background:#edf4ff; }
        .phone-tile .choose:disabled { cursor:default; color:var(--muted); }
        .phone-tile .choose strong,.phone-tile .choose small { grid-column:2; overflow-wrap:anywhere; }
        .phone-tile small,.phone-row small { color:var(--muted); }
        .phone-tile .edit-contact { align-self:center; padding:10px; background:none; border:none; font-size:1.2rem; }
        .phone-sheet .btn:focus-visible,.phone-sheet .choose:focus-visible { outline:3px solid #185eac; outline-offset:-3px; }
        .phone-sheet .phone-problem { color:#9b2424; }
        .phone-sheet .phone-problem:empty { display:none; }
        .phone-sheet .dial-number { font-size:1.35rem; letter-spacing:.03em; }
        .phone-sheet label { display:grid; gap:5px; }
        .call-bubble.pending { background:#e6eefb; color:#233b5c; }
        .call-bubble.failed { background:#ffebea; color:#842524; }
        .telephony-extension[data-state="busy"] { background:#fbe6e6; }
        .extension-heading { display:flex; width:100%; align-items:baseline; gap:8px; text-align:left; }
        .extension-label { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .telephony-number { flex:none; margin-left:auto; }
        .extension-contact { padding:0; border:0; font:inherit; color:inherit; background:none; cursor:pointer; }
        .extension-contact:hover .telephony-number { text-decoration:underline; }
        .telephony-extension kbd { position:absolute; right:-3px; top:-10px; background:#243552; color:white; padding:1px 5px; border-radius:4px; }
        .telephony-calls { display:flex; gap:6px; flex-wrap:wrap; padding:0 14px; isolation:isolate; }
        .call-bubble { min-width:0; max-width:100%; padding:5px 14px; margin-bottom:4px; border-radius:10px; color:#173121; }
        .call-line { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 10px; overflow-wrap:anywhere; }
        .call-line .patient-hit { display:inline-flex; align-items:baseline; }
        .call-bubble.connected { background:#cef1d5; }
        .call-bubble.ringing { background:#ffe69b; color:#4a3300; }
        .call-bubble button,.call-bubble select { font:inherit; cursor:pointer; }
        .transfer-options { display:flex; align-items:center; flex-wrap:wrap; gap:5px; margin-top:4px; }
        .card-header-box .name-birth,.table-name .name-birth { margin-left:auto; text-align:right; }
        .header-line.header-matches { align-items:baseline; flex-wrap:wrap; }
        .header-matches > div { min-width:0; max-width:100%; }
        .header-matches > div:empty { display:none; }
        .header-matches > :is(.phone-actions, .phone-link) { flex:none; margin-left:auto; }
        .patient-result { min-width:0; }
        .patient-hits { display:flex; flex-wrap:wrap; gap:4px; }
        .patient-hits + .patient-hits { margin-top:4px; }
        .table-patient .patient-hits { flex-direction:column; align-items:flex-start; }
        .patient-hit { position:relative; min-width:0; max-width:100%; vertical-align:middle; text-align:left; font:inherit; font-size:.85em; padding:2px 6px; background:white; color:#25394b; border:1px solid #8595a4; border-radius:6px; cursor:pointer; }
        .patient-label, .phone-digits { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .patient-tooltip { display:none; position:absolute; z-index:8; left:0; bottom:100%; width:max-content; max-width:220px; background:#202f40; color:white; padding:4px 7px; border-radius:4px; }
        .patient-hit:is(:hover,:focus-visible) .patient-tooltip { display:block; }
        .area-open { border:0; padding:0; font:inherit; color:inherit; background:transparent; cursor:pointer; }
        .table-name { display:flex; align-items:baseline; gap:5px; }
        :focus-visible { outline:2px solid #2456ab; outline-offset:2px; }
        .telephony-groups { display: flex; flex-wrap: wrap; gap: 6px; }
        .telephony-groups label { display: inline-flex; align-items: center; gap: 3px; }
        .telephony-unavailable { color: var(--muted); font-size: 0.82rem; }
        .summary-chip strong {
            color: var(--text);
            font-weight: 600;
        }
        .summary-toggle-chip {
            gap: 8px;
        }
        .summary-toggle-chip input {
            margin: 0;
            flex: 0 0 auto;
        }
        .hamburger-btn {
            border: 1px solid var(--panel-border);
            background: #fff;
            color: var(--text);
            border-radius: 12px;
            width: 42px;
            height: 42px;
            font-size: 1.15rem;
            cursor: pointer;
            flex: 0 0 auto;
        }
        .menu-shell {
            position: relative;
            z-index: 1;
            margin-left: auto;
            flex: 0 0 auto;
        }
        .menu-panel {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: min(360px, calc(100vw - 24px));
            background: var(--panel);
            border: 1px solid var(--panel-border);
            border-radius: 16px;
            box-shadow: var(--shadow);
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .menu-section {
            display: flex;
            flex-direction: column;
            gap: 8px;
            border-top: 1px solid rgba(215,220,227,0.8);
            padding-top: 12px;
        }
        .menu-section:first-child {
            border-top: 0;
            padding-top: 0;
        }
        .menu-heading {
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            font-weight: 700;
        }
        .menu-line {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .menu-place-input-line {
            width: 100%;
            flex-wrap: nowrap;
        }
        .menu-place-action-line {
            width: 100%;
            flex-wrap: nowrap;
        }
        .menu-line input[type="text"],
        .menu-line input[type="password"],
        .menu-line select,
        .place-setup-row :is(input[type="text"],select) {
            border: 1px solid var(--panel-border);
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 0.92rem;
            min-width: 0;
            flex: 1 1 160px;
        }
        .menu-toggle-line,
        .menu-stat-line,
        .menu-admin-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 0.92rem;
        }
        .menu-toggle-line label,
        .menu-admin-line label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .menu-stat-line strong {
            font-weight: 600;
            color: var(--text);
        }
        .place-setup-row { order: 2; flex: 0 0 100%; min-width: 0; }
        .menu-place-input-line label { width: 65px; flex: 0 0 65px; }
        .phone-actions, .call-line .call-number {
            display: inline-flex; align-items: center; gap: 4px; min-width: 0; max-width: 100%; vertical-align: middle;
        }
        .phone-actions > :is(.phone-link, .transmitted-link) { min-width: 0; }
        .phone-copy {
            display: inline-grid; place-items: center; flex: none; width: 24px; height: 24px;
            border: 1px solid #c5d0dc; border-radius: 6px; padding: 0; cursor: pointer;
            color: #43576b; background: var(--panel);
        }
        .phone-copy:hover { background: #e6effc; border-color: #8ca5c3; }
        .phone-copy svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linejoin: round; }
        .phone-copy.is-copied { background: #e3f7e9; border-color: #8dcea1; color: #087538; }
        .phone-copy.is-copied svg { display: none; }
        .phone-copy.is-copied::after {
            content: ''; width: 6px; height: 11px; border: solid currentColor; border-width: 0 2px 2px 0;
            transform: translateY(-1px) rotate(45deg);
        }
        button.phone-link, button.transmitted-link { border: 0; background: none; padding: 0; font: inherit; text-decoration: underline; cursor: pointer; }
        .table-phone { margin-top: 5px; font-size: 0.85rem; }
        .recordings-block { padding: 9px 11px; min-width: 0; }
        .recordings-toggle {
            display: flex; align-items: center; justify-content: space-between;
            width: 100%; gap: 8px; padding: 2px 0; border: 0;
            background: none; color: var(--text); font: inherit;
            font-size: 0.9rem; font-weight: 600; text-align: left;
            cursor: pointer;
        }
        .recordings-toggle:hover { text-decoration: underline; }
        .recordings-toggle .recordings-count { color: var(--muted); font-size: 0.8rem; font-weight: 400; }
        .recordings-list { display: grid; gap: 9px; padding-top: 9px; }
        .recordings-row { display: grid; gap: 4px; min-width: 0; }
        .recordings-label { font-size: 0.82rem; font-weight: 600; color: var(--text); }
        .recordings-player-slot { min-width: 0; }
        .recordings-player-slot audio { display: block; width: 100%; max-width: 100%; height: 40px; }
        .item-table .recordings-block { margin-top: 8px; max-width: 340px; }
        .place-setup-inner {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
        }
        .place-setup-inner label {
            font-size: 0.92rem;
            white-space: nowrap;
        }
        .place-setup-inner :is(input[type="text"],select) {
            min-width: 70px;
            width: 140px;
            flex: 0 0 140px;
        }
        .trash-arrow-row {
            position: fixed;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            z-index: 35;
            display: flex;
            justify-content: center;
            padding: 0;
            pointer-events: none;
        }
        .trash-arrow-row .btn {
            pointer-events: auto;
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
        }
        .trash-arrow-slot {
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }
        .trash-arrow-slot:empty {
            display: none;
        }
        .btn {
            border: 1px solid var(--panel-border);
            background: #fff;
            color: var(--text);
            border-radius: 10px;
            padding: 8px 11px;
            font-size: 0.88rem;
            cursor: pointer;
            line-height: 1.2;
        }
        .btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .btn-primary { background: #edf4ff; border-color: #c4d8f5; }
        .btn-danger { background: #fff3f3; border-color: #f0c9c9; }
        .btn-admin { background: #f4efff; border-color: #d7c9f0; }
        .btn-icon {
            padding: 7px 9px;
            min-width: 38px;
            text-align: center;
            font-size: 1rem;
        }
        .btn.active {
            background: #edf4ff;
            border-color: #c4d8f5;
            font-weight: 600;
        }
        .app-shell {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 14px 16px 18px 16px;
            flex: 1;
            min-height: 0;
        }
        .message {
            display: none;
            padding: 11px 14px;
            border-radius: 12px;
            border: 1px solid var(--panel-border);
            background: #fff;
            box-shadow: var(--shadow);
        }
        .message.show { display: block; }
        .message.error { border-color: #e2b8b8; background: #fff3f3; }
        .message.success { border-color: #bfd6bf; background: #f1fbf1; }
        .columns {
            display: grid;
            grid-template-columns: minmax(310px, 1.1fr) minmax(450px, 1.9fr) minmax(280px, 1fr);
            gap: 16px;
            min-height: 0;
            flex: 1;
        }
        .columns.hide-completed {
            grid-template-columns: minmax(310px, 1.1fr) minmax(450px, 2fr);
        }
        .column, .trash-panel {
            background: rgba(255,255,255,0.55);
            border: 1px solid var(--panel-border);
            border-radius: 18px;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .column.hidden, .trash-panel.hidden { display: none; }
        .column-header {
            padding: 14px 16px;
            border-bottom: 1px solid var(--panel-border);
            background: rgba(255,255,255,0.75);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .column-head-main {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .column-title { margin: 0; font-size: 1rem; }
        .column-count { color: var(--muted); font-size: 0.92rem; }
        .column-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            justify-content: flex-end;
        }
        .view-switch {
            display: inline-flex;
            gap: 4px;
            background: rgba(255,255,255,0.8);
            border: 1px solid var(--panel-border);
            border-radius: 999px;
            padding: 4px;
        }
        .view-switch .btn {
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 0.82rem;
        }
        .column-body, .trash-body {
            padding: 14px;
            overflow: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-height: 0;
        }
        .middle-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 12px;
        }
        .table-wrap {
            width: 100%;
            overflow: auto;
        }
        .item-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }
        .item-table thead th {
            text-align: left;
            font-size: 0.84rem;
            color: var(--muted);
            font-weight: 600;
            padding: 0 10px 6px 10px;
        }
        .item-table tbody td {
            background: var(--panel);
            border-top: 1px solid var(--panel-border);
            border-bottom: 1px solid var(--panel-border);
            padding: 10px;
            vertical-align: top;
            font-size: 0.92rem;
        }
        .item-table tbody td:first-child {
            border-left: 1px solid var(--panel-border);
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
            width: 38px;
        }
        .item-table tbody td:last-child {
            border-right: 1px solid var(--panel-border);
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
            width: 1%;
            white-space: nowrap;
        }
        .item-table tbody tr.row-status-neu td { background: var(--green-bg); }
        .item-table tbody tr.row-status-in_bearbeitung td { background: var(--yellow-bg); }
        .item-table tbody tr.row-status-abgeschlossen td,
        .item-table tbody tr.row-status-trash td { background: var(--gray-bg); }
        .item-table tbody tr.urgent-row td {
            border-top-width: 2px;
            border-bottom-width: 2px;
            border-top-color: var(--red);
            border-bottom-color: var(--red);
        }
        .item-table tbody tr.urgent-row td:first-child { border-left-width: 2px; border-left-color: var(--red); }
        .item-table tbody tr.urgent-row td:last-child { border-right-width: 2px; border-right-color: var(--red); }
        .table-check { display: flex; justify-content: center; align-items: center; }
        .table-patient { min-width: 170px; }
        .table-name {
            font-weight: 700;
            line-height: 1.25;
            text-align: left;
        }
        .table-received {
            margin-top: 4px;
            color: var(--muted);
            font-size: 0.82rem;
        }
        .table-preview {
            white-space: pre-wrap;
            line-height: 1.35;
            min-width: 220px;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .table-preview.table-preview-clamped {
            overflow: hidden;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 3;
            max-height: 4.1em;
        }
        .table-actions {
            display: flex;
            gap: 6px;
            justify-content: flex-end;
            flex-wrap: wrap;
        }
        .table-actions-middle {
            flex-direction: column;
            flex-wrap: nowrap;
            align-items: stretch;
        }
        .card {
            background: var(--panel);
            border: 1px solid var(--panel-border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .card.status-neu { background: var(--green-bg); }
        .card.status-in_bearbeitung { background: var(--yellow-bg); }
        .card.status-abgeschlossen, .card.status-trash { background: var(--gray-bg); }
        .card.urgent { border: 2px solid var(--red); }
        .call-group {
            flex: 0 0 auto;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
            padding: 10px;
            background: #eaf3ff;
            border: 2px solid #89b3df;
            border-radius: var(--radius);
        }
        .call-group.urgent { border-color: var(--red); }
        .call-group .card { padding: 12px; box-shadow: none; }
        .call-index { font-size: .82rem; font-weight: 700; color: #174979; white-space: nowrap; }
        .call-name-extra { font-size: .9rem; overflow-wrap: anywhere; }
        .middle-grid .card.call-summary .body-preview { min-height: 0; }
        .call-group-head, .call-badges, .call-new {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 10px;
            align-items: center;
        }
        .call-group-head { justify-content: space-between; padding: 2px; color: #174979; }
        .call-group .name-line { flex-wrap: wrap; }
        .call-group .name-main { white-space: normal; overflow-wrap: anywhere; }
        .call-badge, .call-warning, .call-new {
            border: 1px solid #a2c6e7;
            background: #e2efff;
            color: #104e8a;
            border-radius: 12px;
            padding: 5px 9px;
            font-size: .85rem;
            font-weight: 700;
        }
        button.call-badge { cursor: pointer; }
        button.call-badge:hover { background: #cce3fe; }
        .call-warning { background: #fff3cf; color: #774100; border-color: #e6bb57; }
        .call-new { justify-content: space-between; }
        .call-new .btn { padding: 4px 8px; }
        #call-notice { background: #125a9e; color: white; }
        .call-preview { padding-top: 10px; border-top: 1px solid var(--panel-border); overflow-wrap: anywhere; }
        .call-preview + .call-preview, .item-table .call-badges { margin-top: 8px; }
        .call-preview p { margin: 5px 0; white-space: pre-wrap; }
        .call-preview small { display: block; color: var(--muted); }
        .call-preview .urgent-mark { margin-right: 5px; }
        .middle-grid { align-items: start; }
        .middle-grid .card { min-height: 320px; height: auto; overflow: visible; }
        .middle-grid .card:focus { outline: 3px solid #185eac; outline-offset: -3px; }
        .middle-grid .selection-row:has(:checked) { color: #134a86; font-weight: 700; }
        .left-column .column-body > .card,
        .left-column .column-body > .empty {
            flex: 0 0 auto;
        }
        .left-column .card { min-height: 0; height: auto; overflow: visible; flex: 0 0 auto; }
        .left-column .card-body,
        .left-column .detail-block,
        .left-column .transmitted-row,
        .left-column .actions,
        .left-column .comments-list,
        .left-column .comment-item,
        .left-column .comment-editor {
            flex: 0 0 auto;
            min-height: 0;
        }
        .left-column .transmitted-row,
        .left-column .actions {
            margin-top: 0;
        }
        .right-column .card { min-height: 230px; flex-shrink: 0; }
        .card-topline {
            display: flex;
            align-items: baseline;
            gap: 8px;
        }
        .card-topline > :last-child { margin-inline-start: auto; min-width: 0; }
        .card-topline .anliegen-tags { justify-content: flex-end; }
        .card-topline .category-tag { white-space: normal; overflow-wrap: anywhere; }
        .selection-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            color: var(--muted);
        }
        .selection-row input { margin: 0; }
        .card-header-box {
            width: 100%;
            border: 1px solid var(--panel-border);
            border-radius: 12px;
            background: rgba(255,255,255,0.72);
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 0 0 auto;
        }
        .header-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            min-width: 0;
        }
        .header-left {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            flex: 1;
        }
        .name-line, .name-line.name-line-left { justify-content: flex-start; }
        .name-button {
            appearance: none;
            border: 0;
            background: transparent;
            padding: 0;
            margin: 0;
            font: inherit;
            color: inherit;
            cursor: pointer;
            max-width: 100%;
            display: inline-flex;
            align-items: baseline;
            gap: 6px;
            min-width: 0;
            text-align: left;
        }
        .name-main {
            font-weight: 700;
            font-size: 1rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            min-width: 0;
            text-align: left;
        }
        .name-birth {
            font-weight: 400;
            font-size: 0.98rem;
            color: inherit;
            white-space: nowrap;
            flex: 0 0 auto;
            cursor: pointer;
        }
        .category-tag {
            display: inline-block;
            border: 1px solid var(--panel-border);
            border-radius: 999px;
            padding: 3px 8px;
            font-size: 0.8rem;
            font-weight: 400;
            background: rgba(255,255,255,0.86);
            white-space: nowrap;
        }
        .phone-link, .header-date, .workplace-chip, .transmitted-link {
            color: var(--text);
            text-decoration: none;
        }
        .phone-link, .transmitted-link, .call-number { display:inline-block; max-width:100%; vertical-align:baseline; }
        #phone-tooltip { position:fixed; z-index:39; pointer-events:none; width:max-content; max-width:calc(100vw - 8px); overflow-wrap:anywhere; padding:4px 7px; border-radius:4px; background:#202f40; color:white; font-size:.85rem; }
        .workplace-chip, .header-date {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .header-date {
            color: var(--muted);
            flex: 0 0 auto;
            text-align: right;
        }
        .workplace-chip { color: var(--muted); min-width: 0; }
        .urgent-mark {
            color: var(--red);
            font-weight: 700;
            flex: 0 0 auto;
        }
        .card-body {
            color: var(--text);
            font-size: 0.95rem;
            line-height: 1.38;
            text-align: left;
        }
        .anliegen-tags { display: inline-flex; flex-wrap: wrap; gap: 4px; }
        .anliegen-part + .anliegen-part { margin-top: 6px; }
        .anliegen-part label { display: flex; align-items: baseline; gap: 6px; }
        .anliegen-meta { color: var(--muted); font-size: 0.78rem; }
        .body-preview {
            overflow: hidden;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 4;
            white-space: pre-wrap;
            text-overflow: ellipsis;
            overflow-wrap: anywhere;
            word-break: break-word;
            min-height: 5.55em;
            max-height: 5.55em;
        }
        .body-full {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .detail-block {
            border: 1px solid var(--panel-border);
            border-radius: 12px;
            background: rgba(255,255,255,0.58);
            padding: 10px 12px;
        }
        .detail-block h4 { margin: 0 0 8px 0; font-size: 0.92rem; }
        .item-table .table-preview + .detail-block { margin-top: 8px; }
        .comments-list .comment-meta { overflow-wrap: anywhere; }
        .detail-block p {
            margin: 8px 0 0 0;
            white-space: pre-wrap;
            line-height: 1.4;
            text-align: left;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .detail-block details { display: block; }
        .detail-block summary {
            list-style: none;
            cursor: pointer;
            font-size: 0.92rem;
            font-weight: 700;
            outline: none;
        }
        .detail-block summary::-webkit-details-marker { display: none; }
        .comments-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 8px;
        }
        .comment-item {
            border: 1px solid var(--panel-border);
            border-radius: 10px;
            background: rgba(255,255,255,0.7);
            padding: 8px 10px;
        }
        .comment-meta {
            font-size: 0.84rem;
            color: var(--muted);
            margin-bottom: 4px;
        }
        .comment-item.comment-item-sms {
            background: #dbeafe;
            border: 1px solid #60a5fa;
            border-left: 5px solid #1d4ed8;
        }
        .comment-item-sms .comment-meta { color: #1e3a8a; }
        .comment-sms-label { font-weight: 800; }
        .comment-text {
            white-space: pre-wrap;
            line-height: 1.35;
            color: var(--text);
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .comment-editor {
            border: 1px solid var(--panel-border);
            border-radius: 12px;
            background: rgba(255,255,255,0.58);
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .comment-editor textarea {
            width: 100%;
            min-height: 4.8em;
            border: 1px solid var(--panel-border);
            border-radius: 8px;
            padding: 8px 10px;
            font: inherit;
            color: var(--text);
            background: #fff;
            resize: vertical;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .comment-editor-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .sms-templates { max-height: 11rem; overflow: auto; border: 1px solid var(--panel-border); border-radius: 9px; background: #fff; }
        .sms-template { display: grid; grid-template-columns: minmax(0, 1fr) 36px 36px; }
        .sms-template + .sms-template { border-top: 1px solid var(--panel-border); }
        .sms-template button { border: 0; min-height: 36px; padding: 6px 9px; background: transparent; color: var(--text); cursor: pointer; font: inherit; }
        .sms-template button:first-child { text-align: left; overflow-wrap: anywhere; }
        .sms-template button:hover { background: #edf4ff; }
        .sms-template button:focus-visible { outline: 2px solid #185eac; outline-offset: -2px; }
        .sms-template button:last-child, .sms-count.over, #sms-template-error { color: #b42318; }
        .sms-template button:last-child:hover { background: #fff3f3; }
        .sms-template svg { display: block; width: 17px; height: 17px; }
        .sms-footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .sms-count { font-size: .85rem; color: var(--muted); font-variant-numeric: tabular-nums; }
        #sms-template-dialog { width: min(420px, 94vw); border: 1px solid var(--panel-border); border-radius: 14px; padding: 0; color: var(--text); }
        #sms-template-dialog::backdrop { background: #182b4359; }
        #sms-template-dialog form { border: 0; padding: 20px; gap: 12px; }
        #sms-template-dialog label { display: grid; gap: 5px; }
        #sms-template-dialog input { padding: 8px; border: 1px solid var(--panel-border); border-radius: 8px; font: inherit; min-width: 0; }
        #sms-template-dialog .comment-editor-actions { justify-content: flex-end; }
        #sms-template-error:empty { display: none; }
        .transmitted-row {
            margin-top: auto;
            padding-top: 2px;
            font-size: 0.9rem;
            color: var(--muted);
            text-align: left;
        }
        .transmitted-row strong { color: var(--text); }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: auto;
            align-items: center;
        }
        .empty {
            border: 1px dashed var(--panel-border);
            border-radius: 14px;
            background: rgba(255,255,255,0.72);
            color: var(--muted);
            padding: 18px;
            text-align: center;
        }
        [hidden] { display: none !important; }
        @media (max-width: 1200px) {
            .columns, .columns.hide-completed { grid-template-columns: 1fr; }
            .middle-grid { grid-template-columns: 1fr; }
            .middle-grid .card { max-height: none; min-height: 260px; }
            .column-tools { justify-content: flex-start; }
            .topbar-row { gap: 8px; padding: 10px 10px; }
            .topbar-title-app { font-size: 0.98rem; }
            .topbar-title-meta { font-size: 0.84rem; }
            .summary-chip { padding: 5px 8px; font-size: 0.78rem; }
            .menu-panel { width: min(340px, calc(100vw - 16px)); }
        }
        @media (min-width: 1351px) and (max-width: 1750px) {
            .topbar-title { flex-direction: column; gap: 2px; }
            .topbar-title-meta { font-size: .73rem; }
            .summary-chip { padding: 5px 8px; font-size: .79rem; }
        }
        @media (max-width: 1350px) {
            .topbar-summary { order: 1; flex-basis: 100%; }
            .topbar-row > .summary-toggle-chip { margin-left: auto; }
            .menu-shell { margin-left: 0; }
            .place-setup-inner :is(input[type="text"],select) { flex: 0 1 180px; }
        }
        @media (max-width: 580px) {
            .menu-shell { margin-left: auto; }
            .topbar-row > .summary-toggle-chip { display: none; }
            .topbar-title-meta { display: none; }
            .topbar-summary { gap: 4px; }
            .summary-chip { padding: 4px 6px; gap: 3px; font-size: .75rem; }
            .place-setup-inner { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; }
            .place-setup-inner :is(input[type="text"],select) { width: 100%; min-width: 0; }
            .place-setup-inner label { grid-column: 1; }
            .place-setup-inner button { grid-column: 3; grid-row: 1 / 3; }
            .place-setup-inner :is(input,select) { grid-column: 2; }
        }
    </style>
</head>
<body>
<div id="phone-tooltip" role="tooltip" hidden></div>
<dialog id="phone-sheet" class="phone-sheet" aria-labelledby="phone-title"></dialog>
<dialog id="sms-template-dialog" aria-labelledby="sms-template-title">
    <form class="comment-editor" id="sms-template-form">
        <strong id="sms-template-title">SMS-Vorlage speichern</strong>
        <label>Bezeichnung<input name="titleText" required autocomplete="off" autofocus></label>
        <label>SMS-Text<textarea rows="4" name="bodyText" required></textarea></label>
        <div class="sms-footer"><span class="comment-meta">Für alle Benutzer</span><span class="sms-count"></span></div>
        <div id="sms-template-error" role="alert"></div>
        <div class="comment-editor-actions">
            <button type="button" class="btn" id="sms-template-cancel">Abbrechen</button>
            <button type="submit" class="btn btn-primary">Speichern</button>
        </div>
    </form>
</dialog>
<div class="topbar<?= $initialWorkplace === '' || $initialUser === '' ? ' incomplete' : '' ?>">
    <div class="topbar-row">
        <div class="topbar-title"><span class="topbar-title-app"><?= tp_h(TELEPRAXIS_APP_NAME) ?></span><span class="topbar-title-meta">v<?= tp_h(TELEPRAXIS_APP_VERSION) ?> von Dr. Thomas Kienzle</span></div>
        <div class="place-setup-row" id="place-setup-row" hidden>
            <div class="place-setup-inner">
                <label for="workplace-input-setup">Telefon</label>
                <input type="text" id="workplace-input-setup" value="<?= tp_h($initialWorkplace) ?>" maxlength="<?= TELEPRAXIS_WORKPLACE_MAXLEN ?>" placeholder="z. B. 203" autocomplete="off">
                <label for="user-input-setup">Benutzer</label>
                <input type="text" id="user-input-setup" value="<?= tp_h($initialUser) ?>" maxlength="<?= TELEPRAXIS_USER_MAXLEN ?>" placeholder="z.B. Julia" autocomplete="off">
                <button class="btn btn-primary" id="save-workplace-btn-setup" type="button">Speichern</button>
            </div>
        </div>
        <div class="topbar-summary" id="header-summary">
            <span class="summary-chip identity-chip" data-summary-key="platz">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h3l2 5-2.5 2a15 15 0 0 0 6.5 6.5l2-2.5 5 2v3a2 2 0 0 1-2 2A18 18 0 0 1 3 5a2 2 0 0 1 2-2Z"/></svg>
                <span>Telefon:</span> <strong>—</strong></span>
            <span class="summary-chip identity-chip" data-summary-key="benutzer">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/></svg>
                <span>Benutzer:</span> <strong>—</strong></span>
            <span class="summary-chip telephony-counter" data-summary-key="heute">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 16l3 2 5-5"/></svg>
                <span>Anrufe heute:</span> <strong>—</strong></span>
            <span class="summary-chip" data-summary-key="neu">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 13 6 4h12l3 9v7H3Zm0 0h5l2 3h4l2-3h5"/></svg>
                <span>Neu:</span> <strong>—</strong></span>
            <span class="summary-chip" data-summary-key="dringend">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.3 4a2 2 0 0 1 3.4 0l8 14a2 2 0 0 1-1.7 3H4a2 2 0 0 1-1.7-3ZM12 9v5m0 3v.1"/></svg>
                <span>Dringend:</span> <strong>—</strong></span>
            <span class="summary-chip telephony-counter" data-summary-key="ivr">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 3a4 4 0 0 1 0 8m2 3a5 5 0 0 1 4 5v2"/></svg>
                <span>Aktuelle Anrufer:</span> <strong>—</strong></span>
            <span class="summary-chip telephony-counter" data-summary-key="warte">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>Warteschleife:</span> <strong>—</strong></span>
        </div>
        <label class="summary-chip summary-toggle-chip" id="completed-toggle-chip"><span>Abgeschlossen anzeigen</span><input type="checkbox" id="completed-toggle-top" checked></label>
        <div class="menu-shell">
            <button class="hamburger-btn" id="menu-toggle-btn" type="button" aria-expanded="false" aria-controls="header-menu" aria-label="Menü öffnen">☰</button>
            <div class="menu-panel" id="header-menu" hidden>
                <div class="menu-section">
                    <div class="menu-heading">Benutzer und Telefon</div>
                    <div class="menu-line menu-place-input-line">
                        <label for="user-input-menu">Benutzer</label>
                        <input type="text" id="user-input-menu" value="<?= tp_h($initialUser) ?>" maxlength="<?= TELEPRAXIS_USER_MAXLEN ?>" placeholder="z.B. Julia" autocomplete="off">
                    </div>
                    <div class="menu-line menu-place-input-line">
                        <label for="workplace-input-menu">Telefon</label>
                        <input type="text" id="workplace-input-menu" value="<?= tp_h($initialWorkplace) ?>" maxlength="<?= TELEPRAXIS_WORKPLACE_MAXLEN ?>" placeholder="z. B. 203" autocomplete="off">
                    </div>
                    <div class="menu-line menu-place-action-line">
                        <button class="btn btn-primary" id="save-workplace-btn-menu" type="button">Speichern</button>
                        <button class="btn" id="bookmark-link-btn" type="button">Bookmark-Link</button>
                        <button class="btn" id="bookmark-open-btn" type="button" hidden>Öffnen</button>
                    </div>
                </div>

                <div class="menu-section">
                    <div class="menu-heading">Admin</div>
                    <?php if ($adminEnabled): ?>
                        <?php if ($isAdmin): ?>
                            <div class="menu-admin-line">
                                <span>Admin aktiv</span>
                                <button class="btn btn-admin" id="admin-logout-btn" type="button">Abmelden</button>
                            </div>
                        <?php else: ?>
                            <div class="menu-line">
                                <input type="password" id="admin-password" placeholder="Passwort">
                                <button class="btn btn-admin" id="admin-login-btn" type="button">Anmelden</button>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="menu-admin-line"><span>Admin deaktiviert</span></div>
                    <?php endif; ?>
                </div>

                <div class="menu-section">
                    <label class="menu-toggle-line"><span>Benachrichtigungs-Ton</span><input type="checkbox" id="sound-toggle" checked></label>
                    <label class="menu-toggle-line"><span>T2med-Patientenanbindung</span><input type="checkbox" id="t2med-patient-toggle"<?= (TELEPRAXIS_T2MED_ENABLED || $workplaceActions) ? ' checked' : ' disabled' ?>></label>
                    <label class="menu-toggle-line"><span>Telefonie</span><input type="checkbox" id="telephony-toggle"></label>
                    <label class="menu-toggle-line"><span>Abgeschlossen anzeigen</span><input type="checkbox" id="completed-toggle" checked></label>
                    <?php if ($isAdmin): ?>
                        <label class="menu-toggle-line"><span>Papierkorb anzeigen</span><input type="checkbox" id="trash-toggle"></label>
                    <?php endif; ?>
                </div>

                <div class="menu-section" id="menu-stats"></div>
            </div>
        </div>
    </div>
    <div class="telephony-calls" id="telephony-calls"></div>
    <details class="telephony-panel" id="telephony-panel" hidden>
        <summary>Nebenstellen<input type="checkbox" id="extensions-pinned" title="Dauerhaft offen"
            aria-label="Nebenstellen dauerhaft offen halten" autocomplete="off"></summary>
        <div class="telephony-extensions" data-nst-list></div><small data-shortcut-help></small>
    </details>
</div>

<div class="app-shell">
    <div class="trash-arrow-row" id="trash-arrow-row" hidden>
        <button class="btn" id="trash-arrow-btn" type="button">Papierkorb (↑)</button>
    </div>
    <div class="message" id="message"></div>

    <div class="columns" id="columns">
        <section class="column left-column">
            <div class="column-header">
                <div class="column-head-main">
                    <h2 class="column-title"><button type="button" class="area-open">In Bearbeitung</button></h2>
                    <div class="column-count" id="count-left">0</div>
                </div>
                <div aria-live="polite"><button type="button" class="call-badge" id="call-notice" hidden></button></div>
            </div>
            <div class="column-body" id="left-column"></div>
        </section>

        <section class="column middle-column">
            <div class="column-header">
                <div class="column-head-main">
                    <h2 class="column-title"><button type="button" class="area-open">Neu</button></h2>
                    <div class="column-count" id="count-middle">0</div>
                </div>
                <div class="column-tools">
                    <button class="btn btn-primary" id="middle-edit-btn" type="button">Bearbeiten</button>
                    <button class="btn btn-danger" id="middle-delete-btn" type="button">Löschen</button>
                    <div class="view-switch" data-view-target="middle">
                        <button class="btn" type="button" data-view-target="middle" data-view-mode="cards">Karten</button>
                        <button class="btn" type="button" data-view-target="middle" data-view-mode="table">Tabelle</button>
                    </div>
                </div>
            </div>
            <div class="column-body" id="middle-body"></div>
        </section>

        <section class="column right-column" id="completed-column">
            <div class="column-header">
                <div class="column-head-main">
                    <h2 class="column-title"><button type="button" class="area-open">Abgeschlossen</button></h2>
                    <div class="column-count" id="count-right">0</div>
                </div>
                <div class="column-tools">
                    <button class="btn" id="right-select-all-btn" type="button">Alle auswählen</button>
                    <button class="btn btn-primary" id="right-restore-btn" type="button">Wiederherstellen</button>
                    <button class="btn btn-danger" id="right-delete-btn" type="button">Löschen</button>
                    <div class="view-switch" data-view-target="right">
                        <button class="btn" type="button" data-view-target="right" data-view-mode="cards">Karten</button>
                        <button class="btn" type="button" data-view-target="right" data-view-mode="table">Tabelle</button>
                    </div>
                </div>
            </div>
            <div class="column-body" id="right-body"></div>
        </section>
    </div>

    <section class="trash-panel hidden" id="trash-panel">
        <div class="column-header">
            <div class="column-head-main">
                <h2 class="column-title"><button type="button" class="area-open">Papierkorb</button></h2>
                <div class="column-count" id="count-trash">0</div>
            </div>
            <div class="column-tools">
                <div class="trash-arrow-slot" id="trash-arrow-slot"></div>
                <button class="btn" id="trash-select-all-btn" type="button">Alle auswählen</button>
                <button class="btn btn-primary" id="trash-restore-btn" type="button">Wiederherstellen</button>
                <button class="btn btn-danger" id="trash-delete-btn" type="button">Löschen</button>
                <div class="view-switch" data-view-target="trash">
                    <button class="btn" type="button" data-view-target="trash" data-view-mode="cards">Karten</button>
                    <button class="btn" type="button" data-view-target="trash" data-view-mode="table">Tabelle</button>
                </div>
            </div>
        </div>
        <div class="trash-body" id="trash-body"></div>
    </section>
</div>

<script src="telepraxis-telephony.js?v=<?= rawurlencode(TELEPRAXIS_APP_VERSION) ?>"></script>
<script>
(() => {
    const csrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const appName = <?= json_encode(TELEPRAXIS_APP_NAME, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const appVersion = <?= json_encode(TELEPRAXIS_APP_VERSION, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const workplaceActions = <?= $workplaceActions ? 'true' : 'false' ?>;
    const pairedTelephony = <?= $pairedTelephony ? 'true' : 'false' ?>;
    const t2medEnabled = workplaceActions || <?= TELEPRAXIS_T2MED_ENABLED ? 'true' : 'false' ?>;
    const patientToggle = document.getElementById('t2med-patient-toggle');
    let patientIntegration = t2medEnabled && localStorage.getItem('kienzlefon_t2med_patient_enabled') !== '0';
    let telephony = null;
    const t2medBaseUrl = <?= json_encode(TELEPRAXIS_T2MED_BASE_URL, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const userFromUrl = <?= array_key_exists('benutzer', $_GET) ? 'true' : 'false' ?>;
    const workplaceFromUrl = <?= array_key_exists('arbeitsplatz', $_GET) ? 'true' : 'false' ?>;
    const bookmarkUserKey = 'telepraxis_bookmark_user:' + location.pathname;
    const userMaxLength = <?= (int)TELEPRAXIS_USER_MAXLEN ?>;
    const workplaceMaxLength = <?= (int)TELEPRAXIS_WORKPLACE_MAXLEN ?>;
    let activeIdentity = {user: '', workplace: ''};
    let currentCsrf = csrfToken;
    let isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
    let audioContext = null;
    let lastSeenIds = new Set();
    const seenIncomingSmsKeys = new Set();
    const openRecordingFiles = new Set();
    const recordingPlayers = new Map();
    let initialized = false;
    let lastEntries = [];
    let openItems = [];
    const groupsByFile = new Map();
    const expandedCalls = new Set();
    const newMessages = new Set();
    let latestRefresh = 0;
    let refreshInProgress = false;
    let lastBookmarkUrl = '';
    const openSummaryFiles = new Set();
    const openCommentFiles = new Set();
    const openSmsFiles = new Set();
    const commentDrafts = new Map();
    const smsDrafts = new Map();
    const smsSendingFiles = new Set();
    const smsRequestIds = new Map();
    const templateDialog = document.getElementById('sms-template-dialog');
    const templateForm = document.getElementById('sms-template-form');
    const templateError = document.getElementById('sms-template-error');
    let smsInfo = null;
    let smsInfoSequence = 0;
    let editedTemplate = null;
    const selected = {
        middle: new Set(),
        right: new Set(),
        trash: new Set(),
    };
    const viewModes = {
        middle: 'cards',
        right: 'cards',
        trash: 'cards',
    };

    const els = {
        userInputMenu: document.getElementById('user-input-menu'),
        userInputSetup: document.getElementById('user-input-setup'),
        workplaceInputMenu: document.getElementById('workplace-input-menu'),
        workplaceInputSetup: document.getElementById('workplace-input-setup'),
        saveWorkplaceBtnMenu: document.getElementById('save-workplace-btn-menu'),
        saveWorkplaceBtnSetup: document.getElementById('save-workplace-btn-setup'),
        bookmarkLinkBtn: document.getElementById('bookmark-link-btn'),
        bookmarkOpenBtn: document.getElementById('bookmark-open-btn'),
        trashArrowRow: document.getElementById('trash-arrow-row'),
        trashArrowBtn: document.getElementById('trash-arrow-btn'),
        trashArrowSlot: document.getElementById('trash-arrow-slot'),
        soundToggle: document.getElementById('sound-toggle'),
        completedToggle: document.getElementById('completed-toggle'),
        trashToggle: document.getElementById('trash-toggle'),
        adminLoginBtn: document.getElementById('admin-login-btn'),
        adminLogoutBtn: document.getElementById('admin-logout-btn'),
        adminPassword: document.getElementById('admin-password'),
        menuToggleBtn: document.getElementById('menu-toggle-btn'),
        topbar: document.querySelector('.topbar'),
        completedToggleTop: document.getElementById('completed-toggle-top'),
        headerMenu: document.getElementById('header-menu'),
        chips: Object.fromEntries([...document.querySelectorAll('#header-summary [data-summary-key]')]
            .map(chip => [chip.dataset.summaryKey, chip])),
        menuStats: document.getElementById('menu-stats'),
        placeSetupRow: document.getElementById('place-setup-row'),
        columns: document.getElementById('columns'),
        completedColumn: document.getElementById('completed-column'),
        leftColumn: document.getElementById('left-column'),
        middleBody: document.getElementById('middle-body'),
        rightBody: document.getElementById('right-body'),
        trashPanel: document.getElementById('trash-panel'),
        trashBody: document.getElementById('trash-body'),
        countLeft: document.getElementById('count-left'),
        countMiddle: document.getElementById('count-middle'),
        countRight: document.getElementById('count-right'),
        countTrash: document.getElementById('count-trash'),
        message: document.getElementById('message'),
        middleSelectAllBtn: document.getElementById('middle-select-all-btn'),
        middleEditBtn: document.getElementById('middle-edit-btn'),
        middleDeleteBtn: document.getElementById('middle-delete-btn'),
        rightSelectAllBtn: document.getElementById('right-select-all-btn'),
        rightRestoreBtn: document.getElementById('right-restore-btn'),
        rightDeleteBtn: document.getElementById('right-delete-btn'),
        trashSelectAllBtn: document.getElementById('trash-select-all-btn'),
        trashRestoreBtn: document.getElementById('trash-restore-btn'),
        trashDeleteBtn: document.getElementById('trash-delete-btn'),
    };

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function sanitizeWorkplaceValue(value) {
        return String(value || '').trim().replace(/[^a-zA-Z0-9_-]+/g, '').slice(0, workplaceMaxLength);
    }

    function sanitizeUserValue(value) {
        return Array.from(String(value || '').replace(/[\x00-\x1F\x7F]/g, '').trim()).slice(0, userMaxLength).join('');
    }

    function setUserInputs(value, source = null) {
        [els.userInputMenu, els.userInputSetup].forEach(input => {
            if (input && input !== source) input.value = value;
        });
    }

    function draftIdentity() {
        return {
            user: sanitizeUserValue(els.userInputMenu?.value ?? ''),
            workplace: sanitizeWorkplaceValue(els.workplaceInputMenu?.value ?? ''),
        };
    }

    function currentUser() { return activeIdentity.user; }

    function setWorkplaceInputs(value, source = null) {
        if (els.workplaceInputMenu && source !== els.workplaceInputMenu) {
            els.workplaceInputMenu.value = value;
        }
        if (els.workplaceInputSetup && source !== els.workplaceInputSetup) {
            els.workplaceInputSetup.value = value;
        }
    }

    function currentWorkplace() {
        return telephony?.version === 2 ? telephony.selectedPhone ?? telephony.boundExtension ?? '' : activeIdentity.workplace;
    }

    function applyIdentityDraft() {
        const draft = draftIdentity();
        activeIdentity = draft;
        updateIdentitySetup();
    }

    function updateIdentitySetup() {
        for (const [input, value] of [[els.userInputSetup, currentUser()], [els.workplaceInputSetup, currentWorkplace()]]) {
            input.hidden = Boolean(value);
            input.labels[0].hidden = input.hidden;
        }
        els.placeSetupRow.hidden = els.userInputSetup.hidden && els.workplaceInputSetup.hidden;
    }

    let phoneDraft = null;
    function showPhoneChoices() {
        if (telephony?.version !== 2) return;
        const number = phoneDraft ?? currentWorkplace();
        const options = [new Option('Telefon auswählen', '')];
        for (const {id,label} of telephony.choices) {
            options.push(new Option(label && label !== id ? id + ' · ' + label : id, id));
        }
        if (number && !options.some(o => o.value === number)) options.push(new Option(number,number));
        const html = options.map(option => option.outerHTML).join('');
        for (const field of ['workplaceInputMenu','workplaceInputSetup']) {
            let select = els[field];
            if (select.tagName !== 'SELECT') {
                const old = select;
                select = document.createElement('select');
                select.id = old.id;
                select.hidden = old.hidden;
                old.replaceWith(select);
                els[field] = select;
                select.addEventListener('change', handleWorkplaceInputEvent);
            }
            if (select.innerHTML !== html) select.innerHTML = html;
            if (select.value !== number) select.value = number;
        }
        updateIdentitySetup();
    }

    function setMenuOpen(isOpen) {
        if (!els.headerMenu || !els.menuToggleBtn) return;
        if (isOpen) telephony?.loadPhoneChoices();
        els.headerMenu.hidden = !isOpen;
        els.menuToggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function setDocumentTitle(entries) {
        const neu = (entries || []).filter(entry => entry && !entry.deleted && entry.status === 'neu').length;
        const title = `Neu: ${neu} – ${appName} v${appVersion}`;
        if (document.title !== title) document.title = title;
    }

    function showMessage(text, isError = false) {
        els.message.textContent = text;
        els.message.className = `message show ${isError ? 'error' : 'success'}`;
        window.clearTimeout(showMessage._timer);
        showMessage._timer = window.setTimeout(() => {
            els.message.className = 'message';
            els.message.textContent = '';
        }, 3500);
    }

    function loadSummaryState() {
        try {
            const stored = JSON.parse(localStorage.getItem('telepraxis_open_summaries') || '[]');
            if (Array.isArray(stored)) {
                stored.forEach(file => {
                    if (typeof file === 'string' && file) openSummaryFiles.add(file);
                });
            }
        } catch (error) {
            // ignorieren
        }
    }

    function saveSummaryState() {
        try {
            localStorage.setItem('telepraxis_open_summaries', JSON.stringify(Array.from(openSummaryFiles)));
        } catch (error) {
            // ignorieren
        }
    }

    function setupExtensionPin(panel) {
        const summary = panel.querySelector('summary');
        const pin = document.getElementById('extensions-pinned');
        const key = 'kienzlefon_extensions_pinned:' + location.pathname;
        pin.checked = localStorage.getItem(key) === '1';
        if (pin.checked) panel.open = true;
        pin.addEventListener('change', () => {
            if (pin.checked) panel.open = true;
            localStorage.setItem(key, pin.checked ? '1' : '0');
        });
        summary.addEventListener('click', event => {
            if (pin.checked && event.target !== pin) event.preventDefault();
        });
        panel.addEventListener('toggle', () => {
            if (pin.checked && !panel.open) panel.open = true;
        });

        // Vor dem normalen Telefonie-Handler abfangen, damit T bei fixierter
        // Liste nur die Tastaturwahl umschaltet, ohne die Liste einzuklappen.
        document.addEventListener('keydown', event => {
            if (!pin.checked || panel.hidden || event.key.toUpperCase() !== 'T' || event.defaultPrevented
                || event.repeat || event.isComposing || event.altKey || event.metaKey || event.ctrlKey
                || telephony.sheet.el.open || (event.target !== pin && event.target.closest?.(
                    'input,textarea,select,[contenteditable]:not([contenteditable="false"]),[role="textbox"],dialog[open]'))) return;
            event.preventDefault();
            telephony.shortcuts = !telephony.shortcuts && telephony.workplaceActions && telephony.deskReady()
                && telephony.overview?.extensions.length ? telephony.overview.extensions.map(ext => ext.id) : null;
            telephony.shortcutPage = 0;
            summary.focus({preventScroll:true});
            telephony.paint();
        });
    }

    function loadLocalSettings() {
        // Nur ein expliziter Benutzerparameter (auch benutzer=) ersetzt den Namen.
        // Benutzervorgaben aus Links bleiben auf diesen Tab und diese App beschränkt.
        if (!userFromUrl) {
            const tabUser = workplaceFromUrl ? sessionStorage.getItem(bookmarkUserKey) : null;
            setUserInputs(sanitizeUserValue(tabUser ?? localStorage.getItem('telepraxis_user')
                ?? localStorage.getItem('telepraxis_workplace') ?? ''));
        }
        if (!userFromUrl && !workplaceFromUrl) {
            // Der alte Schlüssel telepraxis_workplace enthielt oft einen Personennamen, keine client_id.
            setWorkplaceInputs(sanitizeWorkplaceValue(localStorage.getItem('telepraxis_client_id') || ''));
            sessionStorage.removeItem(bookmarkUserKey);
        }
        applyIdentityDraft();
        if (userFromUrl) sessionStorage.setItem(bookmarkUserKey, currentUser());
        const soundEnabled = localStorage.getItem('telepraxis_sound_enabled');
        els.soundToggle.checked = soundEnabled === null ? true : soundEnabled === '1';
        const showCompleted = localStorage.getItem('telepraxis_show_completed');
        const showCompletedValue = showCompleted === null ? true : showCompleted === '1';
        els.completedToggle.checked = showCompletedValue;
        if (els.completedToggleTop) {
            els.completedToggleTop.checked = showCompletedValue;
        }
        if (els.trashToggle) {
            els.trashToggle.checked = localStorage.getItem('telepraxis_show_trash') === '1';
        }
        ['middle', 'right', 'trash'].forEach(area => {
            const mode = localStorage.getItem(`telepraxis_view_${area}`);
            if (mode === 'cards' || mode === 'table') {
                viewModes[area] = mode;
            }
        });
        loadSummaryState();
        applyVisibilitySettings();
        updateViewButtons();
    }

    async function saveWorkplace() {
        const previous = currentWorkplace();
        const managed = telephony?.version === 2;
        // Nur eine ausdrückliche Telefonwahl ändert die Zuordnung. '' bedeutet Abwählen.
        if (managed && phoneDraft !== null && phoneDraft !== previous) {
            if (!await telephony.selectPhone(phoneDraft)) {
                phoneDraft = null;
                showPhoneChoices();
                return;
            }
        }
        phoneDraft = null;
        applyIdentityDraft();
        setUserInputs(currentUser());
        setWorkplaceInputs(currentWorkplace());
        localStorage.setItem('telepraxis_user', currentUser());
        sessionStorage.removeItem(bookmarkUserKey);
        if (!managed) localStorage.setItem('telepraxis_client_id', currentWorkplace());
        if (!managed && previous !== currentWorkplace()) telephony?.restart();
        hideBookmarkOpen();
        showMessage(`Gespeichert · Benutzer: ${currentUser() || '—'} · Telefon: ${currentWorkplace() || '—'}`);
        render(lastEntries);
    }

    function hideBookmarkOpen() {
        lastBookmarkUrl = '';
        if (els.bookmarkOpenBtn) {
            els.bookmarkOpenBtn.hidden = true;
        }
    }

    function trashIsOpen() {
        return isAdmin && !!els.trashToggle?.checked;
    }

    function applyVisibilitySettings() {
        const showCompleted = !!(els.completedToggle?.checked);
        if (els.completedToggleTop && els.completedToggleTop.checked !== showCompleted) {
            els.completedToggleTop.checked = showCompleted;
        }
        if (els.completedToggle && els.completedToggle.checked !== showCompleted) {
            els.completedToggle.checked = showCompleted;
        }
        localStorage.setItem('telepraxis_show_completed', showCompleted ? '1' : '0');
        if (showCompleted) {
            els.completedColumn.classList.remove('hidden');
            els.columns.classList.remove('hide-completed');
        } else {
            els.completedColumn.classList.add('hidden');
            els.columns.classList.add('hide-completed');
        }
        const showTrash = trashIsOpen();
        if (els.trashToggle) {
            localStorage.setItem('telepraxis_show_trash', els.trashToggle.checked ? '1' : '0');
        }
        els.trashPanel.classList.toggle('hidden', !showTrash);
        if (els.trashArrowRow) {
            els.trashArrowRow.hidden = !isAdmin && !showTrash;
        }
        if (els.trashArrowBtn) {
            setText(els.trashArrowBtn, `Papierkorb (${showTrash ? '↓' : '↑'})`);
            if (showTrash && els.trashArrowSlot && els.trashArrowBtn.parentElement !== els.trashArrowSlot) {
                els.trashArrowSlot.appendChild(els.trashArrowBtn);
            } else if (!showTrash && els.trashArrowRow && els.trashArrowBtn.parentElement !== els.trashArrowRow) {
                els.trashArrowRow.appendChild(els.trashArrowBtn);
            }
        }
    }

    function updateViewButtons() {
        document.querySelectorAll('[data-view-target][data-view-mode]').forEach(button => {
            const target = button.getAttribute('data-view-target');
            const mode = button.getAttribute('data-view-mode');
            button.classList.toggle('active', viewModes[target] === mode);
        });
    }

    function ensureAudioContext() {
        if (!audioContext) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (Ctx) {
                audioContext = new Ctx();
            }
        }
        if (audioContext && audioContext.state === 'suspended') {
            audioContext.resume().catch(() => {});
        }
    }

    function playNotificationTone() {
        if (!els.soundToggle.checked) return;
        ensureAudioContext();
        if (!audioContext) return;

        const base = audioContext.currentTime;
        const durations = [0.08, 0.08, 0.08, 0.24];
        let offset = 0;
        durations.forEach(duration => {
            const start = base + offset;
            const gain = audioContext.createGain();
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(0.2, start + 0.015);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
            gain.connect(audioContext.destination);

            const osc = audioContext.createOscillator();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(1046, start);
            osc.connect(gain);
            osc.start(start);
            osc.stop(start + duration);
            offset += duration + 0.05;
        });
    }

    function byCallTime(a, b) {
        return (Date.parse(a.received_at) || 0) - (Date.parse(b.received_at) || 0)
            || a.file.localeCompare(b.file);
    }

    function callOwners(calls) {
        return [...new Set(calls.filter(call => call.status === 'in_bearbeitung' && call.last_user)
            .map(call => call.last_user))];
    }

    function isMyWork(item) {
        const user = currentUser();
        return user !== '' && item.status === 'in_bearbeitung'
            && (item.owners ? item.owners.includes(user) : item.last_user === user);
    }

    // Nur die Anzeige gruppieren. Jede Aktion verweist weiter auf die Originaldatei.
    function groupOpenCalls(entries, previous) {
        const buckets = new Map();
        const old = new Map(previous.map(call => [call.file, call]));
        const activeKeys = new Set();
        groupsByFile.clear();
        for (const call of entries) {
            if (call.deleted || !['neu', 'in_bearbeitung'].includes(call.status)) continue;
            const key = call.callback_key || 'file:' + call.file;
            if (!buckets.has(key)) buckets.set(key, []);
            buckets.get(key).push(call);
        }
        const items = [];
        const workingFiles = new Set();
        for (const calls of buckets.values()) {
            calls.sort(byCallTime);
            let item = calls[0];
            if (calls.length > 1) {
                const owners = callOwners(calls);
                // Bei gleicher Eingangszeit den noch neuen Anruf in der Vorschau zeigen.
                const latest = calls[calls.length - 1];
                const primary = calls.find(call => call.urgent)
                    || calls.find(call => call.status === 'neu' && call.received_at === latest.received_at)
                    || latest;
                item = {...primary, calls, owners};
                if (calls.some(call => call.status === 'in_bearbeitung')) {
                    item.status = 'in_bearbeitung';
                    item.last_user = owners.join(', ');
                }
                activeKeys.add(item.callback_key);
                for (const call of calls) groupsByFile.set(call.file, item);
                // Die Auswahl folgt der Gruppe, auch wenn ein anderer Anruf dringend wird.
                if (calls.some(call => selected.middle.has(call.file))) selected.middle.add(item.file);
            }
            items.push(item);
            if (!isMyWork(item)) continue;
            for (const call of calls) {
                workingFiles.add(call.file);
                const prior = old.get(call.file);
                if (call.status === 'neu' && (!prior || prior.deleted || prior.status === 'abgeschlossen')) {
                    newMessages.add(call.file);
                }
                if (prior && call.comments?.some(c => c.kind === 'sms_received'
                    && !prior.comments?.some(p => p.sms_received_key === c.sms_received_key))) {
                    newMessages.add(call.file);
                }
            }
        }
        for (const file of newMessages) if (!workingFiles.has(file)) newMessages.delete(file);
        for (const key of expandedCalls) if (!activeKeys.has(key)) expandedCalls.delete(key);
        return items;
    }

    function sortMiddle(a, b) {
        if (!!a.urgent !== !!b.urgent) return a.urgent ? -1 : 1;
        if (!a.urgent && a.status !== b.status) return a.status === 'neu' ? -1 : 1;
        if (Number(a.category_order) !== Number(b.category_order)) return Number(a.category_order) - Number(b.category_order);
        return String(b.received_at || '').localeCompare(String(a.received_at || ''));
    }

    function sortLeft(a, b) {
        if (!!a.urgent !== !!b.urgent) return a.urgent ? -1 : 1;
        return byCallTime(a.calls?.[0] || a, b.calls?.[0] || b);
    }

    function sortRight(a, b) {
        if (!!a.urgent !== !!b.urgent) return a.urgent ? -1 : 1;
        return String(b.last_updated_at || '').localeCompare(String(a.last_updated_at || ''));
    }

    function getEntryByFile(file) {
        return lastEntries.find(entry => String(entry.file || '') === String(file || '')) || null;
    }

    function areaEntries(area) {
        if (area === 'middle') {
            return openItems.filter(item => !isMyWork(item)).sort(sortMiddle);
        }
        if (area === 'right') {
            return lastEntries.filter(entry => !entry.deleted && entry.status === 'abgeschlossen').sort(sortRight);
        }
        if (area === 'trash') {
            return lastEntries.filter(entry => entry.deleted).sort(sortRight);
        }
        return [];
    }

    function captureTransientState() {
        const active = document.activeElement;
        const state = {
            commentFocus: null,
            smsFocus: null,
            scrolls: {
                left: els.leftColumn ? els.leftColumn.scrollTop : 0,
                middle: els.middleBody ? els.middleBody.scrollTop : 0,
                right: els.rightBody ? els.rightBody.scrollTop : 0,
                trash: els.trashBody ? els.trashBody.scrollTop : 0,
            }
        };
        const card = active?.closest('[data-entry-file]');
        if (card && active === card && els.middleBody.contains(card)) {
            state.focusedCard = {file: card.dataset.entryFile, index: [...card.parentElement.children].indexOf(card)};
        }
        if (card && active.matches('button,input,a,summary')) {
            state.control = {file:card.dataset.entryFile, tag:active.tagName, attrs:[...active.attributes]
                .filter(attr => attr.name.startsWith('data-')).map(attr => [attr.name, attr.value])};
        }
        if (active && active.matches && active.matches('[data-comment-input]')) {
            state.commentFocus = {
                file: String(active.getAttribute('data-comment-input') || ''),
                start: active.selectionStart ?? null,
                end: active.selectionEnd ?? null,
            };
        }
        if (active && active.matches && active.matches('[data-sms-input]')) {
            state.smsFocus = {
                file: String(active.getAttribute('data-sms-input') || ''),
                start: active.selectionStart ?? null,
                end: active.selectionEnd ?? null,
            };
        }
        return state;
    }

    function restoreTransientState(state) {
        if (!state) return;
        if (els.leftColumn) els.leftColumn.scrollTop = state.scrolls.left || 0;
        if (els.middleBody) els.middleBody.scrollTop = state.scrolls.middle || 0;
        if (els.rightBody) els.rightBody.scrollTop = state.scrolls.right || 0;
        if (els.trashBody) els.trashBody.scrollTop = state.scrolls.trash || 0;
        if (state.focusedCard && document.activeElement?.dataset.entryFile !== state.focusedCard.file) {
            const cards = [...els.middleBody.querySelectorAll('.middle-grid .card')];
            const previous = cards.find(card => card.dataset.entryFile === state.focusedCard.file);
            const next = previous || cards[Math.min(state.focusedCard.index, cards.length - 1)];
            (next || document.querySelector('.middle-column .area-open')).focus({preventScroll:true});
            if (next && !previous) next.scrollIntoView({block:'nearest'});
        }
        if (state.control) {
            const {file,tag,attrs} = state.control;
            const selector = tag + attrs.map(([key,val]) => `[${CSS.escape(key)}="${CSS.escape(val)}"]`).join('');
            document.querySelector(`[data-entry-file="${CSS.escape(file)}"] ${selector}`)?.focus({preventScroll:true});
        }
        if (state.commentFocus && state.commentFocus.file) {
            const input = document.querySelector(`[data-comment-input="${CSS.escape(state.commentFocus.file)}"]`);
            if (input) {
                if (document.activeElement !== input) input.focus({preventScroll: true});
                if (typeof state.commentFocus.start === 'number' && typeof state.commentFocus.end === 'number'
                    && (input.selectionStart !== state.commentFocus.start || input.selectionEnd !== state.commentFocus.end)) {
                    input.setSelectionRange(state.commentFocus.start, state.commentFocus.end);
                }
            }
        }
        if (state.smsFocus && state.smsFocus.file) {
            const input = document.querySelector(`[data-sms-input="${CSS.escape(state.smsFocus.file)}"]`);
            if (input) {
                if (document.activeElement !== input) input.focus({preventScroll: true});
                if (typeof state.smsFocus.start === 'number' && typeof state.smsFocus.end === 'number'
                    && (input.selectionStart !== state.smsFocus.start || input.selectionEnd !== state.smsFocus.end)) {
                    input.setSelectionRange(state.smsFocus.start, state.smsFocus.end);
                }
            }
        }
    }

    function selectionChecked(area, file) {
        return selected[area] && selected[area].has(String(file || ''));
    }

    function setSelection(area, file, checked) {
        if (!selected[area]) return;
        const key = String(file || '');
        if (!key) return;
        if (checked) {
            selected[area].add(key);
        } else {
            selected[area].delete(key);
        }
    }

    function syncSelection(area, entries) {
        const valid = new Set((entries || []).map(entry => String(entry.file || '')));
        Array.from(selected[area] || []).forEach(file => {
            if (!valid.has(file)) {
                selected[area].delete(file);
            }
        });
    }

    function createSelectionControl(area, entry, tableMode = false) {
        const checked = selectionChecked(area, entry.file) ? ' checked' : '';
        if (tableMode) {
            return `<div class="table-check"><input type="checkbox" aria-label="Vorgang auswählen" data-select-area="${escapeHtml(area)}" data-select-file="${escapeHtml(entry.file)}"${checked}></div>`;
        }
        return `<label class="selection-row"><input type="checkbox" data-select-area="${escapeHtml(area)}" data-select-file="${escapeHtml(entry.file)}"${checked}> <span>Auswählen</span></label>`;
    }

    function t2medUrl(action, rawPhone) {
        if (!t2medEnabled || !currentWorkplace()) return '';
        const phone = String(rawPhone || '').trim().replace(/[\s()./\-]/g, '');
        if (!/^\+?[0-9]{3,}$/.test(phone)) return '';
        try {
            const url = new URL(t2medBaseUrl);
            if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password || url.search || url.hash) return '';
            url.pathname = `${url.pathname.replace(/\/+$/, '')}/${action}`;
            url.searchParams.set('client_id', currentWorkplace());
            url.searchParams.set('telefon', phone);
            if (action === 'waehlen') { url.searchParams.set('sofort', '1'); url.searchParams.set('auto_close', '1'); }
            if (action === 'patient-oeffnen') url.searchParams.set('auto_close', '1');
            return url.toString();
        } catch (error) {
            return '';
        }
    }

    function phoneCopyButton(number) {
        return `<button type="button" class="phone-copy" data-copy-phone="${escapeHtml(number)}" title="Nummer kopieren" aria-label="Nummer kopieren">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M5 16a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2"/></svg>
        </button>`;
    }

    function createPhoneActions(display, telHref, rawPhone, cssClass = 'phone-link') {
        const label = `<span class="phone-digits">${escapeHtml(display || '—')}</span>`;
        if (!telHref) return `<span class="${cssClass}">${label}</span>`;
        const link = createPhoneLink(display, telHref, rawPhone, cssClass, label);
        return `<span class="phone-actions">${link}${phoneCopyButton(telHref)}</span>`;
    }

    function createPhoneLink(display, telHref, rawPhone, cssClass, label) {
        if (pairedTelephony && !workplaceActions) return `<span class="${cssClass}">${label}</span>`;
        if (!t2medEnabled) return `<a class="${cssClass}" href="tel:${escapeHtml(telHref)}">${label}</a>`;
        const callUrl = t2medUrl('waehlen', rawPhone);
        const action = `aria-label="${escapeHtml(display)} anrufen"`;
        if (workplaceActions) return `<button type="button" class="${cssClass}" data-workplace-dial="${escapeHtml(rawPhone || telHref)}" ${action}>${label}</button>`;
        const reason = 'Bitte die Angabe im Feld „Telefon“ und die Middleware-Adresse prüfen.';
        return callUrl
            ? `<a class="${cssClass}" href="${escapeHtml(callUrl)}" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer" ${action}>${label}</a>`
            : `<button type="button" class="${cssClass}" data-t2med-unavailable="${reason}">${label}</button>`;
    }

    function setupPhoneTooltip() {
        const phoneTooltip = document.getElementById('phone-tooltip');
        const phoneControls = '.phone-link, .transmitted-link, .call-number';
        let tooltipPhone = null;

        function positionPhoneTooltip() {
            const digits = tooltipPhone?.querySelector('.phone-digits');
            const callable = tooltipPhone?.matches('a[href], button[data-workplace-dial]:enabled');
            const clipped = digits && digits.scrollWidth > digits.clientWidth;
            if (!digits?.isConnected || (!clipped && !callable)) {
                phoneTooltip.hidden = true;
                return;
            }
            phoneTooltip.textContent = [clipped && digits.textContent, callable && 'Nummer anrufen'].filter(Boolean).join(' · ');
            phoneTooltip.hidden = false;
            const rect = digits.getBoundingClientRect();
            const left = Math.min(rect.right - phoneTooltip.offsetWidth, document.documentElement.clientWidth - phoneTooltip.offsetWidth - 4);
            phoneTooltip.style.left = Math.max(4, left) + 'px';
            const above = rect.top - phoneTooltip.offsetHeight - 4;
            phoneTooltip.style.top = (above >= 0 ? above : rect.bottom + 4) + 'px';
        }

        const phoneResize = new ResizeObserver(positionPhoneTooltip);
        function trackPhoneTooltip(control) {
            if (tooltipPhone === control) return;
            phoneResize.disconnect();
            tooltipPhone = control;
            if (control) phoneResize.observe(control);
            positionPhoneTooltip();
        }
        for (const eventName of ['pointerover', 'focusin', 'pointerout', 'focusout']) {
            document.addEventListener(eventName, event => {
                const target = eventName.endsWith('out') ? event.relatedTarget : event.target;
                trackPhoneTooltip(target?.closest?.(phoneControls) || null);
            });
        }
        document.addEventListener('scroll', () => { if (tooltipPhone) positionPhoneTooltip(); }, true);
        window.addEventListener('resize', () => { if (tooltipPhone) positionPhoneTooltip(); });
    }

    function patientButtons(matches, phone, separator = '') {
        if (!patientIntegration || !Array.isArray(matches)) return '';
        return matches.map(p => {
            const name = [p.nachname, p.vorname].filter(Boolean).join(', ') || p.name || 'Name unbekannt';
            const birth = /^(\d{4})-(\d\d)-(\d\d)$/.exec(p.geburtsdatum || '');
            const tip = name + (birth ? `, ${+birth[3]}.${+birth[2]}.${birth[1]}` : '') + ' aus T2med';
            const attrs = phone && Number.isSafeInteger(p.patientennummer) && p.patientennummer > 0
                ? `data-patient="${p.patientennummer}" data-number="${escapeHtml(phone)}"` : 'disabled';
            return `<button type="button" class="patient-hit" ${attrs} aria-label="${escapeHtml(tip)}"><span class="patient-label">${escapeHtml(name)}</span><span role="tooltip" class="patient-tooltip">${escapeHtml(tip)}</span></button>`;
        }).join(separator);
    }

    function patientMatches(entry) {
        if (!patientIntegration || !Array.isArray(entry.rufnummernaufloesung)) return '';
        const results = entry.rufnummernaufloesung.filter(r => r && Array.isArray(r.treffer));
        return results.map(result => {
            if (!result.treffer.length) return '';
            const rows = [];
            for (let i = 0; i < result.treffer.length; i += 2) {
                const hits = patientButtons(result.treffer.slice(i, i + 2), result.nummer);
                rows.push(`<div class="patient-hits">${hits}</div>`);
            }
            const phone = results.length > 1 ? `<small>${escapeHtml(result.nummer)}</small>` : '';
            return `<div class="patient-result">${phone}${rows.join('')}</div>`;
        }).join('');
    }

    function createCategoryTags(entry, plain = false) {
        const labels = entry.anliegen?.parts.length
            ? [...new Set(entry.anliegen.parts.map(part => part.label))]
            : [entry.category_label || '—'];
        if (plain && !entry.anliegen) return escapeHtml(labels[0]);
        const tags = labels.map(label => `<span class="category-tag">${escapeHtml(label)}</span>`).join('');
        return labels.length > 1 ? `<span class="anliegen-tags">${tags}</span>` : tags;
    }

    function createHeader(entry, grouped = false) {
        const nameLine = entry.person_display
            ? `
                <div class="header-line name-line name-line-left">
                    <button type="button" class="name-button" data-copy-name="${escapeHtml(entry.person_copy || '')}" title="${escapeHtml(entry.person_display)}">
                        <span class="name-main">${escapeHtml(entry.person_name || '')}</span>
                    </button>
                    ${entry.person_birth_date ? `<span class="name-birth" data-copy-birth="${escapeHtml(entry.person_birth_date)}" title="${escapeHtml(entry.person_birth_date)}">${escapeHtml(entry.person_birth_date)}</span>` : ''}
                </div>`
            : `<div class="header-line name-line"><strong>Kein Name angegeben</strong>${entry.person_birth_date ? `<span class="name-birth" data-copy-birth="${escapeHtml(entry.person_birth_date)}">${escapeHtml(entry.person_birth_date)}</span>` : ''}</div>`;

        const phoneNode = grouped ? '' : createPhoneActions(entry.telephone_display, entry.telephone_href, entry.telephone_raw);
        const matches = patientMatches(entry);

        const urgentNode = entry.urgent ? '<span class="urgent-mark">!</span>' : '';
        const workplaceNode = (entry.status === 'in_bearbeitung' && entry.last_user)
            ? `<span class="workplace-chip" title="${escapeHtml(entry.last_user)}">bei ${escapeHtml(entry.last_user)}</span>`
            : '';

        return `
            <div class="card-header-box">
                ${nameLine}
                ${entry.person_name_extra ? `<div class="call-name-extra">Weitere Namensangabe · ${escapeHtml(entry.person_name_extra)}</div>` : ''}
                ${matches || phoneNode ? `<div class="header-line header-matches">
                    <div>${matches}</div>
                    ${phoneNode}
                </div>` : ''}
                <div class="header-line">
                    <div class="header-left">
                        ${urgentNode}
                        ${workplaceNode}
                    </div>
                    <div class="header-date">${escapeHtml(entry.received_at_display)}</div>
                </div>
            </div>`;
    }

    function createCommentItems(entry) {
        const comments = Array.isArray(entry.comments) ? entry.comments.filter(comment => comment && comment.text) : [];
        if (!comments.length) return '';
        return `
            <div class="detail-block">
                <h4>Kommentare</h4>
                <div class="comments-list">
                    ${comments.map(comment => `
                        <div class="comment-item${comment.kind === 'sms_received' ? ' comment-item-sms' : ''}">
                            <div class="comment-meta">${comment.kind === 'sms_received' ? `<span class="comment-sms-label">SMS eingegangen</span> · ${escapeHtml(comment.created_at_display || '—')} · von ${escapeHtml(comment.sms_sender || '—')}` : `${escapeHtml(comment.created_at_display || '—')} · Benutzer: ${escapeHtml(comment.benutzer || '—')}`}</div>
                            <div class="comment-text">${escapeHtml(comment.text || '')}</div>
                        </div>`).join('')}
                </div>
            </div>`;
    }

    function createCommentEditor(entry) {
        const file = String(entry.file || '');
        if (!openCommentFiles.has(file)) return '';
        const draft = commentDrafts.get(file) || '';
        return `
            <div class="comment-editor">
                <textarea rows="3" data-comment-input="${escapeHtml(file)}" placeholder="Kommentar eingeben">${escapeHtml(draft)}</textarea>
                <div class="comment-editor-actions">
                    <button class="btn btn-primary" type="button" data-save-comment="${escapeHtml(file)}">Speichern</button>
                    <button class="btn" type="button" data-toggle-comment="${escapeHtml(file)}">Schließen</button>
                </div>
            </div>`;
    }

    function createReceivedSmsHistory(entry) {
        // Nur im Papierkorb bleibt der Verlauf auf Vorgänge mit eingegangener SMS beschränkt.
        if (entry.deleted && !entry.comments?.some(comment => comment?.kind === 'sms_received')) return '';
        return createCommentItems(entry);
    }

    async function smsApi(body) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 10000);
        let response, data;
        try {
            response = await fetch('telepraxis-sms-api.php', {
                method: 'POST', credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body), signal:controller.signal,
            });
            data = await response.json();
        } catch {
            throw new Error('Keine Bestätigung erhalten. Bitte die Vorlagenliste prüfen.');
        } finally {
            clearTimeout(timer);
        }
        if (!response.ok || !data.ok || data.api_version !== 1) {
            const messages = {
                template_conflict: 'Vorlage wurde inzwischen geändert oder gelöscht. Bitte erneut auswählen.',
                invalid_name: 'Bitte eine Bezeichnung mit bis zu 80 Zeichen eingeben.',
                empty_text: 'SMS-Text fehlt.', text_too_long: 'SMS-Text ist zu lang.',
            };
            throw new Error(messages[data.error] || 'SMS-Vorlagen sind momentan nicht verfügbar.');
        }
        return data;
    }

    async function refreshSmsInfo() {
        const seq = ++smsInfoSequence;
        let info;
        try {
            info = await smsApi({op: 'info'});
        } catch {
            info = {templates_available: false, templates: []};
        }
        if (seq !== smsInfoSequence || JSON.stringify(info) === JSON.stringify(smsInfo)) return;
        smsInfo = info;
        if (openSmsFiles.size) render(lastEntries);
        if (templateDialog.open) updateSmsCount(templateForm.elements.bodyText);
    }

    function smsCount(text) {
        const max = smsInfo?.max_text_length;
        const length = smsInfo?.length_unit === 'utf16' ? text.length : [...text].length;
        return {label: max ? `${length} / ${max}` : '', over: !!max && length > max};
    }

    function updateSmsCount(input) {
        const counter = input.closest('.comment-editor').querySelector('.sms-count');
        const count = smsCount(input.value);
        counter.textContent = count.label;
        counter.classList.toggle('over', count.over);
    }

    function smsTemplateList(disabled) {
        if (!smsInfo) return '<div class="comment-meta">Vorlagen werden geladen …</div>';
        if (!smsInfo.templates_available) return '<div class="comment-meta">Vorlagen momentan nicht verfügbar.</div>';
        if (!smsInfo.templates.length) return '';
        const icon = path => `<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="${path}"/></svg>`;
        return `<div class="sms-templates" role="group" aria-label="SMS-Vorlagen">${smsInfo.templates.map(item => {
            const name = escapeHtml(item.name);
            const id = escapeHtml(item.id);
            return `<div class="sms-template" data-template-key="${id}">
                <button type="button" data-template-use="${id}" title="${escapeHtml(item.text)}" ${disabled}>${name}</button>
                <button type="button" data-template-edit="${id}" aria-label="${name} bearbeiten" title="Bearbeiten" ${disabled}>${icon('M4 20l5-1L21 7l-4-4L5 15z M14 6l4 4')}</button>
                <button type="button" data-template-delete="${id}" aria-label="${name} löschen" title="Löschen" ${disabled}>${icon('M3 6h18 M9 6V3h6v3 M5 6l1 15h12l1-15 M10 10v7 M14 10v7')}</button>
            </div>`;
        }).join('')}</div>`;
    }

    function openSmsTemplate(item, draft) {
        editedTemplate = item;
        document.getElementById('sms-template-title').textContent = item ? 'SMS-Vorlage bearbeiten' : 'Als Vorlage speichern';
        templateError.textContent = '';
        templateForm.elements.titleText.value = item?.name || '';
        templateForm.elements.bodyText.value = item?.text ?? draft;
        updateSmsCount(templateForm.elements.bodyText);
        templateDialog.showModal();
        templateForm.elements.titleText.focus();
    }

    document.getElementById('sms-template-cancel').onclick = () => templateDialog.close();
    templateDialog.oncancel = event => {
        if (templateForm.querySelector('[type=submit]').disabled) event.preventDefault();
    };
    templateForm.elements.bodyText.oninput = event => updateSmsCount(event.target);
    templateForm.onsubmit = async event => {
        event.preventDefault();
        const submit = templateForm.querySelector('[type=submit]');
        if (submit.disabled) return;
        for (const element of templateForm.elements) element.disabled = true;
        templateError.textContent = '';
        const body = {op:'template_save', name:templateForm.elements.titleText.value.trim(), text:templateForm.elements.bodyText.value};
        if (editedTemplate) Object.assign(body, {id:editedTemplate.id, revision:editedTemplate.revision});
        try {
            await smsApi(body);
            templateDialog.close();
            showMessage('Vorlage gespeichert.');
        } catch (error) {
            templateError.textContent = error.message;
        } finally {
            for (const element of templateForm.elements) element.disabled = false;
            refreshSmsInfo();
        }
    };

    async function handleSmsTemplate(button) {
        const editor = button.closest('.sms-editor');
        const input = editor.querySelector('[data-sms-input]');
        if (input.disabled) return;
        if (button.hasAttribute('data-template-new')) {
            if (!input.value.trim()) return showMessage('Bitte zuerst einen SMS-Text eingeben.', true);
            return openSmsTemplate(null, input.value);
        }
        const id = button.closest('[data-template-key]').dataset.templateKey;
        const item = smsInfo?.templates.find(entry => entry.id === id);
        if (!item) return;
        if (button.hasAttribute('data-template-use')) {
            input.value = item.text;
            input.dispatchEvent(new Event('input', {bubbles:true}));
            input.focus();
        } else if (button.hasAttribute('data-template-edit')) {
            openSmsTemplate(item);
        } else if (window.confirm(`Vorlage „${item.name}“ für alle Benutzer löschen?`)) {
            try {
                await smsApi({op:'template_delete', id, revision:item.revision});
                showMessage('Vorlage gelöscht.');
            } catch (error) {
                showMessage(error.message, true);
            }
            refreshSmsInfo();
        }
    }

    function createSmsEditor(entry) {
        const file = String(entry.file || '');
        if (!openSmsFiles.has(file) || !entry.sms_phone_href) return '';
        const draft = smsDrafts.get(file) || '';
        const sending = smsSendingFiles.has(file);
        const count = smsCount(draft);
        const disabled = sending ? 'disabled' : '';
        return `
            <div class="comment-editor sms-editor">
                <div class="comment-meta">SMS an Rückrufnummer ${escapeHtml(entry.sms_phone_display || entry.sms_phone_href || '—')}</div>
                <div>${smsTemplateList(disabled)}</div>
                <textarea rows="3" data-sms-input="${escapeHtml(file)}" placeholder="SMS-Text eingeben" ${disabled}>${escapeHtml(draft)}</textarea>
                <div class="sms-footer">
                    <button class="btn" type="button" data-template-new ${sending || !smsInfo?.templates_available ? 'disabled' : ''}>Als Vorlage speichern</button>
                    <span class="sms-count${count.over ? ' over' : ''}">${count.label}</span>
                </div>
                <div class="comment-editor-actions">
                    <button class="btn btn-primary" type="button" data-send-sms="${escapeHtml(file)}" ${disabled}>${sending ? 'Sende SMS...' : 'SMS senden'}</button>
                    <button class="btn" type="button" data-toggle-sms="${escapeHtml(file)}" ${disabled}>Schließen</button>
                </div>
            </div>`;
    }

    function createRecordings(entry) {
        if (entry.audio_failed) return '<div class="detail-block">Die Audioaufnahmen konnten nicht übertragen werden.</div>';
        const clips = Array.isArray(entry.recordings) ? entry.recordings : [];
        if (!clips.length) return '';
        const file = String(entry.file || '');
        const expanded = openRecordingFiles.has(file);
        const clipsHtml = expanded
            ? `<div class="recordings-list">${clips.map(clip => `
                <div class="recordings-row">
                    <span class="recordings-label">${escapeHtml(clip.label)}</span>
                    <div class="recordings-player-slot"
                         data-recording-key="${escapeHtml(file + '::' + clip.file)}"
                         data-recording-url="${escapeHtml(clip.url)}"
                         data-recording-label="${escapeHtml(clip.label)}"></div>
                </div>`).join('')}</div>`
            : '';
        return `<div class="detail-block recordings-block">
            <button class="recordings-toggle" type="button" data-toggle-recordings="${escapeHtml(file)}" aria-expanded="${expanded}">
                <span>🎧 Originalaufnahmen <span class="recordings-count">(${clips.length})</span></span>
                <span aria-hidden="true">${expanded ? '▴' : '▾'}</span>
            </button>
            ${clipsHtml}
        </div>`;
    }

    // Reuse real HTMLMediaElement instances across 5-second polling rerenders.
    // Recreating them on every refresh would stop playback and reset its position.
    function syncRecordingPlayers() {
        const active = new Set();
        document.querySelectorAll('[data-recording-key]').forEach(slot => {
            const key = slot.getAttribute('data-recording-key');
            const url = slot.getAttribute('data-recording-url');
            if (!key || !url) return;
            let player = recordingPlayers.get(key);
            if (!player || player.getAttribute('src') !== url) {
                if (player) player.pause();
                player = document.createElement('audio');
                player.controls = true;
                player.preload = 'none';
                player.src = url;
                player.setAttribute('aria-label', slot.getAttribute('data-recording-label') || 'Originalaufnahme');
                player.addEventListener('error', () => {
                    showMessage('Originalaufnahme nicht erreichbar. recordings-Freigabe und Dateirechte prüfen.', true);
                });
                player.addEventListener('play', () => {
                    recordingPlayers.forEach(other => {
                        if (other !== player && !other.paused) other.pause();
                    });
                });
                recordingPlayers.set(key, player);
            }
            if (player.parentNode !== slot) slot.appendChild(player);
            active.add(key);
        });
        for (const [key, player] of recordingPlayers) {
            if (!active.has(key)) {
                player.pause();
                recordingPlayers.delete(key);
            }
        }
    }

    function createLeftExtras(entry) {
        const isSummaryOpen = openSummaryFiles.has(String(entry.file || ''));
        const summaryBlock = entry.summary
            ? `<div class="detail-block"><details data-summary-file="${escapeHtml(entry.file || '')}"${isSummaryOpen ? ' open' : ''}><summary>Zusammenfassung des Gesprächs</summary><p>${escapeHtml(entry.summary)}</p></details></div>`
            : '';
        const transmittedValue = entry.transmitted_phone_display || '—';
        const transmittedNode = createPhoneActions(transmittedValue, entry.transmitted_phone_href, entry.transmitted_phone_raw, 'transmitted-link');
        return `
            ${summaryBlock}
            ${createRecordings(entry)}
            <div class="transmitted-row"><strong>Übermittelte Telefonnummer:</strong> ${transmittedNode}</div>
            ${createCommentItems(entry)}
            ${createCommentEditor(entry)}
            ${createSmsEditor(entry)}`;
    }

    function createCardActions(entry, area, grouped = false) {
        const file = escapeHtml(entry.file);
        if (area === 'middle') {
            return `
                <div class="actions">
                    <button class="btn btn-primary" data-action="set_status" data-status="in_bearbeitung" data-file="${file}">${entry.calls ? 'Alle bearbeiten' : 'Bearbeitung'}</button>
                    <button class="btn ${entry.urgent ? 'btn-danger' : ''}" data-action="toggle_urgent" data-file="${file}">Dringend</button>
                </div>`;
        }
        if (area === 'left') {
            const smsButton = entry.sms_phone_href
                ? `<button class="btn" type="button" data-toggle-sms="${file}">SMS</button>`
                : '';
            return `
                <div class="actions">
                    <button class="btn btn-primary" data-action="set_status" data-status="abgeschlossen" data-file="${file}"${entry.anliegen && !entry.anliegen.complete ? ' disabled title="Bitte zuerst alle Teilanliegen erledigen."' : ''}>Fertig</button>
                    ${grouped ? '' : `<button class="btn" data-action="set_status" data-status="neu" data-file="${file}">Zurücksetzen</button>`}
                    <button class="btn ${entry.urgent ? 'btn-danger' : ''}" data-action="toggle_urgent" data-file="${file}">Dringend</button>
                    <button class="btn" type="button" data-toggle-comment="${file}">Kommentar</button>
                    ${smsButton}
                    ${grouped ? '' : `<button class="btn btn-icon" type="button" title="Drucken" data-print-card="${file}">🖨</button>
                    <button class="btn btn-icon" type="button" title="Karte in die Zwischenablage" data-copy-card="${file}">📋</button>`}
                </div>`;
        }
        if (area === 'right') {
            return `
                <div class="actions">
                    <button class="btn btn-primary" data-action="set_status" data-status="neu" data-file="${file}">Wiederherstellen</button>
                    <button class="btn btn-danger" data-action="soft_delete" data-file="${file}">Löschen</button>
                </div>`;
        }
        if (area === 'trash') {
            return `
                <div class="actions">
                    <button class="btn btn-primary" data-action="restore" data-file="${file}">Wiederherstellen</button>
                    <button class="btn btn-danger" data-action="purge" data-file="${file}">Löschen</button>
                </div>`;
        }
        return '';
    }

    function createAnliegenBody(entry, area) {
        const group = entry.anliegen;
        const warning = group && !group.valid ? '<div class="detail-block">Teilanliegen können wegen ungültiger Vorgangsdaten nicht abgehakt werden.</div>' : '';
        const bodyClass = area === 'left' ? 'body-full' : 'body-preview';
        if (area !== 'left' || !group?.valid) {
            return `<div class="card-body ${bodyClass}" title="${escapeHtml(entry.body || '')}">${escapeHtml(entry.body || '—')}</div>${warning}`;
        }
        return `<div class="card-body">${group.parts.map(part => `<div class="anliegen-part">
            <label><input type="checkbox" data-anliegen-id="${escapeHtml(part.id)}" data-file="${escapeHtml(entry.file)}"${part.done ? ' checked' : ''}>
            <strong>${escapeHtml(part.label)}</strong>
            ${part.done ? `<span class="anliegen-meta">${escapeHtml(part.completed_by)} · ${escapeHtml(part.completed_at)}</span>` : ''}
            </label>
            <div class="body-full">${escapeHtml(part.body || '—')}</div>
        </div>`).join('')}</div>`;
    }

    function nameWarning(calls) {
        const names = new Set(calls.map(call => (call.person_name || '').trim().replace(/\s+/g, ' ').toLocaleLowerCase('de')));
        const dates = new Set(calls.map(call => call.person_birth_date).filter(Boolean));
        const warning = names.size > 1 || calls.some(call => call.person_name_extra)
            ? 'Unterschiedliche Patientennamen' : dates.size > 1 ? 'Unterschiedliche Geburtsdaten' : '';
        return warning ? `<span class="call-warning">⚠ ${warning}</span>` : '';
    }

    function callBadges(item) {
        const expanded = expandedCalls.has(item.callback_key);
        return `<div class="call-badges">
            <button type="button" class="call-badge" data-expand-calls="${escapeHtml(item.callback_key)}" aria-expanded="${expanded}" title="Weitere Anrufe ein- oder ausblenden">🔗 ${item.calls.length} Anrufe ${expanded ? '▴' : '▾'}</button>
            ${nameWarning(item.calls)}
        </div>`;
    }

    function callPreviews(item) {
        const expanded = expandedCalls.has(item.callback_key);
        const others = item.calls.filter(call => call.file !== item.file);
        return others.map(call => {
            const comments = createReceivedSmsHistory(call);
            if (!expanded && !comments) return '';
            return `<div class="call-preview" data-preview-file="${escapeHtml(call.file)}">
                ${call.urgent ? '<span class="urgent-mark">!</span>' : ''}<strong>${escapeHtml(call.person_name || 'Kein Name angegeben')}</strong> ${escapeHtml(call.person_birth_date)}
                ${call.person_name_extra ? `<div class="call-name-extra">Weitere Namensangabe · ${escapeHtml(call.person_name_extra)}</div>` : ''}
                <small>${escapeHtml(call.received_at_display)} · ${escapeHtml(call.category_label)}</small>
                ${expanded ? `${patientMatches(call)}<p>${escapeHtml(call.body || '—')}</p>${createRecordings(call)}` : ''}
                ${comments}
            </div>`;
        }).join('');
    }

    function newCallNotice(entry) {
        return newMessages.has(entry.file)
            ? `<div class="call-new">Neue Nachricht<button class="btn" type="button" data-ack-call="${escapeHtml(entry.file)}">Gesehen</button></div>` : '';
    }

    function createWorkItem(item) {
        if (!item.calls) return createCard(item, 'left');
        const file = escapeHtml(item.file);
        const conflict = item.owners.length > 1;
        const actions = conflict
            ? `<button class="btn" data-action="set_status" data-status="in_bearbeitung" data-file="${file}">Alle übernehmen</button>`
            : `<button class="btn" data-action="set_status" data-status="neu" data-file="${file}">Alle zurücksetzen</button>`;
        return `<section class="call-group${item.urgent ? ' urgent' : ''}" data-group-key="${escapeHtml(item.callback_key)}">
            <div class="call-group-head">
                <strong>${item.calls.length} Anrufe</strong>
                ${createPhoneActions(item.telephone_display, item.telephone_href, item.telephone_raw)}
                ${nameWarning(item.calls)}
                ${conflict ? `<span class="call-warning">In Bearbeitung bei ${escapeHtml(item.last_user)}</span>` : ''}
            </div>
            ${item.calls.map((call, index) => {
                const foreign = conflict && (call.status === 'neu' || call.last_user !== currentUser());
                return createCard(call, foreign ? 'readonly' : 'left', index + 1);
            }).join('')}
            <div class="actions">
                ${actions}
                <button class="btn btn-icon" type="button" title="Alle Anrufe drucken" data-print-card="${file}">🖨</button>
                <button class="btn btn-icon" type="button" title="Alle Anrufe in die Zwischenablage" data-copy-card="${file}">📋</button>
            </div>
        </section>`;
    }

    function createCard(entry, area, callIndex = 0) {
        const classes = ['card'];
        if (entry.calls) classes.push('call-summary');
        if (entry.deleted) {
            classes.push('status-trash');
        } else {
            classes.push(`status-${entry.status}`);
        }
        if (entry.urgent) classes.push('urgent');
        const deletedExtra = area === 'trash'
            ? `<div class="transmitted-row"><strong>Gelöscht:</strong> ${escapeHtml(entry.deleted_at_display || '—')}</div>`
            : '';
        return `
            <article class="${classes.join(' ')}" data-entry-file="${escapeHtml(entry.file || '')}"${area === 'middle' ? ' tabindex="0"' : ''}>
                <div class="card-topline">
                    ${callIndex ? `<span class="call-index">Anruf ${callIndex}</span>` : ''}
                    ${area === 'middle' || area === 'right' || area === 'trash' ? createSelectionControl(area, entry, false) : ''}
                    ${createCategoryTags(entry)}
                </div>
                ${area === 'left' || area === 'readonly' ? newCallNotice(entry) : ''}
                ${entry.calls ? callBadges(entry) : ''}
                ${createHeader(entry, callIndex > 0)}
                ${createAnliegenBody(entry, area)}
                ${area === 'left' ? createLeftExtras(entry) : createRecordings(entry) + createReceivedSmsHistory(entry)}
                ${entry.calls ? callPreviews(entry) : ''}
                ${deletedExtra}
                ${createCardActions(entry, area, callIndex > 0)}
            </article>`;
    }

    function createEmpty(text) {
        return `<div class="empty">${escapeHtml(text)}</div>`;
    }

    function tableActionButtons(entry, area) {
        const file = escapeHtml(entry.file || '');
        if (area === 'middle') {
            return `<div class="table-actions table-actions-middle"><button class="btn ${entry.urgent ? 'btn-danger' : ''}" data-action="toggle_urgent" data-file="${file}">Dringend</button><button class="btn btn-primary" data-action="set_status" data-status="in_bearbeitung" data-file="${file}">${entry.calls ? 'Alle bearbeiten' : 'Bearbeiten'}</button></div>`;
        }
        if (area === 'right') {
            return `<div class="table-actions"><button class="btn btn-primary" data-action="set_status" data-status="neu" data-file="${file}">Wiederherstellen</button><button class="btn btn-danger" data-action="soft_delete" data-file="${file}">Löschen</button></div>`;
        }
        if (area === 'trash') {
            return `<div class="table-actions"><button class="btn btn-primary" data-action="restore" data-file="${file}">Wiederherstellen</button><button class="btn btn-danger" data-action="purge" data-file="${file}">Löschen</button></div>`;
        }
        return '';
    }

    function createTable(area, entries) {
        const hasDeletedCol = area === 'trash';
        const header = `
            <table class="item-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Kategorie</th>
                        <th>Patient</th>
                        <th>Vorschau</th>
                        ${hasDeletedCol ? '<th>Gelöscht</th>' : ''}
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    ${entries.map(entry => {
                        const rowClass = entry.deleted ? 'row-status-trash' : `row-status-${entry.status}`;
                        const urgentClass = entry.urgent ? ' urgent-row' : '';
                        const name = escapeHtml(entry.person_name || '—');
                        const birth = entry.person_birth_date ? `<span class="name-birth">${escapeHtml(entry.person_birth_date)}</span>` : '';
                        return `
                        <tr class="${rowClass}${urgentClass}" data-entry-file="${escapeHtml(entry.file)}">
                            <td>${createSelectionControl(area, entry, true)}</td>
                            <td>${createCategoryTags(entry, true)}</td>
                            <td class="table-patient"><div class="table-name"><strong>${name}</strong>${birth}</div>
                                ${entry.person_name_extra ? `<div class="call-name-extra">Weitere Namensangabe · ${escapeHtml(entry.person_name_extra)}</div>` : ''}
                                ${patientMatches(entry)}<div class="table-received">${escapeHtml(entry.received_at_display || '—')}</div>
                                ${entry.status === 'in_bearbeitung' && entry.last_user ? `<div class="workplace-chip">bei ${escapeHtml(entry.last_user)}</div>` : ''}
                                ${t2medEnabled || entry.calls ? `<div class="table-phone">${createPhoneActions(entry.telephone_display, entry.telephone_href, entry.telephone_raw)}</div>` : ''}</td>
                            <td>${entry.calls ? callBadges(entry) : ''}<div class="table-preview${area === 'middle' || area === 'right' ? ' table-preview-clamped' : ''}" title="${escapeHtml(entry.body || '—')}">${escapeHtml(entry.body || '—')}</div>${createRecordings(entry)}${createReceivedSmsHistory(entry)}${entry.calls ? callPreviews(entry) : ''}</td>
                            ${hasDeletedCol ? `<td class="table-received">${escapeHtml(entry.deleted_at_display || '—')}</td>` : ''}
                            <td>${tableActionButtons(entry, area)}</td>
                        </tr>`;
                    }).join('')}
                </tbody>
            </table>`;
        return `<div class="table-wrap">${header}</div>`;
    }

    function setText(node, value) {
        if (node.textContent !== String(value)) node.textContent = String(value);
    }

    // Keep live controls, selections and audio nodes in place during polling.
    const lastMarkup = new WeakMap();
    function nodeKey(node) {
        if (!node.dataset) return '';
        const d = node.dataset;
        return d.entryFile || d.groupKey || d.previewFile || d.summaryKey || d.phoneId || d.callId || d.templateKey || d.recordingKey || '';
    }

    function syncChildren(parent, source) {
        const keyed = new Map();
        for (const child of parent.children) {
            const key = nodeKey(child);
            if (key) keyed.set(key, child);
        }
        if (keyed.size) {
            const wanted = new Set([...source.children].map(nodeKey));
            for (const [key, node] of keyed) if (!wanted.has(key)) node.remove();
        }
        let cursor = parent.firstChild;
        for (const next of [...source.childNodes]) {
            const key = nodeKey(next);
            const live = key ? keyed.get(key) : cursor;
            if (!live || live.nodeName !== next.nodeName || nodeKey(live) !== key) {
                parent.insertBefore(next, cursor);
                continue;
            }
            if (live !== cursor) parent.insertBefore(live, cursor);
            cursor = live.nextSibling;
            if (next.nodeType === Node.TEXT_NODE) {
                if (live.data !== next.data) live.data = next.data;
                continue;
            }
            if (next.nodeType !== Node.ELEMENT_NODE) continue;
            for (const attr of [...live.attributes]) {
                if (!next.hasAttribute(attr.name)) live.removeAttribute(attr.name);
            }
            for (const attr of next.attributes) {
                if (live.getAttribute(attr.name) !== attr.value) live.setAttribute(attr.name, attr.value);
            }
            if (live.matches('input[type=checkbox]') && live.checked !== next.checked) live.checked = next.checked;
            if (live.matches('textarea')) {
                if (live.value !== next.value) live.value = next.value;
            } else if (!live.hasAttribute('data-recording-key')) {
                // Inserting a new option moves it out of the template and changes next.value.
                const selection = next.matches('select') ? next.value : null;
                syncChildren(live, next);
                if (selection !== null && live.value !== selection) live.value = selection;
            }
        }
        while (cursor) {
            const stale = cursor;
            cursor = cursor.nextSibling;
            stale.remove();
        }
    }

    function syncMarkup(parent, html, force = false) {
        if (!force && lastMarkup.get(parent) === html) return false;
        const template = document.createElement('template');
        template.innerHTML = html;
        // Auch die rein informativen Anrufernummern der Telefonieansicht sind kopierbar.
        if (parent.id === 'telephony-calls') {
            for (const phone of template.content.querySelectorAll('.call-number')) {
                const number = phone.textContent.trim().replace(/^\((.*)\)$/, '$1');
                if (/^\+?[\d ()/-]*\d$/.test(number)) phone.insertAdjacentHTML('beforeend', phoneCopyButton(number));
            }
        }
        syncChildren(parent, template.content);
        lastMarkup.set(parent, html);
        return true;
    }

    function renderStats(entries) {
        const workplace = telephony?.phoneLabel() ?? (/^\d{1,12}$/.test(currentWorkplace()) ? currentWorkplace() : '—');
        const active = entries.filter(e => !e.deleted);
        const neu = active.filter(e => e.status === 'neu').length;
        const bearbeitung = active.filter(e => e.status === 'in_bearbeitung').length;
        const abgeschlossen = active.filter(e => e.status === 'abgeschlossen').length;
        const dringend = active.filter(e => e.urgent && e.status !== 'abgeschlossen').length;
        const counters = new Map((telephony?.summary() || []).map(([key, , count, hint]) => [key, {count, hint}]));
        // Fehlende Live-Werte sind unbekannt. Die festen Felder bleiben auch dann sichtbar.
        const phoneCounters = [
            ['heute', 'Anrufe heute'],
            ['ivr', 'Aktuelle Anrufer'],
            ['warte', 'Warteschleife'],
        ].map(([key, label]) => [key, label, counters.get(key)?.count ?? '—', counters.get(key)?.hint]);
        const chips = els.chips;
        for (const [key, value, label] of [
            ['platz', currentWorkplace(), workplace],
            ['benutzer', currentUser(), currentUser() || '—'],
        ]) {
            const chip = chips[key];
            setText(chip.querySelector('strong'), label);
            chip.classList.toggle('is-set', Boolean(value));
            chip.classList.toggle('is-alert', !value);
            const title = value || (key === 'platz' ? 'Telefon fehlt' : 'Benutzer fehlt');
            if (chip.title !== title) chip.title = title;
        }
        els.topbar.classList.toggle('incomplete', !currentWorkplace() || !currentUser());
        setText(chips.neu.querySelector('strong'), neu);
        setText(chips.dringend.querySelector('strong'), dringend);
        chips.dringend.classList.toggle('is-alert', dringend > 0);
        for (const [key, , count, hint] of phoneCounters) {
            setText(chips[key].querySelector('strong'), count);
            const title = hint || (count === '—' ? 'Zählung nicht verfügbar' : '');
            if (chips[key].title !== title) chips[key].title = title;
        }
        const today = counters.get('heute')?.count;
        const level = today >= 50 ? String(Math.min(8, Math.floor(today / 50))) : '';
        if (level && chips.heute.dataset.level !== level) chips.heute.dataset.level = level;
        if (!level) delete chips.heute.dataset.level;

        if (els.menuStats) {
            if (counters.has('ai')) phoneCounters.push(['ai', 'AI', counters.get('ai').count]);
            syncMarkup(els.menuStats, [
                '<div class="menu-heading">Zähler</div>',
                `<div class="menu-stat-line"><span>Neu</span><strong>${escapeHtml(String(neu))}</strong></div>`,
                `<div class="menu-stat-line"><span>Dringend</span><strong>${escapeHtml(String(dringend))}</strong></div>`,
                `<div class="menu-stat-line"><span>In Bearbeitung</span><strong>${escapeHtml(String(bearbeitung))}</strong></div>`,
                `<div class="menu-stat-line"><span>Abgeschlossen</span><strong>${escapeHtml(String(abgeschlossen))}</strong></div>`,
                ...phoneCounters.map(([, label, value, hint]) =>
                    `<div class="menu-stat-line"${hint ? ` title="${escapeHtml(hint)}"` : ''}><span>${escapeHtml(label)}</span><strong>${escapeHtml(String(value))}</strong></div>`)
            ].join(''));
        }
    }

    function renderArea(area, entries) {
        syncSelection(area, entries);
        if (!entries.length) {
            if (area === 'middle') {
                return createEmpty('Keine neuen Eingänge.');
            }
            if (area === 'right') {
                return createEmpty('Keine abgeschlossenen Vorgänge.');
            }
            return createEmpty('Papierkorb ist leer.');
        }
        if (viewModes[area] === 'table') {
            return createTable(area, entries);
        }
        if (area === 'middle') {
            return `<div class="middle-grid">${entries.map(entry => createCard(entry, 'middle')).join('')}</div>`;
        }
        return entries.map(entry => createCard(entry, area)).join('');
    }

    function render(entries) {
        const transient = captureTransientState();
        const previous = lastEntries;
        lastEntries = Array.isArray(entries) ? entries : [];
        openItems = groupOpenCalls(lastEntries, previous);
        const user = currentUser();
        const left = openItems.filter(isMyWork).sort(sortLeft);
        const middle = areaEntries('middle');
        const right = areaEntries('right');
        const trash = areaEntries('trash');

        syncMarkup(els.leftColumn, left.length ? left.map(createWorkItem).join('') : createEmpty(user ? 'Keine Vorgänge in Bearbeitung.' : 'Bitte zuerst einen Benutzer eintragen.'));
        syncMarkup(els.middleBody, renderArea('middle', middle));
        syncMarkup(els.rightBody, renderArea('right', right));
        syncMarkup(els.trashBody, renderArea('trash', trash));

        const notice = document.getElementById('call-notice');
        notice.hidden = !newMessages.size;
        setText(notice, newMessages.size === 1 ? '1 neue Nachricht ↓' : `${newMessages.size} neue Nachrichten ↓`);
        const callCount = items => items.reduce((sum, item) => sum + (item.calls?.length || 1), 0);
        setText(els.countLeft, callCount(left));
        setText(els.countMiddle, callCount(middle));
        setText(els.countRight, right.length);
        setText(els.countTrash, trash.length);

        setDocumentTitle(lastEntries);
        renderStats(lastEntries);
        updateViewButtons();
        applyVisibilitySettings();
        syncRecordingPlayers();
        telephony?.updateCardActions();
        restoreTransientState(transient);
    }

    function buildCardText(entry) {
        if (!entry) return '';
        if (entry.calls) {
            return entry.calls.map((call, index) =>
                `Anruf ${index + 1} von ${entry.calls.length}\n${buildCardText(call)}`
            ).join('\n\n--------------------\n\n');
        }
        const lines = [];
        if (entry.urgent) {
            lines.push('DRINGEND');
            lines.push('');
        }
        lines.push(`Kategorie: ${entry.category_label || '—'}`);
        lines.push(`Name: ${entry.person_name || '—'}`);
        if (entry.person_name_extra) lines.push(`Weitere Namensangabe: ${entry.person_name_extra}`);
        if (entry.person_birth_date) lines.push(`Geburtsdatum: ${entry.person_birth_date}`);
        lines.push(`Telefon: ${entry.telephone_display || '—'}`);
        lines.push(`Eingang: ${entry.received_at_display || '—'}`);
        if (entry.last_user) lines.push(`Benutzer: ${entry.last_user}`);
        if (entry.last_workplace) lines.push(`Telefon (Praxis): ${entry.last_workplace}`);
        lines.push('');
        lines.push('Inhalt:');
        lines.push(entry.body || '—');
        if (entry.anliegen?.valid) {
            entry.anliegen.parts.forEach((part, index) => {
                lines.push(`${index + 1}. ${part.label} · ${part.done ? `Erledigt · ${part.completed_by} · ${part.completed_at}` : 'Offen'}`);
            });
        }
        if (entry.summary) {
            lines.push('');
            lines.push('Zusammenfassung des Gesprächs:');
            lines.push(entry.summary);
        }
        lines.push('');
        lines.push(`Übermittelte Telefonnummer: ${entry.transmitted_phone_display || '—'}`);
        const comments = Array.isArray(entry.comments) ? entry.comments.filter(comment => comment && comment.text) : [];
        if (comments.length) {
            lines.push('');
            lines.push('Kommentare:');
            comments.forEach(comment => {
                lines.push(comment.kind === 'sms_received'
                    ? `SMS eingegangen · ${comment.created_at_display || '—'} · von ${comment.sms_sender || '—'}`
                    : `${comment.created_at_display || '—'} · Benutzer: ${comment.benutzer || '—'}`);
                lines.push(comment.text || '');
                lines.push('');
            });
            while (lines.length && lines[lines.length - 1] === '') {
                lines.pop();
            }
        }
        return lines.join('\n');
    }

    function printCard(entry) {
        const text = buildCardText(entry);
        if (!text) return;
        const printableText = entry.urgent ? text.replace(/^DRINGEND\n\n/, '') : text;
        const urgentBlock = entry.urgent ? '<div style="border:2px solid #000;padding:8px 10px;font-weight:700;font-size:18px;margin-bottom:12px;">DRINGEND</div>' : '';
        const html = `<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>Druckansicht</title><style>@page{margin:14mm}html,body{margin:0;padding:0;background:#fff;color:#000}body{font-family:Arial,sans-serif;padding:20px}pre{white-space:pre-wrap;font:14px/1.4 Arial,sans-serif;margin:0}</style></head><body>${urgentBlock}<pre>${escapeHtml(printableText)}</pre></body></html>`;
        const frame = document.createElement('iframe');
        frame.setAttribute('aria-hidden', 'true');
        frame.style.position = 'fixed';
        frame.style.right = '0';
        frame.style.bottom = '0';
        frame.style.width = '1px';
        frame.style.height = '1px';
        frame.style.border = '0';
        frame.style.opacity = '0';
        let done = false;
        const cleanup = () => {
            window.setTimeout(() => {
                if (frame.parentNode) {
                    frame.parentNode.removeChild(frame);
                }
            }, 300);
        };
        const trigger = () => {
            if (done) return;
            done = true;
            try {
                const win = frame.contentWindow;
                if (!win) throw new Error('Kein Druckfenster verfügbar.');
                if (typeof win.addEventListener === 'function') {
                    win.addEventListener('afterprint', cleanup, {once: true});
                }
                win.focus();
                win.print();
                window.setTimeout(cleanup, 1500);
            } catch (error) {
                cleanup();
                showMessage('Druckdialog konnte nicht geöffnet werden.', true);
            }
        };
        frame.onload = () => window.setTimeout(trigger, 150);
        frame.srcdoc = html;
        document.body.appendChild(frame);
        window.setTimeout(trigger, 900);
    }

    async function copyCard(entry) {
        const text = buildCardText(entry);
        if (!text) return;
        await copyText(text);
        showMessage('Karte in die Zwischenablage kopiert.');
    }

    async function saveComment(file) {
        const draft = String(commentDrafts.get(file) || '').trim();
        if (!draft) {
            showMessage('Kommentar fehlt.', true);
            return;
        }
        const workplace = currentWorkplace();
        if (!currentUser()) {
            showMessage('Bitte zuerst einen Benutzer eintragen.', true);
            return;
        }
        const formData = new FormData();
        formData.set('csrf', currentCsrf);
        formData.set('action', 'add_comment');
        formData.set('file', file);
        formData.set('workplace', workplace);
        formData.set('benutzer', currentUser());
        formData.set('comment_text', draft);
        try {
            await apiRequest(formData);
            commentDrafts.delete(file);
            openCommentFiles.delete(file);
            await refresh();
            showMessage('Kommentar gespeichert.');
        } catch (error) {
            showMessage(error.message || 'Kommentar konnte nicht gespeichert werden.', true);
        }
    }

    async function sendSms(file) {
        if (smsSendingFiles.has(file)) return;
        const draft = String(smsDrafts.get(file) || '').trim();
        if (smsCount(draft).over) {
            showMessage('SMS-Text ist zu lang. Bitte vor dem Versand kürzen.', true);
            return;
        }
        if (!draft) {
            showMessage('SMS-Text fehlt.', true);
            return;
        }
        const workplace = currentWorkplace();
        if (!currentUser()) {
            showMessage('Bitte zuerst einen Benutzer eintragen.', true);
            return;
        }

        const entry = getEntryByFile(file);
        if (!entry || !entry.sms_phone_href) {
            showMessage('Keine Rückrufnummer für SMS vorhanden.', true);
            return;
        }

        let request = smsRequestIds.get(file);
        if (!request || request.text !== draft || request.recipient !== entry.sms_phone_href || request.user !== currentUser()) {
            const bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            request = {
                id: Array.from(bytes, value => value.toString(16).padStart(2, '0')).join(''),
                text: draft, recipient: entry.sms_phone_href, user: currentUser(),
            };
            smsRequestIds.set(file, request);
        }

        const formData = new FormData();
        formData.set('csrf', currentCsrf);
        formData.set('action', 'send_sms');
        formData.set('file', file);
        formData.set('workplace', workplace);
        formData.set('benutzer', currentUser());
        formData.set('sms_text', draft);
        formData.set('sms_request_id', request.id);

        smsSendingFiles.add(file);
        render(lastEntries);
        showMessage('SMS-Auftrag wird übermittelt...');
        try {
            const result = await apiRequest(formData);
            smsDrafts.delete(file);
            smsRequestIds.delete(file);
            openSmsFiles.delete(file);
            await refresh();
            showMessage(result.message || 'SMS-Auftrag angenommen.');
        } catch (error) {
            showMessage(error.message || 'SMS konnte nicht gesendet werden.', true);
            render(lastEntries);
        } finally {
            smsSendingFiles.delete(file);
            render(lastEntries);
        }
    }

    async function postCallStatus(group, mode) {
        const formData = new FormData();
        formData.set('action', 'set_call_status');
        formData.set('mode', mode);
        formData.set('csrf', currentCsrf);
        formData.set('workplace', currentWorkplace());
        formData.set('benutzer', currentUser());
        formData.set('calls', JSON.stringify(group.calls.map(call => ({
            file: call.file, status: call.status, owner: call.status === 'in_bearbeitung' ? call.last_user : ''
        }))));
        try {
            return await postForm(formData);
        } catch (error) {
            await refresh();
            throw error;
        }
    }

    async function apiRequest(formData) {
        const action = formData.get('action');
        const file = formData.get('file');
        let group = groupsByFile.get(file);
        if (action === 'set_status' && formData.get('status') === 'abgeschlossen') {
            const entry = getEntryByFile(file);
            // Ein Folgeanruf kann zwischen dem letzten Abruf und „Fertig“ eintreffen.
            // Vor dem Abschluss des letzten bearbeiteten Anrufs noch einmal abgleichen.
            if (entry?.callback_key && entry.status === 'in_bearbeitung'
                && !group?.calls.some(call => call.file !== file && call.status === 'in_bearbeitung')) {
                const hadNotice = newMessages.has(file);
                await refresh();
                if (!isMyWork(getEntryByFile(file) || {}) || currentUser() !== formData.get('benutzer')) {
                    throw new Error('Der Anruf ist nicht mehr in Ihrer Bearbeitung.');
                }
                if (!hadNotice && newMessages.has(file)) {
                    throw new Error('Eine neue Nachricht ist eingetroffen. Bitte vor dem Abschluss lesen.');
                }
                group = groupsByFile.get(file);
            }
        }
        if (group) {
            const status = formData.get('status');
            if (action === 'set_status' && status === 'in_bearbeitung') {
                const others = group.owners.filter(name => name !== currentUser());
                if (others.length && !window.confirm(`Alle ${group.calls.length} Anrufe übernehmen? In Bearbeitung bei ${others.join(', ')}.`)) {
                    return {cancelled: true};
                }
                return postCallStatus(group, 'open');
            }
            if (action === 'set_status' && status === 'neu') return postCallStatus(group, 'reset');
            // Neue Folgeanrufe erscheinen beim Abruf sofort, ohne Schreibzugriff.
            // Bei der ersten Bearbeitung bzw. vor dem Abschluss des bisherigen
            // Anrufs erhalten sie den regulären Bearbeitungsstatus.
            if (isMyWork(group) && group.owners.length === 1
                && (status === 'abgeschlossen' || getEntryByFile(file)?.status === 'neu')
                && group.calls.some(call => call.status === 'neu')) {
                await postCallStatus(group, 'continue');
            }
        }
        return postForm(formData);
    }

    async function postForm(formData) {
        const response = await fetch(window.location.pathname, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            cache: 'no-store'
        });
        const data = await response.json();
        if (!response.ok || !data.ok) {
            throw new Error(data.error || 'Unbekannter Fehler.');
        }
        if (data.csrf) currentCsrf = data.csrf;
        return data;
    }

    async function refresh(skipIfBusy = false) {
        if (skipIfBusy && refreshInProgress) return;
        const request = ++latestRefresh;
        refreshInProgress = true;
        try {
            const trashParameter = trashIsOpen() ? '&trash=1' : '';
            const response = await fetch(`${window.location.pathname}?ajax=list${trashParameter}&_=${Date.now()}`, { credentials: 'same-origin', cache: 'no-store' });
            const data = await response.json();
            if (request !== latestRefresh) return;
            if (!response.ok || !data.ok) throw new Error(data.error || 'Liste konnte nicht geladen werden.');
            if (data.csrf) currentCsrf = data.csrf;
            const previousAdmin = isAdmin;
            if (typeof data.is_admin === 'boolean') isAdmin = data.is_admin;
            const entries = Array.isArray(data.entries) ? data.entries : [];
            const ids = new Set(entries.filter(entry => !entry.deleted).map(entry => entry.file));
            let hasNewSms = false;
            for (const entry of entries) {
                for (const comment of (Array.isArray(entry.comments) ? entry.comments : [])) {
                    const key = comment?.kind === 'sms_received' ? comment.sms_received_key : '';
                    if (typeof key !== 'string' || !key || seenIncomingSmsKeys.has(key)) continue;
                    if (!entry.deleted) hasNewSms = true;
                    // Keep known keys even if an older polling response arrives later.
                    seenIncomingSmsKeys.add(key);
                }
            }
            if (initialized && (hasNewSms || [...ids].some(id => !lastSeenIds.has(id)))) {
                playNotificationTone();
            }
            lastSeenIds = ids;
            if (!skipIfBusy || !initialized || previousAdmin !== isAdmin || JSON.stringify(entries) !== JSON.stringify(lastEntries)) {
                render(entries);
            }
            if (skipIfBusy && openSmsFiles.size) refreshSmsInfo();
            if (data.trash_warning && !skipIfBusy) showMessage(data.trash_warning, true);
            initialized = true;
        } catch (error) {
            if (request === latestRefresh) {
                showMessage(error.message || 'Aktualisierung fehlgeschlagen.', true);
            }
        } finally {
            if (request === latestRefresh) {
                refreshInProgress = false;
            }
        }
    }

    function updateTrashVisibility() {
        if (!trashIsOpen()) {
            lastEntries = lastEntries.filter(entry => !entry.deleted);
            selected.trash.clear();
            els.trashBody.replaceChildren();
            lastMarkup.delete(els.trashBody);
            els.countTrash.textContent = '0';
        }
        applyVisibilitySettings();
        refresh();
    }

    async function handleAction(target) {
        const action = target.getAttribute('data-action');
        if (!action) return;
        if (action === 'soft_delete' && target.closest('#completed-column')) {
            if (!window.confirm('Eintrag in den Papierkorb verschieben?')) {
                return;
            }
        }
        if (action === 'purge') {
            if (!window.confirm('Diesen Eintrag endgültig löschen?')) {
                return;
            }
        }
        const formData = new FormData();
        formData.set('csrf', currentCsrf);
        formData.set('action', action);
        formData.set('file', target.getAttribute('data-file') || '');
        formData.set('workplace', currentWorkplace());
        formData.set('benutzer', currentUser());
        if (target.hasAttribute('data-status')) {
            formData.set('status', target.getAttribute('data-status') || '');
        }
        try {
            await apiRequest(formData);
            await refresh();
        } catch (error) {
            showMessage(error.message || 'Aktion fehlgeschlagen.', true);
        }
    }

    async function runActionOnFiles(files, action, extra = {}) {
        for (const file of files) {
            const formData = new FormData();
            formData.set('csrf', currentCsrf);
            formData.set('action', action);
            formData.set('file', file);
            formData.set('workplace', currentWorkplace());
            formData.set('benutzer', currentUser());
            Object.entries(extra).forEach(([key, value]) => formData.set(key, value));
            await apiRequest(formData);
        }
        await refresh();
    }

    async function performBatch(area, command) {
        const files = Array.from(selected[area] || []);
        if (!files.length) {
            showMessage('Bitte zuerst Einträge auswählen.', true);
            return;
        }
        try {
            if (area === 'middle' && command === 'edit') {
                await runActionOnFiles(files, 'set_status', {status: 'in_bearbeitung'});
                selected.middle.clear();
                return;
            }
            if (area === 'middle' && command === 'delete') {
                if (files.some(file => groupsByFile.get(file)?.status === 'in_bearbeitung')) {
                    showMessage('Eine ausgewählte Anrufgruppe ist in Bearbeitung und kann nicht gelöscht werden.', true);
                    return;
                }
                const all = files.flatMap(file => groupsByFile.get(file)?.calls.map(call => call.file) || [file]);
                const question = all.length > files.length
                    ? `Alle ${all.length} ausgewählten Anrufe einschließlich der gruppierten Einzelkarten in den Papierkorb verschieben?`
                    : 'Ausgewählte neue Einträge in den Papierkorb verschieben?';
                if (!window.confirm(question)) return;
                await runActionOnFiles(all, 'soft_delete');
                selected.middle.clear();
                return;
            }
            if (area === 'right' && command === 'restore') {
                await runActionOnFiles(files, 'set_status', {status: 'neu'});
                selected.right.clear();
                return;
            }
            if (area === 'right' && command === 'delete') {
                if (!window.confirm('Ausgewählte Einträge in den Papierkorb verschieben?')) return;
                await runActionOnFiles(files, 'soft_delete');
                selected.right.clear();
                return;
            }
            if (area === 'trash' && command === 'restore') {
                await runActionOnFiles(files, 'restore');
                selected.trash.clear();
                return;
            }
            if (area === 'trash' && command === 'delete') {
                if (!window.confirm('Ausgewählte Papierkorb-Einträge endgültig löschen?')) return;
                await runActionOnFiles(files, 'purge');
                selected.trash.clear();
            }
        } catch (error) {
            showMessage(error.message || 'Sammelaktion fehlgeschlagen.', true);
        }
    }

    function selectAllInArea(area) {
        areaEntries(area).forEach(entry => selected[area].add(String(entry.file || '')));
        render(lastEntries);
    }

    async function adminLogin() {
        const password = String(els.adminPassword?.value || '');
        const formData = new FormData();
        formData.set('csrf', currentCsrf);
        formData.set('action', 'admin_login');
        formData.set('password', password);
        try {
            await apiRequest(formData);
            window.location.reload();
        } catch (error) {
            showMessage(error.message || 'Admin-Anmeldung fehlgeschlagen.', true);
        }
    }

    async function adminLogout() {
        const formData = new FormData();
        formData.set('csrf', currentCsrf);
        formData.set('action', 'admin_logout');
        try {
            await apiRequest(formData);
            window.location.reload();
        } catch (error) {
            showMessage(error.message || 'Admin-Abmeldung fehlgeschlagen.', true);
        }
    }

    async function copyText(text) {
        if (!text) return false;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                return true;
            }
        } catch (error) {
            // fallback unten
        }
        const previousFocus = document.activeElement;
        const textarea = document.createElement('textarea');
        try {
            textarea.value = text;
            textarea.setAttribute('readonly', 'readonly');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            textarea.style.pointerEvents = 'none';
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();
            return document.execCommand('copy');
        } catch (error) {
            return false;
        } finally {
            textarea.remove();
            previousFocus?.focus({preventScroll:true});
        }
    }

    const phoneCopyTimers = new WeakMap();
    async function copyPhone(button) {
        const number = button.dataset.copyPhone;
        const copied = await copyText(number);
        if (!button.isConnected || button.dataset.copyPhone !== number) return;
        window.clearTimeout(phoneCopyTimers.get(button));
        button.classList.toggle('is-copied', copied);
        if (!copied) {
            showMessage('Die Nummer konnte nicht kopiert werden.', true);
            return;
        }
        phoneCopyTimers.set(button, window.setTimeout(() => button.classList.remove('is-copied'), 2000));
    }

    async function createBookmarkLink() {
        const identity = draftIdentity();
        const managed = telephony?.version === 2 || (pairedTelephony && workplaceActions && !telephony?.version);
        if (managed && identity.workplace && !telephony?.choices.some(item => item.id === identity.workplace)) {
            showMessage('Bitte eine aktuelle Nebenstelle für den Bookmark-Link auswählen.', true);
            return;
        }
        if (!identity.user && !identity.workplace) {
            showMessage('Bitte Benutzer oder Telefon für den Bookmark-Link eintragen.', true);
            return;
        }
        const url = new URL(window.location.href);
        url.search = '';
        url.hash = '';
        if (identity.user) url.searchParams.set('benutzer', identity.user);
        if (identity.workplace) url.searchParams.set('arbeitsplatz', identity.workplace);
        lastBookmarkUrl = url.toString();
        await copyText(lastBookmarkUrl);
        els.bookmarkOpenBtn.hidden = false;
        showMessage('Bookmark-Link in die Zwischenablage kopiert.');
    }

    document.addEventListener('click', event => {
        const expand = event.target.closest('[data-expand-calls]');
        if (expand) {
            const key = expand.dataset.expandCalls;
            if (expandedCalls.has(key)) expandedCalls.delete(key);
            else expandedCalls.add(key);
            render(lastEntries);
            return;
        }
        if (event.target.closest('#call-notice')) {
            const target = els.leftColumn.querySelector('[data-ack-call]');
            target?.closest('.card').scrollIntoView({block:'start'});
            target?.focus({preventScroll:true});
            return;
        }
        const ack = event.target.closest('[data-ack-call]');
        if (ack) {
            newMessages.delete(ack.dataset.ackCall);
            render(lastEntries);
            return;
        }
        const copyPhoneButton = event.target.closest('[data-copy-phone]');
        if (copyPhoneButton) { copyPhone(copyPhoneButton); return; }
        const patient = event.target.closest('[data-patient]');
        if (patient) { telephony?.cardAction('patient', {number:patient.dataset.number, patient_number:Number(patient.dataset.patient)}); return; }
        const dial = event.target.closest('[data-workplace-dial]');
        if (dial) { telephony?.cardAction('dial', {number:dial.dataset.workplaceDial}); return; }
        const unavailable = event.target.closest('[data-t2med-unavailable]');
        if (unavailable) {
            event.preventDefault();
            showMessage(unavailable.dataset.t2medUnavailable, true);
            return;
        }
        const actionButton = event.target.closest('[data-action]');
        if (actionButton) {
            event.preventDefault();
            handleAction(actionButton);
            return;
        }
        const viewButton = event.target.closest('[data-view-target][data-view-mode]');
        if (viewButton) {
            event.preventDefault();
            const target = String(viewButton.getAttribute('data-view-target') || '');
            const mode = String(viewButton.getAttribute('data-view-mode') || 'cards');
            if (target && (mode === 'cards' || mode === 'table')) {
                viewModes[target] = mode;
                localStorage.setItem(`telepraxis_view_${target}`, mode);
                render(lastEntries);
            }
            return;
        }
        const selectInput = event.target.closest('[data-select-area][data-select-file]');
        if (selectInput) {
            setSelection(selectInput.getAttribute('data-select-area') || '', selectInput.getAttribute('data-select-file') || '', !!selectInput.checked);
            return;
        }
        const toggleRecordingsButton = event.target.closest('[data-toggle-recordings]');
        if (toggleRecordingsButton) {
            event.preventDefault();
            const file = String(toggleRecordingsButton.getAttribute('data-toggle-recordings') || '');
            if (!file) return;
            if (openRecordingFiles.has(file)) openRecordingFiles.delete(file);
            else openRecordingFiles.add(file);
            render(lastEntries);
            return;
        }
        const toggleCommentButton = event.target.closest('[data-toggle-comment]');
        if (toggleCommentButton) {
            event.preventDefault();
            const file = String(toggleCommentButton.getAttribute('data-toggle-comment') || '');
            if (!file) return;
            if (openCommentFiles.has(file)) {
                openCommentFiles.delete(file);
            } else {
                openCommentFiles.add(file);
            }
            render(lastEntries);
            return;
        }
        const saveCommentButton = event.target.closest('[data-save-comment]');
        if (saveCommentButton) {
            event.preventDefault();
            const file = String(saveCommentButton.getAttribute('data-save-comment') || '');
            if (file) saveComment(file);
            return;
        }
        const templateButton = event.target.closest('[data-template-new],[data-template-use],[data-template-edit],[data-template-delete]');
        if (templateButton) {
            event.preventDefault();
            handleSmsTemplate(templateButton);
            return;
        }
        const toggleSmsButton = event.target.closest('[data-toggle-sms]');
        if (toggleSmsButton) {
            event.preventDefault();
            const file = String(toggleSmsButton.getAttribute('data-toggle-sms') || '');
            if (!file || smsSendingFiles.has(file)) return;
            if (openSmsFiles.has(file)) {
                openSmsFiles.delete(file);
            } else {
                openSmsFiles.add(file);
                refreshSmsInfo();
            }
            render(lastEntries);
            return;
        }
        const sendSmsButton = event.target.closest('[data-send-sms]');
        if (sendSmsButton) {
            event.preventDefault();
            const file = String(sendSmsButton.getAttribute('data-send-sms') || '');
            if (file && !smsSendingFiles.has(file)) sendSms(file);
            return;
        }
        const printButton = event.target.closest('[data-print-card]');
        if (printButton) {
            event.preventDefault();
            const file = printButton.dataset.printCard;
            const entry = groupsByFile.get(file) || getEntryByFile(file);
            if (entry) printCard(entry);
            return;
        }
        const copyCardButton = event.target.closest('[data-copy-card]');
        if (copyCardButton) {
            event.preventDefault();
            const file = copyCardButton.dataset.copyCard;
            const entry = groupsByFile.get(file) || getEntryByFile(file);
            if (entry) copyCard(entry);
            return;
        }
        const birthNode = event.target.closest('[data-copy-birth]');
        if (birthNode) {
            event.preventDefault();
            copyText(birthNode.getAttribute('data-copy-birth') || '');
            return;
        }
        const copyButton = event.target.closest('[data-copy-name]');
        if (copyButton) {
            event.preventDefault();
            copyText(copyButton.getAttribute('data-copy-name') || '');
        }
    });

    document.addEventListener('change', event => {
        const checkbox = event.target.closest('[data-anliegen-id]');
        if (checkbox) {
            const post = new FormData();
            post.set('action', 'set_anliegen');
            post.set('file', checkbox.dataset.file);
            post.set('anliegen_id', checkbox.dataset.anliegenId);
            post.set('done', checkbox.checked ? '1' : '0');
            post.set('csrf', currentCsrf);
            post.set('benutzer', currentUser());
            post.set('workplace', currentWorkplace());
            checkbox.disabled = true;
            apiRequest(post).then(() => refresh()).catch(error => {
                checkbox.disabled = false;
                checkbox.checked = !checkbox.checked;
                showMessage(error.message || 'Teilanliegen konnte nicht geändert werden.', true);
            });
            return;
        }
        const selectInput = event.target.closest('[data-select-area][data-select-file]');
        if (!selectInput) return;
        setSelection(selectInput.getAttribute('data-select-area') || '', selectInput.getAttribute('data-select-file') || '', !!selectInput.checked);
    });

    document.addEventListener('input', event => {
        const commentInput = event.target.closest('[data-comment-input]');
        if (commentInput) {
            const file = String(commentInput.getAttribute('data-comment-input') || '');
            commentDrafts.set(file, commentInput.value || '');
            return;
        }
        const smsInput = event.target.closest('[data-sms-input]');
        if (smsInput) {
            const file = String(smsInput.getAttribute('data-sms-input') || '');
            smsDrafts.set(file, smsInput.value || '');
            updateSmsCount(smsInput);
        }
    });

    document.addEventListener('toggle', event => {
        const details = event.target;
        if (!(details instanceof HTMLDetailsElement) || !details.hasAttribute('data-summary-file')) return;
        const file = String(details.getAttribute('data-summary-file') || '');
        if (!file) return;
        if (details.open) {
            openSummaryFiles.add(file);
        } else {
            openSummaryFiles.delete(file);
        }
        saveSummaryState();
    }, true);

    els.saveWorkplaceBtnMenu?.addEventListener('click', saveWorkplace);
    els.saveWorkplaceBtnSetup?.addEventListener('click', saveWorkplace);
    els.bookmarkLinkBtn?.addEventListener('click', createBookmarkLink);
    els.bookmarkOpenBtn?.addEventListener('click', () => {
        if (lastBookmarkUrl) {
            window.open(lastBookmarkUrl, '_blank', 'noopener');
        }
    });
    els.soundToggle?.addEventListener('change', () => localStorage.setItem('telepraxis_sound_enabled', els.soundToggle.checked ? '1' : '0'));
    els.completedToggle?.addEventListener('change', () => {
        if (els.completedToggleTop) {
            els.completedToggleTop.checked = els.completedToggle.checked;
        }
        applyVisibilitySettings();
    });
    els.completedToggleTop?.addEventListener('change', () => {
        if (els.completedToggle) {
            els.completedToggle.checked = els.completedToggleTop.checked;
        }
        applyVisibilitySettings();
    });
    els.trashToggle?.addEventListener('change', updateTrashVisibility);
    els.trashArrowBtn?.addEventListener('click', () => {
        if (!isAdmin || !els.trashToggle) return;
        els.trashToggle.checked = !els.trashToggle.checked;
        updateTrashVisibility();
    });
    els.adminLoginBtn?.addEventListener('click', adminLogin);
    els.adminLogoutBtn?.addEventListener('click', adminLogout);
    els.middleSelectAllBtn?.addEventListener('click', () => selectAllInArea('middle'));
    els.middleEditBtn?.addEventListener('click', () => performBatch('middle', 'edit'));
    els.middleDeleteBtn?.addEventListener('click', () => performBatch('middle', 'delete'));
    els.rightSelectAllBtn?.addEventListener('click', () => selectAllInArea('right'));
    els.rightRestoreBtn?.addEventListener('click', () => performBatch('right', 'restore'));
    els.rightDeleteBtn?.addEventListener('click', () => performBatch('right', 'delete'));
    els.trashSelectAllBtn?.addEventListener('click', () => selectAllInArea('trash'));
    els.trashRestoreBtn?.addEventListener('click', () => performBatch('trash', 'restore'));
    els.trashDeleteBtn?.addEventListener('click', () => performBatch('trash', 'delete'));
    function handleWorkplaceInputEvent(event) {
        if (event.target === els.userInputMenu || event.target === els.userInputSetup) {
            setUserInputs(event.target.value, event.target);
        } else {
            if (event.target.tagName === 'SELECT') phoneDraft = event.target.value;
            setWorkplaceInputs(event.target.value, event.target);
        }
        hideBookmarkOpen();
    }

    [els.userInputMenu, els.userInputSetup, els.workplaceInputMenu, els.workplaceInputSetup].forEach(input => {
        input?.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                saveWorkplace();
            }
        });
        input?.addEventListener('input', handleWorkplaceInputEvent);
    });

    els.menuToggleBtn?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        setMenuOpen(els.headerMenu?.hidden ?? true);
    });
    els.headerMenu?.addEventListener('click', event => {
        event.stopPropagation();
    });
    document.addEventListener('click', event => {
        if (!els.headerMenu || !els.menuToggleBtn || els.headerMenu.hidden) return;
        const target = event.target;
        if (!(target instanceof Node)) return;
        if (!els.headerMenu.contains(target) && !els.menuToggleBtn.contains(target)) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('pointerdown', ensureAudioContext, { once: true });
    if (patientToggle) {
        patientToggle.checked = patientIntegration;
        patientToggle.addEventListener('change', () => {
            patientIntegration = t2medEnabled && patientToggle.checked;
            localStorage.setItem('kienzlefon_t2med_patient_enabled', patientIntegration ? '1' : '0');
            telephony?.paintCalls();
            render(lastEntries);
        });
    }
    els.middleBody.addEventListener('keydown', event => {
        const card = event.target;
        if (!card.matches('.middle-grid > .card') || event.defaultPrevented || event.isComposing
            || event.altKey || event.metaKey || event.ctrlKey || event.shiftKey) return;
        if (event.key === ' ' || event.key === 'Enter') {
            event.preventDefault();
            if (!event.repeat) {
                const selector = event.key === ' ' ? '[data-select-file]' : 'button[data-status="in_bearbeitung"]';
                card.querySelector(selector)?.click();
            }
            return;
        }
        const grid = card.parentElement;
        const columns = getComputedStyle(grid).gridTemplateColumns.split(' ').length;
        const delta = {ArrowLeft:-1, ArrowRight:1, ArrowUp:-columns, ArrowDown:columns}[event.key];
        if (!delta) return;
        event.preventDefault();
        const index = [...grid.children].indexOf(card);
        const next = grid.children[index + delta];
        if (next) {
            next.focus({preventScroll:true});
            next.scrollIntoView({block:'nearest'});
        }
    });
    for (const area of document.querySelectorAll('.area-open')) {
        area.addEventListener('click', () => {
            const section = area.closest('section');
            (section.querySelector('.middle-grid > .card, .column-body :is(input,button,a,summary):not(:disabled), .trash-body :is(input,button,a,summary):not(:disabled)')
                || section.querySelector('.column-tools button:not(:disabled)'))?.focus();
        });
        area.addEventListener('keydown', event => {
            if (event.key !== 'Tab') return;
            const areas = [...document.querySelectorAll('.area-open')].filter(button => button.getClientRects().length);
            const next = areas[areas.indexOf(area) + (event.shiftKey ? -1 : 1)];
            if (next) { event.preventDefault(); next.focus(); }
        });
    }
    setupPhoneTooltip();
    loadLocalSettings();
    const telephonyToggle = document.getElementById('telephony-toggle');
    if (window.KienzlefonTelephony && telephonyToggle) {
        // A bookmark or a navigation within the app may request a phone change.
        // A link from another site or an embedded page must not change the session.
        const directVisit = <?= in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['', 'none', 'same-origin'], true) ? 'true' : 'false' ?> &&
            (!document.referrer || new URL(document.referrer).origin === location.origin);
        const phones = new URLSearchParams(location.search).getAll('arbeitsplatz');
        const bookmarkPhone = pairedTelephony && workplaceActions && directVisit && window.top === window &&
            phones.length === 1 && /^\d{1,12}$/.test(phones[0]) ? phones[0] : '';
        const panel = document.getElementById('telephony-panel');
        setupExtensionPin(panel);
        telephony = new window.KienzlefonTelephony(telephonyToggle, panel,
            currentWorkplace, () => { showPhoneChoices(); renderStats(lastEntries); }, showMessage, patientButtons, syncMarkup, bookmarkPhone);
        telephony.restart();
        if (workplaceActions && !telephonyToggle.checked && localStorage.getItem('kienzlefon_telephony_enabled') === '0') {
            telephony.loadPhoneChoices();
        }
    } else if (telephonyToggle) {
        telephonyToggle.disabled = true;
    }
    renderStats(lastEntries);
    refresh();
    window.setInterval(() => refresh(true), <?= (int)TELEPRAXIS_POLL_INTERVAL_MS ?>);
})();
</script>
</body>
</html>
