# kienzlefon app

Kompakte Web-App zur Bearbeitung eingehender JSON-Vorgänge aus der konfigurierten Inbox.

[Installationspaket 4.1.1 und Prüfsumme](https://github.com/thomaskien/kienzlefon-app/releases/tag/v4.1.1) · [Changelog](CHANGELOG.md) · [Update-Anleitung](docs/APP-UPDATE.md)

**Neu in 4.1.1** · Mit dem Häkchen neben **Nebenstellen** bleibt die Liste
dauerhaft geöffnet. **T** schaltet dann nur die Tastenkürzel um.
Seit **4.1.0** fasst die App offene Anrufe mit gleicher Rückrufnummer in der
Übersicht zusammen. Jeder Anruf lässt sich weiterhin einzeln abschließen.

**SMS-Dienst ab 4.0.1 aktivieren**

Ein Update allein startet keinen fehlenden oder gestoppten SMS-Dienst.
Nach dem Update im Universalinstaller **4 – Bestehende Komponente konfigurieren
→ Kienzlefon-App → 6 – SMS-Dienst einrichten und konfigurieren → 1** wählen.
Wartende SMS werden nach Bestätigung mit `j` verschickt. Mit **6 → 4** lässt
sich der Dienst ohne Start einrichten. [Anleitung und Statusprüfung](docs/INSTALLER.md#sms-dienst-einrichten)

**4.0.0** ergänzt gemeinsame SMS-Vorlagen. In einer Karte unter **In Bearbeitung**
auf **SMS** klicken, eine Vorlage auswählen oder einen eigenen Text schreiben.
**Als Vorlage speichern** macht den Text für alle verfügbar. Stift und Papierkorb
ändern oder löschen eine Vorlage. Ein bereits übernommener Entwurf bleibt erhalten.
Erst **SMS senden** löst den Versand aus.

Über die [SMS-API 1 für Kienzlesms](docs/SMS-API-1.md) können Anwendungen im
geschützten Praxisnetz dieselben Vorlagen, die vorhandene Queue und deren
Worker nutzen. Die API hat keine eigene Anmeldung. App und API zusammen
auf das Praxisnetz beschränken. Für den externen Versand müssen die
[SMS-Queue und ihr Worker](docs/SMS-QUEUE.md) eingerichtet sein.

**3.9.10** verwendet die gewählte Nebenstelle als GDT-Ziel. Beim Klick auf
einen Patientennamen legt die T2med-Middleware ab 1.8.3 den Ordner bei Bedarf
an. Bei Telefon 300 lautet der Standardpfad `300/AUFRUFi.gdt` in der
GDT-Freigabe. Zuerst die Middleware und dann die App aktualisieren.

**3.9.9** schaltet Normal und ROT unabhängig vom gewählten Telefon. Die
Karten in „Abgeschlossen“ wachsen mit ihrem Inhalt. Bei lokaler
T2med-Middleware prüft und repariert der Installer die GDT-Freigabe.

**3.9.8** speichert die Nebenstelle wieder im Bookmark-Link. Beim Öffnen prüft
die App die Nummer über die Middleware. Eine bereits bestätigte Auswahl bleibt
beim Neuladen erhalten.

**3.9.7** zeigt beim Einrichten des Abholers die öffentlichen SSH- und RSA-Schlüssel
zum Kopieren an. Der Installer erzeugt fehlende Schlüsselpaare und startet den
Abholer erst nach erfolgreicher [SSH-Prüfung](docs/INSTALLER.md#ssh-zugang-des-abholers).

**3.9.6** blendet Meldungen über fehlgeschlagene Anrufe und Vermittlungsergebnisse
nach 30 Sekunden aus. Mit × lassen sie sich sofort schließen. Die Bedienelemente
für laufende Rücksprachen bleiben sichtbar.

**3.9.5** unterstützt die persönliche Telefonwahl mit Kienzlefon 3.2 und
T2med-Middleware 1.8. In der Kopfzeile steht nur die Nummer oder ein Gedankenstrich.
Hinweise zur Umstellung
stehen in der [Installationsanleitung](docs/INSTALLER.md#telefonwahl-ab-395).

**3.9.4** lässt alle Benutzer ihr eigenes Telefon aus der Nebenstellenliste auswählen.
Bei der automatischen Aktualisierung bleiben unveränderte Karten, Tabellenzeilen,
Telefonfelder und Zähler im Browser erhalten.

**3.9.3** zeigt die Nebenstellen auch ohne eigenes Telefon. Telefonbuch, Wahlfeld
und Wahlwiederholung belegen zusammen die Breite zweier Nebenstellen.
Seit **3.9.2** unterstützt die App die [Modulschnittstelle 1 für den Universalinstaller ab 1.13](docs/INSTALLER.md).
Der Einstieg `bash kienzlefon-app-installieren.sh` funktioniert auch eigenständig.
Er erkennt vorhandene Rollen, schützt Einstellungen und pausierte Dienste beim Update
und prüft vor der Freigabe den tatsächlichen Installationsstand.

Die **kienzlefon app** hieß bisher **telepraxis-app**. Seit **3.8.3** heißt das Feld für das eigene Telefon **Telefon**. Version **3.8.2** schaltet Rufgruppen nach den Freigaben im Fon-Webadmin. Version **3.8.1** zeigt
T2med-Aktentreffer einzeilig als „Nachname, Vorname“. Bei Platzmangel zeigt der
Tooltip die vollständige Rufnummer. Version **3.7** ergänzte
Teilanliegen, Audio-Beilagen aus der Inbox und die optionale Telefonieübersicht.
Die Screenshots zeigen ältere Versionen.

Die Haupt-App bleibt `telepraxis-app.php`. Für SMS-Versand wird zusätzlich `telepraxis-sms.php` als separate Funktionsdatei eingebunden; die Konfiguration erfolgt über `sms-config.php`.

<img src="Screenshot 2026-03-31 at 13-40-44 telepraxis-app v2.1.png" alt="drawing" width="1000"/>


## Benutzungskonzept

Die App ist für mehrere Arbeitsplätze gedacht:

- **Neu**: neue Vorgänge und Vorgänge anderer Bearbeiter, dringende zuerst
- **In Bearbeitung**: nur die Vorgänge des aktuell eingestellten Benutzers
- **Abgeschlossen**: erledigte Vorgänge
- **Papierkorb**: gelöschte Vorgänge, nur mit Admin-Funktion sichtbar

Offene Anrufe mit derselben Rückrufnummer erscheinen als Gruppe. In der
Bearbeitung stehen sie nach Eingangszeit sortiert. Bei unterschiedlichen
Namen oder Geburtsdaten erscheint ein Hinweis. Die Gruppe lässt sich gemeinsam
öffnen, zurücksetzen, drucken und kopieren. Kommentare, SMS, Teilanliegen,
Dringlichkeit und Abschluss bleiben für jeden Anruf getrennt.

Die App legt gelöschte Vorgänge im Unterordner `papierkorb/` der konfigurierten
Inbox ab. Sie lädt diesen Ordner nur bei geöffnetem Papierkorb und aktiver
Admin-Sitzung. Beim ersten Einlesen verschiebt sie ältere, als gelöscht
markierte Vorgänge aus der Inbox in den Unterordner. Verschieben und
Wiederherstellen vergeben bei belegtem Zielnamen den ersten freien Namen wie
`fall-2.json` oder `fall-3.json`. Die bereits vorhandene Datei bleibt erhalten.
Bei einer Kollision mit einem an den Dateinamen gebundenen SMS-Verlauf meldet
die App einen Konflikt, weil die SMS sonst dem falschen Vorgang zugeordnet werden könnte.
Nur neue und abgeschlossene Vorgänge lassen sich in den Papierkorb verschieben.
Die Praxis entscheidet, wann sie den Papierkorb
leert. Die App kann den Ordner selbst anlegen. Liegt die Inbox unterhalb des
Webroots, muss der Webserver direkte HTTP-Zugriffe auf die gesamte Inbox
einschließlich ihrer Unterordner sperren.

Die Kopfzeile fragt nach **Benutzer** und **Telefon**, wenn eine Angabe fehlt.
Beide Felder lassen sich im Hamburger-Menü ändern und mit **Speichern** übernehmen.
Der Bearbeitername, etwa `Julia`, wird lokal gespeichert. Das Feld **Telefon**
zeigt in der Kopfzeile nur die Nummer oder „—“. Im Verzeichnismodus liegt die
Telefonwahl in der geschützten Serversitzung. Der bisherige Arbeitsplatzmodus
unterstützt weiterhin Kennungen wie `empfang-1` für die Nebenstelle 201.

Links erscheinen die Vorgänge des eigenen Benutzers, auch nach einem Wechsel
des Telefons. Vorgänge anderer Benutzer bleiben in der mittleren Spalte sichtbar.
Über **Bearbeiten** kann ein anderer Benutzer den Vorgang übernehmen. Bei
mehreren Anliegen speichert jedes Häkchen den zugehörigen Benutzer und Zeitpunkt.
Sobald alle Teilanliegen erledigt sind, schließt **Fertig** den Kasten ab.
Die Eingabestruktur steht im [Vertrag für Mehrfach-Anliegen](docs/vorgang-v1/ANLIEGEN.md).
Kommentare, Statusänderungen, Papierkorb-Aktionen und SMS werden dem Benutzer
zugeordnet. Für Bearbeitungsaktionen ist ein Benutzer erforderlich.
Für den Aktenaufruf im Verzeichnismodus unter **Telefon** eine Nebenstelle wählen.

Der Button **Bookmark-Link** berücksichtigt die aktuell ausgefüllten Felder.
Ein Benutzer oder eine Nebenstelle allein genügt.

```text
telepraxis-app.php?benutzer=Julia&arbeitsplatz=300
telepraxis-app.php?arbeitsplatz=201
telepraxis-app.php?benutzer=Julia
```

Ein Link mit Telefon allein behält den aktuellen Benutzer bei. Ein per Link
vorgegebener Name hat in diesem Tab Vorrang, bis die Angaben gespeichert werden
oder die App ohne URL-Parameter geöffnet wird. Dann gelten wieder die
gespeicherten Angaben. Im Verzeichnismodus behält ein reiner Benutzerlink
die bereits bestätigte Telefonwahl bei. Der Parameter `arbeitsplatz` gibt die
gewünschte Nebenstelle vor. Die App prüft die Nummer im aktuellen Verzeichnis
und lässt die Middleware einen Wechsel bestätigen. Ein Link von einer fremden
Webseite kann das Telefon nicht umstellen. Das Öffnen löst keinen Anruf aus.
Das GDT-Ziel folgt der bestätigten Nummer. Rufgruppenrechte und Anmeldung
bleiben unverändert. Die bisherige
Telefonie ohne Control v2 unterstützt weiterhin Kennungen wie `empfang-1`.

Die App lädt die Daten regelmäßig neu und eignet sich damit für den laufenden Einsatz im Praxisalltag.

## Originalaufnahmen als Miniplayer

Optional lassen sich die von Kienzlefon/Whisper aufgenommenen WAV-Segmente
unmittelbar in der Vorgangskarte oder Tabellenansicht abspielen: ein Player
je Aufnahme, auch für `medikament-01.wav`, `medikament-02.wav` usw.
Vorname, Nachname, Geburtsdatum, Grund und andere aufgezeichnete Felder
werden nach der vorhandenen `payload._kienzlefon.audio`-Metadatenliste
angezeigt. Der Bereich ist zunächst eingeklappt. Laufende Wiedergabe
wird beim fünfsekündigen App-Refresh nicht zurückgesetzt.

WAV-Beilagen unter `inbox/<vorgang_id>/audio/` werden automatisch angeboten.
**Fertig** lässt die Aufnahmen abspielbar. Beim Verschieben in den Papierkorb
löscht die App die WAVs und archiviert die JSON. Eine optional konfigurierte
Löschfrist gilt für WAV-Beilagen im Vorgangsordner.

[Installationshinweise für WAV-Beilagen und bestehende Ready-Spool-Installationen](docs/RECORDINGS.md)

## Optionale Telefonieübersicht

Im Hamburger-Menü lassen sich **Telefonie** und **T2med-Patientenanbindung**
getrennt einschalten. **Anrufe heute**, **Aktuelle Anrufer** und **Warteschleife**
haben feste Plätze in der Kopfzeile. Fehlende Werte erscheinen als „—“.
Bei aktivierter AI steht deren Zähler im Menü. Mit dem Häkchen neben
**Nebenstellen** bleibt die Liste auch nach dem Neuladen geöffnet.
**Normal** und **ROT** zeigen den bestätigten Stand der Anlage.
Die Administration und die Middleware geben die Schaltmöglichkeiten vor.

Seit **3.8.4** sind die Nebenstellen nach Nummer sortiert. Links steht die Bezeichnung, rechts die vollständige Nummer. Die Hintergrundfarbe zeigt den Zustand an. Grün bedeutet frei, Orange klingelt, Rot belegt und Grau unbekannt, veraltet oder nicht erreichbar. Die Zifferntasten zur Wahl folgen der angezeigten Reihenfolge.

Die lokale Asterisk-Anzeige und die Verbindung zu einer externen T2med-Middleware lassen sich im App-Modul mit `--konfigurieren` einrichten. Die lokale Middleware hat einen eigenen Installer. Beim ersten Öffnen erkennt die App eine eingerichtete Quelle. Eine gespeicherte Auswahl im Hamburger-Menü hat Vorrang. [Installationsanleitung](docs/INSTALLER.md)

Für die manuelle Einrichtung eine Kopie der [Beispielkonfiguration](config/telephony-config.example.php)
unter `/etc/kienzlefon-app/telephony-config.php` oder am PHP-seitig gesetzten
Pfad `KIENZLEFON_TELEPHONY_CONFIG` ablegen. Die App startet mit deaktiviertem
Proxy. Vor der Aktivierung die private Verbindung vom App-Host zur Middleware,
den Dienstschlüssel und die passende Anlagenkennung `pbx_id` einrichten.
Die Schlüsseldatei liegt außerhalb des Webroots, ist für PHP lesbar und hat
Modus `0600`. Der Proxy braucht denselben Web-Zugriffsschutz wie die App.
Die [Übersicht](docs/telefonie-v1/HTTP.md) bleibt auf v1. Die
[Rufgruppenschaltung](docs/APP-UPDATE.md#rufgruppen-ab-399)
verwendet v2.

### Telefonieren und Tastaturbedienung ab 3.9.1

| Taste | Funktion |
|---|---|
| **T** | Nebenstellen auf- oder zuklappen. Bei fixierter Liste nur die Tastenkürzel ein- oder ausschalten. |
| **V** | Telefonbuch öffnen, auch bei aktiver Nebenstellenauswahl. |
| **W** | Wahlfeld öffnen, Rufnummer eingeben und mit Enter bestätigen. |
| **X** | Anrufliste des eigenen Telefons öffnen. Ein Klick auf eine wählbare Kachel ruft die Nummer erneut an. |
| **1–9**, **A**, **B**, **C** … | In der angezeigten Reihenfolge auswählen. T, V, W und X bleiben reserviert. |
| **0** | Zum nächsten Block wechseln. |
| **Esc** | Dialog schließen oder die Tastenauswahl der Nebenstellen verlassen. |

Alle Mitarbeitenden können im gemeinsamen Telefonbuch Kontakte mit einer oder mehreren
Nummern anlegen, bearbeiten und löschen. Die Suche findet Wortteile an jeder Stelle im
Namen. Nach Eingabe von `kie` wählt **4** den vierten Treffer. **Enter** wechselt vom
Suchfeld zur Auswahl per Buchstabe. Bei mehreren Nummern folgt die Nummernauswahl.

Während eines Gesprächs **Vermitteln** wählen und eine Nebenstelle, eine frei eingegebene
Nummer oder einen Telefonbuchkontakt als Ziel festlegen. Je nach Gesprächsstatus ist
direktes Durchstellen oder eine Rücksprache mit anschließender Übergabe oder Rückkehr möglich.

Im Bereich **Neu** führt **Enter** auf der Überschrift zur ersten Karte. Die Pfeiltasten
bewegen den Fokus über ganze Karten, die Leertaste setzt oder entfernt die Markierung.
**Enter** übernimmt die fokussierte Karte in **In Bearbeitung**.

### Einrichtung der Gesprächssteuerung v2

Unter **Benutzer und Telefon → Telefon** eine Nebenstelle anhand von Nummer und
Bezeichnung auswählen und **Speichern** drücken. Zum Abwählen den ersten Eintrag
**Telefon auswählen** speichern. Im freigegebenen Verzeichnismodus stehen auch
neue externe Nebenstellen wie 300 sofort nach dem Abgleich zur Auswahl. Die
hinterlegte Mobilnummer bleibt in Fon. Wer bewusst eine Nummer ins Wahlfeld tippt,
wählt sie nach den üblichen Wahlregeln. Mehrere Benutzer können dasselbe Telefon
verwenden. Die Telefonwahl verändert keine Rufgruppen.

Der App-Server hält die Auswahl in der PHP-Sitzung. Aktualisieren und Wiederverbinden
verwenden die bestätigte Wahl weiter. Nach Sitzungsende oder wenn die Nebenstelle
gelöscht und neu angelegt wurde, muss sie erneut gewählt werden. Ohne persönliche
Webanmeldung gelten alle Tabs derselben Browsersitzung als ein Benutzer. Vor einem
Benutzerwechsel Telefon abwählen oder getrennte Browserprofile verwenden.

Die Übersicht verwendet den Basiszugang. Die App sperrt Telefonaktionen bei Ausfall
oder veraltetem Stand. Nach einer unklaren Wahlantwort prüft sie den ursprünglichen
Auftrag über seine ID. Beim Klick auf einen Patientennamen prüft die Middleware
die Auswahl und den Patiententreffer. T2med muss den zur Nebenstelle passenden
Importordner überwachen. [Einrichtung des Aktenaufrufs](docs/INSTALLER.md#aktenaufruf)

Der Proxy erkennt den Modus über `practice/capabilities`. Er nutzt die Datei
`<token_file>.workplace` und für die separate Rufnummernsuche `<token_file>.lookup`.
Für v2 muss `pbx_id` zur Anlage passen. Im bisherigen Arbeitsplatzmodus bleibt
`KIENZLEFON_WORKPLACE_ID` als Vorgabe erhalten. Bei abweichenden alten Kennungen
ist die Zuordnung in `clients` erforderlich. Die neue Telefonwahl braucht diese
Liste nicht.

**Normal und ROT** verwenden den Dienstzugang der App und die serverseitige
`pbx_id`. Das Dienstrecht `routing` gilt für die Installation. Frühere
Arbeitsplatzlisten, das gewählte Telefon und das GDT-Ziel haben keinen Einfluss.
Der zentrale Schalter, die Rechte je Nebenstelle, Gruppe und Schaltrichtung
sowie der Schutz des letzten Mitglieds bleiben wirksam. Ohne aktuelle
Freigabe über die v2-Schnittstelle bleiben die Haken gesperrt.

Der Proxy speichert Telefonbuch und Anrufliste mit PDO SQLite in `telefonie.sqlite`
im privaten Konfigurationsverzeichnis neben der installierten SMS-Konfigurationsdatei.
Optional verweist `data_dir` auf ein eigenes, für PHP beschreibbares Verzeichnis außerhalb
des Webroots. Die App erfasst Anrufe für höchstens 30 Tage. Im Verzeichnismodus ist die
Anrufliste auf die Anlage, den Benutzer und die aktuelle Telefonwahl beschränkt.
Ein Wechsel beginnt eine neue Liste. Im Altmodus gilt die Liste je Anlage und Nebenstelle. Ältere Einträge werden beim Datenbankzugriff und beim regulären Inbox-Abgleich
bereinigt. Die Middleware liefert den aktuellen Stand und einzelne Ereignisse.
Bei geschlossener App können Anrufe fehlen. Bei sehr kurzen Anrufen kann die Rufnummer fehlen.

## Optionale kienzlefon-t2med-Anbindung

Die folgenden Angaben betreffen die bisherige direkte Anbindung ohne Arbeitsplatz-Proxy.
Die Einstellungen stehen wie bisher im Kopf von `telepraxis-app.php`.
Standardmäßig ist die Anbindung ausgeschaltet. Zum Aktivieren beide Konstanten
anpassen; die Beispieladresse durch die eigene Middleware-Adresse ersetzen:

```php
const TELEPRAXIS_T2MED_ENABLED = true;
const TELEPRAXIS_T2MED_BASE_URL = 'http://middleware.example:8765';
```

Die Basisadresse darf HTTP oder HTTPS verwenden und enthält weder Endpunkt
noch Query-Parameter oder Zugangsdaten. Sie muss vom Browser des Arbeitsplatzes
erreichbar sein. Eine zusätzliche Middleware-Konfiguration in der Oberfläche
ist nicht nötig.

- **Telefonnummer anklicken:** `/waehlen?client_id=<Telefonkennung>&telefon=<Nummer>&sofort=1`.
- Kleiner Knopf **Akte** daneben: `/patient-oeffnen?client_id=<Telefonkennung>&telefon=<Nummer>&auto_close=1`.
- Beide Aktionen sind auch in den Tabellen verfügbar; in Bearbeitung zusätzlich
  bei der übermittelten Telefonnummer, jeweils mit der danebenstehenden Nummer.
- Die Links öffnen einen neuen Tab, damit die App geöffnet bleibt. Beim Aktenaufruf
  bittet `auto_close=1` eine entsprechend aktualisierte Middleware, den Tab
  **nur nach erfolgreicher automatischer GDT-Übergabe** wieder zu schließen.
  Bei mehrdeutigen Treffern oder Fehlern bleibt er für die Auswahl bzw. Diagnose offen.
  Ob `window.close()` funktioniert, hängt von den Browserregeln für neu geöffnete
  Tabs ab; andernfalls kann der Tab manuell geschlossen werden. Sie werden
  ausschließlich durch einen Klick aufgerufen. Internationales `+` wird als
  `%2B` kodiert; Benutzer wird nicht an die Middleware gesendet.
- Bei fehlender Telefonkennung oder ungültiger Konfiguration erscheint ein Hinweis.
  Bei ausgeschalteter Anbindung bleiben die bisherigen `tel:`-Links aktiv und
  der Akte-Knopf entfällt.

Die Integration ordnet einen bereits in der Middleware konfigurierten Client zu;
sie legt dort keine neuen Clients an. Der mitgelieferte Updater übernimmt vorhandene
`TELEPRAXIS_T2MED_*`- und `TELEPRAXIS_USER_MAXLEN`-Einstellungen.

### Datenkompatibilität und Prüfung

Neue Vorgangsänderungen speichern den Bearbeiter in `status_updated_benutzer`
und die Telefonkennung in `status_updated_arbeitsplatz`; Kommentare enthalten `benutzer`
und `workplace`. Alte Kommentare werden nicht umgeschrieben. Das vorhandene
SMS-Queue-Schema bleibt erhalten: Dessen technische Spalte `workplace` enthält
weiterhin den Autor, ab 3.6 also den Benutzer.

```sh
php -l telepraxis-app.php
python3 -m unittest discover -s tests -p 'test_telepraxis_app_v36.py' -v
python3 -m unittest discover -s tests -p 'test_telepraxis_sms_web_queue.py' -v
node tests/test_telepraxis_app_browser.cjs
```

Der Browsertest benötigt Node, Playwright und Chromium (alternativ installiertes
Chrome mit `PLAYWRIGHT_CHANNEL=chrome`). Er arbeitet mit einer temporären Site
und synthetischen Daten; Middleware-Aufrufe werden blockiert. Er prüft
Teil-Bookmarks, Benutzerzuordnung, Linkparameter, lokale Speicherung, Polling,
Tabellen und die Kopfzeile bei verschiedenen Bildschirmbreiten.

## Wichtige Funktionen

- Einlesen von JSON-Dateien aus `./inbox`
- Statuswechsel: **Neu**, **In Bearbeitung**, **Abgeschlossen**
- Markierung **Dringend**
- Soft-Delete in den Papierkorb
- Admin-Funktionen für **Wiederherstellen** und **endgültiges Löschen**
- Polling-Aktualisierung alle 5 Sekunden
- Benachrichtigungston bei neuen Vorgängen und weiteren eingegangenen SMS
- Klick auf den Namen kopiert `Nachname, Vorname JJJJ`
- Klick auf das Geburtsdatum kopiert das Geburtsdatum
- Gesprächszusammenfassung in Bearbeitung ein- und ausklappbar
- Geöffnete Zusammenfassungen bleiben trotz Refresh erhalten
- Telefonnummern sind direkt anklickbar
- Übermittelte Telefonnummer wird zusätzlich angezeigt
- SMS-Button in **In Bearbeitung**, nur bei vorhandener Rückrufnummer
- SMS-Versand direkt oder über eine persistente Queue; Versandstatus erscheint im Kommentarverlauf
- SMS-Empfang über einen eigenständigen Worker mit dauerhafter Sicherung und Routerbereinigung
- Weitere SMS derselben Nummer im zuletzt angelegten offenen Vorgang, blau markiert und chronologisch unter Kommentare
- Automatische Bestätigung nur für die erste SMS je Vorgang; keine automatischen Antworten an Kurznummern oder ins Ausland
- Lokale Speicherung von Telefonkennung, Ton, Sichtbarkeit von Abgeschlossen und Papierkorb
- **Kontaktformular mit kanalbezogenem Endpunkt**

<img src="Screenshot 2026-04-01 at 09-03-13 Telepraxis Kontakt.png" alt="drawing" width="600"/>



## Unterstützte Inhalte

Die App unterstützt die aktuell besprochenen Request-Typen des Telefonassistenten, darunter insbesondere:

- Rückruf
- Sonstiges
- Rezeptbestellung
- Überweisung
- Fallback-Typen mit reduzierten Angaben
- zusätzlicher dringender Fallback `sonstiges_dringend_fehlleitung`

## Technische Hinweise

- Hauptdatei: `telepraxis-app.php`
- SMS-Funktionsdatei: `telepraxis-sms.php`
- SMS-Konfiguration: `sms-config.php`
- Zeitzone: `Europe/Berlin`
- Standard-Polling: `5000 ms`
- Admin-Passwörter werden vom Zielserver-Installer erzeugt oder manuell gesetzt
- SMS-Credentials liegen auf dem Zielsystem außerhalb des Webroots unter `/srv/telepraxis/<ziel-benutzer>/config/sms-credentials.json`

## Kurzablauf

1. `telepraxis-app.php` im Webroot ablegen, bei SMS zusätzlich `telepraxis-sms.php` und `sms-config.php`
2. Unterhalb davon ein Verzeichnis `inbox` mit den JSON-Dateien bereitstellen
3. App im Browser öffnen
4. Benutzer und Telefon eintragen
5. Vorgänge bearbeiten, abschließen, löschen oder bei vorhandener Rückrufnummer SMS senden

## Bestehende App aktualisieren

Für den Standardaufbau ab Paket 3.9.2 ermittelt `sudo bash kienzlefon-app-installieren.sh --status`
den Bestand. `sudo bash kienzlefon-app-installieren.sh --update` übernimmt alle installierten
Rollen ohne Rollenargumente. [Sicherung und Wiederanlauf](docs/APP-UPDATE.md)

Für bestehende Zielsysteme gibt es `kienzlefon-app-update-v1.0.sh`. Der Updater
aktualisiert die App und ihre SMS-Bibliotheken, übernimmt die vorhandenen
Konfigurationskonstanten und sichert die bisherigen Programmdateien außerhalb
des Webroots. Vorgänge, SMS-Konfigurationsdateien, Schlüssel und Fetch-Dienst
bleiben erhalten. Ein vorhandener separater SMS-Worker kann gemeinsam mit
seinen Bibliotheken aktualisiert werden.

Webapp, Telefonie-PHP, Browsermodul und Schema werden gemeinsam aktualisiert.
Bei vorhandenem Worker installiert der Updater auch Journal, Empfangsspeicher und
Empfangsmodul aus demselben Stand, bevor er den Worker wieder startet.

Aus einem vollständigen lokalen Quellverzeichnis auf dem Zielsystem zunächst
prüfen, anschließend das Update starten:

```sh
sudo bash kienzlefon-app-update-v1.0.sh --source-dir "$PWD" --check
sudo bash kienzlefon-app-update-v1.0.sh --source-dir "$PWD"
```

Im entpackten App-Paket verwendet der Updater dessen mitgelieferte Dateien automatisch.
Mit `--ref` lässt sich ein veröffentlichter Stand aus GitHub wählen.
Details zu Diensten, Sicherungen und Grenzen stehen in
[App aktualisieren](docs/APP-UPDATE.md).

## Kommentarfunktion

<img src="Screenshot 2026-04-02 at 14-37-32 telepraxis-app v2.6.png" alt="drawing" width="800"/>



## Sicherheit

- OTP wird durch `kontakt-<ssh-benutzer>.php` generiert, ist 24 Stunden gültig und kann nur einmal verwendet werden
- Webformular-Requests verwenden `id == "web-formular"`, OTP und Rate-Limit
- Webformular-Rate-Limit: maximal 20 Requests je IP in 10 Minuten
<pre>
apt-get update
apt-get install -y php-sqlite3
systemctl restart php8.2-fpm  # PHP-Version ggf. anpassen
</pre>
- IONOS kontaktiert per
<pre>
IONOS Tool Header (statisch):

Name: X-TP-Token
Value: der Wert aus $IONOS_PSK (nachdem du CHANGE_ME... ersetzt hast)
</pre>

# kienzlefon app – verschlüsselter JSON-Transport

## Systemaufbau

Das System besteht aus zwei Seiten:

### 1. Quellserver
Auf dem Quellserver bekommt jeder Abrufkanal einen eigenen SSH-Benutzer. Für Kienzlefon mit Verschlüsseler genügt der reine SSH-Kanal. Wer im Modulmenü zusätzlich Formularempfang auswählt, erhält eine eigene Empfangsdatei nach dem Schema `telepraxis-receive-<ssh-benutzer>.php`.
Diese Datei nimmt JSON per HTTP-POST entgegen.
Die Daten werden **nicht im Klartext gespeichert**, sondern direkt in PHP mit einem fest eingebetteten **Public Key** verschlüsselt und als Datei im kanalbezogenen Inbox-Verzeichnis abgelegt.

Beispiel:
- SSH-Benutzer: `CHANNEL` (durch den eigenen Kanalnamen ersetzen)
- PHP-Datei: `/var/www/html/telepraxis-receive-CHANNEL.php`
- HTTPS-Endpoint: `https://###servername###/telepraxis-receive-CHANNEL.php`
- Kontaktformular: `/var/www/html/kontakt-CHANNEL.php`
- Kontakt-URL: `https://###servername###/kontakt-CHANNEL.php`
- Ablage: `/srv/telepraxis/CHANNEL/inbox/*.json.enc`
- OTP/State: `/srv/telepraxis/state/CHANNEL/otp.sqlite`

### 2. Zielsystem
Bei lokaler Direktablage schreibt Kienzlefon JSON und WAV direkt in die App-Inbox. Bei der Installation mit Abholer besitzt das Zielsystem den zugehörigen **Private Key**.
Das Fetch-Skript holt die verschlüsselten Dateien regelmäßig per **SCP/SSH** vom Server, entschlüsselt sie lokal und legt daraus wieder normale JSON-Dateien ab.

Beispiel:
- geholt von: `<ssh-benutzer>@#servername#:/srv/telepraxis/<ssh-benutzer>/inbox/`
- lokal entschlüsselt nach: `/srv/telepraxis/<ziel-benutzer>/inbox/`

## Sicherheitskonzept

Es werden **zwei getrennte Schlüsselarten** verwendet:

### Inhaltsverschlüsselung
- **Public Key** liegt im PHP-Script
- **Private Key** liegt nur auf dem Zielsystem

Damit können die Dateien bereits auf dem Quellserver nur verschlüsselt gespeichert werden.

### Transport / Zugriff
Zusätzlich kann für SCP/SSH ein **separater SSH-Key** verwendet werden.  
Dieser dient nur zum Holen und Löschen der Dateien, nicht zur Entschlüsselung des Inhalts.

## Dateiformat

Die gespeicherte Datei ist ein JSON-Wrapper mit verschlüsseltem Inhalt, z. B. mit diesen Feldern:

- `cipher`
- `ek`
- `iv`
- `ct`
- `sha256`

Der eigentliche Nutzinhalt steckt verschlüsselt in `ct`.

## Ablauf

1. Client sendet JSON an PHP
2. PHP validiert den Request
3. PHP erzeugt einen Datensatz mit Metadaten
4. PHP verschlüsselt den Datensatz direkt mit dem Public Key
5. PHP speichert eine Datei `*.json.enc`
6. Zielsystem holt die Datei per SCP
7. Zielsystem entschlüsselt lokal mit dem Private Key
8. Zielsystem prüft Hash und JSON-Gültigkeit
9. Zielsystem schreibt die entschlüsselte JSON-Datei atomisch
10. Danach wird die verschlüsselte Datei lokal und auf dem Server gelöscht

## Funktionen des Fetch-Scripts

Der Abholer verarbeitet auf demselben SSH-Kanal `*.json.enc` v1 und
`*.kienzlepaket`. Für Pakete prüft er JWE, ZIP, Vorgangs-ID und WAV-Zuordnung
lokal mit dem privaten Empfängerschlüssel. Die JSON wird sichtbar, sobald
alle zugehörigen WAVs dauerhaft unter `inbox/<vorgang_id>/audio/` liegen.
Paket und Ersatz-JSON werden mit Dateiname und SHA-256 der verschlüsselten
Lieferdatei quittiert. Kienzlefon bereinigt diese Lieferungen anhand der
Quittungen. Für bisherige JSON-only-Lieferungen gilt die konfigurierte
Löschung nach erfolgreichem Abruf. [Audiovertrag](docs/vorgang-v1/AUDIO.md)

Das Shell-Script kann:

- Server, Benutzer, Pfade und Ports im Header konfigurieren
- optional einen eigenen SSH-Key verwenden
- verschlüsselte Dateien per SCP holen
- lokal entschlüsseln
- SHA-256 prüfen
- JSON validieren
- erst nach erfolgreicher Verarbeitung löschen
- einmalig oder im Polling-Betrieb laufen, z. B. alle 5 Sekunden

## Ziel des Aufbaus

Das Ziel ist, dass sensible JSON-Daten:

- **auf dem Quellserver nicht im Klartext liegen**
- **nur auf dem Zielsystem entschlüsselt werden**
- **nach erfolgreicher Verarbeitung automatisch entfernt werden**


# Installer-Ablauf

Für den gemeinsamen Installer die Komponente im Projektordner `ionos` packen.

```bash
bash scripts/pack.sh --output /absoluter/pfad/kienzlefon-app-4.1.1.tar.gz
```

Die Aufrufe für Schlüsselvorbereitung vor dem Fon-Setup, Zielinstallation, Quellkanal und Update stehen in der [Anleitung für den gemeinsamen Installer](docs/INSTALLER.md).

Die interaktiven Einzelaufrufe sind weiterhin verfügbar.

<pre>
# Quellserver-Webbasis bei Formularempfang:
chmod +x quellserver-vorbereiten-nginx-v1.2.sh
./quellserver-vorbereiten-nginx-v1.2.sh

# Zielsystem pro Benutzer:
chmod +x zielserver-vorbereiten-v1.8.sh
./zielserver-vorbereiten-v1.8.sh

# Quellserver-Abrufkanal pro SSH-Benutzer:
chmod +x quellserver-benutzer-erzeugen-v1.8.sh
./quellserver-benutzer-erzeugen-v1.8.sh
</pre>


# ionos-rezepte für die API

- bitte einzeln einkopieren

### rezeptbestellung

```json
{
  "name": "rezeptbestellung",
  "description": "IMMER verwenden wenn ein Anrufer ein Rezept bestellen möchte. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückfragen (notwendig, ggf. bestätigen/erfragen)" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." },
      "vorname": { "type": "string", "description": "Vorname" },
      "nachname": { "type": "string", "description": "Nachname" },
      "geburtsdatum": { "type": "string", "description": "Geburtsdatum" },
      "medikamente": { "type": "string", "description": "Alle gewünschten Medikamente als Freitext (gern mit Stärke), mehrere möglich" }
    },
    "required": ["id", "telefon", "zusammenfassung", "vorname", "nachname", "geburtsdatum", "medikamente"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"rezeptbestellung\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\",\"vorname\":\"{{ vorname }}\",\"nachname\":\"{{ nachname }}\",\"geburtsdatum\":\"{{ geburtsdatum }}\",\"medikamente\":\"{{ medikamente }}\"}"
    }
  }
}
```

### ueb_req

```json
{
  "name": "ueb_req",
  "description": "IMMER verwenden wenn ein Anrufer eine Überweisung anfragt. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Erfasse außerdem Vorname, Nachname, Geburtsdatum, gewünschte Fachrichtung, Grund und eine Zusammenfassung des Gesprächs.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückfragen (notwendig, ggf. bestätigen/erfragen)" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." },
      "vorname": { "type": "string", "description": "Vorname" },
      "nachname": { "type": "string", "description": "Nachname" },
      "geburtsdatum": { "type": "string", "description": "Geburtsdatum" },
      "fachrichtung": { "type": "string", "description": "Gewünschte Fachrichtung" },
      "grund": { "type": "string", "description": "Kurzer Grund für die Überweisung" }
    },
    "required": ["id", "telefon", "zusammenfassung", "vorname", "nachname", "geburtsdatum", "fachrichtung", "grund"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"ueb_req\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\",\"vorname\":\"{{ vorname }}\",\"nachname\":\"{{ nachname }}\",\"geburtsdatum\":\"{{ geburtsdatum }}\",\"fachrichtung\":\"{{ fachrichtung }}\",\"grund\":\"{{ grund }}\"}"
    }
  }
}
```

### rueckruf_min

```json
{
  "name": "rueckruf_min",
  "description": "IMMER verwenden wenn ein Anrufer um Rückruf bittet und nur die Basisdaten erfasst werden sollen. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückruf (notwendig)" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." }
    },
    "required": ["id", "telefon", "zusammenfassung"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"rueckruf_min\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\"}"
    }
  }
}
```

### rueckruf_tel_grund

```json
{
  "name": "rueckruf_tel_grund",
  "description": "IMMER verwenden wenn ein Anrufer um Rückruf bittet und zusätzlich einen Grund nennt. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückruf (notwendig)" },
      "grund": { "type": "string", "description": "Kurzer Grund für den Rückruf" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." }
    },
    "required": ["id", "telefon", "grund", "zusammenfassung"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"rueckruf_tel_grund\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"grund\":\"{{ grund }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\"}"
    }
  }
}
```

### rueckruf_details

```json
{
  "name": "rueckruf_details",
  "description": "IMMER verwenden wenn ein Anrufer um Rückruf bittet und vollständige Patientendaten genannt werden. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückruf (notwendig)" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." },
      "vorname": { "type": "string", "description": "Vorname" },
      "nachname": { "type": "string", "description": "Nachname" },
      "geburtsdatum": { "type": "string", "description": "Geburtsdatum" },
      "grund": { "type": "string", "description": "Kurzer Grund für den Rückruf" }
    },
    "required": ["id", "telefon", "zusammenfassung", "vorname", "nachname", "geburtsdatum", "grund"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"rueckruf_details\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\",\"vorname\":\"{{ vorname }}\",\"nachname\":\"{{ nachname }}\",\"geburtsdatum\":\"{{ geburtsdatum }}\",\"grund\":\"{{ grund }}\"}"
    }
  }
}
```

### sonstiges

```json
{
  "name": "sonstiges",
  "description": "IMMER verwenden wenn das Anliegen nicht Rezept, Rückruf oder Überweisung ist. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückfragen (notwendig)" },
      "anliegen": { "type": "string", "description": "Freitext: worum geht es?" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." }
    },
    "required": ["id", "telefon", "anliegen", "zusammenfassung"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"sonstiges\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"anliegen\":\"{{ anliegen }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\"}"
    }
  }
}
```

### fallback_name_tel_grund

```json
{
  "name": "fallback_name_tel_grund",
  "description": "IMMER verwenden wenn ein Sonderfall/Problem gemeldet werden muss (z. B. nicht erfolgreich durchgestellter dringender Anruf) und nur Name/Telefon/Grund vorliegen. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückfragen (notwendig)" },
      "name": { "type": "string", "description": "Name der Person (Freitext, z. B. 'Nachname, Vorname')" },
      "grund": { "type": "string", "description": "Kurzer Grund / was ist passiert" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." }
    },
    "required": ["id", "telefon", "name", "grund", "zusammenfassung"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"fallback_name_tel_grund\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"name\":\"{{ name }}\",\"grund\":\"{{ grund }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\"}"
    }
  }
}
```

### fallback_vn_nn_grund

```json
{
  "name": "fallback_vn_nn_grund",
  "description": "IMMER verwenden wenn ein Sonderfall/Problem gemeldet werden muss (z. B. nicht erfolgreich durchgestellter dringender Anruf) und Vorname/Nachname/Grund vorliegen. Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Das Feld telefon mit der ggf. zusätzlich genannten Rückrufnummer befüllen (telefon ist notwendig). Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "telefon": { "type": "string", "description": "Vom Anrufer genannte Telefonnummer für Rückfragen (notwendig)" },
      "vorname": { "type": "string", "description": "Vorname" },
      "nachname": { "type": "string", "description": "Nachname" },
      "grund": { "type": "string", "description": "Kurzer Grund / was ist passiert" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." }
    },
    "required": ["id", "telefon", "vorname", "nachname", "grund", "zusammenfassung"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"fallback_vn_nn_grund\",\"id\":\"{{ id }}\",\"telefon\":\"{{ telefon }}\",\"vorname\":\"{{ vorname }}\",\"nachname\":\"{{ nachname }}\",\"grund\":\"{{ grund }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\"}"
    }
  }
}
```

### fallback_id_zusammenfassung

```json
{
  "name": "fallback_id_zusammenfassung",
  "description": "IMMER verwenden wenn sonst nichts sicher erfasst werden konnte (z. B. Gespräch abgebrochen, dringender Anruf nicht durchgestellt, unklare Lage). Das Feld id IMMER mit der übermittelten Anrufernummer/Caller-ID befüllen. Zusätzlich eine Zusammenfassung des Gesprächs mitschicken.",
  "parameters": {
    "type": "object",
    "properties": {
      "id": { "type": "string", "description": "Übermittelte Anrufernummer/Caller-ID (IMMER damit befüllen)" },
      "zusammenfassung": { "type": "string", "description": "Zusammenfassung des Gesprächs: bei übersichtlichen Fällen 1–3 Sätze, bei komplexeren Fällen bis zu 5 Sätze. Nur genannte Fakten (keine Ergänzungen/Annahmen)." }
    },
    "required": ["id", "zusammenfassung"]
  },
  "request": {
    "method": "POST",
    "url": "https://###servername###/telepraxis-receive-###ssh-benutzer###.php",
    "headers": [
      { "name": "Content-Type", "value": "application/json" },
      { "name": "X-TP-Token", "value": "###CHANGE_ME_LONG_RANDOM_SECRET###" }
    ],
    "queryString": [],
    "postData": {
      "mimeType": "application/json",
      "text": "{\"typ\":\"fallback_id_zusammenfassung\",\"id\":\"{{ id }}\",\"zusammenfassung\":\"{{ zusammenfassung }}\"}"
    }
  }
}
```

## SMS-Anbindung

Das IONOS-Repository ist künftig maßgeblich für die SMS-Funktionen. Die reguläre
App unterstützt die persistente Queue als dritten aktiven Versandweg neben
FRITZ!Box und seven.io. Sie wird in `sms-config.php` ausgewählt; der unabhängige
Worker erledigt Versand und Bereinigung.

Der Empfang ist implementiert und auf einer FRITZ!Box 6850 LTE mit FRITZ!OS 8.25
geprüft. Vollständige SMS werden vor der Routerbereinigung dauerhaft lokal
gesichert und in die Ziel-Inbox übernommen. Bei mehreren offenen Vorgängen
derselben Nummer entscheidet der jüngste Anlagezeitpunkt; **Neu** und **In
Bearbeitung** sind zulässig, abgeschlossene und gelöschte Vorgänge nicht.
Weitere SMS erscheinen als blaue Kommentare mit Empfangszeit und Absender.

Die konfigurierte Bestätigungsliste wird nur bei der ersten SMS je Vorgang
eingereiht und nur an vollständige deutsche Nummern. Weitere SMS lösen den
gewohnten Benachrichtigungston aus, ohne erneute Bestätigung. Bereits bekannte
SMS und der erste Seitenabruf bleiben stumm; die Ton-Einstellung gilt weiterhin.

Antworttexte stehen in `sms-config.php` unter **„Vorbereitete Auto-Reply-SMS
(eine SMS pro Zeile)“**. Nach dem Speichern den SMS-Worker neu starten.
Bei FRITZ!Box maximal 70 UTF-16-Codeeinheiten je ausgehender SMS; ein leeres Feld
deaktiviert automatische Antworten. Bereits gespeicherte Antwortentscheidungen
werden dadurch nicht nachträglich geändert.

- [Einrichtung und Grenzen der SMS-Queue](docs/SMS-QUEUE.md)
- [SMS-Empfang, Vorgangszuordnung und Wiederanlauf](docs/SMS-EMPFANG.md)
- [Repository-Zuordnung und Übergabe](docs/SMS-REPOSITORIES.md)
- [Übergabe für die weitere SMS-Entwicklung](docs/SMS-UEBERGABE-2026-09-29.md)

Die getestete FRITZ!OS-Version liefert lange SMS bereits zusammengesetzt.
Unbekannte Segment- oder Listenformate werden nicht geraten: Sie bleiben zur
Prüfung zurückgehalten. Andere Geräte/Firmwarestände müssen gesondert geprüft werden.

## Entwicklung prüfen

Mit PHP CLI, Python 3 und Node.js im `PATH`:

```sh
python3 -B -m unittest discover -s tests
php -l telepraxis-app.php
bash -n kienzlefon-app-installieren.sh
bash -n zielserver-vorbereiten-v1.8.sh
bash -n kienzlefon-app-update-v1.0.sh
git diff --check
```

Die Tests verwenden temporäre Daten und lokale HTTP-Simulationen ohne echten
SMS-Versand. Prüfstand vom 29.09.2026: **170 Tests bestanden**, davon 146 für
SMS/App/Konfiguration und 24 für den Updater.
