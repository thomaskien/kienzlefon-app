# kienzlefon app aktualisieren

## Modulupdate ab App 3.9.2

Im Standardaufbau verwendet der [Modulinstaller](INSTALLER.md) den bisherigen
Updater für die Praxis-App und übernimmt auch die Pflege eines Quellkanals.
Das Modul erkennt die installierte Rolle selbst.

Ab **4.0.1** lässt sich ein noch fehlender Versanddienst nach dem Update
unter [Kienzlefon-App → 6 → 1](INSTALLER.md#sms-dienst-einrichten) aktivieren.
Die Zahl der wartenden SMS vor der Freigabe prüfen. **6 → 4** richtet den
Dienst ohne Start ein. Ein normaler Updateaufruf behält den bisherigen
Betriebszustand bei.

Ab **4.0.0** die Web-App und den bereits installierten SMS-Worker zusammen
aktualisieren. Die [SMS-API 1](SMS-API-1.md) ist wie die App auf das
geschützte Praxisnetz zu begrenzen. Sie verwendet keine eigene Anmeldung.
Bei einem alten, fehlenden oder gestoppten Worker bleibt der externe Versand
gesperrt. Der Direktversand der App und die automatischen Antworten behalten
ihre Konfiguration. Zum Prüfen ohne Versand `info` aufrufen.

Die Datei `sms-templates.sqlite` wird beim ersten Speichern einer Vorlage
im privaten Verzeichnis der SMS-Konfiguration angelegt. Bei manuellen
Altinstallationen mit relativer Konfigurationsdatei dient das private
Queue-Verzeichnis als Speicherort. Beide SQLite-Dateien einschließlich
der persistenten Auftragskennungen gemeinsam mit den Praxisdaten sichern.

Für den [Aktenaufruf](INSTALLER.md#aktenaufruf) im Verzeichnismodus zuerst
**T2med-Middleware 1.8.3** oder neuer und danach **App 3.9.10** installieren.
Die Seite neu laden und die unter **Telefon** angezeigte Nebenstelle prüfen.
T2med muss den nummerierten Ordner dieser Nebenstelle überwachen. Die
Middleware legt einen fehlenden Unterordner beim ersten gültigen Aktenaufruf
an. Die bisherige separate GDT-Zuordnung des Webservers entfällt.

Für die Rufgruppenschaltung zuerst Kienzlefon 3.2.3, dann die T2med-Middleware
1.8.2 und zuletzt die App 3.9.9 aktualisieren. Die bestehende Kopplung bleibt
erhalten. Bei gemeinsamer Installation prüft der App-Installer die
[GDT-Freigabe](INSTALLER.md#gdt-freigabe-bei-lokaler-t2med-middleware).

Ab 3.9.8 enthält **Bookmark-Link** die im Menü gewählte Nebenstelle.
Frühere Links ohne Nummer lassen sich mit der gewünschten Auswahl neu erstellen.
Beim Öffnen eines Links mit Nebenstelle 300 die Kopfzeile prüfen und neu laden.
Die bestätigte Auswahl soll erhalten bleiben, ohne einen Anruf zu starten.

Ein Update auf 3.9.7 behält die Schlüssel und den Dienstzustand bei.
Für die nachträgliche [SSH-Prüfung](INSTALLER.md#ssh-zugang-des-abholers)
im Universalinstaller **4 – Bestehende Komponente konfigurieren** wählen,
dann **Kienzlefon-App** und **2**. Dafür muss der Abholer nicht abgeschaltet werden.

Ab App 3.9.6 verschwinden Meldungen über fehlgeschlagene Anrufe und
Vermittlungsergebnisse 30 Sekunden nach dem ersten Anzeigen. Mit × lassen
sie sich vorher schließen. Laufende Rücksprachen bleiben bedienbar.

Ab App 3.9.5 zuerst die Übersicht ohne eigene Nebenstelle prüfen.
Das App-Update schaltet die Anlage nicht um. Die [Telefoniekonfiguration](INSTALLER.md#telefonwahl-ab-395)
beschreibt Freigabe und Umstellung auf die persönliche Wahl mit Fon 3.2 und
Middleware 1.8. Bestehende Kopplungen funktionieren bis zur Umstellung weiter.

Unter **Telefon** eine Nebenstelle auswählen, speichern und die Seite neu laden.
Die Kopfzeile soll nur die gewählte Nummer zeigen. Beim Wechsel von 201 auf 300
muss ein neuer Aktenaufruf bei der 300 ankommen. Bei abgewähltem Telefon
bleiben die Patientennamen sichtbar und der Aktenaufruf gesperrt.
Nach Abwahl zeigt die Kopfzeile „—“. Für die neue Wahl alte Browserwerte
nicht als Nachweis verwenden.

```sh
sudo bash ./kienzlefon-app-installieren.sh --status
sudo bash ./kienzlefon-app-installieren.sh --pruefen
sudo bash ./kienzlefon-app-installieren.sh --update
```

Die Vorprüfung mit Installationsplan bezieht sich auf den geplanten Schritt.
Beim Einzelstart prüft sie den lokalen Bestand. Das Update prüft zusätzlich
die vorbereiteten Programmdateien. Es erhält Praxiskennung, Inbox, Zugangsdaten,
Schlüssel, Middleware- und Arbeitsplatzkonfiguration. Beim Formularempfang
übernimmt es den Kanal-Konfigurationsblock, die OTP-Datenbankzuordnung und das
Ziel des Formulars. Der reine SSH-Kanal behält seine Schlüssel und Berechtigungen.
Ein vorhandener pausierter Timer bleibt pausiert. Nur ein fehlender Timer für
die Rufnummernauflösung wird neu eingerichtet und aktiviert.

Vor dem Eingriff prüft das Modul eine lokale Asterisk-Anlage unabhängig vom
Workerzustand. Belegte oder nicht sicher feststellbare Kanäle führen bei
erkannter Anlage zu Code 4. Das Modul ändert weder SIP noch Rufwege.

### Wiederanlauf

Vor dem ersten Dienststopp oder Austausch sichert das Modul die Programmdateien
und die bisherigen Modulmetadaten unter `/var/backups/kienzlefon-app`. Ein
privater Vermerk in `/var/lib/kienzle/.kienzlefon-app.update` hält fest, welche
Sicherung und Dienstzustände für die Wiederherstellung gelten. Die Freigabe
erfolgt erst nach Prüfung der Dateien, Zugriffsrechte, betroffenen Dienste und
Übereinstimmung von Bestand und Statusdatei.

Bei Fehlern stellt das Modul den Programmstand und die Dienstzustände wieder
her. Nach einem harten Abbruch stoppen `--status` und `--pruefen` mit Code 4.
Den Installer eigenständig mit `sudo bash ./kienzlefon-app-installieren.sh`
aufrufen. Er prüft die Sicherung und führt zuerst die Wiederherstellung aus.
Bei Code 5 den gewünschten Vorgang erneut beginnen. Bei Code 6 Sicherung und
Vermerk aufbewahren und die Dateien sowie Dienstzustände manuell prüfen.
Eine begonnene Abschaltung wird nach der Wiederherstellung erneut abgefragt.

Die Programmsicherung ersetzt keine Sicherung der Nutzdaten und Datenbanken.
Eine Einrichtung kann Systempakete, Konten, Gruppen oder Schlüssel angelegt
haben. Diese werden bei einer Rücknahme der Programmdateien nicht gelöscht.

Die bisherigen Standardaufrufe von `kienzlefon-app-update-v1.0.sh` im vollständigen
Paket nutzen ebenfalls den Modulweg. Separate Skriptkopien, fremde Quellen
und Sonderaufrufe etwa mit `--webroot` oder `--no-service` behalten ihren
bisherigen Ablauf ohne Modulregister und automatischen Wiederanlauf.

## Voraussetzungen und Umfang

Vorausgesetzt werden Bash, Python 3 und PHP CLI ab 8.1 mit curl, DOM, SimpleXML,
PDO, PDO-SQLite, Tokenizer, JSON und OpenSSL. Im normalen Betrieb werden Dienste
ueber systemd gesteuert; fuer die Pruefung laufender SMS-Worker wird `pgrep`
benoetigt.
Der ausfuehrende Benutzer muss die Programmdateien ersetzen und die betreffenden
Dienste stoppen/starten duerfen; auf dem Zielsystem normalerweise `sudo` nutzen.
PHP CLI und Web-PHP muessen kompatibel konfiguriert sein.

Für erkannte Abrufkanäle prüft der Updater vor dem Austausch Bash, OpenSSH-Client,
OpenSSL, `jq`, `od` und den Audio-Helfer mit dem lokalen Python 3 und
`cryptography`. Unter Debian/Ubuntu liefern `python3-cryptography`, `jq`,
`openssh-client`, `openssl` und `coreutils` die Laufzeit. Fehlende Pakete vor dem
Update bereitstellen. Als Abholer gelten die vom Zielsetup installierten
`telepraxis_fetch_and_decrypt_<kanal>.sh` unter `/usr/local/bin` oder `--fetch-dir`.
Ihre SSH-Ziele, Ports, Schlüsselpfade, Inboxen, Abrufintervalle, Einstellungen
für die bisherige JSON-Bereinigung und konfigurierten Nachweisverzeichnisse
werden übernommen. Abholskripte und der gemeinsame Audio-Helfer werden unter
`fetch/` im Update-Manifest geführt. Jeder zuvor aktive Fetch-Dienst wird für
den Austausch angehalten und danach wieder gestartet. Bei `--no-service`
übernimmt der Betreiber die Wartung auch für diese Dienste.

Im Webroot muessen `telepraxis-app.php`, `telepraxis-sms.php` und `sms-config.php`
bereits vorhanden sein. Der Updater installiert auch `telepraxis-sms-queue.php`,
`telepraxis-sms-api.php`,
`telepraxis-telephony.php`, `telepraxis-telephony.js` und
`telepraxis-telephony-schema.json`. Diese fünf Dateien dürfen bei einem älteren
Zielstand erstmals hinzukommen. Die bisherigen Einstellungen für Queue und
Telefonie bestimmen weiterhin, ob die Funktionen aktiv sind.

Erhalten bleiben:

- Inbox, Vorgangsdateien, Kommentare, Papierkorb und sonstige Nutzdaten.
- SMS-Konfiguration in der bestehenden JSON-Datei, einschliesslich Provider,
  Zugangsdaten, Antworttexte und Queue-Pfad.
- SQLite-Datenbanken und ihre Journaldateien, Worker-Konfiguration und Schluessel.
- In der App: `TELEPRAXIS_INBOX_DIR`, `TELEPRAXIS_ADMIN_PASSWORD`,
  `TELEPRAXIS_POLL_INTERVAL_MS`, `TELEPRAXIS_DEFAULT_TIMEZONE` und
  `TELEPRAXIS_WORKPLACE_MAXLEN`. Falls im bisherigen Stand vorhanden, werden
  auch `TELEPRAXIS_USER_MAXLEN`, die beiden `TELEPRAXIS_T2MED_*`-Konstanten,
  `TELEPRAXIS_RECORDINGS_BASE_URL` und `TELEPRAXIS_AUDIO_RETENTION_DAYS` übernommen.
- In SMS-Bibliothek und SMS-Konfiguration: `TP_SMS_CREDENTIALS_FILE`; in
  `sms-config.php` ausserdem `TP_SMS_CONFIG_ADMIN_PASSWORD`.
- Die bisherigen Eigentuemer, Gruppen und Dateimodi der ersetzten Dateien.

Die Konstantausdruecke werden aus PHP-Tokens uebernommen, ohne die bestehende
App auszufuehren. Relative Ausdruecke wie `__DIR__` bleiben erhalten. Fehlende
oder mehrdeutige benoetigte Deklarationen fuehren zum Abbruch. Weitere manuelle
Codeaenderungen in den zu ersetzenden PHP-Dateien werden nicht zusammengefuehrt;
sie sind gegebenenfalls vorher in den gewaehlten Quellstand zu uebernehmen.
Versionsnummer und Produktname stammen aus diesem Quellstand.

## Lokaler Quellstand

Im entpackten App-Paket verwendet der Updater automatisch die mitgelieferten Dateien. Mit `--source-dir` kann ein anderes vollstaendiges Quellverzeichnis gewaehlt werden. Quelle
und installierter Webroot muessen getrennte Verzeichnisse sein:

```sh
sudo bash kienzlefon-app-update-v1.0.sh --source-dir "$PWD" --check
sudo bash kienzlefon-app-update-v1.0.sh --source-dir "$PWD"
```

`--check` bereitet die Kandidaten in einem privaten temporaeren Verzeichnis vor
und prueft sie. Es ersetzt keine installierten Dateien, legt keine dauerhafte
Sicherung an und stoppt oder startet keine Dienste. Beim eigentlichen Update
wird vor dem Austausch eine Bestaetigung verlangt; `--yes` bestaetigt den
angezeigten Ablauf fuer unbeaufsichtigte Aufrufe.

Abweichenden Webroot oder PHP-Dienst explizit angeben:

```sh
sudo bash kienzlefon-app-update-v1.0.sh \
  --source-dir "$PWD" \
  --webroot /var/www/html \
  --web-service php8.2-fpm.service
```

Den Dienstnamen an die Installation anpassen. Ohne Angabe sucht der Updater
einen eindeutig erkennbaren laufenden PHP-FPM- oder Apache-Dienst. Bei mehreren
moeglichen Diensten ist die explizite Angabe erforderlich. Waehrend des
Dateiaustauschs ist die App kurz nicht erreichbar. Ein Neustart des PHP-Dienstes
verhindert, dass ein alter OPcache-Stand weiterverwendet wird.

## Veroeffentlichten Stand laden

Nach Veroeffentlichung der zusammengehoerigen Dateien kann direkt aus dem
vorhandenen GitHub-Repository aktualisiert werden:

```sh
sudo bash kienzlefon-app-update-v1.0.sh --ref main --check
sudo bash kienzlefon-app-update-v1.0.sh --ref main
```

Der Updater laedt ein einzelnes HTTPS-Archiv aus
`thomaskien/IONOS_AI_Receptionist_Interface_Arztpraxis`. Statt `main` kann
`--ref` einen freigegebenen Tag oder Commit enthalten. Ein Commit legt den
Quellstand fuer Prueflauf und Update eindeutig fest. Ein lokaler, noch nicht
gepushter Stand ist online nicht verfuegbar. Ein unvollstaendiges oder
fehlerhaftes Archiv wird vor dem Austausch abgelehnt.

## Separater SMS-Worker

Ein vorhandener Worker in `/opt/telepraxis-sms` wird beruecksichtigt. Bei
abweichender Installation Verzeichnis und Dienst angeben:

```sh
sudo bash kienzlefon-app-update-v1.0.sh \
  --source-dir "$PWD" \
  --worker-dir /opt/telepraxis-sms \
  --worker-service telepraxis-sms-worker.service
```

Der Updater aktualisiert den Worker zusammen mit der Webapp. Zum Worker gehören
`telepraxis-sms-worker.php`, `telepraxis-sms.php`, `telepraxis-sms-queue.php`
sowie alle drei Empfangsmodule. Er prüft auch bei einem reinen Versandworker
alle sechs Quelldateien vor dem Austausch. Fehlende Empfangsmodule im
Worker-Zielverzeichnis installiert er mit den Rechten der dortigen SMS-Bibliothek.
Ob der Empfang aktiviert ist, bestimmt weiterhin die lokale Worker-Konfiguration.
Der eigene `TP_SMS_CREDENTIALS_FILE`-Wert des Workers bleibt erhalten.
Der Updater stoppt laufende verwaltete Dienste vor dem Austausch und startet
anschliessend nur die zuvor laufenden Dienste wieder. Er richtet keinen neuen
SMS-Dienst ein und fuehrt weder `--once` noch einen Testversand aus.

Bei aktiviertem Empfang werden `telepraxis-sms-journal.php`,
`telepraxis-sms-receive-store.php` und `telepraxis-sms-receive.php` gemeinsam
mit den übrigen Worker-Dateien geprüft und vor dem Wiederstart installiert.
So verwenden App und Empfangsspeicher die Inbox-Sperre desselben Stands.
Die Vorgangszuordnung ist im Projekt `ionos` unter `docs/SMS-EMPFANG.md` beschrieben.

Manuell gestartete Worker oder Prozesse in anderen Verzeichnissen muessen
vorher separat angehalten werden. `--no-service` ist ausschliesslich fuer einen
bereits extern sichergestellten Wartungsmodus gedacht: Alle Web-PHP- und
SMS-Worker-Prozesse muessen gestoppt sein und danach extern neu gestartet werden.
Der Updater prueft diesen externen Wartungsmodus nicht.

Der wieder gestartete Worker nimmt seinen normalen Betrieb auf und kann
vorgemerkte SMS senden. Die neue Queue-Bibliothek kann beim regulaeren Betrieb
das Datenbankschema migrieren. Der Updater selbst oeffnet oder migriert keine
Queue-Datenbank. Hinweise zu deren separater Sicherung stehen im Projekt
`ionos` unter `docs/SMS-QUEUE.md`.

## Sicherung und Fehlerfall

Standardmaessig liegen Sicherungen unter `/var/backups/kienzlefon-app`;
`--backup-dir` waehlt einen anderen geschuetzten Ort ausserhalb von Webroot und
Worker-Verzeichnis. Ein bereits vorhandenes Sicherungsverzeichnis muss dem
ausfuehrenden Benutzer gehoeren und Modus `0700` haben; der Updater aendert seine
Rechte nicht nachtraeglich. Jede Sicherung enthaelt Originaldateien und ein Manifest
mit Zielpfaden und Pruefsummen. Sie kann eingebettete Adminpasswoerter enthalten
und darf nicht oeffentlich zugaenglich sein.

Alle PHP-Kandidaten werden vor dem Austausch auf Syntax geprüft, das Telefonieschema auf gültiges JSON. Scheitert der
Austausch oder ein anschliessender Dienststart, versucht der Updater, die
Originaldateien und vorherigen Dienstzustaende wiederherzustellen. Erstmals
installierte Zusatzdateien werden dabei wieder entfernt. Ruecksetzfehler
werden gemeldet; Sicherungen bleiben fuer eine manuelle Wiederherstellung
erhalten. Der ausgegebene Sicherungspfad gehoert deshalb zum Updateprotokoll.
Laesst sich ein Dienst nach einem fehlgeschlagenen Neustart nicht mehr stoppen,
wird keine Ruecksetzung unter laufenden Prozessen erzwungen. Bei unvollstaendiger
Ruecksetzung werden Dienste nicht automatisch erneut gestartet.

Der Austausch ist pro Datei atomar. Bei Sonderaufrufen außerhalb des Modulwegs
nach einem harten Abbruch oder Stromausfall den Dienstzustand und den vollständigen
Dateisatz anhand des Manifests prüfen. Ein inzwischen migriertes Queue-Schema
wird durch die Programmsicherung nicht zurückgesetzt.

## Lokale Tests

Im Projektordner `ionos` ausführen.

```sh
bash -n kienzlefon-app-update-v1.0.sh
python3 -B -m unittest discover -s tests -p test_modul_1.py
python3 tests/test_app_update.py
```

Die Tests verwenden temporaere Installationen und simulierte Dienste. Sie
benoetigen weder Rootrechte noch Netzwerkzugriff und versenden keine SMS.
Der zusätzliche Test `python3 tests/test_app_package.py` baut temporäre
Archive und gehört zur Paketprüfung.

## Rufgruppen ab 3.9.9

Die Haken **Normal** und **ROT** folgen der aktuellen Freigabe unter
`GET /api/v2/extension-routing/access`. Der Proxy sendet den Basiszugang und
`X-Kienzlefon-Pbx-Id` aus der Serverkonfiguration. Das bestehende Dienstrecht
`routing` gilt installationsweit, auch wenn bisher `selected` mit einer
leeren oder eingeschränkten Liste eingestellt war. Telefonwahl und GDT
bleiben unabhängig. Bei fehlender Freigabe, veraltetem Stand oder einer
älteren Schnittstelle bleibt das Schalten gesperrt.

Ein Klick sendet ausschließlich `extension`, `route` und `member` an
`POST /api/v2/extension-routing`. Die Middleware ergänzt die technischen
Auftragsdaten. Bei unklarem Ausgang fragt die App mit der erhaltenen
`request_id` den Stand unter `GET /api/v2/extension-routing/requests/{request_id}`
ab. Fehlt die ID, liest sie die aktuelle Mitgliedschaft erneut. Sie wiederholt
den Schaltauftrag in keinem Fall automatisch.

## Telefonie und T2med-Aktentreffer ab App 3.8

App 3.8.1 und Middleware 1.5.8 zeigen gefundene Akten als „Nachname, Vorname“.
Der Rufnummerndienst ergänzt die Namensfelder auch bei bereits gespeicherten
Treffern in der Inbox. Dazu gleicht er den Bestand einmal mit T2med ab und
übernimmt die Felder nur für denselben Treffer.

Die bisherige Arbeitsplatzanbindung ab Middleware 1.5.7 nutzt eigene Zugänge für die Rufnummernsuche und die Bedienung. Für [Gesprächssteuerung v2](INSTALLER.md) ist der Stand von Middleware 1.6.0 und Kienzlefon 3.0 vorgesehen. Der Middleware-Installer erzeugt die Schlüssel bei der App-Anbindung und installiert sie bei einer lokalen App für den Webdienst. Bei getrennter Installation die beiden privaten Begleitdateien mit den Endungen `.lookup` und `.workplace` über denselben geschützten Weg wie die App-Schlüsseldatei übertragen und zusammen per `--token-file` einrichten. Der bisherige Übersichtsschlüssel behält seinen Umfang.

Erstinstallation und reguläres App-Update richten den Timer für offene Vorgänge
ein. Vor dem Dateiaustausch hält der Updater einen laufenden Timer und dessen
Dienst an. Er berücksichtigt vorhandene Units und administrative Maskierungen.
Bei externer Dienstverwaltung mit `--no-service` verwaltet der Betreiber auch
diesen Timer. Für eine bestehende Standardinstallation genügt im App-Paket
folgender Aufruf zur nachträglichen Einrichtung.

```sh
sudo bash zielserver-vorbereiten-v1.8.sh --install-lookup-timer
```

Alle 15 Sekunden prüft der Timer die lokale Inbox. Ein Suchergebnis pro Nummer bleibt beim Vorgang unter `app.rufnummernaufloesung`. Ein Ausfall lässt offene Suchen für den nächsten Lauf stehen. Auch bestehende neue und in Bearbeitung befindliche Vorgänge werden berücksichtigt. Für Geburtsdaten aus dem FHIR-Verzeichnis den üblichen Verzeichnisabgleich in T2med nach dem Importer-Update einmal ausführen. Die AI-Bubble benötigt den aktuellen Control-Dienst der Telefonanlage, der den Aktivierungszustand mitsendet.
