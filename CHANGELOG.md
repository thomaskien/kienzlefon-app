# Changelog der kienzlefon app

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
