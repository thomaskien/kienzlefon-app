# Changelog der kienzlefon app

## [4.1.1](https://github.com/thomaskien/kienzlefon-app/releases/tag/v4.1.1) · 23. Dezember 2026

Dieses Release enthält alle Änderungen seit 4.0.1.

### 4.1.1 · Nebenstellen dauerhaft anzeigen

Mit dem Häkchen neben **Nebenstellen** bleibt die Liste geöffnet. Der Browser
merkt sich die Einstellung. Bei fixierter Liste schaltet **T** nur die
Tastenkürzel ein und aus.

### 4.1.0 · Mehrere Anrufe zur selben Rückrufnummer

- Die Übersicht fasst offene Anrufe mit derselben Rückrufnummer zusammen.
  Sie zeigt die Anzahl der Anrufe und markiert die Gruppe als dringend,
  sobald ein Anruf dringend ist. Bei unterschiedlichen Namen oder Geburtsdaten
  erscheint ein Hinweis. Die Anrufer-ID allein genügt für die Gruppierung nicht.
- Unter **In Bearbeitung** stehen die Anrufe in der Reihenfolge ihres Eingangs.
  Neue Nachrichten sind hervorgehoben und lassen sich mit **Gesehen** bestätigen.
- Alle Anrufe einer Gruppe lassen sich gemeinsam öffnen, zurücksetzen, drucken
  und kopieren. Jeder Anruf behält seine eigene Datei. Namen, Teilanliegen,
  Kommentare, SMS, Dringlichkeit und Abschluss bleiben je Anruf getrennt.

### 4.0.4 · Benutzer bei Telefon-Lesezeichen beibehalten

Ein Lesezeichen mit `arbeitsplatz` ohne `benutzer` behält den aktuellen Benutzer
bei. Ein per Link vorgegebener Name hat im selben Tab Vorrang, bis die Angaben
gespeichert werden oder die App ohne Vorgaben geöffnet wird.

### 4.0.3 · Kommentare in der Übersicht

Karten und Tabellen zeigen alle gespeicherten Kommentare zu Vorgängen in
Bearbeitung. Auch nach **Zurücksetzen**, **Fertig** und **Wiederherstellen**
bleiben die Kommentare in der jeweiligen Übersicht sichtbar.

### 4.0.2 · Rufnummern, Kopfzeile und Sortierung

- Rufnummern haben eine Kopiertaste und einen Hinweis zum Anrufen.
  Beim Eintragen oder Wechseln des Benutzers bleibt das gewählte Telefon erhalten.
- **Aktuelle Anrufer** und **Warteschleife** haben feste Plätze in der Kopfzeile.
  **Anrufe heute** ist farblich abgestuft. Fehlt der Benutzer oder das Telefon,
  warnt die App mit einer orangefarbenen Leiste.
- **Dringend** zählt nur offene Vorgänge. In der mittleren Spalte erscheinen
  dringende Vorgänge zuerst, dann neue und zuletzt die übrigen in Bearbeitung.

[Installationspaket](https://github.com/thomaskien/kienzlefon-app/releases/download/v4.1.1/kienzlefon-app-4.1.1.tar.gz) · [SHA-256-Prüfsumme](https://github.com/thomaskien/kienzlefon-app/releases/download/v4.1.1/kienzlefon-app-4.1.1.tar.gz.sha256) · [Änderungen seit 4.0.1](https://github.com/thomaskien/kienzlefon-app/compare/v4.0.1...v4.1.1)

## [4.0.1](https://github.com/thomaskien/kienzlefon-app/releases/tag/v4.0.1) · 16. Dezember 2026

### SMS-Dienst nach dem Update aktivieren

**Ein Update allein startet keinen fehlenden oder gestoppten SMS-Dienst.**

1. Im Universalinstaller **2 – Einzelne Komponenten aktualisieren** wählen
   und die Kienzlefon-App auf **4.0.1** aktualisieren.
2. In der SMS-Konfiguration der App den Zustellweg **FRITZ!Box** oder
   **seven.io** prüfen. Bereits gespeicherte Zugangsdaten bleiben erhalten.
3. **4 – Bestehende Komponente konfigurieren → Kienzlefon-App →
   6 – SMS-Dienst einrichten und konfigurieren → 1 – Einrichten und aktivieren**
   wählen.

**Wartende SMS werden nach Bestätigung mit `j` verschickt.** Vorher prüfen,
ob sie inzwischen direkt gesendet wurden. `Enter` oder `n` bricht den Start ab.
Mit **6 → 4** lässt sich der Dienst ohne Start einrichten. **6 → 3** zeigt
den Status ohne Testversand.

### Änderungen

- Unter **Komponente konfigurieren → Kienzlefon-App → 6** lässt sich der
  SMS-Dienst einrichten, starten, prüfen und deaktivieren.
- Der Installer verwendet die bestehende SMS-Konfiguration, richtet das
  Dienstkonto ein und initialisiert die gemeinsame Queue. Vorhandene
  Aufträge und ihre Kennungen bleiben erhalten.
- Vor dem Start zeigt der Installer die Anzahl wartender SMS an und holt
  bei offenen Aufträgen eine Bestätigung ein. Die Einrichtung ohne Start
  ist separat möglich. Erst nach einer aktuellen Bereitschaftsmeldung
  aktiviert der Installer den Autostart und stellt auf Queue-Versand um.

[Installationspaket](https://github.com/thomaskien/kienzlefon-app/releases/download/v4.0.1/kienzlefon-app-4.0.1.tar.gz) · [SHA-256-Prüfsumme](https://github.com/thomaskien/kienzlefon-app/releases/download/v4.0.1/kienzlefon-app-4.0.1.tar.gz.sha256) · [Einrichtung des SMS-Dienstes](docs/INSTALLER.md#sms-dienst-einrichten) · [Änderungen seit 4.0.0](https://github.com/thomaskien/kienzlefon-app/compare/v4.0.0...v4.0.1)

## [4.0.0](https://github.com/thomaskien/kienzlefon-app/releases/tag/v4.0.0) · 16. Dezember 2026

### Gemeinsame SMS-Vorlagen und SMS-API

- In Karten unter **In Bearbeitung** können alle Benutzer SMS-Vorlagen
  auswählen, speichern, bearbeiten und nach einer Rückfrage löschen.
  Der Zähler berücksichtigt die Zeichengrenze des Versandwegs.
- Die [SMS-API 1](docs/SMS-API-1.md) stellt dieselben Vorlagen und die
  vorhandene Versandqueue im geschützten Praxisnetz ohne zusätzliche
  Anmeldung bereit. Die Basis-URL der App genügt für Kienzlesms.
- Externe Aufträge erhalten eine eindeutige Kennung. Gleiche Anfragen
  erzeugen keinen zweiten Auftrag. Erst die bestätigte Annahme durch den
  Versanddienst liefert den Zeitpunkt für den Akteneintrag.
- Der Worker meldet seine Bereitschaft und hält bei der FRITZ!Box mindestens
  300 ms Abstand zwischen Sendeversuchen. Widersprüchliche Antworten oder
  Testantworten von seven.io gelten als unbestätigt.
- Neuinstallation und Update berücksichtigen die SMS-API. Modulschnittstelle 1
  und die vorhandene SMS-Konfiguration bleiben erhalten.

**Hinweis zum Update**

Die App und den vorhandenen SMS-Worker gemeinsam aktualisieren. Die API hat
keine eigene Anmeldung. Den Zugriff auf App und API auf das geschützte
Praxisnetz begrenzen. Mit `info` lässt sich die Versandbereitschaft ohne
Test-SMS prüfen.

[Installationspaket](https://github.com/thomaskien/kienzlefon-app/releases/download/v4.0.0/kienzlefon-app-4.0.0.tar.gz) · [SHA-256-Prüfsumme](https://github.com/thomaskien/kienzlefon-app/releases/download/v4.0.0/kienzlefon-app-4.0.0.tar.gz.sha256) · [Update-Anleitung](docs/APP-UPDATE.md) · [Änderungen seit 3.9.10](https://github.com/thomaskien/kienzlefon-app/compare/v3.9.10...v4.0.0)

## [3.9.10](https://github.com/thomaskien/kienzlefon-app/releases/tag/v3.9.10) · 16. Dezember 2026

### Aktenaufruf über die gewählte Nebenstelle

- Ein Klick auf den Patientennamen verwendet jetzt das unter **Telefon**
  bestätigte Ziel. Damit funktioniert der Aktenaufruf im Verzeichnismodus
  auch ohne eine separate GDT-Zuordnung im Webserver.
- Die Middleware legt einen fehlenden Unterordner beim ersten gültigen
  Aktenaufruf an. Für die externe Nebenstelle 300 lautet der Standardpfad in
  der Freigabe `300/AUFRUFi.gdt`. Allein die Telefonwahl erzeugt keine Datei.
- Nach einem Telefonwechsel werden veraltete Aufrufe abgewiesen. Die App
  bestätigt die Übergabe erst, wenn die Middleware die passende Nebenstelle
  und Auftragsnummer zurückmeldet.

Zuerst die [T2med-Middleware 1.8.3](https://github.com/thomaskien/kienzlefon-t2med/releases/tag/v1.8.3)
und dann die App aktualisieren. T2med muss den nummerierten Ordner der
gewählten Nebenstelle überwachen. Die Einstellungen des eigenständigen
Anrufmonitors bleiben erhalten.

[Installationspaket](https://github.com/thomaskien/kienzlefon-app/releases/download/v3.9.10/kienzlefon-app-3.9.10.tar.gz) · [SHA-256-Prüfsumme](https://github.com/thomaskien/kienzlefon-app/releases/download/v3.9.10/kienzlefon-app-3.9.10.tar.gz.sha256) · [Update-Anleitung](docs/APP-UPDATE.md) · [Änderungen seit 3.9.9](https://github.com/thomaskien/kienzlefon-app/compare/v3.9.9...v3.9.10)

## [3.9.9](https://github.com/thomaskien/kienzlefon-app/releases/tag/v3.9.9) · 15. Dezember 2026

### Rufgruppen ohne Arbeitsplatzbindung

- Alle angemeldeten App-Nutzer können **Normal** und **ROT** im Rahmen des
  Dienstrechts `routing` für die Installation schalten. Frühere Arbeitsplatzlisten
  schränken dieses Recht nicht mehr ein. Die Telefonwahl und der GDT-Aktenaufruf
  bleiben unabhängig.
- Der zentrale Schalter, die Rechte je Nebenstelle, Gruppe und Schaltrichtung
  sowie der Schutz des letzten Mitglieds bleiben wirksam.
- Bei einer verlorenen Antwort fragt die App das Ergebnis über die
  Auftragsnummer ab. Fehlt diese, liest sie den aktuellen Gruppenstand neu.
  Sie sendet den Schaltauftrag nur einmal.

### GDT und Kartenansicht

- Sind App und T2med-Middleware auf demselben Server installiert, prüft der
  App-Installer die GDT-Verzeichnisse und die Samba-Freigabe bei Installation,
  Update und Konfiguration. Er ergänzt fehlende Ordner, die Freigabedatei
  und deren Einbindung in Samba.
- **Hinweis für die Administration** — Die T2med-Freigabe erlaubt schreibenden
  Gastzugriff. Auch nach einem früheren `--skip-samba` richtet der App-Installer
  sie auf dem gemeinsamen Server ein. Den SMB-Zugang auf das Praxisnetz begrenzen.
  [Details zur GDT-Freigabe](docs/INSTALLER.md#gdt-freigabe-bei-lokaler-t2med-middleware)
- In **Abgeschlossen** wächst jede Karte mit ihrem Inhalt. Auch bei langen
  Listen bleiben Aufnahmen und Schaltflächen sichtbar.

### Installation und Update

Für die neue Rufgruppenschaltung zuerst Kienzlefon 3.2.3, dann die
T2med-Middleware 1.8.2 und zuletzt die App 3.9.9 aktualisieren. Die bestehende
Kopplung bleibt erhalten. Das Paket verwendet Modulschnittstelle 1 und wurde
mit den Universalinstallern 1.13 und 1.14 geprüft.

[Installationspaket](https://github.com/thomaskien/kienzlefon-app/releases/download/v3.9.9/kienzlefon-app-3.9.9.tar.gz) · [SHA-256-Prüfsumme](https://github.com/thomaskien/kienzlefon-app/releases/download/v3.9.9/kienzlefon-app-3.9.9.tar.gz.sha256) · [Update-Anleitung](docs/APP-UPDATE.md) · [Änderungen seit 3.9.8](https://github.com/thomaskien/kienzlefon-app/compare/v3.9.8...v3.9.9)

## [3.9.8](https://github.com/thomaskien/kienzlefon-app/releases/tag/v3.9.8) · 15. Dezember 2026

### Lesezeichen für das eigene Telefon

- **Bookmark-Link** übernimmt die Auswahl aus dem Menü. Ein Lesezeichen kann
  Benutzer und Telefon gemeinsam enthalten, etwa
  `telepraxis-app.php?benutzer=TK&arbeitsplatz=300`. Auch ein einzelnes Feld genügt.
- Beim Öffnen prüft die App die gewünschte Nebenstelle im aktuellen Verzeichnis.
  Die Middleware bestätigt den Wechsel. Ist das Telefon bereits ausgewählt,
  bleibt die Sitzung beim Neuladen erhalten. Es wird kein Anruf ausgelöst.
- Ist die gewünschte Nebenstelle entfallen oder wird die Auswahl abgelehnt,
  bleiben Wählaktionen gesperrt, bis ein gültiges Telefon gewählt wurde.
  Die hinterlegte Mobilnummer und die Sitzungsdaten bleiben aus dem Link heraus.
- Lesezeichen ohne Telefonnummer lassen sich nach dem Update über
  **Bookmark-Link** neu erstellen.

### Installation und Update

Das Paket `kienzlefon-app-3.9.8.tar.gz` unterstützt den Universalinstaller
ab 1.13 mit Modulschnittstelle 1. Die persönliche Telefonwahl aus dem Verzeichnis
setzt Kienzlefon 3.2 und T2med-Middleware 1.8 mit eingerichtetem Verzeichnismodus
voraus. Die [Installationsanleitung](docs/INSTALLER.md#telefonwahl-ab-395)
beschreibt die Freigabe und die [Update-Anleitung](docs/APP-UPDATE.md)
die Schritte für bestehende Installationen.

### Weitere Änderungen seit [3.8.4](https://github.com/thomaskien/kienzlefon-app/releases/tag/v3.8.4)

Die folgenden Zwischenstände sind im Release 3.9.8 enthalten.

| Version | Änderungen |
| --- | --- |
| 3.9.7 | Der Installer erzeugt bei Bedarf einen SSH-Schlüssel für den Abholer, zeigt die öffentlichen SSH- und RSA-Schlüssel an und prüft vor dem ersten Start den SSH-Zugang. |
| 3.9.6 | Meldungen zu fehlgeschlagenen Anrufen und Vermittlungsergebnissen verschwinden nach 30 Sekunden oder per ×. Laufende Rücksprachen bleiben bedienbar. |
| 3.9.5 | Das eigene Telefon lässt sich direkt aus dem Fon-Verzeichnis wählen, einschließlich externer Nebenstellen. Die Kopfzeile zeigt die Nummer oder einen Gedankenstrich. Der GDT-Aktenaufruf bleibt an den Rechner gebunden. |
| 3.9.4 | Die App merkt sich die gewählte Nebenstelle lokal. Bei der automatischen Aktualisierung bleiben unveränderte Karten, Tabellen, Zähler und Nebenstellen stehen. |
| 3.9.3 | Die Nebenstellenübersicht funktioniert auch ohne zugeordnetes Telefon. Telefonbuch, Wahlfeld und Wahlwiederholung teilen sich die Breite zweier Nebenstellen. |
| 3.9.2 | Modulschnittstelle 1 unterstützt Einrichtung, Statusabfrage, Bestandsprüfung und Updates über den Universalinstaller. |
| 3.9.1 | V öffnet das Telefonbuch. B bleibt für die elfte Kachel verfügbar. |
| 3.9 | Gemeinsames Telefonbuch mit Suche, Wahlfeld, Wahlwiederholung und Vermittlung mit oder ohne Rücksprache. In „Neu“ navigieren die Pfeiltasten zwischen Kacheln. Eingabe öffnet die Kachel, die Leertaste markiert sie. |

[Alle Codeänderungen seit 3.8.4](https://github.com/thomaskien/kienzlefon-app/compare/v3.8.4...v3.9.8) · [Frühere Einträge im Quelltext](telepraxis-app.php)
